(function () {
    "use strict";

    const app = window.AdminApp;

    if (!app) {
        return;
    }

    const classesStatus = {
        Ativo: "badge--success",
        Pendente: "badge--warning",
        Inativo: "badge--neutral",
    };

    app.register("categorias", {
        init: function (root) {
            const $root = $(root);
            const $tabela = $root.find("[data-category-rows]");
            const $badge = $root.find("[data-category-badge]");
            const $form = $root.find("#formNovaCategoria");

            function atualizarContador() {
                const total = $tabela.find("[data-category-row]").length;
                const texto = total + (total === 1 ? " grupo" : " grupos");

                if ($badge.length) {
                    $badge.text(texto);
                }
            }

            $root.on("click", "[data-category-focus]", function () {
                $form.find("input, select").first().trigger("focus");
                $form[0].scrollIntoView({ behavior: "smooth", block: "center" });
            });

            $root.on("click", "[data-demo-action]", function () {
                const acao = $(this).attr("data-demo-action");
                const nome = $(this).attr("data-demo-name");
                const detalhe = nome ? ': "' + nome + '"' : "";

                app.toast(acao + detalhe + " (demonstração).", "info");
            });

            $form.on("submit", function (event) {
                event.preventDefault();

                const form = this;

                if (!form.checkValidity()) {
                    form.reportValidity();
                    return;
                }

                const dados = Object.fromEntries(new FormData(form).entries());
                const nome = String(dados.nome || "").trim();
                const descricao = String(dados.descricao || "").trim() || "Sem descrição";
                const cor = String(dados.cor || "#173a60");
                const status = String(dados.status || "Ativo");

                const $linha = $("<tr>").attr({
                    "data-category-row": "",
                    "data-nome": nome.toLowerCase(),
                    "data-status": status,
                });

                const $nome = $("<span>", { class: "category-name" }).append(
                    $("<span>", {
                        class: "category-chip",
                        "aria-hidden": "true",
                    }).css("--cat-cor", cor),
                    $("<span>", { class: "cell-strong" }).text(nome)
                );

                $linha.append($("<td>").append($nome));
                $linha.append($("<td>", { class: "cell-muted" }).text(descricao));
                $linha.append($("<td>", { class: "cell-strong cell-right" }).text("0"));
                $linha.append(
                    $("<td>").append(
                        $("<span>", {
                            class:
                                "badge " +
                                (classesStatus[status] || "badge--neutral"),
                        }).text(status)
                    )
                );

                const $acoes = $("<div>", { class: "table-actions" }).append(
                    $("<button>", {
                        class: "btn btn-icon btn-sm",
                        type: "button",
                        title: "Editar " + nome,
                    })
                        .attr({
                            "data-demo-action": "Editar categoria",
                            "data-demo-name": nome,
                        })
                        .append(
                            $("<i>", {
                                class: "fa fa-pencil",
                                "aria-hidden": "true",
                            })
                        ),
                    $("<button>", {
                        class: "btn btn-icon btn-sm",
                        type: "button",
                        title: "Remover " + nome,
                    })
                        .attr({
                            "data-demo-action": "Remover categoria",
                            "data-demo-name": nome,
                        })
                        .append(
                            $("<i>", {
                                class: "fa fa-trash",
                                "aria-hidden": "true",
                            })
                        )
                );

                $linha.append($("<td>").append($acoes));
                $tabela.prepend($linha);

                form.reset();
                atualizarContador();
                app.toast('Categoria "' + nome + '" criada (demonstração).');
            });

            atualizarContador();
        },

        destroy: function () {
            console.info("[categorias] Formulário e handlers removidos.");
        },
    });
})();
