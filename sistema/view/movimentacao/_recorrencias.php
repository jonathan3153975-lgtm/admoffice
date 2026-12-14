<?php if (empty($recorrencias)): ?>
    <div class="mov-rec-empty">
        <span class="mov-rec-empty-icon">
            <i class="fa fa-repeat" aria-hidden="true"></i>
        </span>
        <p>Nenhuma recorrência para este período.</p>
    </div>
<?php else: ?>
    <div class="mov-rec-list">
        <?php foreach ($recorrencias as $rec): ?>
            <?php
            $recId = (int) $rec['id'];
            $recTipo = $rec['tipo'] === 'entrada' ? 'entrada' : 'saida';
            $recValor = abs((float) $rec['valor']);
            $recPrefixo = $recTipo === 'entrada' ? '+ ' : '- ';
            $recData = (string) ($rec['ocorrencia_data'] ?? '');
            $recDescricao = (string) $rec['descricao'];
            $ignorada = ($rec['situacao'] ?? 'pendente') === 'ignorada';
            ?>
            <article
                class="mov-rec-card<?= $ignorada ? ' is-ignorada' : '' ?>"
                data-mov-rec-item
                data-mov-rec-id="<?= $recId ?>"
                data-mov-rec-situacao="<?= $ignorada ? 'ignorada' : 'pendente' ?>"
            >
                <div class="mov-rec-info">
                    <div class="mov-rec-meta">
                        <span class="mov-type mov-type--<?= movimentoE($recTipo) ?>">
                            <i
                                class="fa <?= $recTipo === 'entrada' ? 'fa-arrow-down' : 'fa-arrow-up' ?>"
                                aria-hidden="true"
                            ></i>
                            <?= movimentoE(movimentoTipoLabel($recTipo)) ?>
                        </span>
                        <span class="mov-rec-period">
                            <i class="fa fa-repeat" aria-hidden="true"></i>
                            <?= movimentoE(movRecLabel((string) $rec['periodicidade'])) ?>
                        </span>
                    </div>

                    <h3 class="mov-rec-desc"><?= movimentoE($recDescricao) ?></h3>

                    <p class="mov-rec-sub">
                        <span>
                            <i class="fa fa-calendar-o" aria-hidden="true"></i>
                            <?= movimentoE(movimentoDataBr($recData)) ?>
                        </span>
                        <span class="mov-rec-value mov-value--<?= movimentoE($recTipo) ?>">
                            <?= movimentoE($recPrefixo . movimentoMoeda($recValor)) ?>
                        </span>
                        <?php if (!empty($rec['categoria_nome'])): ?>
                            <span>
                                <i class="fa fa-tag" aria-hidden="true"></i>
                                <?= movimentoE($rec['categoria_nome']) ?>
                            </span>
                        <?php endif; ?>
                    </p>
                </div>

                <div class="mov-rec-actions">
                    <?php if ($ignorada): ?>
                        <span class="mov-rec-tag">Ignorada neste período</span>
                        <button
                            class="btn btn-ghost btn-sm"
                            type="button"
                            data-mov-rec-reativar="<?= $recId ?>"
                            title="Reativar esta recorrência no período"
                        >
                            <i class="fa fa-refresh" aria-hidden="true"></i>
                            Reativar
                        </button>
                    <?php else: ?>
                        <button
                            class="btn btn-primary btn-sm"
                            type="button"
                            data-mov-rec-incluir="<?= $recId ?>"
                            title="Incluir esta recorrência no período como pendente"
                        >
                            <i class="fa fa-plus" aria-hidden="true"></i>
                            Incluir no período
                        </button>
                        <button
                            class="btn btn-ghost btn-sm"
                            type="button"
                            data-mov-rec-ignorar="<?= $recId ?>"
                            data-mov-rec-label="<?= movimentoE($recDescricao) ?>"
                            title="Não incluir no período"
                        >
                            Não incluir
                        </button>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
