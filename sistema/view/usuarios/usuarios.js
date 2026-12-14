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

    function iniciais(nome) {
        const partes = String(nome).trim().split(/\s+/);
        const primeira = partes[0] || "";
        const ultima = partes.length > 1 ? partes[partes.length - 1] : "";

        return (primeira.charAt(0) + ultima.charAt(0)).toUpperCase();
    }

    function criarCelulaAcao(acao, nome, icone) {
        return $("<button>", {
            class: "btn btn-icon btn-sm",
            type: "button",
            title: acao + " " + nome,
        })
            .attr({
                "data-demo-action": acao,
                "data-demo-name": nome,
            })
            .append(
                $("<i>", {
                    class: "fa " + icone,
                    "aria-hidden": "true",
                })
            );
    }

    app.register("usuarios", {
        init: function (root) {
            const $root = $(root);

            /* Ações de demonstração da tabela. */
            $root.on("click", "[data-demo-action]", function () {
                const acao = $(this).attr("data-demo-action");
                const nome = $(this).attr("data-demo-name");
                const detalhe = nome ? ': "' + nome + '"' : "";

                app.toast(acao + detalhe + " (demonstração).", "info");
            });

            /* O modal fica fora da raiz do módulo (#modalRoot). */
            $(document).on("submit.usuarios", "#formNovoUsuario", function (event) {
                event.preventDefault();

                const form = this;

                if (!form.checkValidity()) {
                    form.reportValidity();
                    return;
                }

                const dados = Object.fromEntries(new FormData(form).entries());
                const nome = String(dados.nome || "").trim();
                const email = String(dados.email || "").trim();
                const perfil = String(dados.perfil || "Comercial");
                const status = String(dados.status || "Ativo");

                const $linha = $("<tr>").attr({
                    "data-user-row": "",
                    "data-nome": nome.toLowerCase(),
                    "data-status": status,
                    "data-perfil": perfil,
                });

                $linha.append(
                    $("<td>").append(
                        $("<div>", { class: "ident" }).append(
                            $("<span>", { class: "avatar avatar--user" }).text(
                                iniciais(nome)
                            ),
                            $("<span>", { class: "ident-body" }).append(
                                $("<strong>").text(nome),
                                $("<small>").text(email)
                            )
                        )
                    )
                );

                $linha.append(
                    $("<td>").append(
                        $("<span>", { class: "badge badge--info" }).text(perfil)
                    )
                );

                $linha.append(
                    $("<td>").append(
                        $("<span>", {
                            class:
                                "badge " +
                                (classesStatus[status] || "badge--neutral"),
                        }).text(status)
                    )
                );

                $linha.append(
                    $("<td>", {
                        class: "cell-muted cell-nowrap",
                    }).text("Agora")
                );

                $linha.append(
                    $("<td>").append(
                        $("<div>", { class: "table-actions" }).append(
                            criarCelulaAcao("Editar usuário", nome, "fa-pencil"),
                            criarCelulaAcao("Remover usuário", nome, "fa-trash")
                        )
                    )
                );

                $root.find("[data-user-rows]").prepend($linha);

                app.closeModal("#modalNovoUsuario");
                form.reset();

                app.toast('Usuário "' + nome + '" cadastrado (demonstração).');

                /* Reaplica os filtros e atualiza o contador. */
                $root.find("[data-user-search]").trigger("input");
            });
        },

        destroy: function () {
            $(document).off(".usuarios");
            console.info("[usuarios] Handlers do modal removidos.");
        },
    });
})();
