<?php
$parcelamentos = (float) ($resumo['saida_parcelamentos'] ?? 0);
$recorrentes = (float) ($resumo['saida_recorrentes'] ?? 0);
$normais = (float) ($resumo['saida_normais'] ?? 0);
$totalSaidas = (float) ($resumo['saidas'] ?? 0);
?>
<p class="mov-parc-hint">
    Composição de todas as saídas registradas no período, incluindo concluídas e pendentes.
    Nos parcelamentos, apenas a parcela prevista para este período é considerada.
</p>

<div class="mov-conf-summary">
    <div class="mov-conf-line">
        <span>Parcelamentos</span>
        <strong data-mov-detalhe="parcelamentos"><?= movimentoE(movimentoMoeda($parcelamentos)) ?></strong>
    </div>
    <div class="mov-conf-line">
        <span>Recorrentes</span>
        <strong data-mov-detalhe="recorrentes"><?= movimentoE(movimentoMoeda($recorrentes)) ?></strong>
    </div>
    <div class="mov-conf-line">
        <span>Gastos normais</span>
        <strong data-mov-detalhe="normais"><?= movimentoE(movimentoMoeda($normais)) ?></strong>
    </div>
    <div class="mov-conf-line mov-conf-line--total">
        <span>Total de saída</span>
        <strong data-mov-detalhe="total"><?= movimentoE(movimentoMoeda($totalSaidas)) ?></strong>
    </div>
</div>
