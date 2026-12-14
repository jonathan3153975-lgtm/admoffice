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
            app.toast(mensagem, "error");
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

            var $actions = $("<div>").addClass("tr-routine-actions");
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
            $actions.append($btnEdit, $btnDel);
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
                    app.toast((dados && dados.mensagem) || "Não foi possível carregar a rotina.", "error");
                    return;
                }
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
                atualizarSelecaoRotinasUI();
                renderizarMontagem();
                renderizarExecucao();
            })
            .fail(function (xhr, status) {
                if (!ativo || status === "abort") return;
                app.toast(mensagemErro(xhr), "error");
            });
    }

    function abrirModalRotina(rotina) {
        var $form = $("#formRotina");
        if (!$form.length) return;
        $form[0].reset();
        preencherFormRotinaComExerciciosDisponiveis();
        $form.find('[name="id"]').val(rotina ? String(rotina.id) : "");
        $form.find('[name="nome"]').val(rotina ? esc(rotina.nome || "") : "");
        $form.find('[name="descricao"]').val(rotina ? esc(rotina.descricao || "") : "");
        // exercicios[]: se houver checkboxes no form, marca os da rotina
        var ids = {};
        if (rotina && Array.isArray(rotina.exercicios)) {
            rotina.exercicios.forEach(function (ex) {
                var exId = String(ex.exercicio_id || ex.id || "");
                if (exId) ids[exId] = true;
            });
        }
        $form.find('input[name="exercicios[]"]').each(function () {
            $(this).prop("checked", !!ids[String($(this).val())]);
        });
        app.openModal("#modalNovaRotina");
    }

    function salvarRotina() {
        var $form = $("#formRotina");
        if (!$form.length) return;
        var nome = String($form.find('[name="nome"]').val() || "").trim();
        if (!nome) {
            app.toast("Informe o nome da rotina.", "error");
            $form.find('[name="nome"]').focus();
            return;
        }
        var exerciciosIds = [];
        $form.find('input[name="exercicios[]"]:checked').each(function () { exerciciosIds.push(String($(this).val())); });
        var idAtual = String($form.find('[name="id"]').val() || "");
        var data = {
            id: idAtual,
            nome: nome,
            descricao: String($form.find('[name="descricao"]').val() || "").trim(),
            exercicios: exerciciosIds,
        };
        postJson(endpointRotina, $.extend({ acao: "salvar_rotina" }, data))
            .done(function (dados) {
                if (!ativo) return;
                if (!dados || dados.ok !== true) {
                    app.toast((dados && dados.mensagem) || "Não foi possível salvar a rotina.", "error");
                    return;
                }
                app.closeModal("#modalNovaRotina");
                app.toast(dados.mensagem || "Rotina salva.");
                var novoId = String(dados.id || idAtual || "");
                if (novoId) rotinaSelecionada = novoId;
                carregarRotinas().always(function () {
                    if (!ativo) return;
                    if (novoId) {
                        if (!idAtual) ativarTab("montagem");
                        atualizarSelecaoRotinasUI();
                        obterRotina(novoId);
                    } else {
                        obterRotina(rotinaSelecionadaId());
                    }
                });
            })
            .fail(function (xhr, status) {
                if (!ativo || status === "abort") return;
                app.toast(mensagemErro(xhr), "error");
            });
    }

    function excluirRotina(idEscolhido) {
        var id = String(idEscolhido || rotinaSelecionadaId());
        if (!id) {
            app.toast("Selecione uma rotina.", "error");
            return;
        }
        var nome = "";
        var r = rotinas.find(function (x) { return String(x.id) === String(id); });
        if (r) nome = r.nome || "";
        var ok = window.confirm('Excluir a rotina "' + esc(nome) + '"?');
        if (!ok) return;
        postJson(endpointRotina, { acao: "excluir_rotina", id: id })
            .done(function (dados) {
                if (!ativo) return;
                if (!dados || dados.ok !== true) {
                    app.toast((dados && dados.mensagem) || "Não foi possível excluir a rotina.", "error");
                    return;
                }
                app.toast(dados.mensagem || "Rotina excluída.");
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
                app.toast(mensagemErro(xhr), "error");
            });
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
            app.toast("Selecione uma rotina antes de adicionar exercícios.", "error");
            return;
        }
        postJson(endpointRotina, { acao: "adicionar_exercicio", rotina_id: rotinaId, exercicio_id: String(exercicioId) })
            .done(function (dados) {
                if (!ativo) return;
                if (!dados || dados.ok !== true) {
                    app.toast((dados && dados.mensagem) || "Não foi possível adicionar o exercício.", "error");
                    return;
                }
                app.toast(dados.mensagem || "Exercício adicionado à rotina.");
                obterRotina(rotinaId);
                carregarRotinas();
            })
            .fail(function (xhr, status) {
                if (!ativo || status === "abort") return;
                app.toast(mensagemErro(xhr), "error");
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
            app.toast("Exercício da rotina não identificado.", "error");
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
                    app.toast((dados && dados.mensagem) || "Não foi possível salvar a série.", "error");
                    return;
                }
                app.closeModal("#modalSerie");
                app.toast(dados.mensagem || "Série salva.");
                obterRotina(rotinaSelecionadaId());
            })
            .fail(function (xhr, status) {
                if (!ativo || status === "abort") return;
                app.toast(mensagemErro(xhr), "error");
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
            app.toast("Selecione uma rotina para iniciar a sessão.", "error");
            return;
        }
        postJson(endpointRotina, { acao: "iniciar_sessao", rotina_id: rotinaId })
            .done(function (dados) {
                if (!ativo) return;
                if (!dados || dados.ok !== true) {
                    app.toast((dados && dados.mensagem) || "Não foi possível iniciar a sessão.", "error");
                    return;
                }
                sessaoAtualId = String(dados.id || "");
                app.toast(dados.mensagem || "Sessão iniciada.");
                obterRotina(rotinaId);
            })
            .fail(function (xhr, status) {
                if (!ativo || status === "abort") return;
                app.toast(mensagemErro(xhr), "error");
            });
    }

    function finalizarSessao() {
        if (!sessaoAtualId) {
            app.toast("Nenhuma sessão em andamento.", "error");
            return;
        }
        postJson(endpointRotina, { acao: "finalizar_sessao", sessao_id: sessaoAtualId })
            .done(function (dados) {
                if (!ativo) return;
                if (!dados || dados.ok !== true) {
                    app.toast((dados && dados.mensagem) || "Não foi possível finalizar a sessão.", "error");
                    return;
                }
                app.toast(dados.mensagem || "Sessão finalizada.");
                sessaoAtualId = "";
                obterRotina(rotinaSelecionadaId());
            })
            .fail(function (xhr, status) {
                if (!ativo || status === "abort") return;
                app.toast(mensagemErro(xhr), "error");
            });
    }

    function registrarSerieExecucao($btn) {
        if (!sessaoAtualId) {
            app.toast("Inicie uma sessão antes de registrar séries.", "error");
            return;
        }
        var $row = $btn.closest(".tr-exec-serie");
        var $card = $btn.closest(".tr-exec-card");
        var sessaoExercicioId = String($card.attr("data-tr-sessao-exercicio-id") || "");
        if (!sessaoExercicioId) {
            app.toast("Inicie a sessão para identificar o exercício e registrar séries.", "error");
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
                    app.toast((dados && dados.mensagem) || "Não foi possível registrar a série.", "error");
                    return;
                }
                app.toast(dados.mensagem || "Série registrada.");
                obterRotina(rotinaSelecionadaId());
            })
            .fail(function (xhr, status) {
                if (!ativo || status === "abort") return;
                app.toast(mensagemErro(xhr), "error");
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
            ativarTab($(this).attr("data-tr-tab"));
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
            if (!id) { app.toast("Selecione uma rotina para editar.", "error"); return; }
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
            if (!serieId) { app.toast("Série não identificada.", "error"); return; }
            if (!window.confirm("Remover esta série planejada?")) return;
            postJson(endpointRotina, { acao: "excluir_serie", id: serieId, rotina_exercicio_id: rotinaExercicioId })
                .done(function (dados) {
                    if (!ativo) return;
                    if (!dados || dados.ok !== true) {
                        app.toast((dados && dados.mensagem) || "Não foi possível remover a série.", "error");
                        return;
                    }
                    app.toast(dados.mensagem || "Série removida.");
                    obterRotina(rotinaSelecionadaId());
                })
                .fail(function (xhr, status) {
                    if (!ativo || status === "abort") return;
                    app.toast(mensagemErro(xhr), "error");
                });
        });
        $root.on("click.treinamentos", "[data-tr-remover-exercicio]", function (e) {
            e.preventDefault();
            var rotinaExercicioId = String($(this).attr("data-tr-remover-exercicio") || $(this).closest("[data-tr-rotina-exercicio-id]").attr("data-tr-rotina-exercicio-id") || "");
            if (!rotinaExercicioId) { app.toast("Exercício não identificado.", "error"); return; }
            if (!window.confirm("Remover este exercício da rotina? As séries planejadas dele também serão removidas.")) return;
            postJson(endpointRotina, { acao: "remover_exercicio", id: rotinaExercicioId })
                .done(function (dados) {
                    if (!ativo) return;
                    if (!dados || dados.ok !== true) {
                        app.toast((dados && dados.mensagem) || "Não foi possível remover o exercício.", "error");
                        return;
                    }
                    app.toast(dados.mensagem || "Exercício removido da rotina.");
                    obterRotina(rotinaSelecionadaId());
                    carregarRotinas();
                })
                .fail(function (xhr, status) {
                    if (!ativo || status === "abort") return;
                    app.toast(mensagemErro(xhr), "error");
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

            bindEventos();
            ativarTab("rotinas");
            initBodyMapPreview();

            carregarRotinas();
            carregarCatalogo();
        },

        destroy: function () {
            ativo = false;
            window.clearTimeout($root && $root.data("trBuscaTimer"));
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
