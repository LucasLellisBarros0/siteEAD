"""Converte 'CONTROLE MONTAGEM AVA - Digital <periodo>.xlsx' em JSON para POST /api/admin/ava/import.
Uso: python -I scripts/ava_planilha.py <arquivo.xlsx> <periodo ex. 2026/2> <saida.json>
Escreva a saída FORA do repositório."""
import sys, json, datetime, re
import openpyxl

CODES = {  # sigla -> (nome, área)
    'EDF': ('Educação Física - Bacharelado', 'Saúde'), 'FONO': ('Fonoaudiologia', 'Saúde'), 'NUT': ('Nutrição', 'Saúde'), 'TO': ('Terapia Ocupacional', 'Saúde'),
    'PDN': ('Pedagogia', 'Humanas'), 'LET': ('Letras', 'Humanas'), 'TAD': ('Análise e Desenv. de Sistemas', 'Educação Tecnológica'),
    'DES': ('Design de Interiores', 'Educação Tecnológica'), 'GRH': ('Gestão de Recursos Humanos', 'Educação Tecnológica'),
    'TGP': ('Tecnólogos de Gestão (TGP)', 'Educação Tecnológica'), 'ADM': ('Administração', 'Ciências Sociais Aplicadas'), 'CIC': ('Ciências Contábeis', 'Ciências Sociais Aplicadas'),
    'SIS': ('Sistemas de Informação', 'Ciências Sociais Aplicadas'), 'ENS': ('Engenharia de Software', 'Ciências Sociais Aplicadas'), 'ARQ': ('Arquitetura e Urbanismo', 'CABE'),
}
ALIAS = {'FON': 'FONO'}

def s(v):
    if v is None: return None
    if isinstance(v, (datetime.datetime, datetime.date)): return v.isoformat()
    v = str(v).replace('\xa0', ' ').strip()
    return v or None

def d(v):
    if isinstance(v, datetime.datetime): return v.isoformat()
    if isinstance(v, datetime.date): return datetime.datetime(v.year, v.month, v.day).isoformat()
    if isinstance(v, str):
        m = re.match(r'(\d{4})-(\d{2})-(\d{2})', v.strip())
        if m: return f'{m[1]}-{m[2]}-{m[3]}T00:00:00'
        m = re.match(r'(\d{1,2})/(\d{1,2})/(\d{4})', v.strip())
        if m: return f'{m[3]}-{int(m[2]):02d}-{int(m[1]):02d}T00:00:00'
    return None

def phase_of(name):
    return 1 if re.search(r'1', name) else 2

def main(path, term, out):
    wb = openpyxl.load_workbook(path, data_only=True)
    names = wb.sheetnames
    find = lambda *keys: next(n for n in names if all(k in n.lower() for k in keys))
    courses = {c: {'code': c, 'name': n, 'area': a} for c, (n, a) in CODES.items()}
    offerings, group = [], None
    for sheet in (find('1', 'fase') if False else [n for n in names if re.fullmatch(r'\s*\d.\s*fase\s*', n.lower())]):
        ph = phase_of(sheet); group = None
        for r in wb[sheet].iter_rows(min_row=3, values_only=True):
            r = list(r) + [None] * 20
            a, b = s(r[0]), s(r[1])
            if not b:
                if a and a.upper() not in CODES and a.upper() not in ALIAS: group = a
                continue
            if not a and b and not s(r[2]) and not s(r[3]):
                group = b; continue
            code = (a or '').upper().strip()
            code = ALIAS.get(code, code)
            offerings.append(dict(phase=ph, groupLabel=group, courseCode=code if code in CODES else None, disciplineName=b, moodleId=s(r[2]), classType=s(r[3]), classLetter=s(r[4]),
                integratingCourse=s(r[5]), source=s(r[6]), status=s(r[7]), contentStatus=s(r[8]), scheduleReceived=s(r[9]), schedulePdf=s(r[10]), restrictDate=s(r[11]), feedbackDate=s(r[12]),
                visibility=s(r[13]), linkGenerated=s(r[14]), linkInAva=s(r[15]), linkSent=s(r[16]), zoomUrl=s(r[17]), backupUrl=s(r[18]), notes=s(r[19])))
    recorded = []
    for sheet in [n for n in names if 'gravad' in n.lower()]:
        ph = phase_of(sheet)
        for r in wb[sheet].iter_rows(min_row=2, values_only=True):
            r = list(r) + [None] * 22
            if not s(r[1]): continue
            slots = [dict(slot=i + 1, weekLabel=s(r[4 + 3 * i]), interactionDate=d(r[5 + 3 * i]), status=s(r[6 + 3 * i])) for i in range(6)]
            recorded.append(dict(phase=ph, disciplineName=s(r[1]), courseName=s(r[2]), moodleId=s(r[3]), slots=slots))
    controls = []
    for sheet in [n for n in names if n.lower().startswith('controle')]:
        ph = phase_of(sheet)
        rows = list(wb[sheet].iter_rows(values_only=True))
        hdr = [(s(h) or '').lower() for h in rows[0]]
        col = lambda *k: next((i for i, h in enumerate(hdr) if all(x in h for x in k)), None)
        ix = dict(c=col('curso'), area=col('área'), resp=col('respons'), dc=col('data', 'conte'), st_c=col('conte') if col('conte') != col('data', 'conte') else None, do=col('data', 'oferta'),
                  st_o=next((i for i, h in enumerate(hdr) if h.strip() == 'ofertas'), None), st_s=next((i for i, h in enumerate(hdr) if h.strip() == 'cronogramas'), None), ds=col('data', 'cronograma'), obs=col('observ'))
        st_c = next((i for i, h in enumerate(hdr) if h.strip() in ('conteúdos', 'conteudos')), None)
        g = lambda r, k: (r[k] if k is not None and k < len(r) else None)
        for r in rows[1:]:
            name = s(g(r, ix['c']))
            if not name: continue
            if name not in {c['name'] for c in courses.values()}:
                courses.setdefault(name, {'code': None, 'name': name, 'area': s(g(r, ix['area']))})
            controls.append(dict(phase=ph, courseName=name, responsible=s(g(r, ix['resp'])), contentsReceivedAt=d(g(r, ix['dc'])), contentsStatus=s(g(r, st_c)), offersReceivedAt=d(g(r, ix['do'])),
                offersStatus=s(g(r, ix['st_o'])), schedulesReceivedAt=d(g(r, ix['ds'])), schedulesStatus=s(g(r, ix['st_s'])), notes=s(g(r, ix['obs']))))
    term_dates = []
    for r in wb[find('inicio')].iter_rows(min_row=2, values_only=True):
        if s(r[0]): term_dates.append(dict(modality=s(r[0]), audience=s(r[1]), startDate=d(r[2])))
    formats = []
    for r in wb[find('formato')].iter_rows(min_row=3, values_only=True):
        if not s(r[0]): break
        formats.append(dict(courseName=s(r[0]), presencialPremium=s(r[1]), presencialNoturno=s(r[2]), semipresencial=s(r[3]), eadAoVivo=s(r[4]), eadDigital=s(r[5])))
    payload = dict(term=term, courses=list(courses.values()), offerings=offerings, recorded=recorded, controls=controls, termDates=term_dates, formats=formats)
    with open(out, 'w', encoding='utf-8') as f: json.dump(payload, f, ensure_ascii=False)
    sys.stdout.reconfigure(encoding='utf-8')
    print({k: len(v) for k, v in payload.items() if isinstance(v, list)})
    from collections import Counter
    print('sem curso:', Counter(o['phase'] for o in offerings if not o['courseCode']), 'grupos:', Counter(o['groupLabel'] for o in offerings))

if __name__ == '__main__':
    main(*sys.argv[1:4])
