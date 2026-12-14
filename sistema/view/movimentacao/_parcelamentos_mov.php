<?php if (empty($parcelamentosItens)): ?>
    <div class="mov-parc-empty">
        <span class="mov-parc-empty-icon">
            <i class="fa fa-credit-card" aria-hidden="true"></i>
        </span>
        <p>Nenhuma parcela pendente para este período.</p>
    </div>
<?php else: ?>
    <div class="mov-parc-list">
        <?php foreach ($parcelamentosItens as $item): ?>
            <?php
            $pendente = ($item['situacao'] ?? 'atual') === 'pendente';
            $parcId = (int) $item['parcelamento_id'];
            $numero = (int) $item['parcela_numero'];
            $total = (int) $item['total_parcelas'];
            ?>
            <article
                class="mov-parc-item<?= $pendente ? ' is-pendente' : '' ?>"
                data-mov-parc-item
                data-mov-parc-id="<?= $parcId ?>"
                data-mov-parc-numero="<?= $numero ?>"
            >
                <div class="mov-parc-info">
                    <div class="mov-parc-meta">
                        <span class="mov-parc-badge">Parcela <?= $numero ?>/<?= $total ?></span>
                        <span class="mov-parc-mes">
                            <i class="fa fa-calendar-o" aria-hidden="true"></i>
                            <?= movimentoE($item['rotulo_mes']) ?>
                        </span>
                        <?php if ($pendente): ?>
                            <span class="mov-parc-tag">
                                <i class="fa fa-exclamation-triangle" aria-hidden="true"></i>
                                Pendente anterior
                            </span>
                        <?php endif; ?>
                    </div>

                    <h3 class="mov-parc-desc"><?= movimentoE($item['descricao']) ?></h3>

                    <p class="mov-parc-sub">
                        <strong><?= movimentoE(parcMoeda($item['valor_parcela'])) ?></strong>
                        <?php if ($pendente): ?>
                            · Parcela de <?= movimentoE($item['rotulo_mes']) ?> não incluída em movimentos.
                        <?php else: ?>
                            · Parcela do período.
                        <?php endif; ?>
                    </p>
                </div>

                <div class="mov-parc-actions">
                    <button
                        class="btn btn-primary btn-sm"
                        type="button"
                        data-mov-parc-incluir="<?= $parcId ?>"
                        data-mov-parc-numero="<?= $numero ?>"
                        title="Incluir esta parcela em movimentações como pendente"
                    >
                        <i class="fa fa-plus" aria-hidden="true"></i>
                        Incluir no período
                    </button>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
