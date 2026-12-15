<?php
require_once __DIR__ . '/../../../configuracao/conexao.php';
require_once __DIR__ . '/../../../model/treino_catalogo.php';

if (!function_exists('trE')) {
    function trE($valor): string
    {
        return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
    }
}

$grupos = [];
$equipamentos = [];

try {
    $grupos = treinoGrupoListar(true);
    $equipamentos = treinoEquipamentoListar(true);
} catch (Throwable $e) {
    error_log('[MinhasRotinas][Picker] ' . $e->getMessage());
}
?>
<div class="modal-backdrop" id="modalAdicionarExercicioRotina" aria-hidden="true">
    <div class="modal modal--wide" role="dialog" aria-modal="true" aria-labelledby="modalAdicionarExercicioRotinaTitulo">
        <div class="modal-head">
            <div>
                <span class="modal-kicker" data-tr-picker-kicker>Adicionar à rotina</span>
                <h2 id="modalAdicionarExercicioRotinaTitulo" data-tr-picker-titulo>Inserir exercício</h2>
            </div>
            <button class="modal-close" type="button" data-modal-close aria-label="Fechar">
                <i class="fa fa-times" aria-hidden="true"></i>
            </button>
        </div>

        <div class="modal-body">
            <div class="toolbar tr-toolbar tr-picker-toolbar">
                <label class="field ex-filter ex-filter--search">
                    <span class="field-label">Buscar</span>
                    <span class="search-field">
                        <i class="fa fa-search" aria-hidden="true"></i>
                        <input class="input" type="search" name="busca" placeholder="Nome do exercício" data-tr-picker-busca autocomplete="off" />
                    </span>
                </label>
                <label class="field ex-filter">
                    <span class="field-label">Grupo muscular</span>
                    <select class="select" name="grupo_id" data-tr-picker-filtro-grupo>
                        <option value="">Todos</option>
                        <?php foreach ($grupos as $grupo): ?>
                            <option value="<?= (int) ($grupo['id'] ?? 0) ?>"><?= trE($grupo['nome'] ?? '') ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="field ex-filter">
                    <span class="field-label">Equipamento</span>
                    <select class="select" name="equipamento_id" data-tr-picker-filtro-equipamento>
                        <option value="">Todos</option>
                        <?php foreach ($equipamentos as $equipamento): ?>
                            <option value="<?= (int) ($equipamento['id'] ?? 0) ?>"><?= trE($equipamento['nome'] ?? '') ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </div>

            <div class="tr-picker-lista" data-tr-picker-lista>
                <p class="ex-empty ex-empty--inline">Carregando exercícios...</p>
            </div>
        </div>

        <div class="modal-foot tr-picker-foot">
            <span class="tr-picker-hint" data-tr-picker-hint>Selecione os exercícios para adicionar à rotina.</span>
            <span class="tr-picker-foot-actions">
                <button class="btn btn-ghost" type="button" data-modal-close>Fechar</button>
                <button class="btn btn-primary" type="button" data-tr-picker-concluir>
                    <i class="fa fa-check" aria-hidden="true"></i>
                    Concluir
                </button>
            </span>
        </div>
    </div>
</div>