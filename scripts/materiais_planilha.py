"""Converte a planilha 'CONTROLE - MATERIAIS HARMONIA EDITORA.xlsx' no JSON aceito por
POST /api/admin/materials/import. A saída contém CPF de autores: grave fora do repositório.

  python scripts/materiais_planilha.py <planilha.xlsx> <saida.json>
"""
import datetime, difflib, json, re, sys, unicodedata
import openpyxl

ITEMS = {  # cabeçalho da planilha -> peça
    'apresentação': 'Apresentação', 'conteúdo do livro': 'Conteúdo do Livro', 'conteúdo do livro e capa': 'Conteúdo do Livro',
    'desafio': 'Desafio', 'dica do professor': 'Dica do Professor', 'exercícios': 'Exercícios', 'infográfico': 'Infográfico',
    'na prática': 'Na Prática', 'saiba mais': 'Saiba Mais', 'estudo de caso': 'Estudo de caso',
}
SKIP = {'Template', 'Autores', 'CONTEÚDOS'}
PATH = re.compile(r'^[A-Za-z]:\\')


def norm(s):
    s = unicodedata.normalize('NFKD', str(s or '')).encode('ascii', 'ignore').decode().lower()
    return re.sub(r'\s+', ' ', s).strip()


def txt(v):
    if v is None: return None
    s = re.sub(r'\s+', ' ', str(v)).strip()
    return s or None


def deadline(cell):
    """Prazo como a planilha MOSTRA: 2025-01-01 com formato yyyy/m aparece '2025/1' (o dia é lixo do Excel)."""
    v = cell.value
    if isinstance(v, datetime.datetime):
        fmt = cell.number_format
        return f'{v.year}/{v.month:02d}' if fmt.endswith('mm') else f'{v.year}/{v.month}'
    if isinstance(v, (int, float)): return str(int(v))
    return txt(v)


def stem(s):
    return ' '.join(t[:-1] if t.endswith('s') and len(t) > 3 else t for t in norm(s).split())


def score(a, b):
    return difflib.SequenceMatcher(None, a, b).ratio() + (0.25 if a in b or b in a else 0)


def best_match(disciplines, name):
    """Disciplina da aba do curso que corresponde ao nome da aba CONTEÚDOS (grafias divergem: 'Planta Daninha' x 'Plantas Daninhas e seu Controle')."""
    k = norm(name)
    if k in disciplines: return disciplines[k]
    ks = stem(name)
    free = {x: v for x, v in disciplines.items() if v['contents'] and 'designer' not in v}
    best = max(free, key=lambda x: score(ks, stem(x)), default=None)
    if best and score(ks, stem(best)) >= 0.7:
        print(f"  aviso: '{name}' associada a '{free[best]['name']}'", file=sys.stderr)
        return free[best]
    return disciplines.setdefault(k, {'name': name, 'contents': []})


def authors(s):
    return [a.strip() for a in re.split(r'[/,]', s or '') if a.strip()]


def main(src, dst):
    wb = openpyxl.load_workbook(src)
    courses = {}   # nome -> {norm(disc) -> disciplina}

    def disc(course, name):
        c = courses.setdefault(course, {})
        return c.setdefault(norm(name), {'name': name, 'contents': []})

    # 1) abas por curso (uma linha = um conteúdo/aula)
    for ws in wb:
        if ws.title in SKIP: continue
        tech = ws.title.startswith('T') and 'cnologia' in ws.title.replace('é', 'e')
        rows = list(ws.iter_rows(min_row=2))
        hdr = {norm(c.value): i for i, c in enumerate(rows[0]) if c.value is not None}
        order = {}
        for r in rows[1:]:
            g = lambda k: r[hdr[k]] if k in hdr and hdr[k] < len(r) else None
            title = txt(g('conteudo / aula').value if g('conteudo / aula') else None)
            dname = txt(g('disciplina').value if g('disciplina') else None)
            if not title or not dname: continue
            course = txt(g('curso').value) if tech else ws.title
            d = disc(course, dname)
            obs = txt(g('observacoes').value) if g('observacoes') else None
            folder = None
            for c in r[len(hdr):]:           # coluna extra sem cabeçalho (caminho da pasta)
                if txt(c.value) and PATH.match(txt(c.value)): folder = txt(c.value)
            if obs and PATH.match(obs): folder, obs = obs, None
            phase = txt(g('fase').value) if g('fase') else None
            items = {}
            for h, i in hdr.items():
                if h in ITEMS and r[i].value not in (None, ' '):
                    items[ITEMS[h]] = txt(r[i].value)
            order[d['name']] = order.get(d['name'], -1) + 1
            d['contents'].append({
                'title': title, 'sortOrder': order[d['name']],
                'phase': None if not phase or phase.startswith('Escolha') else phase,
                'deadlineText': deadline(g('prazo')) if g('prazo') else None,
                'status': txt(g('status').value) if g('status') else None,
                'author': txt(g('autor').value) if g('autor') else None,
                'notes': obs, 'folderPath': folder, 'items': {k: v for k, v in items.items() if v},
            })

    # 2) aba CONTEÚDOS: dados da disciplina (autor, carga horária, prazo, designer, qtd. de conteúdos, observações)
    ws = wb['CONTEÚDOS']
    for ri, r in enumerate(ws.iter_rows(min_row=2), start=2):
        course, name = txt(r[0].value), txt(r[1].value)
        if not course or not name or course == 'Cursos': continue
        d = best_match(courses.setdefault(course, {}), name)
        who = authors(txt(r[2].value))
        wl = r[3].value
        notes = [txt(r[9].value)] if len(r) > 9 and txt(r[9].value) else []
        if len(who) > 1: notes.append('Coautores: ' + ', '.join(who[1:]))
        if r[1].comment:
            m = re.search(r'Comment:\s*(.+)$', r[1].comment.text, re.S)
            if m: notes.append(txt(m.group(1)))
        planned = re.match(r'(\d+)', txt(r[8].value) or '')
        d.update({
            'author': who[0] if who else None,
            'workloadHours': int(wl) if isinstance(wl, (int, float)) else None,
            'deadlineText': deadline(r[4]), 'phase': txt(r[5].value) if txt(r[5].value) not in (None, 'Pendente') else None,
            'status': txt(r[6].value), 'designer': txt(r[7].value),
            'plannedContents': int(planned.group(1)) if planned else None,
            'notes': ' | '.join(n for n in notes if n) or None,
        })

    # 3) aba Autores (contratos: disciplina, autor, CPF, curso, ano)
    contracts = []
    for r in list(wb['Autores'].iter_rows(min_row=3, values_only=True)):
        if not r[0] or not r[1]: continue
        contracts.append({'discipline': txt(r[0]), 'author': txt(r[1]), 'cpf': txt(r[2]), 'course': txt(r[3]), 'year': int(r[4]) if r[4] else None})

    out = {'courses': [{'name': c, 'disciplines': list(ds.values())} for c, ds in courses.items()], 'contracts': contracts}
    json.dump(out, open(dst, 'w', encoding='utf-8'), ensure_ascii=False, indent=1)
    n = sum(len(d['contents']) for c in out['courses'] for d in c['disciplines'])
    print(f"cursos={len(out['courses'])} disciplinas={sum(len(c['disciplines']) for c in out['courses'])} conteudos={n} contratos={len(contracts)}")


main(*sys.argv[1:3])
