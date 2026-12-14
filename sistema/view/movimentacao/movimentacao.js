(function () {
    "use strict";

    const app = window.AdminApp;

    if (!app) {
        return;
    }

    let $root = null;
    let $list = null;
    let $summary = null;
    let $summaryWrap = null;
    let $periodo = null;
    let $filtersWrap = null;
    let $tipo = null;
    let $statusFiltro = null;
    let $label = null;
    let $total = null;
    let $filters = null;
    let $table = null;

    let csrf = "";
    let endpoint = "";
    let requestAtual = null;
    let requisicaoToken = 0;
    let ativo = false;
    let salvandoOrdem = false;
    let pedidos = [];
    let toqueCard = null;
    let toqueMoveu = false;
    let scrollHandler = null;

    let resumoEl = null;
    let resumoBackdropEl = null;
    let resumoOrigem = null;
    let resumoBackdropOrigem = null;

    function urlEndpoint() {
        return endpoint;
    }

    function hoje() {
        const agora = new Date();
        const mes = String(agora.getMonth() + 1).padStart(2, "0");
        const dia = String(agora.getDate()).padStart(2, "0");
        return agora.getFullYear() + "-" + mes + "-" + dia;
    }

    function lerPeriodo(valor) {
        const match = String(valor || "").match(/^(\d{4})-(\d{2})/);
        let ano = match ? parseInt(match[1], 10) : new Date().getFullYear();
        let mes = match ? parseInt(match[2], 10) : new Date().getMonth() + 1;

        if (mes < 1 || mes > 12) {
            mes = new Date().getMonth() + 1;
        }
        if (ano < 2000 || ano > 2100) {
            ano = new Date().getFullYear();
        }

        return {
            mes: mes,
            ano: ano,
            valor: String(ano).padStart(4, "0") + "-" + String(mes).padStart(2, "0"),
        };
    }

    function periodoAtual() {
        return lerPeriodo($periodo ? $periodo.val() : "");
    }

    function deslocarPeriodo(delta) {
        if (!$periodo) return;
        const atual = periodoAtual();
        const data = new Date(atual.ano, atual.mes - 1 + delta, 1);
        const valor =
            String(data.getFullYear()).padStart(4, "0") +
            "-" +
            String(data.getMonth() + 1).padStart(2, "0");

        $periodo.val(valor).trigger("change");
    }

    function mensagemErro(xhr) {
        try {
            const dados = JSON.parse(xhr.responseText || "{}");
            if (dados && dados.mensagem) {
                return dados.mensagem;
            }
        } catch (erro) {
            /* Resposta sem JSON. */
        }
        if (xhr && xhr.status === 0) {
            return "Falha de conexão com o servidor.";
        }
        return "Não foi possível concluir a solicitação.";
    }

    function definirLoading(estado) {
        if ($list) {
            $list.toggleClass("is-loading", estado);
        }
        if ($root) {
            $root.toggleClass("is-loading", estado);
        }
    }

    function atualizarRecorrenciasUI(dados) {
        const total = Number((dados && dados.recorrencias_count) || 0);
        const html = (dados && dados.html && dados.html.recorrencias) || "";

        $("#modalRecorrencias [data-mov-rec-modal]").html(html);

        if (dados && dados.filtro && dados.filtro.rotulo) {
            $("#modalRecorrencias [data-mov-rec-periodo]").text(dados.filtro.rotulo);
        }

        $("[data-mov-rec-badge]").text(String(total));
        $("[data-mov-rec-open]").toggleClass("is-hidden", total <= 0);
    }

    function atualizarParcelamentosUI(dados) {
        const total = Number((dados && dados.parcelamentos_count) || 0);
        const html = (dados && dados.html && dados.html.parcelamentos) || "";

        $("#modalParcelamentosMov [data-mov-parc-modal]").html(html);

        if (dados && dados.filtro && dados.filtro.rotulo) {
            $("#modalParcelamentosMov [data-mov-parc-periodo]").text(dados.filtro.rotulo);
        }

        $("[data-mov-parc-badge]").text(String(total));
        $("[data-mov-parc-open]").toggleClass("is-hidden", total <= 0);
    }

    function atualizarDetalhesSaidaUI(dados) {
        const html = (dados && dados.html && dados.html.saida_detalhes) || "";
        const $container = $("#modalDetalhesSaida [data-mov-saida-detalhes]");

        if ($container.length && html) {
            $container.html(html);
        }

        if (dados && dados.filtro && dados.filtro.rotulo) {
            $("#modalDetalhesSaida [data-mov-detalhes-periodo]").text(dados.filtro.rotulo);
        }
    }

    function atualizarInterface(dados) {
        if (!ativo || !$summary || !$list) {
            return;
        }
        if (!dados || dados.ok !== true) {
            throw new Error("Resposta inválida do servidor.");
        }

        // Evita overlay órfão no body quando a lista é substituída via AJAX.
        fecharMenus();

        $summary.html(dados.html.resumo);
        $list.html(dados.html.lista);

        if ($table) {
            $table.html(dados.html.tabela || "");
        }

        atualizarRecorrenciasUI(dados);
        atualizarParcelamentosUI(dados);
        atualizarDetalhesSaidaUI(dados);

        if ($periodo && dados.filtro) {
            $periodo.val(
                String(dados.filtro.ano).padStart(4, "0") +
                    "-" +
                    String(dados.filtro.mes).padStart(2, "0")
            );
        }
        if ($tipo && dados.filtro.tipo) {
            $tipo.val(String(dados.filtro.tipo));
        }
        if ($statusFiltro && dados.filtro.status) {
            $statusFiltro.val(String(dados.filtro.status));
        }
        if ($label) {
            $label.text(dados.filtro.rotulo);
        }
        if ($total) {
            $total.text(dados.total_label);
        }

        const $meta = $root.find("[data-mov-summary-meta]");
        if ($meta.length && dados.filtro && dados.filtro.rotulo) {
            $meta.text(dados.filtro.rotulo);
        }

        if ($.fn.sortable && $list.data("ui-sortable")) {
            $list.sortable("refresh");
        }
    }

    function carregar(opcoes) {
        const config = opcoes || {};
        const token = ++requisicaoToken;

        if (requestAtual && requestAtual.readyState !== 4) {
            requestAtual.abort();
        }

        definirLoading(true);

        const periodo = periodoAtual();

        requestAtual = $.ajax({
            url: urlEndpoint(),
            method: "GET",
            dataType: "json",
            cache: false,
            data: {
                acao: "listar",
                mes: periodo.mes,
                ano: periodo.ano,
                tipo: $tipo ? $tipo.val() : "todos",
                status: $statusFiltro ? $statusFiltro.val() : "todos",
            },
        })
            .done(function (dados) {
                if (!ativo || token !== requisicaoToken) {
                    return;
                }
                atualizarInterface(dados);
                if (config.toast) {
                    app.toast(config.toast);
                }
            })
            .fail(function (xhr, status) {
                if (!ativo || status === "abort" || token !== requisicaoToken) {
                    return;
                }
                app.toast(mensagemErro(xhr), "error");
            })
            .always(function () {
                if (token === requisicaoToken) {
                    definirLoading(false);
                    requestAtual = null;
                }
            });
    }

    function enviar(acao, dados) {
        const periodo = periodoAtual();

        const requisicao = $.ajax({
            url: urlEndpoint(),
            method: "POST",
            dataType: "json",
            cache: false,
            headers: {
                "X-CSRF-Token": csrf,
            },
            data: $.extend(
                {
                    acao: acao,
                    mes: periodo.mes,
                    ano: periodo.ano,
                    filtro_tipo: $tipo ? $tipo.val() : "todos",
                    filtro_status: $statusFiltro ? $statusFiltro.val() : "todos",
                },
                dados || {}
            ),
        });

        pedidos.push(requisicao);
        requisicao.always(function () {
            pedidos = pedidos.filter(function (item) {
                return item !== requisicao;
            });
        });

        return requisicao;
    }

    function salvarOrdem(focarId) {
        if (!ativo || salvandoOrdem) {
            return;
        }

        const ids = $list
            .find("[data-mov-item]")
            .map(function () {
                return String($(this).attr("data-mov-id") || "");
            })
            .get();

        if (!ids.length) {
            return;
        }

        salvandoOrdem = true;

        enviar("ordenar", { ids: JSON.stringify(ids) })
            .done(function (dados) {
                if (!ativo) {
                    return;
                }
                atualizarInterface(dados);
                if (focarId) {
                    $list
                        .find('[data-mov-item][data-mov-id="' + focarId + '"] [data-mov-drag]')
                        .trigger("focus");
                }
            })
            .fail(function (xhr, status) {
                if (!ativo || status === "abort") {
                    return;
                }
                app.toast(mensagemErro(xhr), "error");
                carregar();
            })
            .always(function () {
                salvandoOrdem = false;
            });
    }

    function iniciarOrdenacao() {
        if (!$.fn.sortable) {
            console.warn("[movimentacao] jQuery UI Sortable indisponível.");
            return;
        }

        $list.sortable({
            items: "[data-mov-item]",
            handle: "[data-mov-drag]",
            axis: "y",
            tolerance: "pointer",
            distance: 4,
            placeholder: "mov-sortable-placeholder",
            forcePlaceholderSize: true,
            start: function (event, ui) {
                fecharMenus();
                ui.item.addClass("is-dragging");
            },
            stop: function (event, ui) {
                ui.item.removeClass("is-dragging");
                salvarOrdem(String(ui.item.attr("data-mov-id") || ""));
            },
        });
    }

    /* ---------- Formulário / Modal ---------- */
    function getForm() {
        return document.getElementById("formNovoMovimento");
    }

    function setSegmentedValue(name, value) {
        const form = getForm();
        if (!form) return;
        const input = form.querySelector('input[name="' + name + '"][value="' + value + '"]');
        if (input) {
            input.checked = true;
        }
        syncSegmented(name);
    }

    function syncSegmented(name) {
        const form = getForm();
        if (!form) return;
        const checked = form.querySelector('input[name="' + name + '"]:checked');
        const container = form.querySelector('[data-mov-segmented="' + name + '"]');
        if (container) {
            container.setAttribute("data-value", checked ? checked.value : "");
        }
    }

    function formatarValorMask(raw) {
        const digitos = String(raw || "").replace(/\D/g, "");
        if (!digitos) return "";
        const numero = (parseInt(digitos, 10) / 100).toFixed(2);
        const partes = numero.split(".");
        partes[0] = partes[0].replace(/\B(?=(\d{3})+(?!\d))/g, ".");
        return partes[0] + "," + partes[1];
    }

    function valorParaNumero(raw) {
        const txt = String(raw || "").trim();
        if (!txt) return 0;
        const normalizado = txt.replace(/\./g, "").replace(",", ".");
        const n = parseFloat(normalizado);
        return isNaN(n) ? 0 : n;
    }

    function setValorInput(valor) {
        const form = getForm();
        if (!form) return;
        const input = form.querySelector("#movValor");
        if (!input) return;
        if (valor === "" || valor === null || valor === undefined) {
            input.value = "";
            return;
        }
        // valor pode vir como "1234.56" ou number
        const num = typeof valor === "number" ? valor : parseFloat(String(valor));
        if (isNaN(num)) {
            input.value = "";
            return;
        }
        const centavos = Math.round(Math.abs(num) * 100).toString();
        input.value = formatarValorMask(centavos);
    }

    function categoriasPorTipo(tipo) {
        const dados = window.__MOV_CATEGORIAS__ || {};
        if (tipo === "saida") return dados.saida || [];
        return dados.entrada || [];
    }

    function preencherCategorias(tipo, categoriaSelecionada, subSelecionada) {
        const form = getForm();
        if (!form) return;
        const $cat = $(form).find("[data-mov-categoria]");
        const $sub = $(form).find("[data-mov-subcategoria]");
        const lista = categoriasPorTipo(tipo);
        const catAtual = categoriaSelecionada ? String(categoriaSelecionada) : "";

        $cat.empty().append($('<option value="">Sem categoria</option>'));
        lista.forEach(function (c) {
            const $opt = $("<option>")
                .val(String(c.id))
                .text(c.nome)
                .attr("data-tipo", c.tipo || "ambos");
            $cat.append($opt);
        });

        if (catAtual && $cat.find('option[value="' + catAtual + '"]').length) {
            $cat.val(catAtual);
        } else {
            $cat.val("");
        }

        preencherSubcategorias(tipo, $cat.val(), subSelecionada);
    }

    function preencherSubcategorias(tipo, categoriaId, subSelecionada) {
        const form = getForm();
        if (!form) return;
        const $sub = $(form).find("[data-mov-subcategoria]");
        const lista = categoriasPorTipo(tipo);
        const catId = String(categoriaId || "");
        const cat = lista.find(function (c) { return String(c.id) === catId; });
        const subs = cat && Array.isArray(cat.subcategorias) ? cat.subcategorias : [];

        $sub.empty();
        if (!catId) {
            $sub.append($('<option value="">Selecione uma categoria</option>'));
            $sub.prop("disabled", true);
            return;
        }

        $sub.append($('<option value="">Sem subcategoria</option>'));
        subs.forEach(function (s) {
            $sub.append($("<option>").val(String(s.id)).text(s.nome));
        });
        $sub.prop("disabled", false);

        const subAtual = subSelecionada ? String(subSelecionada) : "";
        if (subAtual && $sub.find('option[value="' + subAtual + '"]').length) {
            $sub.val(subAtual);
        } else {
            $sub.val("");
        }
    }

    function resetFormNovo() {
        const form = getForm();
        if (!form) return;
        form.reset();
        $(form).find("#movId").val("");
        $(form).find("[data-mov-form-title]").text("Registrar movimentação");
        $(form).find("[data-mov-submit-label]").text("Registrar");

        const campoData = form.querySelector('[name="data"]');
        if (campoData) campoData.value = hoje();

        setSegmentedValue("tipo", "entrada");
        setSegmentedValue("status", "pendente");
        setValorInput("");
        preencherCategorias("entrada", "", "");

        const $rec = $(form).find("[data-mov-recorrente]");
        $rec.prop("checked", false).prop("disabled", false);
        $(form).find(".mov-rec-field").show();
        $(form).find("[data-mov-recorrencia-extra]").prop("hidden", true);
    }

    function abrirNovoMovimento() {
        resetFormNovo();
    }

    function formatarMoedaJs(valor) {
        const n = Number(valor) || 0;
        const partes = Math.abs(n).toFixed(2).split(".");
        partes[0] = partes[0].replace(/\B(?=(\d{3})+(?!\d))/g, ".");

        return (n < 0 ? "- " : "") + "R$ " + partes[0] + "," + partes[1];
    }

    function abrirConfirmacaoPagamento(id) {
        $.ajax({
            url: urlEndpoint(),
            method: "GET",
            dataType: "json",
            cache: false,
            data: { acao: "obter", id: id },
        })
            .done(function (dados) {
                if (!ativo) {
                    return;
                }

                if (!dados || dados.ok !== true || !dados.movimento) {
                    app.toast("Não foi possível carregar a movimentação.", "error");
                    return;
                }

                const movimento = dados.movimento;
                const valor = Number(movimento.valor) || 0;

                $("#confMovId").val(String(movimento.id));
                $("[data-conf-desc]").text(movimento.descricao || "");
                $("[data-conf-previsto]").text(formatarMoedaJs(valor));

                const campo = document.getElementById("confValorPago");
                if (campo) {
                    campo.value = formatarValorMask(String(Math.round(Math.abs(valor) * 100)));
                }

                app.openModal("#modalConfirmarPagamento");
            })
            .fail(function (xhr) {
                if (!ativo) {
                    return;
                }

                app.toast(mensagemErro(xhr), "error");
            });
    }

    function abrirEditarMovimento(id) {
        const form = getForm();
        if (!form) return;

        $.ajax({
            url: urlEndpoint(),
            method: "GET",
            dataType: "json",
            cache: false,
            data: { acao: "obter", id: id },
        })
            .done(function (dados) {
                if (!ativo) return;
                if (!dados || dados.ok !== true || !dados.movimento) {
                    app.toast("Não foi possível carregar a movimentação.", "error");
                    return;
                }
                const m = dados.movimento;
                if (String(m.status) !== "pendente") {
                    app.toast("Apenas movimentações pendentes podem ser editadas.", "error");
                    return;
                }

                form.reset();
                $(form).find("#movId").val(String(m.id));
                $(form).find("[data-mov-form-title]").text("Editar movimentação");
                $(form).find("[data-mov-submit-label]").text("Salvar alterações");
                $(form).find("#movDescricao").val(m.descricao || "");
                $(form).find("#movData").val(m.data_movimento || hoje());
                $(form).find("#movForma").val(m.forma_pagamento || "");
                $(form).find("#movObservacao").val(m.observacao || "");

                setSegmentedValue("tipo", m.tipo === "saida" ? "saida" : "entrada");
                setSegmentedValue("status", m.status === "concluido" ? "concluido" : "pendente");
                setValorInput(m.valor);
                preencherCategorias(m.tipo === "saida" ? "saida" : "entrada", m.categoria_id || "", m.subcategoria_id || "");

                // Recorrência só é definida no cadastro
                $(form).find("[data-mov-recorrente]").prop("checked", false);
                $(form).find("[data-mov-recorrencia-extra]").prop("hidden", true);
                $(form).find(".mov-rec-field").hide();

                app.openModal("#modalNovoMovimento");
            })
            .fail(function (xhr) {
                if (!ativo) return;
                app.toast(mensagemErro(xhr), "error");
            });
    }

    /* ---------- Menu de ações ----------
     * O overlay é movido para o <body> ao abrir. Motivo: `.module-view` recebe
     * `animation: rise ... both`, cujo transform residual cria um "containing block"
     * que quebra `position: fixed` (menu aparecia deslocado e backdrop não cobria a tela).
     */
    let menuAberto = null;
    let menuOrigem = null;
    let triggerAberto = null;

    function fecharMenus() {
        if (menuAberto) {
            const menu = menuAberto;
            menu.classList.remove("is-open");
            const sheet = menu.querySelector(".mov-menu-sheet");
            if (sheet) {
                if (sheet.__movCrescFinalizar) {
                    sheet.removeEventListener("transitionend", sheet.__movCrescFinalizar);
                    sheet.__movCrescFinalizar = null;
                }
                sheet.removeAttribute("style");
            }
            if (menuOrigem && menuOrigem.isConnected) {
                menuOrigem.appendChild(menu);
            } else {
                menu.remove();
            }
            menuAberto = null;
            menuOrigem = null;
        }

        if (triggerAberto) {
            triggerAberto.setAttribute("aria-expanded", "false");
            triggerAberto = null;
        }

        if ($root) {
            $root.find("[data-mov-menu-trigger][aria-expanded='true']").attr("aria-expanded", "false");
        }

        $("body").removeClass("mov-menu-open");
    }

    function posicionarMenuDesktop($trigger, $menu) {
        const sheet = $menu.find(".mov-menu-sheet").get(0);
        const trigger = $trigger.get(0);
        if (!sheet || !trigger) return;

        // Reset para medir tamanho real (sem transform/posição anterior)
        sheet.style.left = "-9999px";
        sheet.style.top = "0px";
        sheet.style.right = "auto";
        sheet.style.bottom = "auto";
        sheet.style.transform = "none";
        sheet.style.visibility = "hidden";
        sheet.style.display = "block";

        const trig = trigger.getBoundingClientRect();
        const sheetRect = sheet.getBoundingClientRect();
        const vw = window.innerWidth || document.documentElement.clientWidth;
        const vh = window.innerHeight || document.documentElement.clientHeight;
        const margem = 8;
        const gap = 8;
        const sheetW = sheetRect.width;
        const sheetH = sheetRect.height;

        // Horizontal: preferência lado ESQUERDO do botão; fallback direita
        let left = trig.left - gap - sheetW;
        if (left < margem) {
            left = trig.right + gap;
        }
        if (left + sheetW > vw - margem) {
            left = Math.max(margem, vw - margem - sheetW);
        }
        if (left < margem) left = margem;

        // Vertical: ancora pelo centro do botão (cresce em torno dele) usando transform.
        // Isso mantém "metade acima / metade abaixo" inclusive durante a animação de altura.
        const trigCenterY = trig.top + (trig.height / 2);
        const cabeCentralizado =
            (trigCenterY - sheetH / 2 >= margem) &&
            (trigCenterY + sheetH / 2 <= vh - margem);

        let top;
        let transform;

        if (cabeCentralizado) {
            top = trigCenterY;
            transform = "translateY(-50%)";
        } else if (trig.top - gap - sheetH >= margem) {
            // Sem espaço no formato centralizado: abre totalmente acima do botão
            top = trig.top - gap;
            transform = "translateY(-100%)";
        } else {
            // Fallback final: abaixo do botão
            top = Math.min(trig.bottom + gap, vh - margem);
            transform = "none";
        }

        sheet.style.left = Math.round(left) + "px";
        sheet.style.top = Math.round(top) + "px";
        sheet.style.right = "auto";
        sheet.style.bottom = "auto";
        sheet.style.transform = transform;
        sheet.style.visibility = "visible";
    }

    /* Animação de abertura: cresce de 0 até a altura necessária (usada no menu e nos totais). */
    function animarCrescimento(elemento, aindaAberto) {
        if (!elemento) return;

        if (elemento.__movCrescFinalizar) {
            elemento.removeEventListener("transitionend", elemento.__movCrescFinalizar);
            elemento.__movCrescFinalizar = null;
        }

        const alturaFinal = elemento.getBoundingClientRect().height;
        const reduzirMovimento = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

        if (reduzirMovimento || alturaFinal <= 0) {
            elemento.style.height = "";
            elemento.style.overflow = "";
            return;
        }

        elemento.style.overflow = "hidden";
        elemento.style.height = "0px";
        void elemento.offsetHeight; // força reflow antes de animar

        window.requestAnimationFrame(function () {
            if (aindaAberto && !aindaAberto()) {
                elemento.style.height = "";
                elemento.style.overflow = "";
                return;
            }
            elemento.style.height = Math.round(alturaFinal) + "px";
        });

        const finalizar = function (event) {
            if (event && event.target !== elemento) return;
            if (event && event.propertyName && event.propertyName !== "height") return;
            elemento.style.height = "";
            elemento.style.overflow = "";
            elemento.removeEventListener("transitionend", finalizar);
            elemento.__movCrescFinalizar = null;
        };

        elemento.__movCrescFinalizar = finalizar;
        elemento.addEventListener("transitionend", finalizar);
    }

    function abrirMenu($card) {
        if (!$card || !$card.length) return;
        fecharMenus();
        const $menu = $card.find("[data-mov-menu]").first();
        const $trigger = $card.find("[data-mov-menu-trigger]").first();
        if (!$menu.length || !$trigger.length) return;

        const menu = $menu.get(0);

        // Move o overlay para o body para escapar do containing block do módulo.
        menuOrigem = menu.parentNode;
        document.body.appendChild(menu);
        menuAberto = menu;
        triggerAberto = $trigger.get(0);

        $menu.addClass("is-open");
        $trigger.attr("aria-expanded", "true");
        $("body").addClass("mov-menu-open");

        if (window.matchMedia("(min-width: 761px)").matches) {
            posicionarMenuDesktop($trigger, $menu);
        } else {
            // Garante que estilos inline de uma abertura desktop não "vazem" no mobile.
            const sheet = menu.querySelector(".mov-menu-sheet");
            if (sheet) {
                sheet.removeAttribute("style");
            }
        }

        // Totais não podem ficar abertos junto com o menu de ações.
        fecharResumo();

        const sheetEl = menu.querySelector(".mov-menu-sheet");
        animarCrescimento(sheetEl, function () {
            return menu.classList.contains("is-open");
        });
    }

    /* ---------- Totais do período (bottom sheet no mobile) ---------- */
    let resumoAberto = false;

    function isMobileView() {
        return window.matchMedia("(max-width: 760px)").matches;
    }

    function restaurarResumoNoModulo() {
        // Devolve o sheet e o backdrop ao módulo (evita overlay órfão no body).
        if (resumoEl && resumoOrigem && resumoOrigem.isConnected) {
            resumoOrigem.appendChild(resumoEl);
        }
        if (resumoBackdropEl && resumoBackdropOrigem && resumoBackdropOrigem.isConnected) {
            resumoBackdropOrigem.appendChild(resumoBackdropEl);
        }
        if (resumoEl) {
            resumoEl.removeAttribute("style");
        }
    }

    function fecharResumo() {
        if (!$root || !resumoEl) return;

        if (resumoEl.__movCrescFinalizar) {
            resumoEl.removeEventListener("transitionend", resumoEl.__movCrescFinalizar);
            resumoEl.__movCrescFinalizar = null;
        }

        $("body").removeClass("mov-summary-open");
        $root.find("[data-mov-summary-wrap]").removeClass("is-summary-open");
        if (isMobileView()) {
            $root.find("[data-mov-summary-toggle]").attr("aria-expanded", "false");
        }
        restaurarResumoNoModulo();
        resumoAberto = false;
    }

    function abrirResumo() {
        if (!$root || !resumoEl) return;
        const $wrap = $root.find("[data-mov-summary-wrap]");
        if (!$wrap.length) return;

        fecharMenus();

        // Move para o body: o `.module-view` tem transform residual (animação "rise"),
        // que quebraria `position: fixed` (mesmo motivo do menu de ações).
        resumoOrigem = resumoEl.parentNode;
        document.body.appendChild(resumoEl);
        if (resumoBackdropEl) {
            resumoBackdropOrigem = resumoBackdropEl.parentNode;
            document.body.appendChild(resumoBackdropEl);
        }

        $wrap.addClass("is-summary-open");
        $root.find("[data-mov-summary-toggle]").attr("aria-expanded", "true");
        $("body").addClass("mov-summary-open");
        resumoAberto = true;

        animarCrescimento(resumoEl, function () {
            return $("body").hasClass("mov-summary-open");
        });
    }

    function sincronizarResumoViewport() {
        if (!$root) return;
        const $wrap = $root.find("[data-mov-summary-wrap]");
        const $toggle = $root.find("[data-mov-summary-toggle]");
        if (!$wrap.length) return;

        if (isMobileView()) {
            $wrap.removeClass("is-collapsed");
            if (!resumoAberto) {
                $wrap.removeClass("is-summary-open");
                $toggle.attr("aria-expanded", "false");
            }
        } else {
            $wrap.removeClass("is-summary-open");
            $("body").removeClass("mov-summary-open");
            resumoAberto = false;
            restaurarResumoNoModulo();
            $toggle.attr("aria-expanded", String(!$wrap.hasClass("is-collapsed")));
        }
    }

    function sincronizarFiltrosViewport() {
        if (!$filters || !$filtersWrap) return;
        const $toggle = $root.find("[data-mov-filter-toggle]");

        if (isMobileView()) {
            $filtersWrap.removeClass("is-collapsed");
            $toggle.attr("aria-expanded", String($filters.hasClass("is-open")));
        } else {
            $filters.removeClass("is-open");
            $toggle.attr("aria-expanded", String(!$filtersWrap.hasClass("is-collapsed")));
        }
    }

    /* ---------- Animações de inclusão/exclusão de card ---------- */
    function reduzirMovimento() {
        return window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    }

    function gapDaLista() {
        if (!$list || !$list.length) return 0;
        const estilo = window.getComputedStyle($list.get(0));
        const gap = parseFloat(estilo.rowGap || estilo.gap || "0");
        return isNaN(gap) ? 0 : gap;
    }

    function animarParcelaIncluida($item, aoFinalizar) {
        const el = $item && $item.get(0);
        const finalizar = function () {
            if (aoFinalizar) {
                aoFinalizar();
            }
        };

        if (!el || reduzirMovimento()) {
            finalizar();
            return;
        }

        el.classList.add("is-incluida");

        const check = document.createElement("span");
        check.className = "mov-parc-check";
        check.setAttribute("aria-hidden", "true");
        check.innerHTML = '<i class="fa fa-check"></i><span>Incluído</span>';
        el.appendChild(check);

        window.setTimeout(function () {
            const altura = el.getBoundingClientRect().height;
            el.style.height = altura + "px";
            el.style.overflow = "hidden";
            void el.offsetHeight;

            el.style.height = "0px";
            el.style.opacity = "0";
            el.style.transform = "translateX(40px)";
            el.style.paddingTop = "0px";
            el.style.paddingBottom = "0px";
            el.style.borderTopWidth = "0px";

            window.setTimeout(finalizar, 340);
        }, 480);
    }

    function animarSaidaCard($card, aoFinalizar) {
        const el = $card && $card.get(0);
        const finalizar = function () {
            if (aoFinalizar) aoFinalizar();
        };

        if (!el || reduzirMovimento()) {
            if (el) el.remove();
            finalizar();
            return;
        }

        const altura = el.getBoundingClientRect().height;
        const gap = gapDaLista();

        el.classList.add("is-animando");
        el.style.height = altura + "px";
        el.style.overflow = "hidden";
        void el.offsetHeight;

        el.style.height = "0px";
        el.style.opacity = "0";
        el.style.transform = "translateX(56px)";
        el.style.paddingTop = "0px";
        el.style.paddingBottom = "0px";
        el.style.borderTopWidth = "0px";
        el.style.borderBottomWidth = "0px";
        el.style.marginBottom = gap ? (-gap) + "px" : "0px";

        let concluido = false;
        const fim = function (event) {
            if (event && event.target !== el) return;
            if (event && event.propertyName && event.propertyName !== "height") return;
            if (concluido) return;
            concluido = true;
            el.removeEventListener("transitionend", fim);
            finalizar();
        };
        el.addEventListener("transitionend", fim);
        window.setTimeout(fim, 480);
    }

    function animarEntradaCard($card) {
        const el = $card && $card.get(0);
        if (!el || reduzirMovimento()) return;

        const altura = el.getBoundingClientRect().height;
        if (altura <= 0) return;
        const gap = gapDaLista();

        el.classList.add("is-animando");
        el.style.height = "0px";
        el.style.overflow = "hidden";
        el.style.opacity = "0";
        el.style.transform = "translateX(56px)";
        el.style.paddingTop = "0px";
        el.style.paddingBottom = "0px";
        el.style.borderTopWidth = "0px";
        el.style.borderBottomWidth = "0px";
        el.style.marginBottom = gap ? (-gap) + "px" : "0px";
        void el.offsetHeight;

        window.requestAnimationFrame(function () {
            if (!el.isConnected) return;
            el.style.height = Math.round(altura) + "px";
            el.style.opacity = "1";
            el.style.transform = "translateX(0)";
            el.style.paddingTop = "";
            el.style.paddingBottom = "";
            el.style.borderTopWidth = "";
            el.style.borderBottomWidth = "";
            el.style.marginBottom = "";
        });

        let concluido = false;
        const fim = function (event) {
            if (event && event.target !== el) return;
            if (event && event.propertyName && event.propertyName !== "height") return;
            if (concluido) return;
            concluido = true;
            el.removeEventListener("transitionend", fim);
            el.classList.remove("is-animando");
            el.removeAttribute("style");
        };
        el.addEventListener("transitionend", fim);
        window.setTimeout(fim, 500);
    }

    /* ---------- Scroll: título esmaece até filtro tocar o topo ---------- */
    function atualizarFadeTitulo() {
        if (!$root || !$root.length) return;
        const head = $root.find("[data-mov-page-head]").get(0);
        if (!head) return;

        // Apenas no comportamento mobile (toolbar sticky abaixo da topbar)
        if (!isMobileView()) {
            head.style.removeProperty("--mov-title-opacity");
            return;
        }

        const topbar = document.querySelector(".topbar");
        const stickTop = topbar ? topbar.getBoundingClientRect().height : 0;

        // O título some exatamente quando o topo do filtro alcança a posição sticky.
        const headRect = head.getBoundingClientRect();
        const faixa = Math.max(1, headRect.height);
        let op = (headRect.bottom - stickTop) / faixa;
        if (op < 0) op = 0;
        if (op > 1) op = 1;
        head.style.setProperty("--mov-title-opacity", op.toFixed(3));
    }

    function bindScrollFade() {
        scrollHandler = function () {
            atualizarFadeTitulo();
        };
        window.addEventListener("scroll", scrollHandler, { passive: true });
        window.addEventListener("resize", scrollHandler);
        // Também observa scroll interno se houver
        document.addEventListener("scroll", scrollHandler, { passive: true, capture: true });
        atualizarFadeTitulo();
    }

    function unbindScrollFade() {
        if (!scrollHandler) return;
        window.removeEventListener("scroll", scrollHandler);
        window.removeEventListener("resize", scrollHandler);
        document.removeEventListener("scroll", scrollHandler, true);
        scrollHandler = null;
    }

    /* ---------- Registro do módulo ---------- */
    app.register("movimentacao", {
        init: function (root) {
            $root = $(root);
            $list = $root.find("[data-mov-list]");
            $summary = $root.find("[data-mov-summary]");
            $summaryWrap = $root.find("[data-mov-summary-wrap]");
            resumoEl = $summary.get(0);
            resumoBackdropEl = $root.find(".mov-summary-backdrop").get(0);
            resumoOrigem = resumoEl ? resumoEl.parentNode : null;
            resumoBackdropOrigem = resumoBackdropEl ? resumoBackdropEl.parentNode : null;
            $periodo = $root.find("[data-mov-periodo]");
            $filtersWrap = $root.find("[data-mov-filters-wrap]");
            $tipo = $root.find("[data-mov-filtro-tipo]");
            $statusFiltro = $root.find("[data-mov-filtro-status]");
            $label = $root.find("[data-mov-filter-label]");
            $total = $root.find("[data-mov-total]");
            $filters = $root.find("[data-mov-filters]");
            $table = $root.find("[data-mov-table]");
            csrf = String($root.attr("data-mov-csrf") || "");
            endpoint = app.baseUrl + "controle/movimento.php";
            ativo = true;
            salvandoOrdem = false;
            pedidos = [];

            $("body").addClass("module-movimentacao");

            // O modal de recorrências é renderizado junto ao módulo; move para o modalRoot
            // (overlay sempre no body, sem influência de transforms do módulo).
            const $modalRec = $root.find("#modalRecorrencias");
            if ($modalRec.length) {
                $("#modalRoot").children("#modalRecorrencias").remove();
                $modalRec.appendTo("#modalRoot");
            }

            const $modalParcAux = $root.find("#modalParcelamentosMov");
            if ($modalParcAux.length) {
                $("#modalRoot").children("#modalParcelamentosMov").remove();
                $modalParcAux.appendTo("#modalRoot");
            }

            const $modalDetalhes = $root.find("#modalDetalhesSaida");
            if ($modalDetalhes.length) {
                $("#modalRoot").children("#modalDetalhesSaida").remove();
                $modalDetalhes.appendTo("#modalRoot");
            }

            bindScrollFade();

            // Resumo recolhível (desktop) / bottom sheet (mobile)
            $root.on("click.mov", "[data-mov-summary-toggle]", function () {
                if (isMobileView()) {
                    if (resumoAberto) {
                        fecharResumo();
                    } else {
                        abrirResumo();
                    }
                    return;
                }

                const $wrap = $summaryWrap || $(this).closest("[data-mov-summary-wrap]");
                const collapsed = $wrap.toggleClass("is-collapsed").hasClass("is-collapsed");
                $(this).attr("aria-expanded", String(!collapsed));
            });

            $(document).on("click.mov", "[data-mov-summary-close]", function () {
                fecharResumo();
            });

            // Visão expandida em tabela (desktop)
            $root.on("click.mov", "[data-mov-expand]", function () {
                const expandido = $root.toggleClass("is-expanded").hasClass("is-expanded");
                $root.find("[data-mov-expand]").attr("aria-pressed", String(expandido));
            });

            // Ordenação por teclado
            $root.on("keydown.mov", "[data-mov-drag]", function (event) {
                if (!ativo || (event.key !== "ArrowUp" && event.key !== "ArrowDown")) {
                    return;
                }
                event.preventDefault();
                const $card = $(this).closest("[data-mov-item]");
                const $destino = event.key === "ArrowUp" ? $card.prev("[data-mov-item]") : $card.next("[data-mov-item]");
                if (!$destino.length) return;
                if (event.key === "ArrowUp") { $card.insertBefore($destino); } else { $card.insertAfter($destino); }
                salvarOrdem(String($card.attr("data-mov-id") || ""));
            });

            // Toque para reordenar (complemento ao sortable mouse)
            $root.on("touchstart.mov", "[data-mov-drag]", function (event) {
                if (!ativo) return;
                toqueCard = $(this).closest("[data-mov-item]");
                toqueMoveu = false;
                if (!toqueCard.length) { toqueCard = null; return; }
                toqueCard.addClass("is-dragging");
                event.preventDefault();
            });

            $root.on("touchmove.mov", function (event) {
                if (!ativo || !toqueCard) return;
                const toque = event.originalEvent.touches[0];
                if (!toque) return;
                event.preventDefault();
                toqueMoveu = true;
                const elemento = document.elementFromPoint(toque.clientX, toque.clientY);
                const $alvo = $(elemento).closest("[data-mov-item]");
                if (!$alvo.length || $alvo.is(toqueCard)) return;
                const alvo = $alvo[0].getBoundingClientRect();
                if (toque.clientY > alvo.top + alvo.height / 2) {
                    $alvo.after(toqueCard);
                } else {
                    $alvo.before(toqueCard);
                }
            });

            $root.on("touchend.mov touchcancel.mov", function () {
                if (!toqueCard) return;
                const id = String(toqueCard.attr("data-mov-id") || "");
                const moveu = toqueMoveu;
                toqueCard.removeClass("is-dragging");
                toqueCard = null;
                toqueMoveu = false;
                if (moveu) {
                    salvarOrdem(id);
                }
            });

            // Filtros
            $root.on("click.mov", "[data-mov-filter-toggle]", function () {
                if (isMobileView()) {
                    const aberto = $filters.toggleClass("is-open").hasClass("is-open");
                    $(this).attr("aria-expanded", String(aberto));
                    return;
                }

                const collapsed = $filtersWrap.toggleClass("is-collapsed").hasClass("is-collapsed");
                $(this).attr("aria-expanded", String(!collapsed));
            });

            $root.on("click.mov", "[data-mov-periodo-anterior]", function () {
                deslocarPeriodo(-1);
            });

            $root.on("click.mov", "[data-mov-periodo-proximo]", function () {
                deslocarPeriodo(1);
            });

            $root.on("change.mov", "[data-mov-periodo], [data-mov-filtro-tipo], [data-mov-filtro-status]", function () {
                carregar();
            });

            $root.on("click.mov", "[data-mov-reload]", function () {
                carregar({ toast: "Movimentações atualizadas." });
            });

            // Menu de ações
            $root.on("click.mov", "[data-mov-menu-trigger]", function (event) {
                event.preventDefault();
                event.stopPropagation();
                const trigger = this;
                const $card = $(trigger).closest("[data-mov-item]");
                if (menuAberto && triggerAberto === trigger) {
                    fecharMenus();
                } else {
                    abrirMenu($card);
                }
            });

            function fecharOuTrocarMenu(event, permitirTroca) {
                event.preventDefault();
                event.stopPropagation();
                const x = event.clientX;
                const y = event.clientY;
                const triggerAnterior = triggerAberto;
                fecharMenus();
                if (!permitirTroca) return;
                // Se o clique foi sobre outro botão de ações, abre o menu correspondente
                // (se foi sobre o mesmo botão, apenas fecha — evita fechar/abrir imediato).
                const el = document.elementFromPoint(x, y);
                const trigger = el ? el.closest("[data-mov-menu-trigger]") : null;
                if (trigger && trigger !== triggerAnterior && $root && $.contains($root.get(0), trigger)) {
                    const $trigger = $(trigger);
                    const $card = $trigger.closest("[data-mov-item]");
                    if ($card.length) {
                        abrirMenu($card);
                    }
                }
            }

            // Handlers em document: o overlay é movido para o <body> ao abrir.
            $(document).on("click.mov", "[data-mov-menu-close]", function (event) {
                fecharOuTrocarMenu(event, $(event.target).hasClass("mov-menu-backdrop"));
            });

            // (O backdrop tem `data-mov-menu-close` e cobre o overlay inteiro.
            //  O handler acima já trata o fechamento/troca.)

            $(document).on("keydown.movMenu", function (event) {
                if (event.key === "Escape") {
                    fecharMenus();
                    fecharResumo();
                }
            });

            $(window).on("resize.movLayout", function () {
                if (!ativo) return;
                sincronizarResumoViewport();
                sincronizarFiltrosViewport();
                atualizarFadeTitulo();
            });

            $(window).on("resize.movMenu scroll.movMenu", function () {
                if (!ativo || !menuAberto) return;
                // Mobile: bottom sheet fica ok; desktop: fecha para não desalinhar do botão
                if (window.matchMedia("(min-width: 761px)").matches) {
                    fecharMenus();
                }
            });

            // Ações do card / menu
            $(document).on("click.mov", "[data-mov-toggle]", function () {
                const $botao = $(this);
                const id = String($botao.attr("data-mov-id") || "");
                const status = String($botao.attr("data-mov-toggle") || "");
                if (!id || !status) return;

                fecharMenus();

                // Ao confirmar, pedir o valor pago (pode diferir por juros/descontos)
                if (status === "concluido") {
                    abrirConfirmacaoPagamento(id);
                    return;
                }

                $botao.prop("disabled", true);

                enviar("status", { id: id, status: status })
                    .done(function (dados) {
                        if (!ativo) return;
                        atualizarInterface(dados);
                        app.toast(dados.mensagem || "Status atualizado.");
                    })
                    .fail(function (xhr, statusRequisicao) {
                        if (!ativo || statusRequisicao === "abort") return;
                        app.toast(mensagemErro(xhr), "error");
                    })
                    .always(function () {
                        $botao.prop("disabled", false);
                    });
            });

            $(document).on("click.mov", "[data-mov-edit]", function (event) {
                event.preventDefault();
                const id = String($(this).attr("data-mov-edit") || "");
                if (!id) return;
                fecharMenus();
                abrirEditarMovimento(id);
            });

            $(document).on("click.mov", "[data-mov-delete]", function (event) {
                event.preventDefault();
                const $btn = $(this);
                const id = String($btn.attr("data-mov-delete") || "");
                const nome = String($btn.attr("data-mov-delete-label") || "esta movimentação");
                if (!id) return;
                fecharMenus();

                const ok = window.confirm('Excluir "' + nome + '"?\n\nEsta ação não pode ser desfeita.');
                if (!ok) return;

                let cancelarRecorrencia = 0;

                if (String($btn.closest("[data-mov-item]").attr("data-mov-recorrencia") || "0") === "1") {
                    const cancelar = window.confirm(
                        "Esta movimentação faz parte de uma recorrência.\n\n" +
                        "Deseja cancelar a recorrência para os próximos períodos?\n\n" +
                        "OK = cancelar a recorrência\nCancelar = manter a recorrência (apenas esta movimentação será excluída)"
                    );
                    cancelarRecorrencia = cancelar ? 1 : 0;
                }

                enviar("excluir", { id: id, cancelar_recorrencia: cancelarRecorrencia })
                    .done(function (dados) {
                        if (!ativo) return;
                        const $card = $root
                            .find('[data-mov-item][data-mov-id="' + id + '"]')
                            .first();

                        animarSaidaCard($card, function () {
                            if (!ativo) return;
                            atualizarInterface(dados);
                            app.toast(dados.mensagem || "Movimentação excluída.");
                        });
                    })
                    .fail(function (xhr, statusRequisicao) {
                        if (!ativo || statusRequisicao === "abort") return;
                        app.toast(mensagemErro(xhr), "error");
                    });
            });

            // Recorrências: incluir/ignorar/reativar no período
            // (handlers em document porque o modal vive no #modalRoot)
            $(document).on("click.mov", "[data-mov-rec-incluir]", function () {
                const id = String($(this).attr("data-mov-rec-incluir") || "");
                if (!id) return;
                const $btn = $(this).prop("disabled", true);

                enviar("recorrencia_incluir", { id: id })
                    .done(function (dados) {
                        if (!ativo) return;
                        atualizarInterface(dados);

                        const novoId = String(dados.registro_id || "");
                        if (novoId) {
                            animarEntradaCard(
                                $root.find('[data-mov-item][data-mov-id="' + novoId + '"]').first()
                            );
                        }

                        app.toast(dados.mensagem || "Recorrência incluída no período.");
                    })
                    .fail(function (xhr, statusRequisicao) {
                        if (!ativo || statusRequisicao === "abort") return;
                        app.toast(mensagemErro(xhr), "error");
                    })
                    .always(function () {
                        $btn.prop("disabled", false);
                    });
            });

            $(document).on("click.mov", "[data-mov-rec-ignorar]", function () {
                const $btn = $(this);
                const id = String($btn.attr("data-mov-rec-ignorar") || "");
                const nome = String($btn.attr("data-mov-rec-label") || "esta recorrência");
                if (!id) return;

                const ok = window.confirm('Não incluir "' + nome + '" neste período?');
                if (!ok) return;

                const cancelar = window.confirm(
                    "Deseja cancelar esta recorrência para os próximos períodos?\n\n" +
                    "OK = cancelar a recorrência\nCancelar = ignorar somente este período"
                );

                enviar("recorrencia_ignorar", { id: id, cancelar: cancelar ? 1 : 0 })
                    .done(function (dados) {
                        if (!ativo) return;
                        atualizarInterface(dados);
                        app.toast(dados.mensagem || "Recorrência processada.");
                    })
                    .fail(function (xhr, statusRequisicao) {
                        if (!ativo || statusRequisicao === "abort") return;
                        app.toast(mensagemErro(xhr), "error");
                    });
            });

            $(document).on("click.mov", "[data-mov-rec-reativar]", function () {
                const id = String($(this).attr("data-mov-rec-reativar") || "");
                if (!id) return;
                const $btn = $(this).prop("disabled", true);

                enviar("recorrencia_reativar", { id: id })
                    .done(function (dados) {
                        if (!ativo) return;
                        atualizarInterface(dados);
                        app.toast(dados.mensagem || "Recorrência reativada.");
                    })
                    .fail(function (xhr, statusRequisicao) {
                        if (!ativo || statusRequisicao === "abort") return;
                        app.toast(mensagemErro(xhr), "error");
                    })
                    .always(function () {
                        $btn.prop("disabled", false);
                    });
            });

            // Parcelamentos: incluir parcela como movimentação pendente
            $(document).on("click.mov", "[data-mov-parc-incluir]", function () {
                const parcelamentoId = String($(this).attr("data-mov-parc-incluir") || "");
                const numero = String($(this).attr("data-mov-parc-numero") || "");

                if (!parcelamentoId || !numero) {
                    return;
                }

                const $btn = $(this).prop("disabled", true);
                const $item = $(this).closest("[data-mov-parc-item]");

                enviar("parcelamento_incluir", {
                    parcelamento_id: parcelamentoId,
                    parcela: numero,
                })
                    .done(function (dados) {
                        if (!ativo) return;

                        animarParcelaIncluida($item, function () {
                            if (!ativo) return;

                            atualizarInterface(dados);

                            const novoId = String(dados.registro_id || "");
                            if (novoId) {
                                animarEntradaCard(
                                    $root.find('[data-mov-item][data-mov-id="' + novoId + '"]').first()
                                );
                            }

                            app.toast(dados.mensagem || "Parcela incluída em movimentações.");
                        });
                    })
                    .fail(function (xhr, statusRequisicao) {
                        if (!ativo || statusRequisicao === "abort") return;
                        app.toast(mensagemErro(xhr), "error");
                    })
                    .always(function () {
                        $btn.prop("disabled", false);
                    });
            });

            // Novo
            $(document).on("click.mov", "[data-mov-new]", function () {
                fecharResumo();
                abrirNovoMovimento();
            });

            // Form: máscara de valor
            $(document).on("input.mov", "#movValor", function () {
                const pos = this.selectionStart;
                const antes = this.value.length;
                this.value = formatarValorMask(this.value);
                // mantém cursor razoável no fim
                if (document.activeElement === this) {
                    const delta = this.value.length - antes;
                    const novoPos = Math.max(0, (pos || 0) + delta);
                    this.setSelectionRange(novoPos, novoPos);
                }
            });

            // Form: segmented selectors
            $(document).on("change.mov", '#formNovoMovimento input[name="tipo"]', function () {
                syncSegmented("tipo");
                const tipoVal = this.value === "saida" ? "saida" : "entrada";
                preencherCategorias(tipoVal, "", "");
            });

            $(document).on("change.mov", '#formNovoMovimento input[name="status"]', function () {
                syncSegmented("status");
            });

            // Recorrência: mostra a periodicidade quando ativada
            $(document).on("change.mov", "[data-mov-recorrente]", function () {
                const $form = $(this).closest("#formNovoMovimento");
                $form.find("[data-mov-recorrencia-extra]").prop("hidden", !this.checked);
            });

            // Form: categoria -> subcategoria
            $(document).on("change.mov", "[data-mov-categoria]", function () {
                const form = getForm();
                const tipoVal = form ? (form.querySelector('input[name="tipo"]:checked') || {}).value || "entrada" : "entrada";
                preencherSubcategorias(tipoVal, $(this).val(), "");
            });

            // Submit (criar/editar)
            $(document).on("submit.mov", "#formNovoMovimento", function (event) {
                event.preventDefault();

                const form = this;
                const $form = $(form);
                const id = String($form.find("#movId").val() || "").trim();
                const acao = id ? "editar" : "criar";

                // validação manual simples (porque usamos novalidate para controlar valor)
                const descricao = String($form.find("#movDescricao").val() || "").trim();
                const valorNum = valorParaNumero($form.find("#movValor").val());
                const data = String($form.find("#movData").val() || "").trim();

                if (!descricao) {
                    app.toast("Informe a descrição.", "error");
                    $form.find("#movDescricao").focus();
                    return;
                }
                if (!(valorNum > 0)) {
                    app.toast("Informe um valor válido maior que zero.", "error");
                    $form.find("#movValor").focus();
                    return;
                }
                if (!data) {
                    app.toast("Informe a data.", "error");
                    $form.find("#movData").focus();
                    return;
                }

                const $submit = $form.find("[data-mov-submit]");
                const htmlOriginal = $submit.html();
                const dados = {
                    id: id,
                    descricao: descricao,
                    tipo: String($form.find('input[name="tipo"]:checked').val() || "entrada"),
                    valor: valorNum.toFixed(2),
                    data: data,
                    status: String($form.find('input[name="status"]:checked').val() || "pendente"),
                    forma_pagamento: String($form.find("#movForma").val() || ""),
                    categoria_id: String($form.find("#movCategoria").val() || ""),
                    subcategoria_id: String($form.find("#movSubcategoria").val() || ""),
                    observacao: String($form.find("#movObservacao").val() || "").trim(),
                    recorrente: $form.find("[data-mov-recorrente]").is(":checked") ? "1" : "0",
                    periodicidade: String($form.find("#movPeriodicidade").val() || "mensal"),
                };

                $submit
                    .prop("disabled", true)
                    .html('<i class="fa fa-spinner fa-spin" aria-hidden="true"></i> Salvando...');

                enviar(acao, dados)
                    .done(function (response) {
                        if (!ativo) return;
                        app.closeModal("#modalNovoMovimento");
                        form.reset();
                        resetFormNovo();
                        atualizarInterface(response);

                        // Destaque de entrada: desliza e expande o novo item
                        if (acao === "criar") {
                            const novoId = String(response.registro_id || "");
                            if (novoId) {
                                const $novo = $root
                                    .find('[data-mov-item][data-mov-id="' + novoId + '"]')
                                    .first();
                                animarEntradaCard($novo);
                            }
                        }

                        app.toast(response.mensagem || (acao === "editar" ? "Movimentação atualizada." : "Movimentação registrada."));
                    })
                    .fail(function (xhr, statusRequisicao) {
                        if (!ativo || statusRequisicao === "abort") return;
                        app.toast(mensagemErro(xhr), "error");
                    })
                    .always(function () {
                        $submit.prop("disabled", false).html(htmlOriginal);
                    });
            });

            // Confirmar pagamento: valor efetivamente pago
            $(document).on("input.mov", "#confValorPago", function () {
                this.value = formatarValorMask(this.value);
            });

            $(document).on("submit.mov", "#formConfirmarPagamento", function (event) {
                event.preventDefault();

                const id = String($("#confMovId").val() || "").trim();
                const pago = valorParaNumero($("#confValorPago").val());

                if (!id || !(pago > 0)) {
                    app.toast("Informe um valor pago válido.", "error");
                    return;
                }

                const $submit = $(this).find("[data-conf-submit]");
                const htmlOriginal = $submit.html();

                $submit
                    .prop("disabled", true)
                    .html('<i class="fa fa-spinner fa-spin" aria-hidden="true"></i> Salvando...');

                enviar("status", { id: id, status: "concluido", valor_pago: pago.toFixed(2) })
                    .done(function (dados) {
                        if (!ativo) return;
                        app.closeModal("#modalConfirmarPagamento");
                        atualizarInterface(dados);
                        app.toast(dados.mensagem || "Pagamento confirmado.");
                    })
                    .fail(function (xhr, statusRequisicao) {
                        if (!ativo || statusRequisicao === "abort") return;
                        app.toast(mensagemErro(xhr), "error");
                    })
                    .always(function () {
                        $submit.prop("disabled", false).html(htmlOriginal);
                    });
            });

            // Inicializa estado dos segmented (caso modal já esteja no DOM)
            syncSegmented("tipo");
            syncSegmented("status");

            // Estado inicial do resumo, filtros e título conforme viewport
            sincronizarResumoViewport();
            sincronizarFiltrosViewport();
            atualizarFadeTitulo();
        },

        destroy: function () {
            ativo = false;
            requisicaoToken += 1;
            fecharMenus();
            fecharResumo();
            resumoAberto = false;

            $(document).off(".mov");
            $(document).off(".movMenu");
            $(window).off(".movMenu");
            $(window).off(".movLayout");
            unbindScrollFade();

            if (requestAtual && requestAtual.readyState !== 4) {
                requestAtual.abort();
            }

            pedidos.forEach(function (requisicao) {
                try { requisicao.abort(); } catch (erro) { /* noop */ }
            });

            pedidos = [];

            if ($.fn.sortable && $list && $list.data("ui-sortable")) {
                try { $list.sortable("destroy"); } catch (erro) { /* noop */ }
            }

            $("body").removeClass("module-movimentacao").removeClass("mov-menu-open").removeClass("mov-summary-open");

            $root = null;
            $list = null;
            $summary = null;
            $summaryWrap = null;
            $periodo = null;
            $filtersWrap = null;
            $tipo = null;
            $statusFiltro = null;
            $label = null;
            $total = null;
            $filters = null;
            $table = null;
            $("#modalRecorrencias").remove();
            $("#modalParcelamentosMov").remove();
            $("#modalDetalhesSaida").remove();
            salvandoOrdem = false;
            toqueCard = null;
            toqueMoveu = false;
            scrollHandler = null;

            console.info("[movimentacao] Módulo e listeners removidos.");
        },
    });
})();
