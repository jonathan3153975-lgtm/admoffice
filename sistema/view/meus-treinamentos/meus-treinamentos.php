<?php
require_once __DIR__ . '/../../configuracao/conexao.php';
require_once __DIR__ . '/../../model/treino_catalogo.php';
require_once __DIR__ . '/../../model/treino_rotina.php';

if (!function_exists('mtE')) {
    function mtE($valor): string
    {
        return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
    }
}

encerrarSessaoLeitura();

$rotinas = [];
$totalExercicios = 0;
$totalGrupos = 0;
$totalEquipamentos = 0;
$erroBanco = null;

try {
    $rotinas = treinoRotinaListar();
    $totalExercicios = count(treinoExercicioListar(['ativo' => 1]));
    $totalGrupos = count(treinoGrupoListar(true));
    $totalEquipamentos = count(treinoEquipamentoListar(true));
} catch (Throwable $e) {
    error_log('[MeusTreinamentos][Inicio] ' . $e->getMessage());
    $erroBanco = 'Não foi possível carregar os dados de treinamento. Cadastre as tabelas do módulo de treinos.';
}

$totalRotinas = count($rotinas);
$rotinasRecentes = array_slice($rotinas, 0, 4);
?>
<section class="module-view meus-treinamentos" data-module-view="meus-treinamentos">
    <div class="page-head">
        <div>
            <span class="eyebrow">Treinamentos</span>
            <h1>Meus treinamentos</h1>
            <p class="page-sub">Acompanhe seus treinos e acesse rapidamente suas rotinas e configurações.</p>
        </div>
        <div class="page-actions">
            <a class="btn btn-primary" href="#/minhas-rotinas" data-nav-module="minhas-rotinas">
                <i class="fa fa-calendar-check-o" aria-hidden="true"></i>
                Ver minhas rotinas
            </a>
        </div>
    </div>

    <?php if ($erroBanco !== null): ?>
        <div class="mt-alert" role="status" aria-live="polite">
            <i class="fa fa-info-circle" aria-hidden="true"></i>
            <span><?= mtE($erroBanco) ?></span>
        </div>
    <?php endif; ?>

    <div class="mt-stats" aria-label="Resumo dos treinamentos">
        <article class="mt-stat">
            <span class="mt-stat-label">Rotinas</span>
            <strong class="mt-stat-value"><?= $totalRotinas ?></strong>
            <span class="mt-stat-hint"><?= $totalRotinas === 1 ? 'rotina cadastrada' : 'rotinas cadastradas' ?></span>
        </article>
        <article class="mt-stat">
            <span class="mt-stat-label">Exercícios</span>
            <strong class="mt-stat-value"><?= $totalExercicios ?></strong>
            <span class="mt-stat-hint">disponíveis no catálogo</span>
        </article>
        <article class="mt-stat">
            <span class="mt-stat-label">Grupos musculares</span>
            <strong class="mt-stat-value"><?= $totalGrupos ?></strong>
            <span class="mt-stat-hint">cadastrados</span>
        </article>
        <article class="mt-stat">
            <span class="mt-stat-label">Equipamentos</span>
            <strong class="mt-stat-value"><?= $totalEquipamentos ?></strong>
            <span class="mt-stat-hint">cadastrados</span>
        </article>
    </div>

    <div class="mt-grid">
        <section class="panel mt-panel">
            <div class="panel-head">
                <div>
                    <h2>Rotinas recentes</h2>
                    <p class="panel-sub">Acesse rapidamente as rotinas cadastradas.</p>
                </div>
                <a class="btn btn-ghost btn-sm" href="#/minhas-rotinas" data-nav-module="minhas-rotinas">
                    Ver todas
                </a>
            </div>

            <?php if ($rotinasRecentes === []): ?>
                <div class="mt-empty">
                    <i class="fa fa-clipboard" aria-hidden="true"></i>
                    <p>Nenhuma rotina cadastrada ainda.</p>
                    <a class="btn btn-ghost btn-sm" href="#/minhas-rotinas" data-nav-module="minhas-rotinas">
                        Criar primeira rotina
                    </a>
                </div>
            <?php else: ?>
                <div class="mt-routine-list">
                    <?php foreach ($rotinasRecentes as $rotina): ?>
                        <?php
                            $nome = (string) ($rotina['nome'] ?? '');
                            $descricao = (string) ($rotina['descricao'] ?? '');
                            $totalEx = (int) ($rotina['total_exercicios'] ?? 0);
                        ?>
                        <a class="mt-routine-item" href="#/minhas-rotinas" data-nav-module="minhas-rotinas">
                            <span class="mt-routine-main">
                                <strong><?= mtE($nome) ?></strong>
                                <?php if ($descricao !== ''): ?>
                                    <span class="mt-routine-desc"><?= mtE($descricao) ?></span>
                                <?php endif; ?>
                            </span>
                            <span class="mt-routine-meta">
                                <?= $totalEx ?> <?= $totalEx === 1 ? 'exercício' : 'exercícios' ?>
                            </span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="panel mt-panel">
            <div class="panel-head">
                <div>
                    <h2>Atalhos</h2>
                    <p class="panel-sub">Gerencie seus treinos e o catálogo de exercícios.</p>
                </div>
            </div>

            <div class="mt-shortcuts">
                <a class="mt-shortcut" href="#/minhas-rotinas" data-nav-module="minhas-rotinas">
                    <span class="mt-shortcut-icon" aria-hidden="true"><i class="fa fa-calendar-check-o"></i></span>
                    <span>
                        <strong>Minhas rotinas</strong>
                        <small>Monte, edite e execute suas rotinas de treino.</small>
                    </span>
                </a>
                <a class="mt-shortcut" href="#/exercicios" data-nav-module="exercicios">
                    <span class="mt-shortcut-icon" aria-hidden="true"><i class="fa fa-sliders"></i></span>
                    <span>
                        <strong>Configurações</strong>
                        <small>Cadastros de exercícios, grupos musculares e equipamentos.</small>
                    </span>
                </a>
            </div>

            <div class="mt-note">
                <i class="fa fa-info-circle" aria-hidden="true"></i>
                <p>O registro detalhado de sessões e o histórico de treinos serão incorporados a esta área nas próximas etapas do refinamento.</p>
            </div>
        </section>
    </div>
</section>
