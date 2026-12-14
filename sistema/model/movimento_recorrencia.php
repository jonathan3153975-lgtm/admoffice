<?php
require_once __DIR__ . '/../configuracao/conexao.php';

if (!function_exists('movRecE')) {
    function movRecE($valor): string
    {
        return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('movRecPeriodicidades')) {
    function movRecPeriodicidades(): array
    {
        return [
            'mensal' => ['label' => 'Mensal', 'meses' => 1],
            'trimestral' => ['label' => 'Trimestral', 'meses' => 3],
            'semestral' => ['label' => 'Semestral', 'meses' => 6],
            'anual' => ['label' => 'Anual', 'meses' => 12],
        ];
    }
}

if (!function_exists('movRecPeriodicidadeValida')) {
    function movRecPeriodicidadeValida(string $periodicidade): bool
    {
        return isset(movRecPeriodicidades()[$periodicidade]);
    }
}

if (!function_exists('movRecLabel')) {
    function movRecLabel(string $periodicidade): string
    {
        $lista = movRecPeriodicidades();

        return $lista[$periodicidade]['label'] ?? $periodicidade;
    }
}

if (!function_exists('movRecCriar')) {
    function movRecCriar(array $dados): int
    {
        $sql = 'INSERT INTO tb_movimento_recorrencia
                    (movimento_origem_id, descricao, tipo, valor, forma_pagamento,
                     categoria_id, subcategoria_id, observacao, periodicidade, data_inicio, ativo)
                VALUES
                    (:movimento_origem_id, :descricao, :tipo, :valor, :forma_pagamento,
                     :categoria_id, :subcategoria_id, :observacao, :periodicidade, :data_inicio, 1)';

        $stmt = db()->prepare($sql);
        $stmt->bindValue(':movimento_origem_id', $dados['movimento_origem_id'], empty($dados['movimento_origem_id']) ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':descricao', $dados['descricao']);
        $stmt->bindValue(':tipo', $dados['tipo']);
        $stmt->bindValue(':valor', $dados['valor']);
        $stmt->bindValue(':forma_pagamento', $dados['forma_pagamento'], $dados['forma_pagamento'] === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':categoria_id', $dados['categoria_id'], $dados['categoria_id'] === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':subcategoria_id', $dados['subcategoria_id'], $dados['subcategoria_id'] === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':observacao', $dados['observacao'], $dados['observacao'] === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':periodicidade', $dados['periodicidade']);
        $stmt->bindValue(':data_inicio', $dados['data_inicio']);
        $stmt->execute();

        return (int) db()->lastInsertId();
    }
}

if (!function_exists('movRecBuscar')) {
    function movRecBuscar(int $id): ?array
    {
        $sql = 'SELECT r.*, c.nome AS categoria_nome, s.nome AS subcategoria_nome
                FROM tb_movimento_recorrencia r
                LEFT JOIN tb_movimento_categoria c ON c.id = r.categoria_id
                LEFT JOIN tb_movimento_subcategoria s ON s.id = r.subcategoria_id
                WHERE r.id = :id
                LIMIT 1';
        $stmt = db()->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();

        return $row ?: null;
    }
}

if (!function_exists('movRecListarAtivas')) {
    function movRecListarAtivas(): array
    {
        $sql = 'SELECT r.*, c.nome AS categoria_nome, s.nome AS subcategoria_nome
                FROM tb_movimento_recorrencia r
                LEFT JOIN tb_movimento_categoria c ON c.id = r.categoria_id
                LEFT JOIN tb_movimento_subcategoria s ON s.id = r.subcategoria_id
                WHERE r.ativo = 1
                ORDER BY r.data_inicio ASC, r.id ASC';
        return db()->query($sql)->fetchAll();
    }
}

if (!function_exists('movRecCancelar')) {
    function movRecCancelar(int $id): bool
    {
        $stmt = db()->prepare('UPDATE tb_movimento_recorrencia SET ativo = 0 WHERE id = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }
}

if (!function_exists('movRecCompetencia')) {
    function movRecCompetencia(int $ano, int $mes): string
    {
        return sprintf('%04d-%02d', $ano, $mes);
    }
}

if (!function_exists('movRecDataOcorrencia')) {
    /**
     * Retorna a data (Y-m-d) da ocorrência da recorrência no mês/ano informado,
     * ou null se não houver ocorrência naquele período.
     *
     * Regra: a recorrência só passa a contar em períodos POSTERIORES ao mês do
     * primeiro registro (`data_inicio`). O próprio mês do registro inicial não
     * gera ocorrência recorrente (delta precisa ser > 0).
     */
    function movRecDataOcorrencia(array $rec, int $ano, int $mes): ?string
    {
        $periodicidade = (string) ($rec['periodicidade'] ?? '');
        $lista = movRecPeriodicidades();

        if (!isset($lista[$periodicidade])) {
            return null;
        }

        $step = (int) $lista[$periodicidade]['meses'];
        $inicio = DateTimeImmutable::createFromFormat('!Y-m-d', (string) ($rec['data_inicio'] ?? ''));

        if (!$inicio) {
            return null;
        }

        $startIndex = ((int) $inicio->format('Y')) * 12 + ((int) $inicio->format('n') - 1);
        $targetIndex = $ano * 12 + ($mes - 1);
        $delta = $targetIndex - $startIndex;

        if ($delta <= 0 || $delta % $step !== 0) {
            return null;
        }

        $primeiroDia = DateTimeImmutable::createFromFormat('!Y-m-d', sprintf('%04d-%02d-01', $ano, $mes));
        $ultimoDia = $primeiroDia ? (int) $primeiroDia->format('t') : 28;
        $dia = min((int) $inicio->format('j'), $ultimoDia);
        $data = sprintf('%04d-%02d-%02d', $ano, $mes, $dia);

        if (!empty($rec['data_fim']) && $data > $rec['data_fim']) {
            return null;
        }

        return $data;
    }
}

if (!function_exists('movRecOcorrenciaInfo')) {
    function movRecOcorrenciaInfo(int $recorrenciaId, string $competencia): ?array
    {
        $stmt = db()->prepare(
            'SELECT id, status, movimento_id
               FROM tb_movimento_recorrencia_ocorrencia
              WHERE recorrencia_id = :id AND competencia = :competencia
              LIMIT 1'
        );
        $stmt->bindValue(':id', $recorrenciaId, PDO::PARAM_INT);
        $stmt->bindValue(':competencia', $competencia);
        $stmt->execute();
        $row = $stmt->fetch();

        return $row ?: null;
    }
}

if (!function_exists('movRecProcessada')) {
    function movRecProcessada(int $recorrenciaId, string $competencia): bool
    {
        return movRecOcorrenciaInfo($recorrenciaId, $competencia) !== null;
    }
}

if (!function_exists('movRecReativar')) {
    function movRecReativar(int $recorrenciaId, string $competencia): bool
    {
        $stmt = db()->prepare(
            "DELETE FROM tb_movimento_recorrencia_ocorrencia
              WHERE recorrencia_id = :id AND competencia = :competencia AND status = 'ignorada'"
        );
        $stmt->bindValue(':id', $recorrenciaId, PDO::PARAM_INT);
        $stmt->bindValue(':competencia', $competencia);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }
}

if (!function_exists('movRecItensPeriodo')) {
    /**
     * Itens de recorrência exibidos no período:
     *  - pendente: ocorrência ainda não decidida;
     *  - ignorada: usuário optou por não incluir, mas manteve a recorrência ativa
     *    (permanece na lista, desabilitada, com opção de reativar).
     * Ocorrências incluídas não fazem parte da lista.
     */
    function movRecItensPeriodo(int $mes, int $ano): array
    {
        $competencia = movRecCompetencia($ano, $mes);
        $itens = [];

        foreach (movRecListarAtivas() as $rec) {
            $data = movRecDataOcorrencia($rec, $ano, $mes);

            if ($data === null) {
                continue;
            }

            $ocorrencia = movRecOcorrenciaInfo((int) $rec['id'], $competencia);

            if ($ocorrencia && $ocorrencia['status'] === 'incluida') {
                continue;
            }

            $rec['ocorrencia_data'] = $data;
            $rec['competencia'] = $competencia;
            $rec['situacao'] = ($ocorrencia && $ocorrencia['status'] === 'ignorada')
                ? 'ignorada'
                : 'pendente';
            $rec['periodicidade_label'] = movRecLabel((string) $rec['periodicidade']);
            $itens[] = $rec;
        }

        return $itens;
    }
}

if (!function_exists('movRecRegistrarOcorrencia')) {
    function movRecRegistrarOcorrencia(int $recorrenciaId, string $competencia, string $status, ?int $movimentoId = null): void
    {
        $sql = 'INSERT INTO tb_movimento_recorrencia_ocorrencia
                    (recorrencia_id, competencia, status, movimento_id)
                VALUES
                    (:recorrencia_id, :competencia, :status, :movimento_id)
                ON DUPLICATE KEY UPDATE
                    status = VALUES(status),
                    movimento_id = VALUES(movimento_id)';

        $stmt = db()->prepare($sql);
        $stmt->bindValue(':recorrencia_id', $recorrenciaId, PDO::PARAM_INT);
        $stmt->bindValue(':competencia', $competencia);
        $stmt->bindValue(':status', $status);
        $stmt->bindValue(':movimento_id', $movimentoId, $movimentoId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->execute();
    }
}

if (!function_exists('movRecPendentesPeriodo')) {
    /**
     * Recorrências ativas que têm ocorrência no período e ainda não foram
     * incluídas/ignoradas (não processadas).
     */
    function movRecPendentesPeriodo(int $mes, int $ano): array
    {
        $competencia = movRecCompetencia($ano, $mes);
        $pendentes = [];

        foreach (movRecListarAtivas() as $rec) {
            $data = movRecDataOcorrencia($rec, $ano, $mes);

            if ($data === null) {
                continue;
            }

            if (movRecProcessada((int) $rec['id'], $competencia)) {
                continue;
            }

            $rec['ocorrencia_data'] = $data;
            $rec['competencia'] = $competencia;
            $rec['periodicidade_label'] = movRecLabel((string) $rec['periodicidade']);
            $pendentes[] = $rec;
        }

        return $pendentes;
    }
}
