-- ============================================================
-- 1. USUARIO
-- Armazena as contas utilizadas para autenticação.
-- O e-mail é único e será utilizado como login.
-- ============================================================

CREATE TABLE IF NOT EXISTS usuario (
    id_usuario BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    nome VARCHAR(120) NOT NULL,
    email VARCHAR(254) NOT NULL,
    senha_hash VARCHAR(255) NOT NULL,
    data_cadastro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT pk_usuario PRIMARY KEY (id_usuario),
    CONSTRAINT uq_usuario_email UNIQUE (email)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- 2. LISTA_PESSOAL
-- Cada usuário possui exatamente três categorias fixas:
-- FAVORITOS, QUERO_ASSISTIR e JA_ASSISTIDOS.
-- O PHP cria essas três listas na mesma transação do cadastro;
-- não é utilizado trigger na hospedagem gratuita.
-- ============================================================

CREATE TABLE IF NOT EXISTS lista_pessoal (
    id_lista BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_usuario BIGINT UNSIGNED NOT NULL,
    categoria ENUM(
        'FAVORITOS',
        'QUERO_ASSISTIR',
        'JA_ASSISTIDOS'
    ) NOT NULL,
    criada_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT pk_lista_pessoal PRIMARY KEY (id_lista),
    CONSTRAINT uq_lista_usuario_categoria
        UNIQUE (id_usuario, categoria),

    CONSTRAINT fk_lista_usuario
        FOREIGN KEY (id_usuario)
        REFERENCES usuario (id_usuario)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- 3. ITEM_LISTA
-- Armazena os filmes e séries adicionados às listas.
-- tmdb_id + tipo_midia identificam o título no TMDB.
-- ============================================================

CREATE TABLE IF NOT EXISTS item_lista (
    id_item_lista BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_lista BIGINT UNSIGNED NOT NULL,
    tmdb_id BIGINT UNSIGNED NOT NULL,
    tipo_midia ENUM('movie', 'tv') NOT NULL,
    adicionado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT pk_item_lista PRIMARY KEY (id_item_lista),
    CONSTRAINT uq_item_lista_titulo
        UNIQUE (id_lista, tmdb_id, tipo_midia),

    CONSTRAINT fk_item_lista_lista
        FOREIGN KEY (id_lista)
        REFERENCES lista_pessoal (id_lista)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    INDEX idx_item_lista_titulo (tmdb_id, tipo_midia)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- 4. AVALIACAO
-- Cada usuário pode avaliar um título uma única vez.
-- A nota deve estar entre 1 e 5.
-- O usuário pode editar ou excluir sua própria avaliação.
-- ============================================================

CREATE TABLE IF NOT EXISTS avaliacao (
    id_avaliacao BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_usuario BIGINT UNSIGNED NOT NULL,
    tmdb_id BIGINT UNSIGNED NOT NULL,
    tipo_midia ENUM('movie', 'tv') NOT NULL,
    nota TINYINT UNSIGNED NOT NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT pk_avaliacao PRIMARY KEY (id_avaliacao),
    CONSTRAINT uq_avaliacao_usuario_titulo
        UNIQUE (id_usuario, tmdb_id, tipo_midia),
    CONSTRAINT chk_avaliacao_nota
        CHECK (nota BETWEEN 1 AND 5),

    CONSTRAINT fk_avaliacao_usuario
        FOREIGN KEY (id_usuario)
        REFERENCES usuario (id_usuario)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    INDEX idx_avaliacao_titulo (tmdb_id, tipo_midia),
    INDEX idx_avaliacao_usuario_data (id_usuario, criado_em)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- 5. RESENHA
-- Cada usuário pode publicar uma única resenha por título.
-- A resenha pode ser editada ou excluída pelo próprio autor.
-- ============================================================

CREATE TABLE IF NOT EXISTS resenha (
    id_resenha BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_usuario BIGINT UNSIGNED NOT NULL,
    tmdb_id BIGINT UNSIGNED NOT NULL,
    tipo_midia ENUM('movie', 'tv') NOT NULL,
    texto TEXT NOT NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT pk_resenha PRIMARY KEY (id_resenha),
    CONSTRAINT uq_resenha_usuario_titulo
        UNIQUE (id_usuario, tmdb_id, tipo_midia),
    CONSTRAINT chk_resenha_texto
        CHECK (CHAR_LENGTH(TRIM(texto)) > 0),

    CONSTRAINT fk_resenha_usuario
        FOREIGN KEY (id_usuario)
        REFERENCES usuario (id_usuario)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    INDEX idx_resenha_titulo (tmdb_id, tipo_midia),
    INDEX idx_resenha_usuario_data (id_usuario, criado_em)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- 6. PREFERENCIA_USUARIO
-- Armazena os gêneros preferidos de cada usuário.
-- genero_tmdb_id corresponde ao identificador do gênero
-- retornado pelo TMDB.
-- ============================================================

CREATE TABLE IF NOT EXISTS preferencia_usuario (
    id_preferencia BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_usuario BIGINT UNSIGNED NOT NULL,
    genero_tmdb_id INT UNSIGNED NOT NULL,
    tipo_midia ENUM('movie', 'tv') NOT NULL,

    CONSTRAINT pk_preferencia_usuario PRIMARY KEY (id_preferencia),
    CONSTRAINT uq_preferencia_usuario_genero
        UNIQUE (id_usuario, genero_tmdb_id, tipo_midia),

    CONSTRAINT fk_preferencia_usuario
        FOREIGN KEY (id_usuario)
        REFERENCES usuario (id_usuario)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    INDEX idx_preferencia_genero (genero_tmdb_id, tipo_midia)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;
