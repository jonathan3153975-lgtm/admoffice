<?php
/**
 * Base da aplicação derivada da URL atual.
 *
 * Assim os assets funcionam mesmo quando a URL não termina em barra
 * (ex.: "/sistema") ou quando o sistema está em um subdiretório.
 */
$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$requestPath = str_replace('\\', '/', $requestPath);

if (preg_match('#/(?:index|default)\.(?:php|html?)(?:/.*)?$#i', $requestPath)) {
    $appBase = preg_replace('#/(?:index|default)\.(?:php|html?).*$#i', '/', $requestPath);
} elseif (substr($requestPath, -1) === '/') {
    $appBase = $requestPath;
} else {
    $lastSegment = substr($requestPath, strrpos($requestPath, '/') + 1);
    $appBase = strpos($lastSegment, '.') === false
        ? $requestPath . '/'
        : preg_replace('#[^/]+$#', '', $requestPath);
}

$appBase = $appBase ?: '/';
$appParent = dirname(rtrim($appBase, '/'));

if ($appParent === '.' || $appParent === '\\') {
    $appParent = '';
}

$publicBase = rtrim($appParent, '/') . '/public/';
$appBaseAttr = htmlspecialchars($appBase, ENT_QUOTES, 'UTF-8');
$publicBaseAttr = htmlspecialchars($publicBase, ENT_QUOTES, 'UTF-8');

/**
 * Cache-busting simples para os assets do shell.
 * Garante que alterações em CSS/JS cheguem ao navegador sem hard refresh.
 */
$assetVersion = static function (string $path): string {
    $time = @filemtime($path);

    return $time ? (string) $time : '1';
};
?>
<!doctype html>
<html lang="pt-BR">
    <head>
        <meta charset="UTF-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1.0" />
        <title>{nome da empresa}</title>
        <link rel="icon" href="data:," />

        <link rel="stylesheet" href="<?= $publicBaseAttr ?>assets/css/base.css?v=<?= $assetVersion(__DIR__ . '/../public/assets/css/base.css') ?>" />
        <link rel="stylesheet" href="<?= $publicBaseAttr ?>assets/css/components.css?v=<?= $assetVersion(__DIR__ . '/../public/assets/css/components.css') ?>" />
        <link rel="stylesheet" href="<?= $publicBaseAttr ?>assets/fontAwesome/css/font-awesome.min.css" />
    </head>
    <body data-base="<?= $appBaseAttr ?>">
        <div class="app-shell">
            <!-- ==================================================
                 TOPBAR
            =================================================== -->
            <header class="topbar">
                <div class="topbar-left">
                    <button
                        class="topbar-menu-btn"
                        id="topbarMenuBtn"
                        type="button"
                        aria-label="Abrir menu"
                        aria-controls="sidebar"
                        aria-expanded="false"
                    >
                        <i class="fa fa-bars" aria-hidden="true"></i>
                    </button>

                    <a
                        href="#/dashboard"
                        class="brand"
                        data-nav-module="dashboard"
                        aria-label="{nome da empresa}"
                    >
                        <span class="brand-mark" aria-hidden="true">
                            <i class="fa fa-cubes"></i>
                        </span>
                        <span class="brand-text">
                            <strong>{nome da empresa}</strong>
                            <span>Painel administrativo</span>
                        </span>
                    </a>
                </div>

                <div class="topbar-actions">
                    <!-- Área reservada para ações globais -->
                    <div class="user-menu" id="userMenu">
                        <button
                            class="user-btn"
                            id="userMenuBtn"
                            type="button"
                            aria-haspopup="true"
                            aria-expanded="false"
                            aria-controls="userDropdown"
                        >
                            <span class="user-avatar" aria-hidden="true">US</span>
                            <span class="user-meta">
                                <span class="user-name">Nome do usuário</span>
                                <span class="user-role">Administrador</span>
                            </span>
                            <i class="fa fa-chevron-down user-caret" aria-hidden="true"></i>
                        </button>

                        <!-- Dropdown de dados do usuário (em desenvolvimento) -->
                        <div
                            class="user-dropdown"
                            id="userDropdown"
                            role="menu"
                            aria-labelledby="userMenuBtn"
                        >
                            <div class="dropdown-head">
                                <span class="dropdown-avatar" aria-hidden="true">US</span>
                                <span class="dropdown-ident">
                                    <strong>Nome do usuário</strong>
                                    <small>usuario@empresa.com.br</small>
                                </span>
                            </div>

                            <div class="dropdown-body">
                                <a href="#" class="dropdown-item" role="menuitem">
                                    <i class="fa fa-user-o" aria-hidden="true"></i>
                                    Meu perfil
                                </a>
                                <a href="#" class="dropdown-item" role="menuitem">
                                    <i class="fa fa-sliders" aria-hidden="true"></i>
                                    Preferências
                                </a>
                                <a href="#" class="dropdown-item" role="menuitem">
                                    <i class="fa fa-shield" aria-hidden="true"></i>
                                    Segurança
                                </a>
                            </div>

                            <div class="dropdown-foot">
                                <a href="#" class="dropdown-item" role="menuitem">
                                    <i class="fa fa-sign-out" aria-hidden="true"></i>
                                    Sair do sistema
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            <!-- ==================================================
                 SIDEBAR
            =================================================== -->
            <aside class="sidebar" id="sidebar" aria-label="Menu principal">
                <div class="sidebar-head">
                    <span class="sidebar-label">Menu principal</span>
                    <button
                        class="collapse-btn"
                        id="collapseSidebar"
                        type="button"
                        aria-label="Recolher menu"
                        aria-expanded="true"
                        aria-controls="sidebar"
                        title="Recolher / expandir menu"
                    >
                        <i class="fa fa-angle-double-left" aria-hidden="true"></i>
                    </button>
                </div>

                <div class="sidebar-scroll">
                    <nav class="sidebar-nav" id="sidebarNav">
                        <a
                            href="#/dashboard"
                            class="nav-link active"
                            data-module="dashboard"
                            data-page="view/dashboard/dashboard.php"
                            data-styles="view/dashboard/dashboard.css"
                            data-scripts="view/dashboard/dashboard.js"
                            data-label="Dashboard"
                            title="Dashboard"
                            aria-current="page"
                        >
                            <i class="fa fa-tachometer" aria-hidden="true"></i>
                            <span class="nav-label">Dashboard</span>
                        </a>

                        <div class="nav-section">Pessoal</div>

                        <div class="nav-group">
                            <button
                                class="nav-group-button"
                                type="button"
                                data-label="Minha administração"
                                title="Minha administração"
                                aria-expanded="false"
                            >
                                <i class="fa fa-user-circle-o" aria-hidden="true"></i>
                                <span class="nav-label">Minha administração</span>
                                <i class="fa fa-chevron-down nav-arrow" aria-hidden="true"></i>
                            </button>

                            <div class="submenu">
                                <div class="submenu-inner">
                                    <a
                                        href="#/movimentacao"
                                        class="nav-link"
                                        data-module="movimentacao"
                                        data-page="view/movimentacao/movimentacao.php"
                                        data-styles="view/movimentacao/movimentacao.css"
                                        data-scripts="view/movimentacao/movimentacao.js"
                                        data-modals="view/movimentacao/modais/novo-movimento.php, view/movimentacao/modais/confirmar-pagamento.php"
                                        data-label="Movimentação"
                                        title="Movimentação"
                                    >
                                        <span class="nav-label">Movimentação</span>
                                    </a>
                                    <a
                                        href="#/parcelamentos"
                                        class="nav-link"
                                        data-module="parcelamentos"
                                        data-page="view/parcelamentos/parcelamentos.php"
                                        data-styles="view/parcelamentos/parcelamentos.css"
                                        data-scripts="view/parcelamentos/parcelamentos.js"
                                        data-modals="view/parcelamentos/modais/novo-parcelamento.php, view/parcelamentos/modais/detalhes-parcelamento.php"
                                        data-label="Parcelamentos"
                                        title="Parcelamentos"
                                    >
                                        <span class="nav-label">Parcelamentos</span>
                                    </a>
                                    <a
                                        href="#/admin-config"
                                        class="nav-link"
                                        data-module="admin-config"
                                        data-page="view/admin-config/admin-config.php"
                                        data-styles="view/admin-config/admin-config.css"
                                        data-scripts="view/admin-config/admin-config.js"
                                        data-label="Configurações"
                                        title="Configurações"
                                    >
                                        <span class="nav-label">Configurações</span>
                                    </a>
                                </div>
                            </div>
                        </div>

                        <div class="nav-group">
                            <button
                                class="nav-group-button"
                                type="button"
                                data-label="Treinamentos"
                                title="Treinamentos"
                                aria-expanded="false"
                            >
                                <i class="fa fa-heartbeat" aria-hidden="true"></i>
                                <span class="nav-label">Treinamentos</span>
                                <i class="fa fa-chevron-down nav-arrow" aria-hidden="true"></i>
                            </button>

                            <div class="submenu">
                                <div class="submenu-inner">
                                    <a
                                        href="#/meus-treinamentos"
                                        class="nav-link"
                                        data-module="meus-treinamentos"
                                        data-page="view/meus-treinamentos/meus-treinamentos.php"
                                        data-styles="view/meus-treinamentos/meus-treinamentos.css"
                                        data-label="Meus treinamentos"
                                        title="Meus treinamentos"
                                    >
                                        <span class="nav-label">Meus treinamentos</span>
                                    </a>
                                    <a
                                        href="#/minhas-rotinas"
                                        class="nav-link"
                                        data-module="minhas-rotinas"
                                        data-page="view/minhas-rotinas/minhas-rotinas.php"
                                        data-styles="view/minhas-rotinas/minhas-rotinas.css"
                                        data-scripts="../public/assets/js/vendor/body-muscles/body-muscles.umd.min.js, ../public/assets/js/treino-body-map.js, view/minhas-rotinas/minhas-rotinas.js"
                                        data-modals="view/minhas-rotinas/modais/nova-rotina.php, view/minhas-rotinas/modais/serie.php, view/minhas-rotinas/modais/adicionar-exercicio-rotina.php, view/minhas-rotinas/modais/detalhes-treino.php, view/minhas-rotinas/modais/mapa-exercicio.php"
                                        data-label="Minhas rotinas"
                                        title="Minhas rotinas"
                                    >
                                        <span class="nav-label">Minhas rotinas</span>
                                    </a>
                                    <a
                                        href="#/exercicios"
                                        class="nav-link"
                                        data-module="exercicios"
                                        data-page="view/exercicios/exercicios.php"
                                        data-styles="view/exercicios/exercicios.css"
                                        data-scripts="../public/assets/js/vendor/body-muscles/body-muscles.umd.min.js, ../public/assets/js/treino-body-map.js, view/exercicios/exercicios.js"
                                        data-modals="view/exercicios/modais/novo-exercicio.php, view/exercicios/modais/novo-grupo.php, view/exercicios/modais/novo-equipamento.php"
                                        data-label="Configurações"
                                        title="Configurações de treinamentos"
                                    >
                                        <span class="nav-label">Configurações</span>
                                    </a>
                                </div>
                            </div>
                        </div>

                        <div class="nav-section">Cadastros</div>

                        <div class="nav-group">
                            <button
                                class="nav-group-button"
                                type="button"
                                data-label="Cadastros"
                                title="Cadastros"
                                aria-expanded="false"
                            >
                                <i class="fa fa-object-ungroup" aria-hidden="true"></i>
                                <span class="nav-label">Cadastros</span>
                                <i class="fa fa-chevron-down nav-arrow" aria-hidden="true"></i>
                            </button>

                            <div class="submenu">
                                <div class="submenu-inner">
                                    <a
                                        href="#/usuarios"
                                        class="nav-link"
                                        data-module="usuarios"
                                        data-page="view/usuarios/usuarios.php"
                                        data-styles="view/usuarios/usuarios.css"
                                        data-scripts="view/usuarios/usuarios.js, view/usuarios/usuarios.filtros.js"
                                        data-modals="view/usuarios/modais/novo-usuario.php"
                                        data-label="Usuários"
                                        title="Usuários"
                                    >
                                        <span class="nav-label">Usuários</span>
                                    </a>
                                    <a
                                        href="#/clientes"
                                        class="nav-link"
                                        data-module="clientes"
                                        data-page="view/clientes/clientes.php"
                                        data-styles="view/clientes/clientes.css"
                                        data-scripts="view/clientes/clientes.js"
                                        data-modals="view/clientes/modais/novo-cliente.php"
                                        data-label="Clientes"
                                        title="Clientes"
                                    >
                                        <span class="nav-label">Clientes</span>
                                    </a>
                                    <a
                                        href="#/categorias"
                                        class="nav-link"
                                        data-module="categorias"
                                        data-page="view/categorias/categorias.php"
                                        data-styles="view/categorias/categorias.css"
                                        data-scripts="view/categorias/categorias.js"
                                        data-label="Categorias"
                                        title="Categorias"
                                    >
                                        <span class="nav-label">Categorias</span>
                                    </a>
                                </div>
                            </div>
                        </div>

                        <div class="nav-section">Análise</div>

                        <div class="nav-group">
                            <button
                                class="nav-group-button"
                                type="button"
                                data-label="Relatórios"
                                title="Relatórios"
                                aria-expanded="false"
                            >
                                <i class="fa fa-bar-chart" aria-hidden="true"></i>
                                <span class="nav-label">Relatórios</span>
                                <i class="fa fa-chevron-down nav-arrow" aria-hidden="true"></i>
                            </button>

                            <div class="submenu">
                                <div class="submenu-inner">
                                    <a
                                        href="#/vendas"
                                        class="nav-link"
                                        data-module="vendas"
                                        data-page="view/vendas/vendas.php"
                                        data-styles="view/vendas/vendas.css"
                                        data-scripts="view/vendas/vendas.js"
                                        data-label="Vendas"
                                        title="Vendas"
                                    >
                                        <span class="nav-label">Vendas</span>
                                    </a>
                                    <a
                                        href="#/financeiro"
                                        class="nav-link"
                                        data-module="financeiro"
                                        data-page="view/financeiro/financeiro.php"
                                        data-scripts="view/financeiro/financeiro.js"
                                        data-label="Financeiro"
                                        title="Financeiro"
                                    >
                                        <span class="nav-label">Financeiro</span>
                                    </a>
                                </div>
                            </div>
                        </div>

                        <div class="nav-section">Sistema</div>

                        <a
                            href="#/configuracoes"
                            class="nav-link"
                            data-module="configuracoes"
                            data-page="view/configuracoes/configuracoes.php"
                            data-styles="view/configuracoes/configuracoes.css"
                            data-scripts="view/configuracoes/configuracoes.js"
                            data-label="Configurações"
                            title="Configurações"
                        >
                            <i class="fa fa-cog" aria-hidden="true"></i>
                            <span class="nav-label">Configurações</span>
                        </a>

                        <a
                            href="#/ajuda"
                            class="nav-link"
                            data-module="ajuda"
                            data-page="view/ajuda/ajuda.php"
                            data-label="Ajuda"
                            title="Ajuda"
                        >
                            <i class="fa fa-life-ring" aria-hidden="true"></i>
                            <span class="nav-label">Ajuda</span>
                        </a>
                    </nav>
                </div>

                <div class="sidebar-foot">
                    <span class="status-dot" aria-hidden="true"></span>
                    <span class="foot-text">v1.0.0 &middot; Ambiente local</span>
                </div>
            </aside>

            <!-- Overlay do menu no mobile -->
            <div class="sidebar-overlay" id="sidebarOverlay"></div>

            <!-- ==================================================
                 ÁREA PRINCIPAL
            =================================================== -->
            <div class="app-main">
                <main
                    class="content"
                    id="moduleContent"
                    aria-live="polite"
                    aria-busy="true"
                >
                    <div class="module-loading" role="status">
                        <div class="skeleton skeleton--title"></div>
                        <div class="skeleton skeleton--sub"></div>
                        <div class="skeleton-grid">
                            <div class="skeleton skeleton--card"></div>
                            <div class="skeleton skeleton--card"></div>
                            <div class="skeleton skeleton--card"></div>
                        </div>
                        <div class="skeleton skeleton--panel"></div>
                        <span class="sr-only">Carregando módulo...</span>
                    </div>

                    <noscript>
                        <div class="module-error">
                            <span class="module-error-icon">
                                <i class="fa fa-exclamation-triangle" aria-hidden="true"></i>
                            </span>
                            <h2>JavaScript desabilitado</h2>
                            <p>
                                Os módulos do sistema são carregados dinamicamente.
                                Habilite o JavaScript no navegador para continuar.
                            </p>
                        </div>
                    </noscript>
                </main>

                <!-- ==============================================
                     RODAPÉ
                =============================================== -->
                <footer class="footer">
                    <div class="footer-left">
                        <span class="status-dot" aria-hidden="true"></span>
                        <span>&copy; <?= date('Y') ?> {nome da empresa}</span>
                    </div>

                    <div class="footer-right">
                        <span class="footer-resource" id="footerResources">
                            Carregando módulo...
                        </span>
                        <span class="footer-sep" aria-hidden="true"></span>
                        <span class="footer-status">
                            <span class="status-dot" aria-hidden="true"></span>
                            Sistema online
                        </span>
                        <span class="footer-sep" aria-hidden="true"></span>
                        <span>v1.0.0</span>
                    </div>
                </footer>
            </div>
        </div>

        <!-- Modais carregados sob demanda por módulo -->
        <div id="modalRoot"></div>

        <!-- Notificações globais -->
        <div class="toast-stack" id="toastStack" aria-live="polite"></div>

        <script
            src="https://code.jquery.com/jquery-4.1.0.js"
            integrity="sha256-P4IlcYIfOn3YB0zga4ZJhrt/OdwjOrKSQsdxQykVcM4="
            crossorigin="anonymous"
        ></script>
        <script src="<?= $publicBaseAttr ?>assets/js/vendor/sweetalert2/sweetalert2.all.min.js?v=<?= $assetVersion(__DIR__ . '/../public/assets/js/vendor/sweetalert2/sweetalert2.all.min.js') ?>"></script>
        <script src="<?= $publicBaseAttr ?>assets/js/base.js?v=<?= $assetVersion(__DIR__ . '/../public/assets/js/base.js') ?>"></script>
    </body>
</html>

