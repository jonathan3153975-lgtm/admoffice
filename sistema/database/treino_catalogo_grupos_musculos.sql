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

-- ------------------------------------------------------------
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
-- Rollback (executar apenas com confirmação explícita):
-- DROP TABLE `tb_treino_exercicio_grupo`;
-- DROP TABLE `tb_treino_grupo_musculo`;
-- ============================================================
