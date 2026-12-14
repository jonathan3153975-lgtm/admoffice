<?php
require_once __DIR__ . '/../configuracao/conexao.php';

if (!function_exists('movimentoMeses')) {
    function movimentoMeses(): array
    {
        return [
            1 => 'Janeiro',
            2 => 'Fevereiro',
            3 => 'Março',
            4 => 'Abril',
            5 => 'Maio',
            6 => 'Junho',
            7 => 'Julho',
            8 => 'Agosto',
            9 => 'Setembro',
            10 => 'Outubro',
            11 => 'Novembro',
            12 => 'Dezembro',
        ];
    }
}

if (!function_exists('movimentoMesesCurtos')) {
    function movimentoMesesCurtos(): array
    {
        return [
            1 => 'Jan',
            2 => 'Fev',
            3 => 'Mar',
            4 => 'Abr',
            5 => 'Mai',
            6 => 'Jun',
            7 => 'Jul',
            8 => 'Ago',
            9 => 'Set',
            10 => 'Out',
            11 => 'Nov',
            12 => 'Dez',
        ];
    }
}

if (!function_exists('movimentoFiltro')) {
    function movimentoFiltro($mes, $ano): array
    {
        $mesAtual = (int) date('n');
        $anoAtual = (int) date('Y');

        $mes = (int) $mes;
        $ano = (int) $ano;

        if ($mes < 1 || $mes > 12) {
            $mes = $mesAtual;
        }

        if ($ano < 2000 || $ano > 2100) {
            $ano = $anoAtual;
        }

        $curtos = movimentoMesesCurtos();

        return [
            'mes' => $mes,
            'ano' => $ano,
            'rotulo' => $curtos[$mes] . '/' . $ano,
        ];
    }
}

if (!function_exists('movimentoFiltroTipo')) {
    function movimentoFiltroTipo($tipo): string
    {
        $tipo = (string) $tipo;
        return in_array($tipo, ['entrada', 'saida'], true) ? $tipo : 'todos';
    }
}

if (!function_exists('movimentoFiltroStatus')) {
    function movimentoFiltroStatus($status): string
    {
        $status = (string) $status;
        return in_array($status, ['pendente', 'concluido'], true) ? $status : 'todos';
    }
}

if (!function_exists('movimentoAnos')) {
    function movimentoAnos(): array
    {
        $anos = db()
            ->query('SELECT DISTINCT YEAR(data_movimento) AS ano FROM tb_movimento_pessoal')
            ->fetchAll(PDO::FETCH_COLUMN);

        $atual = (int) date('Y');
        $anos[] = $atual;
        $anos[] = $atual - 1;
        $anos[] = $atual + 1;

        $anos = array_values(array_unique(array_map('intval', $anos)));
        rsort($anos);

        return $anos;
    }
}

if (!function_exists('movimentoPeriodo')) {
    function movimentoPeriodo(int $mes, int $ano): array
    {
        $inicio = sprintf('%04d-%02d-01', $ano, $mes);
        $fim = (new DateTimeImmutable($inicio))->modify('+1 month')->format('Y-m-d');

        return [$inicio, $fim];
    }
}

if (!function_exists('movimentoListar')) {
    function movimentoListar(int $mes, int $ano, string $tipo = 'todos', string $status = 'todos'): array
    {
        [$inicio, $fim] = movimentoPeriodo($mes, $ano);

        $where = [
            'm.data_movimento >= :inicio',
            'm.data_movimento < :fim',
        ];
        $params = [
            ':inicio' => $inicio,
            ':fim' => $fim,
        ];

        if (in_array($tipo, ['entrada', 'saida'], true)) {
            $where[] = 'm.tipo = :tipo';
            $params[':tipo'] = $tipo;
        }
        if (in_array($status, ['pendente', 'concluido'], true)) {
            $where[] = 'm.status = :status';
            $params[':status'] = $status;
        }

        $sql = 'SELECT m.id, m.descricao, m.tipo, m.valor, m.valor_pago, m.status, m.data_movimento,
                       m.forma_pagamento, m.observacao, m.ordem, m.recorrencia_id,
                       m.parcelamento_id, m.parcelamento_parcela,
                       m.categoria_id, m.subcategoria_id,
                       c.nome AS categoria_nome,
                       s.nome AS subcategoria_nome
                FROM tb_movimento_pessoal m
                LEFT JOIN tb_movimento_categoria c ON c.id = m.categoria_id
                LEFT JOIN tb_movimento_subcategoria s ON s.id = m.subcategoria_id
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY m.data_movimento DESC, m.tipo DESC, m.id DESC';

        $stmt = db()->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->execute();

        return $stmt->fetchAll();
    }
}

if (!function_exists('movimentoBuscar')) {
    function movimentoBuscar(int $id): ?array
    {
        $sql = 'SELECT m.id, m.descricao, m.tipo, m.valor, m.valor_pago, m.status, m.data_movimento,
                       m.forma_pagamento, m.observacao, m.ordem, m.recorrencia_id,
                       m.parcelamento_id, m.parcelamento_parcela,
                       m.categoria_id, m.subcategoria_id,
                       c.nome AS categoria_nome,
                       s.nome AS subcategoria_nome
                FROM tb_movimento_pessoal m
                LEFT JOIN tb_movimento_categoria c ON c.id = m.categoria_id
                LEFT JOIN tb_movimento_subcategoria s ON s.id = m.subcategoria_id
                WHERE m.id = :id
                LIMIT 1';
        $stmt = db()->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ?: null;
    }
}

if (!function_exists('movimentoValorContabil')) {
    /**
     * Valor usado na contabilidade: para concluídos, o valor pago (se informado);
     * caso contrário, o valor previsto.
     */
    function movimentoValorContabil(array $movimento): float
    {
        $valor = (float) ($movimento['valor'] ?? 0);

        if (
            ($movimento['status'] ?? '') === 'concluido'
            && isset($movimento['valor_pago'])
            && $movimento['valor_pago'] !== null
            && $movimento['valor_pago'] !== ''
        ) {
            return (float) $movimento['valor_pago'];
        }

        return $valor;
    }
}

if (!function_exists('movimentoResumo')) {
    function movimentoResumo(array $movimentos): array
    {
        $entradas = 0.0;
        $saidas = 0.0;
        $saidasConcluidas = 0.0;
        $entradasConcluidas = 0.0;
        $entradasPendentes = 0.0;
        $saidasPendentes = 0.0;
        $saidaParcelamentos = 0.0;
        $saidaRecorrentes = 0.0;
        $saidaNormais = 0.0;
        $pendentes = 0;
        $concluidos = 0;

        foreach ($movimentos as $movimento) {
            $valor = movimentoValorContabil($movimento);

            if ($movimento['tipo'] === 'entrada') {
                $entradas += $valor;

                if ($movimento['status'] === 'concluido') {
                    $entradasConcluidas += $valor;
                } else {
                    $entradasPendentes += $valor;
                }
            } else {
                $saidas += $valor;

                if ($movimento['status'] === 'concluido') {
                    $saidasConcluidas += $valor;
                } else {
                    $saidasPendentes += $valor;
                }

                // Composição da saída: cada movimentação entra em apenas um grupo.
                // Movimentos vinculados a parcelamento já representam a parcela
                // daquele período (não somamos o cronograma inteiro novamente).
                if (!empty($movimento['parcelamento_id'])) {
                    $saidaParcelamentos += $valor;
                } elseif (!empty($movimento['recorrencia_id'])) {
                    $saidaRecorrentes += $valor;
                } else {
                    $saidaNormais += $valor;
                }
            }

            if ($movimento['status'] === 'concluido') {
                $concluidos += 1;
            } else {
                $pendentes += 1;
            }
        }

        $saldo = $entradasConcluidas - $saidasConcluidas;
        $previsao = $entradas - $saidas;

        return [
            'entradas' => $entradas,
            'saidas' => $saidas,
            'pago' => $saidasConcluidas,
            'saidas_concluidas' => $saidasConcluidas,
            'entradas_concluidas' => $entradasConcluidas,
            'saldo' => $saldo,
            'previsao' => $previsao,
            'saida_parcelamentos' => $saidaParcelamentos,
            'saida_recorrentes' => $saidaRecorrentes,
            'saida_normais' => $saidaNormais,
            'quantidade' => count($movimentos),
            'pendentes' => $pendentes,
            'concluidos' => $concluidos,
        ];
    }
}

if (!function_exists('movimentoSaldoAcumulado')) {
    /**
     * Saldos e previsões acumulados até o fim do mês informado e até o fim do mês anterior.
     * Concluídos usam o valor efetivamente pago quando existir; pendentes usam o previsto.
     */
    function movimentoSaldoAcumulado(int $mes, int $ano): array
    {
        [$inicio, $fim] = movimentoPeriodo($mes, $ano);

        // Placeholders distintos: o projeto usa ATTR_EMULATE_PREPARES = false
        // (não permite repetir o mesmo named parameter).
        $sql = "SELECT
                    COALESCE(SUM(CASE WHEN data_movimento < :inicio_a AND tipo = 'entrada' AND status = 'concluido'
                                      THEN COALESCE(valor_pago, valor) ELSE 0 END), 0) AS entradas_antes,
                    COALESCE(SUM(CASE WHEN data_movimento < :inicio_b AND tipo = 'saida' AND status = 'concluido'
                                      THEN COALESCE(valor_pago, valor) ELSE 0 END), 0) AS saidas_antes,
                    COALESCE(SUM(CASE WHEN data_movimento < :fim_a AND tipo = 'entrada' AND status = 'concluido'
                                      THEN COALESCE(valor_pago, valor) ELSE 0 END), 0) AS entradas_ate,
                    COALESCE(SUM(CASE WHEN data_movimento < :fim_b AND tipo = 'saida' AND status = 'concluido'
                                      THEN COALESCE(valor_pago, valor) ELSE 0 END), 0) AS saidas_ate,
                    COALESCE(SUM(CASE WHEN data_movimento < :inicio_c AND tipo = 'entrada' AND status = 'pendente'
                                      THEN valor ELSE 0 END), 0) AS entradas_pend_antes,
                    COALESCE(SUM(CASE WHEN data_movimento < :inicio_d AND tipo = 'saida' AND status = 'pendente'
                                      THEN valor ELSE 0 END), 0) AS saidas_pend_antes,
                    COALESCE(SUM(CASE WHEN data_movimento < :fim_c AND tipo = 'entrada' AND status = 'pendente'
                                      THEN valor ELSE 0 END), 0) AS entradas_pend_ate,
                    COALESCE(SUM(CASE WHEN data_movimento < :fim_d AND tipo = 'saida' AND status = 'pendente'
                                      THEN valor ELSE 0 END), 0) AS saidas_pend_ate
                FROM tb_movimento_pessoal
                WHERE data_movimento < :fim_where";

        $stmt = db()->prepare($sql);
        $stmt->bindValue(':inicio_a', $inicio);
        $stmt->bindValue(':inicio_b', $inicio);
        $stmt->bindValue(':fim_a', $fim);
        $stmt->bindValue(':fim_b', $fim);
        $stmt->bindValue(':inicio_c', $inicio);
        $stmt->bindValue(':inicio_d', $inicio);
        $stmt->bindValue(':fim_c', $fim);
        $stmt->bindValue(':fim_d', $fim);
        $stmt->bindValue(':fim_where', $fim);
        $stmt->execute();
        $row = $stmt->fetch() ?: [];

        $entradasAntes = (float) ($row['entradas_antes'] ?? 0);
        $saidasAntes = (float) ($row['saidas_antes'] ?? 0);
        $entradasAte = (float) ($row['entradas_ate'] ?? 0);
        $saidasAte = (float) ($row['saidas_ate'] ?? 0);
        $entradasPendAntes = (float) ($row['entradas_pend_antes'] ?? 0);
        $saidasPendAntes = (float) ($row['saidas_pend_antes'] ?? 0);
        $entradasPendAte = (float) ($row['entradas_pend_ate'] ?? 0);
        $saidasPendAte = (float) ($row['saidas_pend_ate'] ?? 0);

        return [
            'anterior' => $entradasAntes - $saidasAntes,
            'atual' => $entradasAte - $saidasAte,
            'pendente_anterior' => $entradasPendAntes - $saidasPendAntes,
            'pendente_atual' => $entradasPendAte - $saidasPendAte,
        ];
    }
}

if (!function_exists('movimentoResumoAcumulado')) {
    /**
     * Resumo do mês com o saldo acumulado (carrega o saldo dos meses anteriores).
     */
    function movimentoResumoAcumulado(int $mes, int $ano): array
    {
        $movimentos = movimentoListar($mes, $ano, 'todos', 'todos');
        $resumo = movimentoResumo($movimentos);
        $acumulado = movimentoSaldoAcumulado($mes, $ano);

        $resumo['saldo_mes'] = $resumo['saldo'];
        $resumo['saldo_anterior'] = $acumulado['anterior'];
        $resumo['saldo_concluido'] = $acumulado['atual'];
        $resumo['saldo'] = $acumulado['atual'];
        $resumo['saldo_anterior_todos'] = $acumulado['anterior'] + $acumulado['pendente_anterior'];
        $resumo['previsao_anterior'] = $resumo['saldo_anterior_todos'];
        $resumo['saldo_todos'] = $acumulado['atual'] + $acumulado['pendente_atual'];
        $resumo['previsao'] = $resumo['saldo_todos'];

        return $resumo;
    }
}

if (!function_exists('movimentoCriar')) {
    function movimentoCriar(array $dados): int
    {
        $sql = 'INSERT INTO tb_movimento_pessoal
                    (descricao, tipo, valor, status, data_movimento, forma_pagamento, categoria_id, subcategoria_id, observacao, ordem)
                VALUES
                    (:descricao, :tipo, :valor, :status, :data_movimento, :forma_pagamento, :categoria_id, :subcategoria_id, :observacao, 0)';

        $stmt = db()->prepare($sql);
        $stmt->bindValue(':descricao', $dados['descricao']);
        $stmt->bindValue(':tipo', $dados['tipo']);
        $stmt->bindValue(':valor', $dados['valor']);
        $stmt->bindValue(':status', $dados['status']);
        $stmt->bindValue(':data_movimento', $dados['data_movimento']);
        $stmt->bindValue(
            ':forma_pagamento',
            $dados['forma_pagamento'],
            $dados['forma_pagamento'] === null ? PDO::PARAM_NULL : PDO::PARAM_STR
        );
        $stmt->bindValue(':categoria_id', $dados['categoria_id'], $dados['categoria_id'] === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':subcategoria_id', $dados['subcategoria_id'], $dados['subcategoria_id'] === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(
            ':observacao',
            $dados['observacao'],
            $dados['observacao'] === null ? PDO::PARAM_NULL : PDO::PARAM_STR
        );
        $stmt->execute();

        return (int) db()->lastInsertId();
    }
}

if (!function_exists('movimentoAtualizar')) {
    function movimentoAtualizar(int $id, array $dados): bool
    {
        $sql = 'UPDATE tb_movimento_pessoal
                   SET descricao = :descricao,
                       tipo = :tipo,
                       valor = :valor,
                       status = :status,
                       data_movimento = :data_movimento,
                       forma_pagamento = :forma_pagamento,
                       categoria_id = :categoria_id,
                       subcategoria_id = :subcategoria_id,
                       observacao = :observacao
                 WHERE id = :id';

        $stmt = db()->prepare($sql);
        $stmt->bindValue(':descricao', $dados['descricao']);
        $stmt->bindValue(':tipo', $dados['tipo']);
        $stmt->bindValue(':valor', $dados['valor']);
        $stmt->bindValue(':status', $dados['status']);
        $stmt->bindValue(':data_movimento', $dados['data_movimento']);
        $stmt->bindValue(':forma_pagamento', $dados['forma_pagamento'], $dados['forma_pagamento'] === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':categoria_id', $dados['categoria_id'], $dados['categoria_id'] === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':subcategoria_id', $dados['subcategoria_id'], $dados['subcategoria_id'] === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':observacao', $dados['observacao'], $dados['observacao'] === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->rowCount() >= 0;
    }
}

if (!function_exists('movimentoExcluir')) {
    function movimentoExcluir(int $id): bool
    {
        $stmt = db()->prepare('DELETE FROM tb_movimento_pessoal WHERE id = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }
}

if (!function_exists('movimentoVincularRecorrencia')) {
    function movimentoVincularRecorrencia(int $movimentoId, int $recorrenciaId): void
    {
        $stmt = db()->prepare(
            'UPDATE tb_movimento_pessoal SET recorrencia_id = :recorrencia WHERE id = :id'
        );
        $stmt->bindValue(':recorrencia', $recorrenciaId, PDO::PARAM_INT);
        $stmt->bindValue(':id', $movimentoId, PDO::PARAM_INT);
        $stmt->execute();
    }
}

if (!function_exists('movimentoVincularParcelamento')) {
    function movimentoVincularParcelamento(int $movimentoId, int $parcelamentoId, int $parcela): void
    {
        $stmt = db()->prepare(
            'UPDATE tb_movimento_pessoal
                SET parcelamento_id = :parcelamento, parcelamento_parcela = :parcela
              WHERE id = :id'
        );
        $stmt->bindValue(':parcelamento', $parcelamentoId, PDO::PARAM_INT);
        $stmt->bindValue(':parcela', $parcela, PDO::PARAM_INT);
        $stmt->bindValue(':id', $movimentoId, PDO::PARAM_INT);
        $stmt->execute();
    }
}

if (!function_exists('movimentoParcelamentoIncluido')) {
    function movimentoParcelamentoIncluido(int $parcelamentoId, int $parcela): bool
    {
        $stmt = db()->prepare(
            'SELECT 1 FROM tb_movimento_pessoal
              WHERE parcelamento_id = :parcelamento AND parcelamento_parcela = :parcela
              LIMIT 1'
        );
        $stmt->bindValue(':parcelamento', $parcelamentoId, PDO::PARAM_INT);
        $stmt->bindValue(':parcela', $parcela, PDO::PARAM_INT);
        $stmt->execute();

        return (bool) $stmt->fetchColumn();
    }
}

if (!function_exists('movimentoAtualizarStatus')) {
    function movimentoAtualizarStatus(int $id, string $status, int $mes, int $ano, ?float $valorPago = null): bool
    {
        [$inicio, $fim] = movimentoPeriodo($mes, $ano);

        $valorPagoBind = ($status === 'concluido' && $valorPago !== null)
            ? sprintf('%.2f', $valorPago)
            : null;

        $sql = 'UPDATE tb_movimento_pessoal
                   SET status = :status,
                       valor_pago = :valor_pago
                 WHERE id = :id
                   AND data_movimento >= :inicio
                   AND data_movimento < :fim';

        $stmt = db()->prepare($sql);
        $stmt->bindValue(':status', $status);
        $stmt->bindValue(':valor_pago', $valorPagoBind, $valorPagoBind === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->bindValue(':inicio', $inicio);
        $stmt->bindValue(':fim', $fim);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }
}

if (!function_exists('movimentoReordenar')) {
    function movimentoReordenar(array $ids, int $mes, int $ano): void
    {
        $limpos = [];

        foreach ($ids as $id) {
            $id = (int) $id;

            if ($id > 0) {
                $limpos[$id] = $id;
            }
        }

        if ($limpos === []) {
            return;
        }

        $db = db();
        $db->beginTransaction();

        [$inicio, $fim] = movimentoPeriodo($mes, $ano);

        try {
            $sql = 'UPDATE tb_movimento_pessoal
                       SET ordem = :ordem
                     WHERE id = :id
                       AND data_movimento >= :inicio
                       AND data_movimento < :fim';

            $stmt = $db->prepare($sql);
            $ordem = 1;

            foreach ($limpos as $id) {
                $stmt->bindValue(':ordem', $ordem, PDO::PARAM_INT);
                $stmt->bindValue(':id', $id, PDO::PARAM_INT);
                $stmt->bindValue(':inicio', $inicio);
                $stmt->bindValue(':fim', $fim);
                $stmt->execute();
                $ordem += 1;
            }

            $db->commit();
        } catch (Throwable $erro) {
            $db->rollBack();
            throw $erro;
        }
    }
}

if (!function_exists('movimentoOrdenarCronologico')) {
    /**
     * Ordena para a visão em tabela: do mais antigo ao mais recente;
     * no mesmo dia, entradas antes de saídas.
     */
    function movimentoOrdenarCronologico(array $movimentos): array
    {
        usort($movimentos, static function (array $a, array $b): int {
            $data = strcmp((string) $a['data_movimento'], (string) $b['data_movimento']);

            if ($data !== 0) {
                return $data;
            }

            $ordemTipo = ['entrada' => 1, 'saida' => 2];
            $tipo = ($ordemTipo[$a['tipo']] ?? 0) <=> ($ordemTipo[$b['tipo']] ?? 0);

            if ($tipo !== 0) {
                return $tipo;
            }

            return ((int) $a['id']) <=> ((int) $b['id']);
        });

        return $movimentos;
    }
}

if (!function_exists('movimentoMoeda')) {
    function movimentoMoeda($valor): string
    {
        $valor = (float) $valor;
        $negativo = $valor < 0;

        return ($negativo ? '- ' : '') . 'R$ ' . number_format(abs($valor), 2, ',', '.');
    }
}

if (!function_exists('movimentoE')) {
    function movimentoE($valor): string
    {
        return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('movimentoDataBr')) {
    function movimentoDataBr(string $data): string
    {
        $timestamp = strtotime($data);

        return $timestamp ? date('d/m/Y', $timestamp) : $data;
    }
}

if (!function_exists('movimentoTipoLabel')) {
    function movimentoTipoLabel(string $tipo): string
    {
        return $tipo === 'entrada' ? 'Entrada' : 'Saída';
    }
}

if (!function_exists('movimentoStatusLabel')) {
    function movimentoStatusLabel(string $status): string
    {
        return $status === 'concluido' ? 'Concluído' : 'Pendente';
    }
}

if (!function_exists('movimentoFormasPagamento')) {
    function movimentoFormasPagamento(): array
    {
        return [
            'Pix',
            'Boleto',
            'Cartão de crédito',
            'Cartão de débito',
            'Dinheiro',
            'Transferência',
            'Débito automático',
            'Outro',
        ];
    }
}
