<?php
require_once __DIR__ . '/../../../configuracao/conexao.php';

if (!function_exists('trE')) {
    function trE($valor): string
    {
        return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
    }
}
?>
<div class="modal-backdrop" id="modalNovaRotina" aria-hidden="true">
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="modalNovaRotinaTitulo">
        <div class="modal-head">
            <div>
                <span class="modal-kicker">Treinos</span>
                <h2 id="modalNovaRotinaTitulo">Nova rotina</h2>
            </div>
            <button class="modal-close" type="button" data-modal-close aria-label="Fechar">
                <i class="fa fa-times" aria-hidden="true"></i>
            </button>
        </div>

        <form id="formRotina" autocomplete="off">
            <div class="modal-body">
                <input type="hidden" name="id" id="rotinaId" value="" />

                <div class="form-grid">
                    <div class="field field--full">
                        <label class="field-label" for="rotinaNome">Nome da rotina</label>
                        <input class="input" id="rotinaNome" name="nome" type="text" maxlength="100" required placeholder="Ex.: Treino A — Superior" />
                    </div>

                    <div class="field field--full">
                        <label class="field-label" for="rotinaDescricao">Descrição</label>
                        <textarea class="textarea" id="rotinaDescricao" name="descricao" rows="3" maxlength="255" placeholder="Objetivo, observações ou divisão da rotina (opcional)"></textarea>
                    </div>
                </div>
            </div>

            <div class="modal-foot">
                <button class="btn btn-ghost" type="button" data-modal-close>Cancelar</button>
                <button class="btn btn-primary" type="submit">
                    <i class="fa fa-check" aria-hidden="true"></i>
                    Salvar rotina
                </button>
            </div>
        </form>
    </div>
</div>
