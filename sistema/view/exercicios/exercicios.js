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
    var opcoes = { grupos: [], equipamentos: [], musculos: [], vinculos: { grupo_para_equipamentos: {}, equipamento_para_grupos: {} } };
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
        var $marcado = $root.find("[" + attr + "]:checked").first();
        return $marcado.length ? String($marcado.attr(attr) || $marcado.val() || "") : "";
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
        // Algumas implementações podem usar nomes diferentes; tolerar.
        if (!Object.keys(g2e).length && v.grupo_id) g2e = v.grupo_id;
        if (!Object.keys(e2g).length && v.equipamento_id) e2g = v.equipamento_id;
        return { grupo_para_equipamentos: g2e, equipamento_para_grupos: e2g };
    }

    function aplicarOpcoes(dados) {
        opcoes.grupos = Array.isArray(dados.grupos) ? dados.grupos : [];
        opcoes.equipamentos = Array.isArray(dados.equipamentos) ? dados.equipamentos : [];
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
        var $grid = $form.find(".ex-check-grid");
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

    function abrirModalGrupo(grupo) {
        var $form = $("#formGrupo");
        if (!$form.length) return;
        $form[0].reset();
        renderizarChecklistVinculo($form, opcoes.equipamentos, "equipamentos", "grupoEquip", "Nenhum equipamento cadastrado.");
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
        renderizarChecklistVinculo($form, opcoes.grupos, "grupos_musculares", "equipGrupo", "Nenhum grupo muscular cadastrado.");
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

    function obterPapelAtual() {
        if (!$root) return "primario";
        var $escopo = escopoModais();
        var $ativo = $escopo.find("[data-ex-musculo-papel].is-active,[data-ex-musculo-papel][aria-pressed='true'],[data-ex-musculo-papel]:checked");
        if ($ativo.length) {
            return String($ativo.first().attr("data-ex-musculo-papel") || $ativo.first().val() || "primario");
        }
        // fallback: radio/select
        var $sel = $escopo.find('input[name="musculo_papel"]:checked');
        if ($sel.length) return String($sel.val() || "primario");
        return "primario";
    }

    function setPapelAtual(papel) {
        var p = papel === "secundario" ? "secundario" : "primario";
        if (!$root) return;
        escopoModais().find("[data-ex-musculo-papel]").each(function () {
            var $el = $(this);
            var val = String($el.attr("data-ex-musculo-papel") || $el.val() || "");
            if ($el.is("button")) {
                var on = val === p;
                $el.toggleClass("is-active", on).attr("aria-pressed", on ? "true" : "false");
            } else if ($el.is("input[type='radio'],input[type='checkbox']")) {
                $el.prop("checked", val === p);
            }
        });
    }

    function getMusculoCheckboxByCodigo(codigo) {
        var $form = $(getFormExercicio());
        if (!$form.length) $form = $root;
        return $form.find('[data-codigo]').filter(function () {
            return String($(this).attr("data-codigo")) === String(codigo);
        }).first();
    }

    function getMusculoCheckboxById(id) {
        var $form = $(getFormExercicio());
        if (!$form.length) $form = $root;
        return $form.find('input[type="checkbox"][value="' + String(id) + '"]').filter("[data-codigo]").first();
    }

    function getMusculoIdFromCheckbox($cb) {
        return String($cb.val() || "");
    }

    function getMusculoCodigoFromCheckbox($cb) {
        return String($cb.attr("data-codigo") || "");
    }

    function getIntensidadeInput(musculoId) {
        if (!$root) return $();
        return escopoModais().find('[data-ex-intensidade="' + String(musculoId) + '"]');
    }

    function getRoleForMusculo(musculoId) {
        // Suporta controle por-musculo (data-role-for / name) ou mapa global em data attribute.
        var $form = $(getFormExercicio());
        var $role = $form.find('[data-ex-musculo-role="' + String(musculoId) + '"]');
        if ($role.length) {
            if ($role.is("select,input[type='radio']:checked,input[type='hidden']")) {
                return String($role.val() || "primario");
            }
        }
        var $cb = getMusculoCheckboxById(musculoId);
        var stored = $cb.attr("data-papel");
        if (stored === "primario" || stored === "secundario") return stored;
        return "primario";
    }

    function setRoleForMusculo(musculoId, papel) {
        var p = papel === "secundario" ? "secundario" : "primario";
        var $form = $(getFormExercicio());
        var $role = $form.find('[data-ex-musculo-role="' + String(musculoId) + '"]');
        if ($role.length) {
            if ($role.is("select,input[type='hidden']")) {
                $role.val(p);
            } else if ($role.is("input[type='radio']")) {
                $form.find('[data-ex-musculo-role="' + String(musculoId) + '"][value="' + p + '"]').prop("checked", true);
            }
        }
        var $cb = getMusculoCheckboxById(musculoId);
        if ($cb.length) {
            $cb.attr("data-papel", p);
        }
        // Atualiza indicador visual por-musculo, se existir.
        var $badge = $form.find('[data-ex-musculo-papel-badge="' + String(musculoId) + '"]');
        if ($badge.length) {
            $badge.text(p === "secundario" ? "Secundário" : "Primário");
            $badge.attr("data-papel", p);
        }
    }

    function coletarEstadoMusculos() {
        var state = {};
        if (!$root) return state;
        var $form = $(getFormExercicio());
        var $scope = $form.length ? $form : $root;
        $scope.find('input[type="checkbox"][data-codigo]').each(function () {
            var $cb = $(this);
            var codigo = getMusculoCodigoFromCheckbox($cb);
            var id = getMusculoIdFromCheckbox($cb);
            if (!codigo) return;
            var checked = $cb.is(":checked");
            var intensidade = 0;
            var $int = getIntensidadeInput(id);
            if ($int.length) {
                intensidade = toInt($int.val(), 0);
            }
            if (intensidade < 0) intensidade = 0;
            if (intensidade > 10) intensidade = 10;
            if (checked) {
                state[codigo] = { intensidade: intensidade, selected: true };
            } else {
                // mantém intensidade 0 / não selecionado (mapa ignora)
                state[codigo] = { intensidade: 0, selected: false };
            }
        });
        return state;
    }

    function atualizarMapaMuscular() {
        if (!bodyMap) return;
        bodyMap.update(coletarEstadoMusculos());
    }

    function garantirMusculoSelecionado(codigo, papel) {
        var $cb = getMusculoCheckboxByCodigo(codigo);
        if (!$cb.length) return;
        var id = getMusculoIdFromCheckbox($cb);
        var jaMarcado = $cb.is(":checked");
        if (!jaMarcado) {
            $cb.prop("checked", true);
            setRoleForMusculo(id, papel || obterPapelAtual());
            var $int = getIntensidadeInput(id);
            if ($int.length && toInt($int.val(), 0) === 0) {
                $int.val("5");
            }
            mostrarLinhaMusculo(id, true);
        } else {
            // Se já marcado, alterna papel se o modo atual for diferente? Não: apenas mantém.
            // Para permitir troca via mapa, se clicar num selecionado: desmarca.
            $cb.prop("checked", false);
            mostrarLinhaMusculo(id, false);
        }
        atualizarMapaMuscular();
    }

    function mostrarLinhaMusculo(musculoId, visivel) {
        var $form = $(getFormExercicio());
        var sid = String(musculoId);
        var $row = $form.find('[data-ex-musculo-row="' + sid + '"], [data-musculo-id="' + sid + '"]');
        if ($row.length) {
            $row.toggleClass("is-selected", !!visivel);
            // Não esconder conteúdo essencial por padrão; apenas indicar estado.
        }
    }

    function sincronizarMapaComFormulario() {
        if (!$root) return;
        var $form = $(getFormExercicio());
        var $scope = $form.length ? $form : $root;
        $scope.find('input[type="checkbox"][data-codigo]').each(function () {
            var $cb = $(this);
            mostrarLinhaMusculo(getMusculoIdFromCheckbox($cb), $cb.is(":checked"));
        });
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
        // Desmarca músculos e zera intensidades
        $(form).find('input[type="checkbox"][data-codigo]').prop("checked", false).removeAttr("data-papel");
        $(form).find('[data-ex-intensidade]').each(function () {
            $(this).val($(this).attr("min") || "0");
        });
        $(form).find('[data-ex-musculo-row]').removeClass("is-selected");
        setPapelAtual("primario");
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
            // Fallback discreto: sem helper, checkboxes continuam utilizáveis.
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
                garantirMusculoSelecionado(codigo, obterPapelAtual());
            },
        });
        atualizarMapaMuscular();
    }

    function abrirNovoExercicio() {
        limparFormularioExercicio();
        atualizarFiltrosFormularioExercicio();
        app.openModal("#modalNovoExercicio");
        // Garante que o mapa esteja dimensionado após modal visível.
        window.setTimeout(function () {
            if (!ativo) return;
            atualizarMapaMuscular();
        }, 60);
    }

    function preencherFormularioExercicio(ex) {
        var form = getFormExercicio();
        if (!form) return;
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

        var musculos = Array.isArray(ex.musculos) ? ex.musculos : [];
        musculos.forEach(function (m) {
            var codigo = String(m.codigo || "");
            var papel = m.papel === "secundario" ? "secundario" : "primario";
            var intensidade = toInt(m.intensidade, 0);
            var $cb = getMusculoCheckboxByCodigo(codigo);
            if (!$cb.length) return;
            var id = getMusculoIdFromCheckbox($cb);
            $cb.prop("checked", true);
            setRoleForMusculo(id, papel);
            var $int = getIntensidadeInput(id);
            if ($int.length) $int.val(String(Math.max(0, Math.min(10, intensidade))));
            mostrarLinhaMusculo(id, true);
        });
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
        // Fallback: recarrega lista e tenta novamente.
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
        var $grupo = $form.find('[name="grupo_muscular_id"]');
        var $equip = $form.find('[name="equipamento_id"]');
        if ($grupo.length) {
            var selG = String($grupo.val() || "");
            preencherSelect($grupo, opcoes.grupos, "Selecione um grupo", selG);
        }
        if ($equip.length) {
            var selE = String($equip.val() || "");
            preencherSelect($equip, opcoes.equipamentos, "Selecione um equipamento", selE);
        }
    }

    function renderizarMusculosForm() {
        if (!$root) return;
        var $lista = escopoModais().find("[data-ex-musculos-lista]");
        if (!$lista.length) return;
        // Se já existem checkboxes renderizados pelo servidor, não destruir.
        if ($lista.find('input[type="checkbox"][data-codigo]').length) {
            return;
        }
        if (!opcoes.musculos.length) return;
        $lista.empty();
        opcoes.musculos.forEach(function (m) {
            var id = String(m.id);
            var codigo = escapeText(m.codigo || "");
            var nome = escapeText(m.nome || codigo || ("Músculo " + id));
            var vista = String(m.vista || "front");
            var $row = $("<div>").addClass("ex-muscle-item").attr({
                "data-ex-musculo-row": id,
                "data-musculo-id": id,
                "data-vista": vista,
            });
            var $checkLabel = $("<label>").addClass("ex-muscle-check");
            var $cb = $("<input>").attr({
                type: "checkbox",
                name: "musculos_primarios[]",
                value: id,
                "data-codigo": codigo,
                "data-vista": vista,
            }).addClass("ex-musculo-check");
            $checkLabel.append($cb, $("<span>").addClass("ex-muscle-name").text(nome));
            var $intLabel = $("<label>").addClass("ex-muscle-intensity");
            $intLabel.append($("<span>").addClass("sr-only").text("Intensidade para " + nome));
            var $int = $("<input>").attr({
                type: "number",
                min: "0",
                max: "10",
                step: "1",
                value: "0",
                inputmode: "numeric",
                "data-ex-intensidade": id,
            }).addClass("input ex-intensity-input");
            $intLabel.append($int);
            $row.append($checkLabel, $intLabel);
            $lista.append($row);
        });
    }

    function coletarPayloadExercicio() {
        var form = getFormExercicio();
        if (!form) return null;
        var $form = $(form);
        var nome = String($form.find('[name="nome"]').val() || "").trim();
        if (!nome) {
            app.toast("Informe o nome do exercício.", "error");
            $form.find('[name="nome"]').focus();
            return null;
        }

        var primarios = [];
        var secundarios = [];
        var intensidades = {};
        var vistos = {};

        $form.find('input[type="checkbox"][data-codigo]').each(function () {
            var $cb = $(this);
            if (!$cb.is(":checked")) return;
            var id = String($cb.val() || "");
            var codigo = String($cb.attr("data-codigo") || "");
            if (!id || !codigo) return;
            if (vistos[id]) return;
            vistos[id] = true;

            var papel = getRoleForMusculo(id);
            var intensidade = 0;
            var $int = getIntensidadeInput(id);
            if ($int.length) intensidade = toInt($int.val(), 0);
            if (intensidade < 0) intensidade = 0;
            if (intensidade > 10) intensidade = 10;
            intensidades[id] = String(intensidade);

            if (papel === "secundario") {
                secundarios.push(id);
            } else {
                primarios.push(id);
            }
        });

        // Garantia de exclusividade (não deve acontecer, mas protege o contrato).
        var primSet = {};
        primarios.forEach(function (id) { primSet[id] = true; });
        secundarios = secundarios.filter(function (id) { return !primSet[id]; });

        return {
            id: String($form.find('[name="id"]').val() || ""),
            nome: nome,
            grupo_muscular_id: String($form.find('[name="grupo_muscular_id"]').val() || ""),
            equipamento_id: String($form.find('[name="equipamento_id"]').val() || ""),
            carga: $form.find('[name="carga"]').is(":checked") ? "1" : "0",
            repeticoes: $form.find('[name="repeticoes"]').is(":checked") ? "1" : "0",
            tempo: $form.find('[name="tempo"]').is(":checked") ? "1" : "0",
            distancia: $form.find('[name="distancia"]').is(":checked") ? "1" : "0",
            series: $form.find('[name="series"]').is(":checked") ? "1" : "0",
            musculos_primarios: primarios,
            musculos_secundarios: secundarios,
            intensidades: intensidades,
        };
    }

    function serializarPayloadExercicio(payload) {
        // jQuery serializa arrays como campo[]=v por padrão; manter compatível.
        var data = {};
        Object.keys(payload).forEach(function (k) {
            if (k === "musculos_primarios" || k === "musculos_secundarios") {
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
        postAcao("salvar_grupo", {
            id: String($form.find('[name="id"]').val() || ""),
            nome: nome,
            descricao: String($form.find('[name="descricao"]').val() || "").trim(),
            ordem: String($form.find('[name="ordem"]').val() || "0"),
            ativo: String($form.find('[name="ativo"]').val() || "1"),
            equipamentos: equipamentos,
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
            var $atual = $(this);
            var attr = $atual.is("[data-ex-filtro-carga]") ? "data-ex-filtro-carga" : "data-ex-filtro-tempo";
            if ($atual.is(":checked")) {
                $root.find("[" + attr + "]").not($atual).prop("checked", false);
            }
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
            var g = encontrarPorId(opcoes.grupos, id);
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
            var eq = encontrarPorId(opcoes.equipamentos, id);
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

        // Papel atual (botões/radios)
        $(document).on("click.exercicios", "button[data-ex-musculo-papel]", function (e) {
            e.preventDefault();
            setPapelAtual($(this).attr("data-ex-musculo-papel"));
        });
        $(document).on("change.exercicios", "input[data-ex-musculo-papel]", function () {
            setPapelAtual($(this).attr("data-ex-musculo-papel") || $(this).val());
        });

        // Checkbox músculo -> sincroniza mapa e papel
        $(document).on("change.exercicios", "#formExercicio input[type='checkbox'][data-codigo]", function () {
            var $cb = $(this);
            var id = getMusculoIdFromCheckbox($cb);
            if ($cb.is(":checked")) {
                setRoleForMusculo(id, obterPapelAtual());
                var $int = getIntensidadeInput(id);
                if ($int.length && toInt($int.val(), 0) === 0) $int.val("5");
            }
            mostrarLinhaMusculo(id, $cb.is(":checked"));
            atualizarMapaMuscular();
        });

        // Intensidade slider
        $(document).on("input.exercicios change.exercicios", "[data-ex-intensidade]", function () {
            var id = String($(this).attr("data-ex-intensidade") || "");
            var val = toInt($(this).val(), 0);
            escopoModais().find('[data-ex-intensidade-val="' + id + '"]').text(String(val));
            // Se ajustou intensidade > 0 e não está marcado, marca.
            if (val > 0) {
                var $cb = getMusculoCheckboxById(id);
                if ($cb.length && !$cb.is(":checked")) {
                    $cb.prop("checked", true);
                    setRoleForMusculo(id, obterPapelAtual());
                    mostrarLinhaMusculo(id, true);
                }
            }
            atualizarMapaMuscular();
        });

        // Troca de papel por músculo (se existir controle por-musculo)
        $(document).on("change.exercicios", "[data-ex-musculo-role]", function () {
            var $el = $(this);
            var musculoId = String($el.attr("data-ex-musculo-role") || "");
            var papel = String($el.val() || "primario");
            if (!musculoId) return;
            // exclusividade: um músculo só tem um papel, então apenas setar já garante.
            // Se houver dois checkboxes separados por papel (modelo alternativo), desmarcar o outro.
            var $form = $(getFormExercicio());
            var $outro = $form.find('[data-ex-musculo-role="' + musculoId + '"]').not($el);
            if ($outro.length && $outro.is("input[type='checkbox'],input[type='radio']")) {
                // modelo alternativo: não deveria acontecer com nosso modelo principal
            }
            setRoleForMusculo(musculoId, papel);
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
            opcoes = { grupos: [], equipamentos: [], musculos: [], vinculos: { grupo_para_equipamentos: {}, equipamento_para_grupos: {} } };
            bodyMap = null;
            bodyMapView = "front";

            bindEventos();
            ativarTab("exercicios");
            setPapelAtual("primario");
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
            opcoes = { grupos: [], equipamentos: [], musculos: [], vinculos: { grupo_para_equipamentos: {}, equipamento_para_grupos: {} } };
        },
    });
})();
