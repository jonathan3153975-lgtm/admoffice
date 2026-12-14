<?php
require_once __DIR__ . '/../../configuracao/conexao.php';
require_once __DIR__ . '/../../model/movimento_categoria.php';

$csrf = csrfToken();
encerrarSessaoLeitura();

$categorias = [];
$subcategorias = [];
$erroBanco = null;

try {
    $categorias = movCategoriaListar(null, false);
    $subcategorias = movSubcategoriaListar(null, false);
} catch (Throwable $e) {
    error_log('[AdminConfig] ' . $e->getMessage());
    $erroBanco = 'Não foi possível carregar as configurações agora.';
}
?>
<section class="module-view admin-config" data-module-view="admin-config" data-cfg-csrf="<?= movCatE($csrf) ?>">
    <div class="page-head">
        <div>
            <span class="eyebrow">Minha administração</span>
            <h1>Configurações</h1>
            <p class="page-sub">Ajustes do módulo de movimentação pessoal.</p>
        </div>
    </div>

    <?php if ($erroBanco !== null): ?>
        <div class="cfg-alert" role="alert">
            <i class="fa fa-exclamation-triangle" aria-hidden="true"></i>
            <?= movCatE($erroBanco) ?>
        </div>
    <?php endif; ?>

    <div class="cfg-tabs" data-cfg-tabs>
        <button class="cfg-tab is-active" type="button" data-cfg-tab="categorias" aria-selected="true">
            <i class="fa fa-tags" aria-hidden="true"></i>
            Categoria / Subcategoria
        </button>
    </div>

    <div class="cfg-panel is-active" data-cfg-panel="categorias">
        <div class="cfg-grid">
            <!-- CATEGORIAS -->
            <div class="cfg-card">
                <div class="cfg-card-head">
                    <div>
                        <h2>Categorias</h2>
                        <p>Organize as movimentações por categoria.</p>
                    </div>
                    <button class="btn btn-primary btn-sm" type="button" data-cfg-new-cat>
                        <i class="fa fa-plus" aria-hidden="true"></i> Nova categoria
                    </button>
                </div>

                <form class="cfg-form" id="formCategoria" autocomplete="off">
                    <input type="hidden" name="id" id="catId" value="" />
                    <div class="cfg-form-grid">
                        <label class="field cfg-field-grow">
                            <span class="field-label">Nome</span>
                            <input class="input" id="catNome" name="nome" type="text" maxlength="80" required placeholder="Ex.: Moradia" />
                        </label>
                        <label class="field">
                            <span class="field-label">Tipo</span>
                            <select class="select" id="catTipo" name="tipo">
                                <option value="ambos">Ambos</option>
                                <option value="entrada">Entrada</option>
                                <option value="saida">Saída</option>
                            </select>
                        </label>
                        <label class="field cfg-field-small">
                            <span class="field-label">Ordem</span>
                            <input class="input" id="catOrdem" name="ordem" type="number" min="0" step="1" value="0" />
                        </label>
                        <label class="field cfg-field-small">
                            <span class="field-label">Ativa</span>
                            <select class="select" id="catAtivo" name="ativo">
                                <option value="1">Sim</option>
                                <option value="0">Não</option>
                            </select>
                        </label>
                    </div>
                    <div class="cfg-form-actions">
                        <button class="btn btn-ghost btn-sm" type="button" data-cfg-cat-cancel>Limpar</button>
                        <button class="btn btn-primary btn-sm" type="submit" data-cfg-cat-submit>
                            <i class="fa fa-check" aria-hidden="true"></i> <span data-cfg-cat-submit-label>Salvar categoria</span>
                        </button>
                    </div>
                </form>

                <div class="cfg-table-wrap">
                    <table class="cfg-table">
                        <thead>
                            <tr>
                                <th>Nome</th>
                                <th>Tipo</th>
                                <th>Ordem</th>
                                <th>Status</th>
                                <th class="cfg-col-actions">Ações</th>
                            </tr>
                        </thead>
                        <tbody data-cfg-cat-list>
                            <?php foreach ($categorias as $c): ?>
                                <tr data-cat-row="<?= (int) $c['id'] ?>">
                                    <td class="cfg-td-name"><?= movCatE($c['nome']) ?></td>
                                    <td><?= movCatE($c['tipo'] === 'ambos' ? 'Ambos' : ($c['tipo'] === 'entrada' ? 'Entrada' : 'Saída')) ?></td>
                                    <td><?= (int) $c['ordem'] ?></td>
                                    <td>
                                        <span class="cfg-pill <?= (int) $c['ativo'] === 1 ? 'is-ok' : 'is-off' ?>">
                                            <?= (int) $c['ativo'] === 1 ? 'Ativa' : 'Inativa' ?>
                                        </span>
                                    </td>
                                    <td class="cfg-col-actions">
                                        <button class="cfg-icon-btn" type="button" data-cfg-edit-cat='<?= movCatE(json_encode($c, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>' title="Editar" aria-label="Editar categoria">
                                            <i class="fa fa-pencil" aria-hidden="true"></i>
                                        </button>
                                        <button class="cfg-icon-btn is-danger" type="button" data-cfg-del-cat="<?= (int) $c['id'] ?>" data-cfg-del-cat-name="<?= movCatE($c['nome']) ?>" title="Excluir" aria-label="Excluir categoria">
                                            <i class="fa fa-trash-o" aria-hidden="true"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if ($categorias === []): ?>
                                <tr data-cfg-cat-empty><td colspan="5" class="cfg-empty">Nenhuma categoria cadastrada.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- SUBCATEGORIAS -->
            <div class="cfg-card">
                <div class="cfg-card-head">
                    <div>
                        <h2>Subcategorias</h2>
                        <p>Detalhe as categorias quando necessário.</p>
                    </div>
                    <button class="btn btn-primary btn-sm" type="button" data-cfg-new-sub>
                        <i class="fa fa-plus" aria-hidden="true"></i> Nova subcategoria
                    </button>
                </div>

                <form class="cfg-form" id="formSubcategoria" autocomplete="off">
                    <input type="hidden" name="id" id="subId" value="" />
                    <div class="cfg-form-grid">
                        <label class="field cfg-field-grow">
                            <span class="field-label">Nome</span>
                            <input class="input" id="subNome" name="nome" type="text" maxlength="80" required placeholder="Ex.: Aluguel" />
                        </label>
                        <label class="field">
                            <span class="field-label">Categoria</span>
                            <select class="select" id="subCategoriaId" name="categoria_id" required>
                                <option value="">Selecione</option>
                                <?php foreach ($categorias as $c): ?>
                                    <option value="<?= (int) $c['id'] ?>"><?= movCatE($c['nome']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label class="field cfg-field-small">
                            <span class="field-label">Ordem</span>
                            <input class="input" id="subOrdem" name="ordem" type="number" min="0" step="1" value="0" />
                        </label>
                        <label class="field cfg-field-small">
                            <span class="field-label">Ativa</span>
                            <select class="select" id="subAtivo" name="ativo">
                                <option value="1">Sim</option>
                                <option value="0">Não</option>
                            </select>
                        </label>
                    </div>
                    <div class="cfg-form-actions">
                        <button class="btn btn-ghost btn-sm" type="button" data-cfg-sub-cancel>Limpar</button>
                        <button class="btn btn-primary btn-sm" type="submit" data-cfg-sub-submit>
                            <i class="fa fa-check" aria-hidden="true"></i> <span data-cfg-sub-submit-label>Salvar subcategoria</span>
                        </button>
                    </div>
                </form>

                <div class="cfg-table-wrap">
                    <table class="cfg-table">
                        <thead>
                            <tr>
                                <th>Subcategoria</th>
                                <th>Categoria</th>
                                <th>Ordem</th>
                                <th>Status</th>
                                <th class="cfg-col-actions">Ações</th>
                            </tr>
                        </thead>
                        <tbody data-cfg-sub-list>
                            <?php foreach ($subcategorias as $s): ?>
                                <tr data-sub-row="<?= (int) $s['id'] ?>">
                                    <td class="cfg-td-name"><?= movCatE($s['nome']) ?></td>
                                    <td><?= movCatE($s['categoria_nome'] ?? '') ?></td>
                                    <td><?= (int) $s['ordem'] ?></td>
                                    <td>
                                        <span class="cfg-pill <?= (int) $s['ativo'] === 1 ? 'is-ok' : 'is-off' ?>">
                                            <?= (int) $s['ativo'] === 1 ? 'Ativa' : 'Inativa' ?>
                                        </span>
                                    </td>
                                    <td class="cfg-col-actions">
                                        <button class="cfg-icon-btn" type="button" data-cfg-edit-sub='<?= movCatE(json_encode($s, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>' title="Editar" aria-label="Editar subcategoria">
                                            <i class="fa fa-pencil" aria-hidden="true"></i>
                                        </button>
                                        <button class="cfg-icon-btn is-danger" type="button" data-cfg-del-sub="<?= (int) $s['id'] ?>" data-cfg-del-sub-name="<?= movCatE($s['nome']) ?>" title="Excluir" aria-label="Excluir subcategoria">
                                            <i class="fa fa-trash-o" aria-hidden="true"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if ($subcategorias === []): ?>
                                <tr data-cfg-sub-empty><td colspan="5" class="cfg-empty">Nenhuma subcategoria cadastrada.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>
