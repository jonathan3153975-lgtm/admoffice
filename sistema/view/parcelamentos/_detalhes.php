<?php
$pagas = parcPagas($parcelamento);
$total = max(1, (int) $parcelamento['total_parcelas']);
?>
<div class="parc-det">
    <div class="parc-det-head">
        <h3><?= parcE($parcelamento['descricao']) ?></h3>
        <p>
            <?= $pagas ?>/<?= $total ?> pagas ·
            Parcela de <?= parcE(parcMoeda($parcelamento['valor_parcela'])) ?>
        </p>
    </div>

    <div class="parc-det-summary">
        <div>
            <span>Valor original</span>
            <strong><?= parcE(parcMoeda($parcelamento['valor_original'])) ?></strong>
        </div>
        <div>
            <span>Valor total</span>
            <strong><?= parcE(parcMoeda($parcelamento['valor_total'])) ?></strong>
        </div>
        <div>
            <span>Saldo devedor</span>
            <strong><?= parcE(parcMoeda(parcSaldo($parcelamento))) ?></strong>
        </div>
    </div>

    <div class="parc-det-list">
        <?php foreach ($parcelas as $parcela): ?>
            <div class="parc-det-row is-<?= parcE($parcela['situacao']) ?>">
                <span class="parc-det-num"><?= (int) $parcela['numero'] ?>/<?= (int) $parcela['total'] ?></span>
                <span class="parc-det-mes"><?= parcE($parcela['rotulo_mes']) ?></span>
                <span class="parc-det-valor"><?= parcE(parcMoeda($parcela['valor'])) ?></span>
                <span class="parc-det-status">
                    <?php if ($parcela['situacao'] === 'paga'): ?>
                        Paga
                    <?php elseif ($parcela['situacao'] === 'atual'): ?>
                        Atual
                    <?php else: ?>
                        Pendente
                    <?php endif; ?>
                </span>

                <?php if ($parcela['valor_pago'] !== null): ?>
                    <span class="parc-det-pago">
                        <i class="fa fa-check-circle" aria-hidden="true"></i>
                        Pago <?= parcE(parcMoeda($parcela['valor_pago'])) ?>

                        <?php if (!empty($parcela['confirmado_em'])): ?>
                            · <?= parcE(date('d/m/Y', strtotime($parcela['confirmado_em']))) ?>
                        <?php endif; ?>

                        <?php if ($parcela['diferenca'] !== null && abs((float) $parcela['diferenca']) > 0.009): ?>
                            <?php $desconto = (float) $parcela['diferenca'] < 0; ?>
                            <em class="parc-ajuste <?= $desconto ? 'parc-ajuste--desconto' : 'parc-ajuste--acrescimo' ?>">
                                <?= $desconto ? 'Desconto' : 'Acréscimo' ?>
                                <?= parcE(parcMoeda(abs((float) $parcela['diferenca']))) ?>
                            </em>
                        <?php endif; ?>
                    </span>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
</div>
