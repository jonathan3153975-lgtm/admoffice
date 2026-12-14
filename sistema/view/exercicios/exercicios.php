<?php
require_once __DIR__ . '/../../configuracao/conexao.php';
require_once __DIR__ . '/../../model/treino_catalogo.php';

if (!function_exists('exE')) {
    function exE($valor): string
    {
        return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
    }
}

$csrf = csrfToken();
encerrarSessaoLeitura();

$grupos = [];
$equipamentos = [];
$musculos = [];
$exercicios = [];
$erroBanco = null;

try {
    $grupos = treinoGrupoListar(false);
    $equipamentos = treinoEquipamentoListar(false);
    $musculos = treinoMusculoListar(true);
    $exercicios = treinoExercicioListar([]);
} catch (Throwable $e) {
    error_log('[Exercicios] ' . $e->getMessage());
    $erroBanco = 'Cadastre as tabelas do módulo de treinos para carregar os exercícios. ' .
        'Enquanto isso, a tela permanece disponível para conferência visual.';
}

$totalExercicios = count($exercicios);
$textoContador = $totalExercicios . ($totalExercicios === 1 ? ' exercício' : ' exercícios');
?>
<section
    class="module-view exercicios"
    data-module-view="exercicios"
    data-ex-csrf="<?= exE($csrf) ?>"
>
    <div class="page-head">
        <div>
            <span class="eyebrow">Treinamentos</span>
            <h1>Configurações</h1>
            <p class="page-sub">Cadastros de exercícios, grupos musculares e equipamentos usados nos treinos.</p>
        </div>
        <button class="btn btn-primary" type="button" data-ex-novo data-modal-open="#modalNovoExercicio">
            <i class="fa fa-plus" aria-hidden="true"></i>
            Novo exercício
        </button>
    </div>

    <?php if ($erroBanco !== null): ?>
        <div class="ex-alert" role="status" aria-live="polite">
            <i class="fa fa-info-circle" aria-hidden="true"></i>
            <span><?= exE($erroBanco) ?></span>
        </div>
    <?php endif; ?>

    <div class="ex-tabs" role="tablist" aria-label="Seções de exercícios">
        <button class="ex-tab is-active" type="button" role="tab" id="ex-tab-exercicios" aria-selected="true" aria-controls="ex-panel-exercicios" data-ex-tab="exercicios">
            <i class="fa fa-list" aria-hidden="true"></i>
            Exercícios
        </button>
        <button class="ex-tab" type="button" role="tab" id="ex-tab-grupos" aria-selected="false" aria-controls="ex-panel-grupos" data-ex-tab="grupos" tabindex="-1">
            <i class="fa fa-object-group" aria-hidden="true"></i>
            Grupos musculares
        </button>
        <button class="ex-tab" type="button" role="tab" id="ex-tab-equipamentos" aria-selected="false" aria-controls="ex-panel-equipamentos" data-ex-tab="equipamentos" tabindex="-1">
            <i class="fa fa-wrench" aria-hidden="true"></i>
            Equipamentos
        </button>
    </div>

    <div class="ex-panel is-active" id="ex-panel-exercicios" role="tabpanel" aria-labelledby="ex-tab-exercicios" data-ex-panel="exercicios">
        <div class="panel">
            <div class="panel-head">
                <div>
                    <h2>Catálogo de exercícios</h2>
                    <p class="panel-sub">Filtre por grupo, equipamento e características do exercício.</p>
                </div>
                <span class="ex-count" data-ex-contador aria-live="polite"><?= exE($textoContador) ?></span>
            </div>

            <div class="toolbar ex-toolbar">
                <label class="field ex-filter ex-filter--search">
                    <span class="field-label">Buscar</span>
                    <span class="search-field">
                        <i class="fa fa-search" aria-hidden="true"></i>
                        <input class="input" type="search" name="busca" placeholder="Nome do exercício" data-ex-busca autocomplete="off" />
                    </span>
                </label>

                <label class="field ex-filter">
                    <span class="field-label">Grupo muscular</span>
                    <select class="select" name="grupo_id" data-ex-filtro-grupo>
                        <option value="">Todos</option>
                        <?php foreach ($grupos as $grupo): ?>
                            <option value="<?= (int) ($grupo['id'] ?? 0) ?>"><?= exE($grupo['nome'] ?? '') ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>

                <label class="field ex-filter">
                    <span class="field-label">Equipamento</span>
                    <select class="select" name="equipamento_id" data-ex-filtro-equipamento>
                        <option value="">Todos</option>
                        <?php foreach ($equipamentos as $equipamento): ?>
                            <option value="<?= (int) ($equipamento['id'] ?? 0) ?>"><?= exE($equipamento['nome'] ?? '') ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>

                <fieldset class="field ex-filter ex-filter--toggle-group">
                    <legend class="field-label">Carga</legend>
                    <div class="ex-toggle-options" role="group" aria-label="Filtro de carga">
                        <label class="ex-toggle" for="filtroCargaCom">
                            <span class="switch">
                                <input id="filtroCargaCom" type="checkbox" name="com_carga" value="1" data-ex-filtro-carga="1" />
                                <span class="switch-track" aria-hidden="true"></span>
                            </span>
                            <span class="ex-toggle-text">Com carga</span>
                        </label>
                        <label class="ex-toggle" for="filtroCargaSem">
                            <span class="switch">
                                <input id="filtroCargaSem" type="checkbox" name="com_carga" value="0" data-ex-filtro-carga="0" />
                                <span class="switch-track" aria-hidden="true"></span>
                            </span>
                            <span class="ex-toggle-text">Sem carga</span>
                        </label>
                    </div>
                </fieldset>

                <fieldset class="field ex-filter ex-filter--toggle-group">
                    <legend class="field-label">Tempo</legend>
                    <div class="ex-toggle-options" role="group" aria-label="Filtro de tempo">
                        <label class="ex-toggle" for="filtroTempoCom">
                            <span class="switch">
                                <input id="filtroTempoCom" type="checkbox" name="com_tempo" value="1" data-ex-filtro-tempo="1" />
                                <span class="switch-track" aria-hidden="true"></span>
                            </span>
                            <span class="ex-toggle-text">Com tempo</span>
                        </label>
                        <label class="ex-toggle" for="filtroTempoSem">
                            <span class="switch">
                                <input id="filtroTempoSem" type="checkbox" name="com_tempo" value="0" data-ex-filtro-tempo="0" />
                                <span class="switch-track" aria-hidden="true"></span>
                            </span>
                            <span class="ex-toggle-text">Sem tempo</span>
                        </label>
                    </div>
                </fieldset>

                <div class="ex-filter-actions">
                    <button class="btn btn-ghost btn-sm" type="button" data-ex-limpar>
                        <i class="fa fa-eraser" aria-hidden="true"></i>
                        Limpar
                    </button>
                </div>
            </div>

            <div class="table-wrap">
                <table class="data-table ex-table">
                    <thead>
                        <tr>
                            <th>Exercício</th>
                            <th>Grupo</th>
                            <th>Equipamento</th>
                            <th>Características</th>
                            <th class="text-right">Ações</th>
                        </tr>
                    </thead>
                    <tbody data-ex-lista>
                        <?php if ($exercicios === []): ?>
                            <tr data-ex-empty-row>
                                <td colspan="5" class="ex-empty">Nenhum exercício cadastrado.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($exercicios as $exercicio): ?>
                                <?php
                                    $flags = [];
                                    if (!empty($exercicio['carga'])) { $flags[] = 'Carga'; }
                                    if (!empty($exercicio['repeticoes'])) { $flags[] = 'Repetições'; }
                                    if (!empty($exercicio['tempo'])) { $flags[] = 'Tempo'; }
                                    if (!empty($exercicio['distancia'])) { $flags[] = 'Distância'; }
                                    if (!empty($exercicio['series'])) { $flags[] = 'Séries'; }
                                    $flagsTexto = $flags === [] ? '—' : implode(' · ', $flags);
                                    $payload = json_encode($exercicio, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
                                ?>
                                <tr data-ex-id="<?= (int) ($exercicio['id'] ?? 0) ?>">
                                    <td class="cell-strong"><?= exE($exercicio['nome'] ?? '') ?></td>
                                    <td><?= exE($exercicio['grupo_nome'] ?? '—') ?></td>
                                    <td><?= exE($exercicio['equipamento_nome'] ?? '—') ?></td>
                                    <td class="cell-muted"><?= exE($flagsTexto) ?></td>
                                    <td class="text-right">
                                        <div class="table-actions">
                                            <button class="btn-icon" type="button" data-ex-editar data-id="<?= (int) ($exercicio['id'] ?? 0) ?>" data-exercicio="<?= exE((string) $payload) ?>" aria-label="Editar exercício <?= exE($exercicio['nome'] ?? '') ?>">
                                                <i class="fa fa-pencil" aria-hidden="true"></i>
                                            </button>
                                            <button class="btn-icon" type="button" data-ex-excluir data-id="<?= (int) ($exercicio['id'] ?? 0) ?>" data-nome="<?= exE($exercicio['nome'] ?? '') ?>" aria-label="Excluir exercício <?= exE($exercicio['nome'] ?? '') ?>">
                                                <i class="fa fa-trash-o" aria-hidden="true"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="ex-panel" id="ex-panel-grupos" role="tabpanel" aria-labelledby="ex-tab-grupos" data-ex-panel="grupos" hidden>
        <div class="panel">
            <div class="panel-head">
                <div>
                    <h2>Grupos musculares</h2>
                    <p class="panel-sub">Grupos usados para organizar exercícios e filtros.</p>
                </div>
                <button class="btn btn-primary btn-sm" type="button" data-ex-novo-grupo data-modal-open="#modalNovoGrupo">
                    <i class="fa fa-plus" aria-hidden="true"></i>
                    Novo grupo
                </button>
            </div>
            <div class="table-wrap">
                <table class="data-table ex-table">
                    <thead>
                        <tr>
                            <th>Nome</th>
                            <th>Descrição</th>
                            <th>Ordem</th>
                            <th>Status</th>
                            <th class="text-right">Ações</th>
                        </tr>
                    </thead>
                    <tbody data-ex-grupos-lista>
                        <?php if ($grupos === []): ?>
                            <tr data-ex-grupos-empty>
                                <td colspan="5" class="ex-empty">Nenhum grupo muscular cadastrado.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($grupos as $grupo): ?>
                                <?php $grupoPayload = json_encode($grupo, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>
                                <tr data-ex-grupo-id="<?= (int) ($grupo['id'] ?? 0) ?>">
                                    <td class="cell-strong"><?= exE($grupo['nome'] ?? '') ?></td>
                                    <td class="cell-muted"><?= exE(($grupo['descricao'] ?? '') !== '' ? $grupo['descricao'] : '—') ?></td>
                                    <td><?= (int) ($grupo['ordem'] ?? 0) ?></td>
                                    <td>
                                        <?php $ativo = (int) ($grupo['ativo'] ?? 1) === 1; ?>
                                        <span class="badge <?= $ativo ? 'badge--success' : 'badge--neutral' ?>">
                                            <?= $ativo ? 'Ativo' : 'Inativo' ?>
                                        </span>
                                    </td>
                                    <td class="text-right">
                                        <div class="table-actions">
                                            <button class="btn-icon" type="button" data-ex-editar-grupo data-id="<?= (int) ($grupo['id'] ?? 0) ?>" data-grupo="<?= exE((string) $grupoPayload) ?>" aria-label="Editar grupo <?= exE($grupo['nome'] ?? '') ?>">
                                                <i class="fa fa-pencil" aria-hidden="true"></i>
                                            </button>
                                            <button class="btn-icon" type="button" data-ex-excluir-grupo data-id="<?= (int) ($grupo['id'] ?? 0) ?>" data-nome="<?= exE($grupo['nome'] ?? '') ?>" aria-label="Excluir grupo <?= exE($grupo['nome'] ?? '') ?>">
                                                <i class="fa fa-trash-o" aria-hidden="true"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="ex-panel" id="ex-panel-equipamentos" role="tabpanel" aria-labelledby="ex-tab-equipamentos" data-ex-panel="equipamentos" hidden>
        <div class="panel">
            <div class="panel-head">
                <div>
                    <h2>Equipamentos</h2>
                    <p class="panel-sub">Equipamentos disponíveis para vincular aos exercícios.</p>
                </div>
                <button class="btn btn-primary btn-sm" type="button" data-ex-novo-equipamento data-modal-open="#modalNovoEquipamento">
                    <i class="fa fa-plus" aria-hidden="true"></i>
                    Novo equipamento
                </button>
            </div>
            <div class="table-wrap">
                <table class="data-table ex-table">
                    <thead>
                        <tr>
                            <th>Nome</th>
                            <th>Descrição</th>
                            <th>Ordem</th>
                            <th>Status</th>
                            <th class="text-right">Ações</th>
                        </tr>
                    </thead>
                    <tbody data-ex-equipamentos-lista>
                        <?php if ($equipamentos === []): ?>
                            <tr data-ex-equipamentos-empty>
                                <td colspan="5" class="ex-empty">Nenhum equipamento cadastrado.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($equipamentos as $equipamento): ?>
                                <?php $equipPayload = json_encode($equipamento, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>
                                <tr data-ex-equipamento-id="<?= (int) ($equipamento['id'] ?? 0) ?>">
                                    <td class="cell-strong"><?= exE($equipamento['nome'] ?? '') ?></td>
                                    <td class="cell-muted"><?= exE(($equipamento['descricao'] ?? '') !== '' ? $equipamento['descricao'] : '—') ?></td>
                                    <td><?= (int) ($equipamento['ordem'] ?? 0) ?></td>
                                    <td>
                                        <?php $ativo = (int) ($equipamento['ativo'] ?? 1) === 1; ?>
                                        <span class="badge <?= $ativo ? 'badge--success' : 'badge--neutral' ?>">
                                            <?= $ativo ? 'Ativo' : 'Inativo' ?>
                                        </span>
                                    </td>
                                    <td class="text-right">
                                        <div class="table-actions">
                                            <button class="btn-icon" type="button" data-ex-editar-equipamento data-id="<?= (int) ($equipamento['id'] ?? 0) ?>" data-equipamento="<?= exE((string) $equipPayload) ?>" aria-label="Editar equipamento <?= exE($equipamento['nome'] ?? '') ?>">
                                                <i class="fa fa-pencil" aria-hidden="true"></i>
                                            </button>
                                            <button class="btn-icon" type="button" data-ex-excluir-equipamento data-id="<?= (int) ($equipamento['id'] ?? 0) ?>" data-nome="<?= exE($equipamento['nome'] ?? '') ?>" aria-label="Excluir equipamento <?= exE($equipamento['nome'] ?? '') ?>">
                                                <i class="fa fa-trash-o" aria-hidden="true"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>
