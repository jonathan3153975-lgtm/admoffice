<?php
$entradasConcluidas = (float) ($resumo['entradas_concluidas'] ?? 0);
$saidasConcluidas = (float) ($resumo['saidas_concluidas'] ?? $resumo['pago'] ?? 0);
$saldoConcluido = (float) ($resumo['saldo_concluido'] ?? $resumo['saldo'] ?? 0);
$saldoAnteriorConcluido = (float) ($resumo['saldo_anterior'] ?? 0);

$entradasTodas = (float) ($resumo['entradas'] ?? 0);
$saidasTodas = (float) ($resumo['saidas'] ?? 0);
$saldoTodos = (float) ($resumo['saldo_todos'] ?? $resumo['previsao'] ?? 0);
$saldoAnteriorTodos = (float) ($resumo['saldo_anterior_todos'] ?? $resumo['previsao_anterior'] ?? 0);
?>
<div class="mov-summary-group mov-summary-group--concluidos">
    <div class="mov-summary-group-head">
        <span class="mov-summary-group-title">
            <i class="fa fa-check-circle" aria-hidden="true"></i>
            Concluídos
        </span>
    </div>

    <div class="mov-summary-row">
        <article class="mov-counter mov-counter--entrada">
            <div class="mov-counter-head">
                <span class="mov-counter-label">Total de entrada</span>
                <i class="fa fa-arrow-down" aria-hidden="true"></i>
            </div>
            <strong class="mov-counter-value" data-mov-counter="entradas-concluidas">
                <?= movimentoE(movimentoMoeda($entradasConcluidas)) ?>
            </strong>
            <span class="mov-counter-hint">Entradas concluídas do período</span>
        </article>

        <article class="mov-counter mov-counter--pago">
            <div class="mov-counter-head">
                <span class="mov-counter-label">Total de saída</span>
                <i class="fa fa-check-circle" aria-hidden="true"></i>
            </div>
            <strong class="mov-counter-value" data-mov-counter="saidas-concluidas">
                <?= movimentoE(movimentoMoeda($saidasConcluidas)) ?>
            </strong>
            <span class="mov-counter-hint">Saídas concluídas (pagas)</span>
        </article>

        <article class="mov-counter mov-counter--saldo">
            <div class="mov-counter-head">
                <span class="mov-counter-label">Saldo</span>
                <i class="fa fa-balance-scale" aria-hidden="true"></i>
            </div>
            <strong
                class="mov-counter-value <?= $saldoConcluido < 0 ? 'is-negative' : '' ?>"
                data-mov-counter="saldo-concluido"
            >
                <?= movimentoE(movimentoMoeda($saldoConcluido)) ?>
            </strong>
            <span class="mov-counter-hint mov-counter-hint--saldo">
                Saldo anterior: <?= movimentoE(movimentoMoeda($saldoAnteriorConcluido)) ?>
            </span>
        </article>
    </div>
</div>

<div class="mov-summary-group mov-summary-group--todos">
    <div class="mov-summary-group-head">
        <span class="mov-summary-group-title">
            <i class="fa fa-list" aria-hidden="true"></i>
            Todos os registros
        </span>
    </div>

    <div class="mov-summary-row">
        <article class="mov-counter mov-counter--entrada">
            <div class="mov-counter-head">
                <span class="mov-counter-label">Total de entrada</span>
                <i class="fa fa-arrow-down" aria-hidden="true"></i>
            </div>
            <strong class="mov-counter-value" data-mov-counter="entradas">
                <?= movimentoE(movimentoMoeda($entradasTodas)) ?>
            </strong>
            <span class="mov-counter-hint">Entradas concluídas e pendentes</span>
        </article>

        <article class="mov-counter mov-counter--pago">
            <div class="mov-counter-head">
                <span class="mov-counter-label">Total de saída</span>
                <button
                    class="mov-counter-detail-btn"
                    type="button"
                    data-mov-detalhes-saida
                    data-modal-open="#modalDetalhesSaida"
                    title="Detalhes das saídas do período"
                >
                    <i class="fa fa-info-circle" aria-hidden="true"></i>
                    Detalhes
                </button>
            </div>
            <strong class="mov-counter-value" data-mov-counter="saidas">
                <?= movimentoE(movimentoMoeda($saidasTodas)) ?>
            </strong>
            <span class="mov-counter-hint">Saídas concluídas e pendentes</span>
        </article>

        <article class="mov-counter mov-counter--saldo">
            <div class="mov-counter-head">
                <span class="mov-counter-label">Saldo</span>
                <i class="fa fa-balance-scale" aria-hidden="true"></i>
            </div>
            <strong
                class="mov-counter-value <?= $saldoTodos < 0 ? 'is-negative' : '' ?>"
                data-mov-counter="saldo-todos"
            >
                <?= movimentoE(movimentoMoeda($saldoTodos)) ?>
            </strong>
            <span class="mov-counter-hint mov-counter-hint--saldo">
                Saldo anterior: <?= movimentoE(movimentoMoeda($saldoAnteriorTodos)) ?>
            </span>
        </article>
    </div>
</div>
