<?php
require_once __DIR__ . '/../../../configuracao/conexao.php';
require_once __DIR__ . '/../../../model/treino_catalogo.php';

if (!function_exists('exE')) {
    function exE($valor): string
    {
        return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
    }
}

$grupos = [];
$erroModal = null;

try {
    $grupos = treinoGrupoListar(false);
} catch (Throwable $e) {
    error_log('[Exercicios][ModalEquipamento] ' . $e->getMessage());
    $erroModal = 'Não foi possível carregar os grupos musculares. Cadastre as tabelas do módulo de treinos.';
}
?>
<div class="modal-backdrop" id="modalNovoEquipamento" aria-hidden="true">
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="modalNovoEquipamentoTitulo">
        <div class="modal-head">
            <div>
                <span class="modal-kicker">Configurações</span>
                <h2 id="modalNovoEquipamentoTitulo">Equipamento</h2>
            </div>
            <button class="modal-close" type="button" data-modal-close aria-label="Fechar">
                <i class="fa fa-times" aria-hidden="true"></i>
            </button>
        </div>

        <form id="formEquipamento" autocomplete="off">
            <div class="modal-body">
                <?php if ($erroModal !== null): ?>
                    <div class="ex-alert ex-alert--inline" role="status">
                        <i class="fa fa-info-circle" aria-hidden="true"></i>
                        <span><?= exE($erroModal) ?></span>
                    </div>
                <?php endif; ?>

                <input type="hidden" name="id" id="equipamentoId" value="" />

                <div class="form-grid">
                    <div class="field field--full">
                        <label class="field-label" for="equipamentoNome">Nome</label>
                        <input class="input" id="equipamentoNome" name="nome" type="text" maxlength="80" required placeholder="Ex.: Halteres" />
                    </div>

                    <div class="field field--full">
                        <label class="field-label" for="equipamentoDescricao">Descrição</label>
                        <textarea class="textarea" id="equipamentoDescricao" name="descricao" rows="3" maxlength="255" placeholder="Opcional"></textarea>
                    </div>

                    <div class="field">
                        <label class="field-label" for="equipamentoOrdem">Ordem</label>
                        <input class="input" id="equipamentoOrdem" name="ordem" type="number" min="0" step="1" value="0" />
                    </div>

                    <div class="field">
                        <label class="field-label" for="equipamentoAtivo">Status</label>
                        <select class="select" id="equipamentoAtivo" name="ativo">
                            <option value="1">Ativo</option>
                            <option value="0">Inativo</option>
                        </select>
                    </div>
                </div>

                <fieldset class="ex-fieldset">
                    <legend class="ex-fieldset-legend">Grupos musculares vinculados</legend>
                    <p class="field-hint">Selecione os grupos que usam este equipamento.</p>
                    <div class="ex-check-grid">
                        <?php if ($grupos === []): ?>
                            <p class="ex-empty ex-empty--inline">Nenhum grupo muscular cadastrado.</p>
                        <?php else: ?>
                            <?php foreach ($grupos as $grupo): ?>
                                <?php $gid = (int) ($grupo['id'] ?? 0); ?>
                                <label class="ex-check-item" for="equipGrupo<?= $gid ?>">
                                    <input type="checkbox" id="equipGrupo<?= $gid ?>" name="grupos_musculares[]" value="<?= $gid ?>" />
                                    <span><?= exE($grupo['nome'] ?? '') ?></span>
                                </label>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </fieldset>
            </div>

            <div class="modal-foot">
                <button class="btn btn-ghost" type="button" data-modal-close>Cancelar</button>
                <button class="btn btn-primary" type="submit" data-ex-salvar-equipamento>
                    <i class="fa fa-check" aria-hidden="true"></i>
                    Salvar equipamento
                </button>
            </div>
        </form>
    </div>
</div>
