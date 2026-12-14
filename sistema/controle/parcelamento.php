<?php
/**
 * Endpoint AJAX do módulo Minha administração > Parcelamentos.
 */

require_once __DIR__ . '/../configuracao/conexao.php';
require_once __DIR__ . '/../model/parcelamento.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

if (!function_exists('parcRenderParcial')) {
    function parcRenderParcial(string $arquivo, array $dados): string
    {
        extract($dados, EXTR_SKIP);

        ob_start();
        include $arquivo;

        return (string) ob_get_clean();
    }
}

if (!function_exists('parcResponder')) {
    function parcResponder(array $dados, int $status = 200): void
    {
        http_response_code($status);
        echo json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}

if (!function_exists('parcFalhar')) {
    function parcFalhar(string $mensagem, int $status = 400): void
    {
        parcResponder(['ok' => false, 'mensagem' => $mensagem], $status);
    }
}

if (!function_exists('parcNormalizarValor')) {
    function parcNormalizarValor(string $valorTexto): float
    {
        $valorTexto = trim($valorTexto);

        if (strpos($valorTexto, ',') !== false) {
            $valorTexto = str_replace('.', '', $valorTexto);
            $valorTexto = str_replace(',', '.', $valorTexto);
        }

        return (float) $valorTexto;
    }
}

if (!function_exists('parcDadosPost')) {
    /**
     * Lê e valida os dados do formulário (criar/editar).
     */
    function parcDadosPost(): array
    {
        $descricao = trim((string) ($_POST['descricao'] ?? ''));
        $valorOriginal = parcNormalizarValor((string) ($_POST['valor_original'] ?? ''));
        $valorParcela = parcNormalizarValor((string) ($_POST['valor_parcela'] ?? ''));
        $parcelaAtual = (int) ($_POST['parcela_atual'] ?? 0);
        $totalParcelas = (int) ($_POST['total_parcelas'] ?? 0);
        $dataAplicacao = trim((string) ($_POST['data_aplicacao'] ?? ''));

        if ($descricao === '' || strlen($descricao) > 160) {
            parcFalhar('Informe uma descrição com até 160 caracteres.', 422);
        }

        if ($valorOriginal <= 0 || $valorOriginal > 9999999999.99) {
            parcFalhar('Informe um valor original válido.', 422);
        }

        if ($valorParcela <= 0 || $valorParcela > 9999999999.99) {
            parcFalhar('Informe um valor de parcela válido.', 422);
        }

        if ($totalParcelas < 1 || $totalParcelas > 999) {
            parcFalhar('O total de parcelas deve estar entre 1 e 999.', 422);
        }

        if ($parcelaAtual < 1 || $parcelaAtual > $totalParcelas) {
            parcFalhar('A parcela atual deve estar entre 1 e o total de parcelas.', 422);
        }

        $valorTotal = round($valorParcela * $totalParcelas, 2);

        if ($valorTotal > 9999999999.99) {
            parcFalhar('O valor total calculado excede o limite permitido.', 422);
        }

        $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $dataAplicacao);

        if (!$dt || $dt->format('Y-m-d') !== $dataAplicacao) {
            parcFalhar('Informe uma data de aplicação válida.', 422);
        }

        return [
            'descricao' => $descricao,
            'valor_original' => sprintf('%.2f', $valorOriginal),
            'valor_parcela' => sprintf('%.2f', $valorParcela),
            'parcela_atual' => $parcelaAtual,
            'total_parcelas' => $totalParcelas,
            'valor_total' => sprintf('%.2f', $valorTotal),
            'data_aplicacao' => $dataAplicacao,
        ];
    }
}

if (!function_exists('parcResposta')) {
    function parcResposta(array $extras = []): array
    {
        $parcelamentos = parcListar();
        $ano = (int) date('Y');
        $mes = (int) date('n');
        $resumoMes = parcResumoMensal($parcelamentos, $ano, $mes);
        $total = count($parcelamentos);

        return array_merge([
            'ok' => true,
            'total_label' => $total . ($total === 1 ? ' parcelamento' : ' parcelamentos'),
            'saldo_total_label' => parcMoeda(parcSaldoTotal($parcelamentos)),
            'html' => [
                'lista' => parcRenderParcial(
                    __DIR__ . '/../view/parcelamentos/_lista.php',
                    ['parcelamentos' => $parcelamentos]
                ),
                'resumo' => parcRenderParcial(
                    __DIR__ . '/../view/parcelamentos/_resumo.php',
                    ['resumoMes' => $resumoMes]
                ),
            ],
        ], $extras);
    }
}

$acao = (string) ($_REQUEST['acao'] ?? '');
$metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    if ($acao === 'listar') {
        parcResponder(parcResposta());
    }

    if ($acao === 'obter') {
        $id = (int) ($_GET['id'] ?? 0);

        if ($id <= 0) {
            parcFalhar('Parcelamento inválido.', 422);
        }

        $parcelamento = parcBuscar($id);

        if (!$parcelamento) {
            parcFalhar('Parcelamento não encontrado.', 404);
        }

        parcResponder(['ok' => true, 'parcelamento' => $parcelamento]);
    }

    if ($acao === 'detalhes') {
        $id = (int) ($_GET['id'] ?? 0);

        if ($id <= 0) {
            parcFalhar('Parcelamento inválido.', 422);
        }

        $parcelamento = parcBuscar($id);

        if (!$parcelamento) {
            parcFalhar('Parcelamento não encontrado.', 404);
        }

        parcResponder([
            'ok' => true,
            'html' => parcRenderParcial(
                __DIR__ . '/../view/parcelamentos/_detalhes.php',
                [
                    'parcelamento' => $parcelamento,
                    'parcelas' => parcParcelas($parcelamento),
                ]
            ),
        ]);
    }

    if ($metodo !== 'POST') {
        parcFalhar('Método não permitido.', 405);
    }

    $token = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');

    if (!csrfValidar($token)) {
        parcFalhar('Sessão expirada. Atualize a página e tente novamente.', 419);
    }

    encerrarSessaoLeitura();

    if ($acao === 'criar' || $acao === 'editar') {
        $id = (int) ($_POST['id'] ?? 0);

        if ($acao === 'editar' && $id <= 0) {
            parcFalhar('Registro inválido.', 422);
        }

        $dados = parcDadosPost();

        if ($acao === 'editar') {
            if (!parcBuscar($id)) {
                parcFalhar('Parcelamento não encontrado.', 404);
            }

            parcAtualizar($id, $dados);

            parcResponder(parcResposta([
                'registro_id' => $id,
                'mensagem' => 'Parcelamento atualizado.',
            ]));
        }

        $novoId = parcCriar($dados);

        parcResponder(parcResposta([
            'registro_id' => $novoId,
            'mensagem' => 'Parcelamento registrado.',
        ]), 201);
    }

    if ($acao === 'excluir') {
        $id = (int) ($_POST['id'] ?? 0);

        if ($id <= 0) {
            parcFalhar('Registro inválido.', 422);
        }

        if (!parcBuscar($id)) {
            parcFalhar('Parcelamento não encontrado.', 404);
        }

        parcExcluir($id);

        parcResponder(parcResposta(['mensagem' => 'Parcelamento excluído.']));
    }

    parcFalhar('Ação não encontrada.', 404);
} catch (Throwable $erro) {
    error_log('[Parcelamentos AJAX] ' . $erro->getMessage());
    parcFalhar('Não foi possível processar a solicitação.', 500);
}
