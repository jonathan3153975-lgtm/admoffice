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

    function normalizar(texto) {
        return String(texto || "")
            .toLowerCase()
            .normalize("NFD")
            .replace(/[\u0300-\u036f]/g, "");
    }

    function iniciais(nome) {
        const partes = String(nome).trim().split(/\s+/);
        const primeira = partes[0] || "";
        const ultima = partes.length > 1 ? partes[partes.length - 1] : "";

        return (primeira.charAt(0) + ultima.charAt(0)).toUpperCase();
    }

    function criarAcao(acao, nome, icone) {
        return $("<button>", {
            class: "btn btn-icon btn-sm",
            type: "button",
            title: acao + " " + nome,
        })
            .attr({
                "data-demo-action": acao,
                "data-demo-name": nome,
            })
            .append($("<i>", { class: "fa " + icone, "aria-hidden": "true" }));
    }

    app.register("clientes", {
        init: function (root) {
            const $root = $(root);
            const $busca = $root.find("[data-client-search]");
            const $tipo = $root.find("[data-client-tipo]");
            const $contador = $root.find("[data-client-count]");

            function aplicarFiltros() {
                const termo = normalizar($busca.val());
                const tipo = String($tipo.val() || "");
                const $linhas = $root.find("[data-client-row]");
                let visiveis = 0;

                $linhas.each(function () {
                    const $linha = $(this);
                    const conteudo = normalizar($linha.text());
                    const nome = normalizar($linha.attr("data-nome"));
                    const tipoLinha = String($linha.attr("data-tipo") || "");

                    const combinaTexto =
                        !termo || nome.indexOf(termo) !== -1 || conteudo.indexOf(termo) !== -1;
                    const combinaTipo = !tipo || tipoLinha === tipo;
                    const mostrar = combinaTexto && combinaTipo;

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
            $tipo.on("change", aplicarFiltros);

            $root.on("click", "[data-client-clear]", function () {
                $busca.val("");
                $tipo.val("");
                aplicarFiltros();
                $busca.trigger("focus");
            });

            $root.on("click", "[data-demo-action]", function () {
                const acao = $(this).attr("data-demo-action");
                const nome = $(this).attr("data-demo-name");
                const detalhe = nome ? ': "' + nome + '"' : "";

                app.toast(acao + detalhe + " (demonstração).", "info");
            });

            $(document).on("submit.clientes", "#formNovoCliente", function (event) {
                event.preventDefault();

                const form = this;

                if (!form.checkValidity()) {
                    form.reportValidity();
                    return;
                }

                const dados = Object.fromEntries(new FormData(form).entries());
                const nome = String(dados.nome || "").trim();
                const documento = String(dados.documento || "").trim();
                const tipoCliente = String(dados.tipo || "PJ");
                const cidade = String(dados.cidade || "").trim();
                const status = String(dados.status || "Ativo");

                const $linha = $("<tr>").attr({
                    "data-client-row": "",
                    "data-nome": nome.toLowerCase(),
                    "data-tipo": tipoCliente,
                    "data-status": status,
                });

                $linha.append(
                    $("<td>").append(
                        $("<div>", { class: "ident" }).append(
                            $("<span>", { class: "avatar avatar--client" }).text(
                                iniciais(nome)
                            ),
                            $("<span>", { class: "ident-body" }).append(
                                $("<strong>").text(nome),
                                $("<small>").text(documento)
                            )
                        )
                    )
                );

                $linha.append(
                    $("<td>").append(
                        $("<span>", { class: "badge badge--info" }).text(tipoCliente)
                    )
                );

                $linha.append(
                    $("<td>", { class: "cell-muted cell-nowrap" }).text(cidade)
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
                        class: "cell-strong cell-right cell-nowrap",
                    }).text("R$ 0,00")
                );

                $linha.append(
                    $("<td>").append(
                        $("<div>", { class: "table-actions" }).append(
                            criarAcao("Editar cliente", nome, "fa-pencil"),
                            criarAcao("Remover cliente", nome, "fa-trash")
                        )
                    )
                );

                $root.find("[data-client-rows]").prepend($linha);

                app.closeModal("#modalNovoCliente");
                form.reset();

                app.toast('Cliente "' + nome + '" cadastrado (demonstração).');
                $busca.trigger("input");
            });

            aplicarFiltros();
        },

        destroy: function () {
            $(document).off(".clientes");
            console.info("[clientes] Handlers e filtros removidos.");
        },
    });
})();
