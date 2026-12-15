<?php
declare(strict_types=1);

require_once __DIR__ . '/../configuracao/conexao.php';

$__treinoCatalogo = __DIR__ . '/treino_catalogo.php';
if (is_file($__treinoCatalogo)) {
    require_once $__treinoCatalogo;
}
unset($__treinoCatalogo);

if (!function_exists('treinoRotinaTiposSerie')) {
    function treinoRotinaTiposSerie(): array
    {
        return ['aquecimento', 'normal', 'ate_falha', 'drop_set'];
    }
}

if (!function_exists('treinoRotinaNormalizarTexto')) {
    function treinoRotinaNormalizarTexto(mixed $valor, int $max = 255): ?string
    {
        if ($valor === null) {
            return null;
        }
        $texto = trim((string) $valor);
        if ($texto === '') {
            return null;
        }
        if (strlen($texto) > $max) {
            $texto = substr($texto, 0, $max);
        }
        return $texto;
    }
}

if (!function_exists('treinoRotinaNormalizarInt')) {
    function treinoRotinaNormalizarInt(mixed $valor, int $min = 0, ?int $max = null): ?int
    {
        if ($valor === null || $valor === '') {
            return null;
        }
        if (is_int($valor)) {
            $n = $valor;
        } elseif (is_string($valor) && preg_match('/^-?\d+$/', trim($valor))) {
            $n = (int) trim($valor);
        } else {
            return null;
        }
        if ($n < $min) {
            return null;
        }
        if ($max !== null && $n > $max) {
            return null;
        }
        return $n;
    }
}

if (!function_exists('treinoRotinaNormalizarDecimal')) {
    /**
     * Normaliza decimal opcional (ex.: carga). Aceita vírgula/ponto.
     * Retorna string formatada com ponto ou null. Rejeita negativos e > 2 casas.
     */
    function treinoRotinaNormalizarDecimal(mixed $valor, string $campo = 'Valor', float $max = 99999999.99): ?string
    {
        if ($valor === null || $valor === '') {
            return null;
        }
        $texto = trim((string) $valor);
        if ($texto === '') {
            return null;
        }
        // aceita "1.234,56" / "1234,56" / "1234.56"
        if (strpos($texto, ',') !== false) {
            $texto = str_replace('.', '', $texto);
            $texto = str_replace(',', '.', $texto);
        }
        if (!preg_match('/^\d+(\.\d{1,2})?$/', $texto)) {
            throw new InvalidArgumentException($campo . ' deve ser numérico, maior ou igual a zero e com no máximo 2 casas decimais.');
        }
        $numero = (float) $texto;
        if ($numero < 0) {
            throw new InvalidArgumentException($campo . ' não pode ser negativo.');
        }
        if ($numero > $max) {
            throw new InvalidArgumentException($campo . ' excede o limite permitido.');
        }
        return number_format($numero, 2, '.', '');
    }
}

if (!function_exists('treinoRotinaExigirId')) {
    function treinoRotinaExigirId(mixed $valor, string $campo = 'ID'): int
    {
        $id = treinoRotinaNormalizarInt($valor, 1);
        if ($id === null) {
            throw new InvalidArgumentException($campo . ' inválido.');
        }
        return $id;
    }
}

if (!function_exists('treinoRotinaValidarTipoSerie')) {
    function treinoRotinaValidarTipoSerie(mixed $valor): string
    {
        $tipo = is_string($valor) ? trim(strtolower($valor)) : '';
        if (!in_array($tipo, treinoRotinaTiposSerie(), true)) {
            throw new InvalidArgumentException('Tipo de série inválido.');
        }
        return $tipo;
    }
}

if (!function_exists('treinoRotinaBuscar')) {
    function treinoRotinaBuscar(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        $stmt = db()->prepare(
            'SELECT id, nome, descricao, usuario_id, ativo, criado_em, atualizado_em
               FROM tb_treino_rotina
              WHERE id = :id
              LIMIT 1'
        );
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ?: null;
    }
}

if (!function_exists('treinoRotinaListar')) {
    function treinoRotinaListar(bool $ativoSo = false): array
    {
        $where = $ativoSo ? 'WHERE r.ativo = 1' : '';
        $sql = 'SELECT r.id, r.nome, r.descricao, r.usuario_id, r.ativo, r.criado_em, r.atualizado_em,
                       COUNT(re.id) AS total_exercicios,
                       ue.ultima_execucao_em,
                       ue.sessoes_abertas
                  FROM tb_treino_rotina r
             LEFT JOIN tb_treino_rotina_exercicio re ON re.rotina_id = r.id
             LEFT JOIN (
                       SELECT rotina_id,
                              MAX(iniciada_em) AS ultima_execucao_em,
                              SUM(CASE WHEN finalizada_em IS NULL THEN 1 ELSE 0 END) AS sessoes_abertas
                         FROM tb_treino_sessao
                        GROUP BY rotina_id
                       ) ue ON ue.rotina_id = r.id
                ' . $where . '
              GROUP BY r.id, r.nome, r.descricao, r.usuario_id, r.ativo, r.criado_em, r.atualizado_em, ue.ultima_execucao_em, ue.sessoes_abertas
              ORDER BY r.ativo DESC, r.nome ASC, r.id DESC';
        $stmt = db()->query($sql);
        $rows = $stmt ? $stmt->fetchAll() : [];
        foreach ($rows as &$row) {
            $row['id'] = (int) $row['id'];
            $row['ativo'] = (int) $row['ativo'];
            $row['total_exercicios'] = (int) ($row['total_exercicios'] ?? 0);
            $row['em_execucao'] = ((int) ($row['sessoes_abertas'] ?? 0) > 0) ? 1 : 0;
        }
        unset($row);
        return $rows;
    }
}

if (!function_exists('treinoRotinaCriar')) {
    function treinoRotinaCriar(array $dados): int
    {
        $nome = treinoRotinaNormalizarTexto($dados['nome'] ?? null, 160);
        if ($nome === null) {
            throw new InvalidArgumentException('Nome da rotina é obrigatório.');
        }
        $descricao = treinoRotinaNormalizarTexto($dados['descricao'] ?? null, 65535);
        $ativo = isset($dados['ativo']) ? ((int) $dados['ativo'] === 0 ? 0 : 1) : 1;
        $usuarioId = treinoRotinaNormalizarInt($dados['usuario_id'] ?? null, 1);

        $pdo = db();
        $iniciarTransacao = !$pdo->inTransaction();
        if ($iniciarTransacao) {
            $pdo->beginTransaction();
        }
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO tb_treino_rotina (nome, descricao, usuario_id, ativo)
                 VALUES (:nome, :descricao, :usuario_id, :ativo)'
            );
            $stmt->bindValue(':nome', $nome);
            $stmt->bindValue(':descricao', $descricao, $descricao === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $stmt->bindValue(':usuario_id', $usuarioId, $usuarioId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $stmt->bindValue(':ativo', $ativo, PDO::PARAM_INT);
            $stmt->execute();
            $id = (int) $pdo->lastInsertId();

            if (isset($dados['exercicios']) && is_array($dados['exercicios'])) {
                treinoRotinaSincronizarExercicios($pdo, $id, $dados['exercicios']);
            }

            if ($iniciarTransacao) {
                $pdo->commit();
            }
            return $id;
        } catch (Throwable $e) {
            if ($iniciarTransacao && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}

if (!function_exists('treinoRotinaAtualizar')) {
    function treinoRotinaAtualizar(int $id, array $dados): bool
    {
        $id = treinoRotinaExigirId($id, 'Rotina');
        $nome = treinoRotinaNormalizarTexto($dados['nome'] ?? null, 160);
        if ($nome === null) {
            throw new InvalidArgumentException('Nome da rotina é obrigatório.');
        }
        $descricao = treinoRotinaNormalizarTexto($dados['descricao'] ?? null, 65535);
        $ativo = isset($dados['ativo']) ? ((int) $dados['ativo'] === 0 ? 0 : 1) : 1;
        $usuarioId = treinoRotinaNormalizarInt($dados['usuario_id'] ?? null, 1);

        $pdo = db();
        $iniciarTransacao = !$pdo->inTransaction();
        if ($iniciarTransacao) {
            $pdo->beginTransaction();
        }
        try {
            $stmt = $pdo->prepare(
                'UPDATE tb_treino_rotina
                    SET nome = :nome,
                        descricao = :descricao,
                        usuario_id = :usuario_id,
                        ativo = :ativo
                  WHERE id = :id'
            );
            $stmt->bindValue(':nome', $nome);
            $stmt->bindValue(':descricao', $descricao, $descricao === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $stmt->bindValue(':usuario_id', $usuarioId, $usuarioId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $stmt->bindValue(':ativo', $ativo, PDO::PARAM_INT);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            $afetados = $stmt->rowCount();

            if (isset($dados['exercicios']) && is_array($dados['exercicios'])) {
                treinoRotinaSincronizarExercicios($pdo, $id, $dados['exercicios']);
            }

            if ($iniciarTransacao) {
                $pdo->commit();
            }
            return $afetados >= 0;
        } catch (Throwable $e) {
            if ($iniciarTransacao && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}

if (!function_exists('treinoRotinaSincronizarExercicios')) {
    /**
     * Sincroniza exercícios da rotina preservando IDs de vínculos existentes (por exercicio_id).
     * Remove vínculos ausentes (CASCADE remove séries). Usar dentro de transação.
     */
    function treinoRotinaSincronizarExercicios(PDO $pdo, int $rotinaId, array $exercicios): void
    {
        $rotinaId = treinoRotinaExigirId($rotinaId, 'Rotina');

        $existentesStmt = $pdo->prepare('SELECT id, exercicio_id FROM tb_treino_rotina_exercicio WHERE rotina_id = :rotina_id');
        $existentesStmt->bindValue(':rotina_id', $rotinaId, PDO::PARAM_INT);
        $existentesStmt->execute();
        $mapaExistente = [];
        foreach ($existentesStmt->fetchAll() as $row) {
            $mapaExistente[(int) $row['exercicio_id']] = (int) $row['id'];
        }

        $manterExercicioIds = [];
        $ordemAuto = 0;
        foreach ($exercicios as $item) {
            if (!is_array($item)) {
                // Aceita lista simples de IDs (checkboxes do modal) além de itens associativos.
                $item = ['exercicio_id' => $item];
            }
            $exercicioId = treinoRotinaNormalizarInt($item['exercicio_id'] ?? $item['id'] ?? null, 1);
            if ($exercicioId === null) {
                continue;
            }
            if (isset($manterExercicioIds[$exercicioId])) {
                continue; // evita duplicidade no payload
            }

            if (function_exists('treinoExercicioBuscar')) {
                $ex = treinoExercicioBuscar($exercicioId);
                if (!$ex) {
                    throw new InvalidArgumentException('Exercício #' . $exercicioId . ' não encontrado.');
                }
            }

            $ordem = treinoRotinaNormalizarInt($item['ordem'] ?? $ordemAuto, 0);
            if ($ordem === null) {
                $ordem = $ordemAuto;
            }
            $observacao = treinoRotinaNormalizarTexto($item['observacao'] ?? null, 65535);

            if (isset($mapaExistente[$exercicioId])) {
                $upd = $pdo->prepare(
                    'UPDATE tb_treino_rotina_exercicio SET ordem = :ordem, observacao = :observacao WHERE id = :id'
                );
                $upd->bindValue(':ordem', $ordem, PDO::PARAM_INT);
                $upd->bindValue(':observacao', $observacao, $observacao === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
                $upd->bindValue(':id', $mapaExistente[$exercicioId], PDO::PARAM_INT);
                $upd->execute();
            } else {
                $ins = $pdo->prepare(
                    'INSERT INTO tb_treino_rotina_exercicio (rotina_id, exercicio_id, ordem, observacao)
                     VALUES (:rotina_id, :exercicio_id, :ordem, :observacao)'
                );
                $ins->bindValue(':rotina_id', $rotinaId, PDO::PARAM_INT);
                $ins->bindValue(':exercicio_id', $exercicioId, PDO::PARAM_INT);
                $ins->bindValue(':ordem', $ordem, PDO::PARAM_INT);
                $ins->bindValue(':observacao', $observacao, $observacao === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
                try {
                    $ins->execute();
                } catch (PDOException $e) {
                    if (treinoRotinaEhConflitoUnico($e)) {
                        throw new RuntimeException('Exercício já adicionado à rotina.');
                    }
                    throw $e;
                }
            }

            $manterExercicioIds[$exercicioId] = true;
            $ordemAuto++;
        }

        // Remove vínculos ausentes
        $idsExistentes = $mapaExistente; // exercicio_id => rotina_exercicio_id
        foreach ($idsExistentes as $exId => $vinculoId) {
            if (!isset($manterExercicioIds[$exId])) {
                $del = $pdo->prepare('DELETE FROM tb_treino_rotina_exercicio WHERE id = :id');
                $del->bindValue(':id', $vinculoId, PDO::PARAM_INT);
                $del->execute();
            }
        }
    }
}

if (!function_exists('treinoRotinaEhConflitoUnico')) {
    function treinoRotinaEhConflitoUnico(Throwable $e): bool
    {
        if (!$e instanceof PDOException) {
            return false;
        }
        $sqlState = (string) $e->getCode();
        $info = $e->errorInfo[1] ?? null;
        return $sqlState === '23000' || $info === 1062;
    }
}

if (!function_exists('treinoRotinaExcluir')) {
    function treinoRotinaExcluir(int $id): bool
    {
        $id = treinoRotinaExigirId($id, 'Rotina');
        $stmt = db()->prepare('DELETE FROM tb_treino_rotina WHERE id = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }
}

if (!function_exists('treinoRotinaDetalhes')) {
    function treinoRotinaDetalhes(int $id): ?array
    {
        $rotina = treinoRotinaBuscar($id);
        if (!$rotina) {
            return null;
        }

        $pdo = db();

        $stmtEx = $pdo->prepare(
            'SELECT re.id, re.rotina_id, re.exercicio_id, re.ordem, re.observacao, re.criado_em, re.atualizado_em
               FROM tb_treino_rotina_exercicio re
              WHERE re.rotina_id = :rotina_id
              ORDER BY re.ordem ASC, re.id ASC'
        );
        $stmtEx->bindValue(':rotina_id', $id, PDO::PARAM_INT);
        $stmtEx->execute();
        $exercicios = $stmtEx->fetchAll();

        $vinculoIds = [];
        foreach ($exercicios as $ex) {
            $vinculoIds[] = (int) $ex['id'];
        }

        $seriesPorVinculo = [];
        if ($vinculoIds !== []) {
            $placeholders = implode(',', array_fill(0, count($vinculoIds), '?'));
            $stmtSeries = $pdo->prepare(
                'SELECT id, rotina_exercicio_id, numero, tipo, carga, repeticoes, tempo_segundos, distancia_m, descanso_segundos, criado_em, atualizado_em
                   FROM tb_treino_rotina_serie
                  WHERE rotina_exercicio_id IN (' . $placeholders . ')
                  ORDER BY rotina_exercicio_id ASC, numero ASC, id ASC'
            );
            foreach ($vinculoIds as $i => $vid) {
                $stmtSeries->bindValue($i + 1, $vid, PDO::PARAM_INT);
            }
            $stmtSeries->execute();
            foreach ($stmtSeries->fetchAll() as $serie) {
                $vid = (int) $serie['rotina_exercicio_id'];
                if (!isset($seriesPorVinculo[$vid])) {
                    $seriesPorVinculo[$vid] = [];
                }
                $seriesPorVinculo[$vid][] = treinoRotinaNormalizarSerieRow($serie);
            }
        }

        $exerciciosOut = [];
        foreach ($exercicios as $ex) {
            $vid = (int) $ex['id'];
            $exercicioId = (int) $ex['exercicio_id'];
            $dadosExercicio = null;
            if (function_exists('treinoExercicioBuscar')) {
                $dadosExercicio = treinoExercicioBuscar($exercicioId) ?: null;
            }
            $item = [
                'id' => $vid,
                'rotina_id' => (int) $ex['rotina_id'],
                'exercicio_id' => $exercicioId,
                'ordem' => (int) ($ex['ordem'] ?? 0),
                'observacao' => $ex['observacao'],
                'exercicio' => $dadosExercicio,
                'series' => $seriesPorVinculo[$vid] ?? [],
            ];
            // Achata alguns campos úteis do catálogo quando disponíveis (sem sobrescrever vínculo)
            if (is_array($dadosExercicio)) {
                foreach (['nome', 'grupo_muscular_id', 'equipamento_id', 'grupo_nome', 'equipamento_nome', 'musculos'] as $k) {
                    if (array_key_exists($k, $dadosExercicio) && !array_key_exists($k, $item)) {
                        $item[$k] = $dadosExercicio[$k];
                    }
                }
            }
            $exerciciosOut[] = $item;
        }

        // Sessões resumidas
        $stmtSess = $pdo->prepare(
            'SELECT s.id, s.rotina_id, s.usuario_id, s.iniciada_em, s.finalizada_em, s.observacao,
                    COUNT(DISTINCT se.id) AS total_exercicios,
                    COUNT(ss.id) AS total_series,
                    SUM(CASE WHEN ss.concluida_em IS NOT NULL THEN 1 ELSE 0 END) AS total_series_concluidas
               FROM tb_treino_sessao s
          LEFT JOIN tb_treino_sessao_exercicio se ON se.sessao_id = s.id
          LEFT JOIN tb_treino_sessao_serie ss ON ss.sessao_exercicio_id = se.id
              WHERE s.rotina_id = :rotina_id
              GROUP BY s.id, s.rotina_id, s.usuario_id, s.iniciada_em, s.finalizada_em, s.observacao
              ORDER BY s.iniciada_em DESC, s.id DESC
              LIMIT 50'
        );
        $stmtSess->bindValue(':rotina_id', $id, PDO::PARAM_INT);
        $stmtSess->execute();
        $sessoes = [];
        foreach ($stmtSess->fetchAll() as $s) {
            $sessoes[] = [
                'id' => (int) $s['id'],
                'rotina_id' => (int) $s['rotina_id'],
                'usuario_id' => $s['usuario_id'] !== null ? (int) $s['usuario_id'] : null,
                'iniciada_em' => $s['iniciada_em'],
                'finalizada_em' => $s['finalizada_em'],
                'observacao' => $s['observacao'],
                'total_exercicios' => (int) ($s['total_exercicios'] ?? 0),
                'total_series' => (int) ($s['total_series'] ?? 0),
                'total_series_concluidas' => (int) ($s['total_series_concluidas'] ?? 0),
            ];
        }

        // Sessão aberta (para a tela de execução usar os IDs reais da sessão).
        $sessaoAtiva = null;
        $stmtAtiva = $pdo->prepare(
            'SELECT id, rotina_id, usuario_id, iniciada_em, finalizada_em, observacao
               FROM tb_treino_sessao
              WHERE rotina_id = :rotina_id
                AND finalizada_em IS NULL
              ORDER BY iniciada_em DESC, id DESC
              LIMIT 1'
        );
        $stmtAtiva->bindValue(':rotina_id', $id, PDO::PARAM_INT);
        $stmtAtiva->execute();
        $sessaoRow = $stmtAtiva->fetch();

        if ($sessaoRow) {
            $sessaoAtiva = [
                'id' => (int) $sessaoRow['id'],
                'rotina_id' => (int) $sessaoRow['rotina_id'],
                'usuario_id' => $sessaoRow['usuario_id'] !== null ? (int) $sessaoRow['usuario_id'] : null,
                'iniciada_em' => $sessaoRow['iniciada_em'],
                'finalizada_em' => $sessaoRow['finalizada_em'],
                'observacao' => $sessaoRow['observacao'],
                'exercicios' => [],
            ];

            $sessaoId = (int) $sessaoRow['id'];
            $stmtSe = $pdo->prepare(
                'SELECT id, sessao_id, exercicio_id, ordem, observacao
                   FROM tb_treino_sessao_exercicio
                  WHERE sessao_id = :sessao_id
                  ORDER BY ordem ASC, id ASC'
            );
            $stmtSe->bindValue(':sessao_id', $sessaoId, PDO::PARAM_INT);
            $stmtSe->execute();
            $sessaoExercicios = $stmtSe->fetchAll();

            $sessaoExercicioIds = [];
            foreach ($sessaoExercicios as $se) {
                $sessaoExercicioIds[] = (int) $se['id'];
            }

            $seriesPorSessaoExercicio = [];
            if ($sessaoExercicioIds !== []) {
                $placeholdersSe = implode(',', array_fill(0, count($sessaoExercicioIds), '?'));
                $stmtSs = $pdo->prepare(
                    'SELECT id, sessao_exercicio_id, numero, tipo, carga, repeticoes, tempo_segundos,
                            distancia_m, descanso_segundos, concluida_em, criado_em, atualizado_em
                       FROM tb_treino_sessao_serie
                      WHERE sessao_exercicio_id IN (' . $placeholdersSe . ')
                      ORDER BY sessao_exercicio_id ASC, numero ASC, id ASC'
                );
                foreach ($sessaoExercicioIds as $i => $seId) {
                    $stmtSs->bindValue($i + 1, $seId, PDO::PARAM_INT);
                }
                $stmtSs->execute();
                foreach ($stmtSs->fetchAll() as $serie) {
                    $seId = (int) $serie['sessao_exercicio_id'];
                    if (!isset($seriesPorSessaoExercicio[$seId])) {
                        $seriesPorSessaoExercicio[$seId] = [];
                    }
                    $seriesPorSessaoExercicio[$seId][] = treinoSessaoNormalizarSerieRow($serie);
                }
            }

            $nomesPorExercicio = [];
            foreach ($exerciciosOut as $itemRotina) {
                $nomesPorExercicio[(int) $itemRotina['exercicio_id']] = $itemRotina['nome'] ?? null;
            }

            foreach ($sessaoExercicios as $se) {
                $seId = (int) $se['id'];
                $exercicioId = (int) $se['exercicio_id'];
                $dadosExercicioSessao = null;
                if (function_exists('treinoExercicioBuscar')) {
                    $dadosExercicioSessao = treinoExercicioBuscar($exercicioId) ?: null;
                }
                $nomeExercicioSessao = $nomesPorExercicio[$exercicioId] ?? null;
                if ($nomeExercicioSessao === null && is_array($dadosExercicioSessao)) {
                    $nomeExercicioSessao = $dadosExercicioSessao['nome'] ?? null;
                }
                $sessaoAtiva['exercicios'][] = [
                    'id' => $seId,
                    'sessao_exercicio_id' => $seId,
                    'sessao_id' => (int) $se['sessao_id'],
                    'exercicio_id' => $exercicioId,
                    'ordem' => (int) ($se['ordem'] ?? 0),
                    'observacao' => $se['observacao'],
                    'nome' => $nomeExercicioSessao,
                    'exercicio' => $dadosExercicioSessao,
                    'series' => $seriesPorSessaoExercicio[$seId] ?? [],
                ];
            }
        }

        $rotina['id'] = (int) $rotina['id'];
        $rotina['ativo'] = (int) ($rotina['ativo'] ?? 0);

        return [
            'rotina' => $rotina,
            'exercicios' => $exerciciosOut,
            'sessoes' => $sessoes,
            'sessao_ativa' => $sessaoAtiva,
        ];
    }
}

if (!function_exists('treinoRotinaNormalizarSerieRow')) {
    function treinoRotinaNormalizarSerieRow(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'rotina_exercicio_id' => (int) $row['rotina_exercicio_id'],
            'numero' => (int) $row['numero'],
            'tipo' => (string) $row['tipo'],
            'carga' => $row['carga'] !== null ? (string) $row['carga'] : null,
            'repeticoes' => $row['repeticoes'] !== null ? (int) $row['repeticoes'] : null,
            'tempo_segundos' => $row['tempo_segundos'] !== null ? (int) $row['tempo_segundos'] : null,
            'distancia_m' => $row['distancia_m'] !== null ? (string) $row['distancia_m'] : null,
            'descanso_segundos' => $row['descanso_segundos'] !== null ? (int) $row['descanso_segundos'] : null,
            'criado_em' => $row['criado_em'] ?? null,
            'atualizado_em' => $row['atualizado_em'] ?? null,
        ];
    }
}

if (!function_exists('treinoSessaoNormalizarSerieRow')) {
    function treinoSessaoNormalizarSerieRow(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'sessao_exercicio_id' => (int) $row['sessao_exercicio_id'],
            'numero' => (int) $row['numero'],
            'tipo' => (string) $row['tipo'],
            'carga' => $row['carga'] !== null ? (string) $row['carga'] : null,
            'repeticoes' => $row['repeticoes'] !== null ? (int) $row['repeticoes'] : null,
            'tempo_segundos' => $row['tempo_segundos'] !== null ? (int) $row['tempo_segundos'] : null,
            'distancia_m' => $row['distancia_m'] !== null ? (string) $row['distancia_m'] : null,
            'descanso_segundos' => $row['descanso_segundos'] !== null ? (int) $row['descanso_segundos'] : null,
            'concluida_em' => $row['concluida_em'] ?? null,
            'concluida' => !empty($row['concluida_em']) ? 1 : 0,
            'criado_em' => $row['criado_em'] ?? null,
            'atualizado_em' => $row['atualizado_em'] ?? null,
        ];
    }
}

if (!function_exists('treinoRotinaExercicioBuscarVinculo')) {
    function treinoRotinaExercicioBuscarVinculo(int $id): ?array
    {
        $stmt = db()->prepare(
            'SELECT id, rotina_id, exercicio_id, ordem, observacao
               FROM tb_treino_rotina_exercicio
              WHERE id = :id
              LIMIT 1'
        );
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ?: null;
    }
}

if (!function_exists('treinoRotinaExercicioAdicionar')) {
    function treinoRotinaExercicioAdicionar(int $rotinaId, int $exercicioId, int $ordem = 0, ?string $observacao = null): int
    {
        $rotinaId = treinoRotinaExigirId($rotinaId, 'Rotina');
        $exercicioId = treinoRotinaExigirId($exercicioId, 'Exercício');
        if ($ordem < 0) {
            throw new InvalidArgumentException('Ordem deve ser maior ou igual a zero.');
        }
        $observacao = treinoRotinaNormalizarTexto($observacao, 65535);

        if (!treinoRotinaBuscar($rotinaId)) {
            throw new InvalidArgumentException('Rotina não encontrada.');
        }
        if (function_exists('treinoExercicioBuscar')) {
            $ex = treinoExercicioBuscar($exercicioId);
            if (!$ex) {
                throw new InvalidArgumentException('Exercício não encontrado.');
            }
        }

        $stmt = db()->prepare(
            'INSERT INTO tb_treino_rotina_exercicio (rotina_id, exercicio_id, ordem, observacao)
             VALUES (:rotina_id, :exercicio_id, :ordem, :observacao)'
        );
        $stmt->bindValue(':rotina_id', $rotinaId, PDO::PARAM_INT);
        $stmt->bindValue(':exercicio_id', $exercicioId, PDO::PARAM_INT);
        $stmt->bindValue(':ordem', $ordem, PDO::PARAM_INT);
        $stmt->bindValue(':observacao', $observacao, $observacao === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        try {
            $stmt->execute();
        } catch (PDOException $e) {
            if (treinoRotinaEhConflitoUnico($e)) {
                throw new RuntimeException('Este exercício já foi adicionado à rotina.');
            }
            throw $e;
        }
        return (int) db()->lastInsertId();
    }
}

if (!function_exists('treinoRotinaExercicioSubstituir')) {
    /**
     * Substitui o exercício de um vínculo da rotina, preservando a ordem e as séries planejadas.
     */
    function treinoRotinaExercicioSubstituir(int $id, int $exercicioId): bool
    {
        $id = treinoRotinaExigirId($id, 'Exercício da rotina');
        $exercicioId = treinoRotinaExigirId($exercicioId, 'Exercício');

        $vinculo = treinoRotinaExercicioBuscarVinculo($id);
        if (!$vinculo) {
            return false;
        }
        if ((int) $vinculo['exercicio_id'] === $exercicioId) {
            return true;
        }
        if (function_exists('treinoExercicioBuscar')) {
            $ex = treinoExercicioBuscar($exercicioId);
            if (!$ex) {
                throw new InvalidArgumentException('Exercício não encontrado.');
            }
        }

        $stmt = db()->prepare(
            'UPDATE tb_treino_rotina_exercicio
                SET exercicio_id = :exercicio_id
              WHERE id = :id'
        );
        $stmt->bindValue(':exercicio_id', $exercicioId, PDO::PARAM_INT);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        try {
            $stmt->execute();
        } catch (PDOException $e) {
            if (treinoRotinaEhConflitoUnico($e)) {
                throw new RuntimeException('Este exercício já está na rotina.');
            }
            throw $e;
        }
        return true;
    }
}

if (!function_exists('treinoRotinaExercicioRemover')) {
    function treinoRotinaExercicioRemover(int $id): bool
    {
        $id = treinoRotinaExigirId($id, 'Exercício da rotina');
        $stmt = db()->prepare('DELETE FROM tb_treino_rotina_exercicio WHERE id = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }
}

if (!function_exists('treinoRotinaSerieExcluir')) {
    function treinoRotinaSerieExcluir(int $id, ?int $rotinaExercicioId = null): bool
    {
        $id = treinoRotinaExigirId($id, 'Série');
        if ($rotinaExercicioId !== null && $rotinaExercicioId > 0) {
            $stmt = db()->prepare('DELETE FROM tb_treino_rotina_serie WHERE id = :id AND rotina_exercicio_id = :rid');
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->bindValue(':rid', $rotinaExercicioId, PDO::PARAM_INT);
        } else {
            $stmt = db()->prepare('DELETE FROM tb_treino_rotina_serie WHERE id = :id');
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        }
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }
}

if (!function_exists('treinoRotinaSerieSalvar')) {
    /**
     * Cria ou atualiza série planejada. Se receber 'id', atualiza; senão insere.
     * Conflito de (rotina_exercicio_id, numero) gera RuntimeException (mapear para 409).
     */
    function treinoRotinaSerieSalvar(array $dados): int
    {
        $id = treinoRotinaNormalizarInt($dados['id'] ?? null, 1);
        $rotinaExercicioId = treinoRotinaExigirId($dados['rotina_exercicio_id'] ?? null, 'Exercício da rotina');
        $numero = treinoRotinaNormalizarInt($dados['numero'] ?? null, 1);
        if ($numero === null) {
            throw new InvalidArgumentException('Número da série deve ser maior que zero.');
        }
        $tipo = treinoRotinaValidarTipoSerie($dados['tipo'] ?? 'normal');

        $carga = treinoRotinaNormalizarDecimal($dados['carga'] ?? null, 'Carga');
        $repeticoes = treinoRotinaNormalizarInt($dados['repeticoes'] ?? null, 0);
        if (($dados['repeticoes'] ?? null) !== null && ($dados['repeticoes'] ?? '') !== '' && $repeticoes === null) {
            throw new InvalidArgumentException('Repetições deve ser um número inteiro maior ou igual a zero.');
        }
        $tempo = treinoRotinaNormalizarInt($dados['tempo_segundos'] ?? null, 0);
        if (($dados['tempo_segundos'] ?? null) !== null && ($dados['tempo_segundos'] ?? '') !== '' && $tempo === null) {
            throw new InvalidArgumentException('Tempo deve ser um número inteiro maior ou igual a zero (segundos).');
        }
        $distancia = treinoRotinaNormalizarInt($dados['distancia_m'] ?? null, 0);
        if (($dados['distancia_m'] ?? null) !== null && ($dados['distancia_m'] ?? '') !== '' && $distancia === null) {
            throw new InvalidArgumentException('Distância deve ser um número inteiro maior ou igual a zero (metros).');
        }
        $descanso = treinoRotinaNormalizarInt($dados['descanso_segundos'] ?? null, 0);
        if (($dados['descanso_segundos'] ?? null) !== null && ($dados['descanso_segundos'] ?? '') !== '' && $descanso === null) {
            throw new InvalidArgumentException('Descanso deve ser um número inteiro maior ou igual a zero (segundos).');
        }

        $vinculo = treinoRotinaExercicioBuscarVinculo($rotinaExercicioId);
        if (!$vinculo) {
            throw new InvalidArgumentException('Exercício da rotina não encontrado.');
        }

        $pdo = db();

        if ($id !== null) {
            $stmt = $pdo->prepare(
                'UPDATE tb_treino_rotina_serie
                    SET rotina_exercicio_id = :rotina_exercicio_id,
                        numero = :numero,
                        tipo = :tipo,
                        carga = :carga,
                        repeticoes = :repeticoes,
                        tempo_segundos = :tempo_segundos,
                        distancia_m = :distancia_m,
                        descanso_segundos = :descanso_segundos
                  WHERE id = :id'
            );
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            treinoRotinaBindSerieCampos($stmt, $rotinaExercicioId, $numero, $tipo, $carga, $repeticoes, $tempo, $distancia, $descanso);
            try {
                $stmt->execute();
            } catch (PDOException $e) {
                if (treinoRotinaEhConflitoUnico($e)) {
                    throw new RuntimeException('Já existe uma série com este número para o exercício da rotina.');
                }
                throw $e;
            }
            if ($stmt->rowCount() === 0) {
                // Pode não ter alterado nada; confirmar existência
                $existe = $pdo->prepare('SELECT id FROM tb_treino_rotina_serie WHERE id = :id LIMIT 1');
                $existe->bindValue(':id', $id, PDO::PARAM_INT);
                $existe->execute();
                if (!$existe->fetch()) {
                    throw new InvalidArgumentException('Série não encontrada.');
                }
            }
            return $id;
        }

        $stmt = $pdo->prepare(
            'INSERT INTO tb_treino_rotina_serie
                (rotina_exercicio_id, numero, tipo, carga, repeticoes, tempo_segundos, distancia_m, descanso_segundos)
             VALUES
                (:rotina_exercicio_id, :numero, :tipo, :carga, :repeticoes, :tempo_segundos, :distancia_m, :descanso_segundos)'
        );
        treinoRotinaBindSerieCampos($stmt, $rotinaExercicioId, $numero, $tipo, $carga, $repeticoes, $tempo, $distancia, $descanso);
        try {
            $stmt->execute();
        } catch (PDOException $e) {
            if (treinoRotinaEhConflitoUnico($e)) {
                throw new RuntimeException('Já existe uma série com este número para o exercício da rotina.');
            }
            throw $e;
        }
        return (int) $pdo->lastInsertId();
    }
}

if (!function_exists('treinoSessaoSerieExcluir')) {
    function treinoSessaoSerieExcluir(int $id, ?int $sessaoExercicioId = null): bool
    {
        $id = treinoRotinaExigirId($id, 'Série da sessão');
        if ($sessaoExercicioId !== null && $sessaoExercicioId > 0) {
            $stmt = db()->prepare(
                'DELETE FROM tb_treino_sessao_serie
                  WHERE id = :id AND sessao_exercicio_id = :sessao_exercicio_id'
            );
            $stmt->bindValue(':sessao_exercicio_id', $sessaoExercicioId, PDO::PARAM_INT);
        } else {
            $stmt = db()->prepare('DELETE FROM tb_treino_sessao_serie WHERE id = :id');
        }
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }
}

if (!function_exists('treinoRotinaBindSerieCampos')) {
    function treinoRotinaBindSerieCampos(
        PDOStatement $stmt,
        int $rotinaExercicioId,
        int $numero,
        string $tipo,
        ?string $carga,
        ?int $repeticoes,
        ?int $tempo,
        ?int $distancia,
        ?int $descanso
    ): void {
        $stmt->bindValue(':rotina_exercicio_id', $rotinaExercicioId, PDO::PARAM_INT);
        $stmt->bindValue(':numero', $numero, PDO::PARAM_INT);
        $stmt->bindValue(':tipo', $tipo);
        $stmt->bindValue(':carga', $carga, $carga === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':repeticoes', $repeticoes, $repeticoes === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':tempo_segundos', $tempo, $tempo === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':distancia_m', $distancia, $distancia === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':descanso_segundos', $descanso, $descanso === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
    }
}

if (!function_exists('treinoSessaoBuscar')) {
    function treinoSessaoBuscar(int $id): ?array
    {
        $stmt = db()->prepare(
            'SELECT id, rotina_id, usuario_id, iniciada_em, finalizada_em, observacao, criado_em, atualizado_em
               FROM tb_treino_sessao
              WHERE id = :id
              LIMIT 1'
        );
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ?: null;
    }
}

if (!function_exists('treinoSessaoListar')) {
    function treinoSessaoListar(): array
    {
        $sql = 'SELECT s.id, s.rotina_id, s.usuario_id, s.iniciada_em, s.finalizada_em, s.observacao,
                       r.nome AS rotina_nome,
                       COUNT(DISTINCT se.id) AS total_exercicios,
                       COUNT(ss.id) AS total_series,
                       COALESCE(SUM(CASE WHEN ss.concluida_em IS NOT NULL THEN 1 ELSE 0 END), 0) AS total_series_concluidas
                  FROM tb_treino_sessao s
             LEFT JOIN tb_treino_rotina r ON r.id = s.rotina_id
             LEFT JOIN tb_treino_sessao_exercicio se ON se.sessao_id = s.id
             LEFT JOIN tb_treino_sessao_serie ss ON ss.sessao_exercicio_id = se.id
              GROUP BY s.id, s.rotina_id, s.usuario_id, s.iniciada_em, s.finalizada_em, s.observacao, r.nome
              ORDER BY s.iniciada_em DESC, s.id DESC';
        $rows = db()->query($sql)->fetchAll();
        foreach ($rows as &$row) {
            $row['id'] = (int) $row['id'];
            $row['rotina_id'] = (int) $row['rotina_id'];
            $row['usuario_id'] = $row['usuario_id'] !== null ? (int) $row['usuario_id'] : null;
            $row['total_exercicios'] = (int) ($row['total_exercicios'] ?? 0);
            $row['total_series'] = (int) ($row['total_series'] ?? 0);
            $row['total_series_concluidas'] = (int) ($row['total_series_concluidas'] ?? 0);
        }
        unset($row);
        return $rows;
    }
}

if (!function_exists('treinoSessaoDetalhes')) {
    function treinoSessaoDetalhes(int $id): ?array
    {
        $sessao = treinoSessaoBuscar($id);
        if (!$sessao) {
            return null;
        }
        $rotina = treinoRotinaBuscar((int) $sessao['rotina_id']);
        $sessao['id'] = (int) $sessao['id'];
        $sessao['rotina_id'] = (int) $sessao['rotina_id'];
        $sessao['usuario_id'] = $sessao['usuario_id'] !== null ? (int) $sessao['usuario_id'] : null;
        $sessao['rotina_nome'] = $rotina['nome'] ?? null;

        $stmt = db()->prepare(
            'SELECT se.id, se.sessao_id, se.exercicio_id, se.ordem, se.observacao,
                    e.nome, e.grupo_muscular_id, gm.nome AS grupo_nome,
                    e.equipamento_id, eq.nome AS equipamento_nome
               FROM tb_treino_sessao_exercicio se
          LEFT JOIN tb_treino_exercicio e ON e.id = se.exercicio_id
          LEFT JOIN tb_treino_grupo_muscular gm ON gm.id = e.grupo_muscular_id
          LEFT JOIN tb_treino_equipamento eq ON eq.id = e.equipamento_id
              WHERE se.sessao_id = :sessao_id
              ORDER BY se.ordem ASC, se.id ASC'
        );
        $stmt->bindValue(':sessao_id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $exercicios = $stmt->fetchAll();

        $seIds = [];
        foreach ($exercicios as $ex) {
            $seIds[] = (int) $ex['id'];
        }
        $seriesPor = [];
        if ($seIds !== []) {
            $placeholders = implode(',', array_fill(0, count($seIds), '?'));
            $stmtSeries = db()->prepare(
                'SELECT id, sessao_exercicio_id, numero, tipo, carga, repeticoes, tempo_segundos,
                        distancia_m, descanso_segundos, concluida_em, criado_em, atualizado_em
                   FROM tb_treino_sessao_serie
                  WHERE sessao_exercicio_id IN (' . $placeholders . ')
                  ORDER BY sessao_exercicio_id ASC, numero ASC, id ASC'
            );
            foreach ($seIds as $i => $seId) {
                $stmtSeries->bindValue($i + 1, $seId, PDO::PARAM_INT);
            }
            $stmtSeries->execute();
            foreach ($stmtSeries->fetchAll() as $serie) {
                $vid = (int) $serie['sessao_exercicio_id'];
                $seriesPor[$vid][] = treinoSessaoNormalizarSerieRow($serie);
            }
        }

        $out = [];
        foreach ($exercicios as $ex) {
            $seId = (int) $ex['id'];
            $out[] = [
                'id' => $seId,
                'sessao_id' => (int) $ex['sessao_id'],
                'exercicio_id' => (int) $ex['exercicio_id'],
                'ordem' => (int) ($ex['ordem'] ?? 0),
                'observacao' => $ex['observacao'],
                'nome' => $ex['nome'],
                'grupo_muscular_id' => $ex['grupo_muscular_id'] !== null ? (int) $ex['grupo_muscular_id'] : null,
                'grupo_nome' => $ex['grupo_nome'],
                'equipamento_id' => $ex['equipamento_id'] !== null ? (int) $ex['equipamento_id'] : null,
                'equipamento_nome' => $ex['equipamento_nome'],
                'series' => $seriesPor[$seId] ?? [],
            ];
        }

        return ['sessao' => $sessao, 'exercicios' => $out];
    }
}

if (!function_exists('treinoSessaoIniciar')) {
    /**
     * Inicia sessão a partir da rotina. Copia exercícios (e séries planejadas) em transação.
     * Retorna ID da sessão.
     */
    function treinoSessaoIniciar(int $rotinaId, ?int $usuarioId = null, ?string $observacao = null): int
    {
        $rotinaId = treinoRotinaExigirId($rotinaId, 'Rotina');
        $usuarioId = treinoRotinaNormalizarInt($usuarioId, 1);
        $observacao = treinoRotinaNormalizarTexto($observacao, 65535);

        $rotina = treinoRotinaBuscar($rotinaId);
        if (!$rotina) {
            throw new InvalidArgumentException('Rotina não encontrada.');
        }

        $pdo = db();
        $pdo->beginTransaction();
        try {
            $stmtSessao = $pdo->prepare(
                'INSERT INTO tb_treino_sessao (rotina_id, usuario_id, iniciada_em, observacao)
                 VALUES (:rotina_id, :usuario_id, NOW(), :observacao)'
            );
            $stmtSessao->bindValue(':rotina_id', $rotinaId, PDO::PARAM_INT);
            $stmtSessao->bindValue(':usuario_id', $usuarioId, $usuarioId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $stmtSessao->bindValue(':observacao', $observacao, $observacao === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $stmtSessao->execute();
            $sessaoId = (int) $pdo->lastInsertId();

            // Carrega exercícios da rotina
            $stmtEx = $pdo->prepare(
                'SELECT id, exercicio_id, ordem, observacao
                   FROM tb_treino_rotina_exercicio
                  WHERE rotina_id = :rotina_id
                  ORDER BY ordem ASC, id ASC'
            );
            $stmtEx->bindValue(':rotina_id', $rotinaId, PDO::PARAM_INT);
            $stmtEx->execute();
            $rotinaExercicios = $stmtEx->fetchAll();

            $insEx = $pdo->prepare(
                'INSERT INTO tb_treino_sessao_exercicio (sessao_id, exercicio_id, ordem, observacao)
                 VALUES (:sessao_id, :exercicio_id, :ordem, :observacao)'
            );
            $insSerie = $pdo->prepare(
                'INSERT INTO tb_treino_sessao_serie
                    (sessao_exercicio_id, numero, tipo, carga, repeticoes, tempo_segundos, distancia_m, descanso_segundos, concluida_em)
                 VALUES
                    (:sessao_exercicio_id, :numero, :tipo, :carga, :repeticoes, :tempo_segundos, :distancia_m, :descanso_segundos, NULL)'
            );
            $selSeries = $pdo->prepare(
                'SELECT numero, tipo, carga, repeticoes, tempo_segundos, distancia_m, descanso_segundos
                   FROM tb_treino_rotina_serie
                  WHERE rotina_exercicio_id = :rotina_exercicio_id
                  ORDER BY numero ASC, id ASC'
            );

            foreach ($rotinaExercicios as $re) {
                $insEx->bindValue(':sessao_id', $sessaoId, PDO::PARAM_INT);
                $insEx->bindValue(':exercicio_id', (int) $re['exercicio_id'], PDO::PARAM_INT);
                $insEx->bindValue(':ordem', (int) ($re['ordem'] ?? 0), PDO::PARAM_INT);
                $obs = $re['observacao'] ?? null;
                $insEx->bindValue(':observacao', $obs, $obs === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
                $insEx->execute();
                $sessaoExercicioId = (int) $pdo->lastInsertId();

                // Copia séries planejadas (esqueleto navegável)
                $selSeries->bindValue(':rotina_exercicio_id', (int) $re['id'], PDO::PARAM_INT);
                $selSeries->execute();
                $seriesPlanejadas = $selSeries->fetchAll();
                // reset cursor do statement para próxima execução
                $selSeries->closeCursor();

                foreach ($seriesPlanejadas as $sp) {
                    $insSerie->bindValue(':sessao_exercicio_id', $sessaoExercicioId, PDO::PARAM_INT);
                    $insSerie->bindValue(':numero', (int) $sp['numero'], PDO::PARAM_INT);
                    $insSerie->bindValue(':tipo', (string) $sp['tipo']);
                    $insSerie->bindValue(':carga', $sp['carga'] !== null ? (string) $sp['carga'] : null, $sp['carga'] === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
                    $insSerie->bindValue(':repeticoes', $sp['repeticoes'] !== null ? (int) $sp['repeticoes'] : null, $sp['repeticoes'] === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
                    $insSerie->bindValue(':tempo_segundos', $sp['tempo_segundos'] !== null ? (int) $sp['tempo_segundos'] : null, $sp['tempo_segundos'] === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
                    $insSerie->bindValue(':distancia_m', $sp['distancia_m'] !== null ? (int) $sp['distancia_m'] : null, $sp['distancia_m'] === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
                    $insSerie->bindValue(':descanso_segundos', $sp['descanso_segundos'] !== null ? (int) $sp['descanso_segundos'] : null, $sp['descanso_segundos'] === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
                    $insSerie->execute();
                }
            }

            $pdo->commit();
            return $sessaoId;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}

if (!function_exists('treinoSessaoFinalizar')) {
    function treinoSessaoFinalizar(int $sessaoId): bool
    {
        $sessaoId = treinoRotinaExigirId($sessaoId, 'Sessão');
        // Preenche finalizada_em somente se ainda vazia
        $stmt = db()->prepare(
            'UPDATE tb_treino_sessao
                SET finalizada_em = NOW()
              WHERE id = :id
                AND finalizada_em IS NULL'
        );
        $stmt->bindValue(':id', $sessaoId, PDO::PARAM_INT);
        $stmt->execute();
        if ($stmt->rowCount() > 0) {
            return true;
        }
        // Se não afetou, pode ser porque já finalizada ou não existe
        $sessao = treinoSessaoBuscar($sessaoId);
        if (!$sessao) {
            throw new InvalidArgumentException('Sessão não encontrada.');
        }
        return false; // já estava finalizada
    }
}

if (!function_exists('treinoSessaoExercicioBuscar')) {
    function treinoSessaoExercicioBuscar(int $id): ?array
    {
        $stmt = db()->prepare(
            'SELECT id, sessao_id, exercicio_id, ordem, observacao
               FROM tb_treino_sessao_exercicio
              WHERE id = :id
              LIMIT 1'
        );
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ?: null;
    }
}

if (!function_exists('treinoSessaoExercicioSubstituir')) {
    function treinoSessaoExercicioSubstituir(int $sessaoExercicioId, int $exercicioId): bool
    {
        $sessaoExercicioId = treinoRotinaExigirId($sessaoExercicioId, 'Exercício da sessão');
        $exercicioId = treinoRotinaExigirId($exercicioId, 'Exercício');
        $vinculo = treinoSessaoExercicioBuscar($sessaoExercicioId);
        if (!$vinculo) {
            return false;
        }
        if ((int) $vinculo['exercicio_id'] === $exercicioId) {
            return true;
        }
        if (function_exists('treinoExercicioBuscar') && !treinoExercicioBuscar($exercicioId)) {
            throw new InvalidArgumentException('Exercício não encontrado.');
        }
        $stmt = db()->prepare(
            'UPDATE tb_treino_sessao_exercicio
                SET exercicio_id = :exercicio_id
              WHERE id = :id'
        );
        $stmt->bindValue(':exercicio_id', $exercicioId, PDO::PARAM_INT);
        $stmt->bindValue(':id', $sessaoExercicioId, PDO::PARAM_INT);
        $stmt->execute();
        return true;
    }
}

if (!function_exists('treinoSessaoSerieSalvar')) {
    /**
     * Registra/atualiza série executada. Se receber 'id', atualiza; senão insere.
     * concluida: 1/0 (ou bool) preenche/limpa concluida_em.
     */
    function treinoSessaoSerieSalvar(array $dados): int
    {
        $id = treinoRotinaNormalizarInt($dados['id'] ?? null, 1);
        $sessaoExercicioId = treinoRotinaExigirId($dados['sessao_exercicio_id'] ?? null, 'Exercício da sessão');
        $numero = treinoRotinaNormalizarInt($dados['numero'] ?? null, 1);
        if ($numero === null) {
            throw new InvalidArgumentException('Número da série deve ser maior que zero.');
        }
        $tipo = treinoRotinaValidarTipoSerie($dados['tipo'] ?? 'normal');

        $carga = treinoRotinaNormalizarDecimal($dados['carga'] ?? null, 'Carga');
        $repeticoes = treinoRotinaNormalizarInt($dados['repeticoes'] ?? null, 0);
        if (($dados['repeticoes'] ?? null) !== null && ($dados['repeticoes'] ?? '') !== '' && $repeticoes === null) {
            throw new InvalidArgumentException('Repetições deve ser um número inteiro maior ou igual a zero.');
        }
        $tempo = treinoRotinaNormalizarInt($dados['tempo_segundos'] ?? null, 0);
        if (($dados['tempo_segundos'] ?? null) !== null && ($dados['tempo_segundos'] ?? '') !== '' && $tempo === null) {
            throw new InvalidArgumentException('Tempo deve ser um número inteiro maior ou igual a zero (segundos).');
        }
        $distancia = treinoRotinaNormalizarInt($dados['distancia_m'] ?? null, 0);
        if (($dados['distancia_m'] ?? null) !== null && ($dados['distancia_m'] ?? '') !== '' && $distancia === null) {
            throw new InvalidArgumentException('Distância deve ser um número inteiro maior ou igual a zero (metros).');
        }
        $descanso = treinoRotinaNormalizarInt($dados['descanso_segundos'] ?? null, 0);
        if (($dados['descanso_segundos'] ?? null) !== null && ($dados['descanso_segundos'] ?? '') !== '' && $descanso === null) {
            throw new InvalidArgumentException('Descanso deve ser um número inteiro maior ou igual a zero (segundos).');
        }

        $concluidaRaw = $dados['concluida'] ?? null;
        $concluida = null; // null = não mexer (update sem campo) / default false no insert
        if ($concluidaRaw !== null && $concluidaRaw !== '') {
            $concluida = ((string) $concluidaRaw === '1' || $concluidaRaw === 1 || $concluidaRaw === true) ? 1 : 0;
        }

        $vinculo = treinoSessaoExercicioBuscar($sessaoExercicioId);
        if (!$vinculo) {
            throw new InvalidArgumentException('Exercício da sessão não encontrado.');
        }

        $pdo = db();

        if ($id !== null) {
            // Monta update; se concluida informada, ajusta concluida_em
            $setConcluida = '';
            if ($concluida !== null) {
                $setConcluida = ', concluida_em = ' . ($concluida === 1 ? 'COALESCE(concluida_em, NOW())' : 'NULL');
            }
            $sql = 'UPDATE tb_treino_sessao_serie
                       SET sessao_exercicio_id = :sessao_exercicio_id,
                           numero = :numero,
                           tipo = :tipo,
                           carga = :carga,
                           repeticoes = :repeticoes,
                           tempo_segundos = :tempo_segundos,
                           distancia_m = :distancia_m,
                           descanso_segundos = :descanso_segundos' . $setConcluida . '
                     WHERE id = :id';
            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->bindValue(':sessao_exercicio_id', $sessaoExercicioId, PDO::PARAM_INT);
            $stmt->bindValue(':numero', $numero, PDO::PARAM_INT);
            $stmt->bindValue(':tipo', $tipo);
            $stmt->bindValue(':carga', $carga, $carga === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $stmt->bindValue(':repeticoes', $repeticoes, $repeticoes === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $stmt->bindValue(':tempo_segundos', $tempo, $tempo === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $stmt->bindValue(':distancia_m', $distancia, $distancia === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $stmt->bindValue(':descanso_segundos', $descanso, $descanso === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            try {
                $stmt->execute();
            } catch (PDOException $e) {
                if (treinoRotinaEhConflitoUnico($e)) {
                    throw new RuntimeException('Já existe uma série com este número para o exercício da sessão.');
                }
                throw $e;
            }
            if ($stmt->rowCount() === 0) {
                $existe = $pdo->prepare('SELECT id FROM tb_treino_sessao_serie WHERE id = :id LIMIT 1');
                $existe->bindValue(':id', $id, PDO::PARAM_INT);
                $existe->execute();
                if (!$existe->fetch()) {
                    throw new InvalidArgumentException('Série da sessão não encontrada.');
                }
            }
            // Se concluida foi informada como 1 e rowCount foi 0 (já concluída), garantimos timestamp? COALESCE já cuidou no update; mas se rowCount 0 por nenhum campo mudar, o COALESCE não rodou. Ajuste:
            if ($concluida === 1) {
                $fix = $pdo->prepare('UPDATE tb_treino_sessao_serie SET concluida_em = COALESCE(concluida_em, NOW()) WHERE id = :id');
                $fix->bindValue(':id', $id, PDO::PARAM_INT);
                $fix->execute();
            } elseif ($concluida === 0) {
                $fix = $pdo->prepare('UPDATE tb_treino_sessao_serie SET concluida_em = NULL WHERE id = :id');
                $fix->bindValue(':id', $id, PDO::PARAM_INT);
                $fix->execute();
            }
            return $id;
        }

        $concluidaEmSql = ($concluida === 1) ? 'NOW()' : 'NULL';
        $stmt = $pdo->prepare(
            'INSERT INTO tb_treino_sessao_serie
                (sessao_exercicio_id, numero, tipo, carga, repeticoes, tempo_segundos, distancia_m, descanso_segundos, concluida_em)
             VALUES
                (:sessao_exercicio_id, :numero, :tipo, :carga, :repeticoes, :tempo_segundos, :distancia_m, :descanso_segundos, ' . $concluidaEmSql . ')'
        );
        $stmt->bindValue(':sessao_exercicio_id', $sessaoExercicioId, PDO::PARAM_INT);
        $stmt->bindValue(':numero', $numero, PDO::PARAM_INT);
        $stmt->bindValue(':tipo', $tipo);
        $stmt->bindValue(':carga', $carga, $carga === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':repeticoes', $repeticoes, $repeticoes === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':tempo_segundos', $tempo, $tempo === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':distancia_m', $distancia, $distancia === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':descanso_segundos', $descanso, $descanso === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        try {
            $stmt->execute();
        } catch (PDOException $e) {
            if (treinoRotinaEhConflitoUnico($e)) {
                throw new RuntimeException('Já existe uma série com este número para o exercício da sessão.');
            }
            throw $e;
        }
        return (int) $pdo->lastInsertId();
    }
}

