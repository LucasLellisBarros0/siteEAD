namespace Univag.Api.Data;

// Sub-módulo "Montagem AVA" (controle de montagem das disciplinas digitais no Moodle por período). Tabelas ava_*.

public class AvaTerm
{
    public long Id { get; set; }
    public string Name { get; set; } = "";          // ex.: 2026/2
    public bool Active { get; set; } = true;
    public DateTime? CreatedAt { get; set; }
    public DateTime? UpdatedAt { get; set; }
}

/// <summary>Curso com a sigla usada nas planilhas (EDF, FONO, TAD...). Sigla é opcional.</summary>
public class AvaCourse
{
    public long Id { get; set; }
    public string? Code { get; set; }
    public string Name { get; set; } = "";
    public string? Area { get; set; }
    public bool Active { get; set; } = true;
    public DateTime? CreatedAt { get; set; }
    public DateTime? UpdatedAt { get; set; }
}

/// <summary>Listas de opções editáveis (Status, Conteúdo, Cronograma...). Kind identifica a lista.</summary>
public class AvaOption
{
    public long Id { get; set; }
    public string Kind { get; set; } = "";
    public string Name { get; set; } = "";
    public string Color { get; set; } = "#6b7280";
    public bool IsDone { get; set; }
    public int SortOrder { get; set; }
    public bool Active { get; set; } = true;
}

/// <summary>Uma linha das abas "1ª Fase" / "2ª Fase": a oferta/turma de uma disciplina no AVA.</summary>
public class AvaOffering
{
    public long Id { get; set; }
    public long TermId { get; set; }
    public int Phase { get; set; }
    public string? GroupLabel { get; set; }         // Saúde/Humanas, Tecnológo, CSA/CABE
    public long? CourseId { get; set; }
    public string DisciplineName { get; set; } = "";
    public string? MoodleId { get; set; }
    public string? ClassType { get; set; }          // D/ Mãe, D/ Filha, Percorre, Turma Especial
    public string? ClassLetter { get; set; }        // Turma: A, B, Percorre
    public string? IntegratingCourse { get; set; }  // Curso integrante (texto da planilha)
    public string? Source { get; set; }             // Backup / Sagah
    public string? Status { get; set; }
    public string? ContentStatus { get; set; }
    public string? ScheduleReceived { get; set; }
    public string? SchedulePdf { get; set; }
    public string? RestrictDate { get; set; }
    public string? FeedbackDate { get; set; }
    public string? Visibility { get; set; }         // Mostrar / Oculto
    public string? LinkGenerated { get; set; }
    public string? LinkInAva { get; set; }
    public string? LinkSent { get; set; }
    public string? ZoomUrl { get; set; }
    public string? BackupUrl { get; set; }
    public string? Notes { get; set; }
    public int SortOrder { get; set; }
    public DateTime? CreatedAt { get; set; }
    public DateTime? UpdatedAt { get; set; }
}

/// <summary>Abas "Aulas Gravadas": até 6 interações (semana, data, status) por disciplina.</summary>
public class AvaRecorded
{
    public long Id { get; set; }
    public long TermId { get; set; }
    public int Phase { get; set; }
    public string DisciplineName { get; set; } = "";
    public string? CourseName { get; set; }
    public string? MoodleId { get; set; }
    public string? Notes { get; set; }
    public int SortOrder { get; set; }
    public DateTime? CreatedAt { get; set; }
    public DateTime? UpdatedAt { get; set; }
}

public class AvaRecordedSlot
{
    public long Id { get; set; }
    public long RecordedId { get; set; }
    public int Slot { get; set; }                   // 1..6
    public string? WeekLabel { get; set; }          // "Semana 1", "Semana 1 e 2", "Estágio Supervisionado"...
    public DateTime? InteractionDate { get; set; }
    public string? Status { get; set; }
}

/// <summary>Abas "Controle 1ª/2ª Fase": recebimento de conteúdos, ofertas e cronogramas por curso.</summary>
public class AvaCourseControl
{
    public long Id { get; set; }
    public long TermId { get; set; }
    public int Phase { get; set; }
    public long CourseId { get; set; }
    public string? Responsible { get; set; }
    public DateTime? ContentsReceivedAt { get; set; }
    public string? ContentsStatus { get; set; }
    public DateTime? OffersReceivedAt { get; set; }
    public string? OffersStatus { get; set; }
    public DateTime? SchedulesReceivedAt { get; set; }
    public string? SchedulesStatus { get; set; }
    public string? Notes { get; set; }
}

/// <summary>Aba "Início das Aulas".</summary>
public class AvaTermDate
{
    public long Id { get; set; }
    public long TermId { get; set; }
    public string Modality { get; set; } = "";
    public string? Audience { get; set; }
    public DateTime? StartDate { get; set; }
}

/// <summary>Aba "Formato de Oferta": em quais formatos cada curso é ofertado.</summary>
public class AvaOfferFormat
{
    public long Id { get; set; }
    public long TermId { get; set; }
    public string CourseName { get; set; } = "";
    public string? PresencialPremium { get; set; }
    public string? PresencialNoturno { get; set; }
    public string? Semipresencial { get; set; }
    public string? EadAoVivo { get; set; }
    public string? EadDigital { get; set; }
}

public static class AvaCatalog
{
    public static readonly (string Kind, string Label)[] Kinds =
    [
        ("status", "Status da oferta"), ("content", "Conteúdo"), ("source", "Backup / Sagah"), ("check", "Verificações (cronograma, link…)"),
        ("visibility", "Oculto / Mostrar"), ("linksent", "Link enviado"), ("classtype", "Tipo de turma"), ("recorded", "Aulas gravadas"), ("delivery", "Recebimento (controle)"),
    ];

    private const string Gray = "#6b7280", Green = "#16a34a", Amber = "#d97706", Red = "#dc2626", Blue = "#2563eb", Purple = "#7c3aed", Teal = "#0d9488", Slate = "#9ca3af";

    public static readonly (string Kind, string Name, string Color, bool Done)[] Defaults =
    [
        ("status", "Pendente", Gray, false), ("status", "Aguardando", Amber, false), ("status", "Em ajustes", Amber, false), ("status", "Falta Link", Red, false),
        ("status", "AP no Sagah", Blue, false), ("status", "Oferta não encontrada", Red, false), ("status", "Aguardando aprovar no sagah", Amber, false), ("status", "Duplicado", Slate, false),
        ("status", "Não usa conteúdo", Slate, true), ("status", "Pronto no AVA", Green, true),
        ("content", "Pendente", Gray, false), ("content", "Aguardando", Amber, false), ("content", "Aguardando envio", Amber, false), ("content", "Recebido", Teal, false), ("content", "Backup", Purple, false),
        ("content", "Harmonia", Purple, false), ("content", "AP no Sagah", Blue, false), ("content", "Devolvido para correção", Red, false), ("content", "Em ajustes", Amber, false), ("content", "Ignite", Purple, false),
        ("content", "Prática", Teal, true), ("content", "Não se aplica", Slate, true), ("content", "Não utiliza conteúdo", Slate, true), ("content", "Não usa conteúdo", Slate, true), ("content", "Pronto no AVA", Green, true),
        ("source", "Falta", Red, false), ("source", "Aguardando", Amber, false), ("source", "Recebido", Teal, true), ("source", "Sagah", Blue, true), ("source", "Duplic Sagah", Blue, true), ("source", "Backup", Purple, true),
        ("source", "Harmonia", Purple, true), ("source", "Ignite", Purple, true), ("source", "Estágio", Teal, true), ("source", "Projeto", Teal, true), ("source", "Prática", Teal, true),
        ("source", "Nivelamento", Teal, true), ("source", "Não usa conteúdo", Slate, true), ("source", "Revisar código conteúdo", Amber, false),
        ("check", "Falta", Red, false), ("check", "Pendente", Gray, false), ("check", "Recebido", Teal, true), ("check", "Certo", Green, true), ("check", "Prática", Teal, true),
        ("check", "Não se aplica", Slate, true), ("check", "Removido", Slate, true), ("check", "Pronto no AVA", Green, true),
        ("visibility", "Mostrar", Green, true), ("visibility", "Oculto", Slate, false),
        ("linksent", "Pendente", Amber, false), ("linksent", "Enviado", Green, true), ("linksent", "Certo", Green, true), ("linksent", "Prática", Teal, true),
        ("classtype", "D/ Mãe", Blue, false), ("classtype", "D/ Filha", Purple, false), ("classtype", "Percorre", Teal, false), ("classtype", "Turma Especial", Amber, false),
        ("recorded", "Não iniciada", Gray, false), ("recorded", "Em execução", Blue, false), ("recorded", "Pendente", Amber, false), ("recorded", "Pendência cobrada", Red, false),
        ("recorded", "Gravação com Problema", Red, false), ("recorded", "Aula adiada", Amber, false), ("recorded", "Aula realizada fora de data", Teal, true), ("recorded", "Prática", Teal, true),
        ("recorded", "Feriado", Slate, true), ("recorded", "Concluída", Green, true),
        ("delivery", "⏳ Pendente", Amber, false), ("delivery", "Aguardando", Amber, false), ("delivery", "Envio/parcial", Blue, false), ("delivery", "✅ Enviado", Green, true),
    ];

    public static readonly string[] Phases = ["1", "2"];
}
