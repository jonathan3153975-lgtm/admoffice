<?php
$movs = $movimentosTabela ?? [];
$saldo = (float) ($saldoAnterior ?? 0);
$totalEntradas = 0.0;
$totalSaidas = 0.0;
?>
<table class="mov-table">
    <thead>
        <tr>
            <th>Data</th>
            <th>Descrição</th>
            <th class="mov-table-num">Entrada</th>
            <th class="mov-table-num">Saída</th>
            <th class="mov-table-num">Saldo</th>
        </tr>
    </thead>

    <tbody>
        <tr class="mov-table-opening">
            <td colspan="2">Saldo anterior</td>
            <td class="mov-table-num">—</td>
            <td class="mov-table-num">—</td>
            <td class="mov-table-num mov-table-saldo <?= $saldo < 0 ? 'is-negative' : '' ?>">
                <?= movimentoE(movimentoMoeda($saldo)) ?>
            </td>
        </tr>

        <?php if ($movs === []): ?>
            <tr>
                <td colspan="5" class="mov-table-empty">Nenhuma movimentação no período.</td>
            </tr>
        <?php else: ?>
            <?php foreach ($movs as $mov): ?>
                <?php
                $tipo = $mov['tipo'] === 'entrada' ? 'entrada' : 'saida';
                $valor = movimentoValorContabil($mov);

                if ($tipo === 'entrada') {
                    $totalEntradas += $valor;
                    $saldo += $valor;
                } else {
                    $totalSaidas += $valor;
                    $saldo -= $valor;
                }
                ?>
                <tr class="<?= ($mov['status'] ?? '') === 'concluido' ? '' : 'is-pendente' ?>">
                    <td class="mov-table-date"><?= movimentoE(movimentoDataBr((string) $mov['data_movimento'])) ?></td>
                    <td class="mov-table-desc">
                        <?= movimentoE($mov['descricao']) ?>

                        <?php if (!empty($mov['categoria_nome'])): ?>
                            <span class="mov-table-cat"><?= movimentoE($mov['categoria_nome']) ?></span>
                        <?php endif; ?>

                        <?php if (!empty($mov['recorrencia_id'])): ?>
                            <span class="mov-table-flag" title="Recorrente">
                                <i class="fa fa-repeat" aria-hidden="true"></i>
                            </span>
                        <?php endif; ?>

                        <?php if (!empty($mov['parcelamento_id'])): ?>
                            <span class="mov-table-flag" title="Parcelamento">
                                <i class="fa fa-credit-card" aria-hidden="true"></i>
                            </span>
                        <?php endif; ?>
                    </td>
                    <td class="mov-table-num mov-table-entrada">
                        <?= $tipo === 'entrada' ? movimentoE(movimentoMoeda($valor)) : '' ?>
                    </td>
                    <td class="mov-table-num mov-table-saida">
                        <?= $tipo === 'saida' ? movimentoE(movimentoMoeda($valor)) : '' ?>
                    </td>
                    <td class="mov-table-num mov-table-saldo <?= $saldo < 0 ? 'is-negative' : '' ?>">
                        <?= movimentoE(movimentoMoeda($saldo)) ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>

    <tfoot>
        <tr>
            <td colspan="2">Totais</td>
            <td class="mov-table-num mov-table-entrada"><?= movimentoE(movimentoMoeda($totalEntradas)) ?></td>
            <td class="mov-table-num mov-table-saida"><?= movimentoE(movimentoMoeda($totalSaidas)) ?></td>
            <td class="mov-table-num mov-table-saldo <?= $saldo < 0 ? 'is-negative' : '' ?>">
                <?= movimentoE(movimentoMoeda($saldo)) ?>
            </td>
        </tr>
    </tfoot>
</table>
