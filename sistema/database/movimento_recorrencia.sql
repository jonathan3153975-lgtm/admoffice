-- ============================================================
-- Módulo: Minha administração > Movimentação > Recorrências
-- ============================================================

USE `jw_admin`;

CREATE TABLE IF NOT EXISTS `tb_movimento_recorrencia` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `movimento_origem_id` BIGINT UNSIGNED DEFAULT NULL,
    `descricao` VARCHAR(160) NOT NULL,
    `tipo` ENUM('entrada', 'saida') NOT NULL,
    `valor` DECIMAL(12, 2) NOT NULL,
    `forma_pagamento` VARCHAR(40) DEFAULT NULL,
    `categoria_id` INT UNSIGNED DEFAULT NULL,
    `subcategoria_id` INT UNSIGNED DEFAULT NULL,
    `observacao` VARCHAR(255) DEFAULT NULL,
    `periodicidade` ENUM('mensal', 'trimestral', 'semestral', 'anual') NOT NULL,
    `data_inicio` DATE NOT NULL,
    `data_fim` DATE DEFAULT NULL,
    `ativo` TINYINT(1) NOT NULL DEFAULT 1,
    `criado_em` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `atualizado_em` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_rec_ativo` (`ativo`, `data_inicio`),
    KEY `idx_rec_mov_origem` (`movimento_origem_id`),
    KEY `idx_rec_categoria` (`categoria_id`),
    KEY `idx_rec_subcategoria` (`subcategoria_id`),
    CONSTRAINT `fk_rec_movimento_origem`
        FOREIGN KEY (`movimento_origem_id`) REFERENCES `tb_movimento_pessoal` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_rec_categoria`
        FOREIGN KEY (`categoria_id`) REFERENCES `tb_movimento_categoria` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_rec_subcategoria`
        FOREIGN KEY (`subcategoria_id`) REFERENCES `tb_movimento_subcategoria` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- Histórico por competência (YYYY-MM): incluída no período ou ignorada.
CREATE TABLE IF NOT EXISTS `tb_movimento_recorrencia_ocorrencia` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `recorrencia_id` BIGINT UNSIGNED NOT NULL,
    `competencia` CHAR(7) NOT NULL,
    `status` ENUM('incluida', 'ignorada') NOT NULL,
    `movimento_id` BIGINT UNSIGNED DEFAULT NULL,
    `criado_em` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_rec_competencia` (`recorrencia_id`, `competencia`),
    KEY `idx_rec_ocor_movimento` (`movimento_id`),
    CONSTRAINT `fk_rec_ocor_recorrencia`
        FOREIGN KEY (`recorrencia_id`) REFERENCES `tb_movimento_recorrencia` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_rec_ocor_movimento`
        FOREIGN KEY (`movimento_id`) REFERENCES `tb_movimento_pessoal` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- Vincula o movimento gerado à recorrência de origem.
-- Se as colunas já existirem, ignore o erro deste bloco ao reexecutar.
ALTER TABLE `tb_movimento_pessoal`
    ADD COLUMN `recorrencia_id` BIGINT UNSIGNED NULL DEFAULT NULL AFTER `subcategoria_id`,
    ADD KEY `idx_mov_recorrencia` (`recorrencia_id`),
    ADD CONSTRAINT `fk_mov_pessoal_recorrencia`
        FOREIGN KEY (`recorrencia_id`) REFERENCES `tb_movimento_recorrencia` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE;
