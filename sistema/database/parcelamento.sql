-- ============================================================
-- Módulo: Minha administração > Parcelamentos
-- ============================================================

USE `jw_admin`;

CREATE TABLE IF NOT EXISTS `tb_parcelamento` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `descricao` VARCHAR(160) NOT NULL,
    `valor_original` DECIMAL(12, 2) NOT NULL,
    `valor_parcela` DECIMAL(12, 2) NOT NULL,
    `parcela_atual` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    `total_parcelas` SMALLINT UNSIGNED NOT NULL,
    `valor_total` DECIMAL(12, 2) NOT NULL,
    `data_aplicacao` DATE NOT NULL,
    `criado_em` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `atualizado_em` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_parc_data` (`data_aplicacao`),
    KEY `idx_parc_descricao` (`descricao`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- Exemplo opcional (idempotente).
INSERT IGNORE INTO `tb_parcelamento`
    (`id`, `descricao`, `valor_original`, `valor_parcela`, `parcela_atual`, `total_parcelas`, `valor_total`, `data_aplicacao`)
VALUES
    (1, 'Notebook', 4800.00, 400.00, 3, 12, 4800.00, '2026-12-01'),
    (2, 'Geladeira', 3600.00, 300.00, 1, 12, 3600.00, '2026-12-01');
