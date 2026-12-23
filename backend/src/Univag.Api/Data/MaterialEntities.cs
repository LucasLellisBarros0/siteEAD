namespace Univag.Api.Data;

// Módulo "Materiais" (controle de produção de conteúdo com a Harmonia Editora; substitui a planilha).
// Tabelas novas, prefixo mat_, criadas automaticamente na subida (ver MaterialsSchema).

public class MatCourse
{
    public long Id { get; set; }
    public string Name { get; set; } = "";
    public bool Active { get; set; } = true;
    public DateTime? CreatedAt { get; set; }
    public DateTime? UpdatedAt { get; set; }
}

/// <summary>Autor, designer ou redator. CPF é dado pessoal: só administradores veem.</summary>
public class MatPerson
{
    public long Id { get; set; }
    public string Name { get; set; } = "";
    public string Role { get; set; } = "autor";   // autor | designer | redator
    public string? Cpf { get; set; }
    public string? Email { get; set; }
    public bool Active { get; set; } = true;
    public DateTime? CreatedAt { get; set; }
    public DateTime? UpdatedAt { get; set; }
}

public class MatDiscipline
{
    public long Id { get; set; }
    public long CourseId { get; set; }
    public string Name { get; set; } = "";
    public int? WorkloadHours { get; set; }
    public string? Phase { get; set; }
    public string? DeadlineText { get; set; }
    public DateTime? DeadlineDate { get; set; }
    public string Status { get; set; } = "Pendente";
    public long? AuthorId { get; set; }
    public long? DesignerId { get; set; }
    public int? PlannedContents { get; set; }
    public string? FolderPath { get; set; }
    public string? Notes { get; set; }
    public DateTime? CreatedAt { get; set; }
    public DateTime? UpdatedAt { get; set; }
}

/// <summary>Uma aula / conteúdo de uma disciplina (uma linha das abas por curso).</summary>
public class MatContent
{
    public long Id { get; set; }
    public long DisciplineId { get; set; }
    public string Title { get; set; } = "";
    public string? Phase { get; set; }
    public string? DeadlineText { get; set; }
    public DateTime? DeadlineDate { get; set; }
    public string Status { get; set; } = "Pendente";
    public long? AuthorId { get; set; }   // só quando difere do autor da disciplina (ex.: ENADE)
    public string? Notes { get; set; }
    public string? FolderPath { get; set; }
    public int SortOrder { get; set; }
    public DateTime? CreatedAt { get; set; }
    public DateTime? UpdatedAt { get; set; }
}

/// <summary>Situação de cada peça do conteúdo (Apresentação, Desafio, Infográfico...).</summary>
public class MatContentItem
{
    public long Id { get; set; }
    public long ContentId { get; set; }
    public string ItemType { get; set; } = "";
    public string Status { get; set; } = "Pendente";
}

/// <summary>Aba "Autores": quem escreveu qual disciplina, em que ano (dados de contrato).</summary>
public class MatAuthorContract
{
    public long Id { get; set; }
    public long PersonId { get; set; }
    public string? CourseName { get; set; }
    public string DisciplineName { get; set; } = "";
    public int? Year { get; set; }
}

/// <summary>Status usados em conteúdos, peças e disciplinas. Cadastro gerenciável pela tela "Status".</summary>
public class MatStatus
{
    public long Id { get; set; }
    public string Name { get; set; } = "";
    public string Color { get; set; } = "#6b7280";   // #RRGGBB
    public bool IsDone { get; set; }                  // conta como concluído no painel
    public int SortOrder { get; set; }
    public bool Active { get; set; } = true;
    public DateTime? CreatedAt { get; set; }
    public DateTime? UpdatedAt { get; set; }
}

public static class MaterialsCatalog
{
    /// <summary>Cadastro inicial (os valores que a planilha usava). Só é gravado quando a tabela está vazia.</summary>
    public static readonly (string Name, string Color, bool Done)[] DefaultStatuses =
    [
        ("Pendente", "#6b7280", false), ("Redação", "#0d9488", false), ("Revisão", "#0d9488", false), ("Revisado", "#0f766e", false),
        ("Design", "#0891b2", false), ("Em Edição", "#d97706", false), ("Alterar", "#dc2626", false), ("Montagem SAGAH", "#2563eb", false),
        ("SAGAH", "#1d4ed8", false), ("VIMEO", "#7c3aed", false), ("YouTube", "#9333ea", false), ("Oculto", "#9ca3af", false), ("Concluído", "#16a34a", true),
    ];

    public static readonly string[] ItemTypes =
        ["Apresentação", "Conteúdo do Livro", "Desafio", "Dica do Professor", "Exercícios", "Infográfico", "Na Prática", "Saiba Mais", "Estudo de caso"];

    public static readonly string[] Phases = ["1ª Fase", "2ª Fase"];

    /// <summary>Nome oficial do status (sem diferenciar maiúsculas) ou null. Aceita as grafias da planilha ("Montegem SAGAH", "Montagem no SAGAH").</summary>
    public static string? NormalizeStatus(string? s, IReadOnlyCollection<string> names)
    {
        if (string.IsNullOrWhiteSpace(s)) return null;
        var k = s.Trim();
        if (names.FirstOrDefault(x => string.Equals(x, k, StringComparison.OrdinalIgnoreCase)) is { } hit) return hit;
        var l = k.ToLowerInvariant();
        return l.StartsWith("mont") && l.Contains("sagah") ? names.FirstOrDefault(x => x.Equals("Montagem SAGAH", StringComparison.OrdinalIgnoreCase)) : null;
    }
}
