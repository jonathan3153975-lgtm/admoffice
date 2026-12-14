<?php
require_once __DIR__ . '/../../configuracao/conexao.php';
require_once __DIR__ . '/../../model/treino_catalogo.php';
require_once __DIR__ . '/../../model/treino_rotina.php';

if (!function_exists('trE')) {
    function trE($valor): string
    {
        return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
    }
}

$csrf = csrfToken();
encerrarSessaoLeitura();

$rotinas = [];
$exerciciosCatalogo = [];
$grupos = [];
$equipamentos = [];
$erroBanco = null;

try {
    $rotinas = treinoRotinaListar();
    $exerciciosCatalogo = treinoExercicioListar(['ativo' => 1]);
    $grupos = treinoGrupoListar(true);
    $equipamentos = treinoEquipamentoListar(true);
} catch (Throwable $e) {
    error_log('[MinhasRotinas] ' . $e->getMessage());
    $erroBanco = 'Cadastre as tabelas do módulo de treinos para carregar rotinas e exercícios. ' .
        'Enquanto isso, a tela permanece disponível para conferência visual.';
}

$totalRotinas = count($rotinas);
$totalCatalogo = count($exerciciosCatalogo);
?>
<section
    class="module-view minhas-rotinas"
    data-module-view="minhas-rotinas"
    data-tr-csrf="<?= trE($csrf) ?>"
>
    <div class="page-head">
        <div>
            <span class="eyebrow">Treinos</span>
            <h1>Minhas rotinas</h1>
            <p class="page-sub">Monte rotinas, organize séries e registre a execução do treino.</p>
        </div>
        <button class="btn btn-primary" type="button" data-tr-nova-rotina data-modal-open="#modalNovaRotina">
            <i class="fa fa-plus" aria-hidden="true"></i>
            Nova rotina
        </button>
    </div>

    <?php if ($erroBanco !== null): ?>
        <div class="tr-alert" role="status" aria-live="polite">
            <i class="fa fa-info-circle" aria-hidden="true"></i>
            <span><?= trE($erroBanco) ?></span>
        </div>
    <?php endif; ?>

    <div class="tr-tabs" role="tablist" aria-label="Seções de treinamentos">
        <button class="tr-tab is-active" type="button" role="tab" id="tr-tab-rotinas" aria-selected="true" aria-controls="tr-panel-rotinas" data-tr-tab="rotinas">
            <i class="fa fa-calendar-check-o" aria-hidden="true"></i>
            Rotinas
        </button>
        <button class="tr-tab" type="button" role="tab" id="tr-tab-montagem" aria-selected="false" aria-controls="tr-panel-montagem" data-tr-tab="montagem" tabindex="-1">
            <i class="fa fa-sliders" aria-hidden="true"></i>
            Montar rotina
        </button>
        <button class="tr-tab" type="button" role="tab" id="tr-tab-execucao" aria-selected="false" aria-controls="tr-panel-execucao" data-tr-tab="execucao" tabindex="-1">
            <i class="fa fa-play-circle" aria-hidden="true"></i>
            Executar
        </button>
    </div>

    <div class="tr-panel is-active" id="tr-panel-rotinas" role="tabpanel" aria-labelledby="tr-tab-rotinas" data-tr-panel="rotinas">
        <div class="panel">
            <div class="panel-head">
                <div>
                    <h2>Rotinas cadastradas</h2>
                    <p class="panel-sub">Selecione uma rotina para editar, montar ou executar.</p>
                </div>
                <span class="tr-count" aria-live="polite"><?= $totalRotinas ?> <?= $totalRotinas === 1 ? 'rotina' : 'rotinas' ?></span>
            </div>

            <div class="tr-routine-list" data-tr-rotina-lista>
                <?php if ($rotinas === []): ?>
                    <div class="tr-empty-state" data-tr-rotinas-empty>
                        <i class="fa fa-clipboard" aria-hidden="true"></i>
                        <p>Nenhuma rotina cadastrada ainda.</p>
                        <button class="btn btn-ghost btn-sm" type="button" data-tr-nova-rotina data-modal-open="#modalNovaRotina">Criar primeira rotina</button>
                    </div>
                <?php else: ?>
                    <?php foreach ($rotinas as $rotina): ?>
                        <?php
                            $rotinaId = (int) ($rotina['id'] ?? 0);
                            $nome = (string) ($rotina['nome'] ?? '');
                            $descricao = (string) ($rotina['descricao'] ?? '');
                            $totalEx = (int) ($rotina['total_exercicios'] ?? 0);
                            $ativo = (int) ($rotina['ativo'] ?? 1) === 1;
                            $payload = json_encode($rotina, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
                        ?>
                        <article class="tr-routine-card" data-tr-rotina="<?= $rotinaId ?>">
                            <button class="tr-routine-select" type="button" data-tr-rotina-selecionar data-id="<?= $rotinaId ?>" aria-label="Selecionar rotina <?= trE($nome) ?>">
                                <span class="tr-routine-main">
                                    <span class="tr-routine-name"><?= trE($nome) ?></span>
                                    <span class="tr-routine-meta">
                                        <span><?= $totalEx ?> <?= $totalEx === 1 ? 'exercício' : 'exercícios' ?></span>
                                        <span class="tr-dot" aria-hidden="true"></span>
                                        <span class="badge <?= $ativo ? 'badge--success' : 'badge--neutral' ?>"><?= $ativo ? 'Ativa' : 'Inativa' ?></span>
                                    </span>
                                    <?php if ($descricao !== ''): ?>
                                        <span class="tr-routine-desc"><?= trE($descricao) ?></span>
                                    <?php endif; ?>
                                </span>
                            </button>
                            <div class="tr-routine-actions">
                                <button class="btn-icon" type="button" data-tr-editar-rotina data-id="<?= $rotinaId ?>" data-rotina="<?= trE((string) $payload) ?>" aria-label="Editar rotina <?= trE($nome) ?>">
                                    <i class="fa fa-pencil" aria-hidden="true"></i>
                                </button>
                                <button class="btn-icon" type="button" data-tr-excluir-rotina data-id="<?= $rotinaId ?>" data-nome="<?= trE($nome) ?>" aria-label="Excluir rotina <?= trE($nome) ?>">
                                    <i class="fa fa-trash-o" aria-hidden="true"></i>
                                </button>
                            </div>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="tr-panel" id="tr-panel-montagem" role="tabpanel" aria-labelledby="tr-tab-montagem" data-tr-panel="montagem" hidden>
        <div class="tr-montagem-layout">
            <div class="panel tr-montagem-catalogo">
                <div class="panel-head">
                    <div>
                        <h2>Catálogo de exercícios</h2>
                        <p class="panel-sub">Adicione exercícios à rotina selecionada.</p>
                    </div>
                    <span class="tr-count"><?= $totalCatalogo ?> disponíveis</span>
                </div>

                <div class="toolbar tr-toolbar">
                    <label class="field ex-filter ex-filter--search">
                        <span class="field-label">Buscar</span>
                        <span class="search-field">
                            <i class="fa fa-search" aria-hidden="true"></i>
                            <input class="input" type="search" name="busca" placeholder="Nome do exercício" data-tr-busca autocomplete="off" />
                        </span>
                    </label>
                    <label class="field ex-filter">
                        <span class="field-label">Grupo muscular</span>
                        <select class="select" name="grupo_id" data-tr-filtro-grupo>
                            <option value="">Todos</option>
                            <?php foreach ($grupos as $grupo): ?>
                                <option value="<?= (int) ($grupo['id'] ?? 0) ?>"><?= trE($grupo['nome'] ?? '') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="field ex-filter">
                        <span class="field-label">Equipamento</span>
                        <select class="select" name="equipamento_id" data-tr-filtro-equipamento>
                            <option value="">Todos</option>
                            <?php foreach ($equipamentos as $equipamento): ?>
                                <option value="<?= (int) ($equipamento['id'] ?? 0) ?>"><?= trE($equipamento['nome'] ?? '') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                </div>

                <div class="tr-catalog-list" data-tr-catalogo>
                    <?php if ($exerciciosCatalogo === []): ?>
                        <p class="ex-empty">Nenhum exercício disponível no catálogo.</p>
                    <?php else: ?>
                        <?php foreach ($exerciciosCatalogo as $ex): ?>
                            <?php
                                $exId = (int) ($ex['id'] ?? 0);
                                $exNome = (string) ($ex['nome'] ?? '');
                                $exGrupo = (string) ($ex['grupo_nome'] ?? '');
                                $exEquip = (string) ($ex['equipamento_nome'] ?? '');
                            ?>
                            <div class="tr-catalog-item" data-tr-catalogo-item data-id="<?= $exId ?>" data-grupo-id="<?= (int) ($ex['grupo_muscular_id'] ?? 0) ?>" data-equipamento-id="<?= (int) ($ex['equipamento_id'] ?? 0) ?>" data-nome="<?= trE($exNome) ?>">
                                <div class="tr-catalog-main">
                                    <span class="tr-catalog-name"><?= trE($exNome) ?></span>
                                    <span class="tr-catalog-meta">
                                        <?= trE($exGrupo !== '' ? $exGrupo : 'Sem grupo') ?>
                                        <span class="tr-dot" aria-hidden="true"></span>
                                        <?= trE($exEquip !== '' ? $exEquip : 'Sem equipamento') ?>
                                    </span>
                                </div>
                                <button class="btn btn-ghost btn-sm" type="button" data-tr-adicionar-exercicio data-id="<?= $exId ?>" aria-label="Adicionar <?= trE($exNome) ?> à rotina">
                                    <i class="fa fa-plus" aria-hidden="true"></i>
                                    Adicionar
                                </button>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <div class="tr-montagem-side">
                <div class="panel">
                    <div class="panel-head">
                        <div>
                            <h2>Exercícios da rotina</h2>
                            <p class="panel-sub" data-tr-rotina-atual-label>Nenhuma rotina selecionada.</p>
                        </div>
                    </div>
                    <div class="tr-exercise-list" data-tr-exercicios>
                        <p class="ex-empty" data-tr-exercicios-empty>Selecione uma rotina e adicione exercícios pelo catálogo.</p>
                        <article class="tr-exercise-card" data-tr-rotina-exercicio data-rotina-exercicio-id="0" data-tr-template hidden>
                            <div class="tr-exercise-head">
                                <div>
                                    <p class="tr-exercise-name">Exercício da rotina</p>
                                    <p class="tr-exercise-meta">Séries planejadas aparecerão aqui.</p>
                                </div>
                                <div class="tr-exercise-actions">
                                    <button class="btn-icon" type="button" data-tr-remover-exercicio aria-label="Remover exercício da rotina">
                                        <i class="fa fa-times" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="tr-series-wrap">
                                <div class="tr-series-head">
                                    <p class="tr-series-title">Séries</p>
                                    <button class="btn btn-ghost btn-sm" type="button" data-tr-adicionar-serie data-modal-open="#modalSerie">
                                        <i class="fa fa-plus" aria-hidden="true"></i>
                                        Adicionar série
                                    </button>
                                </div>
                                <div class="tr-series-list" data-tr-series-lista>
                                    <div class="tr-serie-row" data-tr-serie>
                                        <div class="tr-serie-main">
                                            <span class="tr-serie-num">1</span>
                                            <span class="tr-serie-tipo">Normal</span>
                                            <span class="tr-serie-detail">Defina carga, repetições, tempo, distância e descanso.</span>
                                        </div>
                                        <div class="tr-serie-actions">
                                            <button class="btn-icon" type="button" data-tr-editar-serie aria-label="Editar série">
                                                <i class="fa fa-pencil" aria-hidden="true"></i>
                                            </button>
                                            <button class="btn-icon" type="button" data-tr-remover-serie aria-label="Remover série">
                                                <i class="fa fa-trash-o" aria-hidden="true"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </article>
                    </div>
                </div>

                <div class="panel">
                    <div class="panel-head">
                        <div>
                            <h2>Prévia muscular</h2>
                            <p class="panel-sub">Distribuição dos músculos na rotina (somente leitura).</p>
                        </div>
                    </div>
                    <div class="panel-body">
                        <div class="ex-body-map tr-body-map" data-tr-body-map aria-label="Prévia muscular da rotina">
                            <div class="ex-map-empty">
                                <i class="fa fa-male" aria-hidden="true"></i>
                                <p>A prévia será atualizada quando a rotina tiver exercícios.</p>
                            </div>
                        </div>
                        <div class="ex-map-legend" aria-label="Legenda de intensidade">
                            <span class="ex-legend-label">Intensidade</span>
                            <span class="ex-legend-bar" aria-hidden="true"></span>
                            <span class="ex-legend-scale"><span>0</span><span>10</span></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="tr-panel" id="tr-panel-execucao" role="tabpanel" aria-labelledby="tr-tab-execucao" data-tr-panel="execucao" hidden>
        <div class="panel">
            <div class="panel-head">
                <div>
                    <h2>Executar treino</h2>
                    <p class="panel-sub" data-tr-execucao-rotina-label>Selecione uma rotina para iniciar a sessão.</p>
                </div>
                <div class="tr-session-actions">
                    <button class="btn btn-primary" type="button" data-tr-iniciar-sessao>
                        <i class="fa fa-play" aria-hidden="true"></i>
                        Iniciar sessão
                    </button>
                    <button class="btn btn-ghost" type="button" data-tr-finalizar-sessao disabled>
                        <i class="fa fa-flag-checkered" aria-hidden="true"></i>
                        Finalizar sessão
                    </button>
                </div>
            </div>

            <div class="tr-session-status" aria-live="polite">
                <span class="tr-status-pill" data-tr-sessao-status>
                    <i class="fa fa-circle-o" aria-hidden="true"></i>
                    Nenhuma sessão ativa
                </span>
            </div>

            <div class="tr-session-exercises" data-tr-sessao-exercicios>
                <article class="tr-exec-card" data-tr-sessao-exercicio data-exercicio-id="0">
                    <div class="tr-exec-head">
                        <div>
                            <h3 class="tr-exec-name">Exercício da rotina</h3>
                            <p class="tr-exec-meta">As séries serão carregadas ao iniciar a sessão.</p>
                        </div>
                    </div>
                    <div class="tr-exec-series">
                        <div class="tr-exec-serie" data-tr-sessao-serie>
                            <label class="tr-exec-check" for="trExecConcluida0">
                                <input id="trExecConcluida0" type="checkbox" name="concluida" value="1" />
                                <span>Concluída</span>
                            </label>
                            <div class="tr-exec-fields">
                                <input type="hidden" name="sessao_exercicio_id" value="" />
                                <input type="hidden" name="numero" value="1" />
                                <label class="field">
                                    <span class="field-label">Tipo</span>
                                    <select class="select" name="tipo">
                                        <option value="normal">Normal</option>
                                        <option value="aquecimento">Aquecimento</option>
                                        <option value="ate_falha">Até a falha</option>
                                        <option value="drop_set">Drop set</option>
                                    </select>
                                </label>
                                <label class="field">
                                    <span class="field-label">Carga (kg)</span>
                                    <input class="input" type="number" name="carga" min="0" step="0.5" inputmode="decimal" placeholder="0" />
                                </label>
                                <label class="field">
                                    <span class="field-label">Repetições</span>
                                    <input class="input" type="number" name="repeticoes" min="0" step="1" inputmode="numeric" placeholder="0" />
                                </label>
                                <label class="field">
                                    <span class="field-label">Tempo (s)</span>
                                    <input class="input" type="number" name="tempo_segundos" min="0" step="1" inputmode="numeric" placeholder="0" />
                                </label>
                                <label class="field">
                                    <span class="field-label">Distância (m)</span>
                                    <input class="input" type="number" name="distancia_m" min="0" step="1" inputmode="numeric" placeholder="0" />
                                </label>
                                <label class="field">
                                    <span class="field-label">Descanso (s)</span>
                                    <input class="input" type="number" name="descanso_segundos" min="0" step="1" inputmode="numeric" placeholder="0" />
                                </label>
                            </div>
                            <div class="tr-exec-serie-actions">
                                <button class="btn btn-primary btn-sm" type="button" data-tr-registrar-serie>
                                    <i class="fa fa-check" aria-hidden="true"></i>
                                    Registrar
                                </button>
                            </div>
                        </div>
                    </div>
                </article>
            </div>
        </div>
    </div>
</section>
