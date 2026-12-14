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

    app.register("vendas", {
        init: function (root) {
            const $root = $(root);
            const $status = $root.find("[data-sale-status]");
            const $total = $root.find("[data-sales-total]");
            const $quantidade = $root.find("[data-sales-count]");
            const $ticket = $root.find("[data-sales-ticket]");
            const $contador = $root.find("[data-sale-count-text]");
            const $badge = $root.find("[data-sale-status-badge]");

            function aplicarFiltro() {
                const status = String($status.val() || "");
                const $linhas = $root.find("[data-sale-row]");
                let visiveis = 0;
                let soma = 0;

                $linhas.each(function () {
                    const $linha = $(this);
                    const statusLinha = String($linha.attr("data-status") || "");
                    const mostrar = !status || statusLinha === status;

                    $linha.prop("hidden", !mostrar);

                    if (mostrar) {
                        visiveis += 1;
                        soma += Number($linha.attr("data-valor")) || 0;
                    }
                });

                $total.text(moeda.format(soma));
                $quantidade.text(visiveis);
                $ticket.text(moeda.format(soma / Math.max(visiveis, 1)));
                $contador.text(visiveis + (visiveis === 1 ? " registro" : " registros"));
                $badge.text(visiveis + (visiveis === 1 ? " pedido" : " pedidos"));
            }

            $status.on("change", aplicarFiltro);

            $root.on("click", "[data-sale-clear]", function () {
                $status.val("");
                aplicarFiltro();
                $status.trigger("focus");
            });

            $root.on("click", "[data-demo-action]", function () {
                app.toast($(this).attr("data-demo-action") + " (demonstração).", "info");
            });

            aplicarFiltro();
        },

        destroy: function () {
            console.info("[vendas] Filtros e handlers removidos.");
        },
    });
})();
