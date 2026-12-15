<?php
if (!function_exists('trE')) {
    function trE($valor): string
    {
        return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
    }
}
?>
<div class="modal-backdrop" id="modalDetalhesTreino" aria-hidden="true">
    <div class="modal modal--wide" role="dialog" aria-modal="true" aria-labelledby="modalDetalhesTreinoTitulo">
        <div class="modal-head">
            <div>
                <span class="modal-kicker">Histórico</span>
                <h2 id="modalDetalhesTreinoTitulo">Detalhes do treino</h2>
            </div>
            <button class="modal-close" type="button" data-modal-close aria-label="Fechar">
                <i class="fa fa-times" aria-hidden="true"></i>
            </button>
        </div>

        <div class="modal-body">
            <div class="tr-history-detail" data-tr-historico-detalhes-conteudo>
                <p class="ex-empty ex-empty--inline">Carregando...</p>
            </div>
        </div>

        <div class="modal-foot">
            <button class="btn btn-primary" type="button" data-modal-close>
                <i class="fa fa-check" aria-hidden="true"></i>
                Fechar
            </button>
        </div>
    </div>
</div>