$(function () {
    "use strict";

    /* ============================================================
       1. ELEMENTOS GLOBAIS
       ============================================================ */
    const $body = $("body");
    const $sidebar = $("#sidebar");
    const $overlay = $("#sidebarOverlay");
    const $collapseButton = $("#collapseSidebar");
    const $menuButton = $("#topbarMenuBtn");
    const $userMenu = $("#userMenu");
    const $userButton = $("#userMenuBtn");
    const $sidebarScroll = $sidebar.find(".sidebar-scroll");
    const $groups = $sidebar.find(".nav-group");
    const $groupButtons = $groups.find(".nav-group-button");
    const $moduleContent = $("#moduleContent");
    const $footerResources = $("#footerResources");
    const $modalRoot = $("#modalRoot");
    const $toastStack = $("#toastStack");

    const desktop = window.matchMedia("(min-width: 1025px)");
    const baseTitle = document.title;

    if (!$sidebar.length || !$moduleContent.length) {
        return;
    }

    const isDesktop = function () {
        return desktop.matches;
    };

    /**
     * Diretório do index.php no servidor.
     *
     * Evita depender de caminhos relativos quando o sistema é acessado por
     * uma URL sem barra final, por alias ou por um subdiretório.
     */
    function detectBaseUrl() {
        const configurado = String($body.attr("data-base") || "").trim();

        if (configurado) {
            try {
                const url = new URL(configurado, document.baseURI);
                return url.pathname.charAt(url.pathname.length - 1) === "/"
                    ? url.pathname
                    : url.pathname + "/";
            } catch (error) {
                /* Usa a detecção automática. */
            }
        }

        const path = window.location.pathname || "/";

        if (/\/(?:index|default)\.(?:php|html?)$/i.test(path)) {
            return path.replace(/[^/]+$/, "");
        }

        if (path.charAt(path.length - 1) === "/") {
            return path;
        }

        const ultimo = path.substring(path.lastIndexOf("/") + 1);

        if (ultimo.indexOf(".") === -1) {
            return path + "/";
        }

        return path.substring(0, path.lastIndexOf("/") + 1);
    }

    function resolvePath(path) {
        const value = String(path || "").trim();

        if (!value) {
            return value;
        }

        if (/^(?:[a-z][a-z0-9+.-]*:|\/\/|\/)/i.test(value)) {
            return value;
        }

        return moduleBaseUrl + value.replace(/^\.\//, "");
    }

    const moduleBaseUrl = detectBaseUrl();

    /* ============================================================
       2. ESTADO DOS MÓDULOS
       ============================================================ */
    const registry = new Map();
    let currentModule = null;
    let loadToken = 0;

    const icons = {
        success: "fa-check-circle",
        error: "fa-exclamation-circle",
        info: "fa-info-circle",
    };

    /* ============================================================
       3. API PÚBLICA PARA OS MÓDULOS
       ============================================================ */
    const AdminApp = {
        baseUrl: moduleBaseUrl,

        /**
         * Registra os hooks de um módulo.
         * Cada script do módulo pode registrar seus próprios hooks.
         */
        register: function (name, hooks) {
            if (!currentModule || currentModule.name !== name) {
                return false;
            }

            /* Ignora scripts de uma carga anterior que ainda estejam executando. */
            const script = document.currentScript;

            if (
                script &&
                script.dataset.moduleAsset === "script" &&
                currentModule.assets.scripts.indexOf(script) === -1
            ) {
                return false;
            }

            if (!registry.has(name)) {
                registry.set(name, []);
            }

            registry.get(name).push(hooks || {});
            return true;
        },

        /**
         * Registra uma limpeza executada ao sair do módulo atual.
         */
        onCleanup: function (callback) {
            if (currentModule && typeof callback === "function") {
                currentModule.cleanups.push(callback);
            }
        },

        current: function () {
            return currentModule ? currentModule.name : null;
        },

        go: function (name) {
            selectModule(name, true);
        },

        reload: function () {
            if (currentModule) {
                loadModule(currentModule.name, { force: true });
            }
        },

        toast: function (message, type) {
            showToast(message, type);
        },

        openModal: function (selector) {
            openModal(selector);
        },

        closeModal: function (selector) {
            closeModal(selector ? $(selector) : null);
        },
    };

    window.AdminApp = AdminApp;

    /* ============================================================
       4. TOASTS
       ============================================================ */
    function showToast(message, type) {
        const variant = type || "success";
        const $toast = $("<div>", {
            class: "toast toast--" + variant,
            role: "status",
        });

        $toast.append(
            $("<i>", {
                class: "fa " + (icons[variant] || icons.info),
                "aria-hidden": "true",
            })
        );
        $toast.append($("<span>").text(message));

        $toastStack.append($toast);

        window.requestAnimationFrame(function () {
            $toast.addClass("is-visible");
        });

        window.setTimeout(function () {
            $toast.removeClass("is-visible");
            window.setTimeout(function () {
                $toast.remove();
            }, 260);
        }, 3400);
    }

    /* ============================================================
       5. MODAIS
       ============================================================ */
    let lastFocusedElement = null;

    function openModal(selector) {
        const $modal = $(selector);

        if (!$modal.length) {
            return;
        }

        $(".modal-backdrop.is-open").removeClass("is-open").attr("aria-hidden", "true");

        lastFocusedElement = document.activeElement;

        $modal.addClass("is-open").attr("aria-hidden", "false");
        $body.addClass("modal-open");

        window.setTimeout(function () {
            const $campo = $modal
                .find("input, select, textarea")
                .not("[disabled]")
                .filter(":visible")
                .first();

            const $alvo = $campo.length
                ? $campo
                : $modal.find("button, a[href]").not("[disabled]").first();

            $alvo.trigger("focus");
        }, 120);
    }

    function closeModal($modal) {
        const $open = $modal && $modal.length ? $modal : $(".modal-backdrop.is-open");

        $open.removeClass("is-open").attr("aria-hidden", "true");

        if (!$(".modal-backdrop.is-open").length) {
            $body.removeClass("modal-open");
        }

        if (lastFocusedElement && document.contains(lastFocusedElement)) {
            $(lastFocusedElement).trigger("focus");
        }

        lastFocusedElement = null;
    }

    $(document).on("click", "[data-modal-open]", function (event) {
        event.preventDefault();
        openModal($(this).attr("data-modal-open"));
    });

    $(document).on("click", "[data-modal-close]", function (event) {
        event.preventDefault();
        closeModal($(this).closest(".modal-backdrop"));
    });

    $(document).on("click", ".modal-backdrop", function (event) {
        if (event.target === this) {
            closeModal($(this));
        }
    });

    /* ============================================================
       6. MENU DO USUÁRIO
       ============================================================ */
    function closeUserMenu() {
        $userMenu.removeClass("open");
        $userButton.attr("aria-expanded", "false");
    }

    $userButton.on("click", function (event) {
        event.stopPropagation();

        const abrir = !$userMenu.hasClass("open");

        $userMenu.toggleClass("open", abrir);
        $userButton.attr("aria-expanded", String(abrir));
    });

    $userMenu.on("click", ".dropdown-item", function (event) {
        event.preventDefault();
        closeUserMenu();
    });

    $(document).on("click", function (event) {
        if (!$(event.target).closest("#userMenu").length) {
            closeUserMenu();
        }
    });

    /* ============================================================
       7. SIDEBAR — RECOLHER / EXPANDIR (DESKTOP)
       ============================================================ */
    function setCollapsed(collapsed) {
        $sidebar.toggleClass("collapsed", collapsed);
        $body.toggleClass("sidebar-collapsed", collapsed);

        $collapseButton.attr({
            "aria-expanded": String(!collapsed),
            "aria-label": collapsed ? "Expandir menu" : "Recolher menu",
        });

        closeFlyouts();
    }

    $collapseButton.on("click", function () {
        if (!isDesktop()) {
            return;
        }

        setCollapsed(!$sidebar.hasClass("collapsed"));
    });

    /* ============================================================
       8. SIDEBAR — MODO DESLIZANTE (MOBILE / TABLET)
       ============================================================ */
    function openSidebar() {
        if (isDesktop()) {
            return;
        }

        $sidebar.addClass("open");
        $overlay.addClass("show");
        $body.addClass("sidebar-open");
        $menuButton.attr("aria-expanded", "true");
    }

    function closeSidebar() {
        $sidebar.removeClass("open");
        $overlay.removeClass("show");
        $body.removeClass("sidebar-open");
        $menuButton.attr("aria-expanded", "false");
        closeFlyouts();
    }

    $menuButton.on("click", function () {
        if ($sidebar.hasClass("open")) {
            closeSidebar();
        } else {
            openSidebar();
        }
    });

    $overlay.on("click", closeSidebar);

    /* ============================================================
       9. SUBMENUS — ACORDEÃO E FLYOUT
       ============================================================ */
    function closeFlyouts() {
        $groups.removeClass("flyout-open");

        if ($sidebar.hasClass("collapsed")) {
            $groupButtons.attr("aria-expanded", "false");
        } else {
            $groupButtons.each(function () {
                $(this).attr(
                    "aria-expanded",
                    String($(this).closest(".nav-group").hasClass("open"))
                );
            });
        }
    }

    function openFlyout($group, $button) {
        closeFlyouts();

        const $submenu = $group.find(".submenu").first();
        const rect = $button[0].getBoundingClientRect();

        $submenu.css("--flyout-top", rect.top + "px");

        $group.addClass("flyout-open");
        $button.attr("aria-expanded", "true");

        const altura = $submenu.outerHeight() || 0;
        const topo = Math.max(
            12,
            Math.min(rect.top, window.innerHeight - altura - 12)
        );

        $submenu.css("--flyout-top", topo + "px");
    }

    $groupButtons.on("click", function () {
        const $button = $(this);
        const $group = $button.closest(".nav-group");

        if (isDesktop() && $sidebar.hasClass("collapsed")) {
            const estavaAberto = $group.hasClass("flyout-open");

            if (estavaAberto) {
                closeFlyouts();
            } else {
                openFlyout($group, $button);
            }

            return;
        }

        const estavaAberto = $group.hasClass("open");

        $groups.removeClass("open");
        $groupButtons.attr("aria-expanded", "false");

        if (!estavaAberto) {
            $group.addClass("open");
            $button.attr("aria-expanded", "true");
        }
    });

    /* ============================================================
       10. UTILITÁRIOS DO CARREGADOR
       ============================================================ */
    function parseList(value) {
        return String(value || "")
            .split(/[,\s]+/)
            .map(function (item) {
                return item.trim();
            })
            .filter(Boolean);
    }

    function findNavLink(name) {
        return $sidebar
            .find(".nav-link")
            .filter(function () {
                return String($(this).data("module")) === String(name);
            })
            .first();
    }

    function getModuleConfig($link, name) {
        const label = $link.find(".nav-label").text().trim() || name;
        const fallbackPage = "view/" + name + "/" + name + ".php";

        return {
            name: name,
            label: label,
            page: resolvePath($link.attr("data-page") || fallbackPage),
            styles: parseList($link.attr("data-styles")).map(resolvePath),
            scripts: parseList($link.attr("data-scripts")).map(resolvePath),
            modals: parseList($link.attr("data-modals")).map(resolvePath),
        };
    }

    function moduleFromHash() {
        const match = window.location.hash.match(/^#\/?([a-z0-9_-]+)/i);

        if (!match) {
            return null;
        }

        const name = match[1];
        return findNavLink(name).length ? name : null;
    }

    function writeHash(name, replace) {
        const hash = "#/" + name;

        if (window.location.hash === hash) {
            return;
        }

        try {
            const method = replace ? "replaceState" : "pushState";
            window.history[method]({ module: name }, "", hash);
        } catch (error) {
            window.location.hash = hash;
        }
    }

    function setActiveLink($link) {
        const $group = $link.closest(".nav-group");

        $sidebar
            .find(".nav-link.active")
            .removeClass("active")
            .removeAttr("aria-current");
        $link.addClass("active").attr("aria-current", "page");

        $groups.removeClass("has-active");

        if ($group.length) {
            $group.addClass("has-active open");
            $group.find(".nav-group-button").attr("aria-expanded", "true");

            $groups
                .not($group)
                .removeClass("open")
                .find(".nav-group-button")
                .attr("aria-expanded", "false");
        }

        if (!isDesktop()) {
            closeSidebar();
        }
    }

    function setResourceStatus(text) {
        $footerResources.text(text);
    }

    function setLoadingState(label) {
        $moduleContent
            .removeClass("is-ready")
            .attr("aria-busy", "true")
            .html(
                '<div class="module-loading" role="status">' +
                    '<div class="skeleton skeleton--title"></div>' +
                    '<div class="skeleton skeleton--sub"></div>' +
                    '<div class="skeleton-grid">' +
                    '<div class="skeleton skeleton--card"></div>' +
                    '<div class="skeleton skeleton--card"></div>' +
                    '<div class="skeleton skeleton--card"></div>' +
                    "</div>" +
                    '<div class="skeleton skeleton--panel"></div>' +
                    '<span class="sr-only">Carregando ' +
                    $("<span>").text(label).html() +
                    "...</span>" +
                    "</div>"
            );

        setResourceStatus("Carregando " + label + "...");
    }

    function updateDocumentTitle(module) {
        const heading = $(module.root).find("h1").first().text().trim();
        document.title = (heading || module.label) + " · " + baseTitle;
    }

    function updateResourceStatus(module) {
        const parts = [module.label];

        if (module.config.scripts.length) {
            parts.push(module.config.scripts.length + " JS");
        }

        if (module.config.styles.length) {
            parts.push(module.config.styles.length + " CSS");
        }

        if (module.config.modals.length) {
            const total = module.config.modals.length;
            parts.push(total + (total === 1 ? " modal" : " modais"));
        }

        setResourceStatus(parts.join(" · "));
    }

    /* ============================================================
       11. CARREGAMENTO DE DEPENDÊNCIAS
       ============================================================ */
    function trackRequest(module, url) {
        const request = $.ajax({
            url: url,
            dataType: "html",
            cache: false,
        });

        module.requests.push(request);

        request.always(function () {
            module.requests = module.requests.filter(function (item) {
                return item !== request;
            });
        });

        return request;
    }

    function loadStyle(url, module) {
        return new Promise(function (resolve) {
            const link = document.createElement("link");

            link.rel = "stylesheet";
            link.href = url;
            link.dataset.moduleAsset = "style";
            link.dataset.module = module.name;

            link.onload = function () {
                resolve(true);
            };

            link.onerror = function () {
                console.warn('[App] Falha ao carregar estilo: ' + url);
                resolve(false);
            };

            document.head.appendChild(link);
            module.assets.styles.push(link);
        });
    }

    function loadScript(url, module, token) {
        return new Promise(function (resolve, reject) {
            const script = document.createElement("script");

            script.src = url;
            script.async = false;
            script.dataset.moduleAsset = "script";
            script.dataset.module = module.name;

            script.onload = function () {
                if (token !== loadToken) {
                    script.remove();
                    resolve(false);
                    return;
                }

                resolve(true);
            };

            script.onerror = function () {
                const erro = new Error("Falha ao carregar script: " + url);

                erro.url = url;
                script.remove();
                reject(erro);
            };

            document.body.appendChild(script);
            module.assets.scripts.push(script);
        });
    }

    function loadModal(url, module, token) {
        return trackRequest(module, url)
            .then(function (html) {
                if (token !== loadToken) {
                    return;
                }

                $modalRoot.append(html);
                module.modalsLoaded += 1;
            })
            .catch(function (error) {
                if (error && !error.url) {
                    try {
                        error.url = url;
                    } catch (e) {
                        /* Objeto sem permissão de escrita. */
                    }
                }

                throw error;
            });
    }

    function initModule(module) {
        const hooks = registry.get(module.name) || [];

        hooks.forEach(function (hook) {
            if (typeof hook.init === "function") {
                hook.init(module.root, AdminApp);
            }
        });
    }

    function destroyModule(module) {
        const hooks = registry.get(module.name) || [];

        hooks
            .slice()
            .reverse()
            .forEach(function (hook) {
                if (typeof hook.destroy === "function") {
                    try {
                        hook.destroy();
                    } catch (error) {
                        console.error("[App] Erro ao destruir hook:", error);
                    }
                }
            });

        module.cleanups
            .slice()
            .reverse()
            .forEach(function (cleanup) {
                try {
                    cleanup();
                } catch (error) {
                    console.error("[App] Erro na limpeza do módulo:", error);
                }
            });

        module.assets.styles.forEach(function (link) {
            link.remove();
        });

        module.assets.scripts.forEach(function (script) {
            script.remove();
        });

        registry.delete(module.name);
    }

    function teardownModule() {
        const module = currentModule;

        if (!module) {
            return;
        }

        /* Hooks e limpezas precisam do DOM atual ainda disponível. */
        destroyModule(module);

        /* Cancela requisições ainda em andamento. */
        module.requests.slice().forEach(function (request) {
            try {
                request.abort();
            } catch (error) {
                /* Requisição já finalizada. */
            }
        });

        /* Modais pertencem ao módulo: são descartados por completo. */
        $modalRoot.empty();
        $(".modal-backdrop.is-open").removeClass("is-open");
        $body.removeClass("modal-open");

        console.info(
            '[App] Módulo "' +
                module.name +
                '" descarregado (' +
                module.config.scripts.length +
                " JS, " +
                module.config.styles.length +
                " CSS, " +
                module.modalsLoaded +
                " modal(is))."
        );

        currentModule = null;
    }

    /* ============================================================
       12. ERRO DE MÓDULO
       ============================================================ */
    function showModuleError(name, label, error, url) {
        const detalhe =
            error && error.status
                ? "HTTP " + error.status + (error.statusText ? " " + error.statusText : "")
                : (error && error.message) || "Erro desconhecido";

        const urlSeguro = url ? $("<span>").text(url).html() : "";
        const detalheSeguro = $("<span>").text(detalhe).html();

        const blocoDetalhe = url
            ? '<div class="module-error-detail">' +
              "<strong>Requisição:</strong> <code>" +
              urlSeguro +
              "</code><br />" +
              "<strong>Retorno:</strong> " +
              detalheSeguro +
              "</div>"
            : "";

        $moduleContent
            .removeClass("is-ready")
            .attr("aria-busy", "false")
            .html(
                '<div class="module-error">' +
                    '<span class="module-error-icon">' +
                    '<i class="fa fa-exclamation-triangle" aria-hidden="true"></i>' +
                    "</span>" +
                    "<h2>Não foi possível carregar o módulo</h2>" +
                    "<p>O módulo <strong>" +
                    $("<span>").text(label).html() +
                    "</strong> não pôde ser carregado. Verifique os arquivos e tente novamente.</p>" +
                    blocoDetalhe +
                    '<button type="button" class="btn btn-primary" data-retry-module="' +
                    $("<span>").text(name).html() +
                    '"><i class="fa fa-refresh" aria-hidden="true"></i> Tentar novamente</button>' +
                    "</div>"
            );

        setResourceStatus("Falha ao carregar " + label);
        console.error('[App] Falha no módulo "' + name + '": ' + detalhe, error);
    }

    /* ============================================================
       13. CARREGAR MÓDULO
       ============================================================ */
    function loadModule(name, options) {
        const settings = options || {};
        const $link = findNavLink(name);

        if (!$link.length) {
            console.warn('[App] Módulo não encontrado no menu: "' + name + '"');
            return;
        }

        if (currentModule && currentModule.name === name && !settings.force) {
            if (!isDesktop()) {
                closeSidebar();
            }
            return;
        }

        const token = ++loadToken;
        const config = getModuleConfig($link, name);
        const module = {
            name: name,
            label: config.label,
            config: config,
            root: null,
            requests: [],
            assets: { styles: [], scripts: [] },
            cleanups: [],
            modalsLoaded: 0,
        };

        closeFlyouts();
        teardownModule();
        setActiveLink($link);
        setLoadingState(config.label);

        if (settings.scroll !== false) {
            window.scrollTo({ top: 0, behavior: "smooth" });
        }

        currentModule = module;

        const stylesReady = Promise.all(
            config.styles.map(function (url) {
                return loadStyle(url, module);
            })
        );

        const pageReady = trackRequest(module, config.page);

        pageReady
            .then(function (html) {
                if (token !== loadToken) {
                    return null;
                }

                return stylesReady.then(function () {
                    if (token !== loadToken) {
                        return null;
                    }

                    $moduleContent.html(html);
                    module.root =
                        $moduleContent.find(".module-view").first()[0] ||
                        $moduleContent[0];

                    return Promise.all(
                        config.modals.map(function (url) {
                            return loadModal(url, module, token);
                        })
                    );
                });
            })
            .then(function (result) {
                if (result === null || token !== loadToken) {
                    return null;
                }

                /* Scripts são carregados em sequência para preservar a ordem. */
                return config.scripts.reduce(function (chain, url) {
                    return chain.then(function () {
                        if (token !== loadToken) {
                            return null;
                        }
                        return loadScript(url, module, token);
                    });
                }, Promise.resolve());
            })
            .then(function () {
                if (token !== loadToken) {
                    return;
                }

                initModule(module);

                $moduleContent.attr("aria-busy", "false").addClass("is-ready");
                updateDocumentTitle(module);
                updateResourceStatus(module);

                console.info(
                    '[App] Módulo "' +
                        module.name +
                        '" carregado (' +
                        config.scripts.length +
                        " JS, " +
                        config.styles.length +
                        " CSS, " +
                        module.modalsLoaded +
                        " modal(is))."
                );

                document.dispatchEvent(
                    new CustomEvent("app:module-loaded", {
                        detail: { name: module.name, root: module.root },
                    })
                );
            })
            .catch(function (error) {
                if (token !== loadToken) {
                    return;
                }

                /* Descarta dependências parciais antes de exibir o erro. */
                teardownModule();
                showModuleError(
                    name,
                    config.label,
                    error,
                    (error && error.url) || config.page
                );
            });
    }

    /* ============================================================
       14. NAVEGAÇÃO
       ============================================================ */
    function selectModule(name, updateHistory) {
        if (!findNavLink(name).length) {
            return;
        }

        if (updateHistory) {
            writeHash(name, false);
        }

        loadModule(name, { force: false });
    }

    $sidebar.on("click", ".nav-link", function (event) {
        event.preventDefault();

        const name = String($(this).data("module") || "");

        if (name) {
            selectModule(name, true);
        }
    });

    /* Links internos das páginas (atalhos, botões de ação). */
    $(document).on("click", "[data-nav-module]", function (event) {
        event.preventDefault();

        const name = String($(this).attr("data-nav-module") || "");

        if (name) {
            selectModule(name, true);
        }
    });

    $(document).on("click", "[data-retry-module]", function () {
        loadModule(String($(this).attr("data-retry-module") || ""), {
            force: true,
        });
    });

    /* ============================================================
       15. FECHAMENTOS AUTOMÁTICOS
       ============================================================ */
    $(document).on("click", function (event) {
        if (!$(event.target).closest("#sidebar").length) {
            closeFlyouts();
        }
    });

    $(document).on("keydown", function (event) {
        if (event.key !== "Escape") {
            return;
        }

        if ($(".modal-backdrop.is-open").length) {
            closeModal();
            return;
        }

        closeUserMenu();
        closeFlyouts();

        if (!isDesktop()) {
            closeSidebar();
        }
    });

    $sidebarScroll.on("scroll", closeFlyouts);
    $(window).on("scroll", closeFlyouts);

    /* ============================================================
       16. RESPONSIVIDADE
       ============================================================ */
    function ajustarLayout() {
        closeFlyouts();

        if (isDesktop()) {
            closeSidebar();
        }
    }

    if (typeof desktop.addEventListener === "function") {
        desktop.addEventListener("change", ajustarLayout);
    } else if (typeof desktop.addListener === "function") {
        desktop.addListener(ajustarLayout);
    }

    let resizeTimer = null;

    $(window).on("resize", function () {
        window.clearTimeout(resizeTimer);
        resizeTimer = window.setTimeout(ajustarLayout, 120);
    });

    /* ============================================================
       17. ROTEAMENTO POR HASH
       ============================================================ */
    $(window).on("popstate hashchange", function () {
        const name = moduleFromHash();

        if (name && (!currentModule || currentModule.name !== name)) {
            loadModule(name);
        }
    });

    /* Links de exemplo sem destino definido. */
    $('a[href="#"]').on("click", function (event) {
        event.preventDefault();
    });

    /* ============================================================
       18. CARGA INICIAL
       ============================================================ */
    const initialName =
        moduleFromHash() ||
        String($sidebar.find(".nav-link.active").data("module") || "") ||
        "dashboard";

    writeHash(initialName, true);
    loadModule(initialName, { force: true, scroll: false });

    $collapseButton.attr("aria-expanded", "true");
    $footerResources.attr("title", "Base dos módulos: " + moduleBaseUrl);
});
