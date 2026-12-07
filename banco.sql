-- ============================================================
-- Mural da Caravana • Geração Atômika 2026
-- Execute este arquivo inteiro no MySQL Workbench 8.0
-- ============================================================

CREATE DATABASE IF NOT EXISTS mural_evento
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE mural_evento;

CREATE TABLE IF NOT EXISTS fotos (
  id         INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  autor      VARCHAR(80)   NOT NULL,
  arquivo    VARCHAR(255)  NOT NULL,
  largura    INT UNSIGNED  NOT NULL DEFAULT 0,
  altura     INT UNSIGNED  NOT NULL DEFAULT 0,
  curtidas   INT UNSIGNED  NOT NULL DEFAULT 0,
  criado_em  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  INDEX idx_fotos_autor (autor),
  INDEX idx_fotos_criado (criado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS configuracoes (
  chave  VARCHAR(64)  NOT NULL,
  valor  VARCHAR(255) NOT NULL,
  PRIMARY KEY (chave)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Curtidas identificadas da galeria.
-- As contagens legadas em fotos.curtidas permanecem preservadas.
CREATE TABLE IF NOT EXISTS curtidas_nomes (
  foto_id  INT UNSIGNED NOT NULL,
  nome     VARCHAR(60) NOT NULL,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (foto_id, nome),
  INDEX idx_curtidas_nome (nome),
  CONSTRAINT fk_curtidas_foto FOREIGN KEY (foto_id) REFERENCES fotos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

select * from fotos;
