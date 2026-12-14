<?php
declare(strict_types=1);

require_once __DIR__ . '/../configuracao/conexao.php';

if (!function_exists('treinoCatalogoNormalizarBool')) {
    function treinoCatalogoNormalizarBool(mixed $valor, int $padrao = 0): int
    {
        if (is_bool($valor)) {
            return $valor ? 1 : 0;
        }
        if (is_int($valor)) {
            return $valor === 1 ? 1 : 0;
        }
        if (is_string($valor)) {
            $v = strtolower(trim($valor));
            if ($v === '1' || $v === 'true' || $v === 'on' || $v === 'sim') {
                return 1;
            }
            if ($v === '0' || $v === 'false' || $v === 'off' || $v === '' || $v === 'nao' || $v === 'não') {
                return 0;
            }
        }
        return $padrao === 1 ? 1 : 0;
    }
}

if (!function_exists('treinoCatalogoNormalizarId')) {
    function treinoCatalogoNormalizarId(mixed $valor): ?int
    {
        if ($valor === null || $valor === '') {
            return null;
        }
        if (is_int($valor)) {
            return $valor > 0 ? $valor : null;
        }
        if (is_string($valor) && ctype_digit(trim($valor))) {
            $id = (int) trim($valor);
            return $id > 0 ? $id : null;
        }
        if (is_numeric($valor)) {
            $id = (int) $valor;
            return $id > 0 && (string) $id === trim((string) $valor) ? $id : null;
        }
        return null;
    }
}

if (!function_exists('treinoCatalogoBindValor')) {
    function treinoCatalogoBindValor(PDOStatement $stmt, string $param, mixed $valor): void
    {
        if ($valor === null) {
            $stmt->bindValue($param, null, PDO::PARAM_NULL);
            return;
        }
        if (is_int($valor)) {
            $stmt->bindValue($param, $valor, PDO::PARAM_INT);
            return;
        }
        $stmt->bindValue($param, (string) $valor, PDO::PARAM_STR);
    }
}

if (!function_exists('treinoCatalogoNormalizarIds')) {
    /**
     * @param mixed $valor
     * @return int[]
     */
    function treinoCatalogoNormalizarIds(mixed $valor): array
    {
        if (!is_array($valor)) {
            return [];
        }
        $ids = [];
        foreach ($valor as $item) {
            $id = treinoCatalogoNormalizarId($item);
            if ($id !== null) {
                $ids[$id] = $id;
            }
        }
        return array_values($ids);
    }
}

if (!function_exists('treinoGrupoMapearMusculosPorGrupo')) {
    /**
     * @param int[] $grupoIds
     * @return array<int, int[]>
     */
    function treinoGrupoMapearMusculosPorGrupo(array $grupoIds): array
    {
        $ids = treinoCatalogoNormalizarIds($grupoIds);
        if ($ids === []) {
            return [];
        }
        $placeholders = [];
        $params = [];
        foreach ($ids as $i => $id) {
            $ph = ':g' . $i;
            $placeholders[] = $ph;
            $params[$ph] = $id;
        }
        $stmt = db()->prepare(
            'SELECT grupo_id, musculo_id
               FROM tb_treino_grupo_musculo
              WHERE grupo_id IN (' . implode(', ', $placeholders) . ')
              ORDER BY grupo_id ASC, musculo_id ASC'
        );
        foreach ($params as $ph => $id) {
            $stmt->bindValue($ph, $id, PDO::PARAM_INT);
        }
        $stmt->execute();
        $mapa = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $gid = (int) $row['grupo_id'];
            if (!isset($mapa[$gid])) {
                $mapa[$gid] = [];
            }
            $mapa[$gid][] = (int) $row['musculo_id'];
        }
        return $mapa;
    }
}

if (!function_exists('treinoGrupoListar')) {
    function treinoGrupoListar(bool $ativoSo = false): array
    {
        $sql = 'SELECT id, nome, descricao, ativo, ordem
                FROM tb_treino_grupo_muscular';
        if ($ativoSo) {
            $sql .= ' WHERE ativo = 1';
        }
        $sql .= ' ORDER BY ordem ASC, nome ASC, id ASC';

        $stmt = db()->prepare($sql);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $ids = array_map(static fn(array $r): int => (int) $r['id'], $rows);
        $musculosMapa = treinoGrupoMapearMusculosPorGrupo($ids);

        return array_map(static function (array $row) use ($musculosMapa): array {
            $id = (int) $row['id'];
            return [
                'id' => $id,
                'nome' => (string) $row['nome'],
                'descricao' => $row['descricao'] !== null ? (string) $row['descricao'] : null,
                'ativo' => ((int) $row['ativo'] === 1) ? 1 : 0,
                'ordem' => (int) $row['ordem'],
                'musculos' => $musculosMapa[$id] ?? [],
            ];
        }, $rows);
    }
}

if (!function_exists('treinoGrupoBuscar')) {
    function treinoGrupoBuscar(int $id): ?array
    {
        $stmt = db()->prepare(
            'SELECT id, nome, descricao, ativo, ordem
             FROM tb_treino_grupo_muscular
             WHERE id = :id
             LIMIT 1'
        );
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }

        $stmtEq = db()->prepare(
            'SELECT equipamento_id
             FROM tb_treino_grupo_equipamento
             WHERE grupo_id = :grupo_id
             ORDER BY equipamento_id ASC'
        );
        $stmtEq->bindValue(':grupo_id', $id, PDO::PARAM_INT);
        $stmtEq->execute();
        $equipamentos = array_map(static fn($v): int => (int) $v, $stmtEq->fetchAll(PDO::FETCH_COLUMN));
        $musculosMapa = treinoGrupoMapearMusculosPorGrupo([$id]);

        return [
            'id' => (int) $row['id'],
            'nome' => (string) $row['nome'],
            'descricao' => $row['descricao'] !== null ? (string) $row['descricao'] : null,
            'ativo' => ((int) $row['ativo'] === 1) ? 1 : 0,
            'ordem' => (int) $row['ordem'],
            'equipamentos' => $equipamentos,
            'musculos' => $musculosMapa[$id] ?? [],
        ];
    }
}

if (!function_exists('treinoGrupoSincronizarEquipamentos')) {
    /**
     * @param int[] $equipamentoIds
     */
    function treinoGrupoSincronizarEquipamentos(PDO $pdo, int $grupoId, array $equipamentoIds): void
    {
        $stmtDel = $pdo->prepare('DELETE FROM tb_treino_grupo_equipamento WHERE grupo_id = :grupo_id');
        $stmtDel->bindValue(':grupo_id', $grupoId, PDO::PARAM_INT);
        $stmtDel->execute();

        if ($equipamentoIds === []) {
            return;
        }

        $stmtIns = $pdo->prepare(
            'INSERT INTO tb_treino_grupo_equipamento (grupo_id, equipamento_id)
             VALUES (:grupo_id, :equipamento_id)'
        );
        foreach ($equipamentoIds as $equipamentoId) {
            $stmtIns->bindValue(':grupo_id', $grupoId, PDO::PARAM_INT);
            $stmtIns->bindValue(':equipamento_id', $equipamentoId, PDO::PARAM_INT);
            $stmtIns->execute();
        }
    }
}

if (!function_exists('treinoGrupoSincronizarMusculos')) {
    /**
     * @param int[] $musculoIds
     */
    function treinoGrupoSincronizarMusculos(PDO $pdo, int $grupoId, array $musculoIds): void
    {
        $stmtDel = $pdo->prepare('DELETE FROM tb_treino_grupo_musculo WHERE grupo_id = :grupo_id');
        $stmtDel->bindValue(':grupo_id', $grupoId, PDO::PARAM_INT);
        $stmtDel->execute();

        if ($musculoIds === []) {
            return;
        }

        $stmtIns = $pdo->prepare(
            'INSERT INTO tb_treino_grupo_musculo (grupo_id, musculo_id)
             VALUES (:grupo_id, :musculo_id)'
        );
        foreach ($musculoIds as $musculoId) {
            $stmtIns->bindValue(':grupo_id', $grupoId, PDO::PARAM_INT);
            $stmtIns->bindValue(':musculo_id', $musculoId, PDO::PARAM_INT);
            $stmtIns->execute();
        }
    }
}

if (!function_exists('treinoGrupoCriar')) {
    function treinoGrupoCriar(array $dados): int
    {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO tb_treino_grupo_muscular (nome, descricao, ativo, ordem)
                 VALUES (:nome, :descricao, :ativo, :ordem)'
            );
            $stmt->bindValue(':nome', (string) $dados['nome'], PDO::PARAM_STR);
            treinoCatalogoBindValor($stmt, ':descricao', isset($dados['descricao']) ? $dados['descricao'] : null);
            $stmt->bindValue(':ativo', (int) ($dados['ativo'] ?? 1), PDO::PARAM_INT);
            $stmt->bindValue(':ordem', (int) ($dados['ordem'] ?? 0), PDO::PARAM_INT);
            $stmt->execute();

            $id = (int) $pdo->lastInsertId();
            $equipamentos = treinoCatalogoNormalizarIds($dados['equipamentos'] ?? []);
            treinoGrupoSincronizarEquipamentos($pdo, $id, $equipamentos);
            $musculos = treinoCatalogoNormalizarIds($dados['musculos'] ?? []);
            treinoGrupoSincronizarMusculos($pdo, $id, $musculos);

            $pdo->commit();
            return $id;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}

if (!function_exists('treinoGrupoAtualizar')) {
    function treinoGrupoAtualizar(int $id, array $dados): bool
    {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'UPDATE tb_treino_grupo_muscular
                    SET nome = :nome,
                        descricao = :descricao,
                        ativo = :ativo,
                        ordem = :ordem
                  WHERE id = :id'
            );
            $stmt->bindValue(':nome', (string) $dados['nome'], PDO::PARAM_STR);
            treinoCatalogoBindValor($stmt, ':descricao', isset($dados['descricao']) ? $dados['descricao'] : null);
            $stmt->bindValue(':ativo', (int) ($dados['ativo'] ?? 1), PDO::PARAM_INT);
            $stmt->bindValue(':ordem', (int) ($dados['ordem'] ?? 0), PDO::PARAM_INT);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();

            $equipamentos = treinoCatalogoNormalizarIds($dados['equipamentos'] ?? []);
            treinoGrupoSincronizarEquipamentos($pdo, $id, $equipamentos);
            $musculos = treinoCatalogoNormalizarIds($dados['musculos'] ?? []);
            treinoGrupoSincronizarMusculos($pdo, $id, $musculos);

            $pdo->commit();
            return true;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}

if (!function_exists('treinoGrupoExcluir')) {
    function treinoGrupoExcluir(int $id): bool
    {
        $pdo = db();

        $stmtRef = $pdo->prepare('SELECT COUNT(*) FROM tb_treino_exercicio WHERE grupo_muscular_id = :id');
        $stmtRef->bindValue(':id', $id, PDO::PARAM_INT);
        $stmtRef->execute();
        if ((int) $stmtRef->fetchColumn() > 0) {
            throw new RuntimeException('Não é possível excluir: existem exercícios vinculados a este grupo muscular.');
        }
        $stmtRef2 = $pdo->prepare('SELECT COUNT(*) FROM tb_treino_exercicio_grupo WHERE grupo_id = :id');
        $stmtRef2->bindValue(':id', $id, PDO::PARAM_INT);
        $stmtRef2->execute();
        if ((int) $stmtRef2->fetchColumn() > 0) {
            throw new RuntimeException('Não é possível excluir: existem exercícios vinculados a este grupo muscular.');
        }

        $pdo->beginTransaction();
        try {
            $stmtV = $pdo->prepare('DELETE FROM tb_treino_grupo_equipamento WHERE grupo_id = :id');
            $stmtV->bindValue(':id', $id, PDO::PARAM_INT);
            $stmtV->execute();

            $stmtM = $pdo->prepare('DELETE FROM tb_treino_grupo_musculo WHERE grupo_id = :id');
            $stmtM->bindValue(':id', $id, PDO::PARAM_INT);
            $stmtM->execute();

            $stmt = $pdo->prepare('DELETE FROM tb_treino_grupo_muscular WHERE id = :id');
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            $ok = $stmt->rowCount() > 0;
            $pdo->commit();
            return $ok;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}

if (!function_exists('treinoEquipamentoListar')) {
    function treinoEquipamentoListar(bool $ativoSo = false): array
    {
        $sql = 'SELECT id, nome, descricao, ativo, ordem
                FROM tb_treino_equipamento';
        if ($ativoSo) {
            $sql .= ' WHERE ativo = 1';
        }
        $sql .= ' ORDER BY ordem ASC, nome ASC, id ASC';

        $stmt = db()->prepare($sql);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(static function (array $row): array {
            return [
                'id' => (int) $row['id'],
                'nome' => (string) $row['nome'],
                'descricao' => $row['descricao'] !== null ? (string) $row['descricao'] : null,
                'ativo' => ((int) $row['ativo'] === 1) ? 1 : 0,
                'ordem' => (int) $row['ordem'],
            ];
        }, $rows);
    }
}

if (!function_exists('treinoEquipamentoBuscar')) {
    function treinoEquipamentoBuscar(int $id): ?array
    {
        $stmt = db()->prepare(
            'SELECT id, nome, descricao, ativo, ordem
             FROM tb_treino_equipamento
             WHERE id = :id
             LIMIT 1'
        );
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }

        $stmtGr = db()->prepare(
            'SELECT grupo_id
             FROM tb_treino_grupo_equipamento
             WHERE equipamento_id = :equipamento_id
             ORDER BY grupo_id ASC'
        );
        $stmtGr->bindValue(':equipamento_id', $id, PDO::PARAM_INT);
        $stmtGr->execute();
        $grupos = array_map(static fn($v): int => (int) $v, $stmtGr->fetchAll(PDO::FETCH_COLUMN));

        return [
            'id' => (int) $row['id'],
            'nome' => (string) $row['nome'],
            'descricao' => $row['descricao'] !== null ? (string) $row['descricao'] : null,
            'ativo' => ((int) $row['ativo'] === 1) ? 1 : 0,
            'ordem' => (int) $row['ordem'],
            'grupos_musculares' => $grupos,
        ];
    }
}

if (!function_exists('treinoEquipamentoSincronizarGrupos')) {
    /**
     * @param int[] $grupoIds
     */
    function treinoEquipamentoSincronizarGrupos(PDO $pdo, int $equipamentoId, array $grupoIds): void
    {
        $stmtDel = $pdo->prepare('DELETE FROM tb_treino_grupo_equipamento WHERE equipamento_id = :equipamento_id');
        $stmtDel->bindValue(':equipamento_id', $equipamentoId, PDO::PARAM_INT);
        $stmtDel->execute();

        if ($grupoIds === []) {
            return;
        }

        $stmtIns = $pdo->prepare(
            'INSERT INTO tb_treino_grupo_equipamento (grupo_id, equipamento_id)
             VALUES (:grupo_id, :equipamento_id)'
        );
        foreach ($grupoIds as $grupoId) {
            $stmtIns->bindValue(':grupo_id', $grupoId, PDO::PARAM_INT);
            $stmtIns->bindValue(':equipamento_id', $equipamentoId, PDO::PARAM_INT);
            $stmtIns->execute();
        }
    }
}

if (!function_exists('treinoEquipamentoCriar')) {
    function treinoEquipamentoCriar(array $dados): int
    {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO tb_treino_equipamento (nome, descricao, ativo, ordem)
                 VALUES (:nome, :descricao, :ativo, :ordem)'
            );
            $stmt->bindValue(':nome', (string) $dados['nome'], PDO::PARAM_STR);
            treinoCatalogoBindValor($stmt, ':descricao', isset($dados['descricao']) ? $dados['descricao'] : null);
            $stmt->bindValue(':ativo', (int) ($dados['ativo'] ?? 1), PDO::PARAM_INT);
            $stmt->bindValue(':ordem', (int) ($dados['ordem'] ?? 0), PDO::PARAM_INT);
            $stmt->execute();

            $id = (int) $pdo->lastInsertId();
            $grupos = treinoCatalogoNormalizarIds($dados['grupos_musculares'] ?? []);
            treinoEquipamentoSincronizarGrupos($pdo, $id, $grupos);

            $pdo->commit();
            return $id;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}

if (!function_exists('treinoEquipamentoAtualizar')) {
    function treinoEquipamentoAtualizar(int $id, array $dados): bool
    {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'UPDATE tb_treino_equipamento
                    SET nome = :nome,
                        descricao = :descricao,
                        ativo = :ativo,
                        ordem = :ordem
                  WHERE id = :id'
            );
            $stmt->bindValue(':nome', (string) $dados['nome'], PDO::PARAM_STR);
            treinoCatalogoBindValor($stmt, ':descricao', isset($dados['descricao']) ? $dados['descricao'] : null);
            $stmt->bindValue(':ativo', (int) ($dados['ativo'] ?? 1), PDO::PARAM_INT);
            $stmt->bindValue(':ordem', (int) ($dados['ordem'] ?? 0), PDO::PARAM_INT);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();

            $grupos = treinoCatalogoNormalizarIds($dados['grupos_musculares'] ?? []);
            treinoEquipamentoSincronizarGrupos($pdo, $id, $grupos);

            $pdo->commit();
            return true;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}

if (!function_exists('treinoEquipamentoExcluir')) {
    function treinoEquipamentoExcluir(int $id): bool
    {
        $pdo = db();

        $stmtRef = $pdo->prepare('SELECT COUNT(*) FROM tb_treino_exercicio WHERE equipamento_id = :id');
        $stmtRef->bindValue(':id', $id, PDO::PARAM_INT);
        $stmtRef->execute();
        if ((int) $stmtRef->fetchColumn() > 0) {
            throw new RuntimeException('Não é possível excluir: existem exercícios vinculados a este equipamento.');
        }

        $pdo->beginTransaction();
        try {
            $stmtV = $pdo->prepare('DELETE FROM tb_treino_grupo_equipamento WHERE equipamento_id = :id');
            $stmtV->bindValue(':id', $id, PDO::PARAM_INT);
            $stmtV->execute();

            $stmt = $pdo->prepare('DELETE FROM tb_treino_equipamento WHERE id = :id');
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            $ok = $stmt->rowCount() > 0;
            $pdo->commit();
            return $ok;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}

if (!function_exists('treinoMusculoCodigoBase')) {
    function treinoMusculoCodigoBase(string $codigo): string
    {
        return (string) preg_replace('/-(?:left|right)$/', '', $codigo);
    }
}

if (!function_exists('treinoMusculoNomeBase')) {
    function treinoMusculoNomeBase(string $nome): string
    {
        $base = preg_replace(
            '/\s+(?:esquerdo|esquerda|esquerdos|esquerdas|direito|direita|direitos|direitas)(?=\s|$|\()/iu',
            '',
            $nome
        );
        $base = preg_replace('/\s{2,}/u', ' ', (string) $base);
        return trim((string) $base);
    }
}

if (!function_exists('treinoMusculoLado')) {
    function treinoMusculoLado(string $codigo): ?string
    {
        if (str_ends_with($codigo, '-left')) {
            return 'left';
        }
        if (str_ends_with($codigo, '-right')) {
            return 'right';
        }
        return null;
    }
}

if (!function_exists('treinoMusculoListar')) {
    function treinoMusculoListar(bool $ativoSo = true): array
    {
        $sql = 'SELECT id, codigo, nome, grupo_anatomico, vista, ativo, ordem
                FROM tb_treino_musculo';
        if ($ativoSo) {
            $sql .= ' WHERE ativo = 1';
        }
        $sql .= ' ORDER BY ordem ASC, nome ASC, id ASC';

        $stmt = db()->prepare($sql);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(static function (array $row): array {
            $codigo = (string) $row['codigo'];
            $nome = (string) $row['nome'];
            return [
                'id' => (int) $row['id'],
                'codigo' => $codigo,
                'codigo_base' => treinoMusculoCodigoBase($codigo),
                'nome' => $nome,
                'nome_base' => treinoMusculoNomeBase($nome),
                'lado' => treinoMusculoLado($codigo),
                'grupo_anatomico' => (string) $row['grupo_anatomico'],
                'vista' => (string) $row['vista'],
                'ativo' => ((int) $row['ativo'] === 1) ? 1 : 0,
                'ordem' => (int) $row['ordem'],
            ];
        }, $rows);
    }
}

if (!function_exists('treinoMusculoAgrupar')) {
    /**
     * Agrupa músculos similares de esquerda/direita em um único item.
     *
     * @param array<int, array<string, mixed>> $musculos
     * @return array<int, array{codigo_base:string,nome_base:string,vista:string,musculos:array<int,array<string,mixed>>}>
     */
    function treinoMusculoAgrupar(array $musculos): array
    {
        $grupos = [];
        foreach ($musculos as $m) {
            $codigo = (string) ($m['codigo'] ?? '');
            if ($codigo === '') {
                continue;
            }
            $base = (string) ($m['codigo_base'] ?? treinoMusculoCodigoBase($codigo));
            if (!isset($grupos[$base])) {
                $grupos[$base] = [
                    'codigo_base' => $base,
                    'nome_base' => (string) ($m['nome_base'] ?? treinoMusculoNomeBase((string) ($m['nome'] ?? ''))),
                    'vista' => (string) ($m['vista'] ?? 'front'),
                    'musculos' => [],
                ];
            }
            $grupos[$base]['musculos'][] = $m;
        }
        return array_values($grupos);
    }
}

if (!function_exists('treinoExercicioMapearMusculosPorExercicio')) {
    /**
     * @param int[] $exercicioIds
     * @return array<int, array<int, array{id:int,codigo:string,nome:string,papel:string,intensidade:int}>>
     */
    function treinoExercicioMapearMusculosPorExercicio(array $exercicioIds): array
    {
        $ids = [];
        foreach ($exercicioIds as $id) {
            $id = (int) $id;
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }
        if ($ids === []) {
            return [];
        }

        $placeholders = [];
        $params = [];
        $i = 0;
        foreach ($ids as $id) {
            $ph = ':id' . $i;
            $placeholders[] = $ph;
            $params[$ph] = $id;
            $i++;
        }

        $sql = 'SELECT em.exercicio_id, em.musculo_id, em.papel, em.intensidade,
                       m.codigo, m.nome
                FROM tb_treino_exercicio_musculo em
                INNER JOIN tb_treino_musculo m ON m.id = em.musculo_id
                WHERE em.exercicio_id IN (' . implode(', ', $placeholders) . ')
                ORDER BY em.exercicio_id ASC,
                         CASE WHEN em.papel = "primario" THEN 0 ELSE 1 END ASC,
                         em.intensidade DESC,
                         m.ordem ASC,
                         m.nome ASC,
                         m.id ASC';
        $stmt = db()->prepare($sql);
        foreach ($params as $ph => $id) {
            $stmt->bindValue($ph, $id, PDO::PARAM_INT);
        }
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $mapa = [];
        foreach ($rows as $row) {
            $exId = (int) $row['exercicio_id'];
            if (!isset($mapa[$exId])) {
                $mapa[$exId] = [];
            }
            $mapa[$exId][] = [
                'id' => (int) $row['musculo_id'],
                'codigo' => (string) $row['codigo'],
                'nome' => (string) $row['nome'],
                'papel' => (string) $row['papel'],
                'intensidade' => (int) $row['intensidade'],
            ];
        }
        return $mapa;
    }
}

if (!function_exists('treinoExercicioMapearGruposPorExercicio')) {
    /**
     * @param int[] $exercicioIds
     * @return array<int, array<int, array{id:int,nome:string,papel:string}>>
     */
    function treinoExercicioMapearGruposPorExercicio(array $exercicioIds): array
    {
        $ids = treinoCatalogoNormalizarIds($exercicioIds);
        if ($ids === []) {
            return [];
        }
        $placeholders = [];
        $params = [];
        foreach ($ids as $i => $id) {
            $ph = ':ex' . $i;
            $placeholders[] = $ph;
            $params[$ph] = $id;
        }
        $stmt = db()->prepare(
            'SELECT eg.exercicio_id, eg.grupo_id, eg.papel, g.nome
               FROM tb_treino_exercicio_grupo eg
               INNER JOIN tb_treino_grupo_muscular g ON g.id = eg.grupo_id
              WHERE eg.exercicio_id IN (' . implode(', ', $placeholders) . ')
              ORDER BY eg.exercicio_id ASC,
                       CASE WHEN eg.papel = "primario" THEN 0 ELSE 1 END ASC,
                       g.ordem ASC, g.nome ASC, g.id ASC'
        );
        foreach ($params as $ph => $id) {
            $stmt->bindValue($ph, $id, PDO::PARAM_INT);
        }
        $stmt->execute();
        $mapa = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $exId = (int) $row['exercicio_id'];
            if (!isset($mapa[$exId])) {
                $mapa[$exId] = [];
            }
            $mapa[$exId][] = [
                'id' => (int) $row['grupo_id'],
                'nome' => (string) $row['nome'],
                'papel' => (string) $row['papel'],
            ];
        }
        return $mapa;
    }
}

if (!function_exists('treinoExercicioListar')) {
    function treinoExercicioListar(array $filtros = []): array
    {
        $where = [];
        $params = [];

        $grupoId = treinoCatalogoNormalizarId($filtros['grupo_id'] ?? null);
        if ($grupoId !== null) {
            $where[] = '(e.grupo_muscular_id = :grupo_id_legado OR EXISTS (
                            SELECT 1 FROM tb_treino_exercicio_grupo eg
                             WHERE eg.exercicio_id = e.id AND eg.grupo_id = :grupo_id_eg
                        ))';
            $params[':grupo_id_legado'] = [$grupoId, PDO::PARAM_INT];
            $params[':grupo_id_eg'] = [$grupoId, PDO::PARAM_INT];
        }

        $equipamentoId = treinoCatalogoNormalizarId($filtros['equipamento_id'] ?? null);
        if ($equipamentoId !== null) {
            $where[] = 'e.equipamento_id = :equipamento_id';
            $params[':equipamento_id'] = [$equipamentoId, PDO::PARAM_INT];
        }

        if (array_key_exists('com_carga', $filtros)) {
            $raw = $filtros['com_carga'];
            if ($raw !== '' && $raw !== null) {
                $flag = treinoCatalogoNormalizarBool($raw, 0);
                // distingue '0' explícito
                $isZero = ($raw === 0 || $raw === '0' || $raw === false);
                $isOne = ($raw === 1 || $raw === '1' || $raw === true);
                if ($isZero || $isOne) {
                    $where[] = 'e.carga = :com_carga';
                    $params[':com_carga'] = [$isOne ? 1 : 0, PDO::PARAM_INT];
                }
            }
        }

        if (array_key_exists('com_tempo', $filtros)) {
            $raw = $filtros['com_tempo'];
            if ($raw !== '' && $raw !== null) {
                $isZero = ($raw === 0 || $raw === '0' || $raw === false);
                $isOne = ($raw === 1 || $raw === '1' || $raw === true);
                if ($isZero || $isOne) {
                    $where[] = 'e.tempo = :com_tempo';
                    $params[':com_tempo'] = [$isOne ? 1 : 0, PDO::PARAM_INT];
                }
            }
        }

        $busca = trim((string) ($filtros['busca'] ?? ''));
        if ($busca !== '') {
            $where[] = 'e.nome LIKE :busca COLLATE utf8mb4_unicode_ci';
            $params[':busca'] = ['%' . $busca . '%', PDO::PARAM_STR];
        }

        $sql = 'SELECT e.id, e.nome, e.grupo_muscular_id, e.equipamento_id,
                       e.carga, e.repeticoes, e.tempo, e.distancia, e.series, e.ativo, e.ordem,
                       gm.nome AS grupo_nome,
                       eq.nome AS equipamento_nome
                FROM tb_treino_exercicio e
                LEFT JOIN tb_treino_grupo_muscular gm ON gm.id = e.grupo_muscular_id
                LEFT JOIN tb_treino_equipamento eq ON eq.id = e.equipamento_id';
        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY e.ordem ASC, e.nome ASC, e.id ASC';

        $stmt = db()->prepare($sql);
        foreach ($params as $ph => $config) {
            $stmt->bindValue($ph, $config[0], $config[1]);
        }
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $ids = array_map(static fn(array $r): int => (int) $r['id'], $rows);
        $musculosMapa = treinoExercicioMapearMusculosPorExercicio($ids);
        $gruposMapa = treinoExercicioMapearGruposPorExercicio($ids);

        $resultado = [];
        foreach ($rows as $row) {
            $id = (int) $row['id'];
            $grupos = $gruposMapa[$id] ?? [];
            if ($grupos === [] && $row['grupo_muscular_id'] !== null) {
                $grupos[] = [
                    'id' => (int) $row['grupo_muscular_id'],
                    'nome' => $row['grupo_nome'] !== null ? (string) $row['grupo_nome'] : '',
                    'papel' => 'primario',
                ];
            }
            $gruposPrimarios = [];
            $gruposSecundarios = [];
            foreach ($grupos as $gr) {
                if (($gr['papel'] ?? '') === 'secundario') {
                    $gruposSecundarios[] = (int) $gr['id'];
                } else {
                    $gruposPrimarios[] = (int) $gr['id'];
                }
            }
            $resultado[] = [
                'id' => $id,
                'nome' => (string) $row['nome'],
                'grupo_muscular_id' => $row['grupo_muscular_id'] !== null ? (int) $row['grupo_muscular_id'] : null,
                'grupo_nome' => $row['grupo_nome'] !== null ? (string) $row['grupo_nome'] : null,
                'equipamento_id' => $row['equipamento_id'] !== null ? (int) $row['equipamento_id'] : null,
                'equipamento_nome' => $row['equipamento_nome'] !== null ? (string) $row['equipamento_nome'] : null,
                'carga' => ((int) $row['carga'] === 1) ? 1 : 0,
                'repeticoes' => ((int) $row['repeticoes'] === 1) ? 1 : 0,
                'tempo' => ((int) $row['tempo'] === 1) ? 1 : 0,
                'distancia' => ((int) $row['distancia'] === 1) ? 1 : 0,
                'series' => ((int) $row['series'] === 1) ? 1 : 0,
                'ativo' => ((int) $row['ativo'] === 1) ? 1 : 0,
                'ordem' => (int) $row['ordem'],
                'grupos' => $grupos,
                'grupos_primarios' => $gruposPrimarios,
                'grupos_secundarios' => $gruposSecundarios,
                'musculos' => $musculosMapa[$id] ?? [],
            ];
        }

        return $resultado;
    }
}

if (!function_exists('treinoExercicioBuscar')) {
    function treinoExercicioBuscar(int $id): ?array
    {
        $stmt = db()->prepare(
            'SELECT e.id, e.nome, e.grupo_muscular_id, e.equipamento_id,
                    e.carga, e.repeticoes, e.tempo, e.distancia, e.series, e.ativo, e.ordem,
                    gm.nome AS grupo_nome,
                    eq.nome AS equipamento_nome
             FROM tb_treino_exercicio e
             LEFT JOIN tb_treino_grupo_muscular gm ON gm.id = e.grupo_muscular_id
             LEFT JOIN tb_treino_equipamento eq ON eq.id = e.equipamento_id
             WHERE e.id = :id
             LIMIT 1'
        );
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }

        $musculosMapa = treinoExercicioMapearMusculosPorExercicio([$id]);
        $musculos = $musculosMapa[$id] ?? [];
        $primarios = [];
        $secundarios = [];
        $intensidades = [];
        foreach ($musculos as $m) {
            $mid = (int) $m['id'];
            $intensidades[$mid] = (int) $m['intensidade'];
            if (($m['papel'] ?? '') === 'primario') {
                $primarios[] = $mid;
            } elseif (($m['papel'] ?? '') === 'secundario') {
                $secundarios[] = $mid;
            }
        }

        $gruposMapa = treinoExercicioMapearGruposPorExercicio([$id]);
        $grupos = $gruposMapa[$id] ?? [];
        if ($grupos === [] && $row['grupo_muscular_id'] !== null) {
            $grupos[] = [
                'id' => (int) $row['grupo_muscular_id'],
                'nome' => $row['grupo_nome'] !== null ? (string) $row['grupo_nome'] : '',
                'papel' => 'primario',
            ];
        }
        $gruposPrimarios = [];
        $gruposSecundarios = [];
        foreach ($grupos as $gr) {
            if (($gr['papel'] ?? '') === 'secundario') {
                $gruposSecundarios[] = (int) $gr['id'];
            } else {
                $gruposPrimarios[] = (int) $gr['id'];
            }
        }

        return [
            'id' => (int) $row['id'],
            'nome' => (string) $row['nome'],
            'grupo_muscular_id' => $row['grupo_muscular_id'] !== null ? (int) $row['grupo_muscular_id'] : null,
            'grupo_nome' => $row['grupo_nome'] !== null ? (string) $row['grupo_nome'] : null,
            'equipamento_id' => $row['equipamento_id'] !== null ? (int) $row['equipamento_id'] : null,
            'equipamento_nome' => $row['equipamento_nome'] !== null ? (string) $row['equipamento_nome'] : null,
            'carga' => ((int) $row['carga'] === 1) ? 1 : 0,
            'repeticoes' => ((int) $row['repeticoes'] === 1) ? 1 : 0,
            'tempo' => ((int) $row['tempo'] === 1) ? 1 : 0,
            'distancia' => ((int) $row['distancia'] === 1) ? 1 : 0,
            'series' => ((int) $row['series'] === 1) ? 1 : 0,
            'ativo' => ((int) $row['ativo'] === 1) ? 1 : 0,
            'ordem' => (int) $row['ordem'],
            'grupos' => $grupos,
            'grupos_primarios' => $gruposPrimarios,
            'grupos_secundarios' => $gruposSecundarios,
            'musculos' => $musculos,
            'musculos_primarios' => $primarios,
            'musculos_secundarios' => $secundarios,
            'intensidades' => $intensidades,
        ];
    }
}

if (!function_exists('treinoExercicioNormalizarMusculos')) {
    /**
     * @return array<int, array{musculo_id:int,papel:string,intensidade:int}>
     */
    function treinoExercicioNormalizarMusculos(array $dados): array
    {
        $musculos = [];

        if (isset($dados['musculos']) && is_array($dados['musculos'])) {
            foreach ($dados['musculos'] as $item) {
                if (!is_array($item)) {
                    continue;
                }
                $musculoId = treinoCatalogoNormalizarId($item['musculo_id'] ?? $item['id'] ?? null);
                $papel = (string) ($item['papel'] ?? '');
                $intensidadeRaw = $item['intensidade'] ?? 0;
                $intensidade = is_int($intensidadeRaw) ? $intensidadeRaw : (int) $intensidadeRaw;
                if ($musculoId === null) {
                    continue;
                }
                if ($papel !== 'primario' && $papel !== 'secundario') {
                    continue;
                }
                if ($intensidade < 0 || $intensidade > 10) {
                    $intensidade = max(0, min(10, $intensidade));
                }
                $musculos[$musculoId] = [
                    'musculo_id' => $musculoId,
                    'papel' => $papel,
                    'intensidade' => $intensidade,
                ];
            }
            return array_values($musculos);
        }

        $primarios = treinoCatalogoNormalizarIds($dados['musculos_primarios'] ?? []);
        $secundarios = treinoCatalogoNormalizarIds($dados['musculos_secundarios'] ?? []);
        $intensidades = is_array($dados['intensidades'] ?? null) ? $dados['intensidades'] : [];

        foreach ($primarios as $mid) {
            $raw = $intensidades[$mid] ?? $intensidades[(string) $mid] ?? 0;
            $intensidade = is_int($raw) ? $raw : (int) $raw;
            if ($intensidade < 0) $intensidade = 0;
            if ($intensidade > 10) $intensidade = 10;
            $musculos[$mid] = ['musculo_id' => $mid, 'papel' => 'primario', 'intensidade' => $intensidade];
        }
        foreach ($secundarios as $mid) {
            $raw = $intensidades[$mid] ?? $intensidades[(string) $mid] ?? 0;
            $intensidade = is_int($raw) ? $raw : (int) $raw;
            if ($intensidade < 0) $intensidade = 0;
            if ($intensidade > 10) $intensidade = 10;
            $musculos[$mid] = ['musculo_id' => $mid, 'papel' => 'secundario', 'intensidade' => $intensidade];
        }

        return array_values($musculos);
    }
}

if (!function_exists('treinoExercicioNormalizarGrupos')) {
    /**
     * @return array<int, array{grupo_id:int,papel:string}>
     */
    function treinoExercicioNormalizarGrupos(array $dados): array
    {
        $grupos = [];

        if (isset($dados['grupos']) && is_array($dados['grupos'])) {
            foreach ($dados['grupos'] as $item) {
                if (!is_array($item)) {
                    $item = ['grupo_id' => $item, 'papel' => 'primario'];
                }
                $grupoId = treinoCatalogoNormalizarId($item['grupo_id'] ?? $item['id'] ?? null);
                if ($grupoId === null) {
                    continue;
                }
                $papel = (string) ($item['papel'] ?? 'primario');
                if ($papel !== 'primario' && $papel !== 'secundario') {
                    $papel = 'primario';
                }
                if (isset($grupos[$grupoId])) {
                    if ($papel === 'primario') {
                        $grupos[$grupoId]['papel'] = 'primario';
                    }
                    continue;
                }
                $grupos[$grupoId] = ['grupo_id' => $grupoId, 'papel' => $papel];
            }
            return array_values($grupos);
        }

        $legado = treinoCatalogoNormalizarId($dados['grupo_muscular_id'] ?? null);
        if ($legado !== null) {
            return [['grupo_id' => $legado, 'papel' => 'primario']];
        }
        return [];
    }
}

if (!function_exists('treinoExercicioSincronizarGrupos')) {
    /**
     * @param array<int, array{grupo_id:int,papel:string}> $grupos
     */
    function treinoExercicioSincronizarGrupos(PDO $pdo, int $exercicioId, array $grupos): void
    {
        $stmtDel = $pdo->prepare('DELETE FROM tb_treino_exercicio_grupo WHERE exercicio_id = :exercicio_id');
        $stmtDel->bindValue(':exercicio_id', $exercicioId, PDO::PARAM_INT);
        $stmtDel->execute();

        if ($grupos === []) {
            return;
        }

        $stmtIns = $pdo->prepare(
            'INSERT INTO tb_treino_exercicio_grupo (exercicio_id, grupo_id, papel)
             VALUES (:exercicio_id, :grupo_id, :papel)'
        );
        foreach ($grupos as $g) {
            $stmtIns->bindValue(':exercicio_id', $exercicioId, PDO::PARAM_INT);
            $stmtIns->bindValue(':grupo_id', (int) $g['grupo_id'], PDO::PARAM_INT);
            $stmtIns->bindValue(':papel', (string) $g['papel'], PDO::PARAM_STR);
            $stmtIns->execute();
        }
    }
}

if (!function_exists('treinoExercicioSincronizarMusculos')) {
    /**
     * @param array<int, array{musculo_id:int,papel:string,intensidade:int}> $musculos
     */
    function treinoExercicioSincronizarMusculos(PDO $pdo, int $exercicioId, array $musculos): void
    {
        $stmtDel = $pdo->prepare('DELETE FROM tb_treino_exercicio_musculo WHERE exercicio_id = :exercicio_id');
        $stmtDel->bindValue(':exercicio_id', $exercicioId, PDO::PARAM_INT);
        $stmtDel->execute();

        if ($musculos === []) {
            return;
        }

        $stmtIns = $pdo->prepare(
            'INSERT INTO tb_treino_exercicio_musculo (exercicio_id, musculo_id, papel, intensidade)
             VALUES (:exercicio_id, :musculo_id, :papel, :intensidade)'
        );
        foreach ($musculos as $m) {
            $stmtIns->bindValue(':exercicio_id', $exercicioId, PDO::PARAM_INT);
            $stmtIns->bindValue(':musculo_id', (int) $m['musculo_id'], PDO::PARAM_INT);
            $stmtIns->bindValue(':papel', (string) $m['papel'], PDO::PARAM_STR);
            $stmtIns->bindValue(':intensidade', (int) $m['intensidade'], PDO::PARAM_INT);
            $stmtIns->execute();
        }
    }
}

if (!function_exists('treinoExercicioCriar')) {
    function treinoExercicioCriar(array $dados): int
    {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $grupos = treinoExercicioNormalizarGrupos($dados);
            $grupoPrincipal = treinoCatalogoNormalizarId($dados['grupo_muscular_id'] ?? null);
            if ($grupoPrincipal === null && $grupos !== []) {
                $grupoPrincipal = (int) $grupos[0]['grupo_id'];
                foreach ($grupos as $g) {
                    if (($g['papel'] ?? '') === 'primario') {
                        $grupoPrincipal = (int) $g['grupo_id'];
                        break;
                    }
                }
            }

            $stmt = $pdo->prepare(
                'INSERT INTO tb_treino_exercicio
                    (nome, grupo_muscular_id, equipamento_id, carga, repeticoes, tempo, distancia, series, ativo, ordem)
                 VALUES
                    (:nome, :grupo_muscular_id, :equipamento_id, :carga, :repeticoes, :tempo, :distancia, :series, :ativo, :ordem)'
            );
            $stmt->bindValue(':nome', (string) $dados['nome'], PDO::PARAM_STR);
            treinoCatalogoBindValor($stmt, ':grupo_muscular_id', $grupoPrincipal);
            treinoCatalogoBindValor($stmt, ':equipamento_id', treinoCatalogoNormalizarId($dados['equipamento_id'] ?? null));
            $stmt->bindValue(':carga', treinoCatalogoNormalizarBool($dados['carga'] ?? 0, 0), PDO::PARAM_INT);
            $stmt->bindValue(':repeticoes', treinoCatalogoNormalizarBool($dados['repeticoes'] ?? 0, 0), PDO::PARAM_INT);
            $stmt->bindValue(':tempo', treinoCatalogoNormalizarBool($dados['tempo'] ?? 0, 0), PDO::PARAM_INT);
            $stmt->bindValue(':distancia', treinoCatalogoNormalizarBool($dados['distancia'] ?? 0, 0), PDO::PARAM_INT);
            $stmt->bindValue(':series', treinoCatalogoNormalizarBool($dados['series'] ?? 0, 0), PDO::PARAM_INT);
            $stmt->bindValue(':ativo', treinoCatalogoNormalizarBool($dados['ativo'] ?? 1, 1), PDO::PARAM_INT);
            $stmt->bindValue(':ordem', (int) ($dados['ordem'] ?? 0), PDO::PARAM_INT);
            $stmt->execute();

            $id = (int) $pdo->lastInsertId();
            treinoExercicioSincronizarGrupos($pdo, $id, $grupos);
            $musculos = treinoExercicioNormalizarMusculos($dados);
            treinoExercicioSincronizarMusculos($pdo, $id, $musculos);

            $pdo->commit();
            return $id;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}

if (!function_exists('treinoExercicioAtualizar')) {
    function treinoExercicioAtualizar(int $id, array $dados): bool
    {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $grupos = treinoExercicioNormalizarGrupos($dados);
            $grupoPrincipal = treinoCatalogoNormalizarId($dados['grupo_muscular_id'] ?? null);
            if ($grupoPrincipal === null && $grupos !== []) {
                $grupoPrincipal = (int) $grupos[0]['grupo_id'];
                foreach ($grupos as $g) {
                    if (($g['papel'] ?? '') === 'primario') {
                        $grupoPrincipal = (int) $g['grupo_id'];
                        break;
                    }
                }
            }

            $stmt = $pdo->prepare(
                'UPDATE tb_treino_exercicio
                    SET nome = :nome,
                        grupo_muscular_id = :grupo_muscular_id,
                        equipamento_id = :equipamento_id,
                        carga = :carga,
                        repeticoes = :repeticoes,
                        tempo = :tempo,
                        distancia = :distancia,
                        series = :series,
                        ativo = :ativo,
                        ordem = :ordem
                  WHERE id = :id'
            );
            $stmt->bindValue(':nome', (string) $dados['nome'], PDO::PARAM_STR);
            treinoCatalogoBindValor($stmt, ':grupo_muscular_id', $grupoPrincipal);
            treinoCatalogoBindValor($stmt, ':equipamento_id', treinoCatalogoNormalizarId($dados['equipamento_id'] ?? null));
            $stmt->bindValue(':carga', treinoCatalogoNormalizarBool($dados['carga'] ?? 0, 0), PDO::PARAM_INT);
            $stmt->bindValue(':repeticoes', treinoCatalogoNormalizarBool($dados['repeticoes'] ?? 0, 0), PDO::PARAM_INT);
            $stmt->bindValue(':tempo', treinoCatalogoNormalizarBool($dados['tempo'] ?? 0, 0), PDO::PARAM_INT);
            $stmt->bindValue(':distancia', treinoCatalogoNormalizarBool($dados['distancia'] ?? 0, 0), PDO::PARAM_INT);
            $stmt->bindValue(':series', treinoCatalogoNormalizarBool($dados['series'] ?? 0, 0), PDO::PARAM_INT);
            $stmt->bindValue(':ativo', treinoCatalogoNormalizarBool($dados['ativo'] ?? 1, 1), PDO::PARAM_INT);
            $stmt->bindValue(':ordem', (int) ($dados['ordem'] ?? 0), PDO::PARAM_INT);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();

            treinoExercicioSincronizarGrupos($pdo, $id, $grupos);
            $musculos = treinoExercicioNormalizarMusculos($dados);
            treinoExercicioSincronizarMusculos($pdo, $id, $musculos);

            $pdo->commit();
            return true;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}

if (!function_exists('treinoExercicioExcluir')) {
    function treinoExercicioExcluir(int $id): bool
    {
        $pdo = db();

        $refs = [
            ['sql' => 'SELECT COUNT(*) FROM tb_treino_rotina_exercicio WHERE exercicio_id = :id', 'msg' => 'Não é possível excluir: existem rotinas vinculadas a este exercício.'],
            ['sql' => 'SELECT COUNT(*) FROM tb_treino_sessao_exercicio WHERE exercicio_id = :id', 'msg' => 'Não é possível excluir: existem sessões de treino vinculadas a este exercício.'],
        ];
        foreach ($refs as $ref) {
            $stmtRef = $pdo->prepare($ref['sql']);
            $stmtRef->bindValue(':id', $id, PDO::PARAM_INT);
            $stmtRef->execute();
            if ((int) $stmtRef->fetchColumn() > 0) {
                throw new RuntimeException($ref['msg']);
            }
        }

        $pdo->beginTransaction();
        try {
            $stmtG = $pdo->prepare('DELETE FROM tb_treino_exercicio_grupo WHERE exercicio_id = :id');
            $stmtG->bindValue(':id', $id, PDO::PARAM_INT);
            $stmtG->execute();

            $stmtM = $pdo->prepare('DELETE FROM tb_treino_exercicio_musculo WHERE exercicio_id = :id');
            $stmtM->bindValue(':id', $id, PDO::PARAM_INT);
            $stmtM->execute();

            $stmt = $pdo->prepare('DELETE FROM tb_treino_exercicio WHERE id = :id');
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            $ok = $stmt->rowCount() > 0;
            $pdo->commit();
            return $ok;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}

if (!function_exists('treinoOpcoesFiltro')) {
    function treinoOpcoesFiltro(?int $grupoId, ?int $equipamentoId): array
    {
        $pdo = db();

        // Grupos: se equipamento_id informado, limita aos grupos presentes em exercícios daquele equipamento.
        if ($equipamentoId !== null && $equipamentoId > 0) {
            $stmtGrupos = $pdo->prepare(
                'SELECT g.id, g.nome, g.descricao, g.ativo, g.ordem
                 FROM tb_treino_grupo_muscular g
                 WHERE g.ativo = 1
                   AND EXISTS (
                       SELECT 1
                         FROM tb_treino_exercicio_grupo eg
                         INNER JOIN tb_treino_exercicio e ON e.id = eg.exercicio_id
                        WHERE eg.grupo_id = g.id
                          AND e.equipamento_id = :equipamento_id
                   )
                 ORDER BY g.ordem ASC, g.nome ASC, g.id ASC'
            );
            $stmtGrupos->bindValue(':equipamento_id', $equipamentoId, PDO::PARAM_INT);
            $stmtGrupos->execute();
            $gruposRows = $stmtGrupos->fetchAll(PDO::FETCH_ASSOC);
        } else {
            $gruposRows = db()->prepare(
                'SELECT id, nome, descricao, ativo, ordem
                 FROM tb_treino_grupo_muscular
                 WHERE ativo = 1
                 ORDER BY ordem ASC, nome ASC, id ASC'
            );
            $gruposRows->execute();
            $gruposRows = $gruposRows->fetchAll(PDO::FETCH_ASSOC);
        }

        // Equipamentos: se grupo_id informado, limita aos equipamentos presentes em exercícios daquele grupo.
        if ($grupoId !== null && $grupoId > 0) {
            $stmtEq = $pdo->prepare(
                'SELECT eq.id, eq.nome, eq.descricao, eq.ativo, eq.ordem
                 FROM tb_treino_equipamento eq
                 WHERE eq.ativo = 1
                   AND EXISTS (
                       SELECT 1
                         FROM tb_treino_exercicio_grupo eg
                         INNER JOIN tb_treino_exercicio e ON e.id = eg.exercicio_id
                        WHERE eg.grupo_id = :grupo_id
                          AND e.equipamento_id = eq.id
                   )
                 ORDER BY eq.ordem ASC, eq.nome ASC, eq.id ASC'
            );
            $stmtEq->bindValue(':grupo_id', $grupoId, PDO::PARAM_INT);
            $stmtEq->execute();
            $equipRows = $stmtEq->fetchAll(PDO::FETCH_ASSOC);
        } else {
            $stmtEq = $pdo->prepare(
                'SELECT id, nome, descricao, ativo, ordem
                 FROM tb_treino_equipamento
                 WHERE ativo = 1
                 ORDER BY ordem ASC, nome ASC, id ASC'
            );
            $stmtEq->execute();
            $equipRows = $stmtEq->fetchAll(PDO::FETCH_ASSOC);
        }

        $grupoIds = array_map(static fn(array $r): int => (int) $r['id'], $gruposRows);
        $gruposMusculosMapa = treinoGrupoMapearMusculosPorGrupo($grupoIds);

        $grupos = array_map(static function (array $row) use ($gruposMusculosMapa): array {
            $id = (int) $row['id'];
            return [
                'id' => $id,
                'nome' => (string) $row['nome'],
                'descricao' => $row['descricao'] !== null ? (string) $row['descricao'] : null,
                'ativo' => ((int) $row['ativo'] === 1) ? 1 : 0,
                'ordem' => (int) $row['ordem'],
                'musculos' => $gruposMusculosMapa[$id] ?? [],
            ];
        }, $gruposRows);

        $equipamentos = array_map(static function (array $row): array {
            return [
                'id' => (int) $row['id'],
                'nome' => (string) $row['nome'],
                'descricao' => $row['descricao'] !== null ? (string) $row['descricao'] : null,
                'ativo' => ((int) $row['ativo'] === 1) ? 1 : 0,
                'ordem' => (int) $row['ordem'],
            ];
        }, $equipRows);

        // Listas completas para formulários (independentes dos filtros da listagem).
        $stmtTodosGrupos = $pdo->prepare(
            'SELECT id, nome, descricao, ativo, ordem
               FROM tb_treino_grupo_muscular
              WHERE ativo = 1
              ORDER BY ordem ASC, nome ASC, id ASC'
        );
        $stmtTodosGrupos->execute();
        $todosGruposRows = $stmtTodosGrupos->fetchAll(PDO::FETCH_ASSOC);
        $todosGruposIds = array_map(static fn(array $r): int => (int) $r['id'], $todosGruposRows);
        $todosGruposMusculos = treinoGrupoMapearMusculosPorGrupo($todosGruposIds);
        $todosGrupos = array_map(static function (array $row) use ($todosGruposMusculos): array {
            $id = (int) $row['id'];
            return [
                'id' => $id,
                'nome' => (string) $row['nome'],
                'descricao' => $row['descricao'] !== null ? (string) $row['descricao'] : null,
                'ativo' => ((int) $row['ativo'] === 1) ? 1 : 0,
                'ordem' => (int) $row['ordem'],
                'musculos' => $todosGruposMusculos[$id] ?? [],
            ];
        }, $todosGruposRows);

        $stmtTodosEquip = $pdo->prepare(
            'SELECT id, nome, descricao, ativo, ordem
               FROM tb_treino_equipamento
              WHERE ativo = 1
              ORDER BY ordem ASC, nome ASC, id ASC'
        );
        $stmtTodosEquip->execute();
        $todosEquipamentos = array_map(static function (array $row): array {
            return [
                'id' => (int) $row['id'],
                'nome' => (string) $row['nome'],
                'descricao' => $row['descricao'] !== null ? (string) $row['descricao'] : null,
                'ativo' => ((int) $row['ativo'] === 1) ? 1 : 0,
                'ordem' => (int) $row['ordem'],
            ];
        }, $stmtTodosEquip->fetchAll(PDO::FETCH_ASSOC));

        $musculos = treinoMusculoListar(true);

        // Vínculos N:N completos (para formulários de cadastro).
        $stmtV = $pdo->prepare(
            'SELECT grupo_id, equipamento_id
             FROM tb_treino_grupo_equipamento
             ORDER BY grupo_id ASC, equipamento_id ASC'
        );
        $stmtV->execute();
        $vincRows = $stmtV->fetchAll(PDO::FETCH_ASSOC);

        $grupoParaEquipamentos = [];
        $equipamentoParaGrupos = [];
        foreach ($vincRows as $v) {
            $gid = (int) $v['grupo_id'];
            $eid = (int) $v['equipamento_id'];
            if (!isset($grupoParaEquipamentos[$gid])) {
                $grupoParaEquipamentos[$gid] = [];
            }
            if (!isset($equipamentoParaGrupos[$eid])) {
                $equipamentoParaGrupos[$eid] = [];
            }
            $grupoParaEquipamentos[$gid][] = $eid;
            $equipamentoParaGrupos[$eid][] = $gid;
        }

        // Garantir chaves string/int consistentes no JSON (objetos/mapas).
        $vinculosGrupo = [];
        foreach ($grupoParaEquipamentos as $gid => $eids) {
            $vinculosGrupo[(string) $gid] = array_values(array_unique(array_map('intval', $eids)));
        }
        $vinculosEquipamento = [];
        foreach ($equipamentoParaGrupos as $eid => $gids) {
            $vinculosEquipamento[(string) $eid] = array_values(array_unique(array_map('intval', $gids)));
        }

        $stmtVM = $pdo->prepare(
            'SELECT grupo_id, musculo_id
               FROM tb_treino_grupo_musculo
              ORDER BY grupo_id ASC, musculo_id ASC'
        );
        $stmtVM->execute();
        $grupoParaMusculos = [];
        foreach ($stmtVM->fetchAll(PDO::FETCH_ASSOC) as $vm) {
            $gid = (string) ((int) $vm['grupo_id']);
            if (!isset($grupoParaMusculos[$gid])) {
                $grupoParaMusculos[$gid] = [];
            }
            $grupoParaMusculos[$gid][] = (int) $vm['musculo_id'];
        }

        return [
            'grupos' => $grupos,
            'equipamentos' => $equipamentos,
            'todos_grupos' => $todosGrupos,
            'todos_equipamentos' => $todosEquipamentos,
            'musculos' => $musculos,
            'vinculos' => [
                'grupo_para_equipamentos' => $vinculosGrupo,
                'equipamento_para_grupos' => $vinculosEquipamento,
                'grupo_para_musculos' => $grupoParaMusculos,
            ],
        ];
    }
}
