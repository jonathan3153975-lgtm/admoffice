(function () {
    "use strict";

    var app = window.AdminApp;
    if (!app) {
        return;
    }

    var $root = null;
    var ativo = false;
    var csrf = "";
    var endpointRotina = "";
    var endpointCatalogo = "";
    var pedidos = [];
    var rotinas = [];
    var rotinaAtual = null;
    var catalogo = [];
    var bodyMap = null;
    var bodyMapView = "front";
    var sessaoAtualId = "";
    var rotinaSelecionada = "";
    var pickerState = {
        rotinaId: "",
        modo: "adicionar",
        rotinaExercicioId: "",
        contexto: "rotina",
        sessaoExercicioId: "",
        exercicioIdsNaRotina: {},
        catalogo: [],
        buscaTimer: null,
        req: null,
    };
    var mapaExercicioFront = null;
    var mapaExercicioBack = null;
    var execTimer = {
        interval: null,
        fimEm: 0,
        total: 0,
        serie: null,
        closeTimeout: null,
    };
    var execClock = {
        interval: null,
        inicioMs: 0,
    };
    var historico = [];
    var EXEC_STORAGE_KEY = "admoffice.minhas-rotinas.execucao";

    function lerExecucaoAtiva() {
        try {
            return String(window.localStorage.getItem(EXEC_STORAGE_KEY) || "");
        } catch (e) {
            return "";
        }
    }

    function salvarExecucaoAtiva(id) {
        try {
            if (id) window.localStorage.setItem(EXEC_STORAGE_KEY, String(id));
            else window.localStorage.removeItem(EXEC_STORAGE_KEY);
        } catch (e) { /* noop */ }
    }

    function mensagemErro(xhr) {
        try {
            var dados = JSON.parse((xhr && xhr.responseText) || "{}");
            if (dados && dados.mensagem) return String(dados.mensagem);
        } catch (e) { /* sem JSON */ }
        if (xhr && xhr.status === 0) return "Falha de conexão com o servidor.";
        return "Não foi possível concluir a solicitação.";
    }

    function toInt(value, fallback) {
        var n = parseInt(value, 10);
        return isFinite(n) ? n : (fallback || 0);
    }

    function esc(value) {
        return String(value == null ? "" : value);
    }

    function temSwal() {
        return typeof window.Swal !== "undefined" && typeof window.Swal.fire === "function";
    }

    var trToastMixin = null;

    function trNotify(mensagem, tipo) {
        var msg = String(mensagem == null ? "" : mensagem);
        var icon = tipo === "error" ? "error" : (tipo === "warning" ? "warning" : (tipo === "info" ? "info" : "success"));
        if (!temSwal()) {
            if (app && typeof app.toast === "function") {
                app.toast(msg, icon === "error" ? "error" : "success");
            }
            return;
        }
        if (!trToastMixin) {
            trToastMixin = window.Swal.mixin({
                toast: true,
                position: "top-end",
                showConfirmButton: false,
                timer: 3200,
                timerProgressBar: true,
                didOpen: function (toast) {
                    toast.addEventListener("mouseenter", window.Swal.stopTimer);
                    toast.addEventListener("mouseleave", window.Swal.resumeTimer);
                },
            });
        }
        trToastMixin.fire({ icon: icon, title: msg });
    }

    function trConfirm(titulo, texto, opcoes) {
        var opts = opcoes || {};
        if (!temSwal()) {
            return Promise.resolve(window.confirm((titulo || "Confirmar") + (texto ? "\n\n" + texto : "")));
        }
        return window.Swal.fire({
            title: titulo || "Confirmar",
            text: texto || "",
            icon: opts.icon || "warning",
            showCancelButton: true,
            confirmButtonText: opts.confirmButtonText || "Confirmar",
            cancelButtonText: opts.cancelButtonText || "Cancelar",
            reverseButtons: true,
            focusCancel: true,
            buttonsStyling: false,
            customClass: {
                confirmButton: "btn btn-primary",
                cancelButton: "btn btn-ghost",
                popup: "tr-swal",
            },
        }).then(function (res) {
            return !!res.isConfirmed;
        });
    }

    function trPerguntarPermanente(titulo, texto) {
        var msg = texto || "";
        if (!temSwal()) {
            var r = window.confirm((titulo || "Tornar alteração permanente?") + "\n\n" + msg + "\n\nOK = permanente / Cancelar = só neste treino");
            return Promise.resolve(r ? "permanente" : "temporario");
        }
        return window.Swal.fire({
            title: titulo || "Tornar alteração permanente?",
            text: msg,
            icon: "question",
            showCancelButton: true,
            confirmButtonText: "Tornar permanente",
            cancelButtonText: "Só neste treino",
            reverseButtons: true,
            buttonsStyling: false,
            customClass: {
                confirmButton: "btn btn-primary",
                cancelButton: "btn btn-ghost",
                popup: "tr-swal",
            },
        }).then(function (res) {
            if (res.isConfirmed) return "permanente";
            if (res.dismiss === window.Swal.DismissReason.cancel) return "temporario";
            return null;
        });
    }

    function formatarDataHora(valor) {
        var texto = String(valor == null ? "" : valor).trim();
        if (!texto) return "";
        var d = new Date(texto.replace(" ", "T"));
        if (isNaN(d.getTime())) return texto;
        var pad = function (n) { return n < 10 ? "0" + n : String(n); };
        return pad(d.getDate()) + "/" + pad(d.getMonth() + 1) + "/" + d.getFullYear() +
            " " + pad(d.getHours()) + ":" + pad(d.getMinutes());
    }

    function formatarCronometro(segundos) {
        var seg = Math.max(0, toInt(segundos, 0));
        var min = Math.floor(seg / 60);
        var resto = seg % 60;
        return min + ":" + (resto < 10 ? "0" + resto : String(resto));
    }

    function formatarCronometroRotina(segundos) {
        var seg = Math.max(0, toInt(segundos, 0));
        var h = Math.floor(seg / 3600);
        var m = Math.floor((seg % 3600) / 60);
        var s = seg % 60;
        var pad = function (n) { return n < 10 ? "0" + n : String(n); };
        return pad(h) + ":" + pad(m) + ":" + pad(s);
    }

    function restOverlay() {
        return $("[data-tr-rest-overlay]");
    }

    function getJson(url, params) {
        var req = $.ajax({ url: url, method: "GET", dataType: "json", cache: false, data: params || {} });
        pedidos.push(req);
        req.always(function () { pedidos = pedidos.filter(function (r) { return r !== req; }); });
        return req;
    }

    function postJson(url, data) {
        var req = $.ajax({
            url: url,
            method: "POST",
            dataType: "json",
            cache: false,
            headers: { "X-CSRF-Token": csrf },
            data: data || {},
        });
        pedidos.push(req);
        req.always(function () { pedidos = pedidos.filter(function (r) { return r !== req; }); });
        return req;
    }

    function abortarPedidos() {
        pedidos.forEach(function (req) {
            try { if (req && req.readyState !== 4) req.abort(); } catch (e) { /* noop */ }
        });
        pedidos = [];
    }

    function mostrarErro(mensagem) {
        if (!$root) return;
        var $el = $root.find("[data-tr-erro]");
        if ($el.length) {
            $el.text(mensagem).show();
        } else {
            // fallback não intrusivo
            trNotify(mensagem, "error");
        }
    }

    function limparErro() {
        if (!$root) return;
        $root.find("[data-tr-erro]").hide().text("");
    }

    /* ---------- Tabs ---------- */
    function ativarTab(tab) {
        if (!$root) return;
        var alvo = String(tab || "rotinas");
        $root.find("[data-tr-tab]").each(function () {
            var $btn = $(this);
            var on = String($btn.attr("data-tr-tab")) === alvo;
            $btn.toggleClass("is-active", on).attr("aria-selected", on ? "true" : "false");
        });
        $root.find("[data-tr-panel]").each(function () {
            var $panel = $(this);
            var on = String($panel.attr("data-tr-panel")) === alvo;
            $panel.toggleClass("is-active", on).prop("hidden", !on);
        });
    }

    /* ---------- Rotinas ---------- */
    function rotinaSelecionadaId() {
        if (!$root) return "";
        if (rotinaSelecionada) return String(rotinaSelecionada);
        var $selecionada = $root.find(".tr-routine-card.is-selected [data-tr-rotina-selecionar]").first();
        if ($selecionada.length) {
            rotinaSelecionada = String($selecionada.attr("data-id") || $selecionada.closest("[data-tr-rotina]").attr("data-tr-rotina") || "");
        }
        return String(rotinaSelecionada || "");
    }

    function atualizarSelecaoRotinasUI() {
        if (!$root) return;
        var atual = String(rotinaSelecionada || "");
        $root.find(".tr-routine-card").each(function () {
            var $card = $(this);
            var id = String($card.attr("data-tr-rotina") || "");
            var on = atual !== "" && id === atual;
            $card.toggleClass("is-selected", on);
            $card.find("[data-tr-rotina-selecionar]").attr("aria-pressed", on ? "true" : "false");
        });
    }

    function selecionarRotina(id, options) {
        var sid = String(id || "");
        rotinaSelecionada = sid;
        atualizarSelecaoRotinasUI();
        if (!sid) {
            rotinaAtual = null;
            sessaoAtualId = "";
            renderizarMontagem();
            renderizarExecucao();
            return;
        }
        if (!options || !options.skipLoad) {
            obterRotina(sid);
        }
    }

    function renderizarListaRotinas() {
        if (!$root) return;
        var $lista = $root.find("[data-tr-rotina-lista]");
        if (!$lista.length) return;
        $lista.empty();

        if (!rotinas.length) {
            var $vazio = $("<div>").addClass("tr-empty-state").attr("data-tr-rotinas-empty", "1");
            $vazio.append($("<i>").addClass("fa fa-clipboard").attr("aria-hidden", "true"));
            $vazio.append($("<p>").text("Nenhuma rotina cadastrada ainda."));
            var $btnVazio = $("<button>").attr({ type: "button", "data-tr-nova-rotina": "1", "data-modal-open": "#modalNovaRotina" }).addClass("btn btn-ghost btn-sm");
            $btnVazio.text("Criar primeira rotina");
            $vazio.append($btnVazio);
            $lista.append($vazio);
            return;
        }

        rotinas.forEach(function (r) {
            var id = String(r.id);
            var nome = esc(r.nome || ("Rotina " + id));
            var descricao = esc(r.descricao || "");
            var totalEx = toInt(r.total_exercicios, 0);
            var ativo = Number(r.ativo) !== 0;

            var $card = $("<article>").addClass("tr-routine-card").attr("data-tr-rotina", id);
            var $select = $("<button>").attr({
                type: "button",
                "data-tr-rotina-selecionar": "1",
                "data-id": id,
                "aria-pressed": "false",
                "aria-label": "Selecionar rotina " + nome,
            }).addClass("tr-routine-select");
            var $main = $("<span>").addClass("tr-routine-main");
            $main.append($("<span>").addClass("tr-routine-name").text(nome));
            var $meta = $("<span>").addClass("tr-routine-meta");
            $meta.append($("<span>").text(totalEx + (totalEx === 1 ? " exercício" : " exercícios")));
            $meta.append($("<span>").addClass("tr-dot").attr("aria-hidden", "true"));
            $meta.append($("<span>").addClass("badge " + (ativo ? "badge--success" : "badge--neutral")).text(ativo ? "Ativa" : "Inativa"));
            $main.append($meta);
            if (descricao !== "") {
                $main.append($("<span>").addClass("tr-routine-desc").text(descricao));
            }
            $select.append($main);
            $card.append($select);

            var ultimaExecucao = formatarDataHora(r.ultima_execucao_em);
            var $lastRun = $("<span>").addClass("tr-routine-last-run");
            $lastRun.append(
                $("<i>").addClass("fa fa-clock-o").attr("aria-hidden", "true"),
                document.createTextNode(ultimaExecucao !== "" ? " Última execução: " + ultimaExecucao : " Nunca executada")
            );
            $main.append($lastRun);

            var $actions = $("<div>").addClass("tr-routine-actions");
            var emExecucao = Number(r.em_execucao) > 0;
            var $btnRun = $("<button>").attr({
                type: "button",
                "data-tr-executar-rotina": "1",
                "data-id": id,
                "aria-label": (emExecucao ? "Retomar rotina " : "Executar rotina ") + nome,
                title: emExecucao ? "Retomar treino" : "Executar treino",
            }).addClass("btn-icon tr-routine-run" + (emExecucao ? " is-resume" : ""));
            $btnRun.append($("<i>").addClass("fa " + (emExecucao ? "fa-repeat" : "fa-play")).attr("aria-hidden", "true"));
            var $btnMontar = $("<button>").attr({
                type: "button",
                "data-tr-montar-treino": "1",
                "data-id": id,
                "aria-label": "Montar treino da rotina " + nome,
                title: "Montar treino",
            }).addClass("btn-icon");
            $btnMontar.append($("<i>").addClass("fa fa-list-ol").attr("aria-hidden", "true"));
            var $btnEdit = $("<button>").attr({
                type: "button",
                "data-tr-editar-rotina": "1",
                "data-id": id,
                "aria-label": "Editar rotina " + nome,
            }).addClass("btn-icon");
            $btnEdit.append($("<i>").addClass("fa fa-pencil").attr("aria-hidden", "true"));
            var $btnDel = $("<button>").attr({
                type: "button",
                "data-tr-excluir-rotina": "1",
                "data-id": id,
                "data-nome": nome,
                "aria-label": "Excluir rotina " + nome,
            }).addClass("btn-icon");
            $btnDel.append($("<i>").addClass("fa fa-trash-o").attr("aria-hidden", "true"));
            $actions.append($btnRun, $btnMontar, $btnEdit, $btnDel);
            $card.append($actions);
            $lista.append($card);
        });

        atualizarSelecaoRotinasUI();
    }

    function carregarRotinas() {
        return getJson(endpointRotina, { acao: "listar" })
            .done(function (dados) {
                if (!ativo) return;
                if (!dados || dados.ok !== true) {
                    rotinas = [];
                    renderizarListaRotinas();
                    mostrarErro((dados && dados.mensagem) || "Não foi possível carregar as rotinas.");
                    return;
                }
                rotinas = Array.isArray(dados.rotinas) ? dados.rotinas : [];
                if (rotinaSelecionada && !rotinas.some(function (r) { return String(r.id) === String(rotinaSelecionada); })) {
                    rotinaSelecionada = "";
                }
                renderizarListaRotinas();
            })
            .fail(function (xhr, status) {
                if (!ativo || status === "abort") return;
                rotinas = [];
                renderizarListaRotinas();
                mostrarErro(mensagemErro(xhr));
            });
    }

    function aplicarDetalheRotina(dados) {
        rotinaAtual = dados.rotina || null;
        rotinaAtual.exercicios = Array.isArray(dados.exercicios) ? dados.exercicios : [];
        rotinaAtual.sessoes = Array.isArray(dados.sessoes) ? dados.sessoes : [];
        rotinaAtual.sessao_ativa = dados.sessao_ativa && typeof dados.sessao_ativa === "object" ? dados.sessao_ativa : null;
        if (rotinaAtual.sessao_ativa && rotinaAtual.sessao_ativa.id) {
            sessaoAtualId = String(rotinaAtual.sessao_ativa.id);
        } else {
            sessaoAtualId = "";
            (rotinaAtual.sessoes || []).forEach(function (s) {
                if (s && s.id && !s.finalizada_em) sessaoAtualId = String(s.id);
            });
        }
    }

    function obterRotina(id) {
        if (!id) {
            rotinaAtual = null;
            renderizarMontagem();
            renderizarExecucao();
            return $.Deferred().resolve().promise();
        }
        return getJson(endpointRotina, { acao: "obter", id: String(id) })
            .done(function (dados) {
                if (!ativo) return;
                if (!dados || dados.ok !== true) {
                    trNotify((dados && dados.mensagem) || "Não foi possível carregar a rotina.", "error");
                    return;
                }
                aplicarDetalheRotina(dados);
                atualizarSelecaoRotinasUI();
                renderizarMontagem();
                renderizarExecucao();
                renderizarWorkspace();
                if ($root && !$root.find('[data-tr-view="execucao"]').prop("hidden")) {
                    renderizarExecucaoRoteiro();
                }
            })
            .fail(function (xhr, status) {
                if (!ativo || status === "abort") return;
                trNotify(mensagemErro(xhr), "error");
            });
    }

    /* ---------- Tela de montagem da rotina (workspace) ---------- */
    function mostrarViewRotinasWorkspace(view) {
        if (!$root) return;
        var pedido = String(view || "lista");
        var alvo = (pedido === "rotina" || pedido === "execucao") ? pedido : "lista";
        $root.find("[data-tr-view]").each(function () {
            var $view = $(this);
            var on = String($view.attr("data-tr-view")) === alvo;
            $view.toggleClass("is-active", on).prop("hidden", !on);
        });
    }

    function abrirWorkspaceRotina(id) {
        var rid = String(id || "");
        if (!rid) return;
        rotinaSelecionada = rid;
        rotinaAtual = null;
        atualizarSelecaoRotinasUI();
        mostrarViewRotinasWorkspace("rotina");

        var r = rotinas.find(function (x) { return String(x.id) === rid; });
        var $titulo = $root.find("[data-tr-rotina-workspace-titulo]");
        var $desc = $root.find("[data-tr-rotina-workspace-descricao]");
        var $lista = $root.find("[data-tr-rotina-workspace-lista]");
        if ($titulo.length) $titulo.text(esc((r && r.nome) || "Rotina"));
        if ($desc.length) {
            var desc = r && r.descricao ? String(r.descricao) : "";
            $desc.text(desc !== "" ? desc : "Exercícios vinculados à rotina.");
        }
        if ($lista.length) {
            $lista.empty().append($("<div>").addClass("tr-empty-state").append($("<p>").text("Carregando exercícios...")));
        }
        obterRotina(rid);
    }

    function voltarParaListaRotinas() {
        mostrarViewRotinasWorkspace("lista");
        carregarRotinas();
    }

    function rotinaWorkspaceId() {
        if (rotinaAtual && rotinaAtual.id) return String(rotinaAtual.id);
        return rotinaSelecionadaId();
    }

    function renderizarWorkspace() {
        if (!$root) return;
        var $lista = $root.find("[data-tr-rotina-workspace-lista]");
        if (!$lista.length) return;
        var $titulo = $root.find("[data-tr-rotina-workspace-titulo]");
        var $desc = $root.find("[data-tr-rotina-workspace-descricao]");
        var $count = $root.find("[data-tr-rotina-workspace-count]");

        if (!rotinaAtual) {
            if ($titulo.length) $titulo.text("Rotina");
            if ($desc.length) $desc.text("Exercícios vinculados à rotina.");
            if ($count.length) $count.text("0 exercícios");
            $lista.empty().append($("<div>").addClass("tr-empty-state").append($("<p>").text("Nenhuma rotina carregada.")));
            return;
        }

        var nomeRotina = esc(rotinaAtual.nome || ("Rotina " + (rotinaAtual.id || "")));
        var itens = Array.isArray(rotinaAtual.exercicios) ? rotinaAtual.exercicios : [];
        if ($titulo.length) $titulo.text(nomeRotina);
        if ($desc.length) {
            var desc = esc(rotinaAtual.descricao || "");
            $desc.text(desc !== "" ? desc : "Exercícios vinculados à rotina.");
        }
        if ($count.length) $count.text(itens.length + (itens.length === 1 ? " exercício" : " exercícios"));

        $lista.empty();
        if (!itens.length) {
            var $vazio = $("<div>").addClass("tr-empty-state");
            $vazio.append($("<i>").addClass("fa fa-list-ol").attr("aria-hidden", "true"));
            $vazio.append($("<p>").text("Nenhum exercício vinculado à rotina. Use o botão \"Inserir exercício\"."));
            $lista.append($vazio);
            return;
        }

        itens.forEach(function (item, idx) {
            var rid = String(item.id || item.rotina_exercicio_id || "");
            var nomeEx = esc(item.nome || item.exercicio_nome || (item.exercicio && item.exercicio.nome) || ("Exercício " + (idx + 1)));
            var grupo = esc(item.grupo_nome || (item.exercicio && item.exercicio.grupo_nome) || "");
            var equip = esc(item.equipamento_nome || (item.exercicio && item.exercicio.equipamento_nome) || "");
            var series = Array.isArray(item.series) ? item.series : [];

            var $card = $("<article>").addClass("tr-exercise-card").attr({
                "data-tr-rotina-exercicio-id": rid,
                "data-tr-exercicio-id": String(item.exercicio_id || ""),
            });

            var $head = $("<div>").addClass("tr-exercise-head");
            var $headInfo = $("<div>");
            $headInfo.append($("<p>").addClass("tr-exercise-name").text(nomeEx));
            var meta = [];
            if (grupo) meta.push(grupo);
            if (equip) meta.push(equip);
            if (meta.length) $headInfo.append($("<p>").addClass("tr-exercise-meta").text(meta.join(" · ")));
            $head.append($headInfo);

            var $actions = $("<div>").addClass("tr-exercise-actions");
            var $btnSub = $("<button>").attr({
                type: "button",
                "data-tr-substituir-exercicio": rid,
                "aria-label": "Substituir exercício " + nomeEx,
                title: "Substituir exercício",
            }).addClass("btn-icon");
            $btnSub.append($("<i>").addClass("fa fa-exchange").attr("aria-hidden", "true"));
            var $btnRemove = $("<button>").attr({
                type: "button",
                "data-tr-remover-exercicio": rid,
                "aria-label": "Excluir exercício " + nomeEx,
            }).addClass("btn-icon");
            $btnRemove.append($("<i>").addClass("fa fa-trash-o").attr("aria-hidden", "true"));
            $actions.append($btnSub, $btnRemove);
            $head.append($actions);
            $card.append($head);

            var $seriesWrap = $("<div>").addClass("tr-series-wrap");
            var $seriesHead = $("<div>").addClass("tr-series-head");
            $seriesHead.append($("<p>").addClass("tr-series-title").text("Séries"));
            var $btnAddSerie = $("<button>").attr({
                type: "button",
                "data-tr-adicionar-serie-inline": rid,
                "aria-label": "Adicionar série ao exercício " + nomeEx,
                title: "Adicionar série",
            }).addClass("btn-icon tr-series-add-btn");
            $btnAddSerie.append($("<i>").addClass("fa fa-plus").attr("aria-hidden", "true"));
            $seriesHead.append($btnAddSerie);
            $seriesWrap.append($seriesHead);

            var $seriesList = $("<div>").addClass("tr-series-list");
            if (!series.length) {
                $seriesList.append($("<div>").addClass("tr-series-empty").text("Sem séries planejadas."));
            } else {
                series.forEach(function (s) {
                    $seriesList.append(criarLinhaSerieInline(item, s, rid));
                });
            }
            $seriesWrap.append($seriesList);
            $card.append($seriesWrap);
            $lista.append($card);
        });
    }

    /* ---------- Séries inline (tipo, carga/repetições, remover) ---------- */
    var SERIE_TIPOS = [
        { valor: "normal", label: "Normal", icone: "fa-repeat" },
        { valor: "aquecimento", label: "Aquecimento", icone: "fa-fire" },
        { valor: "ate_falha", label: "Até a falha", icone: "fa-bolt" },
        { valor: "drop_set", label: "Drop set", icone: "fa-level-down" },
    ];

    function serieTipoInfo(tipo) {
        var chave = String(tipo || "normal");
        for (var i = 0; i < SERIE_TIPOS.length; i++) {
            if (SERIE_TIPOS[i].valor === chave) return SERIE_TIPOS[i];
        }
        return SERIE_TIPOS[0];
    }

    function flagsExercicioItem(item) {
        var base = item && item.exercicio && typeof item.exercicio === "object" ? item.exercicio : (item || {});
        return {
            carga: Number(base.carga) === 1,
            repeticoes: Number(base.repeticoes) === 1,
            tempo: Number(base.tempo) === 1,
            distancia: Number(base.distancia) === 1,
        };
    }

    function criarCampoSerieInline(campo, label, valor, opts) {
        var o = opts || {};
        var $wrap = $("<label>").addClass("tr-serie-inline-field");
        $wrap.append($("<span>").addClass("tr-serie-inline-label").text(label));
        var $input = $("<input>").attr({
            type: "number",
            inputmode: o.inputmode || "numeric",
            min: "0",
            step: o.step || "1",
            "data-tr-serie-campo": campo,
        }).addClass("input tr-serie-inline-input");
        if (o.placeholder) $input.attr("placeholder", o.placeholder);
        $input.val(valor != null && valor !== "" ? String(valor) : "");
        $wrap.append($input);
        return $wrap;
    }

    function formatarDescanso(segundos) {
        var seg = toInt(segundos, 0);
        if (seg <= 0) return "—";
        if (seg < 60) return seg + "s";
        var min = Math.floor(seg / 60);
        var resto = seg % 60;
        return min + "min" + (resto ? " " + resto + "s" : "");
    }

    function criarCampoDescansoInline(valor) {
        var $wrap = $("<label>").addClass("tr-serie-inline-field tr-serie-inline-field--descanso");
        $wrap.append($("<span>").addClass("tr-serie-inline-label").text("Descanso"));
        var atual = valor != null && valor !== "" ? toInt(valor, 0) : 0;
        var $sel = $("<select>").addClass("select tr-serie-inline-select").attr("data-tr-serie-campo", "descanso_segundos");
        $sel.append($("<option>").attr("value", "").text("—"));
        for (var seg = 15; seg <= 300; seg += 15) {
            $sel.append($("<option>").attr("value", String(seg)).text(formatarDescanso(seg)));
        }
        if (atual > 0 && !$sel.find('option[value="' + atual + '"]').length) {
            $sel.append($("<option>").attr("value", String(atual)).text(formatarDescanso(atual)));
        }
        $sel.val(atual > 0 ? String(atual) : "");
        $wrap.append($sel);
        return $wrap;
    }

    function criarTipoSerieWrap(tipo, numero) {
        var info = serieTipoInfo(tipo);
        var $wrap = $("<div>").addClass("tr-serie-tipo-wrap");
        var $btn = $("<button>").attr({
            type: "button",
            "data-tr-serie-tipo-toggle": "1",
            "aria-haspopup": "menu",
            "aria-expanded": "false",
            "aria-label": "Tipo da série " + String(numero || "") + ": " + info.label,
            title: "Tipo da série: " + info.label,
        }).addClass("btn btn-ghost btn-sm tr-serie-tipo-btn");
        $btn.append(
            $("<i>").addClass("fa " + info.icone + " tr-serie-tipo-icon").attr("aria-hidden", "true"),
            $("<span>").addClass("tr-serie-tipo-label").text(info.label),
            $("<i>").addClass("fa fa-caret-down tr-serie-tipo-caret").attr("aria-hidden", "true")
        );
        var $menu = $("<div>").addClass("tr-serie-tipo-menu").attr({ role: "menu" }).prop("hidden", true);
        SERIE_TIPOS.forEach(function (t) {
            var $opt = $("<button>").attr({
                type: "button",
                role: "menuitemradio",
                "aria-checked": t.valor === tipo ? "true" : "false",
                "data-tr-serie-tipo-opcao": t.valor,
            }).addClass("tr-serie-tipo-opcao").toggleClass("is-active", t.valor === tipo);
            $opt.append($("<i>").addClass("fa " + t.icone).attr("aria-hidden", "true"), $("<span>").text(t.label));
            $menu.append($opt);
        });
        $wrap.append($btn, $menu);
        return $wrap;
    }

    function criarLinhaSerieInline(item, serie, rid) {
        var sid = String(serie.id || "");
        var tipo = String(serie.tipo || "normal");
        var flags = flagsExercicioItem(item);

        var $row = $("<div>").addClass("tr-serie-row tr-serie-inline").attr({
            "data-tr-serie-id": sid,
            "data-tr-rotina-exercicio-id": rid,
            "data-tipo": tipo,
            "data-numero": String(serie.numero || ""),
        });
        $row.data("serie", serie);

        var $del = $("<button>").attr({
            type: "button",
            "data-tr-remover-serie": sid,
            "data-tr-rotina-exercicio-id": rid,
            "aria-label": "Remover série " + String(serie.numero || ""),
            title: "Excluir série",
        }).addClass("btn-icon tr-serie-inline-remove");
        $del.append($("<i>").addClass("fa fa-trash-o").attr("aria-hidden", "true"));
        $row.append($del);

        $row.append(criarTipoSerieWrap(tipo, serie.numero));

        var $fields = $("<div>").addClass("tr-serie-inline-fields");
        if (flags.carga) {
            $fields.append(criarCampoSerieInline("carga", "Carga (kg)", serie.carga, { step: "0.5", inputmode: "decimal", placeholder: "0" }));
        }
        if (flags.repeticoes) {
            $fields.append(criarCampoSerieInline("repeticoes", "Repetições", serie.repeticoes, { placeholder: "0" }));
        }
        if (flags.tempo) {
            $fields.append(criarCampoSerieInline("tempo_segundos", "Tempo (s)", serie.tempo_segundos, { placeholder: "0" }));
        }
        if (flags.distancia) {
            $fields.append(criarCampoSerieInline("distancia_m", "Distância (m)", serie.distancia_m, { placeholder: "0" }));
        }
        // Descanso entre séries: seletor de 15s a 5min.
        $fields.append(criarCampoDescansoInline(serie.descanso_segundos));
        if ($fields.children().length) {
            $row.append($fields);
        }
        return $row;
    }

    function fecharMenusTipoSerie() {
        if (!$root) return;
        $root.find(".tr-serie-tipo-wrap.is-open").each(function () {
            var $wrap = $(this);
            $wrap.removeClass("is-open");
            $wrap.find("[data-tr-serie-tipo-toggle]").attr("aria-expanded", "false");
            $wrap.find(".tr-serie-tipo-menu").prop("hidden", true);
        });
    }

    function salvarSerieInline($row) {
        if (!$row || !$row.length) return;
        var sid = String($row.attr("data-tr-serie-id") || "");
        var rid = String($row.attr("data-tr-rotina-exercicio-id") || "");
        if (!sid || !rid) return;
        var serie = $row.data("serie");
        if (!serie || typeof serie !== "object") serie = {};

        var tipo = String($row.attr("data-tipo") || serie.tipo || "normal");
        var payload = {
            acao: "salvar_serie",
            id: sid,
            rotina_exercicio_id: rid,
            numero: String(serie.numero || $row.attr("data-numero") || "1"),
            tipo: tipo,
            carga: serie.carga != null ? String(serie.carga) : "",
            repeticoes: serie.repeticoes != null ? String(serie.repeticoes) : "",
            tempo_segundos: serie.tempo_segundos != null ? String(serie.tempo_segundos) : "",
            distancia_m: serie.distancia_m != null ? String(serie.distancia_m) : "",
            descanso_segundos: serie.descanso_segundos != null ? String(serie.descanso_segundos) : "",
        };
        $row.find("[data-tr-serie-campo]").each(function () {
            var campo = String($(this).attr("data-tr-serie-campo") || "");
            if (campo) {
                var valor = $(this).val();
                payload[campo] = valor == null ? "" : String(valor).trim();
            }
        });

        $row.addClass("is-saving");
        postJson(endpointRotina, payload)
            .done(function (dados) {
                if (!ativo) return;
                if (!dados || dados.ok !== true) {
                    trNotify((dados && dados.mensagem) || "Não foi possível salvar a série.", "error");
                    return;
                }
                serie.tipo = tipo;
                if ($row.find('[data-tr-serie-campo="carga"]').length) {
                    serie.carga = payload.carga === "" ? null : payload.carga;
                }
                ["repeticoes", "tempo_segundos", "distancia_m", "descanso_segundos"].forEach(function (campo) {
                    if ($row.find('[data-tr-serie-campo="' + campo + '"]').length) {
                        serie[campo] = payload[campo] === "" ? null : toInt(payload[campo], 0);
                    }
                });
                $row.data("serie", serie);
            })
            .fail(function (xhr, status) {
                if (!ativo || status === "abort") return;
                trNotify(mensagemErro(xhr), "error");
            })
            .always(function () {
                $row.removeClass("is-saving");
            });
    }

    function adicionarSerieInline(rid, $btn) {
        var item = encontrarExercicioRotina(rid);
        if (!item) {
            trNotify("Exercício da rotina não encontrado.", "error");
            return;
        }
        if (!Array.isArray(item.series)) item.series = [];
        var max = 0;
        item.series.forEach(function (s) { max = Math.max(max, toInt(s.numero, 0)); });
        var numero = max + 1;
        if ($btn && $btn.length) $btn.prop("disabled", true);

        postJson(endpointRotina, {
            acao: "salvar_serie",
            rotina_exercicio_id: rid,
            numero: String(numero),
            tipo: "normal",
        }).done(function (dados) {
            if (!ativo) return;
            if (!dados || dados.ok !== true) {
                if ($btn && $btn.length) $btn.prop("disabled", false);
                trNotify((dados && dados.mensagem) || "Não foi possível adicionar a série.", "error");
                return;
            }
            item.series.push({
                id: toInt(dados.id, 0),
                rotina_exercicio_id: toInt(rid, 0),
                numero: numero,
                tipo: "normal",
                carga: null,
                repeticoes: null,
                tempo_segundos: null,
                distancia_m: null,
                descanso_segundos: null,
            });
            renderizarWorkspace();
        }).fail(function (xhr, status) {
            if (!ativo || status === "abort") return;
            if ($btn && $btn.length) $btn.prop("disabled", false);
            trNotify(mensagemErro(xhr), "error");
        });
    }

    /* ---------- Execução do treino (roteiro + séries + descanso) ---------- */
    function exercicioRotinaPorId(exercicioId) {
        var alvo = String(exercicioId || "");
        var itens = rotinaAtual && Array.isArray(rotinaAtual.exercicios) ? rotinaAtual.exercicios : [];
        for (var i = 0; i < itens.length; i++) {
            if (String(itens[i].exercicio_id || "") === alvo) return itens[i];
        }
        return null;
    }

    function flagsExercicioExecucao(exercicioId) {
        var item = exercicioRotinaPorId(exercicioId);
        if (item) return flagsExercicioItem(item);
        return { carga: true, repeticoes: true, tempo: false, distancia: false };
    }

    function criarLinhaSerieExecucao(serie, sessaoExercicioId, flags) {
        var sid = String(serie.id || "");
        var numero = String(serie.numero || "1");
        var tipo = String(serie.tipo || "normal");
        var $row = $("<div>").addClass("tr-serie-row tr-serie-inline tr-serie-exec").attr({
            "data-tr-serie-id": sid,
            "data-tr-sessao-exercicio-id": sessaoExercicioId,
            "data-tr-serie-numero": numero,
            "data-tipo": tipo,
        });
        $row.data("serie", serie);

        var $delSerie = $("<button>").attr({
            type: "button",
            "data-tr-remover-serie-execucao": "1",
            "aria-label": "Excluir série " + numero,
            title: "Excluir série",
        }).addClass("btn-icon tr-serie-inline-remove");
        $delSerie.append($("<i>").addClass("fa fa-trash-o").attr("aria-hidden", "true"));
        $row.append($delSerie);

        $row.append(criarTipoSerieWrap(tipo, numero));

        var $fields = $("<div>").addClass("tr-serie-inline-fields");
        if (flags.carga) {
            $fields.append(criarCampoSerieInline("carga", "Carga (kg)", serie.carga, { step: "0.5", inputmode: "decimal", placeholder: "0" }));
        }
        if (flags.repeticoes) {
            $fields.append(criarCampoSerieInline("repeticoes", "Repetições", serie.repeticoes, { placeholder: "0" }));
        }
        if (flags.tempo) {
            $fields.append(criarCampoSerieInline("tempo_segundos", "Tempo (s)", serie.tempo_segundos, { placeholder: "0" }));
        }
        if (flags.distancia) {
            $fields.append(criarCampoSerieInline("distancia_m", "Distância (m)", serie.distancia_m, { placeholder: "0" }));
        }
        $fields.append(criarCampoDescansoInline(serie.descanso_segundos));
        $row.append($fields);

        var $check = $("<button>").attr({
            type: "button",
            "data-tr-confirmar-serie": "1",
            "aria-label": "Confirmar série " + numero,
            title: "Confirmar série",
        }).addClass("btn btn-primary tr-serie-check-btn tr-serie-inline-check");
        $check.append($("<i>").addClass("fa fa-check").attr("aria-hidden", "true"));
        $row.append($check);
        return $row;
    }

    function criarLinhaSerieExtrato(serie, sessaoExercicioId) {
        var sid = String(serie.id || "");
        var numero = String(serie.numero || "1");
        var info = serieTipoInfo(serie.tipo || "normal");
        var partes = ["Série " + numero];
        partes.push(info.label);
        if (serie.carga != null && serie.carga !== "") partes.push(esc(serie.carga) + " kg");
        if (serie.repeticoes != null && serie.repeticoes !== "") partes.push(esc(serie.repeticoes) + " reps");
        if (serie.tempo_segundos != null && serie.tempo_segundos !== "") partes.push(esc(serie.tempo_segundos) + " s");
        if (serie.distancia_m != null && serie.distancia_m !== "") partes.push(esc(serie.distancia_m) + " m");
        if (serie.descanso_segundos != null && serie.descanso_segundos !== "") partes.push("desc " + formatarDescanso(serie.descanso_segundos));

        var $row = $("<div>").addClass("tr-serie-row tr-serie-exec tr-serie-extrato").attr({
            "data-tr-serie-id": sid,
            "data-tr-sessao-exercicio-id": sessaoExercicioId,
            "data-tr-serie-numero": numero,
        });
        $row.data("serie", serie);
        $row.append($("<span>").addClass("tr-serie-extrato-texto").text(partes.join(" · ")));

        var $btn = $("<button>").attr({
            type: "button",
            "data-tr-reabrir-serie": "1",
            "aria-label": "Reabrir série " + numero,
            title: "Reabrir série",
        }).addClass("btn-icon tr-serie-extrato-reabrir");
        $btn.append($("<i>").addClass("fa fa-undo").attr("aria-hidden", "true"));
        $row.append($btn);
        return $row;
    }

    function atualizarContadorRotina() {
        if (!$root) return;
        var seg = 0;
        if (execClock.inicioMs > 0) {
            seg = Math.max(0, Math.floor((Date.now() - execClock.inicioMs) / 1000));
        }
        $root.find("[data-tr-exec-cronometro]").text(formatarCronometroRotina(seg));
    }

    function pararContadorRotina() {
        if (execClock.interval) {
            window.clearInterval(execClock.interval);
        }
        execClock.interval = null;
    }

    function garantirContadorRotina() {
        var sessao = rotinaAtual && rotinaAtual.sessao_ativa ? rotinaAtual.sessao_ativa : null;
        if (!sessao) {
            pararContadorRotina();
            if ($root) $root.find("[data-tr-exec-cronometro]").text("00:00:00");
            return;
        }
        var d = sessao.iniciada_em ? new Date(String(sessao.iniciada_em).replace(" ", "T")) : new Date();
        var ms = d.getTime();
        if (isNaN(ms)) ms = Date.now();
        execClock.inicioMs = ms;
        atualizarContadorRotina();
        if (!execClock.interval) {
            execClock.interval = window.setInterval(atualizarContadorRotina, 1000);
        }
    }

    function renderizarExecucaoRoteiro() {
        if (!$root) return;
        var $lista = $root.find("[data-tr-execucao-roteiro-lista]");
        if (!$lista.length) return;
        var $titulo = $root.find("[data-tr-execucao-titulo]");
        var $desc = $root.find("[data-tr-execucao-descricao]");
        var $count = $root.find("[data-tr-execucao-count]");
        var $status = $root.find("[data-tr-execucao-status]");
        garantirContadorRotina();

        if (!rotinaAtual) {
            if ($titulo.length) $titulo.text("Rotina");
            if ($desc.length) $desc.text("Roteiro da rotina.");
            if ($count.length) $count.text("0 séries");
            $lista.empty().append($("<div>").addClass("tr-empty-state").append($("<p>").text("Nenhuma rotina carregada.")));
            return;
        }

        var nomeRotina = esc(rotinaAtual.nome || ("Rotina " + (rotinaAtual.id || "")));
        if ($titulo.length) $titulo.text(nomeRotina);
        if ($desc.length) {
            var desc = esc(rotinaAtual.descricao || "");
            $desc.text(desc !== "" ? desc : "Roteiro da rotina.");
        }
        if ($status.length) {
            $status.text(sessaoAtualId ? "Sessão #" + sessaoAtualId + " em andamento." : "Confirme cada série ao concluir.");
        }

        var sessao = rotinaAtual.sessao_ativa && typeof rotinaAtual.sessao_ativa === "object" ? rotinaAtual.sessao_ativa : null;
        var itens = sessao && Array.isArray(sessao.exercicios) ? sessao.exercicios : [];

        $lista.empty();
        var totalSeries = 0;
        var concluidas = 0;

        if (!itens.length) {
            var $vazio = $("<div>").addClass("tr-empty-state");
            $vazio.append($("<i>").addClass("fa fa-play-circle").attr("aria-hidden", "true"));
            $vazio.append($("<p>").text("A rotina não possui exercícios para executar."));
            $lista.append($vazio);
            if ($count.length) $count.text("0 séries");
            return;
        }

        itens.forEach(function (item, idx) {
            var seId = String(item.sessao_exercicio_id || item.id || "");
            var exId = String(item.exercicio_id || "");
            var nomeEx = esc(item.nome || item.exercicio_nome || (item.exercicio && item.exercicio.nome) || ("Exercício " + (idx + 1)));
            var rotEx = exercicioRotinaPorId(exId);
            var exDados = rotEx && rotEx.exercicio && typeof rotEx.exercicio === "object"
                ? rotEx.exercicio
                : (item.exercicio && typeof item.exercicio === "object" ? item.exercicio : null);
            var grupo = esc((rotEx && rotEx.grupo_nome) || (exDados && exDados.grupo_nome) || "");
            var equip = esc((rotEx && rotEx.equipamento_nome) || (exDados && exDados.equipamento_nome) || "");
            var flags = exDados ? flagsExercicioItem({ exercicio: exDados }) : flagsExercicioExecucao(exId);
            var series = Array.isArray(item.series) ? item.series : [];

            var $card = $("<article>").addClass("tr-exercise-card").attr({
                "data-tr-sessao-exercicio-id": seId,
                "data-tr-exercicio-id": exId,
            });
            var $head = $("<div>").addClass("tr-exercise-head");
            var $headInfo = $("<div>");
            $headInfo.append($("<p>").addClass("tr-exercise-name").text(nomeEx));
            var meta = [];
            if (grupo) meta.push(grupo);
            if (equip) meta.push(equip);
            if (meta.length) $headInfo.append($("<p>").addClass("tr-exercise-meta").text(meta.join(" · ")));
            $head.append($headInfo);

            var $actions = $("<div>").addClass("tr-exercise-actions");
            var $btnInfo = $("<button>").attr({
                type: "button",
                "data-tr-detalhes-exercicio": "1",
                "aria-label": "Detalhes do exercício " + nomeEx,
                title: "Detalhes do exercício",
            }).addClass("btn-icon");
            $btnInfo.append($("<i>").addClass("fa fa-info-circle").attr("aria-hidden", "true"));
            $btnInfo.data("exercicio", exDados);
            $btnInfo.data("exercicioId", exId);

            var $btnSubEx = $("<button>").attr({
                type: "button",
                "data-tr-substituir-exercicio-execucao": "1",
                "aria-label": "Substituir exercício " + nomeEx,
                title: "Substituir exercício",
            }).addClass("btn-icon");
            $btnSubEx.append($("<i>").addClass("fa fa-exchange").attr("aria-hidden", "true"));
            $btnSubEx.data("exercicioId", exId);

            $actions.append($btnInfo, $btnSubEx);
            $head.append($actions);
            $card.append($head);

            var $seriesWrap = $("<div>").addClass("tr-series-wrap");
            var $seriesHead = $("<div>").addClass("tr-series-head");
            $seriesHead.append($("<p>").addClass("tr-series-title").text("Séries"));
            var $btnAddSerieExec = $("<button>").attr({
                type: "button",
                "data-tr-adicionar-serie-execucao": "1",
                "data-tr-sessao-exercicio-id": seId,
                "data-tr-exercicio-id": exId,
                "aria-label": "Adicionar série ao exercício " + nomeEx,
                title: "Adicionar série",
            }).addClass("btn-icon tr-series-add-btn");
            $btnAddSerieExec.append($("<i>").addClass("fa fa-plus").attr("aria-hidden", "true"));
            $seriesHead.append($btnAddSerieExec);
            $seriesWrap.append($seriesHead);

            var $seriesList = $("<div>").addClass("tr-series-list");
            if (!series.length) {
                $seriesList.append($("<div>").addClass("tr-series-empty").text("Sem séries planejadas."));
            } else {
                series.forEach(function (s) {
                    totalSeries++;
                    var concluida = Number(s.concluida) === 1 || !!s.concluida_em;
                    if (concluida) {
                        concluidas++;
                        $seriesList.append(criarLinhaSerieExtrato(s, seId));
                    } else {
                        $seriesList.append(criarLinhaSerieExecucao(s, seId, flags));
                    }
                });
            }
            $seriesWrap.append($seriesList);
            $card.append($seriesWrap);
            $lista.append($card);
        });

        if ($count.length) {
            $count.text(concluidas + " de " + totalSeries + (totalSeries === 1 ? " série concluída" : " séries concluídas"));
        }
    }

    function abrirExecucaoRotina(id) {
        var rid = String(id || "");
        if (!rid) return;
        salvarExecucaoAtiva(rid);
        rotinaSelecionada = rid;
        rotinaAtual = null;
        atualizarSelecaoRotinasUI();
        mostrarViewRotinasWorkspace("execucao");

        var r = rotinas.find(function (x) { return String(x.id) === rid; });
        var $titulo = $root.find("[data-tr-execucao-titulo]");
        var $desc = $root.find("[data-tr-execucao-descricao]");
        var $listaEx = $root.find("[data-tr-execucao-roteiro-lista]");
        if ($titulo.length) $titulo.text(esc((r && r.nome) || "Rotina"));
        if ($desc.length) {
            var desc = r && r.descricao ? String(r.descricao) : "";
            $desc.text(desc !== "" ? desc : "Roteiro da rotina.");
        }
        if ($listaEx.length) {
            $listaEx.empty().append($("<div>").addClass("tr-empty-state").append($("<p>").text("Carregando roteiro...")));
        }

        getJson(endpointRotina, { acao: "obter", id: rid })
            .done(function (dados) {
                if (!ativo) return;
                if (!dados || dados.ok !== true) {
                    trNotify((dados && dados.mensagem) || "Não foi possível carregar a rotina.", "error");
                    return;
                }
                aplicarDetalheRotina(dados);
                if (rotinaAtual && rotinaAtual.sessao_ativa && rotinaAtual.sessao_ativa.id) {
                    sessaoAtualId = String(rotinaAtual.sessao_ativa.id);
                    renderizarExecucaoRoteiro();
                    return;
                }
                postJson(endpointRotina, { acao: "iniciar_sessao", rotina_id: rid })
                    .done(function (resp) {
                        if (!ativo) return;
                        if (!resp || resp.ok !== true) {
                            trNotify((resp && resp.mensagem) || "Não foi possível iniciar a sessão.", "error");
                            return;
                        }
                        sessaoAtualId = String(resp.id || "");
                        getJson(endpointRotina, { acao: "obter", id: rid })
                            .done(function (dados2) {
                                if (!ativo) return;
                                if (!dados2 || dados2.ok !== true) {
                                    trNotify((dados2 && dados2.mensagem) || "Não foi possível carregar o roteiro.", "error");
                                    return;
                                }
                                aplicarDetalheRotina(dados2);
                                renderizarExecucaoRoteiro();
                                carregarRotinas();
                            })
                            .fail(function (xhr, status) {
                                if (!ativo || status === "abort") return;
                                trNotify(mensagemErro(xhr), "error");
                            });
                    })
                    .fail(function (xhr, status) {
                        if (!ativo || status === "abort") return;
                        trNotify(mensagemErro(xhr), "error");
                    });
            })
            .fail(function (xhr, status) {
                if (!ativo || status === "abort") return;
                trNotify(mensagemErro(xhr), "error");
            });
    }

    function coletarPayloadSerieExecucao($row) {
        var sid = String($row.attr("data-tr-serie-id") || "");
        var seId = String($row.attr("data-tr-sessao-exercicio-id") || "");
        var serie = $row.data("serie");
        if (!serie || typeof serie !== "object") serie = {};
        var numero = String(serie.numero || $row.attr("data-tr-serie-numero") || "1");
        var tipo = String($row.attr("data-tipo") || serie.tipo || "normal");
        var payload = {
            acao: "registrar_serie",
            id: sid,
            sessao_exercicio_id: seId,
            numero: numero,
            tipo: tipo,
            carga: serie.carga != null ? String(serie.carga) : "",
            repeticoes: serie.repeticoes != null ? String(serie.repeticoes) : "",
            tempo_segundos: serie.tempo_segundos != null ? String(serie.tempo_segundos) : "",
            distancia_m: serie.distancia_m != null ? String(serie.distancia_m) : "",
            descanso_segundos: serie.descanso_segundos != null ? String(serie.descanso_segundos) : "",
        };
        $row.find("[data-tr-serie-campo]").each(function () {
            var campo = String($(this).attr("data-tr-serie-campo") || "");
            if (campo) {
                var valor = $(this).val();
                payload[campo] = valor == null ? "" : String(valor).trim();
            }
        });
        return { payload: payload, serie: serie };
    }

    function confirmarSerieExecucao($row, $btn) {
        if (!$row || !$row.length) return;
        var dados = coletarPayloadSerieExecucao($row);
        var p = dados.payload;
        if (!p.id || !p.sessao_exercicio_id) {
            trNotify("Série da sessão não identificada.", "error");
            return;
        }
        p.concluida = "1";
        if ($btn && $btn.length) $btn.prop("disabled", true);

        postJson(endpointRotina, p)
            .done(function (resp) {
                if (!ativo) return;
                if (!resp || resp.ok !== true) {
                    if ($btn && $btn.length) $btn.prop("disabled", false);
                    trNotify((resp && resp.mensagem) || "Não foi possível confirmar a série.", "error");
                    return;
                }
                var serie = dados.serie;
                serie.tipo = p.tipo;
                if ($row.find('[data-tr-serie-campo="carga"]').length) {
                    serie.carga = p.carga === "" ? null : p.carga;
                }
                ["repeticoes", "tempo_segundos", "distancia_m", "descanso_segundos"].forEach(function (campo) {
                    if ($row.find('[data-tr-serie-campo="' + campo + '"]').length) {
                        serie[campo] = p[campo] === "" ? null : toInt(p[campo], 0);
                    }
                });
                serie.concluida = 1;
                serie.concluida_em = new Date().toISOString();

                var descanso = toInt(p.descanso_segundos, 0);
                if (descanso > 0) {
                    abrirTimerDescanso(descanso, serie);
                } else {
                    renderizarExecucaoRoteiro();
                }
                trNotify("Série confirmada.");
            })
            .fail(function (xhr, status) {
                if (!ativo || status === "abort") return;
                if ($btn && $btn.length) $btn.prop("disabled", false);
                trNotify(mensagemErro(xhr), "error");
            });
    }

    var REST_CIRCUNFERENCIA = 2 * Math.PI * 52;

    function atualizarTimerDescanso(restante) {
        var $overlay = restOverlay();
        if (!$overlay.length) return;
        var $progress = $overlay.find("[data-tr-rest-progress]");
        var $tempo = $overlay.find("[data-tr-rest-tempo]");
        var total = execTimer.total > 0 ? execTimer.total : 1;
        var ratio = Math.max(0, Math.min(1, restante / total));
        $progress.attr("stroke-dasharray", REST_CIRCUNFERENCIA.toFixed(2));
        $progress.attr("stroke-dashoffset", (REST_CIRCUNFERENCIA * (1 - ratio)).toFixed(2));
        $tempo.text(formatarCronometro(restante));
    }

    function abrirTimerDescanso(segundos, serie) {
        var $overlay = restOverlay();
        if (!$overlay.length) {
            renderizarExecucaoRoteiro();
            return;
        }
        if (execTimer.closeTimeout) {
            window.clearTimeout(execTimer.closeTimeout);
            execTimer.closeTimeout = null;
        }
        if (execTimer.interval) {
            window.clearInterval(execTimer.interval);
            execTimer.interval = null;
        }
        execTimer.total = Math.max(1, toInt(segundos, 1));
        execTimer.fimEm = Date.now() + (execTimer.total * 1000);
        execTimer.serie = serie || null;

        $overlay.removeClass("is-finishing");
        $overlay.find("[data-tr-rest-done]").prop("hidden", true);
        $overlay.find("[data-tr-rest-serie-label]").text("Série " + String((serie && serie.numero) || "") + " concluída");
        $overlay.prop("hidden", false);
        atualizarTimerDescanso(execTimer.total);

        execTimer.interval = window.setInterval(function () {
            if (!ativo) return;
            var restante = Math.max(0, Math.ceil((execTimer.fimEm - Date.now()) / 1000));
            atualizarTimerDescanso(restante);
            if (restante <= 0) {
                encerrarDescansoExecucao(false);
            }
        }, 200);
    }

    function cancelarTimerDescanso() {
        if (execTimer.interval) {
            window.clearInterval(execTimer.interval);
        }
        if (execTimer.closeTimeout) {
            window.clearTimeout(execTimer.closeTimeout);
            execTimer.closeTimeout = null;
        }
        execTimer.interval = null;
        execTimer.fimEm = 0;
        execTimer.total = 0;
        execTimer.serie = null;
        var $overlay = restOverlay();
        if ($overlay.length) {
            $overlay.removeClass("is-finishing").prop("hidden", true);
            $overlay.find("[data-tr-rest-done]").prop("hidden", true);
        }
    }

    function encerrarDescansoExecucao(animar) {
        if (execTimer.interval) {
            window.clearInterval(execTimer.interval);
            execTimer.interval = null;
        }
        var $overlay = restOverlay();
        if (!animar || !$overlay.length || $overlay.prop("hidden")) {
            cancelarTimerDescanso();
            if (ativo) renderizarExecucaoRoteiro();
            return;
        }
        if ($overlay.hasClass("is-finishing")) return;
        $overlay.addClass("is-finishing");
        $overlay.find("[data-tr-rest-done]").prop("hidden", false);
        execTimer.closeTimeout = window.setTimeout(function () {
            execTimer.closeTimeout = null;
            cancelarTimerDescanso();
            if (ativo) renderizarExecucaoRoteiro();
        }, 900);
    }

    function reabrirSerieExecucao($row, $btn) {
        if (!$row || !$row.length) return;
        var serie = $row.data("serie");
        if (!serie || typeof serie !== "object") serie = {};
        var sid = String($row.attr("data-tr-serie-id") || serie.id || "");
        var seId = String($row.attr("data-tr-sessao-exercicio-id") || serie.sessao_exercicio_id || "");
        if (!sid || !seId) {
            trNotify("Série da sessão não identificada.", "error");
            return;
        }
        var numero = String(serie.numero || $row.attr("data-tr-serie-numero") || "1");
        var payload = {
            acao: "registrar_serie",
            id: sid,
            sessao_exercicio_id: seId,
            numero: numero,
            tipo: String(serie.tipo || "normal"),
            carga: serie.carga != null ? String(serie.carga) : "",
            repeticoes: serie.repeticoes != null ? String(serie.repeticoes) : "",
            tempo_segundos: serie.tempo_segundos != null ? String(serie.tempo_segundos) : "",
            distancia_m: serie.distancia_m != null ? String(serie.distancia_m) : "",
            descanso_segundos: serie.descanso_segundos != null ? String(serie.descanso_segundos) : "",
            concluida: "0",
        };
        if ($btn && $btn.length) $btn.prop("disabled", true);
        postJson(endpointRotina, payload)
            .done(function (resp) {
                if (!ativo) return;
                if (!resp || resp.ok !== true) {
                    if ($btn && $btn.length) $btn.prop("disabled", false);
                    trNotify((resp && resp.mensagem) || "Não foi possível reabrir a série.", "error");
                    return;
                }
                serie.concluida = 0;
                serie.concluida_em = null;
                renderizarExecucaoRoteiro();
            })
            .fail(function (xhr, status) {
                if (!ativo || status === "abort") return;
                if ($btn && $btn.length) $btn.prop("disabled", false);
                trNotify(mensagemErro(xhr), "error");
            });
    }

    function voltarListaDaExecucao() {
        cancelarTimerDescanso();
        pararContadorRotina();
        mostrarViewRotinasWorkspace("lista");
        carregarRotinas();
    }

    function finalizarTreinoExecucao() {
        var sid = sessaoAtualId || (rotinaAtual && rotinaAtual.sessao_ativa ? String(rotinaAtual.sessao_ativa.id) : "");
        if (!sid) {
            trNotify("Nenhuma sessão em andamento.", "error");
            return;
        }
        trConfirm("Finalizar treino", "Finalizar o treino e voltar para a lista de rotinas?", { confirmButtonText: "Finalizar" }).then(function (ok) {
            if (!ok || !ativo) return;
            postJson(endpointRotina, { acao: "finalizar_sessao", sessao_id: sid })
                .done(function (resp) {
                    if (!ativo) return;
                    if (!resp || resp.ok !== true) {
                        trNotify((resp && resp.mensagem) || "Não foi possível finalizar o treino.", "error");
                        return;
                    }
                    trNotify(resp.mensagem || "Treino finalizado.");
                    sessaoAtualId = "";
                    if (rotinaAtual) rotinaAtual.sessao_ativa = null;
                    salvarExecucaoAtiva("");
                    cancelarTimerDescanso();
                    pararContadorRotina();
                    mostrarViewRotinasWorkspace("lista");
                    carregarRotinas();
                })
                .fail(function (xhr, status) {
                    if (!ativo || status === "abort") return;
                    trNotify(mensagemErro(xhr), "error");
                });
        });
    }

    function adicionarSerieExecucao(seId, exId, $btn) {
        var rid = rotinaWorkspaceId();
        if (!rid || !seId) return;
        var sessao = rotinaAtual && rotinaAtual.sessao_ativa ? rotinaAtual.sessao_ativa : null;
        var itemSessao = null;
        if (sessao && Array.isArray(sessao.exercicios)) {
            itemSessao = sessao.exercicios.find(function (it) {
                return String(it.sessao_exercicio_id || it.id || "") === String(seId);
            }) || null;
        }
        if (!itemSessao) {
            trNotify("Exercício da sessão não encontrado.", "error");
            return;
        }
        var seriesSess = Array.isArray(itemSessao.series) ? itemSessao.series : [];
        var maxSess = 0;
        seriesSess.forEach(function (s) { maxSess = Math.max(maxSess, toInt(s.numero, 0)); });
        var numeroSess = maxSess + 1;

        var rotEx = exercicioRotinaPorId(exId);
        var seriesRot = rotEx && Array.isArray(rotEx.series) ? rotEx.series : [];
        var maxRot = 0;
        seriesRot.forEach(function (s) { maxRot = Math.max(maxRot, toInt(s.numero, 0)); });
        var numeroRot = maxRot + 1;

        trPerguntarPermanente("Adicionar série", "Deseja que esta nova série também seja adicionada permanentemente à rotina?").then(function (decisao) {
            if (!decisao || !ativo) return;
            if ($btn && $btn.length) $btn.prop("disabled", true);

            var criarNaSessao = function () {
                postJson(endpointRotina, {
                    acao: "registrar_serie",
                    sessao_exercicio_id: seId,
                    numero: String(numeroSess),
                    tipo: "normal",
                    concluida: "0",
                }).done(function (dados) {
                    if (!ativo) return;
                    if (!dados || dados.ok !== true) {
                        if ($btn && $btn.length) $btn.prop("disabled", false);
                        trNotify((dados && dados.mensagem) || "Não foi possível adicionar a série.", "error");
                        return;
                    }
                    trNotify(dados.mensagem || "Série adicionada.");
                    obterRotina(rid);
                }).fail(function (xhr, status) {
                    if (!ativo || status === "abort") return;
                    if ($btn && $btn.length) $btn.prop("disabled", false);
                    trNotify(mensagemErro(xhr), "error");
                });
            };

            if (decisao === "permanente") {
                if (!rotEx || !(rotEx.id || rotEx.rotina_exercicio_id)) {
                    if ($btn && $btn.length) $btn.prop("disabled", false);
                    trNotify("Não foi possível identificar o exercício na rotina.", "error");
                    return;
                }
                postJson(endpointRotina, {
                    acao: "salvar_serie",
                    rotina_exercicio_id: String(rotEx.id || rotEx.rotina_exercicio_id),
                    numero: String(numeroRot),
                    tipo: "normal",
                }).done(function (dados) {
                    if (!ativo) return;
                    if (!dados || dados.ok !== true) {
                        if ($btn && $btn.length) $btn.prop("disabled", false);
                        trNotify((dados && dados.mensagem) || "Não foi possível adicionar a série na rotina.", "error");
                        return;
                    }
                    criarNaSessao();
                }).fail(function (xhr, status) {
                    if (!ativo || status === "abort") return;
                    if ($btn && $btn.length) $btn.prop("disabled", false);
                    trNotify(mensagemErro(xhr), "error");
                });
            } else {
                criarNaSessao();
            }
        });
    }

    function excluirSerieExecucao($row, $btn) {
        if (!$row || !$row.length) return;
        var sid = String($row.attr("data-tr-serie-id") || "");
        var seId = String($row.attr("data-tr-sessao-exercicio-id") || "");
        var numero = String($row.attr("data-tr-serie-numero") || "");
        var serie = $row.data("serie");
        if (!serie || typeof serie !== "object") serie = {};
        if (!sid || !seId) {
            trNotify("Série da sessão não identificada.", "error");
            return;
        }
        var $card = $row.closest("[data-tr-exercicio-id]");
        var exId = String($card.attr("data-tr-exercicio-id") || "");
        var rotEx = exercicioRotinaPorId(exId);
        var rotSerie = null;
        if (rotEx && Array.isArray(rotEx.series)) {
            rotSerie = rotEx.series.find(function (s) {
                return String(s.numero) === String(serie.numero || numero);
            }) || null;
        }

        trPerguntarPermanente("Excluir série", "Deseja excluir esta série permanentemente da rotina?").then(function (decisao) {
            if (!decisao || !ativo) return;
            if ($btn && $btn.length) $btn.prop("disabled", true);

            var excluirDaSessao = function () {
                postJson(endpointRotina, {
                    acao: "excluir_serie_sessao",
                    id: sid,
                    sessao_exercicio_id: seId,
                }).done(function (dados) {
                    if (!ativo) return;
                    if (!dados || dados.ok !== true) {
                        if ($btn && $btn.length) $btn.prop("disabled", false);
                        trNotify((dados && dados.mensagem) || "Não foi possível excluir a série.", "error");
                        return;
                    }
                    trNotify(dados.mensagem || "Série excluída.");
                    obterRotina(rotinaWorkspaceId());
                }).fail(function (xhr, status) {
                    if (!ativo || status === "abort") return;
                    if ($btn && $btn.length) $btn.prop("disabled", false);
                    trNotify(mensagemErro(xhr), "error");
                });
            };

            if (decisao === "permanente") {
                if (!rotSerie || !rotSerie.id) {
                    trNotify("Série não encontrada na rotina; removida apenas deste treino.", "warning");
                    excluirDaSessao();
                    return;
                }
                postJson(endpointRotina, {
                    acao: "excluir_serie",
                    id: String(rotSerie.id),
                    rotina_exercicio_id: String(rotEx.id || rotEx.rotina_exercicio_id || ""),
                }).done(function (dados) {
                    if (!ativo) return;
                    if (!dados || dados.ok !== true) {
                        if ($btn && $btn.length) $btn.prop("disabled", false);
                        trNotify((dados && dados.mensagem) || "Não foi possível excluir a série da rotina.", "error");
                        return;
                    }
                    excluirDaSessao();
                }).fail(function (xhr, status) {
                    if (!ativo || status === "abort") return;
                    if ($btn && $btn.length) $btn.prop("disabled", false);
                    trNotify(mensagemErro(xhr), "error");
                });
            } else {
                excluirDaSessao();
            }
        });
    }

    /* ---------- Mapa muscular do exercício (modal) ---------- */
    function destruirMapasExercicio() {
        if (mapaExercicioFront) {
            try { mapaExercicioFront.destroy(); } catch (e) { /* noop */ }
            mapaExercicioFront = null;
        }
        if (mapaExercicioBack) {
            try { mapaExercicioBack.destroy(); } catch (e) { /* noop */ }
            mapaExercicioBack = null;
        }
    }

    function dadosExercicioParaMapa(exId) {
        var alvo = String(exId || "");
        var rotEx = exercicioRotinaPorId(alvo);
        if (rotEx && rotEx.exercicio && typeof rotEx.exercicio === "object") {
            return rotEx.exercicio;
        }
        var sessao = rotinaAtual && rotinaAtual.sessao_ativa && Array.isArray(rotinaAtual.sessao_ativa.exercicios)
            ? rotinaAtual.sessao_ativa.exercicios
            : [];
        for (var i = 0; i < sessao.length; i++) {
            if (String(sessao[i].exercicio_id || "") === alvo && sessao[i].exercicio && typeof sessao[i].exercicio === "object") {
                return sessao[i].exercicio;
            }
        }
        return null;
    }

    function abrirMapaExercicio(exercicio) {
        var $modal = $("#modalMapaExercicio");
        if (!$modal.length) return;
        var dados = exercicio && typeof exercicio === "object" ? exercicio : {};
        var nome = String(dados.nome || "Exercício");
        $modal.find("[data-tr-mapa-exercicio-titulo]").text("Mapa muscular · " + nome);

        var $front = $modal.find("[data-tr-mapa-exercicio-front]");
        var $back = $modal.find("[data-tr-mapa-exercicio-back]");
        destruirMapasExercicio();
        $front.empty();
        $back.empty();

        var musculos = Array.isArray(dados.musculos) ? dados.musculos : [];
        var state = {};
        var temAlgum = false;
        musculos.forEach(function (m) {
            var codigo = String(m && m.codigo ? m.codigo : "");
            if (!codigo) return;
            var intensidade = toInt(m.intensidade, 0);
            if (intensidade < 0) intensidade = 0;
            if (intensidade > 10) intensidade = 10;
            state[codigo] = { intensidade: intensidade, selected: intensidade > 0 };
            temAlgum = true;
        });

        if (!window.TreinoBodyMap || typeof window.TreinoBodyMap.create !== "function") {
            $front.append($("<div>").addClass("tr-mapa-exercicio-empty").text("Mapa muscular indisponível no momento."));
            $back.append($("<div>").addClass("tr-mapa-exercicio-empty").text("Mapa muscular indisponível no momento."));
        } else {
            mapaExercicioFront = window.TreinoBodyMap.create($front.get(0), { view: "front", readOnly: true });
            mapaExercicioBack = window.TreinoBodyMap.create($back.get(0), { view: "back", readOnly: true });
            mapaExercicioFront.update(state);
            mapaExercicioBack.update(state);
        }
        $modal.find("[data-tr-mapa-exercicio-vazio]").prop("hidden", temAlgum);
        app.openModal("#modalMapaExercicio");
    }

    /* ---------- Modal de seleção de exercícios (inserir/substituir) ---------- */
    function pickerModal() {
        return $("#modalAdicionarExercicioRotina");
    }

    function abrirPickerExercicio(rotinaId, modo, rotinaExercicioId, opts) {
        var $modal = pickerModal();
        if (!$modal.length) {
            trNotify("Modal de exercícios indisponível.", "error");
            return;
        }
        var rid = String(rotinaId || rotinaWorkspaceId() || "");
        if (!rid) {
            trNotify("Selecione uma rotina.", "error");
            return;
        }
        pickerState.rotinaId = rid;
        pickerState.modo = modo === "substituir" ? "substituir" : "adicionar";
        pickerState.rotinaExercicioId = rotinaExercicioId ? String(rotinaExercicioId) : "";
        pickerState.contexto = opts && opts.contexto === "execucao" ? "execucao" : "rotina";
        pickerState.sessaoExercicioId = opts && opts.sessaoExercicioId ? String(opts.sessaoExercicioId) : "";
        pickerState.exercicioIdsNaRotina = {};
        if (rotinaAtual && String(rotinaAtual.id) === rid && Array.isArray(rotinaAtual.exercicios)) {
            rotinaAtual.exercicios.forEach(function (item) {
                if (item && item.exercicio_id) {
                    pickerState.exercicioIdsNaRotina[String(item.exercicio_id)] = true;
                }
            });
        }

        $modal.find("[data-tr-picker-busca]").val("");
        $modal.find("[data-tr-picker-filtro-grupo]").val("");
        $modal.find("[data-tr-picker-filtro-equipamento]").val("");
        $modal.find("[data-tr-picker-titulo]").text(pickerState.modo === "substituir" ? "Substituir exercício" : "Inserir exercício");
        $modal.find("[data-tr-picker-kicker]").text(pickerState.modo === "substituir" ? "Substituir exercício" : "Adicionar à rotina");
        $modal.find("[data-tr-picker-hint]").text(
            pickerState.modo === "substituir"
                ? (pickerState.contexto === "execucao"
                    ? "Selecione o exercício que substituirá o atual neste treino."
                    : "Selecione o exercício que substituirá o atual na rotina.")
                : "Selecione os exercícios para adicionar à rotina."
        );
        $modal.find("[data-tr-picker-lista]").empty().append(
            $("<p>").addClass("ex-empty ex-empty--inline").text("Carregando exercícios...")
        );

        app.openModal("#modalAdicionarExercicioRotina");
        carregarCatalogoPicker();
    }

    function carregarCatalogoPicker() {
        var $modal = pickerModal();
        if (!$modal.length) return;
        var $lista = $modal.find("[data-tr-picker-lista]");
        if (!$lista.length) return;

        if (pickerState.req && pickerState.req.readyState !== 4) {
            try { pickerState.req.abort(); } catch (e) { /* noop */ }
        }

        var params = {
            acao: "listar",
            grupo_id: String($modal.find("[data-tr-picker-filtro-grupo]").val() || ""),
            equipamento_id: String($modal.find("[data-tr-picker-filtro-equipamento]").val() || ""),
            busca: String($modal.find("[data-tr-picker-busca]").val() || "").trim(),
        };

        var req = getJson(endpointCatalogo, params);
        pickerState.req = req;
        req.done(function (dados) {
            if (!ativo) return;
            if (!dados || dados.ok !== true) {
                $lista.empty().append(
                    $("<p>").addClass("ex-empty ex-empty--inline").text((dados && dados.mensagem) || "Não foi possível carregar os exercícios.")
                );
                return;
            }
            pickerState.catalogo = Array.isArray(dados.exercicios) ? dados.exercicios : [];
            renderizarCatalogoPicker();
        }).fail(function (xhr, status) {
            if (!ativo || status === "abort") return;
            $lista.empty().append(
                $("<p>").addClass("ex-empty ex-empty--inline").text(mensagemErro(xhr))
            );
        });
    }

    function renderizarCatalogoPicker() {
        var $modal = pickerModal();
        if (!$modal.length) return;
        var $lista = $modal.find("[data-tr-picker-lista]");
        if (!$lista.length) return;
        $lista.empty();

        if (!pickerState.catalogo.length) {
            $lista.append($("<p>").addClass("ex-empty ex-empty--inline").text("Nenhum exercício encontrado com os filtros informados."));
            return;
        }

        pickerState.catalogo.forEach(function (ex) {
            var id = String(ex.id || "");
            var nome = esc(ex.nome || ("Exercício " + id));
            var grupo = esc(ex.grupo_nome || "");
            var equip = esc(ex.equipamento_nome || "");
            var jaAdicionado = !!pickerState.exercicioIdsNaRotina[id];

            var $item = $("<div>").addClass("tr-picker-item").toggleClass("is-added", jaAdicionado).attr("data-tr-picker-item", id);
            var $info = $("<div>").addClass("tr-picker-info");
            $info.append($("<span>").addClass("tr-picker-nome").text(nome));
            var meta = [];
            if (grupo) meta.push(grupo);
            if (equip) meta.push(equip);
            $info.append($("<span>").addClass("tr-picker-meta").text(meta.length ? meta.join(" · ") : "Sem grupo/equipamento"));

            var $side = $("<div>").addClass("tr-picker-side");
            var $btn = $("<button>").attr({
                type: "button",
                "data-tr-picker-inserir": id,
                "aria-label": (jaAdicionado ? "Exercício já adicionado: " : "Inserir ") + nome,
            }).addClass("btn btn-sm " + (jaAdicionado ? "btn-ghost" : "btn-primary"));
            $btn.prop("disabled", jaAdicionado);
            $btn.append(
                $("<i>").addClass("fa " + (jaAdicionado ? "fa-check" : "fa-plus")).attr("aria-hidden", "true"),
                document.createTextNode(jaAdicionado ? " Já consta" : " Inserir")
            );
            $side.append($btn);

            $item.append($info, $side);
            $lista.append($item);
        });
    }

    function adicionarExercicioPicker(exercicioId, $btn) {
        var rid = pickerState.rotinaId;
        if (!rid) return;
        var qtd = rotinaAtual && Array.isArray(rotinaAtual.exercicios) ? rotinaAtual.exercicios.length : 0;
        if ($btn && $btn.length) $btn.prop("disabled", true);

        postJson(endpointRotina, {
            acao: "adicionar_exercicio",
            rotina_id: rid,
            exercicio_id: String(exercicioId),
            ordem: String(qtd + 1),
        }).done(function (dados) {
            if (!ativo) return;
            if (!dados || dados.ok !== true) {
                if ($btn && $btn.length) $btn.prop("disabled", false);
                trNotify((dados && dados.mensagem) || "Não foi possível inserir o exercício.", "error");
                return;
            }
            pickerState.exercicioIdsNaRotina[String(exercicioId)] = true;
            renderizarCatalogoPicker();
            trNotify(dados.mensagem || "Exercício inserido na rotina.");
            carregarRotinas();
            obterRotina(rid);
        }).fail(function (xhr, status) {
            if (!ativo || status === "abort") return;
            if ($btn && $btn.length) $btn.prop("disabled", false);
            trNotify(mensagemErro(xhr), "error");
        });
    }

    function substituirExercicioPicker(exercicioId, $btn) {
        var rid = pickerState.rotinaId;
        var vinculoId = pickerState.rotinaExercicioId;
        if (!rid) return;

        if (pickerState.contexto === "execucao") {
            var sessaoExercicioId = pickerState.sessaoExercicioId;
            if (!sessaoExercicioId) return;
            if ($btn && $btn.length) $btn.prop("disabled", true);

            var substituirNaSessao = function () {
                postJson(endpointRotina, {
                    acao: "substituir_exercicio_sessao",
                    sessao_exercicio_id: sessaoExercicioId,
                    exercicio_id: String(exercicioId),
                }).done(function (dados) {
                    if (!ativo) return;
                    if (!dados || dados.ok !== true) {
                        if ($btn && $btn.length) $btn.prop("disabled", false);
                        trNotify((dados && dados.mensagem) || "Não foi possível substituir o exercício.", "error");
                        return;
                    }
                    trNotify(dados.mensagem || "Exercício substituído.");
                    app.closeModal("#modalAdicionarExercicioRotina");
                    obterRotina(rid);
                    carregarRotinas();
                }).fail(function (xhr, status) {
                    if (!ativo || status === "abort") return;
                    if ($btn && $btn.length) $btn.prop("disabled", false);
                    trNotify(mensagemErro(xhr), "error");
                });
            };

            trPerguntarPermanente("Substituir exercício", "Deseja trocar o exercício permanentemente na rotina?").then(function (decisao) {
                if (!decisao || !ativo) {
                    if ($btn && $btn.length) $btn.prop("disabled", false);
                    return;
                }
                if (decisao === "permanente") {
                    if (!vinculoId) {
                        if ($btn && $btn.length) $btn.prop("disabled", false);
                        trNotify("Não foi possível identificar o exercício na rotina.", "error");
                        return;
                    }
                    postJson(endpointRotina, {
                        acao: "substituir_exercicio",
                        id: vinculoId,
                        exercicio_id: String(exercicioId),
                    }).done(function (dados) {
                        if (!ativo) return;
                        if (!dados || dados.ok !== true) {
                            if ($btn && $btn.length) $btn.prop("disabled", false);
                            trNotify((dados && dados.mensagem) || "Não foi possível substituir o exercício na rotina.", "error");
                            return;
                        }
                        substituirNaSessao();
                    }).fail(function (xhr, status) {
                        if (!ativo || status === "abort") return;
                        if ($btn && $btn.length) $btn.prop("disabled", false);
                        trNotify(mensagemErro(xhr), "error");
                    });
                } else {
                    substituirNaSessao();
                }
            });
            return;
        }

        if (!vinculoId) return;
        if ($btn && $btn.length) $btn.prop("disabled", true);

        postJson(endpointRotina, {
            acao: "substituir_exercicio",
            id: vinculoId,
            exercicio_id: String(exercicioId),
        }).done(function (dados) {
            if (!ativo) return;
            if (!dados || dados.ok !== true) {
                if ($btn && $btn.length) $btn.prop("disabled", false);
                trNotify((dados && dados.mensagem) || "Não foi possível substituir o exercício.", "error");
                return;
            }
            trNotify(dados.mensagem || "Exercício substituído.");
            app.closeModal("#modalAdicionarExercicioRotina");
            carregarRotinas();
            obterRotina(rid);
        }).fail(function (xhr, status) {
            if (!ativo || status === "abort") return;
            if ($btn && $btn.length) $btn.prop("disabled", false);
            trNotify(mensagemErro(xhr), "error");
        });
    }

    function abrirModalRotina(rotina) {
        var $form = $("#formRotina");
        if (!$form.length) return;
        $form[0].reset();
        $form.find('[name="id"]').val(rotina ? String(rotina.id) : "");
        $form.find('[name="nome"]').val(rotina ? esc(rotina.nome || "") : "");
        $form.find('[name="descricao"]').val(rotina ? esc(rotina.descricao || "") : "");
        app.openModal("#modalNovaRotina");
    }

    function salvarRotina() {
        var $form = $("#formRotina");
        if (!$form.length) return;
        var nome = String($form.find('[name="nome"]').val() || "").trim();
        if (!nome) {
            trNotify("Informe o nome da rotina.", "error");
            $form.find('[name="nome"]').focus();
            return;
        }
        var idAtual = String($form.find('[name="id"]').val() || "");
        var data = {
            id: idAtual,
            nome: nome,
            descricao: String($form.find('[name="descricao"]').val() || "").trim(),
        };
        postJson(endpointRotina, $.extend({ acao: "salvar_rotina" }, data))
            .done(function (dados) {
                if (!ativo) return;
                if (!dados || dados.ok !== true) {
                    trNotify((dados && dados.mensagem) || "Não foi possível salvar a rotina.", "error");
                    return;
                }
                app.closeModal("#modalNovaRotina");
                trNotify(dados.mensagem || "Rotina salva.");
                var novoId = String(dados.id || idAtual || "");
                if (novoId) rotinaSelecionada = novoId;
                carregarRotinas().always(function () {
                    if (!ativo) return;
                    atualizarSelecaoRotinasUI();
                    if (novoId && $root && !$root.find('[data-tr-view="rotina"]').prop("hidden")) {
                        obterRotina(novoId);
                    }
                });
            })
            .fail(function (xhr, status) {
                if (!ativo || status === "abort") return;
                trNotify(mensagemErro(xhr), "error");
            });
    }

    function excluirRotina(idEscolhido) {
        var id = String(idEscolhido || rotinaSelecionadaId());
        if (!id) {
            trNotify("Selecione uma rotina.", "error");
            return;
        }
        var nome = "";
        var r = rotinas.find(function (x) { return String(x.id) === String(id); });
        if (r) nome = r.nome || "";
        trConfirm("Excluir rotina", 'Excluir a rotina "' + esc(nome) + '"?', { confirmButtonText: "Excluir" }).then(function (ok) {
            if (!ok || !ativo) return;
            postJson(endpointRotina, { acao: "excluir_rotina", id: id })
                .done(function (dados) {
                    if (!ativo) return;
                    if (!dados || dados.ok !== true) {
                        trNotify((dados && dados.mensagem) || "Não foi possível excluir a rotina.", "error");
                        return;
                    }
                    trNotify(dados.mensagem || "Rotina excluída.");
                    if (String(rotinaSelecionada) === id) rotinaSelecionada = "";
                    rotinaAtual = null;
                    sessaoAtualId = "";
                    carregarRotinas().always(function () {
                        if (!ativo) return;
                        renderizarMontagem();
                        renderizarExecucao();
                    });
                })
                .fail(function (xhr, status) {
                    if (!ativo || status === "abort") return;
                    trNotify(mensagemErro(xhr), "error");
                });
        });
    }
    /* ---------- Histórico de treinos ---------- */
    function carregarHistorico() {
        var $lista = $root.find("[data-tr-historico-lista]");
        if ($lista.length) {
            $lista.empty().append(
                $("<div>").addClass("tr-empty-state").append($("<p>").text("Carregando histórico..."))
            );
        }
        return getJson(endpointRotina, { acao: "listar_sessoes" })
            .done(function (dados) {
                if (!ativo) return;
                if (!dados || dados.ok !== true) {
                    historico = [];
                    renderizarHistorico();
                    trNotify((dados && dados.mensagem) || "Não foi possível carregar o histórico.", "error");
                    return;
                }
                historico = Array.isArray(dados.sessoes) ? dados.sessoes : [];
                renderizarHistorico();
            })
            .fail(function (xhr, status) {
                if (!ativo || status === "abort") return;
                historico = [];
                renderizarHistorico();
                trNotify(mensagemErro(xhr), "error");
            });
    }

    function renderizarHistorico() {
        if (!$root) return;
        var $lista = $root.find("[data-tr-historico-lista]");
        if (!$lista.length) return;
        var $count = $root.find("[data-tr-historico-count]");
        $lista.empty();
        if ($count.length) {
            $count.text(historico.length + (historico.length === 1 ? " treino" : " treinos"));
        }
        if (!historico.length) {
            var $vazio = $("<div>").addClass("tr-empty-state");
            $vazio.append($("<i>").addClass("fa fa-history").attr("aria-hidden", "true"));
            $vazio.append($("<p>").text("Nenhum treino realizado ainda."));
            $lista.append($vazio);
            return;
        }
        historico.forEach(function (s) {
            var id = String(s.id || "");
            var rid = String(s.rotina_id || "");
            var rotinaNome = esc(s.rotina_nome || ("Rotina #" + rid));
            var iniciada = formatarDataHora(s.iniciada_em);
            var finalizada = formatarDataHora(s.finalizada_em);
            var concluida = !!s.finalizada_em;
            var totalEx = toInt(s.total_exercicios, 0);
            var totalSeries = toInt(s.total_series, 0);
            var concluidas = toInt(s.total_series_concluidas, 0);

            var $card = $("<article>").addClass("tr-history-card").attr("data-tr-historico-id", id);
            var $main = $("<div>").addClass("tr-history-main");
            $main.append($("<span>").addClass("tr-history-title").text(rotinaNome));
            var $meta = $("<span>").addClass("tr-history-meta");
            var $data = $("<span>").addClass("tr-history-date");
            $data.append($("<i>").addClass("fa fa-calendar").attr("aria-hidden", "true"), document.createTextNode(" " + (iniciada !== "" ? iniciada : "—")));
            $meta.append($data);
            $meta.append($("<span>").addClass("tr-dot").attr("aria-hidden", "true"));
            $meta.append($("<span>").text(totalEx + (totalEx === 1 ? " exercício" : " exercícios")));
            $meta.append($("<span>").addClass("tr-dot").attr("aria-hidden", "true"));
            $meta.append($("<span>").text(concluidas + "/" + totalSeries + " séries"));
            $meta.append($("<span>").addClass("tr-dot").attr("aria-hidden", "true"));
            $meta.append(
                $("<span>").addClass("badge " + (concluida ? "badge--success" : "badge--neutral"))
                    .text(concluida ? "Concluído" : "Em andamento")
            );
            $main.append($meta);
            if (finalizada !== "") {
                $main.append($("<span>").addClass("tr-history-end").text("Encerrado em " + finalizada));
            }

            var $btn = $("<button>").attr({
                type: "button",
                "data-tr-historico-detalhes": id,
                "aria-label": "Detalhes do treino " + rotinaNome,
            }).addClass("btn btn-ghost btn-sm");
            $btn.append($("<i>").addClass("fa fa-list-alt").attr("aria-hidden", "true"), document.createTextNode(" Detalhes"));

            $card.append($main, $btn);
            $lista.append($card);
        });
    }

    function abrirDetalhesTreino(id) {
        var sid = String(id || "");
        if (!sid) return;
        var $conteudo = $("[data-tr-historico-detalhes-conteudo]");
        if ($conteudo.length) {
            $conteudo.empty().append($("<p>").addClass("ex-empty ex-empty--inline").text("Carregando..."));
        }
        app.openModal("#modalDetalhesTreino");
        getJson(endpointRotina, { acao: "obter_sessao", id: sid })
            .done(function (dados) {
                if (!ativo) return;
                if (!dados || dados.ok !== true) {
                    if ($conteudo.length) {
                        $conteudo.empty().append($("<p>").addClass("ex-empty ex-empty--inline").text((dados && dados.mensagem) || "Não foi possível carregar os detalhes."));
                    }
                    return;
                }
                renderizarDetalhesTreino(dados);
            })
            .fail(function (xhr, status) {
                if (!ativo || status === "abort") return;
                if ($conteudo.length) {
                    $conteudo.empty().append($("<p>").addClass("ex-empty ex-empty--inline").text(mensagemErro(xhr)));
                }
            });
    }

    function renderizarDetalhesTreino(dados) {
        var $conteudo = $("[data-tr-historico-detalhes-conteudo]");
        if (!$conteudo.length) return;
        $conteudo.empty();
        var sessao = dados.sessao && typeof dados.sessao === "object" ? dados.sessao : {};
        var exercicios = Array.isArray(dados.exercicios) ? dados.exercicios : [];

        var $resumo = $("<div>").addClass("tr-history-detail-summary");
        $resumo.append($("<div>").addClass("tr-history-detail-title").text(esc(sessao.rotina_nome || ("Rotina #" + (sessao.rotina_id || "")))));
        var $info = $("<div>").addClass("tr-history-detail-meta");
        $info.append($("<span>").text("Início: " + (formatarDataHora(sessao.iniciada_em) || "—")));
        if (sessao.finalizada_em) {
            $info.append($("<span>").text("Fim: " + formatarDataHora(sessao.finalizada_em)));
        } else {
            $info.append($("<span>").text("Em andamento"));
        }
        $resumo.append($info);
        if (sessao.observacao) {
            $resumo.append($("<p>").addClass("tr-history-detail-obs").text(esc(sessao.observacao)));
        }
        $conteudo.append($resumo);

        if (!exercicios.length) {
            $conteudo.append($("<p>").addClass("ex-empty ex-empty--inline").text("Nenhum exercício registrado neste treino."));
            return;
        }

        var tipoLabels = {
            aquecimento: "Aquecimento",
            normal: "Normal",
            ate_falha: "Até a falha",
            drop_set: "Drop set",
        };

        var $exLista = $("<div>").addClass("tr-exercise-list tr-history-exercises");
        exercicios.forEach(function (ex, idx) {
            var nome = esc(ex.nome || ("Exercício " + (idx + 1)));
            var grupo = esc(ex.grupo_nome || "");
            var equip = esc(ex.equipamento_nome || "");
            var series = Array.isArray(ex.series) ? ex.series : [];
            var $card = $("<article>").addClass("tr-exercise-card");
            var $head = $("<div>").addClass("tr-exercise-head");
            var $headInfo = $("<div>");
            $headInfo.append($("<p>").addClass("tr-exercise-name").text(nome));
            var meta = [];
            if (grupo) meta.push(grupo);
            if (equip) meta.push(equip);
            if (meta.length) $headInfo.append($("<p>").addClass("tr-exercise-meta").text(meta.join(" · ")));
            $head.append($headInfo);
            $card.append($head);

            var $wrap = $("<div>").addClass("tr-series-wrap");
            var $seriesList = $("<div>").addClass("tr-series-list");
            if (!series.length) {
                $seriesList.append($("<div>").addClass("tr-series-empty").text("Sem séries registradas."));
            } else {
                series.forEach(function (s) {
                    var concluida = Number(s.concluida) === 1 || !!s.concluida_em;
                    var partes = ["Série " + String(s.numero || "")];
                    if (s.tipo) partes.push(tipoLabels[s.tipo] || esc(s.tipo));
                    if (s.carga != null && s.carga !== "") partes.push(esc(s.carga) + " kg");
                    if (s.repeticoes != null && s.repeticoes !== "") partes.push(esc(s.repeticoes) + " reps");
                    if (s.tempo_segundos != null && s.tempo_segundos !== "") partes.push(esc(s.tempo_segundos) + " s");
                    if (s.distancia_m != null && s.distancia_m !== "") partes.push(esc(s.distancia_m) + " m");
                    if (s.descanso_segundos != null && s.descanso_segundos !== "") partes.push("desc " + formatarDescanso(s.descanso_segundos));
                    if (!concluida) partes.push("não concluída");
                    var $row = $("<div>").addClass("tr-serie-row tr-serie-extrato");
                    if (!concluida) $row.addClass("is-pending");
                    $row.append($("<span>").addClass("tr-serie-extrato-texto").text(partes.join(" · ")));
                    $seriesList.append($row);
                });
            }
            $wrap.append($seriesList);
            $card.append($wrap);
            $exLista.append($card);
        });
        $conteudo.append($exLista);
    }

    /* ---------- Catálogo (montagem) ---------- */
    function carregarCatalogo() {
        var filtros = {
            acao: "listar",
            grupo_id: String($root.find("[data-tr-filtro-grupo]").val() || ""),
            equipamento_id: String($root.find("[data-tr-filtro-equipamento]").val() || ""),
            busca: String($root.find("[data-tr-busca]").val() || "").trim(),
        };
        return getJson(endpointCatalogo, filtros)
            .done(function (dados) {
                if (!ativo) return;
                if (!dados || dados.ok !== true) {
                    catalogo = [];
                    renderizarCatalogo();
                    mostrarErro((dados && dados.mensagem) || "Não foi possível carregar o catálogo de exercícios.");
                    return;
                }
                catalogo = Array.isArray(dados.exercicios) ? dados.exercicios : [];
                renderizarCatalogo();
                preencherFormRotinaComExerciciosDisponiveis();
            })
            .fail(function (xhr, status) {
                if (!ativo || status === "abort") return;
                catalogo = [];
                renderizarCatalogo();
                mostrarErro(mensagemErro(xhr));
            });
    }

    function renderizarCatalogo() {
        if (!$root) return;
        var $lista = $root.find("[data-tr-catalogo]");
        if (!$lista.length) return;
        $lista.empty();
        if (!catalogo.length) {
            $lista.append($("<div>").addClass("tr-empty-state").text("Nenhum exercício encontrado."));
            return;
        }
        catalogo.forEach(function (ex) {
            var id = String(ex.id);
            var nome = esc(ex.nome || ("Exercício " + id));
            var meta = [];
            if (ex.grupo_nome) meta.push(esc(ex.grupo_nome));
            if (ex.equipamento_nome) meta.push(esc(ex.equipamento_nome));
            var $item = $("<div>").addClass("tr-catalogo-item").attr("data-tr-catalogo-id", id);
            var $info = $("<div>").addClass("tr-catalogo-info");
            $info.append($("<div>").addClass("tr-catalogo-nome").text(nome));
            if (meta.length) $info.append($("<div>").addClass("tr-catalogo-meta").text(meta.join(" · ")));
            var $btn = $("<button>").attr({ type: "button", "data-tr-adicionar-exercicio": id }).addClass("btn btn-sm");
            $btn.text("Adicionar");
            $item.append($info, $btn);
            $lista.append($item);
        });
    }

    function adicionarExercicioARotina(exercicioId) {
        var rotinaId = rotinaSelecionadaId();
        if (!rotinaId) {
            trNotify("Selecione uma rotina antes de adicionar exercícios.", "error");
            return;
        }
        postJson(endpointRotina, { acao: "adicionar_exercicio", rotina_id: rotinaId, exercicio_id: String(exercicioId) })
            .done(function (dados) {
                if (!ativo) return;
                if (!dados || dados.ok !== true) {
                    trNotify((dados && dados.mensagem) || "Não foi possível adicionar o exercício.", "error");
                    return;
                }
                trNotify(dados.mensagem || "Exercício adicionado à rotina.");
                obterRotina(rotinaId);
                carregarRotinas();
            })
            .fail(function (xhr, status) {
                if (!ativo || status === "abort") return;
                trNotify(mensagemErro(xhr), "error");
            });
    }

    /* ---------- Montagem (exercícios da rotina / séries planejadas) ---------- */
    function encontrarExercicioRotina(rotinaExercicioId) {
        if (!rotinaAtual || !Array.isArray(rotinaAtual.exercicios)) return null;
        var sid = String(rotinaExercicioId);
        return rotinaAtual.exercicios.find(function (x) { return String(x.id || x.rotina_exercicio_id) === sid; }) || null;
    }

    function renderizarMontagem() {
        if (!$root) return;
        var $label = $root.find("[data-tr-rotina-atual-label]");
        if ($label.length) {
            $label.text(rotinaAtual ? (esc(rotinaAtual.nome || ("Rotina " + rotinaAtual.id)) + " — " + (Array.isArray(rotinaAtual.exercicios) ? rotinaAtual.exercicios.length : 0) + " exercício(s)") : "Nenhuma rotina selecionada.");
        }
        var $lista = $root.find("[data-tr-exercicios]");
        if (!$lista.length) return;
        $lista.empty();

        if (!rotinaAtual) {
            $lista.append($("<div>").addClass("tr-empty-state").text("Selecione uma rotina para montar o treino."));
            atualizarPreviewMuscular(null);
            return;
        }

        var itens = Array.isArray(rotinaAtual.exercicios) ? rotinaAtual.exercicios : [];
        if (!itens.length) {
            $lista.append($("<div>").addClass("tr-empty-state").text("Nenhum exercício na rotina. Adicione pelo catálogo."));
            atualizarPreviewMuscular(null);
            return;
        }

        itens.forEach(function (item, idx) {
            var rotinaExercicioId = String(item.id || item.rotina_exercicio_id || "");
            var nome = esc(item.nome || item.exercicio_nome || ("Exercício " + (idx + 1)));
            var $card = $("<div>").addClass("tr-exercicio-card").attr("data-tr-rotina-exercicio-id", rotinaExercicioId);
            $card.attr("data-tr-exercicio-id", String(item.exercicio_id || ""));
            var $head = $("<div>").addClass("tr-exercicio-head");
            $head.append($("<strong>").text(nome));
            var $actions = $("<div>").addClass("tr-exercicio-actions");
            $actions.append($("<button>").attr({ type: "button", "data-tr-preview-exercicio": rotinaExercicioId }).addClass("btn btn-sm").text("Prévia"));
            $actions.append($("<button>").attr({ type: "button", "data-tr-adicionar-serie": rotinaExercicioId }).addClass("btn btn-sm").text("+ Série"));
            var $btnRemoveEx = $("<button>").attr({ type: "button", "data-tr-remover-exercicio": rotinaExercicioId, "aria-label": "Remover " + nome + " da rotina" }).addClass("btn-icon");
            $btnRemoveEx.append($("<i>").addClass("fa fa-times").attr("aria-hidden", "true"));
            $actions.append($btnRemoveEx);
            $head.append($actions);
            $card.append($head);

            var series = Array.isArray(item.series) ? item.series : [];
            var $series = $("<div>").addClass("tr-series-list");
            if (!series.length) {
                $series.append($("<div>").addClass("tr-series-empty").text("Sem séries planejadas."));
            } else {
                series.forEach(function (s) {
                    var $s = $("<div>").addClass("tr-serie-item");
                    $s.attr("data-tr-serie-id", String(s.id || ""));
                    var partes = [];
                    partes.push("Série " + String(s.numero || ""));
                    if (s.tipo) partes.push(esc(s.tipo));
                    if (s.carga != null && s.carga !== "") partes.push(esc(s.carga) + " kg");
                    if (s.repeticoes != null && s.repeticoes !== "") partes.push(esc(s.repeticoes) + " reps");
                    if (s.tempo_segundos != null && s.tempo_segundos !== "") partes.push(esc(s.tempo_segundos) + " s");
                    if (s.distancia_m != null && s.distancia_m !== "") partes.push(esc(s.distancia_m) + " m");
                    if (s.descanso_segundos != null && s.descanso_segundos !== "") partes.push("desc " + esc(s.descanso_segundos) + " s");
                    $s.append($("<span>").text(partes.join(" · ")));
                    var $edit = $("<button>").attr({ type: "button", "data-tr-editar-serie": String(s.id || ""), "data-tr-rotina-exercicio-id": rotinaExercicioId }).addClass("btn btn-sm");
                    $edit.text("Editar");
                    var $delSerie = $("<button>").attr({ type: "button", "data-tr-remover-serie": String(s.id || ""), "data-tr-rotina-exercicio-id": rotinaExercicioId, "aria-label": "Remover série " + String(s.numero || "") }).addClass("btn-icon");
                    $delSerie.append($("<i>").addClass("fa fa-times").attr("aria-hidden", "true"));
                    $s.append($edit, $delSerie);
                    $series.append($s);
                });
            }
            $card.append($series);
            $lista.append($card);
        });
    }

    function abrirModalSerie(rotinaExercicioId, serie) {
        var $form = $("#formSerie");
        if (!$form.length) return;
        $form[0].reset();
        $form.find('[name="id"]').val(serie ? String(serie.id || "") : "");
        $form.find('[name="rotina_exercicio_id"]').val(String(rotinaExercicioId || ""));
        $form.find('[name="numero"]').val(serie ? String(serie.numero || "") : proximoNumeroSerie(rotinaExercicioId));
        $form.find('[name="tipo"]').val(serie ? String(serie.tipo || "normal") : "normal");
        $form.find('[name="carga"]').val(serie && serie.carga != null ? String(serie.carga) : "");
        $form.find('[name="repeticoes"]').val(serie && serie.repeticoes != null ? String(serie.repeticoes) : "");
        $form.find('[name="tempo_segundos"]').val(serie && serie.tempo_segundos != null ? String(serie.tempo_segundos) : "");
        $form.find('[name="distancia_m"]').val(serie && serie.distancia_m != null ? String(serie.distancia_m) : "");
        $form.find('[name="descanso_segundos"]').val(serie && serie.descanso_segundos != null ? String(serie.descanso_segundos) : "");
        app.openModal("#modalSerie");
    }

    function proximoNumeroSerie(rotinaExercicioId) {
        var item = encontrarExercicioRotina(rotinaExercicioId);
        if (!item || !Array.isArray(item.series)) return "1";
        var max = 0;
        item.series.forEach(function (s) { max = Math.max(max, toInt(s.numero, 0)); });
        return String(max + 1);
    }

    function salvarSerie() {
        var $form = $("#formSerie");
        if (!$form.length) return;
        var rotinaExercicioId = String($form.find('[name="rotina_exercicio_id"]').val() || "");
        if (!rotinaExercicioId) {
            trNotify("Exercício da rotina não identificado.", "error");
            return;
        }
        var data = {
            acao: "salvar_serie",
            id: String($form.find('[name="id"]').val() || ""),
            rotina_exercicio_id: rotinaExercicioId,
            numero: String($form.find('[name="numero"]').val() || "1"),
            tipo: String($form.find('[name="tipo"]').val() || "normal"),
            carga: String($form.find('[name="carga"]').val() || ""),
            repeticoes: String($form.find('[name="repeticoes"]').val() || ""),
            tempo_segundos: String($form.find('[name="tempo_segundos"]').val() || ""),
            distancia_m: String($form.find('[name="distancia_m"]').val() || ""),
            descanso_segundos: String($form.find('[name="descanso_segundos"]').val() || ""),
        };
        postJson(endpointRotina, data)
            .done(function (dados) {
                if (!ativo) return;
                if (!dados || dados.ok !== true) {
                    trNotify((dados && dados.mensagem) || "Não foi possível salvar a série.", "error");
                    return;
                }
                app.closeModal("#modalSerie");
                trNotify(dados.mensagem || "Série salva.");
                obterRotina(rotinaSelecionadaId());
            })
            .fail(function (xhr, status) {
                if (!ativo || status === "abort") return;
                trNotify(mensagemErro(xhr), "error");
            });
    }
    /* ---------- Execução ---------- */
    function flagsDoExercicio(exercicioId) {
        var id = String(exercicioId || "");
        if (!id || !rotinaAtual || !Array.isArray(rotinaAtual.exercicios)) return null;
        for (var i = 0; i < rotinaAtual.exercicios.length; i++) {
            var it = rotinaAtual.exercicios[i];
            if (String(it.exercicio_id || "") === id) {
                return it.exercicio && typeof it.exercicio === "object" ? it.exercicio : it;
            }
        }
        return null;
    }

    function criarCampoExecucao(label, attr, tipo, valor, opcoes) {
        var $wrap = $("<label>").addClass("tr-exec-field");
        $wrap.append($("<span>").addClass("field-label").text(label));
        var $input;
        if (tipo === "select") {
            $input = $("<select>").addClass("select tr-exec-input");
            (opcoes || []).forEach(function (op) {
                $input.append($("<option>").attr("value", op.valor).text(op.texto));
            });
            $input.attr("data-tr-exec-" + attr, "1").val(valor != null ? String(valor) : "normal");
        } else if (tipo === "checkbox") {
            $input = $("<input>").attr({ type: "checkbox" }).attr("data-tr-exec-" + attr, "1");
            $input.prop("checked", !!valor);
        } else {
            $input = $("<input>").attr({
                type: tipo,
                inputmode: tipo === "number" ? "decimal" : "text",
            }).attr("data-tr-exec-" + attr, "1").addClass("input tr-exec-input");
            if (tipo === "number") $input.attr("min", "0").attr("step", "any");
            $input.val(valor != null ? String(valor) : "");
        }
        $wrap.append($input);
        return $wrap;
    }

    function renderizarExecucao() {
        if (!$root) return;
        var $label = $root.find("[data-tr-execucao-rotina-label]");
        if ($label.length) {
            $label.text(rotinaAtual ? esc(rotinaAtual.nome || ("Rotina " + rotinaAtual.id)) : "Nenhuma rotina selecionada.");
        }
        var $lista = $root.find("[data-tr-sessao-exercicios]");
        if (!$lista.length) return;
        $lista.empty();

        var $btnIniciar = $root.find("[data-tr-iniciar-sessao]");
        var $btnFinalizar = $root.find("[data-tr-finalizar-sessao]");

        if (!rotinaAtual) {
            $btnIniciar.prop("disabled", false);
            $btnFinalizar.prop("disabled", true);
            $lista.append($("<div>").addClass("tr-empty-state").text("Selecione uma rotina para iniciar a execução."));
            return;
        }

        var sessao = rotinaAtual.sessao_ativa && Array.isArray(rotinaAtual.sessao_ativa.exercicios) && rotinaAtual.sessao_ativa.exercicios.length
            ? rotinaAtual.sessao_ativa.exercicios
            : null;
        var itens = sessao || (Array.isArray(rotinaAtual.exercicios) ? rotinaAtual.exercicios : []);
        if (!itens.length) {
            $lista.append($("<div>").addClass("tr-empty-state").text("A rotina não possui exercícios."));
            return;
        }

        var sessaoAtiva = !!sessaoAtualId && !!sessao;
        $btnIniciar.prop("disabled", sessaoAtiva);
        $btnFinalizar.prop("disabled", !sessaoAtiva);
        var $status = $root.find("[data-tr-sessao-status]");
        if ($status.length) {
            $status.text(sessaoAtiva ? "Sessão em andamento (#" + sessaoAtualId + ")" : "Nenhuma sessão em andamento.");
        }

        itens.forEach(function (item, idx) {
            var sessaoExercicioId = sessao ? String(item.sessao_exercicio_id || item.id || "") : "";
            var rotinaExercicioId = sessao ? "" : String(item.id || item.rotina_exercicio_id || "");
            var exercicioId = String(item.exercicio_id || "");
            var nome = esc(item.nome || (item.exercicio && item.exercicio.nome) || item.exercicio_nome || ("Exercício " + (idx + 1)));
            var flags = flagsDoExercicio(exercicioId);
            var permiteCarga = !flags || Number(flags.carga) === 1;
            var permiteReps = !flags || Number(flags.repeticoes) === 1;
            var permiteTempo = !flags || Number(flags.tempo) === 1;
            var permiteDistancia = !flags || Number(flags.distancia) === 1;
            var permiteDescanso = !flags || Number(flags.series) === 1;

            var $card = $("<div>").addClass("tr-exec-card").attr({
                "data-tr-rotina-exercicio-id": rotinaExercicioId,
                "data-tr-exercicio-id": exercicioId,
                "data-tr-sessao-exercicio-id": sessaoExercicioId,
            });
            $card.append($("<div>").addClass("tr-exec-name").text(nome));

            var series = Array.isArray(item.series) ? item.series : [];
            var $series = $("<div>").addClass("tr-exec-series");
            if (!series.length) {
                $series.append($("<div>").addClass("tr-series-empty").text(permiteCarga || permiteReps || permiteTempo || permiteDistancia ? "Sem séries planejadas. Registre a execução abaixo." : "Sem séries planejadas."));
            }
            series.forEach(function (s) {
                var serieNum = String(s.numero || "1");
                var $row = $("<div>").addClass("tr-exec-serie").attr({
                    "data-tr-serie-numero": serieNum,
                    "data-tr-serie-id": String(s.id || ""),
                });
                if (Number(s.concluida) === 1) $row.addClass("is-done");
                $row.append($("<span>").addClass("tr-exec-serie-label").text("Série " + serieNum));
                var $fields = $("<div>").addClass("tr-exec-fields");
                var $tipo = criarCampoExecucao("Tipo", "tipo", "select", s.tipo || "normal", [
                    { valor: "aquecimento", texto: "Aquecimento" },
                    { valor: "normal", texto: "Normal" },
                    { valor: "ate_falha", texto: "Até a falha" },
                    { valor: "drop_set", texto: "Drop set" },
                ]);
                $fields.append($tipo);
                var $carga = criarCampoExecucao("Carga (kg)", "carga", "number", s.carga != null ? s.carga : "");
                var $reps = criarCampoExecucao("Repetições", "reps", "number", s.repeticoes != null ? s.repeticoes : "");
                var $tempo = criarCampoExecucao("Tempo (s)", "tempo", "number", s.tempo_segundos != null ? s.tempo_segundos : "");
                var $dist = criarCampoExecucao("Distância (m)", "distancia", "number", s.distancia_m != null ? s.distancia_m : "");
                var $desc = criarCampoExecucao("Descanso (s)", "descanso", "number", s.descanso_segundos != null ? s.descanso_segundos : "");
                if (!permiteCarga) $carga.find("input").prop("disabled", true);
                if (!permiteReps) $reps.find("input").prop("disabled", true);
                if (!permiteTempo) $tempo.find("input").prop("disabled", true);
                if (!permiteDistancia) $dist.find("input").prop("disabled", true);
                if (!permiteDescanso) $desc.find("input").prop("disabled", true);
                $fields.append($carga, $reps, $tempo, $dist, $desc);
                var $concluida = criarCampoExecucao("Concluída", "concluida", "checkbox", Number(s.concluida) === 1);
                $fields.append($concluida);
                $row.append($fields);
                var $btn = $("<button>").attr({ type: "button", "data-tr-registrar-serie": "1" }).addClass("btn btn-sm");
                $btn.text(Number(s.concluida) === 1 ? "Atualizar" : "Registrar");
                $btn.prop("disabled", !sessaoAtiva);
                $row.append($btn);
                $series.append($row);
            });

            // Linha para registro livre (sem séries planejadas ou nova série durante a sessão)
            var proximoNumero = series.reduce(function (max, s) {
                return Math.max(max, toInt(s.numero, 0));
            }, 0) + 1;
            var $livre = $("<div>").addClass("tr-exec-serie tr-exec-serie-livre");
            $livre.append($("<span>").addClass("tr-exec-serie-label").text("Nova série"));
            var $livreFields = $("<div>").addClass("tr-exec-fields");
            $livreFields.append(criarCampoExecucao("Nº", "numero", "number", proximoNumero));
            $livreFields.append(criarCampoExecucao("Tipo", "tipo", "select", "normal", [
                { valor: "aquecimento", texto: "Aquecimento" },
                { valor: "normal", texto: "Normal" },
                { valor: "ate_falha", texto: "Até a falha" },
                { valor: "drop_set", texto: "Drop set" },
            ]));
            var $lc = criarCampoExecucao("Carga (kg)", "carga", "number", "");
            var $lr = criarCampoExecucao("Repetições", "reps", "number", "");
            var $lt = criarCampoExecucao("Tempo (s)", "tempo", "number", "");
            var $ld = criarCampoExecucao("Distância (m)", "distancia", "number", "");
            var $lz = criarCampoExecucao("Descanso (s)", "descanso", "number", "");
            if (!permiteCarga) $lc.find("input").prop("disabled", true);
            if (!permiteReps) $lr.find("input").prop("disabled", true);
            if (!permiteTempo) $lt.find("input").prop("disabled", true);
            if (!permiteDistancia) $ld.find("input").prop("disabled", true);
            if (!permiteDescanso) $lz.find("input").prop("disabled", true);
            $livreFields.append($lc, $lr, $lt, $ld, $lz);
            $livreFields.append(criarCampoExecucao("Concluída", "concluida", "checkbox", true));
            $livre.append($livreFields);
            var $btnLivre = $("<button>").attr({ type: "button", "data-tr-registrar-serie": "1", "data-tr-serie-livre": "1" }).addClass("btn btn-sm");
            $btnLivre.text("Registrar");
            $btnLivre.prop("disabled", !sessaoAtiva);
            $livre.append($btnLivre);
            $series.append($livre);

            $card.append($series);
            $lista.append($card);
        });
    }

    function iniciarSessao() {
        var rotinaId = rotinaSelecionadaId();
        if (!rotinaId) {
            trNotify("Selecione uma rotina para iniciar a sessão.", "error");
            return;
        }
        postJson(endpointRotina, { acao: "iniciar_sessao", rotina_id: rotinaId })
            .done(function (dados) {
                if (!ativo) return;
                if (!dados || dados.ok !== true) {
                    trNotify((dados && dados.mensagem) || "Não foi possível iniciar a sessão.", "error");
                    return;
                }
                sessaoAtualId = String(dados.id || "");
                trNotify(dados.mensagem || "Sessão iniciada.");
                obterRotina(rotinaId);
            })
            .fail(function (xhr, status) {
                if (!ativo || status === "abort") return;
                trNotify(mensagemErro(xhr), "error");
            });
    }

    function finalizarSessao() {
        if (!sessaoAtualId) {
            trNotify("Nenhuma sessão em andamento.", "error");
            return;
        }
        postJson(endpointRotina, { acao: "finalizar_sessao", sessao_id: sessaoAtualId })
            .done(function (dados) {
                if (!ativo) return;
                if (!dados || dados.ok !== true) {
                    trNotify((dados && dados.mensagem) || "Não foi possível finalizar a sessão.", "error");
                    return;
                }
                trNotify(dados.mensagem || "Sessão finalizada.");
                sessaoAtualId = "";
                obterRotina(rotinaSelecionadaId());
            })
            .fail(function (xhr, status) {
                if (!ativo || status === "abort") return;
                trNotify(mensagemErro(xhr), "error");
            });
    }

    function registrarSerieExecucao($btn) {
        if (!sessaoAtualId) {
            trNotify("Inicie uma sessão antes de registrar séries.", "error");
            return;
        }
        var $row = $btn.closest(".tr-exec-serie");
        var $card = $btn.closest(".tr-exec-card");
        var sessaoExercicioId = String($card.attr("data-tr-sessao-exercicio-id") || "");
        if (!sessaoExercicioId) {
            trNotify("Inicie a sessão para identificar o exercício e registrar séries.", "error");
            return;
        }
        var serieId = String($row.attr("data-tr-serie-id") || "");
        var numero = String($row.find('[data-tr-exec-numero]').val() || $row.attr("data-tr-serie-numero") || "1");
        var payload = {
            acao: "registrar_serie",
            sessao_exercicio_id: sessaoExercicioId,
            numero: numero,
            tipo: String($row.find('[data-tr-exec-tipo]').val() || "normal"),
            carga: String($row.find('[data-tr-exec-carga]').val() || ""),
            repeticoes: String($row.find('[data-tr-exec-reps]').val() || ""),
            tempo_segundos: String($row.find('[data-tr-exec-tempo]').val() || ""),
            distancia_m: String($row.find('[data-tr-exec-distancia]').val() || ""),
            descanso_segundos: String($row.find('[data-tr-exec-descanso]').val() || ""),
            concluida: $row.find('[data-tr-exec-concluida]').is(":checked") ? "1" : "0",
        };
        if (serieId) payload.id = serieId;
        postJson(endpointRotina, payload)
            .done(function (dados) {
                if (!ativo) return;
                if (!dados || dados.ok !== true) {
                    trNotify((dados && dados.mensagem) || "Não foi possível registrar a série.", "error");
                    return;
                }
                trNotify(dados.mensagem || "Série registrada.");
                obterRotina(rotinaSelecionadaId());
            })
            .fail(function (xhr, status) {
                if (!ativo || status === "abort") return;
                trNotify(mensagemErro(xhr), "error");
            });
    }
    /* ---------- Prévia muscular (somente leitura) ---------- */
    function initBodyMapPreview() {
        if (!$root) return;
        var container = $root.find("[data-tr-body-map]").get(0);
        if (!container) return;
        if (bodyMap) {
            try { bodyMap.destroy(); } catch (e) { /* noop */ }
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
            aviso.textContent = "Mapa muscular indisponível no momento.";
            container.appendChild(aviso);
            return;
        }
        bodyMap = window.TreinoBodyMap.create(container, {
            view: bodyMapView,
            readOnly: true,
        });
    }

    function atualizarPreviewMuscular(rotinaExercicioId) {
        if (!bodyMap) return;
        var state = {};
        if (!rotinaExercicioId || !rotinaAtual) {
            bodyMap.update(state);
            return;
        }
        var item = encontrarExercicioRotina(rotinaExercicioId);
        if (!item) {
            bodyMap.update(state);
            return;
        }
        var musculos = Array.isArray(item.musculos) ? item.musculos : [];
        // Fallback: busca no catálogo pelo exercicio_id
        if (!musculos.length && item.exercicio_id) {
            var cat = catalogo.find(function (c) { return String(c.id) === String(item.exercicio_id); });
            if (cat && Array.isArray(cat.musculos)) musculos = cat.musculos;
        }
        var temBack = false;
        var temFront = false;
        musculos.forEach(function (m) {
            var codigo = String(m.codigo || "");
            if (!codigo) return;
            var intensidade = toInt(m.intensidade, 0);
            if (intensidade < 0) intensidade = 0;
            if (intensidade > 10) intensidade = 10;
            state[codigo] = { intensidade: intensidade, selected: true };
            // Heurística simples para escolher vista.
            if (codigo.indexOf("back") !== -1 || codigo.indexOf("posterior") !== -1 || codigo.indexOf("glute") !== -1 || codigo.indexOf("hamstring") !== -1 || codigo.indexOf("lats") !== -1 || codigo.indexOf("traps") !== -1 || codigo.indexOf("calves") !== -1 || codigo.indexOf("erector") !== -1) {
                temBack = true;
            } else {
                temFront = true;
            }
        });
        if (temBack && !temFront) {
            bodyMapView = "back";
            bodyMap.setView("back");
        } else {
            bodyMapView = "front";
            bodyMap.setView("front");
        }
        bodyMap.update(state);
    }

    function preencherFormRotinaComExerciciosDisponiveis() {
        // Se o form tiver um container para checkboxes de exercícios, popula.
        var $form = $("#formRotina");
        if (!$form.length) return;
        var $container = $form.find("[data-tr-rotina-exercicios-opcoes]");
        if (!$container.length) return;
        if ($container.find('input[name="exercicios[]"]').length) return;
        $container.empty();
        catalogo.forEach(function (ex) {
            var id = String(ex.id);
            var $label = $("<label>").addClass("tr-opt-exercicio");
            $label.append($("<input>").attr({ type: "checkbox", name: "exercicios[]", value: id }));
            $label.append($("<span>").text(esc(ex.nome || "")));
            $container.append($label);
        });
    }

    /* ---------- Eventos / ciclo de vida ---------- */
    function bindEventos() {
        $root.on("click.treinamentos", "[data-tr-tab]", function (e) {
            e.preventDefault();
            var tab = String($(this).attr("data-tr-tab") || "");
            ativarTab(tab);
            if (tab === "historico") {
                carregarHistorico();
            }
        });
        $root.on("click.treinamentos", "[data-tr-historico-detalhes]", function (e) {
            e.preventDefault();
            var id = String($(this).attr("data-tr-historico-detalhes") || $(this).closest("[data-tr-historico-id]").attr("data-tr-historico-id") || "");
            if (id) abrirDetalhesTreino(id);
        });

        $root.on("click.treinamentos", "[data-tr-rotina-selecionar]", function (e) {
            e.preventDefault();
            var id = String($(this).attr("data-id") || $(this).closest("[data-tr-rotina]").attr("data-tr-rotina") || "");
            if (id) selecionarRotina(id);
        });

        $root.on("change.treinamentos", "select[data-tr-rotina]", function () {
            var id = String($(this).val() || "");
            if (id) selecionarRotina(id);
        });

        $root.on("click.treinamentos", "[data-tr-nova-rotina]", function (e) {
            e.preventDefault();
            preencherFormRotinaComExerciciosDisponiveis();
            abrirModalRotina(null);
        });

        $root.on("click.treinamentos", "[data-tr-editar-rotina]", function (e) {
            e.preventDefault();
            var id = String($(this).attr("data-id") || $(this).closest("[data-tr-rotina]").attr("data-tr-rotina") || rotinaSelecionadaId());
            if (!id) { trNotify("Selecione uma rotina para editar.", "error"); return; }
            var r = rotinas.find(function (x) { return String(x.id) === String(id); }) || null;
            // carrega detalhes para preencher exercícios selecionados
            getJson(endpointRotina, { acao: "obter", id: id })
                .done(function (dados) {
                    if (!ativo) return;
                    var rotina = (dados && dados.ok && dados.rotina) ? dados.rotina : r || {};
                    if (dados && dados.ok) rotina.exercicios = Array.isArray(dados.exercicios) ? dados.exercicios : [];
                    preencherFormRotinaComExerciciosDisponiveis();
                    abrirModalRotina(rotina);
                })
                .fail(function () {
                    preencherFormRotinaComExerciciosDisponiveis();
                    abrirModalRotina(r);
                });
        });

        $root.on("click.treinamentos", "[data-tr-excluir-rotina]", function (e) {
            e.preventDefault();
            var id = String($(this).attr("data-id") || $(this).closest("[data-tr-rotina]").attr("data-tr-rotina") || rotinaSelecionadaId());
            excluirRotina(id);
        });

        // Montar treino (nova tela com exercícios da rotina)
        $root.on("click.treinamentos", "[data-tr-montar-treino]", function (e) {
            e.preventDefault();
            var id = String($(this).attr("data-id") || $(this).closest("[data-tr-rotina]").attr("data-tr-rotina") || "");
            if (id) abrirWorkspaceRotina(id);
        });

        // Executar rotina (nova tela de roteiro/execução)
        $root.on("click.treinamentos", "[data-tr-executar-rotina]", function (e) {
            e.preventDefault();
            var id = String($(this).attr("data-id") || $(this).closest("[data-tr-rotina]").attr("data-tr-rotina") || "");
            if (id) abrirExecucaoRotina(id);
        });
        $root.on("click.treinamentos", "[data-tr-voltar-execucao]", function (e) {
            e.preventDefault();
            voltarListaDaExecucao();
        });
        $root.on("click.treinamentos", "[data-tr-finalizar-treino]", function (e) {
            e.preventDefault();
            finalizarTreinoExecucao();
        });
        $root.on("click.treinamentos", "[data-tr-adicionar-serie-execucao]", function (e) {
            e.preventDefault();
            var $btn = $(this);
            if ($btn.prop("disabled")) return;
            var seId = String($btn.attr("data-tr-sessao-exercicio-id") || $btn.closest("[data-tr-sessao-exercicio-id]").attr("data-tr-sessao-exercicio-id") || "");
            var exId = String($btn.attr("data-tr-exercicio-id") || $btn.closest("[data-tr-exercicio-id]").attr("data-tr-exercicio-id") || "");
            if (seId) adicionarSerieExecucao(seId, exId, $btn);
        });
        $root.on("click.treinamentos", "[data-tr-remover-serie-execucao]", function (e) {
            e.preventDefault();
            var $btn = $(this);
            if ($btn.prop("disabled")) return;
            var $row = $btn.closest("[data-tr-serie-id]");
            excluirSerieExecucao($row, $btn);
        });
        $root.on("click.treinamentos", "[data-tr-confirmar-serie]", function (e) {
            e.preventDefault();
            var $btn = $(this);
            if ($btn.prop("disabled")) return;
            var $row = $btn.closest("[data-tr-serie-id]");
            confirmarSerieExecucao($row, $btn);
        });
        $root.on("click.treinamentos", "[data-tr-reabrir-serie]", function (e) {
            e.preventDefault();
            var $btn = $(this);
            if ($btn.prop("disabled")) return;
            var $row = $btn.closest("[data-tr-serie-id]");
            reabrirSerieExecucao($row, $btn);
        });
        $(document).on("click.treinamentos", "[data-tr-encerrar-descanso]", function (e) {
            e.preventDefault();
            encerrarDescansoExecucao(true);
        });
        $root.on("click.treinamentos", "[data-tr-voltar-rotinas]", function (e) {
            e.preventDefault();
            voltarParaListaRotinas();
        });
        $root.on("click.treinamentos", "[data-tr-inserir-exercicio-rotina]", function (e) {
            e.preventDefault();
            abrirPickerExercicio(rotinaWorkspaceId(), "adicionar", "");
        });
        $root.on("click.treinamentos", "[data-tr-substituir-exercicio]", function (e) {
            e.preventDefault();
            var vinculoId = String($(this).attr("data-tr-substituir-exercicio") || $(this).closest("[data-tr-rotina-exercicio-id]").attr("data-tr-rotina-exercicio-id") || "");
            abrirPickerExercicio(rotinaWorkspaceId(), "substituir", vinculoId);
        });
        $root.on("click.treinamentos", "[data-tr-detalhes-exercicio]", function (e) {
            e.preventDefault();
            var $btn = $(this);
            var exDados = $btn.data("exercicio");
            if (!exDados || typeof exDados !== "object") {
                var exId = String($btn.data("exercicioId") || $btn.closest("[data-tr-exercicio-id]").attr("data-tr-exercicio-id") || "");
                exDados = dadosExercicioParaMapa(exId);
            }
            abrirMapaExercicio(exDados || {});
        });
        $root.on("click.treinamentos", "[data-tr-substituir-exercicio-execucao]", function (e) {
            e.preventDefault();
            var $btn = $(this);
            var exId = String($btn.data("exercicioId") || $btn.closest("[data-tr-exercicio-id]").attr("data-tr-exercicio-id") || "");
            var seId = String($btn.closest("[data-tr-sessao-exercicio-id]").attr("data-tr-sessao-exercicio-id") || "");
            if (!exId || !seId) return;
            var rotEx = exercicioRotinaPorId(exId);
            var vinculoId = rotEx ? String(rotEx.id || rotEx.rotina_exercicio_id || "") : "";
            abrirPickerExercicio(rotinaWorkspaceId(), "substituir", vinculoId, {
                contexto: "execucao",
                sessaoExercicioId: seId,
            });
        });

        // Picker de exercícios (modal fora do $root: #modalRoot)
        $(document).on("input.treinamentos", "[data-tr-picker-busca]", function () {
            window.clearTimeout(pickerState.buscaTimer);
            pickerState.buscaTimer = window.setTimeout(function () {
                if (ativo) carregarCatalogoPicker();
            }, 300);
        });
        $(document).on("change.treinamentos", "[data-tr-picker-filtro-grupo], [data-tr-picker-filtro-equipamento]", function () {
            if (ativo) carregarCatalogoPicker();
        });
        $(document).on("click.treinamentos", "[data-tr-picker-inserir]", function (e) {
            e.preventDefault();
            var $btn = $(this);
            if ($btn.prop("disabled")) return;
            var id = String($btn.attr("data-tr-picker-inserir") || "");
            if (!id) return;
            if (pickerState.modo === "substituir") {
                substituirExercicioPicker(id, $btn);
            } else {
                adicionarExercicioPicker(id, $btn);
            }
        });
        $(document).on("click.treinamentos", "[data-tr-picker-concluir]", function (e) {
            e.preventDefault();
            var rid = pickerState.rotinaId;
            app.closeModal("#modalAdicionarExercicioRotina");
            if (rid) {
                carregarRotinas();
                obterRotina(rid);
            }
        });

        // Catálogo filtros
        $root.on("change.treinamentos", "[data-tr-filtro-grupo], [data-tr-filtro-equipamento]", function () {
            carregarCatalogo();
        });
        $root.on("input.treinamentos", "[data-tr-busca]", function () {
            window.clearTimeout($root.data("trBuscaTimer"));
            var t = window.setTimeout(function () { if (ativo) carregarCatalogo(); }, 300);
            $root.data("trBuscaTimer", t);
        });

        $root.on("click.treinamentos", "[data-tr-adicionar-exercicio]", function (e) {
            e.preventDefault();
            var id = String($(this).attr("data-tr-adicionar-exercicio") || $(this).closest("[data-tr-catalogo-id]").attr("data-tr-catalogo-id") || "");
            if (id) adicionarExercicioARotina(id);
        });

        // Séries planejadas
        $root.on("click.treinamentos", "[data-tr-adicionar-serie]", function (e) {
            e.preventDefault();
            var rotinaExercicioId = String($(this).attr("data-tr-adicionar-serie") || $(this).closest("[data-tr-rotina-exercicio-id]").attr("data-tr-rotina-exercicio-id") || "");
            abrirModalSerie(rotinaExercicioId, null);
        });
        $root.on("click.treinamentos", "[data-tr-editar-serie]", function (e) {
            e.preventDefault();
            var serieId = String($(this).attr("data-tr-editar-serie") || "");
            var rotinaExercicioId = String($(this).attr("data-tr-rotina-exercicio-id") || $(this).closest("[data-tr-rotina-exercicio-id]").attr("data-tr-rotina-exercicio-id") || "");
            var item = encontrarExercicioRotina(rotinaExercicioId);
            var serie = null;
            if (item && Array.isArray(item.series)) {
                serie = item.series.find(function (s) { return String(s.id) === serieId; }) || null;
            }
            abrirModalSerie(rotinaExercicioId, serie);
        });
        $root.on("click.treinamentos", "[data-tr-remover-serie]", function (e) {
            e.preventDefault();
            var serieId = String($(this).attr("data-tr-remover-serie") || $(this).closest("[data-tr-serie-id]").attr("data-tr-serie-id") || "");
            var rotinaExercicioId = String($(this).attr("data-tr-rotina-exercicio-id") || $(this).closest("[data-tr-rotina-exercicio-id]").attr("data-tr-rotina-exercicio-id") || "");
            if (!serieId) { trNotify("Série não identificada.", "error"); return; }
            trConfirm("Remover série", "Remover esta série planejada?", { confirmButtonText: "Remover" }).then(function (ok) {
                if (!ok || !ativo) return;
                postJson(endpointRotina, { acao: "excluir_serie", id: serieId, rotina_exercicio_id: rotinaExercicioId })
                    .done(function (dados) {
                        if (!ativo) return;
                        if (!dados || dados.ok !== true) {
                            trNotify((dados && dados.mensagem) || "Não foi possível remover a série.", "error");
                            return;
                        }
                        trNotify(dados.mensagem || "Série removida.");
                        obterRotina(rotinaSelecionadaId());
                    })
                    .fail(function (xhr, status) {
                        if (!ativo || status === "abort") return;
                        trNotify(mensagemErro(xhr), "error");
                    });
            });
        });
        // Séries inline (workspace): adicionar, alterar tipo, editar campos
        $root.on("click.treinamentos", "[data-tr-adicionar-serie-inline]", function (e) {
            e.preventDefault();
            var rid = String($(this).attr("data-tr-adicionar-serie-inline") || $(this).closest("[data-tr-rotina-exercicio-id]").attr("data-tr-rotina-exercicio-id") || "");
            if (rid) adicionarSerieInline(rid, $(this));
        });
        $root.on("click.treinamentos", "[data-tr-serie-tipo-toggle]", function (e) {
            e.preventDefault();
            e.stopPropagation();
            var $btn = $(this);
            var $wrap = $btn.closest(".tr-serie-tipo-wrap");
            var estavaAberto = $wrap.hasClass("is-open");
            fecharMenusTipoSerie();
            if (estavaAberto) return;
            $wrap.addClass("is-open");
            $btn.attr("aria-expanded", "true");
            $wrap.find(".tr-serie-tipo-menu").prop("hidden", false);
        });
        $root.on("click.treinamentos", "[data-tr-serie-tipo-opcao]", function (e) {
            e.preventDefault();
            e.stopPropagation();
            var $opt = $(this);
            var tipo = String($opt.attr("data-tr-serie-tipo-opcao") || "normal");
            var $menu = $opt.closest(".tr-serie-tipo-menu");
            var $wrap = $menu.closest(".tr-serie-tipo-wrap");
            var $row = $opt.closest("[data-tr-serie-id]");
            var info = serieTipoInfo(tipo);

            $menu.find("[data-tr-serie-tipo-opcao]").each(function () {
                var outro = String($(this).attr("data-tr-serie-tipo-opcao") || "");
                $(this).attr("aria-checked", outro === tipo ? "true" : "false").toggleClass("is-active", outro === tipo);
            });
            var $btn = $wrap.find("[data-tr-serie-tipo-toggle]");
            $btn.find(".tr-serie-tipo-icon").attr("class", "fa " + info.icone + " tr-serie-tipo-icon");
            $btn.find(".tr-serie-tipo-label").text(info.label);
            $btn.attr({
                "aria-label": "Tipo da série " + String($row.attr("data-numero") || $row.attr("data-tr-serie-numero") || "") + ": " + info.label,
                title: "Tipo da série: " + info.label,
            });
            fecharMenusTipoSerie();
            $row.attr("data-tipo", tipo);
            salvarSerieInline($row);
        });
        $root.on("change.treinamentos", "[data-tr-serie-campo]", function () {
            var $row = $(this).closest("[data-tr-serie-id]");
            if ($row.length) salvarSerieInline($row);
        });
        $(document).on("click.treinamentos", function (e) {
            if (!$(e.target).closest(".tr-serie-tipo-wrap").length) {
                fecharMenusTipoSerie();
            }
        });

        $root.on("click.treinamentos", "[data-tr-remover-exercicio]", function (e) {
            e.preventDefault();
            var rotinaExercicioId = String($(this).attr("data-tr-remover-exercicio") || $(this).closest("[data-tr-rotina-exercicio-id]").attr("data-tr-rotina-exercicio-id") || "");
            if (!rotinaExercicioId) { trNotify("Exercício não identificado.", "error"); return; }
            trConfirm("Remover exercício", "Remover este exercício da rotina? As séries planejadas dele também serão removidas.", { confirmButtonText: "Remover" }).then(function (ok) {
                if (!ok || !ativo) return;
                postJson(endpointRotina, { acao: "remover_exercicio", id: rotinaExercicioId })
                    .done(function (dados) {
                        if (!ativo) return;
                        if (!dados || dados.ok !== true) {
                            trNotify((dados && dados.mensagem) || "Não foi possível remover o exercício.", "error");
                            return;
                        }
                        trNotify(dados.mensagem || "Exercício removido da rotina.");
                        obterRotina(rotinaSelecionadaId());
                        carregarRotinas();
                    })
                    .fail(function (xhr, status) {
                        if (!ativo || status === "abort") return;
                        trNotify(mensagemErro(xhr), "error");
                    });
            });
        });

        // Prévia muscular
        $root.on("click.treinamentos", "[data-tr-preview-exercicio]", function (e) {
            e.preventDefault();
            var rotinaExercicioId = String($(this).attr("data-tr-preview-exercicio") || $(this).closest("[data-tr-rotina-exercicio-id]").attr("data-tr-rotina-exercicio-id") || "");
            atualizarPreviewMuscular(rotinaExercicioId);
        });

        // Sessão
        $root.on("click.treinamentos", "[data-tr-iniciar-sessao]", function (e) {
            e.preventDefault();
            iniciarSessao();
        });
        $root.on("click.treinamentos", "[data-tr-finalizar-sessao]", function (e) {
            e.preventDefault();
            finalizarSessao();
        });
        $root.on("click.treinamentos", "[data-tr-registrar-serie]", function (e) {
            e.preventDefault();
            registrarSerieExecucao($(this));
        });

        // Forms em modal
        $(document).on("submit.treinamentos", "#formRotina", function (e) {
            e.preventDefault();
            salvarRotina();
        });
        $(document).on("submit.treinamentos", "#formSerie", function (e) {
            e.preventDefault();
            salvarSerie();
        });
    }

    app.register("minhas-rotinas", {
        init: function (root) {
            $root = $(root);
            ativo = true;
            csrf = String($root.attr("data-tr-csrf") || "");
            endpointRotina = app.baseUrl + "controle/treino_rotina.php";
            endpointCatalogo = app.baseUrl + "controle/treino_catalogo.php";
            pedidos = [];
            rotinas = [];
            rotinaAtual = null;
            catalogo = [];
            bodyMap = null;
            bodyMapView = "front";
            sessaoAtualId = "";
            rotinaSelecionada = "";

            pickerState = { rotinaId: "", modo: "adicionar", rotinaExercicioId: "", contexto: "rotina", sessaoExercicioId: "", exercicioIdsNaRotina: {}, catalogo: [], buscaTimer: null, req: null };
            execTimer = { interval: null, fimEm: 0, total: 0, serie: null, closeTimeout: null };
            execClock = { interval: null, inicioMs: 0 };
            historico = [];
            $root.find("[data-tr-rest-overlay]").appendTo("#modalRoot");
            bindEventos();
            ativarTab("rotinas");
            mostrarViewRotinasWorkspace("lista");
            initBodyMapPreview();

            var execAtivaSalva = lerExecucaoAtiva();
            carregarRotinas().always(function () {
                if (!ativo) return;
                if (execAtivaSalva) {
                    var existe = rotinas.some(function (r) { return String(r.id) === String(execAtivaSalva); });
                    if (existe) {
                        abrirExecucaoRotina(execAtivaSalva);
                    } else {
                        salvarExecucaoAtiva("");
                    }
                }
            });
            carregarCatalogo();
        },

        destroy: function () {
            ativo = false;
            window.clearTimeout($root && $root.data("trBuscaTimer"));
            window.clearTimeout(pickerState.buscaTimer);
            if (execTimer.interval) {
                window.clearInterval(execTimer.interval);
            }
            if (execTimer.closeTimeout) {
                window.clearTimeout(execTimer.closeTimeout);
            }
            if (execClock.interval) {
                window.clearInterval(execClock.interval);
            }
            destruirMapasExercicio();
            execTimer = { interval: null, fimEm: 0, total: 0, serie: null, closeTimeout: null };
            execClock = { interval: null, inicioMs: 0 };
            historico = [];
            $("[data-tr-rest-overlay]").remove();
            if (pickerState.req && pickerState.req.readyState !== 4) {
                try { pickerState.req.abort(); } catch (e) { /* noop */ }
            }
            pickerState = { rotinaId: "", modo: "adicionar", rotinaExercicioId: "", contexto: "rotina", sessaoExercicioId: "", exercicioIdsNaRotina: {}, catalogo: [], buscaTimer: null, req: null };
            abortarPedidos();

            if (bodyMap) {
                try { bodyMap.destroy(); } catch (e) { /* noop */ }
                bodyMap = null;
            }

            if ($root) {
                $root.off(".treinamentos");
            }
            $(document).off(".treinamentos");

            $root = null;
            csrf = "";
            endpointRotina = "";
            endpointCatalogo = "";
            rotinas = [];
            rotinaAtual = null;
            catalogo = [];
            sessaoAtualId = "";
            rotinaSelecionada = "";
        },
    });
})();
