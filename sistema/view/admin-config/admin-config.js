(function () {
    "use strict";

    const app = window.AdminApp;
    if (!app) return;

    let $root = null;
    let csrf = "";
    let endpoint = "";
    let ativo = false;

    function esc(str) {
        return String(str == null ? "" : str)
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }

    function msgErro(xhr) {
        try {
            const d = JSON.parse(xhr.responseText || "{}");
            if (d && d.mensagem) return d.mensagem;
        } catch (e) { /* noop */ }
        return "Não foi possível concluir a solicitação.";
    }

    function post(acao, dados) {
        return $.ajax({
            url: endpoint,
            method: "POST",
            dataType: "json",
            cache: false,
            headers: { "X-CSRF-Token": csrf },
            data: $.extend({ acao: acao }, dados || {}),
        });
    }

    function get(acao, dados) {
        return $.ajax({
            url: endpoint,
            method: "GET",
            dataType: "json",
            cache: false,
            data: $.extend({ acao: acao }, dados || {}),
        });
    }

    function tipoLabel(tipo) {
        if (tipo === "entrada") return "Entrada";
        if (tipo === "saida") return "Saída";
        return "Ambos";
    }

    function renderCategorias(categorias) {
        const $tb = $root.find("[data-cfg-cat-list]");
        if (!categorias || !categorias.length) {
            $tb.html('<tr data-cfg-cat-empty><td colspan="5" class="cfg-empty">Nenhuma categoria cadastrada.</td></tr>');
            return;
        }
        const html = categorias.map(function (c) {
            const ativoCat = Number(c.ativo) === 1;
            const payload = esc(JSON.stringify(c));
            return '' +
                '<tr data-cat-row="' + esc(c.id) + '">' +
                    '<td class="cfg-td-name">' + esc(c.nome) + '</td>' +
                    '<td>' + esc(tipoLabel(c.tipo)) + '</td>' +
                    '<td>' + esc(c.ordem) + '</td>' +
                    '<td><span class="cfg-pill ' + (ativoCat ? 'is-ok' : 'is-off') + '">' + (ativoCat ? 'Ativa' : 'Inativa') + '</span></td>' +
                    '<td class="cfg-col-actions">' +
                        '<button class="cfg-icon-btn" type="button" data-cfg-edit-cat="' + payload + '" title="Editar" aria-label="Editar categoria"><i class="fa fa-pencil" aria-hidden="true"></i></button>' +
                        '<button class="cfg-icon-btn is-danger" type="button" data-cfg-del-cat="' + esc(c.id) + '" data-cfg-del-cat-name="' + esc(c.nome) + '" title="Excluir" aria-label="Excluir categoria"><i class="fa fa-trash-o" aria-hidden="true"></i></button>' +
                    '</td>' +
                '</tr>';
        }).join("");
        $tb.html(html);
    }

    function renderSubcategorias(subs) {
        const $tb = $root.find("[data-cfg-sub-list]");
        if (!subs || !subs.length) {
            $tb.html('<tr data-cfg-sub-empty><td colspan="5" class="cfg-empty">Nenhuma subcategoria cadastrada.</td></tr>');
            return;
        }
        const html = subs.map(function (s) {
            const ativoSub = Number(s.ativo) === 1;
            const payload = esc(JSON.stringify(s));
            return '' +
                '<tr data-sub-row="' + esc(s.id) + '">' +
                    '<td class="cfg-td-name">' + esc(s.nome) + '</td>' +
                    '<td>' + esc(s.categoria_nome || '') + '</td>' +
                    '<td>' + esc(s.ordem) + '</td>' +
                    '<td><span class="cfg-pill ' + (ativoSub ? 'is-ok' : 'is-off') + '">' + (ativoSub ? 'Ativa' : 'Inativa') + '</span></td>' +
                    '<td class="cfg-col-actions">' +
                        '<button class="cfg-icon-btn" type="button" data-cfg-edit-sub="' + payload + '" title="Editar" aria-label="Editar subcategoria"><i class="fa fa-pencil" aria-hidden="true"></i></button>' +
                        '<button class="cfg-icon-btn is-danger" type="button" data-cfg-del-sub="' + esc(s.id) + '" data-cfg-del-sub-name="' + esc(s.nome) + '" title="Excluir" aria-label="Excluir subcategoria"><i class="fa fa-trash-o" aria-hidden="true"></i></button>' +
                    '</td>' +
                '</tr>';
        }).join("");
        $tb.html(html);
    }

    function syncCategoriaSelect(categorias) {
        const $sel = $root.find("#subCategoriaId");
        const atual = String($sel.val() || "");
        $sel.empty().append('<option value="">Selecione</option>');
        (categorias || []).forEach(function (c) {
            $sel.append($("<option>").val(String(c.id)).text(c.nome));
        });
        if (atual && $sel.find('option[value="' + atual + '"]').length) {
            $sel.val(atual);
        }
    }

    function carregarTudo() {
        return get("listar").done(function (dados) {
            if (!ativo || !dados || dados.ok !== true) return;
            renderCategorias(dados.categorias || []);
            renderSubcategorias(dados.subcategorias || []);
            syncCategoriaSelect(dados.categorias || []);
        }).fail(function (xhr) {
            if (!ativo) return;
            app.toast(msgErro(xhr), "error");
        });
    }

    function limparCat() {
        const form = $root.find("#formCategoria").get(0);
        if (form) form.reset();
        $root.find("#catId").val("");
        $root.find("#catAtivo").val("1");
        $root.find("#catOrdem").val("0");
        $root.find("[data-cfg-cat-submit-label]").text("Salvar categoria");
    }

    function limparSub() {
        const form = $root.find("#formSubcategoria").get(0);
        if (form) form.reset();
        $root.find("#subId").val("");
        $root.find("#subAtivo").val("1");
        $root.find("#subOrdem").val("0");
        $root.find("[data-cfg-sub-submit-label]").text("Salvar subcategoria");
    }

    app.register("admin-config", {
        init: function (root) {
            $root = $(root);
            csrf = String($root.attr("data-cfg-csrf") || "");
            endpoint = app.baseUrl + "controle/movimento_categoria.php";
            ativo = true;

            // Tabs (preparado para futuras abas)
            $root.on("click.cfg", "[data-cfg-tab]", function () {
                const tab = $(this).attr("data-cfg-tab");
                $root.find("[data-cfg-tab]").removeClass("is-active").attr("aria-selected", "false");
                $(this).addClass("is-active").attr("aria-selected", "true");
                $root.find("[data-cfg-panel]").removeClass("is-active");
                $root.find('[data-cfg-panel="' + tab + '"]').addClass("is-active");
            });

            // Categoria - novo/limpar
            $root.on("click.cfg", "[data-cfg-new-cat], [data-cfg-cat-cancel]", function () {
                limparCat();
                $root.find("#catNome").focus();
            });

            // Categoria - editar
            $root.on("click.cfg", "[data-cfg-edit-cat]", function () {
                let c = $(this).attr("data-cfg-edit-cat");
                try { c = JSON.parse(c); } catch (e) { c = null; }
                if (!c) return;
                $root.find("#catId").val(String(c.id || ""));
                $root.find("#catNome").val(c.nome || "");
                $root.find("#catTipo").val(c.tipo || "ambos");
                $root.find("#catOrdem").val(String(c.ordem || 0));
                $root.find("#catAtivo").val(String(Number(c.ativo) === 1 ? "1" : "0"));
                $root.find("[data-cfg-cat-submit-label]").text("Atualizar categoria");
                $root.find("#catNome").focus();
            });

            // Categoria - salvar
            $root.on("submit.cfg", "#formCategoria", function (e) {
                e.preventDefault();
                const $form = $(this);
                const nome = String($form.find("#catNome").val() || "").trim();
                if (!nome) { app.toast("Informe o nome da categoria.", "error"); return; }

                const $btn = $form.find("[data-cfg-cat-submit]").prop("disabled", true);
                post("salvar_categoria", {
                    id: String($form.find("#catId").val() || ""),
                    nome: nome,
                    tipo: String($form.find("#catTipo").val() || "ambos"),
                    ordem: String($form.find("#catOrdem").val() || "0"),
                    ativo: String($form.find("#catAtivo").val() || "1"),
                }).done(function (dados) {
                    if (!ativo) return;
                    app.toast(dados.mensagem || "Categoria salva.");
                    limparCat();
                    carregarTudo();
                }).fail(function (xhr) {
                    if (!ativo) return;
                    app.toast(msgErro(xhr), "error");
                }).always(function () { $btn.prop("disabled", false); });
            });

            // Categoria - excluir
            $root.on("click.cfg", "[data-cfg-del-cat]", function () {
                const id = String($(this).attr("data-cfg-del-cat") || "");
                const nome = String($(this).attr("data-cfg-del-cat-name") || "esta categoria");
                if (!id) return;
                if (!window.confirm('Excluir a categoria "' + nome + '"?')) return;
                post("excluir_categoria", { id: id }).done(function (dados) {
                    if (!ativo) return;
                    app.toast(dados.mensagem || "Categoria excluída.");
                    limparCat();
                    limparSub();
                    carregarTudo();
                }).fail(function (xhr) {
                    if (!ativo) return;
                    app.toast(msgErro(xhr), "error");
                });
            });

            // Subcategoria - novo/limpar
            $root.on("click.cfg", "[data-cfg-new-sub], [data-cfg-sub-cancel]", function () {
                limparSub();
                $root.find("#subNome").focus();
            });

            // Subcategoria - editar
            $root.on("click.cfg", "[data-cfg-edit-sub]", function () {
                let s = $(this).attr("data-cfg-edit-sub");
                try { s = JSON.parse(s); } catch (e) { s = null; }
                if (!s) return;
                $root.find("#subId").val(String(s.id || ""));
                $root.find("#subNome").val(s.nome || "");
                $root.find("#subCategoriaId").val(String(s.categoria_id || ""));
                $root.find("#subOrdem").val(String(s.ordem || 0));
                $root.find("#subAtivo").val(String(Number(s.ativo) === 1 ? "1" : "0"));
                $root.find("[data-cfg-sub-submit-label]").text("Atualizar subcategoria");
                $root.find("#subNome").focus();
            });

            // Subcategoria - salvar
            $root.on("submit.cfg", "#formSubcategoria", function (e) {
                e.preventDefault();
                const $form = $(this);
                const nome = String($form.find("#subNome").val() || "").trim();
                const categoriaId = String($form.find("#subCategoriaId").val() || "");
                if (!nome) { app.toast("Informe o nome da subcategoria.", "error"); return; }
                if (!categoriaId) { app.toast("Selecione a categoria.", "error"); return; }

                const $btn = $form.find("[data-cfg-sub-submit]").prop("disabled", true);
                post("salvar_subcategoria", {
                    id: String($form.find("#subId").val() || ""),
                    categoria_id: categoriaId,
                    nome: nome,
                    ordem: String($form.find("#subOrdem").val() || "0"),
                    ativo: String($form.find("#subAtivo").val() || "1"),
                }).done(function (dados) {
                    if (!ativo) return;
                    app.toast(dados.mensagem || "Subcategoria salva.");
                    limparSub();
                    carregarTudo();
                }).fail(function (xhr) {
                    if (!ativo) return;
                    app.toast(msgErro(xhr), "error");
                }).always(function () { $btn.prop("disabled", false); });
            });

            // Subcategoria - excluir
            $root.on("click.cfg", "[data-cfg-del-sub]", function () {
                const id = String($(this).attr("data-cfg-del-sub") || "");
                const nome = String($(this).attr("data-cfg-del-sub-name") || "esta subcategoria");
                if (!id) return;
                if (!window.confirm('Excluir a subcategoria "' + nome + '"?')) return;
                post("excluir_subcategoria", { id: id }).done(function (dados) {
                    if (!ativo) return;
                    app.toast(dados.mensagem || "Subcategoria excluída.");
                    limparSub();
                    carregarTudo();
                }).fail(function (xhr) {
                    if (!ativo) return;
                    app.toast(msgErro(xhr), "error");
                });
            });
        },

        destroy: function () {
            ativo = false;
            if ($root) $root.off(".cfg");
            $root = null;
        },
    });
})();
