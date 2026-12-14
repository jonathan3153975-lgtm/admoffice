<?php
require __DIR__ . '/../../model/dados.php';

$usuarios = dadosUsuarios();
$clientes = dadosClientes();
$categorias = dadosCategorias();
$vendas = dadosVendas();
$atividade = dadosAtividade();

$usuariosAtivos = count(array_filter($usuarios, function ($item) {
    return $item['status'] === 'Ativo';
}));
$clientesAtivos = count(array_filter($clientes, function ($item) {
    return $item['status'] === 'Ativo';
}));
$faturamento = array_sum(array_column($vendas, 'valor'));
$vendasPagas = count(array_filter($vendas, function ($item) {
    return $item['status'] === 'Pago';
}));
$vendasPendentes = count(array_filter($vendas, function ($item) {
    return $item['status'] === 'Pendente';
}));
$vendasCanceladas = count(array_filter($vendas, function ($item) {
    return $item['status'] === 'Cancelado';
}));
?>
<section class="module-view" data-module-view="dashboard">
    <div class="page-head">
        <div>
            <span class="eyebrow">Visão geral</span>
            <h1>Dashboard</h1>
            <p class="page-sub">
                Acompanhe os principais indicadores do sistema.
            </p>
        </div>

        <div class="page-actions">
            <span class="live-chip">
                <span class="status-dot" aria-hidden="true"></span>
                Atualizado <span data-live-time>agora</span>
            </span>
            <button class="btn btn-ghost" type="button" data-dashboard-refresh>
                <i class="fa fa-refresh" aria-hidden="true"></i>
                Atualizar
            </button>
            <a href="#/usuarios" class="btn btn-primary" data-nav-module="usuarios">
                <i class="fa fa-plus" aria-hidden="true"></i>
                Novo usuário
            </a>
        </div>
    </div>

    <section class="stats-grid stats-grid--4" aria-label="Indicadores">
        <article class="stat-card" style="--i: 0">
            <div class="stat-top">
                <span class="stat-label">Usuários ativos</span>
                <span class="stat-icon">
                    <i class="fa fa-users" aria-hidden="true"></i>
                </span>
            </div>
            <div class="stat-value"><?= e($usuariosAtivos) ?></div>
            <div class="stat-foot">
                <span class="stat-tag">Base</span>
                de <?= e(count($usuarios)) ?> cadastrados
            </div>
        </article>

        <article class="stat-card" style="--i: 1">
            <div class="stat-top">
                <span class="stat-label">Clientes ativos</span>
                <span class="stat-icon">
                    <i class="fa fa-briefcase" aria-hidden="true"></i>
                </span>
            </div>
            <div class="stat-value"><?= e($clientesAtivos) ?></div>
            <div class="stat-foot">
                <span class="stat-tag">Base</span>
                de <?= e(count($clientes)) ?> cadastrados
            </div>
        </article>

        <article class="stat-card" style="--i: 2">
            <div class="stat-top">
                <span class="stat-label">Categorias</span>
                <span class="stat-icon">
                    <i class="fa fa-folder-open" aria-hidden="true"></i>
                </span>
            </div>
            <div class="stat-value"><?= e(count($categorias)) ?></div>
            <div class="stat-foot">
                <span class="stat-tag">Catálogo</span>
                cadastradas no sistema
            </div>
        </article>

        <article class="stat-card" style="--i: 3">
            <div class="stat-top">
                <span class="stat-label">Faturamento</span>
                <span class="stat-icon">
                    <i class="fa fa-line-chart" aria-hidden="true"></i>
                </span>
            </div>
            <div class="stat-value"><?= e(brl($faturamento)) ?></div>
            <div class="stat-foot">
                <span class="stat-tag">Período</span>
                <?= e(count($vendas)) ?> vendas registradas
            </div>
        </article>
    </section>

    <div class="content-grid">
        <section class="panel">
            <div class="panel-head">
                <span class="panel-title">Atividade recente</span>
                <span class="panel-badge">Demonstração</span>
            </div>

            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Evento</th>
                            <th>Quando</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($atividade as $item): ?>
                            <tr>
                                <td>
                                    <span class="cell-strong"><?= e($item['titulo']) ?></span>
                                    <div class="cell-muted"><?= e($item['detalhe']) ?></div>
                                </td>
                                <td class="cell-muted cell-nowrap"><?= e($item['quando']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <aside class="panel" aria-label="Resumo do período">
            <div class="panel-head">
                <span class="panel-title">Resumo do período</span>
            </div>

            <div class="panel-body">
                <div class="summary-list">
                    <div class="summary-row">
                        <span>Vendas pagas</span>
                        <strong><?= e($vendasPagas) ?></strong>
                    </div>
                    <div class="summary-row">
                        <span>Vendas pendentes</span>
                        <strong><?= e($vendasPendentes) ?></strong>
                    </div>
                    <div class="summary-row">
                        <span>Vendas canceladas</span>
                        <strong><?= e($vendasCanceladas) ?></strong>
                    </div>
                    <div class="summary-row">
                        <span>Ticket médio</span>
                        <strong><?= e(brl($faturamento / max(count($vendas), 1))) ?></strong>
                    </div>
                </div>

                <div class="dash-goal">
                    <div class="progress-label">
                        <span>Meta do mês</span>
                        <strong>68%</strong>
                    </div>
                    <div class="progress">
                        <span style="--value: 68%"></span>
                    </div>
                </div>

                <a href="#/vendas" class="quick-link" data-nav-module="vendas">
                    <span class="quick-icon">
                        <i class="fa fa-bar-chart" aria-hidden="true"></i>
                    </span>
                    <span class="quick-body">
                        <strong>Ver relatório de vendas</strong>
                        <small>Analisar o desempenho do período</small>
                    </span>
                    <i class="fa fa-angle-right quick-arrow" aria-hidden="true"></i>
                </a>
            </div>
        </aside>
    </div>
</section>
