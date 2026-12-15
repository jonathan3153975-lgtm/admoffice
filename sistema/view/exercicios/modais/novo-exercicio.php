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
$erroModal = null;

try {
    $grupos = treinoGrupoListar(false);
    $equipamentos = treinoEquipamentoListar(false);
} catch (Throwable $e) {
    error_log('[Exercicios][Modal] ' . $e->getMessage());
    $erroModal = 'Não foi possível carregar as opções do formulário. Cadastre as tabelas do módulo de treinos.';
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
                <input type="hidden" name="usa_grupos" value="1" />

                <div class="ex-form-tabs" role="tablist" aria-label="Etapas do cadastro de exercício">
                    <button class="ex-form-tab is-active" type="button" role="tab" id="ex-form-tab-basico" aria-selected="true" aria-controls="ex-form-panel-basico" data-ex-form-tab="basico">
                        <span class="ex-form-tab-step">1</span>
                        Básico
                    </button>
                    <button class="ex-form-tab" type="button" role="tab" id="ex-form-tab-grupos" aria-selected="false" aria-controls="ex-form-panel-grupos" data-ex-form-tab="grupos" tabindex="-1">
                        <span class="ex-form-tab-step">2</span>
                        Músculos trabalhados
                    </button>
                    <button class="ex-form-tab" type="button" role="tab" id="ex-form-tab-mapa" aria-selected="false" aria-controls="ex-form-panel-mapa" data-ex-form-tab="mapa" tabindex="-1">
                        <span class="ex-form-tab-step">3</span>
                        Mapa muscular e intensidade
                    </button>
                </div>

                <div class="ex-form-panel is-active" id="ex-form-panel-basico" role="tabpanel" aria-labelledby="ex-form-tab-basico" data-ex-form-panel="basico">
                    <div class="form-grid">
                        <div class="field field--full">
                            <label class="field-label" for="exercicioNome">Nome do exercício</label>
                            <input class="input" id="exercicioNome" name="nome" type="text" maxlength="120" required placeholder="Ex.: Supino reto" />
                        </div>

                        <div class="field">
                            <label class="field-label" for="exercicioGrupo">Grupo muscular principal</label>
                            <select class="select" id="exercicioGrupo" name="grupo_muscular_id">
                                <option value="">Selecione</option>
                                <?php foreach ($grupos as $grupo): ?>
                                    <option value="<?= (int) ($grupo['id'] ?? 0) ?>"><?= exE($grupo['nome'] ?? '') ?></option>
                                <?php endforeach; ?>
                            </select>
                            <p class="field-hint">Usado como classificação principal do exercício. Você pode marcar outros grupos na aba <strong>Músculos trabalhados</strong>.</p>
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
                        <div class="ex-switch-grid ex-char-grid">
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
                            <label class="ex-switch-item ex-char-item--full" for="exercicioSeries">
                                <span class="ex-switch-label">Séries</span>
                                <span class="switch">
                                    <input id="exercicioSeries" name="series" type="checkbox" value="1" checked />
                                    <span class="switch-track" aria-hidden="true"></span>
                                </span>
                            </label>
                        </div>
                    </fieldset>
                </div>

                <div class="ex-form-panel" id="ex-form-panel-grupos" role="tabpanel" aria-labelledby="ex-form-tab-grupos" data-ex-form-panel="grupos" hidden>
                    <p class="field-hint">Selecione os grupos musculares trabalhados neste exercício e diferencie entre primário e secundário. Um grupo não pode estar nos dois papéis.</p>

                    <div class="ex-group-role-layout">
                        <fieldset class="ex-group-role-col">
                            <legend class="ex-fieldset-legend">Grupos primários</legend>
                            <div class="ex-check-grid ex-group-role-grid" data-ex-grupos-primarios>
                                <?php if ($grupos === []): ?>
                                    <p class="ex-empty ex-empty--inline">Nenhum grupo muscular cadastrado.</p>
                                <?php else: ?>
                                    <?php foreach ($grupos as $grupo): ?>
                                        <?php $gid = (int) ($grupo['id'] ?? 0); ?>
                                        <label class="ex-check-item" for="exGrupoPrim<?= $gid ?>">
                                            <input type="checkbox" id="exGrupoPrim<?= $gid ?>" name="grupos_primarios[]" value="<?= $gid ?>" data-ex-grupo-primario="<?= $gid ?>" />
                                            <span><?= exE($grupo['nome'] ?? '') ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </fieldset>

                        <fieldset class="ex-group-role-col">
                            <legend class="ex-fieldset-legend">Grupos secundários</legend>
                            <div class="ex-check-grid ex-group-role-grid" data-ex-grupos-secundarios>
                                <?php if ($grupos === []): ?>
                                    <p class="ex-empty ex-empty--inline">Nenhum grupo muscular cadastrado.</p>
                                <?php else: ?>
                                    <?php foreach ($grupos as $grupo): ?>
                                        <?php $gid = (int) ($grupo['id'] ?? 0); ?>
                                        <label class="ex-check-item" for="exGrupoSec<?= $gid ?>">
                                            <input type="checkbox" id="exGrupoSec<?= $gid ?>" name="grupos_secundarios[]" value="<?= $gid ?>" data-ex-grupo-secundario="<?= $gid ?>" />
                                            <span><?= exE($grupo['nome'] ?? '') ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </fieldset>
                    </div>
                </div>

                <div class="ex-form-panel" id="ex-form-panel-mapa" role="tabpanel" aria-labelledby="ex-form-tab-mapa" data-ex-form-panel="mapa" hidden>
                    <div class="ex-muscle-layout">
                        <div class="ex-muscle-map-col">
                            <div class="ex-map-head">
                                <div>
                                    <h3 class="ex-subtitle">Mapa muscular</h3>
                                    <p class="field-hint">Prévia visual dos músculos dos grupos selecionados.</p>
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
                                    <h3 class="ex-subtitle">Intensidade por músculo</h3>
                                    <p class="field-hint">Os músculos abaixo seguem os grupos selecionados na aba <strong>Músculos trabalhados</strong>. Ajuste a intensidade de 0 a 10.</p>
                                </div>
                            </div>

                            <div class="ex-muscle-list-wrap">
                                <div class="ex-muscle-list" data-ex-musculos-lista>
                                    <p class="ex-empty ex-empty--inline">Selecione grupos musculares na aba <strong>Músculos trabalhados</strong> para definir a intensidade por músculo.</p>
                                </div>
                            </div>
                        </div>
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
