<?php
require __DIR__ . '/../../model/dados.php';

$vendas = dadosVendas();
$total = array_sum(array_column($vendas, 'valor'));
$ticket = $total / max(count($vendas), 1);

$meses = [
    ['mes' => 'Jul', 'valor' => 8200, 'altura' => 58],
    ['mes' => 'Ago', 'valor' => 9400, 'altura' => 66],
    ['mes' => 'Set', 'valor' => 7600, 'altura' => 54],
    ['mes' => 'Out', 'valor' => 12800, 'altura' => 90],
    ['mes' => 'Nov', 'valor' => 11100, 'altura' => 78],
    ['mes' => 'Dez', 'valor' => 19760, 'altura' => 100],
];
?>
<section class="module-view" data-module-view="vendas">
    <div class="page-head">
        <div>
            <span class="eyebrow">Análise</span>
            <h1>Vendas</h1>
            <p class="page-sub">
                Acompanhe pedidos, faturamento e ticket médio do período.
            </p>
        </div>

        <div class="page-actions">
            <button class="btn btn-ghost" type="button" data-demo-action="Exportação de vendas">
                <i class="fa fa-download" aria-hidden="true"></i>
                Exportar
            </button>
            <a href="#/financeiro" class="btn btn-primary" data-nav-module="financeiro">
                <i class="fa fa-money" aria-hidden="true"></i>
                Ver financeiro
            </a>
        </div>
    </div>

    <section class="stats-grid" aria-label="Resumo de vendas">
        <article class="stat-card" style="--i: 0">
            <div class="stat-top">
                <span class="stat-label">Faturamento</span>
                <span class="stat-icon">
                    <i class="fa fa-line-chart" aria-hidden="true"></i>
                </span>
            </div>
            <div class="stat-value" data-sales-total><?= e(brl($total)) ?></div>
            <div class="stat-foot">
                <span class="stat-tag">Período</span>
                dezembro de 2026
            </div>
        </article>

        <article class="stat-card" style="--i: 1">
            <div class="stat-top">
                <span class="stat-label">Pedidos</span>
                <span class="stat-icon">
                    <i class="fa fa-shopping-cart" aria-hidden="true"></i>
                </span>
            </div>
            <div class="stat-value" data-sales-count><?= e(count($vendas)) ?></div>
            <div class="stat-foot">
                <span class="stat-tag">Total</span>
                pedidos no período
            </div>
        </article>

        <article class="stat-card" style="--i: 2">
            <div class="stat-top">
                <span class="stat-label">Ticket médio</span>
                <span class="stat-icon">
                    <i class="fa fa-calculator" aria-hidden="true"></i>
                </span>
            </div>
            <div class="stat-value" data-sales-ticket><?= e(brl($ticket)) ?></div>
            <div class="stat-foot">
                <span class="stat-tag">Média</span>
                por pedido
            </div>
        </article>
    </section>

    <div class="stack">
        <section class="panel">
            <div class="panel-head">
                <span class="panel-title">Faturamento por mês</span>
                <span class="panel-badge">Demonstração</span>
            </div>

            <div class="panel-body">
                <div class="bar-chart" role="img" aria-label="Gráfico de faturamento dos últimos seis meses">
                    <?php foreach ($meses as $mes): ?>
                        <div class="bar-item">
                            <span class="bar-value"><?= e(brl($mes['valor'])) ?></span>
                            <span class="bar" style="--h: <?= e($mes['altura']) ?>%"></span>
                            <span class="bar-label"><?= e($mes['mes']) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <section class="panel">
            <div class="panel-head">
                <span class="panel-title">Pedidos do período</span>
                <span class="panel-badge" data-sale-status-badge><?= e(count($vendas)) ?> pedidos</span>
            </div>

            <div class="toolbar">
                <label>
                    <span class="sr-only">Filtrar por status</span>
                    <select class="select" data-sale-status>
                        <option value="">Todos os status</option>
                        <option value="Pago">Pagos</option>
                        <option value="Pendente">Pendentes</option>
                        <option value="Cancelado">Cancelados</option>
                    </select>
                </label>

                <button class="btn btn-ghost btn-sm" type="button" data-sale-clear>
                    <i class="fa fa-times" aria-hidden="true"></i>
                    Limpar
                </button>

                <span class="toolbar-spacer"></span>
                <span class="toolbar-count" data-sale-count-text>
                    <?= e(count($vendas)) ?> registros
                </span>
            </div>

            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Pedido</th>
                            <th>Data</th>
                            <th>Cliente</th>
                            <th>Status</th>
                            <th class="cell-right">Valor</th>
                        </tr>
                    </thead>
                    <tbody data-sale-rows>
                        <?php foreach ($vendas as $venda): ?>
                            <tr
                                data-sale-row
                                data-status="<?= e($venda['status']) ?>"
                                data-valor="<?= e($venda['valor']) ?>"
                            >
                                <td class="cell-strong cell-nowrap"><?= e($venda['codigo']) ?></td>
                                <td class="cell-muted cell-nowrap"><?= e($venda['data']) ?></td>
                                <td><?= e($venda['cliente']) ?></td>
                                <td>
                                    <span class="badge <?= e(badgeClasse($venda['status'])) ?>">
                                        <?= e($venda['status']) ?>
                                    </span>
                                </td>
                                <td class="cell-strong cell-right cell-nowrap"><?= e(brl($venda['valor'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</section>
