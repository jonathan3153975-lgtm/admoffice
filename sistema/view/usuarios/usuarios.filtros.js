(function () {
    "use strict";

    const app = window.AdminApp;

    if (!app) {
        return;
    }

    function normalizar(texto) {
        return String(texto || "")
            .toLowerCase()
            .normalize("NFD")
            .replace(/[\u0300-\u036f]/g, "");
    }

    app.register("usuarios", {
        init: function (root) {
            const $root = $(root);
            const $busca = $root.find("[data-user-search]");
            const $status = $root.find("[data-user-status]");
            const $contador = $root.find("[data-user-count]");

            function aplicarFiltros() {
                const termo = normalizar($busca.val());
                const status = String($status.val() || "");
                const $linhas = $root.find("[data-user-row]");
                let visiveis = 0;

                $linhas.each(function () {
                    const $linha = $(this);
                    const conteudo = normalizar($linha.text());
                    const nome = normalizar($linha.attr("data-nome"));
                    const statusLinha = String($linha.attr("data-status") || "");

                    const combinaTexto =
                        !termo || nome.indexOf(termo) !== -1 || conteudo.indexOf(termo) !== -1;
                    const combinaStatus = !status || statusLinha === status;
                    const mostrar = combinaTexto && combinaStatus;

                    $linha.prop("hidden", !mostrar);

                    if (mostrar) {
                        visiveis += 1;
                    }
                });

                $contador.text(
                    visiveis + (visiveis === 1 ? " registro" : " registros")
                );
            }

            $busca.on("input", aplicarFiltros);
            $status.on("change", aplicarFiltros);

            $root.on("click", "[data-user-clear]", function () {
                $busca.val("");
                $status.val("");
                aplicarFiltros();
                $busca.trigger("focus");
            });

            aplicarFiltros();
        },

        destroy: function () {
            console.info("[usuarios:filtros] Filtros removidos.");
        },
    });
})();
