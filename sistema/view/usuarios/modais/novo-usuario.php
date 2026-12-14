<div
    class="modal-backdrop"
    id="modalNovoUsuario"
    aria-hidden="true"
>
    <div
        class="modal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="modalNovoUsuarioTitulo"
    >
        <div class="modal-head">
            <div>
                <span class="modal-kicker">Cadastros</span>
                <h2 id="modalNovoUsuarioTitulo">Novo usuário</h2>
            </div>
            <button
                class="modal-close"
                type="button"
                data-modal-close
                aria-label="Fechar"
            >
                <i class="fa fa-times" aria-hidden="true"></i>
            </button>
        </div>

        <form id="formNovoUsuario">
            <div class="modal-body form-grid">
                <div class="field field--full">
                    <label for="novoUsuarioNome">Nome completo</label>
                    <input
                        class="input"
                        id="novoUsuarioNome"
                        name="nome"
                        type="text"
                        placeholder="Ex.: Joana Ribeiro"
                        required
                    />
                </div>

                <div class="field field--full">
                    <label for="novoUsuarioEmail">E-mail</label>
                    <input
                        class="input"
                        id="novoUsuarioEmail"
                        name="email"
                        type="email"
                        placeholder="nome@empresa.com.br"
                        required
                    />
                </div>

                <div class="field">
                    <label for="novoUsuarioPerfil">Perfil</label>
                    <select class="select" id="novoUsuarioPerfil" name="perfil">
                        <option value="Administrador">Administrador</option>
                        <option value="Financeiro">Financeiro</option>
                        <option value="Comercial" selected>Comercial</option>
                        <option value="Suporte">Suporte</option>
                    </select>
                </div>

                <div class="field">
                    <label for="novoUsuarioStatus">Status</label>
                    <select class="select" id="novoUsuarioStatus" name="status">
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
                    Cadastrar usuário
                </button>
            </div>
        </form>
    </div>
</div>
