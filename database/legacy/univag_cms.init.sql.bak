-- ============================================================================
-- UNIVAG CMS — Database Schema (gerado a partir de todos os Models)
-- Ordem de criação segue BackupModel::TABLES (FK-safe para restore)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS univag_cms CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE univag_cms;

-- ─── 1. content_store ────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS content_store (
    store_key   VARCHAR(100) PRIMARY KEY,
    store_value LONGTEXT NOT NULL,
    updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── 2. manual_categories ────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS manual_categories (
    category_key  VARCHAR(50) PRIMARY KEY,
    title         VARCHAR(255) NOT NULL DEFAULT '',
    manuals_title VARCHAR(255) DEFAULT '',
    videos_title  VARCHAR(255) DEFAULT '',
    sort_order    INT DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO manual_categories (category_key, title, manuals_title, videos_title, sort_order) VALUES
    ('aluno',     'Manual do Aluno',     'Manual do Aluno',     'Videos Tutoriais', 1),
    ('professor', 'Manual do Professor', 'Manual do Professor', 'Videos Tutoriais', 2)
ON DUPLICATE KEY UPDATE category_key = category_key;

-- ─── 3. manual_page_config ───────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS manual_page_config (
    config_key   VARCHAR(100) PRIMARY KEY,
    config_value TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO manual_page_config (config_key, config_value) VALUES
    ('title',      'Manuais e Tutoriais'),
    ('intro',      'Selecione a categoria de manuais abaixo'),
    ('hero_image', ''),
    ('hero_logo',  '')
ON DUPLICATE KEY UPDATE config_key = config_key;

-- ─── 4. manuals ──────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS manuals (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    category       VARCHAR(50) NOT NULL,
    title          VARCHAR(255) NOT NULL,
    description    TEXT,
    image_data     LONGBLOB,
    image_mime     VARCHAR(100),
    image_filename VARCHAR(255),
    media_type     ENUM('pdf', 'video') DEFAULT 'pdf',
    pdf_url        VARCHAR(2000),
    pdf_data       LONGBLOB,
    pdf_mime       VARCHAR(100),
    pdf_filename   VARCHAR(255),
    video_url      VARCHAR(2000),
    sort_order     INT DEFAULT 0,
    created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category) REFERENCES manual_categories(category_key) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── 5. manual_videos ────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS manual_videos (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    category   VARCHAR(50) NOT NULL,
    title      VARCHAR(255) NOT NULL,
    video_url  VARCHAR(2000),
    sort_order INT DEFAULT 0,
    FOREIGN KEY (category) REFERENCES manual_categories(category_key) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── 6. site_images ──────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS site_images (
    image_key      VARCHAR(100) PRIMARY KEY,
    image_data     LONGBLOB NOT NULL,
    image_mime     VARCHAR(100) NOT NULL,
    image_filename VARCHAR(255),
    image_size     INT,
    updated_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── 7. modalities ───────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS modalities (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    title          VARCHAR(255) NOT NULL,
    content        TEXT,
    cta_label      VARCHAR(100),
    cta_url        VARCHAR(2000),
    image_data     LONGBLOB,
    image_mime     VARCHAR(100),
    image_filename VARCHAR(255),
    sort_order     INT DEFAULT 0,
    active         TINYINT(1) DEFAULT 1,
    created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── 8. news ─────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS news (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    title          VARCHAR(255) NOT NULL,
    excerpt        TEXT,
    url            VARCHAR(2000),
    image_data     LONGBLOB,
    image_mime     VARCHAR(100),
    image_filename VARCHAR(255),
    published_at   DATE NOT NULL,
    featured       TINYINT(1) DEFAULT 0,
    sort_order     INT DEFAULT 0,
    active         TINYINT(1) NOT NULL DEFAULT 1,
    content_html   LONGTEXT NULL,
    author         VARCHAR(255) NOT NULL DEFAULT '',
    created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── 9. calendar_categories ──────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS calendar_categories (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    slug            VARCHAR(50)  NOT NULL DEFAULT '',
    name            VARCHAR(100) NOT NULL,
    color_primary   VARCHAR(20)  NOT NULL DEFAULT '#6b7280',
    color_secondary VARCHAR(20)  NOT NULL DEFAULT '#6b7280',
    sort_order      INT          NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO calendar_categories (slug, name, color_primary, color_secondary, sort_order) VALUES
    ('enrollment', 'Matrícula',  '#6366f1', '#6366f1', 0),
    ('exam',       'Provas',     '#ef4444', '#ef4444', 1),
    ('enade',      'ENADE',      '#a855f7', '#a855f7', 2),
    ('recess',     'Recesso',    '#22c55e', '#22c55e', 3),
    ('financial',  'Financeiro', '#f59e0b', '#f59e0b', 4),
    ('event',      'Eventos',    '#06b6d4', '#06b6d4', 5),
    ('other',      'Outros',     '#6b7280', '#6b7280', 6)
ON DUPLICATE KEY UPDATE id = id;

-- ─── 10. academic_calendar ───────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS academic_calendar (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    title       VARCHAR(255) NOT NULL,
    description TEXT,
    date_start  DATE NOT NULL,
    date_end    DATE NULL,
    category    VARCHAR(50) NOT NULL DEFAULT 'other',
    active      TINYINT(1)  NOT NULL DEFAULT 1,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── 11. contact_cards ───────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS contact_cards (
    id                   INT AUTO_INCREMENT PRIMARY KEY,
    title                VARCHAR(255) NOT NULL,
    phones               TEXT,
    whatsapps            TEXT,
    emails               TEXT,
    sort_order           INT          NOT NULL DEFAULT 0,
    active               TINYINT(1)   NOT NULL DEFAULT 1,
    hours                TEXT,
    address              TEXT,
    maps_embed           TEXT,
    image_data           LONGBLOB,
    image_mime           VARCHAR(100),
    image_filename       VARCHAR(255),
    local_image_data     LONGBLOB,
    local_image_mime     VARCHAR(100),
    local_image_filename VARCHAR(255),
    updated_at           TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created_at           TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── 12. faq_categories ──────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS faq_categories (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    slug       VARCHAR(50)  NOT NULL DEFAULT '',
    name       VARCHAR(100) NOT NULL,
    sort_order INT          NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO faq_categories (slug, name, sort_order) VALUES
    ('matricula',  'Matrícula',        0),
    ('ava',        'AVA / Plataforma', 1),
    ('financeiro', 'Financeiro',       2),
    ('documentos', 'Documentos',       3),
    ('estagio',    'Estágio / TCC',    4),
    ('other',      'Outros',           5)
ON DUPLICATE KEY UPDATE id = id;

-- ─── 13. faqs ────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS faqs (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    question   VARCHAR(500) NOT NULL,
    answer     TEXT NOT NULL,
    category   VARCHAR(50)  NOT NULL DEFAULT 'other',
    sort_order INT          NOT NULL DEFAULT 0,
    active     TINYINT(1)   NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── 14. nivelamento ─────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS nivelamento (
    id                        INT AUTO_INCREMENT PRIMARY KEY,
    title                     VARCHAR(255) NOT NULL DEFAULT '',
    carga_horaria             VARCHAR(100) NOT NULL DEFAULT '',
    ementa                    TEXT NOT NULL,
    instructor_name           VARCHAR(255) NOT NULL DEFAULT '',
    instructor_email          VARCHAR(255) NOT NULL DEFAULT '',
    registration_start        DATE DEFAULT NULL,
    registration_end          DATE DEFAULT NULL,
    classes_start             DATE DEFAULT NULL,
    enrollment_url            VARCHAR(500) DEFAULT NULL,
    cover_data                LONGBLOB DEFAULT NULL,
    cover_mime                VARCHAR(100) DEFAULT NULL,
    cover_filename            VARCHAR(255) DEFAULT NULL,
    certificate_data          LONGBLOB DEFAULT NULL,
    certificate_mime          VARCHAR(100) DEFAULT NULL,
    certificate_filename      VARCHAR(255) DEFAULT NULL,
    instructor_photo_data     LONGBLOB DEFAULT NULL,
    instructor_photo_mime     VARCHAR(100) DEFAULT NULL,
    instructor_photo_filename VARCHAR(255) DEFAULT NULL,
    edital_data               LONGBLOB DEFAULT NULL,
    edital_mime               VARCHAR(100) DEFAULT NULL,
    edital_filename           VARCHAR(255) DEFAULT NULL,
    sort_order                INT NOT NULL DEFAULT 0,
    active                    TINYINT(1) NOT NULL DEFAULT 1,
    created_at                DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── 15. cms_users ───────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS cms_users (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    username      VARCHAR(100) NOT NULL UNIQUE,
    email         VARCHAR(255) DEFAULT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role          ENUM('admin','editor') DEFAULT 'admin',
    active        TINYINT(1) DEFAULT 1,
    avatar_data   LONGBLOB DEFAULT NULL,
    avatar_mime   VARCHAR(50) DEFAULT NULL,
    ui_color      VARCHAR(7) DEFAULT NULL,
    ui_color_2    VARCHAR(7) DEFAULT NULL,
    ui_grad_deg   SMALLINT DEFAULT 135,
    ui_font       VARCHAR(50) DEFAULT NULL,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── 16. audit_log ───────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS audit_log (
    id          BIGINT AUTO_INCREMENT PRIMARY KEY,
    event_type  VARCHAR(50) NOT NULL,
    severity    ENUM('info','warning','error','critical') DEFAULT 'info',
    user        VARCHAR(100),
    ip          VARCHAR(45),
    user_agent  VARCHAR(500),
    description TEXT,
    context     JSON,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_event_type (event_type),
    INDEX idx_severity (severity),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── 17. login_attempts ──────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS login_attempts (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    username     VARCHAR(100) NOT NULL,
    ip           VARCHAR(45) NOT NULL,
    attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_username_ip (username, ip),
    INDEX idx_attempted_at (attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── 18. db_metrics ──────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS db_metrics (
    id            BIGINT AUTO_INCREMENT PRIMARY KEY,
    query_hash    CHAR(32) NOT NULL,
    query_sample  TEXT,
    exec_time_ms  FLOAT NOT NULL,
    rows_affected INT DEFAULT 0,
    called_from   VARCHAR(300),
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_exec_time (exec_time_ms),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
