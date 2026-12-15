<?php
if (!function_exists('trE')) {
    function trE($valor): string
    {
        return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
    }
}
?>
<div class="modal-backdrop" id="modalMapaExercicio" aria-hidden="true">
    <div class="modal modal--wide" role="dialog" aria-modal="true" aria-labelledby="modalMapaExercicioTitulo">
        <div class="modal-head">
            <div>
                <span class="modal-kicker">Exercício</span>
                <h2 id="modalMapaExercicioTitulo" data-tr-mapa-exercicio-titulo>Mapa muscular</h2>
            </div>
            <button class="modal-close" type="button" data-modal-close aria-label="Fechar">
                <i class="fa fa-times" aria-hidden="true"></i>
            </button>
        </div>

        <div class="modal-body">
            <div class="tr-mapa-exercicio-grid">
                <div class="tr-mapa-exercicio-col">
                    <h3 class="tr-mapa-exercicio-sub">Frontal</h3>
                    <div class="tr-mapa-exercicio-map" data-tr-mapa-exercicio-front>
                        <div class="tr-mapa-exercicio-empty">Carregando mapa...</div>
                    </div>
                </div>
                <div class="tr-mapa-exercicio-col">
                    <h3 class="tr-mapa-exercicio-sub">Dorsal</h3>
                    <div class="tr-mapa-exercicio-map" data-tr-mapa-exercicio-back>
                        <div class="tr-mapa-exercicio-empty">Carregando mapa...</div>
                    </div>
                </div>
            </div>

            <div class="tr-mapa-exercicio-legend" aria-label="Legenda de intensidade">
                <span class="tr-mapa-exercicio-legend-label">Intensidade</span>
                <span class="tr-mapa-exercicio-legend-bar" aria-hidden="true"></span>
                <span class="tr-mapa-exercicio-legend-scale"><span>0</span><span>10</span></span>
            </div>
            <p class="field-hint tr-mapa-exercicio-vazio" data-tr-mapa-exercicio-vazio hidden>Nenhum músculo vinculado a este exercício.</p>
        </div>

        <div class="modal-foot">
            <button class="btn btn-primary" type="button" data-modal-close>
                <i class="fa fa-check" aria-hidden="true"></i>
                Fechar
            </button>
        </div>
    </div>
</div>