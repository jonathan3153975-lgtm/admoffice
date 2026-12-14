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

                <div class="tr-form-block">
                    <div class="tr-form-block-head">
                        <span class="field-label">Exercícios da rotina</span>
                        <span class="field-hint">A ordem e os itens são gerenciados na aba "Montar rotina".</span>
                    </div>
                    <div class="tr-selected-exercises" data-tr-rotina-exercicios>
                        <p class="ex-empty ex-empty--inline" data-tr-rotina-exercicios-empty>Nenhum exercício vinculado ainda.</p>
                    </div>
                    <input type="hidden" name="exercicios[]" value="" disabled data-tr-exercicio-template aria-hidden="true" />

                    <div class="field field--full">
                        <span class="field-label">Selecionar exercícios do catálogo</span>
                        <div class="tr-opt-exercicios" data-tr-rotina-exercicios-opcoes></div>
                        <p class="field-hint">Os itens marcados serão vinculados à rotina. Você também pode adicionar ou remover exercícios na aba "Montar rotina".</p>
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
