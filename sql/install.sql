-- honeypot-corpus — schéma BDD (identique migration Prismalab 013)
-- mysql -u <user> -p <database> < install.sql

CREATE TABLE IF NOT EXISTS hmoon_axis (
    axs_id    INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    axs_slug  VARCHAR(64) NOT NULL,
    axs_label VARCHAR(128) NOT NULL,
    axs_intro TEXT NULL,
    UNIQUE KEY uk_hmoon_axis_slug (axs_slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS hmoon_labyrinth (
    lab_id           INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    lab_slug         VARCHAR(120) NOT NULL,
    lab_title        VARCHAR(300) NOT NULL,
    lab_intro        TEXT NULL,
    lab_status       TINYINT NOT NULL DEFAULT 0 COMMENT '0=brouillon 1=publié',
    lab_split_level  ENUM('h1','h2','h3','paragraph') NOT NULL DEFAULT 'h2',
    lab_published_at DATETIME NULL,
    lab_author_id    INT NULL,
    lab_created_at   DATETIME NOT NULL,
    lab_updated_at   DATETIME NOT NULL,
    UNIQUE KEY uk_hmoon_lab_slug (lab_slug),
    KEY idx_hmoon_lab_status (lab_status, lab_published_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS hmoon_node (
    nod_id           INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    nod_lab_id       INT NOT NULL,
    nod_slug         VARCHAR(160) NOT NULL,
    nod_title        VARCHAR(300) NOT NULL,
    nod_body         MEDIUMTEXT NOT NULL,
    nod_abstract     TEXT NULL,
    nod_ord          SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    nod_status       TINYINT NOT NULL DEFAULT 0 COMMENT '0=brouillon 1=publié',
    nod_published_at DATETIME NULL,
    UNIQUE KEY uk_hmoon_node_lab_slug (nod_lab_id, nod_slug),
    KEY idx_hmoon_node_lab_ord (nod_lab_id, nod_ord),
    CONSTRAINT fk_hmoon_node_lab FOREIGN KEY (nod_lab_id)
        REFERENCES hmoon_labyrinth (lab_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS hmoon_node_link (
    lnk_from_id INT NOT NULL,
    lnk_to_id   INT NOT NULL,
    lnk_type    ENUM('next','prev','related','glossary','hub') NOT NULL,
    PRIMARY KEY (lnk_from_id, lnk_to_id, lnk_type),
    CONSTRAINT fk_hmoon_link_from FOREIGN KEY (lnk_from_id)
        REFERENCES hmoon_node (nod_id) ON DELETE CASCADE,
    CONSTRAINT fk_hmoon_link_to FOREIGN KEY (lnk_to_id)
        REFERENCES hmoon_node (nod_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS hmoon_node_axis (
    nod_id INT NOT NULL,
    axs_id INT NOT NULL,
    PRIMARY KEY (nod_id, axs_id),
    CONSTRAINT fk_hmoon_na_node FOREIGN KEY (nod_id)
        REFERENCES hmoon_node (nod_id) ON DELETE CASCADE,
    CONSTRAINT fk_hmoon_na_axis FOREIGN KEY (axs_id)
        REFERENCES hmoon_axis (axs_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS hmoon_glossary (
    glo_id         INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    glo_slug       VARCHAR(120) NOT NULL,
    glo_term       VARCHAR(200) NOT NULL,
    glo_definition TEXT NOT NULL,
    nod_id         INT NULL,
    UNIQUE KEY uk_hmoon_glo_slug (glo_slug),
    CONSTRAINT fk_hmoon_glo_node FOREIGN KEY (nod_id)
        REFERENCES hmoon_node (nod_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO hmoon_axis (axs_slug, axs_label, axs_intro) VALUES
    ('materialisme',    'Matérialisme',           'Lecture matérialiste des rapports sociaux.'),
    ('anticapitalisme', 'Anticapitalisme',        'Critique du capital et de l''extraction.'),
    ('antivalidisme',   'Antivalidisme',          'Handicap, norme et validisme structurel.'),
    ('antiracisme',     'Antiracisme',            'Racisme structurel et libération.'),
    ('feminismes',      'Féminismes',             'Féminismes matérialistes et intersectionnels.'),
    ('classes',         'Lutte des classes',      'Rapports de classe et travail.'),
    ('ecologie',        'Écologie sociale',       'Écologie politique, hors greenwashing.');

INSERT IGNORE INTO hmoon_glossary (glo_slug, glo_term, glo_definition) VALUES
    ('validisme',          'Validisme',          'Système d''oppression qui dévalorise les corps et capacités non conformes à une norme ableiste.'),
    ('surplus-value',      'Plus-value',         'Valeur produite par le travail et appropriée par le capital au-delà de ce qui est nécessaire pour reproduire la force de travail.'),
    ('intersectionnalite', 'Intersectionnalité', 'Analyse des oppressions qui se croisent (race, genre, classe, handicap…) sans les réduire l''une à l''autre.'),
    ('materialisme',       'Matérialisme',       'Approche qui part des conditions matérielles d''existence pour comprendre les idées et les institutions.');
