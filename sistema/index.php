<!doctype html>
<html lang='pt-BR'>
    <head>
        <meta charset='UTF-8' />
        <meta name='viewport' content='width=device-width, initial-scale=1.0' />
        <title>{nome da empresa}</title>
        <link rel='stylesheet' href='../public/assets/css/base.css' />
        <link rel="stylesheet" href="../public/assets/fontAwesome/css/font-awesome.min.css">
    </head>
    <body>
        <div class="app-shell">
            <!-- TOPBAR -->
            <header class="topbar">
                
            </header>

            <!-- SIDEBAR -->
            <aside class="sidebar" id="sidebar">
                <div class="sidebar-header">
                    <button class="sidebar-toggle" id="collapseSidebar" title="Expandir/recolher menu">
                        <i class="fa fa-arrow-left fa-lg"></i>
                    </button>
                    <div class="sidebar-title">
                       Menu principal
                    </div>
                </div>
                <hr />
                <div class="sidebar-scroll">
                    <nav class="sidebar-nav" id="sidebarNav">

                        <!-- INDICADOR ANIMADO -->
                        <span class="nav-indicator" id="navIndicator"></span>

                        <a href="#" class="nav-link"
                        data-module="dashboard">
                            <i class="fa fa-tachometer fa-lg"></i>
                            <span class="nav-label">Dashboard</span>
                        </a>

                        <!-- ACCORDION -->
                        <div class="nav-group">
                            <button class="nav-group-button">
                                <i class="fa fa-object-ungroup fa-lg"></i>
                                <span class="nav-label">Cadastros</span>
                                <span class="nav-arrow">▼</span>
                            </button>
                            <div class="submenu">
                                <a href="#" class="nav-link" data-module="usuarios">
                                    <i class="fa fa-user-plus fa-lg"></i>
                                    <span class="nav-label">Usuários</span>
                                </a>

                                <a href="#" class="nav-link"
                                data-module="clientes">
                                    <span class="nav-icon">•</span>
                                    <span class="nav-label">Clientes</span>
                                </a>

                                <a href="#" class="nav-link"
                                data-module="categorias">
                                    <span class="nav-icon">•</span>
                                    <span class="nav-label">Categorias</span>
                                </a>

                            </div>
                        </div>


                    </nav>
                </div>
            </aside>             
        </div>
        <script src="https://code.jquery.com/jquery-4.1.0.js" integrity="sha256-P4IlcYIfOn3YB0zga4ZJhrt/OdwjOrKSQsdxQykVcM4=" crossorigin="anonymous"></script>
        <script src="../public/assets/js/base.js"></script>
        <script>

        </script>
    </body>

</html>