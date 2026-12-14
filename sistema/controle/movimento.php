<?php
/**
 * Endpoint AJAX do módulo Minha administração > Movimentação.
 * Retorna JSON com HTML da lista/resumo e dados do filtro atual.
 */

require_once __DIR__ . '/../configuracao/conexao.php';
require_once __DIR__ . '/../model/movimento_pessoal.php';
require_once __DIR__ . '/../model/movimento_categoria.php';
require_once __DIR__ . '/../model/movimento_recorrencia.php';
require_once __DIR__ . '/../model/parcelamento.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

if (!function_exists('movRenderParcial')) {
    function movRenderParcial(string $arquivo, array $dados): string
    {
        extract($dados, EXTR_SKIP);

        ob_start();
        include $arquivo;

        return (string) ob_get_clean();
    }
}

if (!function_exists('movResponder')) {
    function movResponder(array $dados, int $status = 200): void
    {
        http_response_code($status);
        echo json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}

if (!function_exists('movFalhar')) {
    function movFalhar(string $mensagem, int $status = 400): void
    {
        movResponder([
            'ok' => false,
            'mensagem' => $mensagem,
        ], $status);
    }
}

if (!function_exists('movNormalizarValor')) {
    function movNormalizarValor(string $valorTexto): float
    {
        $valorTexto = trim($valorTexto);
        // Aceita "1.234,56", "1234,56", "1234.56"
        if (strpos($valorTexto, ',') !== false) {
            $valorTexto = str_replace('.', '', $valorTexto);
            $valorTexto = str_replace(',', '.', $valorTexto);
        }
        return (float) $valorTexto;
    }
}

if (!function_exists('movValidarCategoriaSubcategoria')) {
    function movValidarCategoriaSubcategoria(?int $categoriaId, ?int $subcategoriaId, string $tipo): array
    {
        if ($categoriaId === null && $subcategoriaId === null) {
            return [null, null];
        }

        if ($categoriaId === null && $subcategoriaId !== null) {
            movFalhar('Selecione a categoria da subcategoria.', 422);
        }

        $categoria = movCategoriaBuscar((int) $categoriaId);
        if (!$categoria || (int) $categoria['ativo'] !== 1) {
            movFalhar('Categoria inválida ou inativa.', 422);
        }
        if (!in_array($categoria['tipo'], ['ambos', $tipo], true)) {
            movFalhar('A categoria selecionada não é compatível com o tipo do movimento.', 422);
        }

        if ($subcategoriaId === null) {
            return [(int) $categoriaId, null];
        }

        $sub = movSubcategoriaBuscar((int) $subcategoriaId);
        if (!$sub || (int) $sub['ativo'] !== 1) {
            movFalhar('Subcategoria inválida ou inativa.', 422);
        }
        if ((int) $sub['categoria_id'] !== (int) $categoriaId) {
            movFalhar('A subcategoria não pertence à categoria selecionada.', 422);
        }

        return [(int) $categoriaId, (int) $subcategoriaId];
    }
}

if (!function_exists('movRespostaLista')) {
    function movRespostaLista(int $mes, int $ano, string $tipo = 'todos', string $status = 'todos', array $extras = []): array
    {
        $filtro = movimentoFiltro($mes, $ano);
        $tipo = movimentoFiltroTipo($tipo);
        $status = movimentoFiltroStatus($status);
        $movimentos = movimentoListar($filtro['mes'], $filtro['ano'], $tipo, $status);
        // Resumo considera todos do período (sem filtro de tipo/status) para não confundir o usuário.
        // O saldo é acumulado (carrega o saldo dos meses anteriores).
        $resumoBase = movimentoResumoAcumulado($filtro['mes'], $filtro['ano']);
        $resumoFiltrado = movimentoResumo($movimentos);

        $recorrencias = [];
        try {
            // Lista completa do período (pendentes + ignoradas com recorrência ativa).
            $recorrencias = movRecItensPeriodo($filtro['mes'], $filtro['ano']);
        } catch (Throwable $erroRec) {
            error_log('[Movimentação AJAX][Recorrências] ' . $erroRec->getMessage());
        }

        $parcelamentosItens = [];
        try {
            $parcelamentosItens = parcItensMovimento($filtro['mes'], $filtro['ano']);
        } catch (Throwable $erroParc) {
            error_log('[Movimentação AJAX][Parcelamentos] ' . $erroParc->getMessage());
        }

        $totalParcelamentosPendentes = 0.0;
        foreach ($parcelamentosItens as $itemParc) {
            $totalParcelamentosPendentes += (float) ($itemParc['valor_parcela'] ?? 0);
        }

        $totalRecorrenciasPendentes = 0.0;
        foreach ($recorrencias as $recPend) {
            if (($recPend['situacao'] ?? 'pendente') === 'pendente') {
                $totalRecorrenciasPendentes += (float) ($recPend['valor'] ?? 0);
            }
        }

        $resumoBase['parcelamentos_pendentes'] = movimentoMoeda($totalParcelamentosPendentes);
        $resumoBase['recorrencias_pendentes'] = movimentoMoeda($totalRecorrenciasPendentes);

        $quantidade = $resumoFiltrado['quantidade'];

        return array_merge([
            'ok' => true,
            'filtro' => array_merge($filtro, [
                'tipo' => $tipo,
                'status' => $status,
            ]),
            'resumo' => [
                'entradas' => movimentoMoeda($resumoBase['entradas']),
                'entradas_concluidas' => movimentoMoeda($resumoBase['entradas_concluidas'] ?? 0),
                'saidas' => movimentoMoeda($resumoBase['saidas'] ?? 0),
                'saidas_concluidas' => movimentoMoeda($resumoBase['saidas_concluidas'] ?? 0),
                'pago' => movimentoMoeda($resumoBase['pago']),
                'saldo' => movimentoMoeda($resumoBase['saldo_concluido'] ?? $resumoBase['saldo']),
                'previsao' => movimentoMoeda($resumoBase['saldo_todos'] ?? $resumoBase['previsao']),
                'saldo_negativo' => ($resumoBase['saldo_concluido'] ?? $resumoBase['saldo']) < 0,
                'previsao_negativa' => ($resumoBase['saldo_todos'] ?? $resumoBase['previsao']) < 0,
                'quantidade' => $quantidade,
                'pendentes' => $resumoBase['pendentes'],
                'concluidos' => $resumoBase['concluidos'],
                'saldo_anterior' => movimentoMoeda($resumoBase['saldo_anterior'] ?? 0),
                'previsao_anterior' => movimentoMoeda($resumoBase['previsao_anterior'] ?? 0),
                'saida_parcelamentos' => movimentoMoeda($resumoBase['saida_parcelamentos'] ?? 0),
                'saida_recorrentes' => movimentoMoeda($resumoBase['saida_recorrentes'] ?? 0),
                'saida_normais' => movimentoMoeda($resumoBase['saida_normais'] ?? 0),
                'parcelamentos_pendentes' => movimentoMoeda($totalParcelamentosPendentes),
                'recorrencias_pendentes' => movimentoMoeda($totalRecorrenciasPendentes),
            ],
            'total_label' => $quantidade . ($quantidade === 1 ? ' registro' : ' registros'),
            'recorrencias_count' => count($recorrencias),
            'parcelamentos_count' => count($parcelamentosItens),
            'html' => [
                'resumo' => movRenderParcial(
                    __DIR__ . '/../view/movimentacao/_resumo.php',
                    ['resumo' => $resumoBase]
                ),
                'saida_detalhes' => movRenderParcial(
                    __DIR__ . '/../view/movimentacao/_detalhes_saida.php',
                    ['resumo' => $resumoBase]
                ),
                'lista' => movRenderParcial(
                    __DIR__ . '/../view/movimentacao/_lista.php',
                    ['movimentos' => $movimentos]
                ),
                'recorrencias' => movRenderParcial(
                    __DIR__ . '/../view/movimentacao/_recorrencias.php',
                    ['recorrencias' => $recorrencias]
                ),
                'parcelamentos' => movRenderParcial(
                    __DIR__ . '/../view/movimentacao/_parcelamentos_mov.php',
                    ['parcelamentosItens' => $parcelamentosItens]
                ),
                'tabela' => movRenderParcial(
                    __DIR__ . '/../view/movimentacao/_tabela.php',
                    [
                        'movimentosTabela' => movimentoOrdenarCronologico($movimentos),
                        'saldoAnterior' => $resumoBase['saldo_anterior'] ?? 0,
                    ]
                ),
            ],
        ], $extras);
    }
}

$acao = (string) ($_REQUEST['acao'] ?? '');
$metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    if ($acao === 'listar') {
        $filtro = movimentoFiltro($_GET['mes'] ?? null, $_GET['ano'] ?? null);
        $tipo = movimentoFiltroTipo($_GET['tipo'] ?? 'todos');
        $status = movimentoFiltroStatus($_GET['status'] ?? 'todos');
        movResponder(movRespostaLista($filtro['mes'], $filtro['ano'], $tipo, $status));
    }

    if ($acao === 'obter') {
        $id = (int) ($_GET['id'] ?? 0);
        if ($id <= 0) {
            movFalhar('Registro inválido.', 422);
        }
        $mov = movimentoBuscar($id);
        if (!$mov) {
            movFalhar('Movimentação não encontrada.', 404);
        }
        movResponder(['ok' => true, 'movimento' => $mov]);
    }

    if ($acao === 'opcoes_categoria') {
        $tipo = movimentoFiltroTipo($_GET['tipo'] ?? 'todos');
        $tipoBusca = $tipo === 'todos' ? null : $tipo;
        movResponder([
            'ok' => true,
            'categorias' => movCategoriaOpcoesParaTipo($tipoBusca),
        ]);
    }

    if ($metodo !== 'POST') {
        movFalhar('Método não permitido.', 405);
    }

    $token = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');

    if (!csrfValidar($token)) {
        movFalhar('Sessão expirada. Atualize a página e tente novamente.', 419);
    }

    encerrarSessaoLeitura();

    if ($acao === 'criar' || $acao === 'editar') {
        $id = (int) ($_POST['id'] ?? 0);
        $descricao = trim((string) ($_POST['descricao'] ?? ''));
        $tipo = (string) ($_POST['tipo'] ?? '');
        $statusMov = (string) ($_POST['status'] ?? '');
        $data = trim((string) ($_POST['data'] ?? ''));
        $forma = trim((string) ($_POST['forma_pagamento'] ?? ''));
        $observacao = trim((string) ($_POST['observacao'] ?? ''));
        $valor = movNormalizarValor((string) ($_POST['valor'] ?? ''));
        $categoriaId = ($_POST['categoria_id'] ?? '') !== '' ? (int) $_POST['categoria_id'] : null;
        $subcategoriaId = ($_POST['subcategoria_id'] ?? '') !== '' ? (int) $_POST['subcategoria_id'] : null;

        if ($acao === 'editar' && $id <= 0) {
            movFalhar('Registro inválido.', 422);
        }

        if ($descricao === '' || strlen($descricao) > 160) {
            movFalhar('Informe uma descrição com até 160 caracteres.', 422);
        }

        if (!in_array($tipo, ['entrada', 'saida'], true)) {
            movFalhar('Tipo de movimentação inválido.', 422);
        }

        if (!in_array($statusMov, ['pendente', 'concluido'], true)) {
            movFalhar('Status inválido.', 422);
        }

        if ($valor <= 0 || $valor > 999999999.99) {
            movFalhar('Informe um valor válido maior que zero.', 422);
        }

        $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $data);

        if (!$dt || $dt->format('Y-m-d') !== $data) {
            movFalhar('Informe uma data válida.', 422);
        }

        if ($forma !== '' && !in_array($forma, movimentoFormasPagamento(), true)) {
            movFalhar('Forma de pagamento inválida.', 422);
        }

        if (strlen($observacao) > 255) {
            movFalhar('A observação deve ter até 255 caracteres.', 422);
        }

        [$categoriaId, $subcategoriaId] = movValidarCategoriaSubcategoria($categoriaId, $subcategoriaId, $tipo);

        $recorrente = isset($_POST['recorrente']) && (string) $_POST['recorrente'] === '1';
        $periodicidade = (string) ($_POST['periodicidade'] ?? '');

        if ($recorrente && !movRecPeriodicidadeValida($periodicidade)) {
            movFalhar('Informe uma periodicidade válida para a recorrência.', 422);
        }

        $dados = [
            'descricao' => $descricao,
            'tipo' => $tipo,
            'valor' => sprintf('%.2f', $valor),
            'status' => $statusMov,
            'data_movimento' => $data,
            'forma_pagamento' => $forma !== '' ? $forma : null,
            'categoria_id' => $categoriaId,
            'subcategoria_id' => $subcategoriaId,
            'observacao' => $observacao !== '' ? $observacao : null,
        ];

        $filtro = movimentoFiltro($_POST['mes'] ?? null, $_POST['ano'] ?? null);
        $filtroTipo = movimentoFiltroTipo($_POST['filtro_tipo'] ?? 'todos');
        $filtroStatus = movimentoFiltroStatus($_POST['filtro_status'] ?? 'todos');

        if ($acao === 'criar') {
            $db = db();
            $db->beginTransaction();

            try {
                $novoId = movimentoCriar($dados);

                if ($recorrente) {
                    $recId = movRecCriar([
                        'movimento_origem_id' => $novoId,
                        'descricao' => $descricao,
                        'tipo' => $tipo,
                        'valor' => sprintf('%.2f', $valor),
                        'forma_pagamento' => $forma !== '' ? $forma : null,
                        'categoria_id' => $categoriaId,
                        'subcategoria_id' => $subcategoriaId,
                        'observacao' => $observacao !== '' ? $observacao : null,
                        'periodicidade' => $periodicidade,
                        'data_inicio' => $data,
                    ]);

                    movimentoVincularRecorrencia($novoId, $recId);
                    movRecRegistrarOcorrencia(
                        $recId,
                        movRecCompetencia((int) $dt->format('Y'), (int) $dt->format('n')),
                        'incluida',
                        $novoId
                    );
                }

                $db->commit();
            } catch (Throwable $erroCriacao) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                throw $erroCriacao;
            }

            movResponder(movRespostaLista(
                (int) $dt->format('n'),
                (int) $dt->format('Y'),
                $filtroTipo,
                $filtroStatus,
                ['registro_id' => $novoId, 'mensagem' => 'Movimentação registrada.']
            ), 201);
        }

        $atual = movimentoBuscar($id);
        if (!$atual) {
            movFalhar('Movimentação não encontrada.', 404);
        }
        // Regra de negócio: editar apenas quando pendente
        if (($atual['status'] ?? '') !== 'pendente') {
            movFalhar('Apenas movimentações pendentes podem ser editadas.', 409);
        }

        movimentoAtualizar($id, $dados);
        movResponder(movRespostaLista(
            $filtro['mes'],
            $filtro['ano'],
            $filtroTipo,
            $filtroStatus,
            ['registro_id' => $id, 'mensagem' => 'Movimentação atualizada.']
        ));
    }

    if ($acao === 'recorrencia_incluir') {
        $id = (int) ($_POST['id'] ?? 0);
        $filtro = movimentoFiltro($_POST['mes'] ?? null, $_POST['ano'] ?? null);
        $filtroTipo = movimentoFiltroTipo($_POST['filtro_tipo'] ?? 'todos');
        $filtroStatus = movimentoFiltroStatus($_POST['filtro_status'] ?? 'todos');

        if ($id <= 0) {
            movFalhar('Recorrência inválida.', 422);
        }

        $rec = movRecBuscar($id);
        if (!$rec || (int) $rec['ativo'] !== 1) {
            movFalhar('Recorrência não encontrada ou já cancelada.', 404);
        }

        $data = movRecDataOcorrencia($rec, $filtro['ano'], $filtro['mes']);
        if ($data === null) {
            movFalhar('Esta recorrência não tem ocorrência no período selecionado.', 422);
        }

        $competencia = movRecCompetencia($filtro['ano'], $filtro['mes']);
        if (movRecProcessada($id, $competencia)) {
            movFalhar('Esta recorrência já foi processada neste período.', 409);
        }

        $db = db();
        $db->beginTransaction();

        try {
            $movId = movimentoCriar([
                'descricao' => $rec['descricao'],
                'tipo' => $rec['tipo'],
                'valor' => sprintf('%.2f', (float) $rec['valor']),
                'status' => 'pendente',
                'data_movimento' => $data,
                'forma_pagamento' => $rec['forma_pagamento'],
                'categoria_id' => $rec['categoria_id'] !== null ? (int) $rec['categoria_id'] : null,
                'subcategoria_id' => $rec['subcategoria_id'] !== null ? (int) $rec['subcategoria_id'] : null,
                'observacao' => $rec['observacao'],
            ]);

            movimentoVincularRecorrencia($movId, $id);
            movRecRegistrarOcorrencia($id, $competencia, 'incluida', $movId);
            $db->commit();
        } catch (Throwable $erroInclusao) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $erroInclusao;
        }

        movResponder(movRespostaLista($filtro['mes'], $filtro['ano'], $filtroTipo, $filtroStatus, [
            'registro_id' => $movId,
            'mensagem' => 'Recorrência incluída no período.',
        ]));
    }

    if ($acao === 'recorrencia_ignorar') {
        $id = (int) ($_POST['id'] ?? 0);
        $cancelar = (int) ($_POST['cancelar'] ?? 0) === 1;
        $filtro = movimentoFiltro($_POST['mes'] ?? null, $_POST['ano'] ?? null);
        $filtroTipo = movimentoFiltroTipo($_POST['filtro_tipo'] ?? 'todos');
        $filtroStatus = movimentoFiltroStatus($_POST['filtro_status'] ?? 'todos');

        if ($id <= 0) {
            movFalhar('Recorrência inválida.', 422);
        }

        $rec = movRecBuscar($id);
        if (!$rec || (int) $rec['ativo'] !== 1) {
            movFalhar('Recorrência não encontrada ou já cancelada.', 404);
        }

        $data = movRecDataOcorrencia($rec, $filtro['ano'], $filtro['mes']);
        if ($data === null) {
            movFalhar('Esta recorrência não tem ocorrência no período selecionado.', 422);
        }

        $competencia = movRecCompetencia($filtro['ano'], $filtro['mes']);

        if ($cancelar) {
            movRecCancelar($id);
            $mensagem = 'Recorrência cancelada para os próximos períodos.';
        } else {
            movRecRegistrarOcorrencia($id, $competencia, 'ignorada', null);
            $mensagem = 'Recorrência ignorada somente neste período.';
        }

        movResponder(movRespostaLista($filtro['mes'], $filtro['ano'], $filtroTipo, $filtroStatus, [
            'mensagem' => $mensagem,
        ]));
    }

    if ($acao === 'recorrencia_reativar') {
        $id = (int) ($_POST['id'] ?? 0);
        $filtro = movimentoFiltro($_POST['mes'] ?? null, $_POST['ano'] ?? null);
        $filtroTipo = movimentoFiltroTipo($_POST['filtro_tipo'] ?? 'todos');
        $filtroStatus = movimentoFiltroStatus($_POST['filtro_status'] ?? 'todos');

        if ($id <= 0) {
            movFalhar('Recorrência inválida.', 422);
        }

        $rec = movRecBuscar($id);
        if (!$rec || (int) $rec['ativo'] !== 1) {
            movFalhar('Recorrência não encontrada ou já cancelada.', 404);
        }

        $data = movRecDataOcorrencia($rec, $filtro['ano'], $filtro['mes']);
        if ($data === null) {
            movFalhar('Esta recorrência não tem ocorrência no período selecionado.', 422);
        }

        $competencia = movRecCompetencia($filtro['ano'], $filtro['mes']);
        movRecReativar($id, $competencia);

        movResponder(movRespostaLista($filtro['mes'], $filtro['ano'], $filtroTipo, $filtroStatus, [
            'mensagem' => 'Recorrência reativada para este período.',
        ]));
    }

    if ($acao === 'parcelamento_incluir') {
        $parcelamentoId = (int) ($_POST['parcelamento_id'] ?? 0);
        $numero = (int) ($_POST['parcela'] ?? 0);
        $filtro = movimentoFiltro($_POST['mes'] ?? null, $_POST['ano'] ?? null);
        $filtroTipo = movimentoFiltroTipo($_POST['filtro_tipo'] ?? 'todos');
        $filtroStatus = movimentoFiltroStatus($_POST['filtro_status'] ?? 'todos');

        if ($parcelamentoId <= 0 || $numero <= 0) {
            movFalhar('Parcela inválida.', 422);
        }

        $parcelamento = parcBuscar($parcelamentoId);

        if (!$parcelamento) {
            movFalhar('Parcelamento não encontrado.', 404);
        }

        $atual = max(1, (int) $parcelamento['parcela_atual']);
        $total = max(1, (int) $parcelamento['total_parcelas']);

        if ($numero < $atual || $numero > $total) {
            movFalhar('Parcela fora do intervalo do parcelamento.', 422);
        }

        if (movimentoParcelamentoIncluido($parcelamentoId, $numero)) {
            movFalhar('Esta parcela já foi incluída em movimentações.', 409);
        }

        $inicio = DateTimeImmutable::createFromFormat('!Y-m-d', (string) $parcelamento['data_aplicacao']);

        if (!$inicio) {
            movFalhar('Parcelamento com data de aplicação inválida.', 422);
        }

        [$anoParcela, $mesParcela] = parcMesDeslocado(
            (int) $inicio->format('Y'),
            (int) $inicio->format('n'),
            $numero - $atual
        );
        $dataMovimento = parcDataNoMes($anoParcela, $mesParcela, (int) $inicio->format('j'));

        $indiceAlvo = ($filtro['ano'] * 12) + ($filtro['mes'] - 1);
        $indiceParcela = ($anoParcela * 12) + ($mesParcela - 1);

        if ($indiceParcela > $indiceAlvo) {
            movFalhar('Esta parcela pertence a um período futuro.', 422);
        }

        $descricaoBase = (string) $parcelamento['descricao'];
        if (function_exists('mb_substr')) {
            $descricaoBase = mb_substr($descricaoBase, 0, 145);
        } else {
            $descricaoBase = substr($descricaoBase, 0, 145);
        }

        $db = db();
        $db->beginTransaction();

        try {
            $movId = movimentoCriar([
                'descricao' => $descricaoBase . ' (' . $numero . '/' . $total . ')',
                'tipo' => 'saida',
                'valor' => sprintf('%.2f', (float) $parcelamento['valor_parcela']),
                'status' => 'pendente',
                'data_movimento' => $dataMovimento,
                'forma_pagamento' => null,
                'categoria_id' => null,
                'subcategoria_id' => null,
                'observacao' => 'Parcela ' . $numero . '/' . $total . ' de ' . $descricaoBase,
            ]);

            movimentoVincularParcelamento($movId, $parcelamentoId, $numero);
            $db->commit();
        } catch (Throwable $erroInclusaoParc) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $erroInclusaoParc;
        }

        movResponder(movRespostaLista($filtro['mes'], $filtro['ano'], $filtroTipo, $filtroStatus, [
            'registro_id' => $movId,
            'mensagem' => 'Parcela incluída em movimentações.',
        ]));
    }

    if ($acao === 'status') {
        $id = (int) ($_POST['id'] ?? 0);
        $novoStatus = (string) ($_POST['status'] ?? '');
        $valorPago = null;
        $filtro = movimentoFiltro($_POST['mes'] ?? null, $_POST['ano'] ?? null);
        $filtroTipo = movimentoFiltroTipo($_POST['filtro_tipo'] ?? 'todos');
        $filtroStatus = movimentoFiltroStatus($_POST['filtro_status'] ?? 'todos');

        if ($id <= 0) {
            movFalhar('Registro inválido.', 422);
        }

        if (!in_array($novoStatus, ['pendente', 'concluido'], true)) {
            movFalhar('Status inválido.', 422);
        }

        if ($novoStatus === 'concluido') {
            $valorPago = movNormalizarValor((string) ($_POST['valor_pago'] ?? ''));

            if ($valorPago <= 0 || $valorPago > 999999999.99) {
                movFalhar('Informe um valor pago válido.', 422);
            }
        }

        $atualizado = movimentoAtualizarStatus(
            $id,
            $novoStatus,
            $filtro['mes'],
            $filtro['ano'],
            $valorPago
        );

        if (!$atualizado) {
            movFalhar('Movimentação não encontrada no período atual.', 404);
        }

        movResponder(movRespostaLista($filtro['mes'], $filtro['ano'], $filtroTipo, $filtroStatus, ['mensagem' => 'Status atualizado.']));
    }

    if ($acao === 'excluir') {
        $id = (int) ($_POST['id'] ?? 0);
        $cancelarRecorrencia = (int) ($_POST['cancelar_recorrencia'] ?? 0) === 1;
        $filtro = movimentoFiltro($_POST['mes'] ?? null, $_POST['ano'] ?? null);
        $filtroTipo = movimentoFiltroTipo($_POST['filtro_tipo'] ?? 'todos');
        $filtroStatusFiltro = movimentoFiltroStatus($_POST['filtro_status'] ?? 'todos');

        if ($id <= 0) {
            movFalhar('Registro inválido.', 422);
        }

        $atual = movimentoBuscar($id);
        if (!$atual) {
            movFalhar('Movimentação não encontrada.', 404);
        }
        if (($atual['status'] ?? '') !== 'pendente') {
            movFalhar('Apenas movimentações pendentes podem ser excluídas.', 409);
        }

        if ($cancelarRecorrencia && !empty($atual['recorrencia_id'])) {
            movRecCancelar((int) $atual['recorrencia_id']);
        }

        movimentoExcluir($id);
        movResponder(movRespostaLista($filtro['mes'], $filtro['ano'], $filtroTipo, $filtroStatusFiltro, ['mensagem' => 'Movimentação excluída.']));
    }

    if ($acao === 'ordenar') {
        $ids = json_decode((string) ($_POST['ids'] ?? '[]'), true);
        $filtro = movimentoFiltro($_POST['mes'] ?? null, $_POST['ano'] ?? null);
        $filtroTipo = movimentoFiltroTipo($_POST['filtro_tipo'] ?? 'todos');
        $filtroStatus = movimentoFiltroStatus($_POST['filtro_status'] ?? 'todos');

        if (!is_array($ids)) {
            movFalhar('Ordem inválida.', 422);
        }

        movimentoReordenar(array_slice($ids, 0, 500), $filtro['mes'], $filtro['ano']);
        movResponder(movRespostaLista($filtro['mes'], $filtro['ano'], $filtroTipo, $filtroStatus));
    }

    movFalhar('Ação não encontrada.', 404);
} catch (Throwable $erro) {
    error_log('[Movimentação AJAX] ' . $erro->getMessage());
    movFalhar('Não foi possível processar a solicitação.', 500);
}
