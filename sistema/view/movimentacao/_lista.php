<?php if ($movimentos === []): ?>
    <div class="mov-empty">
        <span class="mov-empty-icon">
            <i class="fa fa-inbox" aria-hidden="true"></i>
        </span>
        <h2>Nenhuma movimentação no período</h2>
        <p>Registre uma entrada ou saída para começar a acompanhar este mês.</p>
        <button
            class="btn btn-primary btn-sm"
            type="button"
            data-mov-new
            data-modal-open="#modalNovoMovimento"
        >
            <i class="fa fa-plus" aria-hidden="true"></i>
            Registrar novo
        </button>
    </div>
<?php else: ?>
    <?php foreach ($movimentos as $movimento): ?>
        <?php
        $tipo = $movimento['tipo'] === 'entrada' ? 'entrada' : 'saida';
        $status = $movimento['status'] === 'concluido' ? 'concluido' : 'pendente';
        $proximoStatus = $status === 'concluido' ? 'pendente' : 'concluido';
        $valor = abs((float) $movimento['valor']);
        $prefixo = $tipo === 'entrada' ? '+ ' : '- ';
        $valorPago = ($movimento['valor_pago'] !== null && $movimento['valor_pago'] !== '')
            ? (float) $movimento['valor_pago']
            : null;
        $temDiferencaPago = $status === 'concluido'
            && $valorPago !== null
            && abs($valorPago - (float) $movimento['valor']) > 0.009;
        $id = (int) $movimento['id'];
        $descricao = (string) $movimento['descricao'];
        $statusLabel = $status === 'concluido' ? 'Concluído' : 'Pendente';
        $toggleLabel = $proximoStatus === 'concluido' ? 'Confirmar' : 'Retornar a pendente';
        ?>
        <article
            class="mov-card mov-card--<?= movimentoE($tipo) ?> mov-card--<?= movimentoE($status) ?>"
            data-mov-item
            data-mov-id="<?= $id ?>"
            data-mov-tipo="<?= movimentoE($tipo) ?>"
            data-mov-status="<?= movimentoE($status) ?>"
            data-mov-recorrencia="<?= !empty($movimento['recorrencia_id']) ? '1' : '0' ?>"
        >
            <div class="mov-card-body">
                <div class="mov-card-head">
                    <span class="mov-type mov-type--<?= movimentoE($tipo) ?>">
                        <i
                            class="fa <?= $tipo === 'entrada' ? 'fa-arrow-down' : 'fa-arrow-up' ?>"
                            aria-hidden="true"
                        ></i>
                        <?= movimentoE(movimentoTipoLabel($tipo)) ?>
                    </span>

                    <?php if (!empty($movimento['recorrencia_id'])): ?>
                        <span class="mov-rec-badge" title="Movimentação recorrente">
                            <i class="fa fa-repeat" aria-hidden="true"></i>
                            Recorrente
                        </span>
                    <?php endif; ?>
                </div>

                <h3 class="mov-desc"><?= movimentoE($descricao) ?></h3>

                <div class="mov-meta">
                    <span>
                        <i class="fa fa-calendar-o" aria-hidden="true"></i>
                        <?= movimentoE(movimentoDataBr((string) $movimento['data_movimento'])) ?>
                    </span>

                    <?php if (!empty($movimento['categoria_nome'])): ?>
                        <span>
                            <i class="fa fa-tag" aria-hidden="true"></i>
                            <?= movimentoE($movimento['categoria_nome']) ?>
                            <?php if (!empty($movimento['subcategoria_nome'])): ?>
                                <span class="mov-meta-sub">/ <?= movimentoE($movimento['subcategoria_nome']) ?></span>
                            <?php endif; ?>
                        </span>
                    <?php endif; ?>

                    <?php if (!empty($movimento['forma_pagamento'])): ?>
                        <span>
                            <i class="fa fa-credit-card" aria-hidden="true"></i>
                            <?= movimentoE($movimento['forma_pagamento']) ?>
                        </span>
                    <?php endif; ?>

                    <?php if ($temDiferencaPago): ?>
                        <span class="mov-paid-diff">
                            <i class="fa fa-exchange" aria-hidden="true"></i>
                            Pago <?= movimentoE(movimentoMoeda($valorPago)) ?>
                        </span>
                    <?php endif; ?>
                </div>

                <?php if (!empty($movimento['observacao'])): ?>
                    <p class="mov-note"><?= movimentoE($movimento['observacao']) ?></p>
                <?php endif; ?>
            </div>

            <div class="mov-card-right">
                <span class="badge mov-status-badge <?= $status === 'concluido' ? 'badge--success' : 'badge--warning' ?>">
                    <?= movimentoE(movimentoStatusLabel($status)) ?>
                </span>

                <strong class="mov-value mov-value--<?= movimentoE($tipo) ?>">
                    <?= movimentoE($prefixo . movimentoMoeda($valor)) ?>
                </strong>
            </div>

            <div class="mov-card-menu-wrap">
                <button
                    class="mov-menu-trigger"
                    type="button"
                    data-mov-menu-trigger
                    aria-haspopup="true"
                    aria-expanded="false"
                    aria-label="Ações para <?= movimentoE($descricao) ?>"
                    title="Ações"
                >
                    <i class="fa fa-ellipsis-v" aria-hidden="true"></i>
                </button>

                <div class="mov-menu" data-mov-menu role="menu" aria-label="Ações da movimentação">
                    <div class="mov-menu-backdrop" data-mov-menu-close></div>
                    <div class="mov-menu-sheet" role="none">
                        <div class="mov-menu-handle" aria-hidden="true"></div>
                        <div class="mov-menu-head">
                            <span class="mov-menu-title"><?= movimentoE($descricao) ?></span>
                            <span class="mov-menu-sub"><?= movimentoE($statusLabel) ?></span>
                        </div>

                        <button
                            class="mov-menu-item"
                            type="button"
                            role="menuitem"
                            data-mov-toggle="<?= movimentoE($proximoStatus) ?>"
                            data-mov-id="<?= $id ?>"
                        >
                            <i class="fa <?= $proximoStatus === 'concluido' ? 'fa-check-circle-o' : 'fa-undo' ?>" aria-hidden="true"></i>
                            <span><?= $proximoStatus === 'concluido' ? 'Confirmar' : 'Retornar a pendente' ?></span>
                        </button>

                        <?php if ($status === 'pendente'): ?>
                            <button
                                class="mov-menu-item"
                                type="button"
                                role="menuitem"
                                data-mov-edit="<?= $id ?>"
                            >
                                <i class="fa fa-pencil" aria-hidden="true"></i>
                                <span>Editar</span>
                            </button>

                            <button
                                class="mov-menu-item mov-menu-item--danger"
                                type="button"
                                role="menuitem"
                                data-mov-delete="<?= $id ?>"
                                data-mov-delete-label="<?= movimentoE($descricao) ?>"
                            >
                                <i class="fa fa-trash-o" aria-hidden="true"></i>
                                <span>Excluir</span>
                            </button>
                        <?php endif; ?>

                        <button
                            class="mov-menu-item mov-menu-item--cancel"
                            type="button"
                            role="menuitem"
                            data-mov-menu-close
                        >
                            <span>Cancelar</span>
                        </button>
                    </div>
                </div>
            </div>
        </article>
    <?php endforeach; ?>
<?php endif; ?>

