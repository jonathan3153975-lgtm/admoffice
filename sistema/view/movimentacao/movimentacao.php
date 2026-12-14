<?php
require_once __DIR__ . '/../../configuracao/conexao.php';
require_once __DIR__ . '/../../model/movimento_pessoal.php';
require_once __DIR__ . '/../../model/movimento_recorrencia.php';
require_once __DIR__ . '/../../model/parcelamento.php';

$filtro = movimentoFiltro($_GET['mes'] ?? null, $_GET['ano'] ?? null);
$filtroTipo = movimentoFiltroTipo($_GET['tipo'] ?? 'todos');
$filtroStatus = movimentoFiltroStatus($_GET['status'] ?? 'todos');
$csrf = csrfToken();
encerrarSessaoLeitura();

$meses = movimentoMeses();
$movimentos = [];
$resumo = movimentoResumo([]);
$anos = [(int) date('Y')];
$erroBanco = null;
$recorrencias = [];
$parcelamentosItens = [];

try {
    $anos = movimentoAnos();
    $movimentos = movimentoListar($filtro['mes'], $filtro['ano'], $filtroTipo, $filtroStatus);
    $resumo = movimentoResumoAcumulado($filtro['mes'], $filtro['ano']);

    try {
        $recorrencias = movRecItensPeriodo($filtro['mes'], $filtro['ano']);
    } catch (Throwable $erroRec) {
        error_log('[Movimentação][Recorrências] ' . $erroRec->getMessage());
    }

    try {
        $parcelamentosItens = parcItensMovimento($filtro['mes'], $filtro['ano']);
    } catch (Throwable $erroParc) {
        error_log('[Movimentação][Parcelamentos] ' . $erroParc->getMessage());
    }
} catch (Throwable $erro) {
    error_log('[Movimentação] ' . $erro->getMessage());
    $erroBanco = 'Não foi possível consultar os dados agora. Verifique a conexão com o banco.';
    $resumo = movimentoResumo([]);
    $resumo['saldo_anterior'] = 0;
    $resumo['previsao_anterior'] = 0;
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

$resumo['parcelamentos_pendentes'] = movimentoMoeda($totalParcelamentosPendentes);
$resumo['recorrencias_pendentes'] = movimentoMoeda($totalRecorrenciasPendentes);

$movimentosTabela = movimentoOrdenarCronologico($movimentos);
$saldoAnterior = (float) ($resumo['saldo_anterior'] ?? 0);

if (!in_array($filtro['ano'], $anos, true)) {
    $anos[] = $filtro['ano'];
    rsort($anos);
}

$totalRegistros = count($movimentos);
$textoRegistros = $totalRegistros . ($totalRegistros === 1 ? ' registro' : ' registros');
$totalRecorrencias = count($recorrencias);
$totalParcelamentos = count($parcelamentosItens);
?>
<section
    class="module-view movimentacao"
    data-module-view="movimentacao"
    data-mov-csrf="<?= movimentoE($csrf) ?>"
>
    <div class="page-head mov-page-head" data-mov-page-head>
        <div>
            <span class="eyebrow">Minha administração</span>
            <h1>Movimentação</h1>
            <p class="page-sub">
                Acompanhe entradas, saídas e a previsão do seu período.
            </p>
        </div>
    </div>

    <div class="mov-toolbar">
        <button
            class="mov-filter-toggle"
            type="button"
            data-mov-filter-toggle
            aria-expanded="false"
            aria-controls="movFiltros"
        >
            <i class="fa fa-filter" aria-hidden="true"></i>
            <span>Filtros</span>
            <span class="mov-filter-current" data-mov-filter-label>
                <?= movimentoE($filtro['rotulo']) ?>
            </span>
            <i class="fa fa-chevron-down mov-filter-arrow" aria-hidden="true"></i>
        </button>

        <div class="mov-filters" id="movFiltros" data-mov-filters>
            <label class="mov-field">
                <span>Mês</span>
                <select class="select" data-mov-mes>
                    <?php foreach ($meses as $numero => $nome): ?>
                        <option value="<?= (int) $numero ?>" <?= $numero === $filtro['mes'] ? 'selected' : '' ?>>
                            <?= movimentoE($nome) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label class="mov-field">
                <span>Ano</span>
                <select class="select" data-mov-ano>
                    <?php foreach ($anos as $ano): ?>
                        <option value="<?= (int) $ano ?>" <?= (int) $ano === $filtro['ano'] ? 'selected' : '' ?>>
                            <?= (int) $ano ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label class="mov-field">
                <span>Tipo</span>
                <select class="select" data-mov-filtro-tipo>
                    <option value="todos" <?= $filtroTipo === 'todos' ? 'selected' : '' ?>>Todos</option>
                    <option value="entrada" <?= $filtroTipo === 'entrada' ? 'selected' : '' ?>>Entrada</option>
                    <option value="saida" <?= $filtroTipo === 'saida' ? 'selected' : '' ?>>Saída</option>
                </select>
            </label>

            <label class="mov-field">
                <span>Status</span>
                <select class="select" data-mov-filtro-status>
                    <option value="todos" <?= $filtroStatus === 'todos' ? 'selected' : '' ?>>Todos</option>
                    <option value="pendente" <?= $filtroStatus === 'pendente' ? 'selected' : '' ?>>Pendente</option>
                    <option value="concluido" <?= $filtroStatus === 'concluido' ? 'selected' : '' ?>>Concluído</option>
                </select>
            </label>

            <button
                class="btn btn-ghost btn-sm mov-btn-refresh"
                type="button"
                data-mov-reload
                title="Atualizar movimentações"
            >
                <i class="fa fa-refresh" aria-hidden="true"></i>
                <span class="mov-btn-refresh-label">Atualizar</span>
            </button>
        </div>

        <span class="toolbar-spacer"></span>

        <span class="mov-total" data-mov-total><?= movimentoE($textoRegistros) ?></span>

        <button
            class="btn btn-ghost mov-expand-btn"
            type="button"
            data-mov-expand
            aria-pressed="false"
            title="Visão em tabela"
        >
            <i class="fa fa-table" aria-hidden="true"></i>
            Tabela
        </button>

        <button
            class="btn btn-ghost mov-rec-open mov-rec-open--desktop<?= $totalRecorrencias === 0 ? ' is-hidden' : '' ?>"
            type="button"
            data-mov-rec-open
            data-modal-open="#modalRecorrencias"
        >
            <i class="fa fa-repeat" aria-hidden="true"></i>
            Recorrências
            <span class="mov-rec-badge-count" data-mov-rec-badge><?= $totalRecorrencias ?></span>
        </button>

        <button
            class="btn btn-ghost mov-parc-open mov-parc-open--desktop<?= $totalParcelamentos === 0 ? ' is-hidden' : '' ?>"
            type="button"
            data-mov-parc-open
            data-modal-open="#modalParcelamentosMov"
        >
            <i class="fa fa-credit-card" aria-hidden="true"></i>
            Parcelamentos
            <span class="mov-rec-badge-count" data-mov-parc-badge><?= $totalParcelamentos ?></span>
        </button>

        <button
            class="btn btn-primary mov-new-desktop"
            type="button"
            data-mov-new
            data-modal-open="#modalNovoMovimento"
        >
            <i class="fa fa-plus" aria-hidden="true"></i>
            Registrar novo
        </button>
    </div>

    <button
        class="btn btn-ghost btn-sm mov-collapse-btn"
        type="button"
        data-mov-expand
        aria-pressed="true"
        title="Voltar aos cards"
    >
        <i class="fa fa-th-large" aria-hidden="true"></i>
        Voltar aos cards
    </button>

    <?php if ($erroBanco !== null): ?>
        <div class="mov-alert" role="alert">
            <i class="fa fa-exclamation-triangle" aria-hidden="true"></i>
            <?= movimentoE($erroBanco) ?>
        </div>
    <?php endif; ?>

    <div class="mov-summary-wrap" data-mov-summary-wrap>
        <div class="mov-summary-bar">
            <button
                class="mov-summary-toggle"
                type="button"
                data-mov-summary-toggle
                aria-expanded="true"
                aria-controls="movSummary"
            >
                <span class="mov-summary-toggle-title">
                    <i class="fa fa-line-chart" aria-hidden="true"></i>
                    Totais do período
                </span>
                <span class="mov-summary-toggle-meta" data-mov-summary-meta><?= movimentoE($filtro['rotulo']) ?></span>
                <i class="fa fa-chevron-down mov-summary-toggle-arrow" aria-hidden="true"></i>
            </button>

            <button
                class="btn mov-rec-open mov-rec-open--mobile<?= $totalRecorrencias === 0 ? ' is-hidden' : '' ?>"
                type="button"
                data-mov-rec-open
                data-modal-open="#modalRecorrencias"
            >
                <i class="fa fa-repeat" aria-hidden="true"></i>
                <span class="mov-rec-open-label">Recorrências</span>
                <span class="mov-rec-badge-count" data-mov-rec-badge><?= $totalRecorrencias ?></span>
            </button>

            <button
                class="btn mov-parc-open mov-parc-open--mobile<?= $totalParcelamentos === 0 ? ' is-hidden' : '' ?>"
                type="button"
                data-mov-parc-open
                data-modal-open="#modalParcelamentosMov"
                aria-label="Parcelas do período"
                title="Parcelas"
            >
                <i class="fa fa-credit-card" aria-hidden="true"></i>
                <span class="mov-rec-badge-count" data-mov-parc-badge><?= $totalParcelamentos ?></span>
            </button>

            <button
                class="btn btn-primary mov-new-mobile"
                type="button"
                data-mov-new
                data-modal-open="#modalNovoMovimento"
            >
                <i class="fa fa-plus" aria-hidden="true"></i>
                Registrar novo
            </button>
        </div>

        <div class="mov-summary-backdrop" data-mov-summary-close></div>

        <div class="mov-summary" id="movSummary" data-mov-summary>
            <?php include __DIR__ . '/_resumo.php'; ?>
        </div>
    </div>

    <div class="mov-list" data-mov-list>
        <?php include __DIR__ . '/_lista.php'; ?>
    </div>

    <div class="mov-table-wrap" data-mov-table>
        <?php include __DIR__ . '/_tabela.php'; ?>
    </div>

    <div class="modal-backdrop" id="modalRecorrencias" aria-hidden="true">
        <div
            class="modal modal--wide"
            role="dialog"
            aria-modal="true"
            aria-labelledby="modalRecorrenciasTitulo"
        >
            <div class="modal-head">
                <div>
                    <span class="modal-kicker">
                        Minha administração · <span data-mov-rec-periodo><?= movimentoE($filtro['rotulo']) ?></span>
                    </span>
                    <h2 id="modalRecorrenciasTitulo">Recorrências do período</h2>
                </div>
                <button class="modal-close" type="button" data-modal-close aria-label="Fechar">
                    <i class="fa fa-times" aria-hidden="true"></i>
                </button>
            </div>

            <div class="modal-body">
                <p class="mov-rec-modal-hint">
                    Inclua a recorrência como pendente neste período ou mantenha sem lançar.
                </p>

                <div data-mov-rec-modal>
                    <?php include __DIR__ . '/_recorrencias.php'; ?>
                </div>
            </div>

            <div class="modal-foot">
                <button class="btn btn-ghost" type="button" data-modal-close>
                    Fechar
                </button>
            </div>
        </div>
    </div>

    <div class="modal-backdrop" id="modalParcelamentosMov" aria-hidden="true">
        <div
            class="modal modal--wide"
            role="dialog"
            aria-modal="true"
            aria-labelledby="modalParcelamentosMovTitulo"
        >
            <div class="modal-head">
                <div>
                    <span class="modal-kicker">
                        Minha administração · <span data-mov-parc-periodo><?= movimentoE($filtro['rotulo']) ?></span>
                    </span>
                    <h2 id="modalParcelamentosMovTitulo">Parcelas do período</h2>
                </div>
                <button class="modal-close" type="button" data-modal-close aria-label="Fechar">
                    <i class="fa fa-times" aria-hidden="true"></i>
                </button>
            </div>

            <div class="modal-body">
                <p class="mov-parc-hint">
                    Inclua as parcelas como movimentações pendentes. Parcelas de meses
                    anteriores ainda não incluídas aparecem como alerta.
                </p>

                <div data-mov-parc-modal>
                    <?php include __DIR__ . '/_parcelamentos_mov.php'; ?>
                </div>
            </div>

            <div class="modal-foot">
                <button class="btn btn-ghost" type="button" data-modal-close>
                    Fechar
                </button>
            </div>
        </div>
    </div>
</section>

