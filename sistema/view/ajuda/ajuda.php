<section class="module-view" data-module-view="ajuda">
    <div class="page-head">
        <div>
            <span class="eyebrow">Sistema</span>
            <h1>Ajuda</h1>
            <p class="page-sub">
                Encontre respostas rápidas e os canais de suporte.
            </p>
        </div>

        <div class="page-actions">
            <a href="#/dashboard" class="btn btn-primary" data-nav-module="dashboard">
                <i class="fa fa-tachometer" aria-hidden="true"></i>
                Ir para o dashboard
            </a>
        </div>
    </div>

    <div class="content-grid content-grid--even">
        <section class="panel">
            <div class="panel-head">
                <span class="panel-title">Perguntas frequentes</span>
                <span class="panel-badge">FAQ</span>
            </div>

            <div class="panel-body">
                <details class="faq-item" open>
                    <summary>Como os módulos são carregados?</summary>
                    <p>
                        Ao clicar em um item do menu, o sistema busca a página do módulo
                        e carrega também seus estilos, scripts e modais. Ao navegar para
                        outro item, as dependências do módulo anterior são removidas.
                    </p>
                </details>

                <details class="faq-item">
                    <summary>Por que o menu recolhe no desktop?</summary>
                    <p>
                        O botão no cabeçalho da barra lateral alterna entre o modo
                        expandido e o compacto. No modo compacto, os submenus aparecem
                        como painéis flutuantes.
                    </p>
                </details>

                <details class="faq-item">
                    <summary>Como cadastrar um novo usuário?</summary>
                    <p>
                        Acesse Cadastros &gt; Usuários e use o botão “Novo usuário”.
                        O formulário é aberto em um modal carregado junto com a página
                        e descartado ao sair do módulo.
                    </p>
                </details>

                <details class="faq-item">
                    <summary>Os dados desta demonstração são salvos?</summary>
                    <p>
                        Não. Os cadastros e filtros servem apenas para validar a
                        estrutura de apresentação dos dados. A persistência deve ser
                        implementada no controle e no model.
                    </p>
                </details>
            </div>
        </section>

        <aside class="panel">
            <div class="panel-head">
                <span class="panel-title">Suporte</span>
            </div>

            <div class="panel-body">
                <div class="summary-list">
                    <div class="summary-row">
                        <span>E-mail</span>
                        <strong>suporte@admoffice.com.br</strong>
                    </div>
                    <div class="summary-row">
                        <span>Atendimento</span>
                        <strong>Seg. a sex., 8h às 18h</strong>
                    </div>
                    <div class="summary-row">
                        <span>Tempo médio</span>
                        <strong>Até 4 horas úteis</strong>
                    </div>
                    <div class="summary-row">
                        <span>Versão</span>
                        <strong>1.0.0</strong>
                    </div>
                </div>

                <a href="mailto:suporte@admoffice.com.br" class="quick-link">
                    <span class="quick-icon">
                        <i class="fa fa-envelope" aria-hidden="true"></i>
                    </span>
                    <span class="quick-body">
                        <strong>Falar com o suporte</strong>
                        <small>Abrir um e-mail para a equipe</small>
                    </span>
                    <i class="fa fa-angle-right quick-arrow" aria-hidden="true"></i>
                </a>

                <a href="#/configuracoes" class="quick-link" data-nav-module="configuracoes">
                    <span class="quick-icon">
                        <i class="fa fa-cog" aria-hidden="true"></i>
                    </span>
                    <span class="quick-body">
                        <strong>Configurações do sistema</strong>
                        <small>Preferências gerais e notificações</small>
                    </span>
                    <i class="fa fa-angle-right quick-arrow" aria-hidden="true"></i>
                </a>
            </div>
        </aside>
    </div>
</section>
