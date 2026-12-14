<?php
require_once __DIR__ . '/../../../model/movimento_pessoal.php';
require_once __DIR__ . '/../../../model/movimento_categoria.php';

$categoriasEntrada = movCategoriaOpcoesParaTipo('entrada');
$categoriasSaida = movCategoriaOpcoesParaTipo('saida');
?>
<div class="modal-backdrop" id="modalNovoMovimento" aria-hidden="true">
    <div
        class="modal modal--wide"
        role="dialog"
        aria-modal="true"
        aria-labelledby="modalNovoMovimentoTitulo"
    >
        <div class="modal-head">
            <div>
                <span class="modal-kicker">Minha administração</span>
                <h2 id="modalNovoMovimentoTitulo" data-mov-form-title>Registrar movimentação</h2>
            </div>
            <button class="modal-close" type="button" data-modal-close aria-label="Fechar">
                <i class="fa fa-times" aria-hidden="true"></i>
            </button>
        </div>

        <form id="formNovoMovimento" novalidate>
            <input type="hidden" name="id" id="movId" value="" />
            <div class="modal-body">
                <div class="form-grid mov-form-grid">
                    <!-- Linha 1: Data (largura mínima) + Descrição -->
                    <div class="field field--data">
                        <label for="movData">Data</label>
                        <input
                            class="input"
                            id="movData"
                            name="data"
                            type="date"
                            value="<?= date('Y-m-d') ?>"
                            required
                        />
                    </div>

                    <div class="field field--desc">
                        <label for="movDescricao">Descrição</label>
                        <input
                            class="input"
                            id="movDescricao"
                            name="descricao"
                            type="text"
                            maxlength="160"
                            placeholder="Ex.: Salário, aluguel, mercado..."
                            required
                        />
                    </div>

                    <!-- Linha 2: Tipo + Status -->
                    <div class="field">
                        <span class="field-label">Tipo</span>
                        <div class="mov-segmented mov-segmented--tipo" data-mov-segmented="tipo">
                            <span class="mov-segmented-indicator" aria-hidden="true"></span>
                            <label class="mov-segmented-option">
                                <input type="radio" name="tipo" value="entrada" checked />
                                <span><i class="fa fa-arrow-down" aria-hidden="true"></i>Entrada</span>
                            </label>
                            <label class="mov-segmented-option">
                                <input type="radio" name="tipo" value="saida" />
                                <span><i class="fa fa-arrow-up" aria-hidden="true"></i>Saída</span>
                            </label>
                        </div>
                    </div>

                    <div class="field">
                        <span class="field-label">Status</span>
                        <div class="mov-segmented mov-segmented--status" data-mov-segmented="status">
                            <span class="mov-segmented-indicator" aria-hidden="true"></span>
                            <label class="mov-segmented-option">
                                <input type="radio" name="status" value="pendente" checked />
                                <span><i class="fa fa-clock-o" aria-hidden="true"></i>Pendente</span>
                            </label>
                            <label class="mov-segmented-option">
                                <input type="radio" name="status" value="concluido" />
                                <span><i class="fa fa-check" aria-hidden="true"></i>Concluído</span>
                            </label>
                        </div>
                    </div>

                    <!-- Linha 3: Categoria + Subcategoria -->
                    <div class="field">
                        <label for="movCategoria">Categoria</label>
                        <select class="select" id="movCategoria" name="categoria_id" data-mov-categoria>
                            <option value="">Sem categoria</option>
                            <?php foreach ($categoriasEntrada as $cat): ?>
                                <option value="<?= (int) $cat['id'] ?>" data-tipo="<?= movimentoE($cat['tipo']) ?>">
                                    <?= movimentoE($cat['nome']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="field">
                        <label for="movSubcategoria">Subcategoria</label>
                        <select class="select" id="movSubcategoria" name="subcategoria_id" data-mov-subcategoria disabled>
                            <option value="">Selecione uma categoria</option>
                        </select>
                    </div>

                    <!-- Linha 4: Valor + Forma de pagamento -->
                    <div class="field">
                        <label for="movValor">Valor</label>
                        <div class="mov-money-input">
                            <span class="mov-money-prefix">R$</span>
                            <input
                                class="input"
                                id="movValor"
                                name="valor"
                                type="text"
                                inputmode="decimal"
                                autocomplete="off"
                                placeholder="0,00"
                                required
                            />
                        </div>
                    </div>

                    <div class="field">
                        <label for="movForma">Forma de pagamento</label>
                        <select class="select" id="movForma" name="forma_pagamento">
                            <option value="">Não informar</option>
                            <?php foreach (movimentoFormasPagamento() as $forma): ?>
                                <option value="<?= movimentoE($forma) ?>"><?= movimentoE($forma) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Recorrência -->
                    <div class="field field--full mov-rec-field">
                        <div class="mov-rec-row">
                            <label class="mov-switch" for="movRecorrente">
                                <input
                                    type="checkbox"
                                    id="movRecorrente"
                                    name="recorrente"
                                    value="1"
                                    data-mov-recorrente
                                />
                                <span class="mov-switch-track" aria-hidden="true">
                                    <span class="mov-switch-thumb"></span>
                                </span>
                                <span class="mov-switch-text">Movimentação recorrente</span>
                            </label>

                            <div class="mov-rec-periodicidade" data-mov-recorrencia-extra hidden>
                                <label class="field-label" for="movPeriodicidade">Periodicidade</label>
                                <select class="select" id="movPeriodicidade" name="periodicidade">
                                    <option value="mensal">Mensal</option>
                                    <option value="trimestral">Trimestral</option>
                                    <option value="semestral">Semestral</option>
                                    <option value="anual">Anual</option>
                                </select>
                            </div>
                        </div>
                        <p class="field-hint">
                            A primeira ocorrência é registrada agora. As próximas aparecem como aviso
                            nos períodos seguintes, com opção de incluir ou não.
                        </p>
                    </div>

                    <div class="field field--full">
                        <label for="movObservacao">Observação</label>
                        <input
                            class="input"
                            id="movObservacao"
                            name="observacao"
                            type="text"
                            maxlength="255"
                            placeholder="Opcional"
                        />
                    </div>
                </div>
            </div>

            <div class="modal-foot">
                <button class="btn btn-ghost" type="button" data-modal-close>
                    Cancelar
                </button>
                <button class="btn btn-primary" type="submit" data-mov-submit>
                    <i class="fa fa-check" aria-hidden="true"></i>
                    <span data-mov-submit-label>Registrar</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    // Dados de categorias por tipo para uso pelo JS do módulo (sem nova requisição no abrir).
    window.__MOV_CATEGORIAS__ = {
        entrada: <?= json_encode($categoriasEntrada, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
        saida: <?= json_encode($categoriasSaida, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>
    };
</script>
