<?php
$linhas = $resumoMes ?? [];
?>
<div class="parc-resumo">
    <div class="parc-resumo-head">
        <div>
            <h2>Parcelas por mês</h2>
            <p>Projeção do mês anterior até 11 meses à frente.</p>
        </div>
    </div>

    <div class="parc-table" role="table" aria-label="Somatório das parcelas por mês">
        <div class="parc-table-row parc-table-head" role="row">
            <span role="columnheader">Mês/Ano</span>
            <span role="columnheader">Valor</span>
            <span role="columnheader">%</span>
            <span role="columnheader">Saldo</span>
        </div>

        <?php foreach ($linhas as $linha): ?>
            <?php
            $percentual = $linha['percentual'];
            if ($percentual === null) {
                $classePct = 'is-flat';
            } elseif ($percentual > 0) {
                $classePct = 'is-up';
            } elseif ($percentual < 0) {
                $classePct = 'is-down';
            } else {
                $classePct = 'is-flat';
            }
            ?>
            <div
                class="parc-table-row<?= !empty($linha['atual']) ? ' is-current' : '' ?>"
                role="row"
            >
                <span class="parc-td-mes" role="cell"><?= parcE($linha['rotulo']) ?></span>
                <span class="parc-td-valor" role="cell"><?= parcE(parcMoeda($linha['valor'])) ?></span>
                <span class="parc-td-pct <?= $classePct ?>" role="cell">
                    <?= parcE(parcPercentualTexto($percentual)) ?>
                </span>
                <span class="parc-td-saldo" role="cell">
                    <?= parcE(parcMoeda($linha['saldo_devedor'] ?? 0)) ?>
                </span>
            </div>
        <?php endforeach; ?>
    </div>
</div>
