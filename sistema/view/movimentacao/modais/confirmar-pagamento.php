<div class="modal-backdrop" id="modalConfirmarPagamento" aria-hidden="true">
    <div
        class="modal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="modalConfirmarPagamentoTitulo"
    >
        <div class="modal-head">
            <div>
                <span class="modal-kicker">Movimentação</span>
                <h2 id="modalConfirmarPagamentoTitulo">Confirmar pagamento</h2>
            </div>
            <button class="modal-close" type="button" data-modal-close aria-label="Fechar">
                <i class="fa fa-times" aria-hidden="true"></i>
            </button>
        </div>

        <form id="formConfirmarPagamento" novalidate>
            <input type="hidden" id="confMovId" value="" />

            <div class="modal-body">
                <p class="mov-conf-desc" data-conf-desc></p>

                <div class="mov-conf-summary">
                    <div class="mov-conf-line">
                        <span>Valor previsto</span>
                        <strong data-conf-previsto>R$ 0,00</strong>
                    </div>

                    <div class="field">
                        <label for="confValorPago">Valor pago</label>
                        <input
                            class="input"
                            id="confValorPago"
                            type="text"
                            inputmode="decimal"
                            autocomplete="off"
                            placeholder="0,00"
                            required
                        />
                    </div>
                </div>

                <p class="field-hint">
                    O valor pago pode ser diferente do previsto por juros, acréscimos ou
                    descontos. Ambos os valores ficam registrados na contabilidade.
                </p>
            </div>

            <div class="modal-foot">
                <button class="btn btn-ghost" type="button" data-modal-close>
                    Cancelar
                </button>
                <button class="btn btn-primary" type="submit" data-conf-submit>
                    <i class="fa fa-check" aria-hidden="true"></i>
                    Confirmar pagamento
                </button>
            </div>
        </form>
    </div>
</div>
