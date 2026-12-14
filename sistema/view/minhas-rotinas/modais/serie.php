<?php
if (!function_exists('trE')) {
    function trE($valor): string
    {
        return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
    }
}
?>
<div class="modal-backdrop" id="modalSerie" aria-hidden="true">
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="modalSerieTitulo">
        <div class="modal-head">
            <div>
                <span class="modal-kicker">Montagem da rotina</span>
                <h2 id="modalSerieTitulo">Série</h2>
            </div>
            <button class="modal-close" type="button" data-modal-close aria-label="Fechar">
                <i class="fa fa-times" aria-hidden="true"></i>
            </button>
        </div>

        <form id="formSerie" autocomplete="off">
            <div class="modal-body">
                <input type="hidden" name="id" id="serieId" value="" />
                <input type="hidden" name="rotina_exercicio_id" id="serieRotinaExercicioId" value="" />

                <p class="tr-serie-context" data-tr-serie-contexto>
                    Defina os parâmetros da série planejada.
                </p>

                <div class="form-grid">
                    <div class="field">
                        <label class="field-label" for="serieNumero">Número da série</label>
                        <input class="input" id="serieNumero" name="numero" type="number" min="1" step="1" value="1" required />
                    </div>

                    <div class="field">
                        <label class="field-label" for="serieTipo">Tipo</label>
                        <select class="select" id="serieTipo" name="tipo">
                            <option value="normal">Normal</option>
                            <option value="aquecimento">Aquecimento</option>
                            <option value="ate_falha">Até a falha</option>
                            <option value="drop_set">Drop set</option>
                        </select>
                    </div>

                    <div class="field">
                        <label class="field-label" for="serieCarga">Carga (kg)</label>
                        <input class="input" id="serieCarga" name="carga" type="number" min="0" step="0.5" inputmode="decimal" placeholder="Ex.: 20" />
                    </div>

                    <div class="field">
                        <label class="field-label" for="serieRepeticoes">Repetições</label>
                        <input class="input" id="serieRepeticoes" name="repeticoes" type="number" min="0" step="1" inputmode="numeric" placeholder="Ex.: 12" />
                    </div>

                    <div class="field">
                        <label class="field-label" for="serieTempo">Tempo (segundos)</label>
                        <input class="input" id="serieTempo" name="tempo_segundos" type="number" min="0" step="1" inputmode="numeric" placeholder="Ex.: 45" />
                    </div>

                    <div class="field">
                        <label class="field-label" for="serieDistancia">Distância (metros)</label>
                        <input class="input" id="serieDistancia" name="distancia_m" type="number" min="0" step="1" inputmode="numeric" placeholder="Ex.: 500" />
                    </div>

                    <div class="field">
                        <label class="field-label" for="serieDescanso">Descanso (segundos)</label>
                        <input class="input" id="serieDescanso" name="descanso_segundos" type="number" min="0" step="1" inputmode="numeric" placeholder="Ex.: 60" />
                    </div>
                </div>

                <p class="field-hint tr-serie-hint">Preencha apenas os campos que fazem sentido para o exercício.</p>
            </div>

            <div class="modal-foot">
                <button class="btn btn-ghost" type="button" data-modal-close>Cancelar</button>
                <button class="btn btn-primary" type="submit">
                    <i class="fa fa-check" aria-hidden="true"></i>
                    Salvar série
                </button>
            </div>
        </form>
    </div>
</div>
