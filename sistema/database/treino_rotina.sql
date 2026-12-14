-- ============================================================
-- Módulo: Meus treinamentos > Rotinas e execução
-- Rotina, composição (exercícios/séries planejadas) e sessão
-- (execução/registro real).
-- Contrato: sistema/database/treinos-contrato.md
-- Depende de: sistema/database/treino_catalogo.sql (tb_treino_exercicio)
-- ============================================================

USE `jw_admin`;

-- ------------------------------------------------------------
-- 7) Rotinas de treino
--    usuario_id: reservado, nullable, sem FK/controle neste corte.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tb_treino_rotina` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nome` VARCHAR(120) NOT NULL,
    `descricao` TEXT NULL DEFAULT NULL,
    `usuario_id` INT UNSIGNED NULL DEFAULT NULL,
    `ativo` TINYINT(1) NOT NULL DEFAULT 1,
    `criado_em` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `atualizado_em` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_treino_rotina_usuario_ativo` (`usuario_id`, `ativo`, `id`),
    KEY `idx_treino_rotina_ativo` (`ativo`, `id`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 8) Exercícios da rotina (composição planejada)
--    Unique (rotina_id, exercicio_id) conforme contrato.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tb_treino_rotina_exercicio` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `rotina_id` INT UNSIGNED NOT NULL,
    `exercicio_id` INT UNSIGNED NOT NULL,
    `ordem` INT NOT NULL DEFAULT 0,
    `observacao` VARCHAR(255) NULL DEFAULT NULL,
    `criado_em` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `atualizado_em` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_treino_rotina_exercicio` (`rotina_id`, `exercicio_id`),
    KEY `idx_treino_rotina_exercicio_exercicio` (`exercicio_id`),
    KEY `idx_treino_rotina_exercicio_ordem` (`rotina_id`, `ordem`, `id`),
    CONSTRAINT `fk_treino_rotina_exercicio_rotina`
        FOREIGN KEY (`rotina_id`) REFERENCES `tb_treino_rotina` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_treino_rotina_exercicio_exercicio`
        FOREIGN KEY (`exercicio_id`) REFERENCES `tb_treino_exercicio` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 9) Séries planejadas da rotina
--    Unidades: carga kg (DECIMAL 10,2), tempo segundos, distância metros.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tb_treino_rotina_serie` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `rotina_exercicio_id` INT UNSIGNED NOT NULL,
    `numero` SMALLINT UNSIGNED NOT NULL,
    `tipo` ENUM('aquecimento', 'normal', 'ate_falha', 'drop_set') NOT NULL DEFAULT 'normal',
    `carga` DECIMAL(10,2) NULL DEFAULT NULL,
    `repeticoes` SMALLINT UNSIGNED NULL DEFAULT NULL,
    `tempo_segundos` INT UNSIGNED NULL DEFAULT NULL,
    `distancia_m` DECIMAL(10,2) NULL DEFAULT NULL,
    `descanso_segundos` SMALLINT UNSIGNED NULL DEFAULT NULL,
    `criado_em` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `atualizado_em` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_treino_rotina_serie_numero` (`rotina_exercicio_id`, `numero`),
    KEY `idx_treino_rotina_serie_exercicio` (`rotina_exercicio_id`, `numero`),
    CONSTRAINT `fk_treino_rotina_serie_rotina_exercicio`
        FOREIGN KEY (`rotina_exercicio_id`) REFERENCES `tb_treino_rotina_exercicio` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 10) Sessão de treino (execução real)
--     usuario_id: reservado, nullable, sem FK/controle neste corte.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tb_treino_sessao` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `rotina_id` INT UNSIGNED NOT NULL,
    `usuario_id` INT UNSIGNED NULL DEFAULT NULL,
    `iniciada_em` DATETIME NOT NULL,
    `finalizada_em` DATETIME NULL DEFAULT NULL,
    `observacao` TEXT NULL DEFAULT NULL,
    `criado_em` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `atualizado_em` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_treino_sessao_rotina` (`rotina_id`, `iniciada_em`),
    KEY `idx_treino_sessao_usuario` (`usuario_id`, `iniciada_em`),
    KEY `idx_treino_sessao_iniciada` (`iniciada_em`),
    CONSTRAINT `fk_treino_sessao_rotina`
        FOREIGN KEY (`rotina_id`) REFERENCES `tb_treino_rotina` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 11) Exercícios executados na sessão
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tb_treino_sessao_exercicio` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `sessao_id` INT UNSIGNED NOT NULL,
    `exercicio_id` INT UNSIGNED NOT NULL,
    `ordem` INT NOT NULL DEFAULT 0,
    `observacao` VARCHAR(255) NULL DEFAULT NULL,
    `criado_em` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `atualizado_em` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_treino_sessao_exercicio_sessao` (`sessao_id`, `ordem`, `id`),
    KEY `idx_treino_sessao_exercicio_exercicio` (`exercicio_id`),
    CONSTRAINT `fk_treino_sessao_exercicio_sessao`
        FOREIGN KEY (`sessao_id`) REFERENCES `tb_treino_sessao` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_treino_sessao_exercicio_exercicio`
        FOREIGN KEY (`exercicio_id`) REFERENCES `tb_treino_exercicio` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 12) Séries executadas/registradas na sessão
--     Unidades: carga kg (DECIMAL 10,2), tempo segundos, distância metros.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tb_treino_sessao_serie` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `sessao_exercicio_id` INT UNSIGNED NOT NULL,
    `numero` SMALLINT UNSIGNED NOT NULL,
    `tipo` ENUM('aquecimento', 'normal', 'ate_falha', 'drop_set') NOT NULL DEFAULT 'normal',
    `carga` DECIMAL(10,2) NULL DEFAULT NULL,
    `repeticoes` SMALLINT UNSIGNED NULL DEFAULT NULL,
    `tempo_segundos` INT UNSIGNED NULL DEFAULT NULL,
    `distancia_m` DECIMAL(10,2) NULL DEFAULT NULL,
    `descanso_segundos` SMALLINT UNSIGNED NULL DEFAULT NULL,
    `concluida_em` DATETIME NULL DEFAULT NULL,
    `criado_em` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `atualizado_em` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_treino_sessao_serie_numero` (`sessao_exercicio_id`, `numero`),
    KEY `idx_treino_sessao_serie_exercicio` (`sessao_exercicio_id`, `numero`),
    CONSTRAINT `fk_treino_sessao_serie_sessao_exercicio`
        FOREIGN KEY (`sessao_exercicio_id`) REFERENCES `tb_treino_sessao_exercicio` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Rollback (comentado) — NÃO EXECUTAR SEM CONFIRMAÇÃO EXPLÍCITA
-- Ordem inversa de dependências. Executar manualmente apenas
-- em ambiente autorizado, após backup e confirmação.
-- ATENÇÃO: DDL causa commit implícito no MariaDB.
-- ============================================================
-- DROP TABLE IF EXISTS `tb_treino_sessao_serie`;
-- DROP TABLE IF EXISTS `tb_treino_sessao_exercicio`;
-- DROP TABLE IF EXISTS `tb_treino_sessao`;
-- DROP TABLE IF EXISTS `tb_treino_rotina_serie`;
-- DROP TABLE IF EXISTS `tb_treino_rotina_exercicio`;
-- DROP TABLE IF EXISTS `tb_treino_rotina`;
