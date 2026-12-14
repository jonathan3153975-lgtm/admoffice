<?php
require __DIR__ . '/../../model/dados.php';

$lancamentos = dadosFinanceiro();
$receitas = array_sum(array_filter(array_column($lancamentos, 'valor'), function ($valor) {
    return $valor > 0;
}));
$despesas = abs(array_sum(array_filter(array_column($lancamentos, 'valor'), function ($valor) {
    return $valor < 0;
})));
$saldo = $receitas - $despesas;
?>
<section class="module-view" data-module-view="financeiro">
    <div class="page-head">
        <div>
            <span class="eyebrow">Análise</span>
            <h1>Financeiro</h1>
            <p class="page-sub">
                Acompanhe receitas, despesas e o saldo consolidado.
            </p>
        </div>

        <div class="page-actions">
            <button class="btn btn-ghost" type="button" data-demo-action="Exportação financeira">
                <i class="fa fa-download" aria-hidden="true"></i>
                Exportar
            </button>
            <a href="#/vendas" class="btn btn-primary" data-nav-module="vendas">
                <i class="fa fa-bar-chart" aria-hidden="true"></i>
                Ver vendas
            </a>
        </div>
    </div>

    <section class="stats-grid" aria-label="Resumo financeiro">
        <article class="stat-card" style="--i: 0">
            <div class="stat-top">
                <span class="stat-label">Receitas</span>
                <span class="stat-icon">
                    <i class="fa fa-arrow-up" aria-hidden="true"></i>
                </span>
            </div>
            <div class="stat-value" data-fin-receitas><?= e(brl($receitas)) ?></div>
            <div class="stat-foot">
                <span class="stat-tag">Entradas</span>
                no período selecionado
            </div>
        </article>

        <article class="stat-card" style="--i: 1">
            <div class="stat-top">
                <span class="stat-label">Despesas</span>
                <span class="stat-icon">
                    <i class="fa fa-arrow-down" aria-hidden="true"></i>
                </span>
            </div>
            <div class="stat-value" data-fin-despesas><?= e(brl($despesas)) ?></div>
            <div class="stat-foot">
                <span class="stat-tag">Saídas</span>
                no período selecionado
            </div>
        </article>

        <article class="stat-card" style="--i: 2">
            <div class="stat-top">
                <span class="stat-label">Saldo</span>
                <span class="stat-icon">
                    <i class="fa fa-balance-scale" aria-hidden="true"></i>
                </span>
            </div>
            <div class="stat-value" data-fin-saldo><?= e(brl($saldo)) ?></div>
            <div class="stat-foot">
                <span class="stat-tag">Resultado</span>
                receitas menos despesas
            </div>
        </article>
    </section>

    <section class="panel">
        <div class="panel-head">
            <span class="panel-title">Lançamentos</span>
            <span class="panel-badge" data-fin-badge>
                <?= e(count($lancamentos)) ?> registros
            </span>
        </div>

        <div class="toolbar">
            <label>
                <span class="sr-only">Filtrar por tipo</span>
                <select class="select" data-fin-tipo>
                    <option value="">Todos os lançamentos</option>
                    <option value="Receita">Receitas</option>
                    <option value="Despesa">Despesas</option>
                </select>
            </label>

            <button class="btn btn-ghost btn-sm" type="button" data-fin-clear>
                <i class="fa fa-times" aria-hidden="true"></i>
                Limpar
            </button>

            <span class="toolbar-spacer"></span>
            <span class="toolbar-count" data-fin-count>
                <?= e(count($lancamentos)) ?> registros
            </span>
        </div>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Descrição</th>
                        <th>Categoria</th>
                        <th>Data</th>
                        <th>Status</th>
                        <th class="cell-right">Valor</th>
                    </tr>
                </thead>
                <tbody data-fin-rows>
                    <?php foreach ($lancamentos as $item): ?>
                        <tr
                            data-fin-row
                            data-tipo="<?= e($item['categoria']) ?>"
                            data-valor="<?= e($item['valor']) ?>"
                        >
                            <td class="cell-strong"><?= e($item['descricao']) ?></td>
                            <td>
                                <span class="badge <?= $item['categoria'] === 'Receita' ? 'badge--info' : 'badge--neutral' ?>">
                                    <?= e($item['categoria']) ?>
                                </span>
                            </td>
                            <td class="cell-muted cell-nowrap"><?= e($item['data']) ?></td>
                            <td>
                                <span class="badge <?= e(badgeClasse($item['status'])) ?>">
                                    <?= e($item['status']) ?>
                                </span>
                            </td>
                            <td class="cell-right cell-nowrap <?= $item['valor'] >= 0 ? 'amount-pos' : 'amount-neg' ?>">
                                <?= e(($item['valor'] >= 0 ? '+ ' : '- ') . brl(abs($item['valor']))) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</section>
