(function () {
    "use strict";

    const app = window.AdminApp;

    if (!app) {
        return;
    }

    const moeda = new Intl.NumberFormat("pt-BR", {
        style: "currency",
        currency: "BRL",
    });

    app.register("financeiro", {
        init: function (root) {
            const $root = $(root);
            const $tipo = $root.find("[data-fin-tipo]");
            const $receitas = $root.find("[data-fin-receitas]");
            const $despesas = $root.find("[data-fin-despesas]");
            const $saldo = $root.find("[data-fin-saldo]");
            const $contador = $root.find("[data-fin-count]");
            const $badge = $root.find("[data-fin-badge]");

            function aplicarFiltro() {
                const tipo = String($tipo.val() || "");
                const $linhas = $root.find("[data-fin-row]");
                let visiveis = 0;
                let receitas = 0;
                let despesas = 0;

                $linhas.each(function () {
                    const $linha = $(this);
                    const tipoLinha = String($linha.attr("data-tipo") || "");
                    const valor = Number($linha.attr("data-valor")) || 0;
                    const mostrar = !tipo || tipoLinha === tipo;

                    $linha.prop("hidden", !mostrar);

                    if (mostrar) {
                        visiveis += 1;

                        if (valor >= 0) {
                            receitas += valor;
                        } else {
                            despesas += Math.abs(valor);
                        }
                    }
                });

                $receitas.text(moeda.format(receitas));
                $despesas.text(moeda.format(despesas));
                $saldo.text(moeda.format(receitas - despesas));
                $contador.text(visiveis + (visiveis === 1 ? " registro" : " registros"));
                $badge.text(visiveis + (visiveis === 1 ? " registro" : " registros"));
            }

            $tipo.on("change", aplicarFiltro);

            $root.on("click", "[data-fin-clear]", function () {
                $tipo.val("");
                aplicarFiltro();
                $tipo.trigger("focus");
            });

            $root.on("click", "[data-demo-action]", function () {
                app.toast($(this).attr("data-demo-action") + " (demonstração).", "info");
            });

            aplicarFiltro();
        },

        destroy: function () {
            console.info("[financeiro] Filtros e handlers removidos.");
        },
    });
})();
