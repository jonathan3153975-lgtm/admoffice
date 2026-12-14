(function () {
    "use strict";

    const app = window.AdminApp;

    if (!app) {
        return;
    }

    app.register("configuracoes", {
        init: function (root) {
            const $root = $(root);
            const $switches = $root.find(".switch input[type='checkbox']");
            const estadosIniciais = $switches
                .map(function () {
                    return this.checked;
                })
                .get();

            $root.on("click", "[data-tab]", function () {
                const alvo = String($(this).attr("data-tab") || "");

                $root.find("[data-tab]").each(function () {
                    const ativo = String($(this).attr("data-tab")) === alvo;
                    $(this).toggleClass("is-active", ativo);
                    $(this).attr("aria-selected", String(ativo));
                });

                $root.find("[data-tab-panel]").each(function () {
                    $(this).toggleClass(
                        "is-active",
                        String($(this).attr("data-tab-panel")) === alvo
                    );
                });
            });

            $root.on("click", "[data-settings-save]", function () {
                app.toast("Configurações salvas (demonstração).");
            });

            $root.on("click", "[data-settings-reset]", function () {
                $root.find("form").each(function () {
                    this.reset();
                });

                $switches.each(function (indice) {
                    this.checked = Boolean(estadosIniciais[indice]);
                });

                app.toast("Configurações restauradas (demonstração).", "info");
            });
        },

        destroy: function () {
            console.info("[configuracoes] Abas e handlers removidos.");
        },
    });
})();
