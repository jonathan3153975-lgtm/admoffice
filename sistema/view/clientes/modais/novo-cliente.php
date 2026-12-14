<div class="modal-backdrop" id="modalNovoCliente" aria-hidden="true">
    <div
        class="modal modal--wide"
        role="dialog"
        aria-modal="true"
        aria-labelledby="modalNovoClienteTitulo"
    >
        <div class="modal-head">
            <div>
                <span class="modal-kicker">Cadastros</span>
                <h2 id="modalNovoClienteTitulo">Novo cliente</h2>
            </div>
            <button class="modal-close" type="button" data-modal-close aria-label="Fechar">
                <i class="fa fa-times" aria-hidden="true"></i>
            </button>
        </div>

        <form id="formNovoCliente">
            <div class="modal-body form-grid">
                <div class="field field--full">
                    <label for="novoClienteNome">Nome / razão social</label>
                    <input
                        class="input"
                        id="novoClienteNome"
                        name="nome"
                        type="text"
                        placeholder="Ex.: Comercial Horizonte"
                        required
                    />
                </div>

                <div class="field">
                    <label for="novoClienteDocumento">Documento</label>
                    <input
                        class="input"
                        id="novoClienteDocumento"
                        name="documento"
                        type="text"
                        placeholder="CPF ou CNPJ"
                        required
                    />
                </div>

                <div class="field">
                    <label for="novoClienteTipo">Tipo</label>
                    <select class="select" id="novoClienteTipo" name="tipo">
                        <option value="PJ" selected>Pessoa jurídica</option>
                        <option value="PF">Pessoa física</option>
                    </select>
                </div>

                <div class="field">
                    <label for="novoClienteCidade">Cidade / UF</label>
                    <input
                        class="input"
                        id="novoClienteCidade"
                        name="cidade"
                        type="text"
                        placeholder="Ex.: São Paulo/SP"
                        required
                    />
                </div>

                <div class="field">
                    <label for="novoClienteStatus">Status</label>
                    <select class="select" id="novoClienteStatus" name="status">
                        <option value="Ativo" selected>Ativo</option>
                        <option value="Pendente">Pendente</option>
                        <option value="Inativo">Inativo</option>
                    </select>
                </div>
            </div>

            <div class="modal-foot">
                <button class="btn btn-ghost" type="button" data-modal-close>
                    Cancelar
                </button>
                <button class="btn btn-primary" type="submit">
                    <i class="fa fa-check" aria-hidden="true"></i>
                    Cadastrar cliente
                </button>
            </div>
        </form>
    </div>
</div>
