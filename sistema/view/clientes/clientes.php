<?php
require __DIR__ . '/../../model/dados.php';

$clientes = dadosClientes();
$ativos = count(array_filter($clientes, function ($item) {
    return $item['status'] === 'Ativo';
}));
$carteira = array_sum(array_column($clientes, 'valor'));
?>
<section class="module-view" data-module-view="clientes">
    <div class="page-head">
        <div>
            <span class="eyebrow">Cadastros</span>
            <h1>Clientes</h1>
            <p class="page-sub">
                Consulte a base de clientes e o valor em carteira.
            </p>
        </div>

        <div class="page-actions">
            <button class="btn btn-ghost" type="button" data-demo-action="Exportação de clientes">
                <i class="fa fa-download" aria-hidden="true"></i>
                Exportar
            </button>
            <button class="btn btn-primary" type="button" data-modal-open="#modalNovoCliente">
                <i class="fa fa-plus" aria-hidden="true"></i>
                Novo cliente
            </button>
        </div>
    </div>

    <section class="stats-grid" aria-label="Resumo de clientes">
        <article class="stat-card" style="--i: 0">
            <div class="stat-top">
                <span class="stat-label">Clientes ativos</span>
                <span class="stat-icon">
                    <i class="fa fa-check-circle" aria-hidden="true"></i>
                </span>
            </div>
            <div class="stat-value"><?= e($ativos) ?></div>
            <div class="stat-foot">
                <span class="stat-tag">Base</span>
                de <?= e(count($clientes)) ?> clientes
            </div>
        </article>

        <article class="stat-card" style="--i: 1">
            <div class="stat-top">
                <span class="stat-label">Pessoa jurídica</span>
                <span class="stat-icon">
                    <i class="fa fa-building-o" aria-hidden="true"></i>
                </span>
            </div>
            <div class="stat-value">
                <?= e(count(array_filter($clientes, function ($item) {
                    return $item['tipo'] === 'PJ';
                }))) ?>
            </div>
            <div class="stat-foot">
                <span class="stat-tag">PJ</span>
                empresas cadastradas
            </div>
        </article>

        <article class="stat-card" style="--i: 2">
            <div class="stat-top">
                <span class="stat-label">Valor em carteira</span>
                <span class="stat-icon">
                    <i class="fa fa-money" aria-hidden="true"></i>
                </span>
            </div>
            <div class="stat-value"><?= e(brl($carteira)) ?></div>
            <div class="stat-foot">
                <span class="stat-tag">Total</span>
                acumulado na demonstração
            </div>
        </article>
    </section>

    <section class="panel">
        <div class="panel-head">
            <span class="panel-title">Base de clientes</span>
            <span class="panel-badge"><?= e(count($clientes)) ?> registros</span>
        </div>

        <div class="toolbar">
            <label class="search-field">
                <i class="fa fa-search" aria-hidden="true"></i>
                <span class="sr-only">Buscar cliente</span>
                <input
                    class="input"
                    type="search"
                    placeholder="Buscar por nome, documento ou cidade..."
                    data-client-search
                />
            </label>

            <label>
                <span class="sr-only">Filtrar por tipo</span>
                <select class="select" data-client-tipo>
                    <option value="">Todos os tipos</option>
                    <option value="PJ">Pessoa jurídica</option>
                    <option value="PF">Pessoa física</option>
                </select>
            </label>

            <button class="btn btn-ghost btn-sm" type="button" data-client-clear>
                <i class="fa fa-times" aria-hidden="true"></i>
                Limpar
            </button>

            <span class="toolbar-spacer"></span>
            <span class="toolbar-count" data-client-count><?= e(count($clientes)) ?> registros</span>
        </div>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Cliente</th>
                        <th>Tipo</th>
                        <th>Cidade</th>
                        <th>Status</th>
                        <th class="cell-right">Carteira</th>
                        <th class="cell-right">Ações</th>
                    </tr>
                </thead>
                <tbody data-client-rows>
                    <?php foreach ($clientes as $cliente): ?>
                        <tr
                            data-client-row
                            data-nome="<?= e(strtolower($cliente['nome'])) ?>"
                            data-tipo="<?= e($cliente['tipo']) ?>"
                            data-status="<?= e($cliente['status']) ?>"
                        >
                            <td>
                                <div class="ident">
                                    <span class="avatar avatar--client"><?= e(iniciais($cliente['nome'])) ?></span>
                                    <span class="ident-body">
                                        <strong><?= e($cliente['nome']) ?></strong>
                                        <small><?= e($cliente['documento']) ?></small>
                                    </span>
                                </div>
                            </td>
                            <td>
                                <span class="badge badge--info"><?= e($cliente['tipo']) ?></span>
                            </td>
                            <td class="cell-muted cell-nowrap"><?= e($cliente['cidade']) ?></td>
                            <td>
                                <span class="badge <?= e(badgeClasse($cliente['status'])) ?>">
                                    <?= e($cliente['status']) ?>
                                </span>
                            </td>
                            <td class="cell-strong cell-right cell-nowrap"><?= e(brl($cliente['valor'])) ?></td>
                            <td>
                                <div class="table-actions">
                                    <button
                                        class="btn btn-icon btn-sm"
                                        type="button"
                                        title="Editar <?= e($cliente['nome']) ?>"
                                        data-demo-action="Editar cliente"
                                        data-demo-name="<?= e($cliente['nome']) ?>"
                                    >
                                        <i class="fa fa-pencil" aria-hidden="true"></i>
                                    </button>
                                    <button
                                        class="btn btn-icon btn-sm"
                                        type="button"
                                        title="Remover <?= e($cliente['nome']) ?>"
                                        data-demo-action="Remover cliente"
                                        data-demo-name="<?= e($cliente['nome']) ?>"
                                    >
                                        <i class="fa fa-trash" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</section>
