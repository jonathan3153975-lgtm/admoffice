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

if (!function_exists('trFormatarDataHora')) {
    function trFormatarDataHora(?string $valor): string
    {
        $valor = trim((string) $valor);
        if ($valor === '') {
            return '';
        }
        try {
            $dt = new DateTime($valor);
            return $dt->format('d/m/Y H:i');
        } catch (Throwable $e) {
            return $valor;
        }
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
    <div class="tr-view" data-tr-view="lista">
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
        <button class="tr-tab" type="button" role="tab" id="tr-tab-historico" aria-selected="false" aria-controls="tr-panel-historico" data-tr-tab="historico" tabindex="-1">
            <i class="fa fa-history" aria-hidden="true"></i>
            Histórico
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
                            $emExecucao = (int) ($rotina['em_execucao'] ?? 0) === 1;
                            $ultimaExecucao = trFormatarDataHora(isset($rotina['ultima_execucao_em']) ? (string) $rotina['ultima_execucao_em'] : null);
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
                                    <span class="tr-routine-last-run">
                                        <i class="fa fa-clock-o" aria-hidden="true"></i>
                                        <?= $ultimaExecucao !== '' ? 'Última execução: ' . trE($ultimaExecucao) : 'Nunca executada' ?>
                                    </span>
                                </span>
                            </button>
                            <div class="tr-routine-actions">
                                <button class="btn-icon tr-routine-run<?= $emExecucao ? ' is-resume' : '' ?>" type="button" data-tr-executar-rotina data-id="<?= $rotinaId ?>" aria-label="<?= $emExecucao ? 'Retomar rotina ' : 'Executar rotina ' ?><?= trE($nome) ?>" title="<?= $emExecucao ? 'Retomar treino' : 'Executar treino' ?>">
                                    <i class="fa <?= $emExecucao ? 'fa-repeat' : 'fa-play' ?>" aria-hidden="true"></i>
                                </button>
                                <button class="btn-icon" type="button" data-tr-montar-treino data-id="<?= $rotinaId ?>" aria-label="Montar treino da rotina <?= trE($nome) ?>" title="Montar treino">
                                    <i class="fa fa-list-ol" aria-hidden="true"></i>
                                </button>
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

    <div class="tr-panel" id="tr-panel-historico" role="tabpanel" aria-labelledby="tr-tab-historico" data-tr-panel="historico" hidden>
        <div class="panel">
            <div class="panel-head">
                <div>
                    <h2>Hist?rico de treinos</h2>
                    <p class="panel-sub">Treinos realizados, ordenados do mais recente para o mais antigo.</p>
                </div>
                <span class="tr-count" data-tr-historico-count>0 treinos</span>
            </div>
            <div class="tr-history-list" data-tr-historico-lista>
                <div class="tr-empty-state">
                    <i class="fa fa-history" aria-hidden="true"></i>
                    <p>Nenhum treino realizado ainda.</p>
                </div>
            </div>
        </div>
    </div>
    </div><!-- /tr-view lista -->

    <div class="tr-view" data-tr-view="rotina" data-tr-rotina-view hidden>
        <div class="page-head">
            <div>
                <span class="eyebrow">Montagem da rotina</span>
                <h1 data-tr-rotina-workspace-titulo>Rotina</h1>
                <p class="page-sub" data-tr-rotina-workspace-descricao>Exercícios vinculados à rotina.</p>
            </div>
            <div class="tr-workspace-actions">
                <button class="btn btn-ghost" type="button" data-tr-voltar-rotinas>
                    <i class="fa fa-arrow-left" aria-hidden="true"></i>
                    Voltar
                </button>
                <button class="btn btn-primary" type="button" data-tr-inserir-exercicio-rotina>
                    <i class="fa fa-plus" aria-hidden="true"></i>
                    Inserir exercício
                </button>
            </div>
        </div>

        <div class="panel">
            <div class="panel-head">
                <div>
                    <h2>Exercícios da rotina</h2>
                    <p class="panel-sub">Configure as séries, substitua ou exclua os exercícios vinculados.</p>
                </div>
                <span class="tr-count" data-tr-rotina-workspace-count>0 exercícios</span>
            </div>
            <div class="tr-exercise-list" data-tr-rotina-workspace-lista>
                <div class="tr-empty-state">
                    <i class="fa fa-list-ol" aria-hidden="true"></i>
                    <p>Nenhum exercício vinculado à rotina.</p>
                </div>
            </div>
        </div>
    </div>

    <div class="tr-view" data-tr-view="execucao" data-tr-execucao-view hidden>
        <div class="page-head">
            <div>
                <span class="eyebrow">Execução do treino</span>
                <h1 data-tr-execucao-titulo>Rotina</h1>
                <p class="page-sub" data-tr-execucao-descricao>Roteiro da rotina.</p>
            </div>
            <div class="tr-workspace-actions">
                <button class="btn btn-ghost" type="button" data-tr-voltar-execucao>
                    <i class="fa fa-arrow-left" aria-hidden="true"></i>
                    Voltar
                </button>
                <button class="btn btn-primary" type="button" data-tr-finalizar-treino>
                    <i class="fa fa-flag-checkered" aria-hidden="true"></i>
                    Finalizar treino
                </button>
            </div>
        </div>

        <div class="panel">
            <div class="panel-head">
                <div>
                    <h2>Roteiro da rotina</h2>
                    <p class="panel-sub" data-tr-execucao-status>Confirme cada série ao concluir.</p>
                </div>
                <div class="tr-exec-head-meta">
                    <span class="tr-exec-timer" title="Tempo de treino">
                        <i class="fa fa-clock-o" aria-hidden="true"></i>
                        <span data-tr-exec-cronometro>00:00:00</span>
                    </span>
                    <span class="tr-count" data-tr-execucao-count>0 séries</span>
                </div>
            </div>
            <div class="tr-exercise-list" data-tr-execucao-roteiro-lista>
                <div class="tr-empty-state">
                    <i class="fa fa-play-circle" aria-hidden="true"></i>
                    <p>Carregando roteiro...</p>
                </div>
            </div>
        </div>
    </div>

    <div class="tr-rest-overlay" data-tr-rest-overlay role="dialog" aria-modal="true" aria-labelledby="trRestTitulo" hidden>
        <div class="tr-rest-card">
            <span class="tr-rest-kicker">Descanso entre séries</span>
            <h2 class="tr-rest-title" id="trRestTitulo">Tempo de descanso</h2>
            <div class="tr-rest-visual" aria-live="polite">
                <div class="tr-rest-donut" data-tr-rest-donut>
                    <svg viewBox="0 0 120 120" aria-hidden="true">
                        <circle class="tr-rest-track" cx="60" cy="60" r="52"></circle>
                        <circle class="tr-rest-progress" cx="60" cy="60" r="52" data-tr-rest-progress></circle>
                    </svg>
                    <span class="tr-rest-time" data-tr-rest-tempo>0:00</span>
                </div>
                <div class="tr-rest-done" data-tr-rest-done hidden aria-hidden="true">
                    <i class="fa fa-check-circle" aria-hidden="true"></i>
                </div>
            </div>
            <p class="tr-rest-serie" data-tr-rest-serie-label></p>
            <button class="btn btn-primary" type="button" data-tr-encerrar-descanso>
                <i class="fa fa-stop" aria-hidden="true"></i>
                Encerrar descanso
            </button>
        </div>
    </div>
</section>
