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
$equipamentos = [];
$musculos = [];
$erroModal = null;

try {
    $grupos = treinoGrupoListar(false);
    $equipamentos = treinoEquipamentoListar(false);
    $musculos = treinoMusculoListar(true);
} catch (Throwable $e) {
    error_log('[Exercicios][Modal] ' . $e->getMessage());
    $erroModal = 'Não foi possível carregar as opções do formulário. Cadastre as tabelas do módulo de treinos.';
}

$musculosFront = [];
$musculosBack = [];
foreach ($musculos as $musculo) {
    $vista = (string) ($musculo['vista'] ?? 'front');
    if ($vista === 'back') {
        $musculosBack[] = $musculo;
    } else {
        $musculosFront[] = $musculo;
    }
}
?>
<div class="modal-backdrop" id="modalNovoExercicio" aria-hidden="true">
    <div class="modal modal--wide" role="dialog" aria-modal="true" aria-labelledby="modalNovoExercicioTitulo">
        <div class="modal-head">
            <div>
                <span class="modal-kicker">Configurações</span>
                <h2 id="modalNovoExercicioTitulo" data-ex-form-title>Novo exercício</h2>
            </div>
            <button class="modal-close" type="button" data-modal-close aria-label="Fechar">
                <i class="fa fa-times" aria-hidden="true"></i>
            </button>
        </div>

        <form id="formExercicio" autocomplete="off">
            <div class="modal-body">
                <?php if ($erroModal !== null): ?>
                    <div class="ex-alert ex-alert--inline" role="status">
                        <i class="fa fa-info-circle" aria-hidden="true"></i>
                        <span><?= exE($erroModal) ?></span>
                    </div>
                <?php endif; ?>

                <input type="hidden" name="id" id="exercicioId" value="" />

                <div class="form-grid">
                    <div class="field field--full">
                        <label class="field-label" for="exercicioNome">Nome do exercício</label>
                        <input class="input" id="exercicioNome" name="nome" type="text" maxlength="120" required placeholder="Ex.: Supino reto" />
                    </div>

                    <div class="field">
                        <label class="field-label" for="exercicioGrupo">Grupo muscular</label>
                        <select class="select" id="exercicioGrupo" name="grupo_muscular_id">
                            <option value="">Selecione</option>
                            <?php foreach ($grupos as $grupo): ?>
                                <option value="<?= (int) ($grupo['id'] ?? 0) ?>"><?= exE($grupo['nome'] ?? '') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="field">
                        <label class="field-label" for="exercicioEquipamento">Equipamento</label>
                        <select class="select" id="exercicioEquipamento" name="equipamento_id">
                            <option value="">Selecione</option>
                            <?php foreach ($equipamentos as $equipamento): ?>
                                <option value="<?= (int) ($equipamento['id'] ?? 0) ?>"><?= exE($equipamento['nome'] ?? '') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <fieldset class="ex-fieldset">
                    <legend class="ex-fieldset-legend">Características registradas</legend>
                    <p class="field-hint">Marque o que será acompanhado neste exercício.</p>
                    <div class="ex-switch-grid">
                        <label class="ex-switch-item" for="exercicioCarga">
                            <span class="ex-switch-label">Carga</span>
                            <span class="switch">
                                <input id="exercicioCarga" name="carga" type="checkbox" value="1" />
                                <span class="switch-track" aria-hidden="true"></span>
                            </span>
                        </label>
                        <label class="ex-switch-item" for="exercicioRepeticoes">
                            <span class="ex-switch-label">Repetições</span>
                            <span class="switch">
                                <input id="exercicioRepeticoes" name="repeticoes" type="checkbox" value="1" checked />
                                <span class="switch-track" aria-hidden="true"></span>
                            </span>
                        </label>
                        <label class="ex-switch-item" for="exercicioTempo">
                            <span class="ex-switch-label">Tempo</span>
                            <span class="switch">
                                <input id="exercicioTempo" name="tempo" type="checkbox" value="1" />
                                <span class="switch-track" aria-hidden="true"></span>
                            </span>
                        </label>
                        <label class="ex-switch-item" for="exercicioDistancia">
                            <span class="ex-switch-label">Distância</span>
                            <span class="switch">
                                <input id="exercicioDistancia" name="distancia" type="checkbox" value="1" />
                                <span class="switch-track" aria-hidden="true"></span>
                            </span>
                        </label>
                        <label class="ex-switch-item" for="exercicioSeries">
                            <span class="ex-switch-label">Séries</span>
                            <span class="switch">
                                <input id="exercicioSeries" name="series" type="checkbox" value="1" checked />
                                <span class="switch-track" aria-hidden="true"></span>
                            </span>
                        </label>
                    </div>
                </fieldset>

                <div class="ex-muscle-layout">
                    <div class="ex-muscle-map-col">
                        <div class="ex-map-head">
                            <div>
                                <h3 class="ex-subtitle">Mapa muscular</h3>
                                <p class="field-hint">Prévia visual dos músculos selecionados.</p>
                            </div>
                            <div class="ex-segmented" role="group" aria-label="Vista do corpo">
                                <button class="ex-seg-btn is-active" type="button" data-ex-body-view="front" aria-pressed="true">Frente</button>
                                <button class="ex-seg-btn" type="button" data-ex-body-view="back" aria-pressed="false">Costas</button>
                            </div>
                        </div>

                        <div class="ex-body-map" data-ex-body-map aria-label="Mapa corporal interativo">
                            <div class="ex-map-empty">
                                <i class="fa fa-male" aria-hidden="true"></i>
                                <p>O mapa será carregado pelo módulo de JavaScript.</p>
                            </div>
                        </div>

                        <div class="ex-map-legend" aria-label="Legenda de intensidade">
                            <span class="ex-legend-label">Intensidade</span>
                            <span class="ex-legend-bar" aria-hidden="true"></span>
                            <span class="ex-legend-scale">
                                <span>0</span><span>10</span>
                            </span>
                        </div>
                    </div>

                    <div class="ex-muscle-pick-col">
                        <div class="ex-map-head">
                            <div>
                                <h3 class="ex-subtitle">Músculos trabalhados</h3>
                                <p class="field-hint">Selecione o papel e ajuste a intensidade (0 a 10).</p>
                            </div>
                        </div>

                        <div class="ex-role-toggle" role="group" aria-label="Papel ao marcar músculo">
                            <span class="field-label">Papel ao marcar</span>
                            <div class="ex-segmented">
                                <button class="ex-seg-btn is-active" type="button" data-ex-musculo-papel="primario" aria-pressed="true">Primário</button>
                                <button class="ex-seg-btn" type="button" data-ex-musculo-papel="secundario" aria-pressed="false">Secundário</button>
                            </div>
                        </div>

                        <div class="ex-muscle-list" data-ex-musculos-lista>
                            <?php if ($musculos === []): ?>
                                <p class="ex-empty ex-empty--inline">Nenhum músculo disponível. Cadastre as tabelas do módulo.</p>
                            <?php else: ?>
                                <div class="ex-muscle-group" data-ex-muscle-group="front">
                                    <p class="ex-muscle-group-title">Frente</p>
                                    <?php foreach ($musculosFront as $musculo): ?>
                                        <?php $mid = (int) ($musculo['id'] ?? 0); ?>
                                        <div class="ex-muscle-item" data-musculo-id="<?= $mid ?>" data-vista="front">
                                            <label class="ex-muscle-check">
                                                <input
                                                    type="checkbox"
                                                    name="musculos_primarios[]"
                                                    value="<?= $mid ?>"
                                                    data-codigo="<?= exE($musculo['codigo'] ?? '') ?>"
                                                    data-vista="front"
                                                />
                                                <span class="ex-muscle-name"><?= exE($musculo['nome'] ?? '') ?></span>
                                            </label>
                                            <label class="ex-muscle-intensity">
                                                <span class="sr-only">Intensidade para <?= exE($musculo['nome'] ?? '') ?></span>
                                                <input
                                                    class="input ex-intensity-input"
                                                    type="number"
                                                    name="intensidades[<?= $mid ?>]"
                                                    data-ex-intensidade="<?= $mid ?>"
                                                    min="0"
                                                    max="10"
                                                    step="1"
                                                    value="0"
                                                    inputmode="numeric"
                                                />
                                            </label>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <div class="ex-muscle-group" data-ex-muscle-group="back">
                                    <p class="ex-muscle-group-title">Costas</p>
                                    <?php foreach ($musculosBack as $musculo): ?>
                                        <?php $mid = (int) ($musculo['id'] ?? 0); ?>
                                        <div class="ex-muscle-item" data-musculo-id="<?= $mid ?>" data-vista="back">
                                            <label class="ex-muscle-check">
                                                <input
                                                    type="checkbox"
                                                    name="musculos_primarios[]"
                                                    value="<?= $mid ?>"
                                                    data-codigo="<?= exE($musculo['codigo'] ?? '') ?>"
                                                    data-vista="back"
                                                />
                                                <span class="ex-muscle-name"><?= exE($musculo['nome'] ?? '') ?></span>
                                            </label>
                                            <label class="ex-muscle-intensity">
                                                <span class="sr-only">Intensidade para <?= exE($musculo['nome'] ?? '') ?></span>
                                                <input
                                                    class="input ex-intensity-input"
                                                    type="number"
                                                    name="intensidades[<?= $mid ?>]"
                                                    data-ex-intensidade="<?= $mid ?>"
                                                    min="0"
                                                    max="10"
                                                    step="1"
                                                    value="0"
                                                    inputmode="numeric"
                                                />
                                            </label>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        <p class="field-hint ex-muscle-hint">
                            <i class="fa fa-info-circle" aria-hidden="true"></i>
                            O papel (primário/secundário) é aplicado pelo JavaScript ao marcar. A intensidade alimenta o mapa.
                        </p>
                        <input type="hidden" name="musculos_secundarios[]" value="" disabled data-ex-musculo-secundario-template aria-hidden="true" />
                    </div>
                </div>
            </div>

            <div class="modal-foot">
                <button class="btn btn-ghost" type="button" data-modal-close>Cancelar</button>
                <button class="btn btn-primary" type="submit" data-ex-submit>
                    <i class="fa fa-check" aria-hidden="true"></i>
                    <span data-ex-submit-label>Salvar exercício</span>
                </button>
            </div>
        </form>
    </div>
</div>
