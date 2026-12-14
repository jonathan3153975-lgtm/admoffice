-- ============================================================
-- Módulo: Meus treinamentos > Configurações > Exercícios
-- Catálogo: grupos musculares, equipamentos, músculos (body-muscles),
-- exercícios e vínculo exercício <-> músculo.
-- Contrato: sistema/database/treinos-contrato.md
-- ============================================================

USE `jw_admin`;

-- ------------------------------------------------------------
-- 1) Grupos musculares
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tb_treino_grupo_muscular` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nome` VARCHAR(80) NOT NULL,
    `descricao` VARCHAR(255) NULL DEFAULT NULL,
    `ativo` TINYINT(1) NOT NULL DEFAULT 1,
    `ordem` INT NOT NULL DEFAULT 0,
    `criado_em` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `atualizado_em` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_treino_grupo_muscular_nome` (`nome`),
    KEY `idx_treino_grupo_muscular_ativo_ordem` (`ativo`, `ordem`, `id`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 2) Equipamentos
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tb_treino_equipamento` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nome` VARCHAR(80) NOT NULL,
    `descricao` VARCHAR(255) NULL DEFAULT NULL,
    `ativo` TINYINT(1) NOT NULL DEFAULT 1,
    `ordem` INT NOT NULL DEFAULT 0,
    `criado_em` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `atualizado_em` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_treino_equipamento_nome` (`nome`),
    KEY `idx_treino_equipamento_ativo_ordem` (`ativo`, `ordem`, `id`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 3) Vínculo N:N grupo muscular <-> equipamento
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tb_treino_grupo_equipamento` (
    `grupo_id` INT UNSIGNED NOT NULL,
    `equipamento_id` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`grupo_id`, `equipamento_id`),
    KEY `idx_treino_grupo_equipamento_equipamento` (`equipamento_id`),
    CONSTRAINT `fk_treino_grupo_equip_grupo`
        FOREIGN KEY (`grupo_id`) REFERENCES `tb_treino_grupo_muscular` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_treino_grupo_equip_equipamento`
        FOREIGN KEY (`equipamento_id`) REFERENCES `tb_treino_equipamento` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 4) Músculos do mapa corporal (seed body-muscles@1.0.0)
--    codigo = ID da biblioteca; grupo_anatomico = chave MUSCLE_GROUPS.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tb_treino_musculo` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `codigo` VARCHAR(64) NOT NULL,
    `nome` VARCHAR(120) NOT NULL,
    `grupo_anatomico` VARCHAR(40) NOT NULL,
    `vista` ENUM('front', 'back') NOT NULL,
    `ativo` TINYINT(1) NOT NULL DEFAULT 1,
    `ordem` INT NOT NULL DEFAULT 0,
    `criado_em` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `atualizado_em` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_treino_musculo_codigo` (`codigo`),
    KEY `idx_treino_musculo_vista_grupo` (`vista`, `grupo_anatomico`, `ordem`, `id`),
    KEY `idx_treino_musculo_ativo_ordem` (`ativo`, `ordem`, `id`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 5) Exercícios
--    Flags (TINYINT(1)) indicam se a dimensão é usada: carga (kg),
--    repetições, tempo (s), distância (m), séries.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tb_treino_exercicio` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nome` VARCHAR(120) NOT NULL,
    `grupo_muscular_id` INT UNSIGNED NULL DEFAULT NULL,
    `equipamento_id` INT UNSIGNED NULL DEFAULT NULL,
    `carga` TINYINT(1) NOT NULL DEFAULT 0,
    `repeticoes` TINYINT(1) NOT NULL DEFAULT 0,
    `tempo` TINYINT(1) NOT NULL DEFAULT 0,
    `distancia` TINYINT(1) NOT NULL DEFAULT 0,
    `series` TINYINT(1) NOT NULL DEFAULT 0,
    `ativo` TINYINT(1) NOT NULL DEFAULT 1,
    `ordem` INT NOT NULL DEFAULT 0,
    `criado_em` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `atualizado_em` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_treino_exercicio_grupo` (`grupo_muscular_id`),
    KEY `idx_treino_exercicio_equipamento` (`equipamento_id`),
    KEY `idx_treino_exercicio_ativo_ordem` (`ativo`, `ordem`, `id`),
    KEY `idx_treino_exercicio_nome` (`nome`),
    CONSTRAINT `fk_treino_exercicio_grupo`
        FOREIGN KEY (`grupo_muscular_id`) REFERENCES `tb_treino_grupo_muscular` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_treino_exercicio_equipamento`
        FOREIGN KEY (`equipamento_id`) REFERENCES `tb_treino_equipamento` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 6) Vínculo exercício <-> músculo (mapa corporal)
--    intensidade: 0..10 (0 = sem ênfase, 10 = máxima).
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tb_treino_exercicio_musculo` (
    `exercicio_id` INT UNSIGNED NOT NULL,
    `musculo_id` INT UNSIGNED NOT NULL,
    `papel` ENUM('primario', 'secundario') NOT NULL DEFAULT 'primario',
    `intensidade` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`exercicio_id`, `musculo_id`),
    KEY `idx_treino_exercicio_musculo_musculo` (`musculo_id`),
    CONSTRAINT `fk_treino_exercicio_musculo_exercicio`
        FOREIGN KEY (`exercicio_id`) REFERENCES `tb_treino_exercicio` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_treino_exercicio_musculo_musculo`
        FOREIGN KEY (`musculo_id`) REFERENCES `tb_treino_musculo` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `ck_treino_exercicio_musculo_intensidade`
        CHECK (`intensidade` BETWEEN 0 AND 10)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Seeds iniciais (idempotentes)
-- ============================================================

-- Grupos musculares
INSERT IGNORE INTO `tb_treino_grupo_muscular` (`id`, `nome`, `descricao`, `ativo`, `ordem`) VALUES
    (1, 'Cárdio',      'Exercícios cardiovasculares e condicionamento.', 1, 1),
    (2, 'Peitoral',    'Músculos do peitoral.',                          1, 2),
    (3, 'Dorsal',      'Músculos das costas (dorsais).',                 1, 3),
    (4, 'Bíceps',      'Músculos do bíceps.',                            1, 4),
    (5, 'Tríceps',     'Músculos do tríceps.',                           1, 5),
    (6, 'Ombros',      'Músculos dos ombros/deltoides.',                 1, 6),
    (7, 'Abdômen',     'Músculos abdominais e core.',                    1, 7),
    (8, 'Quadríceps',  'Músculos da parte frontal da coxa.',             1, 8),
    (9, 'Glúteos',     'Músculos glúteos.',                              1, 9),
    (10, 'Panturolha', 'Músculos da panturrilha.',                       1, 10);

-- Equipamentos
INSERT IGNORE INTO `tb_treino_equipamento` (`id`, `nome`, `descricao`, `ativo`, `ordem`) VALUES
    (1, 'Barra',   'Barra livre/olímpica.',           1, 1),
    (2, 'Halter',  'Halteres livres.',                1, 2),
    (3, 'Máquina', 'Máquinas/equipamentos guiados.',  1, 3),
    (4, 'Esteira', 'Esteira ergométrica.',            1, 4),
    (5, 'Corda',   'Corda de pular.',                 1, 5),
    (6, 'Nenhum',  'Peso corporal / sem equipamento.', 1, 6);

-- Vínculos grupo muscular <-> equipamento
INSERT IGNORE INTO `tb_treino_grupo_equipamento` (`grupo_id`, `equipamento_id`) VALUES
    -- Cárdio
    (1, 4), (1, 5), (1, 6),
    -- Peitoral
    (2, 1), (2, 2), (2, 3),
    -- Dorsal
    (3, 1), (3, 2), (3, 3),
    -- Bíceps
    (4, 1), (4, 2), (4, 3),
    -- Tríceps
    (5, 1), (5, 2), (5, 3),
    -- Ombros
    (6, 1), (6, 2), (6, 3),
    -- Abdômen
    (7, 3), (7, 6),
    -- Quadríceps
    (8, 1), (8, 2), (8, 3),
    -- Glúteos
    (9, 1), (9, 2), (9, 3),
    -- Panturolha
    (10, 1), (10, 2), (10, 3), (10, 6);

-- Músculos do mapa corporal (89 registros)
-- Fonte: public/assets/js/vendor/body-muscles/body-muscles.umd.min.js (body-muscles@1.0.0, Apache-2.0)
-- Extração: MUSCLE_MAP (Object.values, ordem da biblioteca) + MUSCLE_GROUPS (grupo_anatomico).
INSERT IGNORE INTO `tb_treino_musculo` (`id`, `codigo`, `nome`, `grupo_anatomico`, `vista`, `ativo`, `ordem`) VALUES
    (1, 'head', 'Head', 'Head & Neck', 'front', 1, 1),
    (2, 'face', 'Face', 'Head & Neck', 'front', 1, 2),
    (3, 'neck-right', 'Right Neck', 'Head & Neck', 'front', 1, 3),
    (4, 'neck-left', 'Left Neck', 'Head & Neck', 'front', 1, 4),
    (5, 'shoulder-front-left', 'Left Shoulder (Front)', 'Shoulders', 'front', 1, 5),
    (6, 'shoulder-side-left', 'Left Shoulder (Side)', 'Shoulders', 'front', 1, 6),
    (7, 'shoulder-front-right', 'Right Shoulder (Front)', 'Shoulders', 'front', 1, 7),
    (8, 'shoulder-side-right', 'Right Shoulder (Side)', 'Shoulders', 'front', 1, 8),
    (9, 'biceps-left', 'Left Biceps', 'Arms', 'front', 1, 9),
    (10, 'forearm-left', 'Left Forearm', 'Arms', 'front', 1, 10),
    (11, 'biceps-right', 'Right Biceps', 'Arms', 'front', 1, 11),
    (12, 'forearm-right', 'Right Forearm', 'Arms', 'front', 1, 12),
    (13, 'chest-upper-left', 'Left Upper Chest (Clavicular)', 'Chest', 'front', 1, 13),
    (14, 'chest-lower-left', 'Left Lower Chest (Sternal)', 'Chest', 'front', 1, 14),
    (15, 'chest-upper-right', 'Right Upper Chest (Clavicular)', 'Chest', 'front', 1, 15),
    (16, 'chest-lower-right', 'Right Lower Chest (Sternal)', 'Chest', 'front', 1, 16),
    (17, 'abs-upper-left', 'Left Abs (Upper)', 'Abdominals', 'front', 1, 17),
    (18, 'serratus-anterior-left', 'Left Serratus Anterior', 'Abdominals', 'front', 1, 18),
    (19, 'obliques-left', 'Left External Oblique', 'Abdominals', 'front', 1, 19),
    (20, 'abs-upper-right', 'Right Abs (Upper)', 'Abdominals', 'front', 1, 20),
    (21, 'abs-lower-right', 'Right Lower Abs', 'Abdominals', 'front', 1, 21),
    (22, 'abs-lower-left', 'Left Lower Abs', 'Abdominals', 'front', 1, 22),
    (23, 'serratus-anterior-right', 'Right Serratus Anterior', 'Abdominals', 'front', 1, 23),
    (24, 'obliques-right', 'Right External Oblique', 'Abdominals', 'front', 1, 24),
    (25, 'hip-flexor-right', 'Right Groin / Hip Flexors', 'Legs', 'front', 1, 25),
    (26, 'hip-flexor-left', 'Left Groin / Hip Flexors', 'Legs', 'front', 1, 26),
    (27, 'quads-left', 'Left Quadriceps', 'Legs', 'front', 1, 27),
    (28, 'adductors-left', 'Left Adductors', 'Legs', 'front', 1, 28),
    (29, 'foot-left', 'Left Foot', 'Hands & Feet', 'front', 1, 29),
    (30, 'tibialis-anterior-left', 'Left Tibialis Anterior', 'Legs', 'front', 1, 30),
    (31, 'knee-left', 'Left Knee', 'Legs', 'front', 1, 31),
    (32, 'quads-right', 'Right Quadriceps', 'Legs', 'front', 1, 32),
    (33, 'adductors-right', 'Right Adductors', 'Legs', 'front', 1, 33),
    (34, 'foot-right', 'Right Foot', 'Hands & Feet', 'front', 1, 34),
    (35, 'tibialis-anterior-right', 'Right Tibialis Anterior', 'Legs', 'front', 1, 35),
    (36, 'knee-right', 'Right Knee', 'Legs', 'front', 1, 36),
    (37, 'elbow-right', 'Right Elbow', 'Arms', 'front', 1, 37),
    (38, 'hand-right', 'Right Hand', 'Hands & Feet', 'front', 1, 38),
    (39, 'elbow-left', 'Left Elbow', 'Arms', 'front', 1, 39),
    (40, 'hand-left', 'Left Hand', 'Hands & Feet', 'front', 1, 40),
    (41, 'head-back', 'Head (Posterior)', 'Head & Neck', 'back', 1, 41),
    (42, 'nape', 'Nape', 'Head & Neck', 'back', 1, 42),
    (43, 'traps-upper-left', 'Left Trapezius (Upper)', 'Shoulders', 'back', 1, 43),
    (44, 'traps-mid-left', 'Left Trapezius (Mid)', 'Shoulders', 'back', 1, 44),
    (45, 'traps-lower-left', 'Left Trapezius (Lower)', 'Shoulders', 'back', 1, 45),
    (46, 'traps-upper-right', 'Right Trapezius (Upper)', 'Shoulders', 'back', 1, 46),
    (47, 'traps-mid-right', 'Right Trapezius (Mid)', 'Shoulders', 'back', 1, 47),
    (48, 'traps-lower-right', 'Right Trapezius (Lower)', 'Shoulders', 'back', 1, 48),
    (49, 'lats-upper-left', 'Left Lats (Upper)', 'Back', 'back', 1, 49),
    (50, 'deltoid-rear-left', 'Left Rear Deltoid', 'Shoulders', 'back', 1, 50),
    (51, 'lats-mid-left', 'Left Lats (Mid)', 'Back', 'back', 1, 51),
    (52, 'lats-lower-left', 'Left Lats (Lower)', 'Back', 'back', 1, 52),
    (53, 'deltoid-rear-right', 'Right Rear Deltoid', 'Shoulders', 'back', 1, 53),
    (54, 'lats-upper-right', 'Right Lats (Upper)', 'Back', 'back', 1, 54),
    (55, 'lats-mid-right', 'Right Lats (Mid)', 'Back', 'back', 1, 55),
    (56, 'lats-lower-right', 'Right Lats (Lower)', 'Back', 'back', 1, 56),
    (57, 'triceps-long-left', 'Left Triceps (Long Head)', 'Arms', 'back', 1, 57),
    (58, 'triceps-lateral-left', 'Left Triceps (Lateral Head)', 'Arms', 'back', 1, 58),
    (59, 'hand-back-left', 'Left Hand (Back)', 'Hands & Feet', 'back', 1, 59),
    (60, 'forearm-flexors-left', 'Forearm Flexors Left', 'Arms', 'back', 1, 60),
    (61, 'forearm-extensors-left', 'Forearm Extensors Left', 'Arms', 'back', 1, 61),
    (62, 'triceps-long-right', 'Right Triceps (Long Head)', 'Arms', 'back', 1, 62),
    (63, 'triceps-lateral-right', 'Right Triceps (Lateral Head)', 'Arms', 'back', 1, 63),
    (64, 'hand-back-right', 'Right Hand (Back)', 'Hands & Feet', 'back', 1, 64),
    (65, 'forearm-flexors-right', 'Forearm Flexors Right', 'Arms', 'back', 1, 65),
    (66, 'forearm-extensors-right', 'Forearm Extensors Right', 'Arms', 'back', 1, 66),
    (67, 'spine', 'Spine', 'Back', 'back', 1, 67),
    (68, 'lower-back-erectors-left', 'Erector Spinae Left', 'Back', 'back', 1, 68),
    (69, 'lower-back-ql-left', 'Quadratus Lumborum Left', 'Back', 'back', 1, 69),
    (70, 'lower-back-erectors-right', 'Erector Spinae Right', 'Back', 'back', 1, 70),
    (71, 'lower-back-ql-right', 'Quadratus Lumborum Right', 'Back', 'back', 1, 71),
    (72, 'gluteus-medius-left', 'Gluteus Medius Left', 'Back', 'back', 1, 72),
    (73, 'gluteus-maximus-left', 'Gluteus Maximus Left', 'Back', 'back', 1, 73),
    (74, 'gluteus-medius-right', 'Gluteus Medius Right', 'Back', 'back', 1, 74),
    (75, 'gluteus-maximus-right', 'Gluteus Maximus Right', 'Back', 'back', 1, 75),
    (76, 'knee-back-left', 'Left Back Knee', 'Legs', 'back', 1, 76),
    (77, 'knee-back-right', 'Right Back Knee', 'Legs', 'back', 1, 77),
    (78, 'calves-gastroc-medial-left', 'Gastrocnemius Medial Left', 'Legs', 'back', 1, 78),
    (79, 'calves-gastroc-lateral-left', 'Gastrocnemius Lateral Left', 'Legs', 'back', 1, 79),
    (80, 'calves-soleus-left', 'Soleus Left', 'Legs', 'back', 1, 80),
    (81, 'calves-gastroc-medial-right', 'Gastrocnemius Medial Right', 'Legs', 'back', 1, 81),
    (82, 'calves-gastroc-lateral-right', 'Gastrocnemius Lateral Right', 'Legs', 'back', 1, 82),
    (83, 'calves-soleus-right', 'Soleus Right', 'Legs', 'back', 1, 83),
    (84, 'foot-back-left', 'Left Foot (Back)', 'Hands & Feet', 'back', 1, 84),
    (85, 'hamstrings-medial-left', 'Medial Hamstrings (Semis) Left', 'Legs', 'back', 1, 85),
    (86, 'hamstrings-lateral-left', 'Lateral Hamstrings (Biceps) Left', 'Legs', 'back', 1, 86),
    (87, 'foot-back-right', 'Right Foot (Back)', 'Hands & Feet', 'back', 1, 87),
    (88, 'hamstrings-medial-right', 'Medial Hamstrings (Semis) Right', 'Legs', 'back', 1, 88),
    (89, 'hamstrings-lateral-right', 'Lateral Hamstrings (Biceps) Right', 'Legs', 'back', 1, 89);

-- Exercícios de exemplo (cobrem os 3 casos do contrato)
-- 1) Supino reto na barra: carga + repetições + séries
-- 2) Corrida/Caminhada: tempo + distância (sem séries)
-- 3) Pular corda: tempo + séries
INSERT IGNORE INTO `tb_treino_exercicio`
    (`id`, `nome`, `grupo_muscular_id`, `equipamento_id`, `carga`, `repeticoes`, `tempo`, `distancia`, `series`, `ativo`, `ordem`)
VALUES
    (1, 'Supino reto na barra', 2, 1, 1, 1, 0, 0, 1, 1, 1),
    (2, 'Corrida/Caminhada',    1, 4, 0, 0, 1, 1, 0, 1, 2),
    (3, 'Pular corda',          1, 5, 0, 0, 1, 0, 1, 1, 3);

-- Mapeamento muscular de exemplo (Supino reto na barra)
INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`) VALUES
    (1, 13, 'primario',   10),
    (1, 14, 'primario',    9),
    (1, 15, 'primario',   10),
    (1, 16, 'primario',    9),
    (1, 5,  'secundario',  5),
    (1, 7,  'secundario',  5),
    (1, 57, 'secundario',  6),
    (1, 62, 'secundario',  6);

-- ============================================================
-- Rollback (comentado) — NÃO EXECUTAR SEM CONFIRMAÇÃO EXPLÍCITA
-- Ordem inversa de dependências. Executar manualmente apenas
-- em ambiente autorizado, após backup e confirmação.
-- ATENÇÃO: DDL causa commit implícito no MariaDB.
-- ============================================================
-- DROP TABLE IF EXISTS `tb_treino_exercicio_musculo`;
-- DROP TABLE IF EXISTS `tb_treino_exercicio`;
-- DROP TABLE IF EXISTS `tb_treino_musculo`;
-- DROP TABLE IF EXISTS `tb_treino_grupo_equipamento`;
-- DROP TABLE IF EXISTS `tb_treino_equipamento`;
-- DROP TABLE IF EXISTS `tb_treino_grupo_muscular`;

-- ============================================================
-- Módulo: Treinamentos > Configurações
-- Vínculo de grupos musculares com músculos do body-muscles,
-- grupos trabalhados por exercício (primário/secundário) e
-- tradução dos nomes dos músculos para português.
-- Executar depois de treino_catalogo.sql.
-- ============================================================

USE `jw_admin`;

-- ------------------------------------------------------------
-- 1) Vínculo N:N grupo muscular <-> músculo da biblioteca
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tb_treino_grupo_musculo` (
    `grupo_id` INT UNSIGNED NOT NULL,
    `musculo_id` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`grupo_id`, `musculo_id`),
    KEY `idx_treino_grupo_musculo_musculo` (`musculo_id`),
    CONSTRAINT `fk_treino_grupo_musculo_grupo`
        FOREIGN KEY (`grupo_id`) REFERENCES `tb_treino_grupo_muscular` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_treino_grupo_musculo_musculo`
        FOREIGN KEY (`musculo_id`) REFERENCES `tb_treino_musculo` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 2) Vínculo N:N exercício <-> grupo muscular trabalhado
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tb_treino_exercicio_grupo` (
    `exercicio_id` INT UNSIGNED NOT NULL,
    `grupo_id` INT UNSIGNED NOT NULL,
    `papel` ENUM('primario', 'secundario') NOT NULL DEFAULT 'primario',
    PRIMARY KEY (`exercicio_id`, `grupo_id`),
    KEY `idx_treino_exercicio_grupo_grupo` (`grupo_id`, `papel`),
    CONSTRAINT `fk_treino_exercicio_grupo_exercicio`
        FOREIGN KEY (`exercicio_id`) REFERENCES `tb_treino_exercicio` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_treino_exercicio_grupo_grupo`
        FOREIGN KEY (`grupo_id`) REFERENCES `tb_treino_grupo_muscular` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 3) Backfill: exercícios existentes com grupo principal viram primário
-- ------------------------------------------------------------
INSERT IGNORE INTO `tb_treino_exercicio_grupo` (`exercicio_id`, `grupo_id`, `papel`)
SELECT `id`, `grupo_muscular_id`, 'primario'
  FROM `tb_treino_exercicio`
 WHERE `grupo_muscular_id` IS NOT NULL;

-- ------------------------------------------------------------
-- 4) Tradução dos nomes dos músculos (body-muscles)
-- ------------------------------------------------------------
UPDATE `tb_treino_musculo`
   SET `nome` = CASE `codigo`
        WHEN 'head' THEN 'Cabeça'
        WHEN 'face' THEN 'Face'
        WHEN 'neck-right' THEN 'Pescoço direito'
        WHEN 'neck-left' THEN 'Pescoço esquerdo'
        WHEN 'shoulder-front-left' THEN 'Ombro anterior esquerdo'
        WHEN 'shoulder-side-left' THEN 'Ombro lateral esquerdo'
        WHEN 'shoulder-front-right' THEN 'Ombro anterior direito'
        WHEN 'shoulder-side-right' THEN 'Ombro lateral direito'
        WHEN 'biceps-left' THEN 'Bíceps esquerdo'
        WHEN 'forearm-left' THEN 'Antebraço esquerdo'
        WHEN 'biceps-right' THEN 'Bíceps direito'
        WHEN 'forearm-right' THEN 'Antebraço direito'
        WHEN 'chest-upper-left' THEN 'Peitoral superior esquerdo (clavicular)'
        WHEN 'chest-lower-left' THEN 'Peitoral inferior esquerdo (esternal)'
        WHEN 'chest-upper-right' THEN 'Peitoral superior direito (clavicular)'
        WHEN 'chest-lower-right' THEN 'Peitoral inferior direito (esternal)'
        WHEN 'abs-upper-left' THEN 'Abdômen superior esquerdo'
        WHEN 'serratus-anterior-left' THEN 'Serrátil anterior esquerdo'
        WHEN 'obliques-left' THEN 'Oblíquo externo esquerdo'
        WHEN 'abs-upper-right' THEN 'Abdômen superior direito'
        WHEN 'abs-lower-right' THEN 'Abdômen inferior direito'
        WHEN 'abs-lower-left' THEN 'Abdômen inferior esquerdo'
        WHEN 'serratus-anterior-right' THEN 'Serrátil anterior direito'
        WHEN 'obliques-right' THEN 'Oblíquo externo direito'
        WHEN 'hip-flexor-right' THEN 'Virilha / flexores do quadril direitos'
        WHEN 'hip-flexor-left' THEN 'Virilha / flexores do quadril esquerdos'
        WHEN 'quads-left' THEN 'Quadríceps esquerdo'
        WHEN 'adductors-left' THEN 'Adutores esquerdos'
        WHEN 'foot-left' THEN 'Pé esquerdo'
        WHEN 'tibialis-anterior-left' THEN 'Tibial anterior esquerdo'
        WHEN 'knee-left' THEN 'Joelho esquerdo'
        WHEN 'quads-right' THEN 'Quadríceps direito'
        WHEN 'adductors-right' THEN 'Adutores direitos'
        WHEN 'foot-right' THEN 'Pé direito'
        WHEN 'tibialis-anterior-right' THEN 'Tibial anterior direito'
        WHEN 'knee-right' THEN 'Joelho direito'
        WHEN 'elbow-right' THEN 'Cotovelo direito'
        WHEN 'hand-right' THEN 'Mão direita'
        WHEN 'elbow-left' THEN 'Cotovelo esquerdo'
        WHEN 'hand-left' THEN 'Mão esquerda'
        WHEN 'head-back' THEN 'Cabeça (posterior)'
        WHEN 'nape' THEN 'Nuca'
        WHEN 'traps-upper-left' THEN 'Trapézio superior esquerdo'
        WHEN 'traps-mid-left' THEN 'Trapézio médio esquerdo'
        WHEN 'traps-lower-left' THEN 'Trapézio inferior esquerdo'
        WHEN 'traps-upper-right' THEN 'Trapézio superior direito'
        WHEN 'traps-mid-right' THEN 'Trapézio médio direito'
        WHEN 'traps-lower-right' THEN 'Trapézio inferior direito'
        WHEN 'lats-upper-left' THEN 'Latíssimo do dorso superior esquerdo'
        WHEN 'deltoid-rear-left' THEN 'Deltoide posterior esquerdo'
        WHEN 'lats-mid-left' THEN 'Latíssimo do dorso médio esquerdo'
        WHEN 'lats-lower-left' THEN 'Latíssimo do dorso inferior esquerdo'
        WHEN 'deltoid-rear-right' THEN 'Deltoide posterior direito'
        WHEN 'lats-upper-right' THEN 'Latíssimo do dorso superior direito'
        WHEN 'lats-mid-right' THEN 'Latíssimo do dorso médio direito'
        WHEN 'lats-lower-right' THEN 'Latíssimo do dorso inferior direito'
        WHEN 'triceps-long-left' THEN 'Tríceps cabeça longa esquerdo'
        WHEN 'triceps-lateral-left' THEN 'Tríceps cabeça lateral esquerdo'
        WHEN 'hand-back-left' THEN 'Mão esquerda (dorso)'
        WHEN 'forearm-flexors-left' THEN 'Flexores do antebraço esquerdos'
        WHEN 'forearm-extensors-left' THEN 'Extensores do antebraço esquerdos'
        WHEN 'triceps-long-right' THEN 'Tríceps cabeça longa direito'
        WHEN 'triceps-lateral-right' THEN 'Tríceps cabeça lateral direito'
        WHEN 'hand-back-right' THEN 'Mão direita (dorso)'
        WHEN 'forearm-flexors-right' THEN 'Flexores do antebraço direitos'
        WHEN 'forearm-extensors-right' THEN 'Extensores do antebraço direitos'
        WHEN 'spine' THEN 'Coluna'
        WHEN 'lower-back-erectors-left' THEN 'Eretor da espinha esquerdo'
        WHEN 'lower-back-ql-left' THEN 'Quadrado lombar esquerdo'
        WHEN 'lower-back-erectors-right' THEN 'Eretor da espinha direito'
        WHEN 'lower-back-ql-right' THEN 'Quadrado lombar direito'
        WHEN 'gluteus-medius-left' THEN 'Glúteo médio esquerdo'
        WHEN 'gluteus-maximus-left' THEN 'Glúteo máximo esquerdo'
        WHEN 'gluteus-medius-right' THEN 'Glúteo médio direito'
        WHEN 'gluteus-maximus-right' THEN 'Glúteo máximo direito'
        WHEN 'knee-back-left' THEN 'Parte posterior do joelho esquerdo'
        WHEN 'knee-back-right' THEN 'Parte posterior do joelho direito'
        WHEN 'calves-gastroc-medial-left' THEN 'Gastrocnêmio medial esquerdo'
        WHEN 'calves-gastroc-lateral-left' THEN 'Gastrocnêmio lateral esquerdo'
        WHEN 'calves-soleus-left' THEN 'Sóleo esquerdo'
        WHEN 'calves-gastroc-medial-right' THEN 'Gastrocnêmio medial direito'
        WHEN 'calves-gastroc-lateral-right' THEN 'Gastrocnêmio lateral direito'
        WHEN 'calves-soleus-right' THEN 'Sóleo direito'
        WHEN 'foot-back-left' THEN 'Pé esquerdo (posterior)'
        WHEN 'hamstrings-medial-left' THEN 'Isquiotibiais mediais esquerdos'
        WHEN 'hamstrings-lateral-left' THEN 'Isquiotibiais laterais esquerdos'
        WHEN 'foot-back-right' THEN 'Pé direito (posterior)'
        WHEN 'hamstrings-medial-right' THEN 'Isquiotibiais mediais direitos'
        WHEN 'hamstrings-lateral-right' THEN 'Isquiotibiais laterais direitos'
        ELSE `nome`
    END
 WHERE `codigo` IN (
    'head', 'face', 'neck-right', 'neck-left', 'shoulder-front-left', 'shoulder-side-left',
    'shoulder-front-right', 'shoulder-side-right', 'biceps-left', 'forearm-left', 'biceps-right',
    'forearm-right', 'chest-upper-left', 'chest-lower-left', 'chest-upper-right',
    'chest-lower-right', 'abs-upper-left', 'serratus-anterior-left', 'obliques-left',
    'abs-upper-right', 'abs-lower-right', 'abs-lower-left', 'serratus-anterior-right',
    'obliques-right', 'hip-flexor-right', 'hip-flexor-left', 'quads-left', 'adductors-left',
    'foot-left', 'tibialis-anterior-left', 'knee-left', 'quads-right', 'adductors-right',
    'foot-right', 'tibialis-anterior-right', 'knee-right', 'elbow-right', 'hand-right',
    'elbow-left', 'hand-left', 'head-back', 'nape', 'traps-upper-left', 'traps-mid-left',
    'traps-lower-left', 'traps-upper-right', 'traps-mid-right', 'traps-lower-right',
    'lats-upper-left', 'deltoid-rear-left', 'lats-mid-left', 'lats-lower-left',
    'deltoid-rear-right', 'lats-upper-right', 'lats-mid-right', 'lats-lower-right',
    'triceps-long-left', 'triceps-lateral-left', 'hand-back-left', 'forearm-flexors-left',
    'forearm-extensors-left', 'triceps-long-right', 'triceps-lateral-right', 'hand-back-right',
    'forearm-flexors-right', 'forearm-extensors-right', 'spine', 'lower-back-erectors-left',
    'lower-back-ql-left', 'lower-back-erectors-right', 'lower-back-ql-right',
    'gluteus-medius-left', 'gluteus-maximus-left', 'gluteus-medius-right',
    'gluteus-maximus-right', 'knee-back-left', 'knee-back-right', 'calves-gastroc-medial-left',
    'calves-gastroc-lateral-left', 'calves-soleus-left', 'calves-gastroc-medial-right',
    'calves-gastroc-lateral-right', 'calves-soleus-right', 'foot-back-left',
    'hamstrings-medial-left', 'hamstrings-lateral-left', 'foot-back-right',
    'hamstrings-medial-right', 'hamstrings-lateral-right'
 );

-- ============================================================
-- Rollback (executar apenas com confirmação explícita):
-- DROP TABLE `tb_treino_exercicio_grupo`;
-- DROP TABLE `tb_treino_grupo_musculo`;
-- ============================================================

-- 5) Seeds de vínculo grupo <-> músculo (grupos de exemplo)
-- ------------------------------------------------------------
INSERT IGNORE INTO `tb_treino_grupo_musculo` (`grupo_id`, `musculo_id`)
SELECT g.id, m.id
  FROM `tb_treino_grupo_muscular` g
  JOIN `tb_treino_musculo` m
 WHERE (g.nome = 'Cárdio' AND m.codigo IN (
            'quads-left','quads-right','hamstrings-medial-left','hamstrings-lateral-left',
            'hamstrings-medial-right','hamstrings-lateral-right',
            'calves-gastroc-medial-left','calves-gastroc-lateral-left','calves-soleus-left',
            'calves-gastroc-medial-right','calves-gastroc-lateral-right','calves-soleus-right'
        ))
    OR (g.nome = 'Peitoral' AND m.codigo IN (
            'chest-upper-left','chest-lower-left','chest-upper-right','chest-lower-right'
        ))
    OR (g.nome = 'Dorsal' AND m.codigo IN (
            'lats-upper-left','lats-mid-left','lats-lower-left',
            'lats-upper-right','lats-mid-right','lats-lower-right',
            'traps-upper-left','traps-mid-left','traps-lower-left',
            'traps-upper-right','traps-mid-right','traps-lower-right',
            'spine','lower-back-erectors-left','lower-back-erectors-right'
        ))
    OR (g.nome = 'Bíceps' AND m.codigo IN (
            'biceps-left','biceps-right','forearm-left','forearm-right'
        ))
    OR (g.nome = 'Tríceps' AND m.codigo IN (
            'triceps-long-left','triceps-lateral-left',
            'triceps-long-right','triceps-lateral-right'
        ))
    OR (g.nome = 'Ombros' AND m.codigo IN (
            'shoulder-front-left','shoulder-side-left',
            'shoulder-front-right','shoulder-side-right',
            'deltoid-rear-left','deltoid-rear-right'
        ))
    OR (g.nome = 'Abdômen' AND m.codigo IN (
            'abs-upper-left','abs-lower-left','abs-upper-right','abs-lower-right',
            'obliques-left','obliques-right','serratus-anterior-left','serratus-anterior-right'
        ))
    OR (g.nome = 'Quadríceps' AND m.codigo IN (
            'quads-left','quads-right','adductors-left','adductors-right'
        ))
    OR (g.nome = 'Glúteos' AND m.codigo IN (
            'gluteus-medius-left','gluteus-maximus-left',
            'gluteus-medius-right','gluteus-maximus-right'
        ))
    OR (g.nome = 'Panturolha' AND m.codigo IN (
            'calves-gastroc-medial-left','calves-gastroc-lateral-left','calves-soleus-left',
            'calves-gastroc-medial-right','calves-gastroc-lateral-right','calves-soleus-right'
        ));

-- Supino de exemplo: Ombros e Tríceps como grupos secundários (compatível com os músculos seed).
INSERT IGNORE INTO `tb_treino_exercicio_grupo` (`exercicio_id`, `grupo_id`, `papel`)
SELECT e.id, g.id, 'secundario'
  FROM `tb_treino_exercicio` e
  JOIN `tb_treino_grupo_muscular` g ON g.nome IN ('Ombros', 'Tríceps')
 WHERE e.nome = 'Supino reto na barra';

-- ============================================================
