<?php if (empty($parcelamentos)): ?>
    <div class="parc-empty">
        <span class="parc-empty-icon">
            <i class="fa fa-credit-card" aria-hidden="true"></i>
        </span>
        <h2>Nenhum parcelamento registrado</h2>
        <p>Registre uma compra parcelada para acompanhar as parcelas e o saldo devedor.</p>
        <button
            class="btn btn-primary btn-sm"
            type="button"
            data-parc-new
            data-modal-open="#modalNovoParcelamento"
        >
            <i class="fa fa-plus" aria-hidden="true"></i>
            Registrar novo
        </button>
    </div>
<?php else: ?>
    <?php foreach ($parcelamentos as $parcelamento): ?>
        <?php
        $id = (int) $parcelamento['id'];
        $pagas = parcPagas($parcelamento);
        $total = max(1, (int) $parcelamento['total_parcelas']);
        $progresso = (int) round(($pagas / $total) * 100);
        ?>
        <article class="parc-card" data-parc-item data-parc-id="<?= $id ?>">
            <div class="parc-card-main">
                <h3 class="parc-desc"><?= parcE($parcelamento['descricao']) ?></h3>

                <div class="parc-meta">
                    <span>
                        <i class="fa fa-money" aria-hidden="true"></i>
                        Parcela <?= parcE(parcMoeda($parcelamento['valor_parcela'])) ?>
                    </span>
                    <span>
                        <i class="fa fa-calculator" aria-hidden="true"></i>
                        Total <?= parcE(parcMoeda($parcelamento['valor_total'])) ?>
                    </span>
                    <span>
                        <i class="fa fa-check-circle" aria-hidden="true"></i>
                        <?= $pagas ?>/<?= $total ?> pagas
                    </span>
                </div>

                <div class="parc-progress" role="presentation">
                    <span style="width: <?= $progresso ?>%"></span>
                </div>
            </div>

            <div class="parc-card-side">
                <div class="parc-saldo-wrap">
                    <span class="parc-saldo-label">Saldo devedor</span>
                    <strong class="parc-saldo"><?= parcE(parcMoeda(parcSaldo($parcelamento))) ?></strong>
                </div>

                <div class="parc-actions">
                    <button
                        class="btn btn-ghost btn-sm"
                        type="button"
                        data-parc-detalhes="<?= $id ?>"
                        title="Ver detalhes"
                    >
                        <i class="fa fa-list-ul" aria-hidden="true"></i>
                        <span>Detalhes</span>
                    </button>
                    <button
                        class="btn btn-ghost btn-sm"
                        type="button"
                        data-parc-editar="<?= $id ?>"
                        title="Editar parcelamento"
                    >
                        <i class="fa fa-pencil" aria-hidden="true"></i>
                        <span>Editar</span>
                    </button>
                    <button
                        class="btn btn-ghost btn-sm parc-action--danger"
                        type="button"
                        data-parc-excluir="<?= $id ?>"
                        data-parc-descricao="<?= parcE($parcelamento['descricao']) ?>"
                        title="Excluir parcelamento"
                    >
                        <i class="fa fa-trash-o" aria-hidden="true"></i>
                        <span>Excluir</span>
                    </button>
                </div>
            </div>
        </article>
    <?php endforeach; ?>
<?php endif; ?>
