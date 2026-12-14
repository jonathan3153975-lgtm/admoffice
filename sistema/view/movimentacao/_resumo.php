<article class="mov-counter mov-counter--entrada">
    <div class="mov-counter-head">
        <span class="mov-counter-label">Total de entrada</span>
        <i class="fa fa-arrow-down" aria-hidden="true"></i>
    </div>
    <strong class="mov-counter-value" data-mov-counter="entradas">
        <?= movimentoE(movimentoMoeda($resumo['entradas'])) ?>
    </strong>
    <span class="mov-counter-hint">Todas as entradas do período</span>
</article>

<article class="mov-counter mov-counter--pago">
    <div class="mov-counter-head">
        <span class="mov-counter-label">Total pago</span>
        <i class="fa fa-check-circle" aria-hidden="true"></i>
    </div>
    <strong class="mov-counter-value" data-mov-counter="pago">
        <?= movimentoE(movimentoMoeda($resumo['pago'])) ?>
    </strong>
    <span class="mov-counter-hint">Saídas concluídas (pagas)</span>
</article>

<article class="mov-counter mov-counter--saldo">
    <div class="mov-counter-head">
        <span class="mov-counter-label">Saldo</span>
        <i class="fa fa-balance-scale" aria-hidden="true"></i>
    </div>
    <strong
        class="mov-counter-value <?= $resumo['saldo'] < 0 ? 'is-negative' : '' ?>"
        data-mov-counter="saldo"
    >
        <?= movimentoE(movimentoMoeda($resumo['saldo'])) ?>
    </strong>
    <span class="mov-counter-hint mov-counter-hint--saldo">
        Saldo anterior: <?= movimentoE(movimentoMoeda($resumo['saldo_anterior'] ?? 0)) ?>
    </span>
</article>

<article class="mov-counter mov-counter--previsao">
    <div class="mov-counter-head">
        <span class="mov-counter-label">Previsão</span>
        <i class="fa fa-line-chart" aria-hidden="true"></i>
    </div>
    <strong
        class="mov-counter-value <?= $resumo['previsao'] < 0 ? 'is-negative' : '' ?>"
        data-mov-counter="previsao"
    >
        <?= movimentoE(movimentoMoeda($resumo['previsao'])) ?>
    </strong>
    <span class="mov-counter-hint mov-counter-hint--previsao">
        Previsão anterior: <?= movimentoE(movimentoMoeda($resumo['previsao_anterior'] ?? 0)) ?>
    </span>
</article>

<article class="mov-counter mov-counter--pendentes">
    <div class="mov-counter-head">
        <span class="mov-counter-label">A incluir no período</span>
        <i class="fa fa-clock-o" aria-hidden="true"></i>
    </div>

    <div class="mov-counter-duo">
        <div>
            <span class="mov-counter-duo-label">Parcelamentos</span>
            <strong class="mov-counter-duo-value">
                <?= movimentoE($resumo['parcelamentos_pendentes'] ?? movimentoMoeda(0)) ?>
            </strong>
        </div>
        <div>
            <span class="mov-counter-duo-label">Recorrências</span>
            <strong class="mov-counter-duo-value">
                <?= movimentoE($resumo['recorrencias_pendentes'] ?? movimentoMoeda(0)) ?>
            </strong>
        </div>
    </div>
</article>

