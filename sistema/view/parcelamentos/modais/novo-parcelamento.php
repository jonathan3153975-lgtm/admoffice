<div class="modal-backdrop" id="modalNovoParcelamento" aria-hidden="true">
    <div
        class="modal modal--wide"
        role="dialog"
        aria-modal="true"
        aria-labelledby="modalNovoParcelamentoTitulo"
    >
        <div class="modal-head">
            <div>
                <span class="modal-kicker">Minha administração</span>
                <h2 id="modalNovoParcelamentoTitulo" data-parc-form-title>Registrar parcelamento</h2>
            </div>
            <button class="modal-close" type="button" data-modal-close aria-label="Fechar">
                <i class="fa fa-times" aria-hidden="true"></i>
            </button>
        </div>

        <form id="formNovoParcelamento" novalidate>
            <input type="hidden" name="id" id="parcId" value="" />

            <div class="modal-body">
                <div class="form-grid">
                    <div class="field field--full">
                        <label for="parcDescricao">Descrição</label>
                        <input
                            class="input"
                            id="parcDescricao"
                            name="descricao"
                            type="text"
                            maxlength="160"
                            placeholder="Ex.: Notebook, geladeira..."
                            required
                        />
                    </div>

                    <div class="field">
                        <label for="parcValorOriginal">Valor original</label>
                        <input
                            class="input parc-money"
                            id="parcValorOriginal"
                            name="valor_original"
                            type="text"
                            inputmode="decimal"
                            autocomplete="off"
                            placeholder="0,00"
                            required
                        />
                    </div>

                    <div class="field">
                        <label for="parcValorParcela">Valor da parcela</label>
                        <input
                            class="input parc-money"
                            id="parcValorParcela"
                            name="valor_parcela"
                            type="text"
                            inputmode="decimal"
                            autocomplete="off"
                            placeholder="0,00"
                            required
                        />
                    </div>

                    <div class="field">
                        <label for="parcParcelaAtual">Parcela atual</label>
                        <input
                            class="input"
                            id="parcParcelaAtual"
                            name="parcela_atual"
                            type="number"
                            min="1"
                            max="999"
                            step="1"
                            value="1"
                            required
                        />
                        <span class="field-hint">Número da parcela em andamento.</span>
                    </div>

                    <div class="field">
                        <label for="parcTotalParcelas">Total de parcelas</label>
                        <input
                            class="input"
                            id="parcTotalParcelas"
                            name="total_parcelas"
                            type="number"
                            min="1"
                            max="999"
                            step="1"
                            value="1"
                            required
                        />
                    </div>

                    <div class="field">
                        <label for="parcValorTotal">Valor total</label>
                        <input
                            class="input"
                            id="parcValorTotal"
                            type="text"
                            readonly
                            value="0,00"
                            tabindex="-1"
                        />
                        <span class="field-hint">Calculado automaticamente (parcela × total).</span>
                    </div>

                    <div class="field">
                        <label for="parcDataAplicacao">Data de aplicação</label>
                        <input
                            class="input"
                            id="parcDataAplicacao"
                            name="data_aplicacao"
                            type="date"
                            value="<?= date('Y-m-d') ?>"
                            required
                        />
                        <span class="field-hint">A partir de qual período entra na contabilidade.</span>
                    </div>
                </div>

                <p class="field-hint parc-form-note">
                    A parcela atual é contabilizada no mês da data de aplicação; as seguintes
                    seguem nos meses posteriores.
                </p>
            </div>

            <div class="modal-foot">
                <button class="btn btn-ghost" type="button" data-modal-close>
                    Cancelar
                </button>
                <button class="btn btn-primary" type="submit" data-parc-submit>
                    <i class="fa fa-check" aria-hidden="true"></i>
                    <span data-parc-submit-label>Registrar</span>
                </button>
            </div>
        </form>
    </div>
</div>
