-- ============================================================
-- Módulo: Minha administração > Movimentação
-- Tabela inicial para validação do módulo.
-- ============================================================

CREATE DATABASE IF NOT EXISTS `jw_admin`
    DEFAULT CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `jw_admin`;

CREATE TABLE IF NOT EXISTS `tb_movimento_pessoal` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `descricao` VARCHAR(160) NOT NULL,
    `tipo` ENUM('entrada', 'saida') NOT NULL,
    `valor` DECIMAL(12, 2) NOT NULL,
    `status` ENUM('pendente', 'concluido') NOT NULL DEFAULT 'pendente',
    `data_movimento` DATE NOT NULL,
    `forma_pagamento` VARCHAR(40) DEFAULT NULL,
    `observacao` VARCHAR(255) DEFAULT NULL,
    `ordem` INT NOT NULL DEFAULT 0,
    `criado_em` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `atualizado_em` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_mov_periodo` (`data_movimento`, `ordem`),
    KEY `idx_mov_status` (`status`),
    KEY `idx_mov_tipo` (`tipo`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- Dados de exemplo (idempotente: usa IDs fixos e INSERT IGNORE).
INSERT IGNORE INTO `tb_movimento_pessoal`
    (`id`, `descricao`, `tipo`, `valor`, `status`, `data_movimento`, `forma_pagamento`, `observacao`, `ordem`)
VALUES
    (1, 'Salário de dezembro', 'entrada', 8500.00, 'concluido', '2026-12-05', 'Pix', 'Pagamento mensal', 1),
    (2, 'Freelance identidade visual', 'entrada', 2200.00, 'pendente', '2026-12-10', 'Transferência', 'Aguardando aprovação', 2),
    (3, 'Reembolso de viagem', 'entrada', 480.00, 'concluido', '2026-12-08', 'Pix', NULL, 3),
    (4, 'Aluguel do apartamento', 'saida', 2800.00, 'concluido', '2026-12-01', 'Boleto', NULL, 4),
    (5, 'Internet e telefone', 'saida', 189.90, 'concluido', '2026-12-06', 'Débito automático', NULL, 5),
    (6, 'Mercado da semana', 'saida', 640.35, 'pendente', '2026-12-11', 'Cartão', NULL, 6),
    (7, 'Curso de especialização', 'saida', 1200.00, 'pendente', '2026-12-15', 'Cartão', 'Parcela única', 7),
    (8, 'Energia elétrica', 'saida', 215.40, 'concluido', '2026-12-04', 'Boleto', NULL, 8),
    (9, 'Salário de novembro', 'entrada', 8500.00, 'concluido', '2026-11-05', 'Pix', NULL, 1),
    (10, 'Aluguel do apartamento', 'saida', 2800.00, 'concluido', '2026-11-01', 'Boleto', NULL, 2),
    (11, 'Freelance landing page', 'entrada', 1800.00, 'concluido', '2026-11-18', 'Pix', NULL, 3),
    (12, 'Supermercado', 'saida', 720.00, 'concluido', '2026-11-22', 'Cartão', NULL, 4),
    (13, 'Conta de luz', 'saida', 198.00, 'concluido', '2026-11-10', 'Boleto', NULL, 5);
