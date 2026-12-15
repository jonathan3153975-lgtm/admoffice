-- ============================================================
-- Seed: Exercícios por grupo muscular (5 por grupo)
-- Prioriza: Polia (Máquina), Barra, Halteres
-- Execute após treino_catalogo.sql e treino_catalogo_grupos_musculos.sql
-- ============================================================

USE `jw_admin`;

-- Mapeamento de IDs (conforme seed base):
-- Grupos: 1=Cárdio, 2=Peitoral, 3=Dorsal, 4=Bíceps, 5=Tríceps, 6=Ombros, 7=Abdômen, 8=Quadríceps, 9=Glúteos, 10=Panturrilha
-- Equipamentos: 1=Barra, 2=Halter, 3=Máquina (inclui polia), 4=Esteira, 5=Corda, 6=Nenhum

-- ------------------------------------------------------------
-- 1) PEITORAL (grupo_id = 2)
-- ------------------------------------------------------------
INSERT IGNORE INTO `tb_treino_exercicio`
    (`nome`, `grupo_muscular_id`, `equipamento_id`, `carga`, `repeticoes`, `tempo`, `distancia`, `series`, `ativo`, `ordem`)
VALUES
    ('Supino reto na barra',                   2, 1, 1, 1, 0, 0, 1, 1, 1),
    ('Supino inclinado com halteres',          2, 2, 1, 1, 0, 0, 1, 1, 2),
    ('Crucifixo na polia alta',                2, 3, 1, 1, 0, 0, 1, 1, 3),
    ('Supino declinado na barra',              2, 1, 1, 1, 0, 0, 1, 1, 4),
    ('Crucifixo inverso na polia (peito)',     2, 3, 1, 1, 0, 0, 1, 1, 5);

-- ------------------------------------------------------------
-- 2) DORSAL (grupo_id = 3)
-- ------------------------------------------------------------
INSERT IGNORE INTO `tb_treino_exercicio`
    (`nome`, `grupo_muscular_id`, `equipamento_id`, `carga`, `repeticoes`, `tempo`, `distancia`, `series`, `ativo`, `ordem`)
VALUES
    ('Puxada frontal na polia (pegada aberta)', 3, 3, 1, 1, 0, 0, 1, 1, 1),
    ('Remada curvada na barra',                 3, 1, 1, 1, 0, 0, 1, 1, 2),
    ('Remada unilateral com halter',            3, 2, 1, 1, 0, 0, 1, 1, 3),
    ('Puxada na polia pegada neutra',           3, 3, 1, 1, 0, 0, 1, 1, 4),
    ('Remada cavalinho na barra (T-bar)',       3, 1, 1, 1, 0, 0, 1, 1, 5);

-- ------------------------------------------------------------
-- 3) BÍCEPS (grupo_id = 4)
-- ------------------------------------------------------------
INSERT IGNORE INTO `tb_treino_exercicio`
    (`nome`, `grupo_muscular_id`, `equipamento_id`, `carga`, `repeticoes`, `tempo`, `distancia`, `series`, `ativo`, `ordem`)
VALUES
    ('Rosca direta na barra',                   4, 1, 1, 1, 0, 0, 1, 1, 1),
    ('Rosca alternada com halteres',            4, 2, 1, 1, 0, 0, 1, 1, 2),
    ('Rosca na polia baixa (pegada supinada)',  4, 3, 1, 1, 0, 0, 1, 1, 3),
    ('Rosca martelo com halteres',              4, 2, 1, 1, 0, 0, 1, 1, 4),
    ('Rosca concentrada no cabo (polia)',       4, 3, 1, 1, 0, 0, 1, 1, 5);

-- ------------------------------------------------------------
-- 4) TRÍCEPS (grupo_id = 5)
-- ------------------------------------------------------------
INSERT IGNORE INTO `tb_treino_exercicio`
    (`nome`, `grupo_muscular_id`, `equipamento_id`, `carga`, `repeticoes`, `tempo`, `distancia`, `series`, `ativo`, `ordem`)
VALUES
    ('Tríceps testa na barra (EZ)',             5, 1, 1, 1, 0, 0, 1, 1, 1),
    ('Tríceps pulley na polia alta',            5, 3, 1, 1, 0, 0, 1, 1, 2),
    ('Tríceps francês com halter (unilateral)', 5, 2, 1, 1, 0, 0, 1, 1, 3),
    ('Tríceps banco (mergulho entre bancos)',   5, 6, 1, 1, 0, 0, 1, 1, 4),
    ('Tríceps kickback na polia baixa',         5, 3, 1, 1, 0, 0, 1, 1, 5);

-- ------------------------------------------------------------
-- 5) OMBROS (grupo_id = 6)
-- ------------------------------------------------------------
INSERT IGNORE INTO `tb_treino_exercicio`
    (`nome`, `grupo_muscular_id`, `equipamento_id`, `carga`, `repeticoes`, `tempo`, `distancia`, `series`, `ativo`, `ordem`)
VALUES
    ('Desenvolvimento militar na barra',        6, 1, 1, 1, 0, 0, 1, 1, 1),
    ('Desenvolvimento com halteres (sentado)',  6, 2, 1, 1, 0, 0, 1, 1, 2),
    ('Elevação lateral na polia (unilateral)',  6, 3, 1, 1, 0, 0, 1, 1, 3),
    ('Elevação frontal com halteres',           6, 2, 1, 1, 0, 0, 1, 1, 4),
    ('Remada alta na barra (pegada aberta)',    6, 1, 1, 1, 0, 0, 1, 1, 5);

-- ------------------------------------------------------------
-- 6) ABDÔMEN (grupo_id = 7)
-- ------------------------------------------------------------
INSERT IGNORE INTO `tb_treino_exercicio`
    (`nome`, `grupo_muscular_id`, `equipamento_id`, `carga`, `repeticoes`, `tempo`, `distancia`, `series`, `ativo`, `ordem`)
VALUES
    ('Abdominal na polia alta (crunch)',        7, 3, 1, 1, 0, 0, 1, 1, 1),
    ('Prancha abdominal (isométrico)',          7, 6, 0, 0, 1, 0, 1, 1, 2),
    ('Elevação de pernas na barra fixa',        7, 1, 0, 1, 0, 0, 1, 1, 3),
    ('Abdominal bicicleta (solo)',              7, 6, 0, 1, 0, 0, 1, 1, 4),
    ('Rotação russa com halter (Russian twist)',7, 2, 1, 1, 0, 0, 1, 1, 5);

-- ------------------------------------------------------------
-- 7) QUADRÍCEPS (grupo_id = 8)
-- ------------------------------------------------------------
INSERT IGNORE INTO `tb_treino_exercicio`
    (`nome`, `grupo_muscular_id`, `equipamento_id`, `carga`, `repeticoes`, `tempo`, `distancia`, `series`, `ativo`, `ordem`)
VALUES
    ('Agachamento livre na barra (back squat)', 8, 1, 1, 1, 0, 0, 1, 1, 1),
    ('Leg press 45°',                           8, 3, 1, 1, 0, 0, 1, 1, 2),
    ('Agachamento búlgaro com halteres',        8, 2, 1, 1, 0, 0, 1, 1, 3),
    ('Cadeira extensora (máquina)',             8, 3, 1, 1, 0, 0, 1, 1, 4),
    ('Agachamento frontal na barra (front squat)',8, 1, 1, 1, 0, 0, 1, 1, 5);

-- ------------------------------------------------------------
-- 8) GLÚTEOS (grupo_id = 9)
-- ------------------------------------------------------------
INSERT IGNORE INTO `tb_treino_exercicio`
    (`nome`, `grupo_muscular_id`, `equipamento_id`, `carga`, `repeticoes`, `tempo`, `distancia`, `series`, `ativo`, `ordem`)
VALUES
    ('Elevação pélvica na barra (hip thrust)',  9, 1, 1, 1, 0, 0, 1, 1, 1),
    ('Stiff com halteres',                      9, 2, 1, 1, 0, 0, 1, 1, 2),
    ('Glúteo na polia baixa (kickback)',        9, 3, 1, 1, 0, 0, 1, 1, 3),
    ('Agachamento sumô na barra',               9, 1, 1, 1, 0, 0, 1, 1, 4),
    ('Abdução de quadril na máquina',           9, 3, 1, 1, 0, 0, 1, 1, 5);

-- ------------------------------------------------------------
-- 9) PANTURRILHA (grupo_id = 10)
-- ------------------------------------------------------------
INSERT IGNORE INTO `tb_treino_exercicio`
    (`nome`, `grupo_muscular_id`, `equipamento_id`, `carga`, `repeticoes`, `tempo`, `distancia`, `series`, `ativo`, `ordem`)
VALUES
    ('Elevação de panturrilha em pé na máquina',   10, 3, 1, 1, 0, 0, 1, 1, 1),
    ('Elevação de panturrilha sentado (máquina)',  10, 3, 1, 1, 0, 0, 1, 1, 2),
    ('Panturrilha no leg press (donkey calf)',     10, 3, 1, 1, 0, 0, 1, 1, 3),
    ('Elevação de panturrilha com halteres (em pé)',10, 2, 1, 1, 0, 0, 1, 1, 4),
    ('Panturrilha na barra (Smith machine)',       10, 1, 1, 1, 0, 0, 1, 1, 5);

-- ------------------------------------------------------------
-- Vínculos exercício <-> grupo muscular trabalhado (primário/secundário)
-- Usa INSERT IGNORE para evitar duplicatas; IDs de exercício são AUTO_INCREMENT.
-- Ajuste os IDs conforme necessário se a tabela já tiver dados.
-- ------------------------------------------------------------

-- Peitoral (exercícios 1-5 acima → IDs assumidos 4-8 após os 3 exemplos)
-- Exemplos: Supino reto já existe como ID 1 (peitoral primário, ombros/tríceps secundário)

-- Inserção genérica usando subselect por nome (mais seguro):
INSERT IGNORE INTO `tb_treino_exercicio_grupo` (`exercicio_id`, `grupo_id`, `papel`)
SELECT e.id, 2, 'primario'
FROM `tb_treino_exercicio` e
WHERE e.nome IN (
    'Supino reto na barra',
    'Supino inclinado com halteres',
    'Crucifixo na polia alta',
    'Supino declinado na barra',
    'Crucifixo inverso na polia (peito)'
);

INSERT IGNORE INTO `tb_treino_exercicio_grupo` (`exercicio_id`, `grupo_id`, `papel`)
SELECT e.id, 6, 'secundario'
FROM `tb_treino_exercicio` e
WHERE e.nome IN (
    'Supino reto na barra',
    'Supino inclinado com halteres',
    'Supino declinado na barra'
);

INSERT IGNORE INTO `tb_treino_exercicio_grupo` (`exercicio_id`, `grupo_id`, `papel`)
SELECT e.id, 5, 'secundario'
FROM `tb_treino_exercicio` e
WHERE e.nome IN (
    'Supino reto na barra',
    'Supino inclinado com halteres',
    'Supino declinado na barra'
);

-- Dorsal (grupo 3)
INSERT IGNORE INTO `tb_treino_exercicio_grupo` (`exercicio_id`, `grupo_id`, `papel`)
SELECT e.id, 3, 'primario'
FROM `tb_treino_exercicio` e
WHERE e.nome IN (
    'Puxada frontal na polia (pegada aberta)',
    'Remada curvada na barra',
    'Remada unilateral com halter',
    'Puxada na polia pegada neutra',
    'Remada cavalinho na barra (T-bar)'
);

INSERT IGNORE INTO `tb_treino_exercicio_grupo` (`exercicio_id`, `grupo_id`, `papel`)
SELECT e.id, 4, 'secundario'
FROM `tb_treino_exercicio` e
WHERE e.nome IN (
    'Puxada frontal na polia (pegada aberta)',
    'Remada curvada na barra',
    'Remada unilateral com halter',
    'Puxada na polia pegada neutra',
    'Remada cavalinho na barra (T-bar)'
);

-- Bíceps (grupo 4)
INSERT IGNORE INTO `tb_treino_exercicio_grupo` (`exercicio_id`, `grupo_id`, `papel`)
SELECT e.id, 4, 'primario'
FROM `tb_treino_exercicio` e
WHERE e.nome IN (
    'Rosca direta na barra',
    'Rosca alternada com halteres',
    'Rosca na polia baixa (pegada supinada)',
    'Rosca martelo com halteres',
    'Rosca concentrada no cabo (polia)'
);

-- Tríceps (grupo 5)
INSERT IGNORE INTO `tb_treino_exercicio_grupo` (`exercicio_id`, `grupo_id`, `papel`)
SELECT e.id, 5, 'primario'
FROM `tb_treino_exercicio` e
WHERE e.nome IN (
    'Tríceps testa na barra (EZ)',
    'Tríceps pulley na polia alta',
    'Tríceps francês com halter (unilateral)',
    'Tríceps banco (mergulho entre bancos)',
    'Tríceps kickback na polia baixa'
);

-- Ombros (grupo 6)
INSERT IGNORE INTO `tb_treino_exercicio_grupo` (`exercicio_id`, `grupo_id`, `papel`)
SELECT e.id, 6, 'primario'
FROM `tb_treino_exercicio` e
WHERE e.nome IN (
    'Desenvolvimento militar na barra',
    'Desenvolvimento com halteres (sentado)',
    'Elevação lateral na polia (unilateral)',
    'Elevação frontal com halteres',
    'Remada alta na barra (pegada aberta)'
);

INSERT IGNORE INTO `tb_treino_exercicio_grupo` (`exercicio_id`, `grupo_id`, `papel`)
SELECT e.id, 5, 'secundario'
FROM `tb_treino_exercicio` e
WHERE e.nome IN (
    'Desenvolvimento militar na barra',
    'Desenvolvimento com halteres (sentado)',
    'Remada alta na barra (pegada aberta)'
);

-- Abdômen (grupo 7)
INSERT IGNORE INTO `tb_treino_exercicio_grupo` (`exercicio_id`, `grupo_id`, `papel`)
SELECT e.id, 7, 'primario'
FROM `tb_treino_exercicio` e
WHERE e.nome IN (
    'Abdominal na polia alta (crunch)',
    'Prancha abdominal (isométrico)',
    'Elevação de pernas na barra fixa',
    'Abdominal bicicleta (solo)',
    'Rotação russa com halter (Russian twist)'
);

-- Quadríceps (grupo 8)
INSERT IGNORE INTO `tb_treino_exercicio_grupo` (`exercicio_id`, `grupo_id`, `papel`)
SELECT e.id, 8, 'primario'
FROM `tb_treino_exercicio` e
WHERE e.nome IN (
    'Agachamento livre na barra (back squat)',
    'Leg press 45°',
    'Agachamento búlgaro com halteres',
    'Cadeira extensora (máquina)',
    'Agachamento frontal na barra (front squat)'
);

INSERT IGNORE INTO `tb_treino_exercicio_grupo` (`exercicio_id`, `grupo_id`, `papel`)
SELECT e.id, 9, 'secundario'
FROM `tb_treino_exercicio` e
WHERE e.nome IN (
    'Agachamento livre na barra (back squat)',
    'Agachamento búlgaro com halteres',
    'Agachamento frontal na barra (front squat)'
);

-- Glúteos (grupo 9)
INSERT IGNORE INTO `tb_treino_exercicio_grupo` (`exercicio_id`, `grupo_id`, `papel`)
SELECT e.id, 9, 'primario'
FROM `tb_treino_exercicio` e
WHERE e.nome IN (
    'Elevação pélvica na barra (hip thrust)',
    'Stiff com halteres',
    'Glúteo na polia baixa (kickback)',
    'Agachamento sumô na barra',
    'Abdução de quadril na máquina'
);

INSERT IGNORE INTO `tb_treino_exercicio_grupo` (`exercicio_id`, `grupo_id`, `papel`)
SELECT e.id, 8, 'secundario'
FROM `tb_treino_exercicio` e
WHERE e.nome IN (
    'Elevação pélvica na barra (hip thrust)',
    'Agachamento sumô na barra'
);

INSERT IGNORE INTO `tb_treino_exercicio_grupo` (`exercicio_id`, `grupo_id`, `papel`)
SELECT e.id, 10, 'secundario'
FROM `tb_treino_exercicio` e
WHERE e.nome IN (
    'Stiff com halteres'
);

-- Panturrilha (grupo 10)
INSERT IGNORE INTO `tb_treino_exercicio_grupo` (`exercicio_id`, `grupo_id`, `papel`)
SELECT e.id, 10, 'primario'
FROM `tb_treino_exercicio` e
WHERE e.nome IN (
    'Elevação de panturrilha em pé na máquina',
    'Elevação de panturrilha sentado (máquina)',
    'Panturrilha no leg press (donkey calf)',
    'Elevação de panturrilha com halteres (em pé)',
    'Panturrilha na barra (Smith machine)'
);

-- ============================================================
-- MAPEAMENTO MUSCULAR COM INTENSIDADE (tb_treino_exercicio_musculo)
-- Intensidade 0-10: 10=primário máximo, 8-9=primário forte, 5-7=secundário relevante, 3-4=sinergista leve
-- Usa INSERT IGNORE + SELECT por nome do exercício (seguro para reexecução)
-- ============================================================

-- ------------------------------------------------------------
-- PEITORAL
-- ------------------------------------------------------------
-- Supino reto na barra (já existe ID 1 no seed base, mas replicamos por segurança)
INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'primario', 10
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('chest-upper-left','chest-lower-left','chest-upper-right','chest-lower-right')
WHERE e.nome = 'Supino reto na barra';

INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'secundario', 5
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('shoulder-front-left','shoulder-front-right','triceps-long-left','triceps-lateral-left','triceps-long-right','triceps-lateral-right')
WHERE e.nome = 'Supino reto na barra';

-- Supino inclinado com halteres
INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'primario', 10
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('chest-upper-left','chest-upper-right')
WHERE e.nome = 'Supino inclinado com halteres';

INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'primario', 8
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('chest-lower-left','chest-lower-right')
WHERE e.nome = 'Supino inclinado com halteres';

INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'secundario', 5
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('shoulder-front-left','shoulder-front-right','triceps-long-left','triceps-lateral-left','triceps-long-right','triceps-lateral-right')
WHERE e.nome = 'Supino inclinado com halteres';

-- Crucifixo na polia alta
INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'primario', 9
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('chest-upper-left','chest-lower-left','chest-upper-right','chest-lower-right')
WHERE e.nome = 'Crucifixo na polia alta';

INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'secundario', 4
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('shoulder-front-left','shoulder-front-right','biceps-left','biceps-right')
WHERE e.nome = 'Crucifixo na polia alta';

-- Supino declinado na barra
INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'primario', 10
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('chest-lower-left','chest-lower-right')
WHERE e.nome = 'Supino declinado na barra';

INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'primario', 7
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('chest-upper-left','chest-upper-right')
WHERE e.nome = 'Supino declinado na barra';

INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'secundario', 5
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('shoulder-front-left','shoulder-front-right','triceps-long-left','triceps-lateral-left','triceps-long-right','triceps-lateral-right')
WHERE e.nome = 'Supino declinado na barra';

-- Crucifixo inverso na polia (peito)
INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'primario', 9
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('chest-upper-left','chest-lower-left','chest-upper-right','chest-lower-right')
WHERE e.nome = 'Crucifixo inverso na polia (peito)';

INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'secundario', 4
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('shoulder-front-left','shoulder-front-right','biceps-left','biceps-right')
WHERE e.nome = 'Crucifixo inverso na polia (peito)';

-- ------------------------------------------------------------
-- DORSAL
-- ------------------------------------------------------------
-- Puxada frontal na polia (pegada aberta)
INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'primario', 10
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('lats-upper-left','lats-mid-left','lats-lower-left','lats-upper-right','lats-mid-right','lats-lower-right')
WHERE e.nome = 'Puxada frontal na polia (pegada aberta)';

INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'secundario', 6
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('biceps-left','biceps-right','forearm-flexors-left','forearm-flexors-right','traps-lower-left','traps-lower-right')
WHERE e.nome = 'Puxada frontal na polia (pegada aberta)';

-- Remada curvada na barra
INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'primario', 10
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('lats-mid-left','lats-mid-right','traps-mid-left','traps-mid-right','traps-lower-left','traps-lower-right')
WHERE e.nome = 'Remada curvada na barra';

INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'secundario', 6
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('lats-upper-left','lats-lower-left','lats-upper-right','lats-lower-right','biceps-left','biceps-right','forearm-flexors-left','forearm-flexors-right','deltoid-rear-left','deltoid-rear-right')
WHERE e.nome = 'Remada curvada na barra';

-- Remada unilateral com halter
INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'primario', 9
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('lats-mid-left','lats-mid-right','traps-mid-left','traps-mid-right')
WHERE e.nome = 'Remada unilateral com halter';

INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'secundario', 6
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('lats-upper-left','lats-lower-left','lats-upper-right','lats-lower-right','biceps-left','biceps-right','deltoid-rear-left','deltoid-rear-right')
WHERE e.nome = 'Remada unilateral com halter';

-- Puxada na polia pegada neutra
INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'primario', 10
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('lats-upper-left','lats-mid-left','lats-lower-left','lats-upper-right','lats-mid-right','lats-lower-right')
WHERE e.nome = 'Puxada na polia pegada neutra';

INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'secundario', 6
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('biceps-left','biceps-right','forearm-flexors-left','forearm-flexors-right','traps-lower-left','traps-lower-right')
WHERE e.nome = 'Puxada na polia pegada neutra';

-- Remada cavalinho na barra (T-bar)
INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'primario', 10
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('lats-mid-left','lats-mid-right','traps-mid-left','traps-mid-right','traps-lower-left','traps-lower-right')
WHERE e.nome = 'Remada cavalinho na barra (T-bar)';

INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'secundario', 6
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('lats-upper-left','lats-lower-left','lats-upper-right','lats-lower-right','biceps-left','biceps-right','deltoid-rear-left','deltoid-rear-right')
WHERE e.nome = 'Remada cavalinho na barra (T-bar)';

-- ------------------------------------------------------------
-- BÍCEPS
-- ------------------------------------------------------------
-- Rosca direta na barra
INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'primario', 10
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('biceps-left','biceps-right')
WHERE e.nome = 'Rosca direta na barra';

INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'secundario', 5
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('forearm-flexors-left','forearm-flexors-right','forearm-extensors-left','forearm-extensors-right')
WHERE e.nome = 'Rosca direta na barra';

-- Rosca alternada com halteres
INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'primario', 10
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('biceps-left','biceps-right')
WHERE e.nome = 'Rosca alternada com halteres';

INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'secundario', 5
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('forearm-flexors-left','forearm-flexors-right')
WHERE e.nome = 'Rosca alternada com halteres';

-- Rosca na polia baixa (pegada supinada)
INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'primario', 9
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('biceps-left','biceps-right')
WHERE e.nome = 'Rosca na polia baixa (pegada supinada)';

INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'secundario', 4
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('forearm-flexors-left','forearm-flexors-right')
WHERE e.nome = 'Rosca na polia baixa (pegada supinada)';

-- Rosca martelo com halteres
INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'primario', 9
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('biceps-left','biceps-right','forearm-flexors-left','forearm-flexors-right')
WHERE e.nome = 'Rosca martelo com halteres';

INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'secundario', 5
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('forearm-extensors-left','forearm-extensors-right')
WHERE e.nome = 'Rosca martelo com halteres';

-- Rosca concentrada no cabo (polia)
INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'primario', 9
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('biceps-left','biceps-right')
WHERE e.nome = 'Rosca concentrada no cabo (polia)';

INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'secundario', 4
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('forearm-flexors-left','forearm-flexors-right')
WHERE e.nome = 'Rosca concentrada no cabo (polia)';

-- ------------------------------------------------------------
-- TRÍCEPS
-- ------------------------------------------------------------
-- Tríceps testa na barra (EZ)
INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'primario', 10
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('triceps-long-left','triceps-lateral-left','triceps-long-right','triceps-lateral-right')
WHERE e.nome = 'Tríceps testa na barra (EZ)';

-- Tríceps pulley na polia alta
INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'primario', 10
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('triceps-long-left','triceps-lateral-left','triceps-long-right','triceps-lateral-right')
WHERE e.nome = 'Tríceps pulley na polia alta';

-- Tríceps francês com halter (unilateral)
INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'primario', 9
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('triceps-long-left','triceps-lateral-left','triceps-long-right','triceps-lateral-right')
WHERE e.nome = 'Tríceps francês com halter (unilateral)';

-- Tríceps banco (mergulho entre bancos)
INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'primario', 9
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('triceps-long-left','triceps-lateral-left','triceps-long-right','triceps-lateral-right')
WHERE e.nome = 'Tríceps banco (mergulho entre bancos)';

INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'secundario', 5
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('chest-lower-left','chest-lower-right','shoulder-front-left','shoulder-front-right')
WHERE e.nome = 'Tríceps banco (mergulho entre bancos)';

-- Tríceps kickback na polia baixa
INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'primario', 8
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('triceps-lateral-left','triceps-lateral-right')
WHERE e.nome = 'Tríceps kickback na polia baixa';

INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'primario', 6
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('triceps-long-left','triceps-long-right')
WHERE e.nome = 'Tríceps kickback na polia baixa';

-- ------------------------------------------------------------
-- OMBROS
-- ------------------------------------------------------------
-- Desenvolvimento militar na barra
INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'primario', 10
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('shoulder-front-left','shoulder-side-left','shoulder-front-right','shoulder-side-right')
WHERE e.nome = 'Desenvolvimento militar na barra';

INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'secundario', 6
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('triceps-long-left','triceps-lateral-left','triceps-long-right','triceps-lateral-right','traps-upper-left','traps-upper-right')
WHERE e.nome = 'Desenvolvimento militar na barra';

-- Desenvolvimento com halteres (sentado)
INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'primario', 10
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('shoulder-front-left','shoulder-side-left','shoulder-front-right','shoulder-side-right')
WHERE e.nome = 'Desenvolvimento com halteres (sentado)';

INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'secundario', 6
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('triceps-long-left','triceps-lateral-left','triceps-long-right','triceps-lateral-right')
WHERE e.nome = 'Desenvolvimento com halteres (sentado)';

-- Elevação lateral na polia (unilateral)
INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'primario', 9
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('shoulder-side-left','shoulder-side-right')
WHERE e.nome = 'Elevação lateral na polia (unilateral)';

-- Elevação frontal com halteres
INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'primario', 9
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('shoulder-front-left','shoulder-front-right')
WHERE e.nome = 'Elevação frontal com halteres';

-- Remada alta na barra (pegada aberta)
INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'primario', 9
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('shoulder-side-left','shoulder-side-right','traps-upper-left','traps-upper-right')
WHERE e.nome = 'Remada alta na barra (pegada aberta)';

INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'secundario', 5
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('biceps-left','biceps-right','forearm-flexors-left','forearm-flexors-right')
WHERE e.nome = 'Remada alta na barra (pegada aberta)';

-- ------------------------------------------------------------
-- ABDÔMEN
-- ------------------------------------------------------------
-- Abdominal na polia alta (crunch)
INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'primario', 10
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('abs-upper-left','abs-upper-right','abs-lower-left','abs-lower-right')
WHERE e.nome = 'Abdominal na polia alta (crunch)';

-- Prancha abdominal (isométrico)
INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'primario', 8
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('abs-upper-left','abs-upper-right','abs-lower-left','abs-lower-right','obliques-left','obliques-right')
WHERE e.nome = 'Prancha abdominal (isométrico)';

-- Elevação de pernas na barra fixa
INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'primario', 9
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('abs-lower-left','abs-lower-right','hip-flexor-left','hip-flexor-right')
WHERE e.nome = 'Elevação de pernas na barra fixa';

INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'secundario', 5
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('abs-upper-left','abs-upper-right','obliques-left','obliques-right')
WHERE e.nome = 'Elevação de pernas na barra fixa';

-- Abdominal bicicleta (solo)
INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'primario', 8
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('abs-upper-left','abs-upper-right','abs-lower-left','abs-lower-right','obliques-left','obliques-right')
WHERE e.nome = 'Abdominal bicicleta (solo)';

-- Rotação russa com halter (Russian twist)
INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'primario', 9
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('obliques-left','obliques-right')
WHERE e.nome = 'Rotação russa com halter (Russian twist)';

INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'secundario', 5
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('abs-upper-left','abs-upper-right','abs-lower-left','abs-lower-right')
WHERE e.nome = 'Rotação russa com halter (Russian twist)';

-- ------------------------------------------------------------
-- QUADRÍCEPS
-- ------------------------------------------------------------
-- Agachamento livre na barra (back squat)
INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'primario', 10
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('quads-left','quads-right')
WHERE e.nome = 'Agachamento livre na barra (back squat)';

INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'secundario', 7
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('gluteus-maximus-left','gluteus-maximus-right','adductors-left','adductors-right','hamstrings-medial-left','hamstrings-lateral-left','hamstrings-medial-right','hamstrings-lateral-right')
WHERE e.nome = 'Agachamento livre na barra (back squat)';

-- Leg press 45°
INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'primario', 10
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('quads-left','quads-right')
WHERE e.nome = 'Leg press 45°';

INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'secundario', 6
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('gluteus-maximus-left','gluteus-maximus-right','adductors-left','adductors-right')
WHERE e.nome = 'Leg press 45°';

-- Agachamento búlgaro com halteres
INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'primario', 10
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('quads-left','quads-right')
WHERE e.nome = 'Agachamento búlgaro com halteres';

INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'secundario', 7
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('gluteus-maximus-left','gluteus-maximus-right','hamstrings-medial-left','hamstrings-lateral-left','hamstrings-medial-right','hamstrings-lateral-right')
WHERE e.nome = 'Agachamento búlgaro com halteres';

-- Cadeira extensora (máquina)
INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'primario', 10
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('quads-left','quads-right')
WHERE e.nome = 'Cadeira extensora (máquina)';

-- Agachamento frontal na barra (front squat)
INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'primario', 10
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('quads-left','quads-right')
WHERE e.nome = 'Agachamento frontal na barra (front squat)';

INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'secundario', 7
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('gluteus-maximus-left','gluteus-maximus-right','adductors-left','adductors-right')
WHERE e.nome = 'Agachamento frontal na barra (front squat)';

-- ------------------------------------------------------------
-- GLÚTEOS
-- ------------------------------------------------------------
-- Elevação pélvica na barra (hip thrust)
INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'primario', 10
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('gluteus-maximus-left','gluteus-maximus-right')
WHERE e.nome = 'Elevação pélvica na barra (hip thrust)';

INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'secundario', 7
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('hamstrings-medial-left','hamstrings-lateral-left','hamstrings-medial-right','hamstrings-lateral-right')
WHERE e.nome = 'Elevação pélvica na barra (hip thrust)';

-- Stiff com halteres
INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'primario', 9
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('hamstrings-medial-left','hamstrings-lateral-left','hamstrings-medial-right','hamstrings-lateral-right')
WHERE e.nome = 'Stiff com halteres';

INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'secundario', 7
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('gluteus-maximus-left','gluteus-maximus-right')
WHERE e.nome = 'Stiff com halteres';

-- Glúteo na polia baixa (kickback)
INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'primario', 9
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('gluteus-maximus-left','gluteus-maximus-right')
WHERE e.nome = 'Glúteo na polia baixa (kickback)';

-- Agachamento sumô na barra
INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'primario', 9
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('gluteus-maximus-left','gluteus-maximus-right','adductors-left','adductors-right')
WHERE e.nome = 'Agachamento sumô na barra';

INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'secundario', 6
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('quads-left','quads-right')
WHERE e.nome = 'Agachamento sumô na barra';

-- Abdução de quadril na máquina
INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'primario', 9
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('gluteus-medius-left','gluteus-medius-right')
WHERE e.nome = 'Abdução de quadril na máquina';

-- ------------------------------------------------------------
-- PANTURRILHA
-- ------------------------------------------------------------
-- Elevação de panturrilha em pé na máquina
INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'primario', 10
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('calves-gastroc-medial-left','calves-gastroc-lateral-left','calves-soleus-left','calves-gastroc-medial-right','calves-gastroc-lateral-right','calves-soleus-right')
WHERE e.nome = 'Elevação de panturrilha em pé na máquina';

-- Elevação de panturrilha sentado (máquina)
INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'primario', 10
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('calves-soleus-left','calves-soleus-right')
WHERE e.nome = 'Elevação de panturrilha sentado (máquina)';

INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'primario', 7
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('calves-gastroc-medial-left','calves-gastroc-lateral-left','calves-gastroc-medial-right','calves-gastroc-lateral-right')
WHERE e.nome = 'Elevação de panturrilha sentado (máquina)';

-- Panturrilha no leg press (donkey calf)
INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'primario', 9
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('calves-gastroc-medial-left','calves-gastroc-lateral-left','calves-soleus-left','calves-gastroc-medial-right','calves-gastroc-lateral-right','calves-soleus-right')
WHERE e.nome = 'Panturrilha no leg press (donkey calf)';

-- Elevação de panturrilha com halteres (em pé)
INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'primario', 9
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('calves-gastroc-medial-left','calves-gastroc-lateral-left','calves-soleus-left','calves-gastroc-medial-right','calves-gastroc-lateral-right','calves-soleus-right')
WHERE e.nome = 'Elevação de panturrilha com halteres (em pé)';

-- Panturrilha na barra (Smith machine)
INSERT IGNORE INTO `tb_treino_exercicio_musculo` (`exercicio_id`, `musculo_id`, `papel`, `intensidade`)
SELECT e.id, m.id, 'primario', 9
FROM `tb_treino_exercicio` e
JOIN `tb_treino_musculo` m ON m.codigo IN ('calves-gastroc-medial-left','calves-gastroc-lateral-left','calves-soleus-left','calves-gastroc-medial-right','calves-gastroc-lateral-right','calves-soleus-right')
WHERE e.nome = 'Panturrilha na barra (Smith machine)';

-- ============================================================
-- Fim do seed completo
-- ============================================================