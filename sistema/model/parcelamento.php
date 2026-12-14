<?php
require_once __DIR__ . '/../configuracao/conexao.php';

if (!function_exists('parcE')) {
    function parcE($valor): string
    {
        return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('parcMoeda')) {
    function parcMoeda($valor): string
    {
        return 'R$ ' . number_format((float) $valor, 2, ',', '.');
    }
}

if (!function_exists('parcMesesCurtos')) {
    function parcMesesCurtos(): array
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

if (!function_exists('parcRotuloMes')) {
    function parcRotuloMes(int $mes, int $ano): string
    {
        $meses = parcMesesCurtos();

        return ($meses[$mes] ?? $mes) . '/' . $ano;
    }
}

if (!function_exists('parcListar')) {
    function parcListar(): array
    {
        // Ordena por parcelas em aberto (menos → mais) e, em seguida,
        // pelo maior valor da parcela.
        $sql = 'SELECT id, descricao, valor_original, valor_parcela, parcela_atual,
                       total_parcelas, valor_total, data_aplicacao,
                       (total_parcelas - (parcela_atual - 1)) AS parcelas_abertas
                FROM tb_parcelamento
                ORDER BY parcelas_abertas ASC, valor_parcela DESC, data_aplicacao ASC, id ASC';

        return db()->query($sql)->fetchAll();
    }
}

if (!function_exists('parcBuscar')) {
    function parcBuscar(int $id): ?array
    {
        $stmt = db()->prepare(
            'SELECT id, descricao, valor_original, valor_parcela, parcela_atual,
                    total_parcelas, valor_total, data_aplicacao
               FROM tb_parcelamento
              WHERE id = :id
              LIMIT 1'
        );
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();

        return $row ?: null;
    }
}

if (!function_exists('parcCriar')) {
    function parcCriar(array $dados): int
    {
        $sql = 'INSERT INTO tb_parcelamento
                    (descricao, valor_original, valor_parcela, parcela_atual,
                     total_parcelas, valor_total, data_aplicacao)
                VALUES
                    (:descricao, :valor_original, :valor_parcela, :parcela_atual,
                     :total_parcelas, :valor_total, :data_aplicacao)';

        $stmt = db()->prepare($sql);
        $stmt->bindValue(':descricao', $dados['descricao']);
        $stmt->bindValue(':valor_original', $dados['valor_original']);
        $stmt->bindValue(':valor_parcela', $dados['valor_parcela']);
        $stmt->bindValue(':parcela_atual', (int) $dados['parcela_atual'], PDO::PARAM_INT);
        $stmt->bindValue(':total_parcelas', (int) $dados['total_parcelas'], PDO::PARAM_INT);
        $stmt->bindValue(':valor_total', $dados['valor_total']);
        $stmt->bindValue(':data_aplicacao', $dados['data_aplicacao']);
        $stmt->execute();

        return (int) db()->lastInsertId();
    }
}

if (!function_exists('parcAtualizar')) {
    function parcAtualizar(int $id, array $dados): bool
    {
        $sql = 'UPDATE tb_parcelamento
                   SET descricao = :descricao,
                       valor_original = :valor_original,
                       valor_parcela = :valor_parcela,
                       parcela_atual = :parcela_atual,
                       total_parcelas = :total_parcelas,
                       valor_total = :valor_total,
                       data_aplicacao = :data_aplicacao
                 WHERE id = :id';

        $stmt = db()->prepare($sql);
        $stmt->bindValue(':descricao', $dados['descricao']);
        $stmt->bindValue(':valor_original', $dados['valor_original']);
        $stmt->bindValue(':valor_parcela', $dados['valor_parcela']);
        $stmt->bindValue(':parcela_atual', (int) $dados['parcela_atual'], PDO::PARAM_INT);
        $stmt->bindValue(':total_parcelas', (int) $dados['total_parcelas'], PDO::PARAM_INT);
        $stmt->bindValue(':valor_total', $dados['valor_total']);
        $stmt->bindValue(':data_aplicacao', $dados['data_aplicacao']);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->rowCount() >= 0;
    }
}

if (!function_exists('parcExcluir')) {
    function parcExcluir(int $id): bool
    {
        $stmt = db()->prepare('DELETE FROM tb_parcelamento WHERE id = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }
}

if (!function_exists('parcMovimentosVinculados')) {
    /**
     * Movimentos vinculados a parcelamentos, indexados por parcelamento/parcela.
     * [parcelamento_id => [numero => [status, valor, valor_pago, confirmado_em]]]
     */
    function parcMovimentosVinculados(): array
    {
        static $cache = null;

        if ($cache !== null) {
            return $cache;
        }

        $cache = [];
        $sql = 'SELECT parcelamento_id, parcelamento_parcela, status, valor, valor_pago, atualizado_em
                  FROM tb_movimento_pessoal
                 WHERE parcelamento_id IS NOT NULL
                   AND parcelamento_parcela IS NOT NULL';

        foreach (db()->query($sql)->fetchAll() as $linha) {
            $parcelamentoId = (int) $linha['parcelamento_id'];
            $numero = (int) $linha['parcelamento_parcela'];
            $valorPago = ($linha['valor_pago'] !== null && $linha['valor_pago'] !== '')
                ? (float) $linha['valor_pago']
                : null;

            $cache[$parcelamentoId][$numero] = [
                'status' => (string) $linha['status'],
                'valor' => (float) $linha['valor'],
                'valor_pago' => $valorPago,
                'confirmado_em' => (string) ($linha['atualizado_em'] ?? ''),
            ];
        }

        return $cache;
    }
}

if (!function_exists('parcPagas')) {
    function parcPagas(array $parcelamento, ?array $vinculos = null): int
    {
        $atual = max(1, (int) $parcelamento['parcela_atual']);
        $total = max(1, (int) $parcelamento['total_parcelas']);
        $base = max(0, $atual - 1);

        if ($vinculos === null) {
            $mapa = parcMovimentosVinculados();
            $vinculos = $mapa[(int) $parcelamento['id']] ?? [];
        }

        $pagasMovimentos = 0;

        foreach ($vinculos as $numero => $movimento) {
            if ((int) $numero > $base && ($movimento['status'] ?? '') === 'concluido') {
                $pagasMovimentos += 1;
            }
        }

        return min($total, $base + $pagasMovimentos);
    }
}

if (!function_exists('parcSaldo')) {
    function parcSaldo(array $parcelamento): float
    {
        $total = max(1, (int) $parcelamento['total_parcelas']);
        $restantes = max(0, $total - parcPagas($parcelamento));

        return $restantes * (float) $parcelamento['valor_parcela'];
    }
}

if (!function_exists('parcSaldoTotal')) {
    function parcSaldoTotal(array $parcelamentos): float
    {
        $total = 0.0;

        foreach ($parcelamentos as $parcelamento) {
            $total += parcSaldo($parcelamento);
        }

        return $total;
    }
}

if (!function_exists('parcMesDeslocado')) {
    /**
     * Soma (ou subtrai) meses a ano/mês, sem depender de dias do mês.
     * Retorna [ano, mes].
     */
    function parcMesDeslocado(int $ano, int $mes, int $delta): array
    {
        $indice = ($ano * 12) + ($mes - 1) + $delta;
        $novoAno = (int) floor($indice / 12);
        $novoMes = $indice - ($novoAno * 12) + 1;

        return [$novoAno, $novoMes];
    }
}

if (!function_exists('parcParcelas')) {
    /**
     * Cronograma completo do parcelamento.
     * A "parcela atual" é contabilizada no mês de `data_aplicacao`; as anteriores
     * ficam nos meses anteriores e as seguintes nos meses seguintes.
     */
    function parcParcelas(array $parcelamento): array
    {
        $inicio = DateTimeImmutable::createFromFormat('!Y-m-d', (string) $parcelamento['data_aplicacao']);

        if (!$inicio) {
            return [];
        }

        $anoInicio = (int) $inicio->format('Y');
        $mesInicio = (int) $inicio->format('n');
        $atual = max(1, (int) $parcelamento['parcela_atual']);
        $total = max(1, (int) $parcelamento['total_parcelas']);
        $valor = (float) $parcelamento['valor_parcela'];

        $mapa = parcMovimentosVinculados();
        $vinculos = $mapa[(int) $parcelamento['id']] ?? [];
        $pagasLegado = $atual - 1;

        // Primeira parcela ainda não confirmada (>= parcela atual) vira a "atual".
        $atualNumero = null;
        for ($n = $atual; $n <= $total; $n++) {
            $mov = $vinculos[$n] ?? null;

            if ($mov && ($mov['status'] ?? '') === 'concluido') {
                continue;
            }

            $atualNumero = $n;
            break;
        }

        $parcelas = [];

        for ($numero = 1; $numero <= $total; $numero++) {
            [$ano, $mes] = parcMesDeslocado($anoInicio, $mesInicio, $numero - $atual);

            $movimento = $vinculos[$numero] ?? null;
            $situacao = 'pendente';
            $valorPago = null;
            $confirmadoEm = null;
            $diferenca = null;
            $confirmadaPorMovimento = false;

            if ($movimento && ($movimento['status'] ?? '') === 'concluido') {
                $situacao = 'paga';
                $confirmadaPorMovimento = true;
                $valorPago = $movimento['valor_pago'];
                $confirmadoEm = $movimento['confirmado_em'];

                if ($valorPago !== null) {
                    $diferenca = $valorPago - $valor;
                }
            } elseif ($numero <= $pagasLegado) {
                $situacao = 'paga';
            } elseif ($numero === $atualNumero) {
                $situacao = 'atual';
            }

            $parcelas[] = [
                'numero' => $numero,
                'total' => $total,
                'ano' => $ano,
                'mes' => $mes,
                'rotulo_mes' => parcRotuloMes($mes, $ano),
                'valor' => $valor,
                'situacao' => $situacao,
                'confirmada_movimento' => $confirmadaPorMovimento,
                'valor_pago' => $valorPago,
                'confirmado_em' => $confirmadoEm,
                'diferenca' => $diferenca,
            ];
        }

        return $parcelas;
    }
}

if (!function_exists('parcResumoMensal')) {
    /**
     * Somatório das parcelas por mês: 1 mês anterior ao atual + atual + 11 meses à frente.
     * Percentual de cada mês é comparado ao mês imediatamente anterior da tabela.
     */
    function parcResumoMensal(array $parcelamentos, int $anoRef, int $mesRef): array
    {
        $mapa = [];

        foreach ($parcelamentos as $parcelamento) {
            $inicio = DateTimeImmutable::createFromFormat('!Y-m-d', (string) $parcelamento['data_aplicacao']);

            if (!$inicio) {
                continue;
            }

            $anoInicio = (int) $inicio->format('Y');
            $mesInicio = (int) $inicio->format('n');
            $atual = max(1, (int) $parcelamento['parcela_atual']);
            $total = max(1, (int) $parcelamento['total_parcelas']);
            $valor = (float) $parcelamento['valor_parcela'];

            for ($numero = $atual; $numero <= $total; $numero++) {
                [$ano, $mes] = parcMesDeslocado($anoInicio, $mesInicio, $numero - $atual);
                $chave = sprintf('%04d-%02d', $ano, $mes);
                $mapa[$chave] = ($mapa[$chave] ?? 0.0) + $valor;
            }
        }

        // Saldo devedor projetado no início da janela: soma de todas as parcelas
        // previstas a partir do primeiro mês exibido.
        [$anoInicioJanela, $mesInicioJanela] = parcMesDeslocado($anoRef, $mesRef, -1);
        $chaveInicioJanela = sprintf('%04d-%02d', $anoInicioJanela, $mesInicioJanela);

        $valorAntesJanela = 0.0;
        foreach ($mapa as $chave => $valorMapa) {
            if ($chave < $chaveInicioJanela) {
                $valorAntesJanela += $valorMapa;
            }
        }

        $saldoDevedor = ((float) array_sum($mapa)) - $valorAntesJanela;

        $linhas = [];
        $anterior = null;

        for ($deslocamento = -1; $deslocamento <= 11; $deslocamento++) {
            [$ano, $mes] = parcMesDeslocado($anoRef, $mesRef, $deslocamento);
            $chave = sprintf('%04d-%02d', $ano, $mes);
            $valor = $mapa[$chave] ?? 0.0;

            $percentual = null;
            if ($anterior !== null) {
                if ($anterior > 0) {
                    $percentual = (($valor - $anterior) / $anterior) * 100;
                } elseif ($valor > 0) {
                    $percentual = null;
                }
            }

            // Saldo devedor após o pagamento das parcelas deste mês.
            $saldoDevedor -= $valor;
            if ($saldoDevedor < 0) {
                $saldoDevedor = 0.0;
            }

            $linhas[] = [
                'chave' => $chave,
                'ano' => $ano,
                'mes' => $mes,
                'rotulo' => parcRotuloMes($mes, $ano),
                'valor' => $valor,
                'percentual' => $percentual,
                'saldo_devedor' => $saldoDevedor,
                'atual' => $deslocamento === 0,
            ];

            $anterior = $valor;
        }

        return $linhas;
    }
}

if (!function_exists('parcDataNoMes')) {
    function parcDataNoMes(int $ano, int $mes, int $diaBase): string
    {
        $primeiro = DateTimeImmutable::createFromFormat('!Y-m-d', sprintf('%04d-%02d-01', $ano, $mes));
        $ultimo = $primeiro ? (int) $primeiro->format('t') : 28;
        $dia = max(1, min($diaBase, $ultimo));

        return sprintf('%04d-%02d-%02d', $ano, $mes, $dia);
    }
}

if (!function_exists('parcInclusoesPorParcelamento')) {
    /**
     * Mapa [parcelamento_id => [números de parcelas já incluídas em movimentos]].
     */
    function parcInclusoesPorParcelamento(): array
    {
        $sql = 'SELECT parcelamento_id, parcelamento_parcela
                  FROM tb_movimento_pessoal
                 WHERE parcelamento_id IS NOT NULL
                   AND parcelamento_parcela IS NOT NULL';
        $mapa = [];

        foreach (db()->query($sql)->fetchAll() as $linha) {
            $id = (int) $linha['parcelamento_id'];
            $mapa[$id][] = (int) $linha['parcelamento_parcela'];
        }

        return $mapa;
    }
}

if (!function_exists('parcItensMovimento')) {
    /**
     * Parcelas a exibir no modal de Movimentação para o período informado:
     *  - 'atual': parcela do próprio período (ainda não incluída em movimentos);
     *  - 'pendente': parcelas de meses anteriores ainda não incluídas.
     * Não há ação de "não incluir": quem não for incluída permanece como alerta.
     */
    function parcItensMovimento(int $mes, int $ano): array
    {
        $itens = [];
        $inclusoes = parcInclusoesPorParcelamento();
        $alvoIndice = ($ano * 12) + ($mes - 1);

        foreach (parcListar() as $parcelamento) {
            $inicio = DateTimeImmutable::createFromFormat('!Y-m-d', (string) $parcelamento['data_aplicacao']);

            if (!$inicio) {
                continue;
            }

            $anoInicio = (int) $inicio->format('Y');
            $mesInicio = (int) $inicio->format('n');
            $diaBase = (int) $inicio->format('j');
            $atual = max(1, (int) $parcelamento['parcela_atual']);
            $total = max(1, (int) $parcelamento['total_parcelas']);
            $inicioIndice = ($anoInicio * 12) + ($mesInicio - 1);
            $numeroAlvo = $atual + ($alvoIndice - $inicioIndice);
            $id = (int) $parcelamento['id'];
            $incluidas = $inclusoes[$id] ?? [];

            $montarItem = static function (int $numero, int $a, int $m, string $situacao) use ($parcelamento, $diaBase, $total): array {
                return [
                    'parcelamento_id' => (int) $parcelamento['id'],
                    'descricao' => (string) $parcelamento['descricao'],
                    'valor_parcela' => (float) $parcelamento['valor_parcela'],
                    'parcela_numero' => $numero,
                    'total_parcelas' => $total,
                    'ano' => $a,
                    'mes' => $m,
                    'rotulo_mes' => parcRotuloMes($m, $a),
                    'data_movimento' => parcDataNoMes($a, $m, $diaBase),
                    'situacao' => $situacao,
                ];
            };

            // Pendências de meses anteriores (parcelas em aberto antes do período alvo)
            $limiteAnterior = min($numeroAlvo - 1, $total);

            for ($numero = $atual; $numero <= $limiteAnterior; $numero++) {
                if (in_array($numero, $incluidas, true)) {
                    continue;
                }

                [$a, $m] = parcMesDeslocado($anoInicio, $mesInicio, $numero - $atual);
                $itens[] = $montarItem($numero, $a, $m, 'pendente');
            }

            // Parcela do próprio período
            if ($numeroAlvo >= $atual && $numeroAlvo <= $total && !in_array($numeroAlvo, $incluidas, true)) {
                $itens[] = $montarItem($numeroAlvo, $ano, $mes, 'atual');
            }
        }

        usort($itens, static function (array $a, array $b): int {
            return [$a['ano'], $a['mes'], $a['parcelamento_id'], $a['parcela_numero']]
                <=> [$b['ano'], $b['mes'], $b['parcelamento_id'], $b['parcela_numero']];
        });

        return $itens;
    }
}

if (!function_exists('parcPercentualTexto')) {
    function parcPercentualTexto($percentual): string
    {
        if ($percentual === null) {
            return '—';
        }

        $sinal = $percentual > 0 ? '+' : '';
        return $sinal . number_format((float) $percentual, 1, ',', '.') . '%';
    }
}
