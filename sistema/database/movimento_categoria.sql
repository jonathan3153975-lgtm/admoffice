-- ============================================================
-- Módulo: Minha administração > Configurações > Categoria/Subcategoria
-- Categorias de movimentação pessoal.
-- ============================================================

USE `jw_admin`;

CREATE TABLE IF NOT EXISTS `tb_movimento_categoria` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nome` VARCHAR(80) NOT NULL,
    `tipo` ENUM('entrada', 'saida', 'ambos') NOT NULL DEFAULT 'ambos',
    `ativo` TINYINT(1) NOT NULL DEFAULT 1,
    `ordem` INT NOT NULL DEFAULT 0,
    `criado_em` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `atualizado_em` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_mov_cat_tipo` (`tipo`, `ativo`, `ordem`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tb_movimento_subcategoria` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `categoria_id` INT UNSIGNED NOT NULL,
    `nome` VARCHAR(80) NOT NULL,
    `ativo` TINYINT(1) NOT NULL DEFAULT 1,
    `ordem` INT NOT NULL DEFAULT 0,
    `criado_em` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `atualizado_em` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_mov_subcat_cat` (`categoria_id`, `ordem`),
    CONSTRAINT `fk_mov_subcat_categoria`
        FOREIGN KEY (`categoria_id`) REFERENCES `tb_movimento_categoria` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- Adiciona categoria/subcategoria ao movimento (idempotente por verificação manual).
-- Se as colunas já existirem, ignore o erro ao executar este bloco.
ALTER TABLE `tb_movimento_pessoal`
    ADD COLUMN `categoria_id` INT UNSIGNED NULL DEFAULT NULL AFTER `forma_pagamento`,
    ADD COLUMN `subcategoria_id` INT UNSIGNED NULL DEFAULT NULL AFTER `categoria_id`,
    ADD KEY `idx_mov_categoria` (`categoria_id`),
    ADD KEY `idx_mov_subcategoria` (`subcategoria_id`),
    ADD CONSTRAINT `fk_mov_pessoal_categoria`
        FOREIGN KEY (`categoria_id`) REFERENCES `tb_movimento_categoria` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    ADD CONSTRAINT `fk_mov_pessoal_subcategoria`
        FOREIGN KEY (`subcategoria_id`) REFERENCES `tb_movimento_subcategoria` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE;

-- Sementes iniciais (opcional)
INSERT IGNORE INTO `tb_movimento_categoria` (`id`, `nome`, `tipo`, `ativo`, `ordem`) VALUES
    (1, 'Salário', 'entrada', 1, 1),
    (2, 'Freelance', 'entrada', 1, 2),
    (3, 'Moradia', 'saida', 1, 3),
    (4, 'Alimentação', 'saida', 1, 4),
    (5, 'Transporte', 'saida', 1, 5),
    (6, 'Serviços', 'saida', 1, 6);

INSERT IGNORE INTO `tb_movimento_subcategoria` (`id`, `categoria_id`, `nome`, `ativo`, `ordem`) VALUES
    (1, 3, 'Aluguel', 1, 1),
    (2, 3, 'Condomínio', 1, 2),
    (3, 4, 'Mercado', 1, 1),
    (4, 4, 'Restaurante', 1, 2),
    (5, 6, 'Internet', 1, 1),
    (6, 6, 'Energia', 1, 2);
