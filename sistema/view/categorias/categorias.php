<?php
require __DIR__ . '/../../model/dados.php';

$categorias = dadosCategorias();
$totalItens = array_sum(array_column($categorias, 'itens'));
?>
<section class="module-view" data-module-view="categorias">
    <div class="page-head">
        <div>
            <span class="eyebrow">Cadastros</span>
            <h1>Categorias</h1>
            <p class="page-sub">
                Organize o catálogo por grupos de produtos e serviços.
            </p>
        </div>

        <div class="page-actions">
            <a href="#/ajuda" class="btn btn-ghost" data-nav-module="ajuda">
                <i class="fa fa-question-circle" aria-hidden="true"></i>
                Ajuda
            </a>
            <button class="btn btn-primary" type="button" data-category-focus>
                <i class="fa fa-plus" aria-hidden="true"></i>
                Nova categoria
            </button>
        </div>
    </div>

    <div class="content-grid content-grid--wide">
        <section class="panel">
            <div class="panel-head">
                <span class="panel-title">Categorias cadastradas</span>
                <span class="panel-badge" data-category-badge>
                    <?= e(count($categorias)) ?> grupos
                </span>
            </div>

            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Categoria</th>
                            <th>Descrição</th>
                            <th class="cell-right">Itens</th>
                            <th>Status</th>
                            <th class="cell-right">Ações</th>
                        </tr>
                    </thead>
                    <tbody data-category-rows>
                        <?php foreach ($categorias as $categoria): ?>
                            <tr
                                data-category-row
                                data-nome="<?= e(strtolower($categoria['nome'])) ?>"
                                data-status="<?= e($categoria['status']) ?>"
                            >
                                <td>
                                    <span class="category-name">
                                        <span
                                            class="category-chip"
                                            style="--cat-cor: <?= e($categoria['cor']) ?>"
                                            aria-hidden="true"
                                        ></span>
                                        <span class="cell-strong"><?= e($categoria['nome']) ?></span>
                                    </span>
                                </td>
                                <td class="cell-muted"><?= e($categoria['descricao']) ?></td>
                                <td class="cell-strong cell-right"><?= e($categoria['itens']) ?></td>
                                <td>
                                    <span class="badge <?= e(badgeClasse($categoria['status'])) ?>">
                                        <?= e($categoria['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="table-actions">
                                        <button
                                            class="btn btn-icon btn-sm"
                                            type="button"
                                            title="Editar <?= e($categoria['nome']) ?>"
                                            data-demo-action="Editar categoria"
                                            data-demo-name="<?= e($categoria['nome']) ?>"
                                        >
                                            <i class="fa fa-pencil" aria-hidden="true"></i>
                                        </button>
                                        <button
                                            class="btn btn-icon btn-sm"
                                            type="button"
                                            title="Remover <?= e($categoria['nome']) ?>"
                                            data-demo-action="Remover categoria"
                                            data-demo-name="<?= e($categoria['nome']) ?>"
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

        <aside class="panel">
            <div class="panel-head">
                <span class="panel-title">Nova categoria</span>
            </div>

            <form class="panel-body category-form" id="formNovaCategoria">
                <div class="field">
                    <label for="categoriaNome">Nome</label>
                    <input
                        class="input"
                        id="categoriaNome"
                        name="nome"
                        type="text"
                        placeholder="Ex.: Papelaria"
                        required
                    />
                </div>

                <div class="field">
                    <label for="categoriaDescricao">Descrição</label>
                    <input
                        class="input"
                        id="categoriaDescricao"
                        name="descricao"
                        type="text"
                        placeholder="Resumo da categoria"
                    />
                </div>

                <div class="field">
                    <label for="categoriaCor">Cor de identificação</label>
                    <select class="select" id="categoriaCor" name="cor">
                        <option value="#173a60">Azul marinho</option>
                        <option value="#8a6a00">Amarelo escuro</option>
                        <option value="#1f6b50">Verde</option>
                        <option value="#8c3129">Vinho</option>
                        <option value="#5c6d83">Cinza</option>
                    </select>
                </div>

                <div class="field">
                    <label for="categoriaStatus">Status</label>
                    <select class="select" id="categoriaStatus" name="status">
                        <option value="Ativo" selected>Ativo</option>
                        <option value="Pendente">Pendente</option>
                    </select>
                </div>

                <div class="form-actions">
                    <button class="btn btn-ghost" type="reset">Limpar</button>
                    <button class="btn btn-primary" type="submit">
                        <i class="fa fa-check" aria-hidden="true"></i>
                        Adicionar
                    </button>
                </div>

                <p class="field-hint">
                    Total atual: <?= e($totalItens) ?> itens distribuídos em
                    <?= e(count($categorias)) ?> categorias.
                </p>
            </form>
        </aside>
    </div>
</section>
