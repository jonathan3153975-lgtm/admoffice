(function () {
    "use strict";

    var app = window.AdminApp;
    if (!app) {
        return;
    }

    var $root = null;
    var ativo = false;
    var csrf = "";
    var endpoint = "";
    var pedidos = [];
    var opcoes = { grupos: [], equipamentos: [], todos_grupos: [], todos_equipamentos: [], musculos: [], vinculos: { grupo_para_equipamentos: {}, equipamento_para_grupos: {}, grupo_para_musculos: {} } };
    var exercicioIntensidades = {};
    var exercicios = [];
    var bodyMap = null;
    var bodyMapView = "front";
    var carregandoOpcoes = false;

    function urlEndpoint() {
        return endpoint;
    }

    function escopoModais() {
        var $modalRoot = $("#modalRoot");
        return $modalRoot.length ? $modalRoot : $(document);
    }

    function valorFiltroBooleano(attr) {
        if (!$root) return "";
        var $controles = $root.find("[" + attr + "]");
        if (!$controles.length) return "";
        var $marcado = $controles.filter(":checked").first();
        if ($marcado.length) return String($marcado.attr(attr) || $marcado.val() || "1");
        return "0";
    }

    function atualizarRotuloFiltroToggle($input) {
        if (!$root || !$input || !$input.length) return;
        var isCarga = $input.is("[data-ex-filtro-carga]");
        var attr = isCarga ? "data-ex-filtro-carga" : "data-ex-filtro-tempo";
        var termo = isCarga ? "carga" : "tempo";
        var $texto = $root.find("[" + attr + "-texto]");
        if (!$texto.length) $texto = $input.closest(".ex-toggle").find(".ex-toggle-text");
        $texto.text($input.is(":checked") ? "Com " + termo : "Sem " + termo);
    }

    function atualizarRotulosFiltrosToggle() {
        if (!$root) return;
        $root.find("[data-ex-filtro-carga], [data-ex-filtro-tempo]").each(function () {
            atualizarRotuloFiltroToggle($(this));
        });
    }

    function mensagemErro(xhr) {
        try {
            var dados = JSON.parse((xhr && xhr.responseText) || "{}");
            if (dados && dados.mensagem) {
                return String(dados.mensagem);
            }
        } catch (e) { /* sem JSON */ }
        if (xhr && xhr.status === 0) {
            return "Falha de conexão com o servidor.";
        }
        return "Não foi possível concluir a solicitação.";
    }

    function escapeText(value) {
        return String(value == null ? "" : value);
    }

    function toInt(value, fallback) {
        var n = parseInt(value, 10);
        return isFinite(n) ? n : (fallback || 0);
    }

    function getJson(acao, params) {
        var req = $.ajax({
            url: urlEndpoint(),
            method: "GET",
            dataType: "json",
            cache: false,
            data: $.extend({ acao: acao }, params || {}),
        });
        pedidos.push(req);
        req.always(function () {
            pedidos = pedidos.filter(function (item) { return item !== req; });
        });
        return req;
    }

    function postAcao(acao, data) {
        var req = $.ajax({
            url: urlEndpoint(),
            method: "POST",
            dataType: "json",
            cache: false,
            headers: { "X-CSRF-Token": csrf },
            data: $.extend({ acao: acao }, data || {}),
        });
        pedidos.push(req);
        req.always(function () {
            pedidos = pedidos.filter(function (item) { return item !== req; });
        });
        return req;
    }

    function abortarPedidos() {
        pedidos.forEach(function (req) {
            try {
                if (req && req.readyState !== 4) {
                    req.abort();
                }
            } catch (e) { /* noop */ }
        });
        pedidos = [];
    }

    function mostrarErroPainel(mensagem) {
        if (!$root) return;
        var $aviso = $root.find("[data-ex-erro]");
        if ($aviso.length) {
            $aviso.text(mensagem).show();
            return;
        }
        // Fallback discreto sem quebrar layout.
        var $lista = $root.find("[data-ex-lista]");
        if ($lista.length) {
            $lista.empty();
            var $msg = $("<div>").attr("data-ex-erro-inline", "1").addClass("ex-empty-state");
            $msg.text(mensagem);
            $lista.append($msg);
        }
    }

    function limparErroPainel() {
        if (!$root) return;
        $root.find("[data-ex-erro]").hide().text("");
        $root.find("[data-ex-erro-inline]").remove();
    }

    /* ---------- Tabs ---------- */
    function ativarTab(tab) {
        if (!$root) return;
        var alvo = String(tab || "exercicios");
        $root.find("[data-ex-tab]").each(function () {
            var $btn = $(this);
            var ativoTab = String($btn.attr("data-ex-tab")) === alvo;
            $btn.toggleClass("is-active", ativoTab);
            $btn.attr("aria-selected", ativoTab ? "true" : "false");
            $btn.attr("tabindex", ativoTab ? "0" : "-1");
        });
        $root.find("[data-ex-panel]").each(function () {
            var $panel = $(this);
            var ativoPanel = String($panel.attr("data-ex-panel")) === alvo;
            $panel.toggleClass("is-active", ativoPanel);
            $panel.prop("hidden", !ativoPanel);
        });
    }

    /* ---------- Opções / filtros ---------- */
    function normalizarVinculos(raw) {
        var v = raw && typeof raw === "object" ? raw : {};
        var g2e = v.grupo_para_equipamentos && typeof v.grupo_para_equipamentos === "object" ? v.grupo_para_equipamentos : {};
        var e2g = v.equipamento_para_grupos && typeof v.equipamento_para_grupos === "object" ? v.equipamento_para_grupos : {};
        var g2m = v.grupo_para_musculos && typeof v.grupo_para_musculos === "object" ? v.grupo_para_musculos : {};
        // Algumas implementações podem usar nomes diferentes; tolerar.
        if (!Object.keys(g2e).length && v.grupo_id) g2e = v.grupo_id;
        if (!Object.keys(e2g).length && v.equipamento_id) e2g = v.equipamento_id;
        return { grupo_para_equipamentos: g2e, equipamento_para_grupos: e2g, grupo_para_musculos: g2m };
    }

    function aplicarOpcoes(dados) {
        opcoes.grupos = Array.isArray(dados.grupos) ? dados.grupos : [];
        opcoes.equipamentos = Array.isArray(dados.equipamentos) ? dados.equipamentos : [];
        opcoes.todos_grupos = Array.isArray(dados.todos_grupos) ? dados.todos_grupos : opcoes.grupos.slice();
        opcoes.todos_equipamentos = Array.isArray(dados.todos_equipamentos) ? dados.todos_equipamentos : opcoes.equipamentos.slice();
        opcoes.musculos = Array.isArray(dados.musculos) ? dados.musculos : [];
        opcoes.vinculos = normalizarVinculos(dados.vinculos);
    }

    function preencherSelect($select, itens, placeholder, selecionado) {
        if (!$select || !$select.length) return;
        var atual = selecionado !== undefined ? String(selecionado) : String($select.val() || "");
        $select.empty();
        $select.append($("<option>").val("").text(placeholder || "Todos"));
        (itens || []).forEach(function (item) {
            var id = String(item.id);
            var nome = escapeText(item.nome || ("Item " + id));
            $select.append($("<option>").val(id).text(nome));
        });
        if (atual && $select.find('option[value="' + atual.replace(/"/g, '\\"') + '"]').length) {
            $select.val(atual);
        } else {
            $select.val("");
        }
    }

    function idsPermitidosPorGrupo(grupoId) {
        var gid = String(grupoId || "");
        if (!gid) return null;
        var mapa = opcoes.vinculos.grupo_para_equipamentos || {};
        var lista = mapa[gid] || mapa[String(toInt(gid, 0))];
        if (!Array.isArray(lista)) return null;
        return lista.map(function (v) { return String(v); });
    }

    function idsPermitidosPorEquipamento(equipamentoId) {
        var eid = String(equipamentoId || "");
        if (!eid) return null;
        var mapa = opcoes.vinculos.equipamento_para_grupos || {};
        var lista = mapa[eid] || mapa[String(toInt(eid, 0))];
        if (!Array.isArray(lista)) return null;
        return lista.map(function (v) { return String(v); });
    }

    function filtrarItensPorIds(itens, idsPermitidos) {
        if (!idsPermitidos) return itens || [];
        var set = {};
        idsPermitidos.forEach(function (id) { set[String(id)] = true; });
        return (itens || []).filter(function (item) { return !!set[String(item.id)]; });
    }

    function atualizarFiltrosUI() {
        if (!$root) return;
        var $grupo = $root.find("[data-ex-filtro-grupo]");
        var $equip = $root.find("[data-ex-filtro-equipamento]");
        var grupoId = String($grupo.val() || "");
        var equipId = String($equip.val() || "");

        var grupos = opcoes.grupos;
        var equipamentos = opcoes.equipamentos;
        var equipPermitidos = idsPermitidosPorGrupo(grupoId);
        var gruposPermitidos = idsPermitidosPorEquipamento(equipId);
        if (equipPermitidos) equipamentos = filtrarItensPorIds(equipamentos, equipPermitidos);
        if (gruposPermitidos) grupos = filtrarItensPorIds(grupos, gruposPermitidos);

        preencherSelect($grupo, grupos, "Todos os grupos", grupoId);
        preencherSelect($equip, equipamentos, "Todos os equipamentos", equipId);
    }

    function carregarOpcoes(params) {
        carregandoOpcoes = true;
        return getJson("opcoes", params || {})
            .done(function (dados) {
                if (!ativo) return;
                if (!dados || dados.ok !== true) {
                    mostrarErroPainel((dados && dados.mensagem) || "Não foi possível carregar as opções.");
                    return;
                }
                aplicarOpcoes(dados);
                atualizarFiltrosUI();
                renderizarMusculosForm();
                renderizarListaGrupos();
                renderizarListaEquipamentos();
            })
            .fail(function (xhr, status) {
                if (!ativo || status === "abort") return;
                mostrarErroPainel(mensagemErro(xhr));
            })
            .always(function () {
                carregandoOpcoes = false;
            });
    }

    function filtrosAtuais() {
        if (!$root) return {};
        return {
            grupo_id: String($root.find("[data-ex-filtro-grupo]").val() || ""),
            equipamento_id: String($root.find("[data-ex-filtro-equipamento]").val() || ""),
            com_carga: valorFiltroBooleano("data-ex-filtro-carga"),
            com_tempo: valorFiltroBooleano("data-ex-filtro-tempo"),
            busca: String($root.find("[data-ex-busca]").val() || "").trim(),
        };
    }
    function renderizarListaExercicios() {
        if (!$root) return;
        var $lista = $root.find("[data-ex-lista]");
        if (!$lista.length) return;
        $lista.empty();

        var $contador = $root.find("[data-ex-contador]");
        var total = exercicios.length;
        if ($contador.length) {
            $contador.text(total === 1 ? "1 exercício" : total + " exercícios");
        }

        var isTable = $lista.is("tbody");

        if (!total) {
            if (isTable) {
                var $vazioTr = $("<tr>");
                $vazioTr.append($("<td>").attr("colspan", "5").addClass("ex-empty").text("Nenhum exercício encontrado."));
                $lista.append($vazioTr);
            } else {
                var $vazio = $("<div>").addClass("ex-empty-state");
                $vazio.text("Nenhum exercício encontrado.");
                $lista.append($vazio);
            }
            return;
        }

        exercicios.forEach(function (ex) {
            var id = String(ex.id);
            var nome = escapeText(ex.nome || "");
            var grupo = escapeText(ex.grupo_nome || "-");
            var equip = escapeText(ex.equipamento_nome || "-");
            var flags = [];
            if (Number(ex.carga) === 1) flags.push("Carga");
            if (Number(ex.repeticoes) === 1) flags.push("Repetições");
            if (Number(ex.tempo) === 1) flags.push("Tempo");
            if (Number(ex.distancia) === 1) flags.push("Distância");
            if (Number(ex.series) === 1) flags.push("Séries");
            var flagsTxt = flags.length ? flags.join(", ") : "-";

            if (isTable) {
                var $tr = $("<tr>").attr("data-ex-id", id);
                $tr.append($("<td>").addClass("cell-strong").text(nome));
                $tr.append($("<td>").text(grupo));
                $tr.append($("<td>").text(equip));
                $tr.append($("<td>").addClass("cell-muted").text(flagsTxt));
                var $acoes = $("<td>").addClass("text-right");
                var $tableActions = $("<div>").addClass("table-actions");
                var $btnEdit = $("<button>").attr({ type: "button", "data-ex-editar": id, "aria-label": "Editar exercício " + nome }).addClass("btn-icon");
                $btnEdit.append($("<i>").addClass("fa fa-pencil").attr("aria-hidden", "true"));
                var $btnDel = $("<button>").attr({ type: "button", "data-ex-excluir": id, "data-ex-nome": nome, "aria-label": "Excluir exercício " + nome }).addClass("btn-icon");
                $btnDel.append($("<i>").addClass("fa fa-trash-o").attr("aria-hidden", "true"));
                $tableActions.append($btnEdit, $btnDel);
                $acoes.append($tableActions);
                $tr.append($acoes);
                $lista.append($tr);
            } else {
                var $card = $("<div>").addClass("ex-card").attr("data-ex-id", id);
                var $head = $("<div>").addClass("ex-card-head");
                $head.append($("<strong>").addClass("ex-card-title").text(nome));
                var $meta = $("<div>").addClass("ex-card-meta");
                $meta.append($("<span>").text(grupo));
                $meta.append($("<span>").text(" · "));
                $meta.append($("<span>").text(equip));
                var $flags = $("<div>").addClass("ex-card-flags").text(flagsTxt);
                var $actions = $("<div>").addClass("ex-card-actions");
                var $b1 = $("<button>").attr({ type: "button", "data-ex-editar": id }).addClass("btn btn-sm");
                $b1.text("Editar");
                var $b2 = $("<button>").attr({ type: "button", "data-ex-excluir": id, "data-ex-nome": nome }).addClass("btn btn-sm btn-danger");
                $b2.text("Excluir");
                $actions.append($b1, $b2);
                $card.append($head, $meta, $flags, $actions);
                $lista.append($card);
            }
        });
    }

    function carregarLista() {
        limparErroPainel();
        var params = filtrosAtuais();
        return getJson("listar", params)
            .done(function (dados) {
                if (!ativo) return;
                if (!dados || dados.ok !== true) {
                    exercicios = [];
                    renderizarListaExercicios();
                    mostrarErroPainel((dados && dados.mensagem) || "Não foi possível carregar os exercícios.");
                    return;
                }
                exercicios = Array.isArray(dados.exercicios) ? dados.exercicios : [];
                renderizarListaExercicios();
            })
            .fail(function (xhr, status) {
                if (!ativo || status === "abort") return;
                exercicios = [];
                renderizarListaExercicios();
                mostrarErroPainel(mensagemErro(xhr));
            });
    }

    /* ---------- Grupos / Equipamentos (CRUD simples) ---------- */
    function encontrarPorId(lista, id) {
        var sid = String(id);
        return (lista || []).find(function (item) { return String(item.id) === sid; }) || null;
    }

    function renderizarListaGrupos() {
        if (!$root) return;
        var $lista = $root.find("[data-ex-grupos-lista]");
        if (!$lista.length) return;
        var isTable = $lista.is("tbody");
        $lista.empty();

        if (!opcoes.grupos.length) {
            if (isTable) {
                var $vazioTr = $("<tr>").attr("data-ex-grupos-empty", "1");
                $vazioTr.append($("<td>").attr("colspan", "5").addClass("ex-empty").text("Nenhum grupo muscular cadastrado."));
                $lista.append($vazioTr);
            } else {
                $lista.append($("<div>").addClass("ex-empty-state").text("Nenhum grupo muscular cadastrado."));
            }
            return;
        }

        opcoes.grupos.forEach(function (g) {
            var id = String(g.id);
            var nome = escapeText(g.nome || "");
            var descricao = escapeText(g.descricao || "");
            var ativo = Number(g.ativo) !== 0;
            var ordem = toInt(g.ordem, 0);

            if (!isTable) {
                var $item = $("<div>").addClass("ex-simple-item").attr("data-grupo-id", id);
                $item.append($("<span>").addClass("ex-simple-name").text(nome));
                var $actions = $("<div>").addClass("ex-simple-actions");
                $actions.append($("<button>").attr({ type: "button", "data-ex-editar-grupo": id }).addClass("btn btn-sm").text("Editar"));
                $actions.append($("<button>").attr({ type: "button", "data-ex-excluir-grupo": id, "data-ex-nome": nome }).addClass("btn btn-sm btn-danger").text("Excluir"));
                $item.append($actions);
                $lista.append($item);
                return;
            }

            var $tr = $("<tr>").attr("data-ex-grupo-id", id);
            $tr.append($("<td>").addClass("cell-strong").text(nome));
            $tr.append($("<td>").addClass("cell-muted").text(descricao !== "" ? descricao : "—"));
            $tr.append($("<td>").text(String(ordem)));
            $tr.append($("<td>").append($("<span>").addClass("badge " + (ativo ? "badge--success" : "badge--neutral")).text(ativo ? "Ativo" : "Inativo")));
            var $actionsTd = $("<td>").addClass("text-right");
            var $tableActions = $("<div>").addClass("table-actions");
            var $btnEdit = $("<button>").attr({ type: "button", "data-ex-editar-grupo": id, "aria-label": "Editar grupo " + nome }).addClass("btn-icon");
            $btnEdit.append($("<i>").addClass("fa fa-pencil").attr("aria-hidden", "true"));
            var $btnDel = $("<button>").attr({ type: "button", "data-ex-excluir-grupo": id, "data-ex-nome": nome, "aria-label": "Excluir grupo " + nome }).addClass("btn-icon");
            $btnDel.append($("<i>").addClass("fa fa-trash-o").attr("aria-hidden", "true"));
            $tableActions.append($btnEdit, $btnDel);
            $actionsTd.append($tableActions);
            $tr.append($actionsTd);
            $lista.append($tr);
        });
    }

    function renderizarListaEquipamentos() {
        if (!$root) return;
        var $lista = $root.find("[data-ex-equipamentos-lista]");
        if (!$lista.length) return;
        var isTable = $lista.is("tbody");
        $lista.empty();

        if (!opcoes.equipamentos.length) {
            if (isTable) {
                var $vazioTr = $("<tr>").attr("data-ex-equipamentos-empty", "1");
                $vazioTr.append($("<td>").attr("colspan", "5").addClass("ex-empty").text("Nenhum equipamento cadastrado."));
                $lista.append($vazioTr);
            } else {
                $lista.append($("<div>").addClass("ex-empty-state").text("Nenhum equipamento cadastrado."));
            }
            return;
        }

        opcoes.equipamentos.forEach(function (e) {
            var id = String(e.id);
            var nome = escapeText(e.nome || "");
            var descricao = escapeText(e.descricao || "");
            var ativo = Number(e.ativo) !== 0;
            var ordem = toInt(e.ordem, 0);

            if (!isTable) {
                var $item = $("<div>").addClass("ex-simple-item").attr("data-equipamento-id", id);
                $item.append($("<span>").addClass("ex-simple-name").text(nome));
                var $actions = $("<div>").addClass("ex-simple-actions");
                $actions.append($("<button>").attr({ type: "button", "data-ex-editar-equipamento": id }).addClass("btn btn-sm").text("Editar"));
                $actions.append($("<button>").attr({ type: "button", "data-ex-excluir-equipamento": id, "data-ex-nome": nome }).addClass("btn btn-sm btn-danger").text("Excluir"));
                $item.append($actions);
                $lista.append($item);
                return;
            }

            var $tr = $("<tr>").attr("data-ex-equipamento-id", id);
            $tr.append($("<td>").addClass("cell-strong").text(nome));
            $tr.append($("<td>").addClass("cell-muted").text(descricao !== "" ? descricao : "—"));
            $tr.append($("<td>").text(String(ordem)));
            $tr.append($("<td>").append($("<span>").addClass("badge " + (ativo ? "badge--success" : "badge--neutral")).text(ativo ? "Ativo" : "Inativo")));
            var $actionsTd = $("<td>").addClass("text-right");
            var $tableActions = $("<div>").addClass("table-actions");
            var $btnEdit = $("<button>").attr({ type: "button", "data-ex-editar-equipamento": id, "aria-label": "Editar equipamento " + nome }).addClass("btn-icon");
            $btnEdit.append($("<i>").addClass("fa fa-pencil").attr("aria-hidden", "true"));
            var $btnDel = $("<button>").attr({ type: "button", "data-ex-excluir-equipamento": id, "data-ex-nome": nome, "aria-label": "Excluir equipamento " + nome }).addClass("btn-icon");
            $btnDel.append($("<i>").addClass("fa fa-trash-o").attr("aria-hidden", "true"));
            $tableActions.append($btnEdit, $btnDel);
            $actionsTd.append($tableActions);
            $tr.append($actionsTd);
            $lista.append($tr);
        });
    }

    function renderizarChecklistVinculo($form, itens, fieldName, idPrefix, vazioTexto) {
        var $grid = $form.find(".ex-check-grid").first();
        if (!$grid.length) return;
        $grid.empty();
        if (!itens.length) {
            $grid.append($("<p>").addClass("ex-empty ex-empty--inline").text(vazioTexto));
            return;
        }
        itens.forEach(function (item) {
            var id = String(item.id);
            var $label = $("<label>").addClass("ex-check-item").attr("for", idPrefix + id);
            var $cb = $("<input>").attr({ type: "checkbox", id: idPrefix + id, value: id }).attr("name", fieldName + "[]");
            $label.append($cb, $("<span>").text(escapeText(item.nome || "")));
            $grid.append($label);
        });
    }

    function renderizarMusculosGrupoForm(grupo) {
        var $form = $("#formGrupo");
        if (!$form.length) return;
        var $lista = $form.find("[data-ex-grupo-musculos-lista]");
        if (!$lista.length) return;

        var gid = String(grupo ? grupo.id : "");
        var vinculados = [];
        if (grupo && Array.isArray(grupo.musculos)) {
            vinculados = grupo.musculos.slice();
        } else if (gid && opcoes.vinculos.grupo_para_musculos) {
            var mapa = opcoes.vinculos.grupo_para_musculos;
            vinculados = mapa[gid] || mapa[String(toInt(gid, 0))] || [];
        }
        var set = {};
        (Array.isArray(vinculados) ? vinculados : []).forEach(function (id) {
            set[String(id)] = true;
        });

        $lista.empty();
        if (!opcoes.musculos.length) {
            $lista.append($("<p>").addClass("ex-empty ex-empty--inline").text("Nenhum músculo disponível. Cadastre as tabelas do módulo."));
            return;
        }

        var agrupados = {};
        var ordem = [];
        opcoes.musculos.forEach(function (m) {
            var base = String(m.codigo_base || m.codigo || "");
            if (!base) return;
            if (!agrupados[base]) {
                agrupados[base] = {
                    codigo_base: base,
                    nome_base: String(m.nome_base || m.nome || base),
                    musculos: [],
                };
                ordem.push(base);
            }
            agrupados[base].musculos.push(m);
        });

        ordem.forEach(function (base) {
            var g = agrupados[base];
            var ids = (g.musculos || []).map(function (m) { return String(m.id); });
            var marcado = ids.some(function (id) { return !!set[id]; });
            var sufixo = ids.length > 1 ? " (E/D)" : "";
            var $label = $("<label>").addClass("ex-check-item").attr("for", "grupoMusculo" + base);
            var $cb = $("<input>").attr({
                type: "checkbox",
                id: "grupoMusculo" + base,
                value: base,
                name: "musculos_grupo[]",
                "data-ex-grupo-musculo": base,
                "data-musculos": ids.join(","),
            });
            $cb.prop("checked", marcado);
            $label.append($cb, $("<span>").text(g.nome_base + sufixo));
            $lista.append($label);
        });
    }

    function abrirModalGrupo(grupo) {
        var $form = $("#formGrupo");
        if (!$form.length) return;
        $form[0].reset();
        var gruposDisponiveis = (opcoes.todos_grupos && opcoes.todos_grupos.length) ? opcoes.todos_grupos : opcoes.grupos;
        var equipamentosDisponiveis = (opcoes.todos_equipamentos && opcoes.todos_equipamentos.length) ? opcoes.todos_equipamentos : opcoes.equipamentos;
        renderizarChecklistVinculo($form, equipamentosDisponiveis, "equipamentos", "grupoEquip", "Nenhum equipamento cadastrado.");
        renderizarMusculosGrupoForm(grupo);
        $form.find('[name="id"]').val(grupo ? String(grupo.id) : "");
        $form.find('[name="nome"]').val(grupo ? escapeText(grupo.nome || "") : "");
        $form.find('[name="descricao"]').val(grupo ? escapeText(grupo.descricao || "") : "");
        $form.find('[name="ordem"]').val(grupo ? String(toInt(grupo.ordem, 0)) : "0");
        $form.find('[name="ativo"]').val(grupo && Number(grupo.ativo) === 0 ? "0" : "1");
        // equipamentos vinculados (checkboxes/lista multi)
        var vinculos = (opcoes.vinculos.grupo_para_equipamentos || {})[String(grupo ? grupo.id : "")] || [];
        var set = {};
        (vinculos || []).forEach(function (id) { set[String(id)] = true; });
        $form.find('[name="equipamentos[]"]').each(function () {
            $(this).prop("checked", !!set[String($(this).val())]);
        });
        app.openModal("#modalNovoGrupo");
    }

    function abrirModalEquipamento(equip) {
        var $form = $("#formEquipamento");
        if (!$form.length) return;
        $form[0].reset();
        var gruposDisponiveis = (opcoes.todos_grupos && opcoes.todos_grupos.length) ? opcoes.todos_grupos : opcoes.grupos;
        renderizarChecklistVinculo($form, gruposDisponiveis, "grupos_musculares", "equipGrupo", "Nenhum grupo muscular cadastrado.");
        $form.find('[name="id"]').val(equip ? String(equip.id) : "");
        $form.find('[name="nome"]').val(equip ? escapeText(equip.nome || "") : "");
        $form.find('[name="descricao"]').val(equip ? escapeText(equip.descricao || "") : "");
        $form.find('[name="ordem"]').val(equip ? String(toInt(equip.ordem, 0)) : "0");
        $form.find('[name="ativo"]').val(equip && Number(equip.ativo) === 0 ? "0" : "1");
        var vinculos = (opcoes.vinculos.equipamento_para_grupos || {})[String(equip ? equip.id : "")] || [];
        var set = {};
        (vinculos || []).forEach(function (id) { set[String(id)] = true; });
        $form.find('[name="grupos_musculares[]"]').each(function () {
            $(this).prop("checked", !!set[String($(this).val())]);
        });
        app.openModal("#modalNovoEquipamento");
    }
    /* ---------- Formulário de exercício / mapa muscular ---------- */
    function getFormExercicio() {
        return document.getElementById("formExercicio");
    }

    function ativarAbaFormExercicio(tab) {
        var $form = $(getFormExercicio());
        if (!$form.length) return;
        var alvo = String(tab || "basico");
        $form.find("[data-ex-form-tab]").each(function () {
            var $btn = $(this);
            var on = String($btn.attr("data-ex-form-tab")) === alvo;
            $btn.toggleClass("is-active", on)
                .attr("aria-selected", on ? "true" : "false")
                .attr("tabindex", on ? "0" : "-1");
        });
        $form.find("[data-ex-form-panel]").each(function () {
            var $panel = $(this);
            var on = String($panel.attr("data-ex-form-panel")) === alvo;
            $panel.toggleClass("is-active", on).prop("hidden", !on);
        });
    }

    function normalizarIntensidade(valor) {
        var n = toInt(valor, 0);
        if (n < 0) return 0;
        if (n > 10) return 10;
        return n;
    }

    function getIntensidadeInput(musculoId) {
        if (!$root) return $();
        return escopoModais().find('[data-ex-intensidade="' + String(musculoId) + '"]');
    }

    function gruposFormSelecionados() {
        var primarios = [];
        var secundarios = [];
        if (!$root) return { primarios: primarios, secundarios: secundarios };
        var $form = $(getFormExercicio());
        $form.find("[data-ex-grupo-primario]:checked").each(function () {
            primarios.push(String($(this).val() || $(this).attr("data-ex-grupo-primario") || ""));
        });
        $form.find("[data-ex-grupo-secundario]:checked").each(function () {
            secundarios.push(String($(this).val() || $(this).attr("data-ex-grupo-secundario") || ""));
        });
        primarios = primarios.filter(Boolean);
        secundarios = secundarios.filter(function (id) {
            return id && primarios.indexOf(id) === -1;
        });
        return { primarios: primarios, secundarios: secundarios };
    }

    function renderizarGruposForm() {
        if (!$root) return;
        var $form = $(getFormExercicio());
        if (!$form.length) return;
        var $prim = $form.find("[data-ex-grupos-primarios]");
        var $sec = $form.find("[data-ex-grupos-secundarios]");
        if (!$prim.length || !$sec.length) return;

        var selPrim = {};
        var selSec = {};
        $prim.find("[data-ex-grupo-primario]:checked").each(function () { selPrim[String($(this).val())] = true; });
        $sec.find("[data-ex-grupo-secundario]:checked").each(function () { selSec[String($(this).val())] = true; });

        var grupos = (opcoes.todos_grupos && opcoes.todos_grupos.length) ? opcoes.todos_grupos : opcoes.grupos;

        function montar($container, attr, prefix, checkedMap) {
            $container.empty();
            if (!grupos.length) {
                $container.append($("<p>").addClass("ex-empty ex-empty--inline").text("Nenhum grupo muscular cadastrado."));
                return;
            }
            grupos.forEach(function (g) {
                var id = String(g.id);
                var $label = $("<label>").addClass("ex-check-item").attr("for", prefix + id);
                var $cb = $("<input>").attr({ type: "checkbox", id: prefix + id, value: id }).attr(attr, id);
                $cb.prop("checked", !!checkedMap[id]);
                $label.append($cb, $("<span>").text(escapeText(g.nome || "")));
                $container.append($label);
            });
        }

        montar($prim, "data-ex-grupo-primario", "exGrupoPrim", selPrim);
        montar($sec, "data-ex-grupo-secundario", "exGrupoSec", selSec);
    }

    function coletarIntensidadesAtuais() {
        if (!$root) return;
        var $form = $(getFormExercicio());
        $form.find("[data-ex-intensidade]").each(function () {
            var id = String($(this).attr("data-ex-intensidade") || "");
            if (id) exercicioIntensidades[id] = normalizarIntensidade($(this).val());
        });
    }

    function musculosDosGruposSelecionados() {
        var sel = gruposFormSelecionados();
        var grupos = (opcoes.todos_grupos && opcoes.todos_grupos.length) ? opcoes.todos_grupos : opcoes.grupos;
        var porId = {};
        grupos.forEach(function (g) { porId[String(g.id)] = g; });

        var idsSelecionados = {};
        function adicionarGrupo(gid) {
            var g = porId[String(gid)];
            if (!g) return;
            (Array.isArray(g.musculos) ? g.musculos : []).forEach(function (mid) {
                idsSelecionados[String(mid)] = true;
            });
        }
        sel.primarios.forEach(adicionarGrupo);
        sel.secundarios.forEach(adicionarGrupo);

        var lista = [];
        (opcoes.musculos || []).forEach(function (m) {
            if (idsSelecionados[String(m.id)]) lista.push(m);
        });

        // Compatibilidade: se os grupos selecionados ainda não têm músculos vinculados,
        // mantém músculos já gravados no exercício em edição.
        if (!lista.length && Object.keys(exercicioIntensidades).length) {
            var idsFallback = {};
            Object.keys(exercicioIntensidades).forEach(function (id) { idsFallback[String(id)] = true; });
            (opcoes.musculos || []).forEach(function (m) {
                if (idsFallback[String(m.id)]) lista.push(m);
            });
        }
        return lista;
    }

    function codigosDoMusculoItem($row) {
        var raw = String($row.attr("data-codigos") || $row.attr("data-codigo") || "");
        return raw.split(",").map(function (c) { return String(c || "").trim(); }).filter(Boolean);
    }

    function idsDoMusculoItem($row) {
        var ids = [];
        $row.find("[data-ex-intensidade]").each(function () {
            var id = String($(this).attr("data-ex-intensidade") || "");
            if (id && ids.indexOf(id) === -1) ids.push(id);
        });
        return ids;
    }

    function atualizarDestaqueMusculoItem($row) {
        if (!$row || !$row.length) return;
        var $input = $row.find(".ex-intensity-input").first();
        if (!$input.length) $input = $row.find("[data-ex-intensidade]").first();
        var preenchido = normalizarIntensidade($input.val()) > 0;
        $row.toggleClass("is-filled", preenchido).attr("data-preenchido", preenchido ? "1" : "0");
    }

    function renderizarMusculosTrabalhados() {
        if (!$root) return;
        var $lista = escopoModais().find("[data-ex-musculos-lista]");
        if (!$lista.length) return;
        coletarIntensidadesAtuais();
        var lista = musculosDosGruposSelecionados();
        $lista.empty();

        if (!lista.length) {
            var $vazio = $("<p>").addClass("ex-empty ex-empty--inline");
            $vazio.append(document.createTextNode("Selecione grupos musculares na aba "));
            $vazio.append($("<strong>").text("Músculos trabalhados"));
            $vazio.append(document.createTextNode(" para definir a intensidade por músculo."));
            $lista.append($vazio);
            atualizarMapaMuscular();
            return;
        }

        var agrupados = {};
        var ordem = [];
        lista.forEach(function (m) {
            var codigo = String(m.codigo || "");
            var base = String(m.codigo_base || codigo.replace(/-(?:left|right)$/, "") || ("id-" + String(m.id)));
            if (!agrupados[base]) {
                agrupados[base] = {
                    codigo_base: base,
                    nome_base: String(m.nome_base || m.nome || codigo || ("Músculo " + String(m.id))),
                    vista: String(m.vista || "front") === "back" ? "back" : "front",
                    musculos: [],
                };
                ordem.push(base);
            }
            agrupados[base].musculos.push(m);
        });

        var vistas = { front: [], back: [] };
        ordem.forEach(function (base) {
            var grupo = agrupados[base];
            vistas[grupo.vista === "back" ? "back" : "front"].push(grupo);
        });

        function renderizarVista(titulo, itens) {
            if (!itens.length) return;
            var $group = $("<div>").addClass("ex-muscle-group");
            $group.append($("<p>").addClass("ex-muscle-group-title").text(titulo));
            itens.forEach(function (g) {
                var ids = [];
                var codigos = [];
                var valor = 0;
                (g.musculos || []).forEach(function (m) {
                    var id = String(m.id);
                    var codigo = String(m.codigo || "");
                    if (id && ids.indexOf(id) === -1) ids.push(id);
                    if (codigo && codigos.indexOf(codigo) === -1) codigos.push(codigo);
                    var atual = exercicioIntensidades[id] !== undefined ? normalizarIntensidade(exercicioIntensidades[id]) : 0;
                    if (atual > valor) valor = atual;
                });
                if (!ids.length) return;
                var valorNormalizado = normalizarIntensidade(valor);
                ids.forEach(function (id) { exercicioIntensidades[id] = valorNormalizado; });
                var nome = escapeText(g.nome_base || ids[0]);
                if (ids.length > 1) nome += " (E/D)";
                var $row = $("<div>").addClass("ex-muscle-item").toggleClass("is-filled", valorNormalizado > 0).attr({
                    "data-ex-musculo-item": "1",
                    "data-musculo-id": ids[0],
                    "data-musculos": ids.join(","),
                    "data-codigo": String(g.codigo_base || ""),
                    "data-codigos": codigos.join(","),
                    "data-vista": String(g.vista || "front"),
                    "data-preenchido": valorNormalizado > 0 ? "1" : "0",
                });
                $row.append($("<span>").addClass("ex-muscle-name").text(nome));
                var $label = $("<label>").addClass("ex-muscle-intensity");
                $label.append($("<span>").addClass("sr-only").text("Intensidade para " + nome));
                var $int = $("<input>").attr({
                    type: "number",
                    min: "0",
                    max: "10",
                    step: "1",
                    value: String(valorNormalizado),
                    inputmode: "numeric",
                    "data-ex-intensidade": ids[0],
                }).addClass("input ex-intensity-input");
                $label.append($int);
                $row.append($label);
                ids.slice(1).forEach(function (idEspelho) {
                    $row.append($("<input>").attr({
                        type: "hidden",
                        value: String(valorNormalizado),
                        "data-ex-intensidade": idEspelho,
                        "data-ex-intensidade-espelho": "1",
                    }));
                });
                $group.append($row);
            });
            $lista.append($group);
        }

        renderizarVista("Frente", vistas.front);
        renderizarVista("Costas", vistas.back);
        atualizarMapaMuscular();
    }

    function coletarEstadoMusculos() {
        var state = {};
        if (!$root) return state;
        var $form = $(getFormExercicio());
        $form.find("[data-ex-musculo-item]").each(function () {
            var $row = $(this);
            var codigos = codigosDoMusculoItem($row);
            if (!codigos.length) return;
            var $input = $row.find(".ex-intensity-input").first();
            if (!$input.length) $input = $row.find("[data-ex-intensidade]").first();
            var intensidade = normalizarIntensidade($input.val());
            codigos.forEach(function (codigo) {
                state[codigo] = { intensidade: intensidade, selected: intensidade > 0 };
            });
        });
        return state;
    }

    function atualizarMapaMuscular() {
        if (!bodyMap) return;
        bodyMap.update(coletarEstadoMusculos());
    }

    function toggleMusculoMapa(codigo) {
        var $form = $(getFormExercicio());
        if (!$form.length) return;
        var alvo = String(codigo || "");
        var $row = $form.find("[data-ex-musculo-item]").filter(function () {
            return codigosDoMusculoItem($(this)).indexOf(alvo) !== -1;
        }).first();
        if (!$row.length) return;
        var $int = $row.find(".ex-intensity-input").first();
        if (!$int.length) $int = $row.find("[data-ex-intensidade]").first();
        var atual = normalizarIntensidade($int.val());
        var novo = atual > 0 ? 0 : 5;
        $row.find("[data-ex-intensidade]").val(String(novo));
        idsDoMusculoItem($row).forEach(function (id) { exercicioIntensidades[id] = novo; });
        atualizarDestaqueMusculoItem($row);
        atualizarMapaMuscular();
    }

    function limparFormularioExercicio() {
        var form = getFormExercicio();
        if (!form) return;
        form.reset();
        $(form).find('[name="id"]').val("");
        var $modal = $(form).closest(".modal");
        var $title = $modal.find('[data-ex-form-title]');
        if (!$title.length) $title = $("#modalNovoExercicioTitulo");
        $title.text("Novo exercício");
        $(form).find('[data-ex-submit-label]').text("Salvar exercício");
        $(form).find("[data-ex-grupo-primario], [data-ex-grupo-secundario]").prop("checked", false);
        exercicioIntensidades = {};
        var $lista = escopoModais().find("[data-ex-musculos-lista]");
        if ($lista.length) {
            $lista.empty();
            var $vazio = $("<p>").addClass("ex-empty ex-empty--inline");
            $vazio.append(document.createTextNode("Selecione grupos musculares na aba "));
            $vazio.append($("<strong>").text("Músculos trabalhados"));
            $vazio.append(document.createTextNode(" para definir a intensidade por músculo."));
            $lista.append($vazio);
        }
        ativarAbaFormExercicio("basico");
        bodyMapView = "front";
        setBodyViewButtons("front");
        if (bodyMap) {
            bodyMap.setView("front");
            bodyMap.update({});
        }
    }

    function setBodyViewButtons(view) {
        if (!$root) return;
        var v = view === "back" ? "back" : "front";
        escopoModais().find("[data-ex-body-view]").each(function () {
            var $btn = $(this);
            var on = String($btn.attr("data-ex-body-view")) === v;
            $btn.toggleClass("is-active", on);
            $btn.attr("aria-pressed", on ? "true" : "false");
        });
    }

    function initBodyMap() {
        if (!$root) return;
        var container = escopoModais().find("[data-ex-body-map]").get(0);
        if (!container) return;
        if (bodyMap) {
            bodyMap.destroy();
            bodyMap = null;
        }
        if (!window.TreinoBodyMap || typeof window.TreinoBodyMap.create !== "function") {
            container.textContent = "";
            var aviso = document.createElement("div");
            aviso.className = "treino-body-map-notice";
            aviso.setAttribute("role", "status");
            aviso.style.padding = "12px";
            aviso.style.fontSize = "0.875rem";
            aviso.style.color = "#666";
            aviso.style.textAlign = "center";
            aviso.textContent = "Mapa muscular indisponível no momento. Use a lista de músculos abaixo.";
            container.appendChild(aviso);
            return;
        }
        bodyMap = window.TreinoBodyMap.create(container, {
            view: bodyMapView,
            readOnly: false,
            onMuscleClick: function (codigo) {
                if (!ativo) return;
                toggleMusculoMapa(codigo);
            },
        });
        atualizarMapaMuscular();
    }

    function abrirNovoExercicio() {
        renderizarGruposForm();
        limparFormularioExercicio();
        atualizarFiltrosFormularioExercicio();
        renderizarMusculosTrabalhados();
        app.openModal("#modalNovoExercicio");
        window.setTimeout(function () {
            if (!ativo) return;
            atualizarMapaMuscular();
        }, 60);
    }

    function preencherFormularioExercicio(ex) {
        var form = getFormExercicio();
        if (!form) return;
        renderizarGruposForm();
        limparFormularioExercicio();
        $(form).find('[name="id"]').val(String(ex.id));
        $(form).find('[name="nome"]').val(escapeText(ex.nome || ""));
        $(form).find('[name="grupo_muscular_id"]').val(String(ex.grupo_muscular_id || ""));
        $(form).find('[name="equipamento_id"]').val(String(ex.equipamento_id || ""));
        $(form).find('[name="carga"]').prop("checked", Number(ex.carga) === 1);
        $(form).find('[name="repeticoes"]').prop("checked", Number(ex.repeticoes) === 1);
        $(form).find('[name="tempo"]').prop("checked", Number(ex.tempo) === 1);
        $(form).find('[name="distancia"]').prop("checked", Number(ex.distancia) === 1);
        $(form).find('[name="series"]').prop("checked", Number(ex.series) === 1);
        var $modal = $(form).closest(".modal");
        var $title = $modal.find('[data-ex-form-title]');
        if (!$title.length) $title = $("#modalNovoExercicioTitulo");
        $title.text("Editar exercício");
        $(form).find('[data-ex-submit-label]').text("Salvar alterações");

        var intensidades = {};
        var musculos = Array.isArray(ex.musculos) ? ex.musculos : [];
        musculos.forEach(function (m) {
            if (m && m.id) intensidades[String(m.id)] = normalizarIntensidade(m.intensidade);
        });
        if (ex.intensidades && typeof ex.intensidades === "object") {
            Object.keys(ex.intensidades).forEach(function (id) {
                intensidades[String(id)] = normalizarIntensidade(ex.intensidades[id]);
            });
        }
        exercicioIntensidades = intensidades;

        var grupos = Array.isArray(ex.grupos) ? ex.grupos : [];
        grupos.forEach(function (g) {
            var gid = String(g.id || g.grupo_id || "");
            if (!gid) return;
            var papel = (g.papel === "secundario") ? "secundario" : "primario";
            if (papel === "secundario") {
                $(form).find('[data-ex-grupo-secundario="' + gid + '"]').prop("checked", true);
            } else {
                $(form).find('[data-ex-grupo-primario="' + gid + '"]').prop("checked", true);
            }
        });

        var grupoPrincipal = String(ex.grupo_muscular_id || "");
        if (grupoPrincipal) {
            var $p = $(form).find('[data-ex-grupo-primario="' + grupoPrincipal + '"]');
            var $s = $(form).find('[data-ex-grupo-secundario="' + grupoPrincipal + '"]');
            if ($p.length && !$p.is(":checked") && !$s.is(":checked")) {
                $p.prop("checked", true);
            }
        }

        renderizarMusculosTrabalhados();
        atualizarMapaMuscular();
    }

    function abrirEditarExercicio(id) {
        var sid = String(id);
        var ex = encontrarPorId(exercicios, sid);
        if (ex) {
            preencherFormularioExercicio(ex);
            atualizarFiltrosFormularioExercicio();
            app.openModal("#modalNovoExercicio");
            window.setTimeout(function () { if (ativo) atualizarMapaMuscular(); }, 60);
            return;
        }
        carregarLista().done(function () {
            if (!ativo) return;
            var ex2 = encontrarPorId(exercicios, sid);
            if (!ex2) {
                app.toast("Exercício não encontrado.", "error");
                return;
            }
            preencherFormularioExercicio(ex2);
            atualizarFiltrosFormularioExercicio();
            app.openModal("#modalNovoExercicio");
            window.setTimeout(function () { if (ativo) atualizarMapaMuscular(); }, 60);
        });
    }

    function atualizarFiltrosFormularioExercicio() {
        var form = getFormExercicio();
        if (!form) return;
        var $form = $(form);
        var gruposDisponiveis = (opcoes.todos_grupos && opcoes.todos_grupos.length) ? opcoes.todos_grupos : opcoes.grupos;
        var equipDisponiveis = (opcoes.todos_equipamentos && opcoes.todos_equipamentos.length) ? opcoes.todos_equipamentos : opcoes.equipamentos;
        var $grupo = $form.find('[name="grupo_muscular_id"]');
        var $equip = $form.find('[name="equipamento_id"]');
        if ($grupo.length) {
            var selG = String($grupo.val() || "");
            preencherSelect($grupo, gruposDisponiveis, "Selecione um grupo", selG);
        }
        if ($equip.length) {
            var selE = String($equip.val() || "");
            preencherSelect($equip, equipDisponiveis, "Selecione um equipamento", selE);
        }
    }

    function renderizarMusculosForm() {
        if (!$root) return;
        if (!escopoModais().find("#modalNovoExercicio.is-open").length) return;
        renderizarGruposForm();
        renderizarMusculosTrabalhados();
    }

    function coletarPayloadExercicio() {
        var form = getFormExercicio();
        if (!form) return null;
        var $form = $(form);
        var nome = String($form.find('[name="nome"]').val() || "").trim();
        if (!nome) {
            app.toast("Informe o nome do exercício.", "error");
            ativarAbaFormExercicio("basico");
            $form.find('[name="nome"]').focus();
            return null;
        }

        var sel = gruposFormSelecionados();
        var primarios = sel.primarios.slice();
        var secundarios = sel.secundarios.slice();
        var grupoBasico = String($form.find('[name="grupo_muscular_id"]').val() || "");
        if (grupoBasico && primarios.indexOf(grupoBasico) === -1 && secundarios.indexOf(grupoBasico) === -1) {
            primarios.push(grupoBasico);
        }
        secundarios = secundarios.filter(function (id) { return primarios.indexOf(id) === -1; });

        var intensidades = {};
        $form.find("[data-ex-intensidade]").each(function () {
            var id = String($(this).attr("data-ex-intensidade") || "");
            if (id) intensidades[id] = String(normalizarIntensidade($(this).val()));
        });

        return {
            id: String($form.find('[name="id"]').val() || ""),
            nome: nome,
            grupo_muscular_id: grupoBasico,
            equipamento_id: String($form.find('[name="equipamento_id"]').val() || ""),
            carga: $form.find('[name="carga"]').is(":checked") ? "1" : "0",
            repeticoes: $form.find('[name="repeticoes"]').is(":checked") ? "1" : "0",
            tempo: $form.find('[name="tempo"]').is(":checked") ? "1" : "0",
            distancia: $form.find('[name="distancia"]').is(":checked") ? "1" : "0",
            series: $form.find('[name="series"]').is(":checked") ? "1" : "0",
            usa_grupos: "1",
            grupos_primarios: primarios,
            grupos_secundarios: secundarios,
            intensidades: intensidades,
        };
    }

    function serializarPayloadExercicio(payload) {
        var data = {};
        Object.keys(payload).forEach(function (k) {
            if (k === "grupos_primarios" || k === "grupos_secundarios") {
                data[k] = payload[k];
            } else if (k === "intensidades") {
                Object.keys(payload.intensidades || {}).forEach(function (musculoId) {
                    data["intensidades[" + musculoId + "]"] = payload.intensidades[musculoId];
                });
            } else {
                data[k] = payload[k];
            }
        });
        return data;
    }

    function salvarExercicio() {
        var payload = coletarPayloadExercicio();
        if (!payload) return;
        var $form = $(getFormExercicio());
        var $submit = $form.find('[data-ex-submit]');
        var htmlOriginal = $submit.length ? $submit.html() : null;
        if ($submit.length) $submit.prop("disabled", true).text("Salvando...");

        postAcao("salvar_exercicio", serializarPayloadExercicio(payload))
            .done(function (dados) {
                if (!ativo) return;
                if (!dados || dados.ok !== true) {
                    app.toast((dados && dados.mensagem) || "Não foi possível salvar o exercício.", "error");
                    return;
                }
                app.closeModal("#modalNovoExercicio");
                app.toast(dados.mensagem || "Exercício salvo.");
                carregarOpcoes(filtrosAtuais()).always(function () {
                    if (!ativo) return;
                    carregarLista();
                });
            })
            .fail(function (xhr, status) {
                if (!ativo || status === "abort") return;
                app.toast(mensagemErro(xhr), "error");
            })
            .always(function () {
                if ($submit.length && htmlOriginal !== null) $submit.prop("disabled", false).html(htmlOriginal);
            });
    }

    function excluirExercicio(id, nome) {
        var ok = window.confirm('Excluir o exercício "' + String(nome || "") + '"?\n\nEsta ação não pode ser desfeita.');
        if (!ok) return;
        postAcao("excluir_exercicio", { id: String(id) })
            .done(function (dados) {
                if (!ativo) return;
                if (!dados || dados.ok !== true) {
                    app.toast((dados && dados.mensagem) || "Não foi possível excluir o exercício.", "error");
                    return;
                }
                app.toast(dados.mensagem || "Exercício excluído.");
                carregarLista();
                carregarOpcoes(filtrosAtuais());
            })
            .fail(function (xhr, status) {
                if (!ativo || status === "abort") return;
                app.toast(mensagemErro(xhr), "error");
            });
    }

    function salvarGrupo() {
        var $form = $("#formGrupo");
        if (!$form.length) return;
        var nome = String($form.find('[name="nome"]').val() || "").trim();
        if (!nome) {
            app.toast("Informe o nome do grupo.", "error");
            return;
        }
        var equipamentos = [];
        $form.find('[name="equipamentos[]"]:checked').each(function () { equipamentos.push(String($(this).val())); });
        var musculos = [];
        $form.find("[data-ex-grupo-musculos-lista] input[type='checkbox']:checked").each(function () {
            var ids = String($(this).attr("data-musculos") || "").split(",");
            ids.forEach(function (id) {
                id = String(id).trim();
                if (id && musculos.indexOf(id) === -1) musculos.push(id);
            });
        });
        postAcao("salvar_grupo", {
            id: String($form.find('[name="id"]').val() || ""),
            nome: nome,
            descricao: String($form.find('[name="descricao"]').val() || "").trim(),
            ordem: String($form.find('[name="ordem"]').val() || "0"),
            ativo: String($form.find('[name="ativo"]').val() || "1"),
            equipamentos: equipamentos,
            musculos: musculos,
        })
            .done(function (dados) {
                if (!ativo) return;
                if (!dados || dados.ok !== true) {
                    app.toast((dados && dados.mensagem) || "Não foi possível salvar o grupo.", "error");
                    return;
                }
                app.closeModal("#modalNovoGrupo");
                app.toast(dados.mensagem || "Grupo salvo.");
                carregarOpcoes(filtrosAtuais()).always(function () { if (ativo) carregarLista(); });
            })
            .fail(function (xhr, status) {
                if (!ativo || status === "abort") return;
                app.toast(mensagemErro(xhr), "error");
            });
    }

    function salvarEquipamento() {
        var $form = $("#formEquipamento");
        if (!$form.length) return;
        var nome = String($form.find('[name="nome"]').val() || "").trim();
        if (!nome) {
            app.toast("Informe o nome do equipamento.", "error");
            return;
        }
        var grupos = [];
        $form.find('[name="grupos_musculares[]"]:checked').each(function () { grupos.push(String($(this).val())); });
        postAcao("salvar_equipamento", {
            id: String($form.find('[name="id"]').val() || ""),
            nome: nome,
            descricao: String($form.find('[name="descricao"]').val() || "").trim(),
            ordem: String($form.find('[name="ordem"]').val() || "0"),
            ativo: String($form.find('[name="ativo"]').val() || "1"),
            grupos_musculares: grupos,
        })
            .done(function (dados) {
                if (!ativo) return;
                if (!dados || dados.ok !== true) {
                    app.toast((dados && dados.mensagem) || "Não foi possível salvar o equipamento.", "error");
                    return;
                }
                app.closeModal("#modalNovoEquipamento");
                app.toast(dados.mensagem || "Equipamento salvo.");
                carregarOpcoes(filtrosAtuais()).always(function () { if (ativo) carregarLista(); });
            })
            .fail(function (xhr, status) {
                if (!ativo || status === "abort") return;
                app.toast(mensagemErro(xhr), "error");
            });
    }

    function excluirGrupo(id, nome) {
        var ok = window.confirm('Excluir o grupo "' + String(nome || "") + '"?');
        if (!ok) return;
        postAcao("excluir_grupo", { id: String(id) })
            .done(function (dados) {
                if (!ativo) return;
                if (!dados || dados.ok !== true) {
                    app.toast((dados && dados.mensagem) || "Não foi possível excluir o grupo.", "error");
                    return;
                }
                app.toast(dados.mensagem || "Grupo excluído.");
                carregarOpcoes(filtrosAtuais()).always(function () { if (ativo) carregarLista(); });
            })
            .fail(function (xhr, status) {
                if (!ativo || status === "abort") return;
                app.toast(mensagemErro(xhr), "error");
            });
    }

    function excluirEquipamento(id, nome) {
        var ok = window.confirm('Excluir o equipamento "' + String(nome || "") + '"?');
        if (!ok) return;
        postAcao("excluir_equipamento", { id: String(id) })
            .done(function (dados) {
                if (!ativo) return;
                if (!dados || dados.ok !== true) {
                    app.toast((dados && dados.mensagem) || "Não foi possível excluir o equipamento.", "error");
                    return;
                }
                app.toast(dados.mensagem || "Equipamento excluído.");
                carregarOpcoes(filtrosAtuais()).always(function () { if (ativo) carregarLista(); });
            })
            .fail(function (xhr, status) {
                if (!ativo || status === "abort") return;
                app.toast(mensagemErro(xhr), "error");
            });
    }
    function aoMudarFiltroGrupo() {
        if (!$root || carregandoOpcoes) return;
        var filtros = filtrosAtuais();
        carregarOpcoes({ grupo_id: filtros.grupo_id, equipamento_id: filtros.equipamento_id }).always(function () {
            if (!ativo) return;
            // Se equipamento selecionado não é mais permitido, limpa.
            var $equip = $root.find("[data-ex-filtro-equipamento]");
            if ($equip.length && $equip.val() && !$equip.find('option[value="' + String($equip.val()).replace(/"/g, '\\"') + '"]').length) {
                $equip.val("");
            }
            carregarLista();
        });
    }

    function aoMudarFiltroEquipamento() {
        if (!$root || carregandoOpcoes) return;
        var filtros = filtrosAtuais();
        carregarOpcoes({ grupo_id: filtros.grupo_id, equipamento_id: filtros.equipamento_id }).always(function () {
            if (!ativo) return;
            var $grupo = $root.find("[data-ex-filtro-grupo]");
            if ($grupo.length && $grupo.val() && !$grupo.find('option[value="' + String($grupo.val()).replace(/"/g, '\\"') + '"]').length) {
                $grupo.val("");
            }
            carregarLista();
        });
    }

    function limparFiltros() {
        if (!$root) return;
        $root.find("[data-ex-filtro-grupo]").val("");
        $root.find("[data-ex-filtro-equipamento]").val("");
        $root.find("[data-ex-filtro-carga], [data-ex-filtro-tempo]").prop("checked", false);
        atualizarRotulosFiltrosToggle();
        $root.find("[data-ex-busca]").val("");
        carregarOpcoes({}).always(function () { if (ativo) carregarLista(); });
    }

    function bindEventos() {
        // Tabs
        $root.on("click.exercicios", "[data-ex-tab]", function (e) {
            e.preventDefault();
            ativarTab($(this).attr("data-ex-tab"));
        });

        // Filtros
        $root.on("change.exercicios", "[data-ex-filtro-grupo]", function () {
            aoMudarFiltroGrupo();
        });
        $root.on("change.exercicios", "[data-ex-filtro-equipamento]", function () {
            aoMudarFiltroEquipamento();
        });
        $root.on("change.exercicios", "[data-ex-filtro-carga], [data-ex-filtro-tempo]", function () {
            atualizarRotuloFiltroToggle($(this));
            carregarLista();
        });
        $root.on("input.exercicios", "[data-ex-busca]", function () {
            // debounce simples
            window.clearTimeout($root.data("exBuscaTimer"));
            var t = window.setTimeout(function () {
                if (ativo) carregarLista();
            }, 300);
            $root.data("exBuscaTimer", t);
        });
        $root.on("click.exercicios", "[data-ex-limpar]", function (e) {
            e.preventDefault();
            limparFiltros();
        });

        // Ações lista
        $root.on("click.exercicios", "[data-ex-novo]", function (e) {
            e.preventDefault();
            abrirNovoExercicio();
        });
        $root.on("click.exercicios", "[data-ex-editar]", function (e) {
            e.preventDefault();
            var $btn = $(this);
            var id = String($btn.attr("data-ex-editar") || $btn.attr("data-id") || $btn.closest("[data-ex-id]").attr("data-ex-id") || "");
            if (id) abrirEditarExercicio(id);
        });
        $root.on("click.exercicios", "[data-ex-excluir]", function (e) {
            e.preventDefault();
            var $btn = $(this);
            var id = String($btn.attr("data-ex-excluir") || $btn.attr("data-id") || $btn.closest("[data-ex-id]").attr("data-ex-id") || "");
            excluirExercicio(id, $btn.attr("data-ex-nome"));
        });

        // Grupos
        $root.on("click.exercicios", "[data-ex-novo-grupo]", function (e) {
            e.preventDefault();
            abrirModalGrupo(null);
        });
        $root.on("click.exercicios", "[data-ex-editar-grupo]", function (e) {
            e.preventDefault();
            var $btn = $(this);
            var id = String($btn.attr("data-ex-editar-grupo") || $btn.attr("data-id") || $btn.closest("[data-ex-grupo-id]").attr("data-ex-grupo-id") || "");
            var g = encontrarPorId(opcoes.todos_grupos, id) || encontrarPorId(opcoes.grupos, id);
            if (g) abrirModalGrupo(g);
        });
        $root.on("click.exercicios", "[data-ex-excluir-grupo]", function (e) {
            e.preventDefault();
            var $btn = $(this);
            var id = String($btn.attr("data-ex-excluir-grupo") || $btn.attr("data-id") || $btn.closest("[data-ex-grupo-id]").attr("data-ex-grupo-id") || "");
            excluirGrupo(id, $btn.attr("data-ex-nome"));
        });
        $root.on("click.exercicios", "[data-ex-salvar-grupo]", function (e) {
            e.preventDefault();
            salvarGrupo();
        });

        // Equipamentos
        $root.on("click.exercicios", "[data-ex-novo-equipamento]", function (e) {
            e.preventDefault();
            abrirModalEquipamento(null);
        });
        $root.on("click.exercicios", "[data-ex-editar-equipamento]", function (e) {
            e.preventDefault();
            var $btn = $(this);
            var id = String($btn.attr("data-ex-editar-equipamento") || $btn.attr("data-id") || $btn.closest("[data-ex-equipamento-id]").attr("data-ex-equipamento-id") || "");
            var eq = encontrarPorId(opcoes.todos_equipamentos, id) || encontrarPorId(opcoes.equipamentos, id);
            if (eq) abrirModalEquipamento(eq);
        });
        $root.on("click.exercicios", "[data-ex-excluir-equipamento]", function (e) {
            e.preventDefault();
            var $btn = $(this);
            var id = String($btn.attr("data-ex-excluir-equipamento") || $btn.attr("data-id") || $btn.closest("[data-ex-equipamento-id]").attr("data-ex-equipamento-id") || "");
            excluirEquipamento(id, $btn.attr("data-ex-nome"));
        });
        $root.on("click.exercicios", "[data-ex-salvar-equipamento]", function (e) {
            e.preventDefault();
            salvarEquipamento();
        });

        // Modal forms (estão no #modalRoot)
        $(document).on("submit.exercicios", "#formExercicio", function (e) {
            e.preventDefault();
            salvarExercicio();
        });
        $(document).on("submit.exercicios", "#formGrupo", function (e) {
            e.preventDefault();
            salvarGrupo();
        });
        $(document).on("submit.exercicios", "#formEquipamento", function (e) {
            e.preventDefault();
            salvarEquipamento();
        });

        // Mapa view toggle
        $(document).on("click.exercicios", "[data-ex-body-view]", function (e) {
            e.preventDefault();
            var v = String($(this).attr("data-ex-body-view")) === "back" ? "back" : "front";
            bodyMapView = v;
            setBodyViewButtons(v);
            if (bodyMap) bodyMap.setView(v);
        });

        // Abas do formulário de exercício
        $(document).on("click.exercicios", "[data-ex-form-tab]", function (e) {
            e.preventDefault();
            ativarAbaFormExercicio($(this).attr("data-ex-form-tab"));
        });

        // Grupos musculares trabalhados: primário x secundário
        $(document).on("change.exercicios", "#formExercicio [data-ex-grupo-primario]", function () {
            var id = String($(this).attr("data-ex-grupo-primario") || $(this).val() || "");
            var $form = $(getFormExercicio());
            if ($(this).is(":checked")) {
                $form.find('[data-ex-grupo-secundario="' + id + '"]').prop("checked", false);
                var $basico = $form.find('[name="grupo_muscular_id"]');
                if ($basico.length && !$basico.val()) $basico.val(id);
            }
            renderizarMusculosTrabalhados();
            atualizarMapaMuscular();
        });
        $(document).on("change.exercicios", "#formExercicio [data-ex-grupo-secundario]", function () {
            var id = String($(this).attr("data-ex-grupo-secundario") || $(this).val() || "");
            var $form = $(getFormExercicio());
            if ($(this).is(":checked")) {
                $form.find('[data-ex-grupo-primario="' + id + '"]').prop("checked", false);
                var $basico = $form.find('[name="grupo_muscular_id"]');
                if ($basico.length && String($basico.val()) === id) {
                    var $outro = $form.find('[data-ex-grupo-primario]:checked').first();
                    $basico.val($outro.length ? String($outro.val()) : "");
                }
            }
            renderizarMusculosTrabalhados();
            atualizarMapaMuscular();
        });

        // Grupo principal (aba Básico) -> garante o grupo como primário na aba de grupos
        $(document).on("change.exercicios", "#formExercicio [name='grupo_muscular_id']", function () {
            var id = String($(this).val() || "");
            if (!id) return;
            var $form = $(getFormExercicio());
            $form.find('[data-ex-grupo-secundario="' + id + '"]').prop("checked", false);
            var $prim = $form.find('[data-ex-grupo-primario="' + id + '"]');
            if ($prim.length) $prim.prop("checked", true);
            renderizarMusculosTrabalhados();
            atualizarMapaMuscular();
        });

        // Intensidade por músculo
        $(document).on("input.exercicios change.exercicios", "#formExercicio [data-ex-intensidade]", function () {
            var $input = $(this);
            if ($input.is("[data-ex-intensidade-espelho]")) return;
            var val = normalizarIntensidade($input.val());
            var $row = $input.closest("[data-ex-musculo-item]");
            if ($row.length) {
                $row.find("[data-ex-intensidade]").not($input).val(String(val));
                idsDoMusculoItem($row).forEach(function (id) { exercicioIntensidades[id] = val; });
                atualizarDestaqueMusculoItem($row);
            } else {
                var id = String($input.attr("data-ex-intensidade") || "");
                if (id) exercicioIntensidades[id] = val;
            }
            atualizarMapaMuscular();
        });
    }

    app.register("exercicios", {
        init: function (root) {
            $root = $(root);
            ativo = true;
            csrf = String($root.attr("data-ex-csrf") || "");
            endpoint = app.baseUrl + "controle/treino_catalogo.php";
            pedidos = [];
            exercicios = [];
            opcoes = { grupos: [], equipamentos: [], todos_grupos: [], todos_equipamentos: [], musculos: [], vinculos: { grupo_para_equipamentos: {}, equipamento_para_grupos: {}, grupo_para_musculos: {} } };
            exercicioIntensidades = {};
            bodyMap = null;
            bodyMapView = "front";

            bindEventos();
            ativarTab("exercicios");
            atualizarRotulosFiltrosToggle();
            initBodyMap();

            carregarOpcoes({}).always(function () {
                if (!ativo) return;
                carregarLista();
            });
        },

        destroy: function () {
            ativo = false;
            window.clearTimeout($root && $root.data("exBuscaTimer"));
            abortarPedidos();

            if (bodyMap) {
                try { bodyMap.destroy(); } catch (e) { /* noop */ }
                bodyMap = null;
            }

            if ($root) {
                $root.off(".exercicios");
            }
            $(document).off(".exercicios");

            $root = null;
            csrf = "";
            endpoint = "";
            exercicios = [];
            opcoes = { grupos: [], equipamentos: [], todos_grupos: [], todos_equipamentos: [], musculos: [], vinculos: { grupo_para_equipamentos: {}, equipamento_para_grupos: {}, grupo_para_musculos: {} } };
            exercicioIntensidades = {};
        },
    });
})();
