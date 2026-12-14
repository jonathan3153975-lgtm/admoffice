<?php
require __DIR__ . '/../../model/dados.php';

$usuarios = dadosUsuarios();
$ativos = count(array_filter($usuarios, function ($item) {
    return $item['status'] === 'Ativo';
}));
?>
<section class="module-view" data-module-view="usuarios">
    <div class="page-head">
        <div>
            <span class="eyebrow">Cadastros</span>
            <h1>Usuários</h1>
            <p class="page-sub">
                Gerencie os acessos e permissões da equipe.
            </p>
        </div>

        <div class="page-actions">
            <button class="btn btn-ghost" type="button" data-demo-action="Exportação de usuários">
                <i class="fa fa-download" aria-hidden="true"></i>
                Exportar
            </button>
            <button
                class="btn btn-primary"
                type="button"
                data-modal-open="#modalNovoUsuario"
            >
                <i class="fa fa-plus" aria-hidden="true"></i>
                Novo usuário
            </button>
        </div>
    </div>

    <section class="panel">
        <div class="panel-head">
            <span class="panel-title">Usuários cadastrados</span>
            <span class="panel-badge"><?= e($ativos) ?> ativos</span>
        </div>

        <div class="toolbar">
            <label class="search-field">
                <i class="fa fa-search" aria-hidden="true"></i>
                <span class="sr-only">Buscar usuário</span>
                <input
                    class="input"
                    type="search"
                    placeholder="Buscar por nome ou e-mail..."
                    data-user-search
                />
            </label>

            <label>
                <span class="sr-only">Filtrar por status</span>
                <select class="select" data-user-status>
                    <option value="">Todos os status</option>
                    <option value="Ativo">Ativos</option>
                    <option value="Pendente">Pendentes</option>
                    <option value="Inativo">Inativos</option>
                </select>
            </label>

            <button class="btn btn-ghost btn-sm" type="button" data-user-clear>
                <i class="fa fa-times" aria-hidden="true"></i>
                Limpar
            </button>

            <span class="toolbar-spacer"></span>
            <span class="toolbar-count" data-user-count><?= e(count($usuarios)) ?> registros</span>
        </div>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Usuário</th>
                        <th>Perfil</th>
                        <th>Status</th>
                        <th>Último acesso</th>
                        <th class="cell-right">Ações</th>
                    </tr>
                </thead>
                <tbody data-user-rows>
                    <?php foreach ($usuarios as $usuario): ?>
                        <tr
                            data-user-row
                            data-nome="<?= e(strtolower($usuario['nome'])) ?>"
                            data-status="<?= e($usuario['status']) ?>"
                            data-perfil="<?= e($usuario['perfil']) ?>"
                        >
                            <td>
                                <div class="ident">
                                    <span class="avatar avatar--user"><?= e(iniciais($usuario['nome'])) ?></span>
                                    <span class="ident-body">
                                        <strong><?= e($usuario['nome']) ?></strong>
                                        <small><?= e($usuario['email']) ?></small>
                                    </span>
                                </div>
                            </td>
                            <td>
                                <span class="badge badge--info"><?= e($usuario['perfil']) ?></span>
                            </td>
                            <td>
                                <span class="badge <?= e(badgeClasse($usuario['status'])) ?>">
                                    <?= e($usuario['status']) ?>
                                </span>
                            </td>
                            <td class="cell-muted cell-nowrap"><?= e($usuario['acesso']) ?></td>
                            <td>
                                <div class="table-actions">
                                    <button
                                        class="btn btn-icon btn-sm"
                                        type="button"
                                        title="Editar <?= e($usuario['nome']) ?>"
                                        data-demo-action="Editar usuário"
                                        data-demo-name="<?= e($usuario['nome']) ?>"
                                    >
                                        <i class="fa fa-pencil" aria-hidden="true"></i>
                                    </button>
                                    <button
                                        class="btn btn-icon btn-sm"
                                        type="button"
                                        title="Remover <?= e($usuario['nome']) ?>"
                                        data-demo-action="Remover usuário"
                                        data-demo-name="<?= e($usuario['nome']) ?>"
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
