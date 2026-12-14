<?php /* Página de demonstração — preferências não persistidas. */ ?>
<section class="module-view" data-module-view="configuracoes">
    <div class="page-head">
        <div>
            <span class="eyebrow">Sistema</span>
            <h1>Configurações</h1>
            <p class="page-sub">
                Ajuste preferências gerais, aparência e notificações.
            </p>
        </div>

        <div class="page-actions">
            <button class="btn btn-ghost" type="button" data-settings-reset>
                <i class="fa fa-undo" aria-hidden="true"></i>
                Restaurar
            </button>
            <button class="btn btn-primary" type="button" data-settings-save>
                <i class="fa fa-check" aria-hidden="true"></i>
                Salvar alterações
            </button>
        </div>
    </div>

    <div class="content-grid content-grid--wide">
        <section class="panel">
            <div class="tabs" role="tablist" aria-label="Seções de configuração">
                <button class="tab is-active" type="button" role="tab" aria-selected="true" data-tab="geral">
                    Geral
                </button>
                <button class="tab" type="button" role="tab" aria-selected="false" data-tab="aparencia">
                    Aparência
                </button>
                <button class="tab" type="button" role="tab" aria-selected="false" data-tab="notificacoes">
                    Notificações
                </button>
            </div>

            <div class="tab-panel is-active" data-tab-panel="geral" role="tabpanel">
                <form class="panel-body settings-form">
                    <div class="form-grid">
                        <div class="field field--full">
                            <label for="configEmpresa">Nome da empresa</label>
                            <input class="input" id="configEmpresa" type="text" value="AdmOffice" />
                        </div>
                        <div class="field">
                            <label for="configEmail">E-mail principal</label>
                            <input class="input" id="configEmail" type="email" value="contato@admoffice.com.br" />
                        </div>
                        <div class="field">
                            <label for="configFuso">Fuso horário</label>
                            <select class="select" id="configFuso">
                                <option selected>America/Sao_Paulo (GMT-3)</option>
                                <option>America/Manaus (GMT-4)</option>
                                <option>America/Rio_Branco (GMT-5)</option>
                            </select>
                        </div>
                        <div class="field">
                            <label for="configIdioma">Idioma</label>
                            <select class="select" id="configIdioma">
                                <option selected>Português (Brasil)</option>
                                <option>English (US)</option>
                                <option>Español</option>
                            </select>
                        </div>
                        <div class="field">
                            <label for="configMoeda">Moeda</label>
                            <select class="select" id="configMoeda">
                                <option selected>Real (BRL)</option>
                                <option>Dólar (USD)</option>
                                <option>Euro (EUR)</option>
                            </select>
                        </div>
                    </div>
                </form>
            </div>

            <div class="tab-panel" data-tab-panel="aparencia" role="tabpanel">
                <div class="panel-body settings-form">
                    <div class="setting-row">
                        <div class="setting-info">
                            <strong>Iniciar com menu recolhido</strong>
                            <small>Mantém a barra lateral compacta ao carregar o sistema.</small>
                        </div>
                        <label class="switch">
                            <input type="checkbox" checked />
                            <span class="switch-track" aria-hidden="true"></span>
                            <span class="sr-only">Iniciar com menu recolhido</span>
                        </label>
                    </div>

                    <div class="setting-row">
                        <div class="setting-info">
                            <strong>Animações de interface</strong>
                            <small>Ativa transições suaves entre páginas e componentes.</small>
                        </div>
                        <label class="switch">
                            <input type="checkbox" checked />
                            <span class="switch-track" aria-hidden="true"></span>
                            <span class="sr-only">Animações de interface</span>
                        </label>
                    </div>

                    <div class="setting-row">
                        <div class="setting-info">
                            <strong>Modo compacto</strong>
                            <small>Reduz o espaçamento das tabelas e formulários.</small>
                        </div>
                        <label class="switch">
                            <input type="checkbox" />
                            <span class="switch-track" aria-hidden="true"></span>
                            <span class="sr-only">Modo compacto</span>
                        </label>
                    </div>

                    <div class="field">
                        <label for="configDensidade">Densidade padrão das tabelas</label>
                        <select class="select" id="configDensidade">
                            <option selected>Confortável</option>
                            <option>Compacta</option>
                            <option>Ampla</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="tab-panel" data-tab-panel="notificacoes" role="tabpanel">
                <div class="panel-body settings-form">
                    <div class="setting-row">
                        <div class="setting-info">
                            <strong>Novos usuários</strong>
                            <small>Receber um resumo quando um acesso for criado.</small>
                        </div>
                        <label class="switch">
                            <input type="checkbox" checked />
                            <span class="switch-track" aria-hidden="true"></span>
                            <span class="sr-only">Notificar novos usuários</span>
                        </label>
                    </div>

                    <div class="setting-row">
                        <div class="setting-info">
                            <strong>Vendas e pagamentos</strong>
                            <small>Alertas de pedidos pagos, pendentes e cancelados.</small>
                        </div>
                        <label class="switch">
                            <input type="checkbox" checked />
                            <span class="switch-track" aria-hidden="true"></span>
                            <span class="sr-only">Notificar vendas e pagamentos</span>
                        </label>
                    </div>

                    <div class="setting-row">
                        <div class="setting-info">
                            <strong>Resumo semanal</strong>
                            <small>Enviar indicadores consolidados toda segunda-feira.</small>
                        </div>
                        <label class="switch">
                            <input type="checkbox" />
                            <span class="switch-track" aria-hidden="true"></span>
                            <span class="sr-only">Notificar resumo semanal</span>
                        </label>
                    </div>

                    <div class="field">
                        <label for="configEmailNotificacao">E-mail para notificações</label>
                        <input
                            class="input"
                            id="configEmailNotificacao"
                            type="email"
                            value="notificacoes@admoffice.com.br"
                        />
                    </div>
                </div>
            </div>
        </section>

        <aside class="panel">
            <div class="panel-head">
                <span class="panel-title">Sobre o sistema</span>
            </div>

            <div class="panel-body">
                <div class="summary-list">
                    <div class="summary-row">
                        <span>Versão</span>
                        <strong>1.0.0</strong>
                    </div>
                    <div class="summary-row">
                        <span>Ambiente</span>
                        <strong>Local</strong>
                    </div>
                    <div class="summary-row">
                        <span>Módulos</span>
                        <strong>8</strong>
                    </div>
                    <div class="summary-row">
                        <span>Última atualização</span>
                        <strong>11/12/2026</strong>
                    </div>
                </div>

                <p class="settings-note">
                    As configurações desta tela são demonstrativas e não são persistidas.
                    Utilize este modelo para integrar o controle e o model definitivos.
                </p>
            </div>
        </aside>
    </div>
</section>
