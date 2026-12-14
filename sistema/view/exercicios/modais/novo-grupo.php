<?php
require_once __DIR__ . '/../../../configuracao/conexao.php';
require_once __DIR__ . '/../../../model/treino_catalogo.php';

if (!function_exists('exE')) {
    function exE($valor): string
    {
        return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
    }
}

$equipamentos = [];
$erroModal = null;

try {
    $equipamentos = treinoEquipamentoListar(false);
} catch (Throwable $e) {
    error_log('[Exercicios][ModalGrupo] ' . $e->getMessage());
    $erroModal = 'Não foi possível carregar os equipamentos. Cadastre as tabelas do módulo de treinos.';
}
?>
<div class="modal-backdrop" id="modalNovoGrupo" aria-hidden="true">
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="modalNovoGrupoTitulo">
        <div class="modal-head">
            <div>
                <span class="modal-kicker">Configurações</span>
                <h2 id="modalNovoGrupoTitulo">Grupo muscular</h2>
            </div>
            <button class="modal-close" type="button" data-modal-close aria-label="Fechar">
                <i class="fa fa-times" aria-hidden="true"></i>
            </button>
        </div>

        <form id="formGrupo" autocomplete="off">
            <div class="modal-body">
                <?php if ($erroModal !== null): ?>
                    <div class="ex-alert ex-alert--inline" role="status">
                        <i class="fa fa-info-circle" aria-hidden="true"></i>
                        <span><?= exE($erroModal) ?></span>
                    </div>
                <?php endif; ?>

                <input type="hidden" name="id" id="grupoId" value="" />

                <div class="form-grid">
                    <div class="field field--full">
                        <label class="field-label" for="grupoNome">Nome</label>
                        <input class="input" id="grupoNome" name="nome" type="text" maxlength="80" required placeholder="Ex.: Peito" />
                    </div>

                    <div class="field field--full">
                        <label class="field-label" for="grupoDescricao">Descrição</label>
                        <textarea class="textarea" id="grupoDescricao" name="descricao" rows="3" maxlength="255" placeholder="Opcional"></textarea>
                    </div>

                    <div class="field">
                        <label class="field-label" for="grupoOrdem">Ordem</label>
                        <input class="input" id="grupoOrdem" name="ordem" type="number" min="0" step="1" value="0" />
                    </div>

                    <div class="field">
                        <label class="field-label" for="grupoAtivo">Status</label>
                        <select class="select" id="grupoAtivo" name="ativo">
                            <option value="1">Ativo</option>
                            <option value="0">Inativo</option>
                        </select>
                    </div>
                </div>

                <fieldset class="ex-fieldset">
                    <legend class="ex-fieldset-legend">Equipamentos vinculados</legend>
                    <p class="field-hint">Selecione os equipamentos associados a este grupo.</p>
                    <div class="ex-check-grid">
                        <?php if ($equipamentos === []): ?>
                            <p class="ex-empty ex-empty--inline">Nenhum equipamento cadastrado.</p>
                        <?php else: ?>
                            <?php foreach ($equipamentos as $equipamento): ?>
                                <?php $eid = (int) ($equipamento['id'] ?? 0); ?>
                                <label class="ex-check-item" for="grupoEquip<?= $eid ?>">
                                    <input type="checkbox" id="grupoEquip<?= $eid ?>" name="equipamentos[]" value="<?= $eid ?>" />
                                    <span><?= exE($equipamento['nome'] ?? '') ?></span>
                                </label>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </fieldset>
            </div>

            <div class="modal-foot">
                <button class="btn btn-ghost" type="button" data-modal-close>Cancelar</button>
                <button class="btn btn-primary" type="submit" data-ex-salvar-grupo>
                    <i class="fa fa-check" aria-hidden="true"></i>
                    Salvar grupo
                </button>
            </div>
        </form>
    </div>
</div>
