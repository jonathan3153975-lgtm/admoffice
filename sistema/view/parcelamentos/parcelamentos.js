(function () {
    "use strict";

    const app = window.AdminApp;

    if (!app) {
        return;
    }

    let $root = null;
    let $list = null;
    let $resumo = null;
    let $total = null;

    let csrf = "";
    let endpoint = "";
    let ativo = false;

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

    function enviar(acao, dados) {
        return $.ajax({
            url: endpoint,
            method: "POST",
            dataType: "json",
            cache: false,
            headers: {
                "X-CSRF-Token": csrf,
            },
            data: $.extend({ acao: acao }, dados || {}),
        });
    }

    function atualizarInterface(dados) {
        if (!ativo || !dados || dados.ok !== true) {
            return;
        }

        if ($list) {
            $list.html(dados.html.lista);
        }

        if ($resumo) {
            $resumo.html(dados.html.resumo);
        }

        if ($total) {
            $total.text(dados.total_label);
        }

        if (dados.saldo_total_label !== undefined) {
            $root.find("[data-parc-saldo-total]").text(dados.saldo_total_label);
        }
    }

    /* ---------- Animações de inclusão/exclusão de card ---------- */
    function reduzirMovimento() {
        return window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    }

    function gapDaLista() {
        if (!$list || !$list.length) {
            return 0;
        }

        const estilo = window.getComputedStyle($list.get(0));
        const gap = parseFloat(estilo.rowGap || estilo.gap || "0");

        return isNaN(gap) ? 0 : gap;
    }

    function animarSaidaCard($card, aoFinalizar) {
        const el = $card && $card.get(0);
        const finalizar = function () {
            if (aoFinalizar) {
                aoFinalizar();
            }
        };

        if (!el || reduzirMovimento()) {
            if (el) {
                el.remove();
            }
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
            if (event && event.target !== el) {
                return;
            }
            if (event && event.propertyName && event.propertyName !== "height") {
                return;
            }
            if (concluido) {
                return;
            }
            concluido = true;
            el.removeEventListener("transitionend", fim);
            finalizar();
        };

        el.addEventListener("transitionend", fim);
        window.setTimeout(fim, 480);
    }

    function animarEntradaCard($card) {
        const el = $card && $card.get(0);

        if (!el || reduzirMovimento()) {
            return;
        }

        const altura = el.getBoundingClientRect().height;

        if (altura <= 0) {
            return;
        }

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
            if (!el.isConnected) {
                return;
            }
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
            if (event && event.target !== el) {
                return;
            }
            if (event && event.propertyName && event.propertyName !== "height") {
                return;
            }
            if (concluido) {
                return;
            }
            concluido = true;
            el.removeEventListener("transitionend", fim);
            el.classList.remove("is-animando");
            el.removeAttribute("style");
        };

        el.addEventListener("transitionend", fim);
        window.setTimeout(fim, 500);
    }

    /* ---------- Formulário ---------- */
    function getForm() {
        return document.getElementById("formNovoParcelamento");
    }

    function formatarValorMask(raw) {
        const digitos = String(raw || "").replace(/\D/g, "");

        if (!digitos) {
            return "";
        }

        const numero = (parseInt(digitos, 10) / 100).toFixed(2);
        const partes = numero.split(".");
        partes[0] = partes[0].replace(/\B(?=(\d{3})+(?!\d))/g, ".");

        return partes[0] + "," + partes[1];
    }

    function valorParaNumero(raw) {
        const txt = String(raw || "").trim();

        if (!txt) {
            return 0;
        }

        const normalizado = txt.replace(/\./g, "").replace(",", ".");
        const n = parseFloat(normalizado);

        return isNaN(n) ? 0 : n;
    }

    function criarDateHoje() {
        const agora = new Date();
        const mes = String(agora.getMonth() + 1).padStart(2, "0");
        const dia = String(agora.getDate()).padStart(2, "0");

        return agora.getFullYear() + "-" + mes + "-" + dia;
    }

    function atualizarValorTotal() {
        const form = getForm();

        if (!form) {
            return;
        }

        const parcela = valorParaNumero(form.querySelector("#parcValorParcela") ? form.querySelector("#parcValorParcela").value : "");
        const total = parseInt(form.querySelector("#parcTotalParcelas") ? form.querySelector("#parcTotalParcelas").value : "0", 10) || 0;
        const campo = form.querySelector("#parcValorTotal");

        if (!campo) {
            return;
        }

        if (parcela <= 0 || total <= 0) {
            campo.value = "0,00";
            return;
        }

        const valorTotal = parcela * total;
        campo.value = formatarValorMask(String(Math.round(valorTotal * 100)));
    }

    function setMoney(seletor, valor) {
        const form = getForm();
        const campo = form ? form.querySelector(seletor) : null;

        if (!campo) {
            return;
        }

        const numero = typeof valor === "number" ? valor : parseFloat(String(valor));

        if (isNaN(numero)) {
            campo.value = "";
            return;
        }

        campo.value = formatarValorMask(String(Math.round(Math.abs(numero) * 100)));
    }

    function resetForm() {
        const form = getForm();

        if (!form) {
            return;
        }

        form.reset();

        const $form = $(form);
        $form.find("#parcId").val("");
        $("#modalNovoParcelamento").find("[data-parc-form-title]").text("Registrar parcelamento");
        $form.find("[data-parc-submit-label]").text("Registrar");

        const data = form.querySelector("#parcDataAplicacao");
        if (data) {
            data.value = criarDateHoje();
        }

        const campoTotal = form.querySelector("#parcValorTotal");
        if (campoTotal) {
            campoTotal.value = "0,00";
        }
    }

    function abrirEdicao(id) {
        if (!id) {
            return;
        }

        const form = getForm();

        if (!form) {
            return;
        }

        $.ajax({
            url: endpoint,
            method: "GET",
            dataType: "json",
            cache: false,
            data: { acao: "obter", id: id },
        })
            .done(function (dados) {
                if (!ativo) {
                    return;
                }

                if (!dados || dados.ok !== true || !dados.parcelamento) {
                    app.toast("Não foi possível carregar o parcelamento.", "error");
                    return;
                }

                const p = dados.parcelamento;

                resetForm();

                const $form = $(form);
                $form.find("#parcId").val(String(p.id || ""));
                $("#modalNovoParcelamento").find("[data-parc-form-title]").text("Editar parcelamento");
                $form.find("[data-parc-submit-label]").text("Salvar alterações");
                $form.find("#parcDescricao").val(p.descricao || "");
                $form.find("#parcParcelaAtual").val(String(parseInt(p.parcela_atual, 10) || 1));
                $form.find("#parcTotalParcelas").val(String(parseInt(p.total_parcelas, 10) || 1));
                $form.find("#parcDataAplicacao").val(p.data_aplicacao || criarDateHoje());

                setMoney("#parcValorOriginal", p.valor_original);
                setMoney("#parcValorParcela", p.valor_parcela);
                atualizarValorTotal();

                app.openModal("#modalNovoParcelamento");
            })
            .fail(function (xhr) {
                if (!ativo) {
                    return;
                }

                app.toast(mensagemErro(xhr), "error");
            });
    }

    /* ---------- Detalhes ---------- */
    function abrirDetalhes(id) {
        if (!id) {
            return;
        }

        const $modal = $("#modalDetalhesParcelamento");

        if (!$modal.length) {
            return;
        }

        $modal.find("[data-parc-det-modal]").html('<p class="parc-det-loading">Carregando...</p>');
        app.openModal("#modalDetalhesParcelamento");

        $.ajax({
            url: endpoint,
            method: "GET",
            dataType: "json",
            cache: false,
            data: { acao: "detalhes", id: id },
        })
            .done(function (dados) {
                if (!ativo) {
                    return;
                }

                if (!dados || dados.ok !== true) {
                    app.toast("Não foi possível carregar os detalhes.", "error");
                    app.closeModal("#modalDetalhesParcelamento");
                    return;
                }

                $modal.find("[data-parc-det-modal]").html(dados.html);
            })
            .fail(function (xhr) {
                if (!ativo) {
                    return;
                }

                app.toast(mensagemErro(xhr), "error");
                app.closeModal("#modalDetalhesParcelamento");
            });
    }

    /* ---------- Registro do módulo ---------- */
    app.register("parcelamentos", {
        init: function (root) {
            $root = $(root);
            $list = $root.find("[data-parc-list]");
            $resumo = $root.find("[data-parc-resumo]");
            $total = $root.find("[data-parc-total]");
            csrf = String($root.attr("data-parc-csrf") || "");
            endpoint = app.baseUrl + "controle/parcelamento.php";
            ativo = true;

            $("body").addClass("module-parcelamentos");

            // Abrir detalhes
            $root.on("click.parc", "[data-parc-detalhes]", function () {
                abrirDetalhes(String($(this).attr("data-parc-detalhes") || ""));
            });

            // Editar
            $root.on("click.parc", "[data-parc-editar]", function () {
                abrirEdicao(String($(this).attr("data-parc-editar") || ""));
            });

            // Excluir
            $root.on("click.parc", "[data-parc-excluir]", function () {
                const id = String($(this).attr("data-parc-excluir") || "");
                const nome = String($(this).attr("data-parc-descricao") || "este parcelamento");

                if (!id) {
                    return;
                }

                if (!window.confirm('Excluir "' + nome + '"?\n\nEsta ação não pode ser desfeita.')) {
                    return;
                }

                enviar("excluir", { id: id })
                    .done(function (dados) {
                        if (!ativo) {
                            return;
                        }

                        const $card = $root
                            .find('[data-parc-item][data-parc-id="' + id + '"]')
                            .first();

                        animarSaidaCard($card, function () {
                            if (!ativo) {
                                return;
                            }

                            atualizarInterface(dados);
                            app.toast(dados.mensagem || "Parcelamento excluído.");
                        });
                    })
                    .fail(function (xhr, statusRequisicao) {
                        if (!ativo || statusRequisicao === "abort") {
                            return;
                        }

                        app.toast(mensagemErro(xhr), "error");
                    });
            });

            // Registrar novo (reset do formulário antes de abrir)
            $(document).on("click.parc", "[data-parc-new]", function () {
                resetForm();
            });



            // Máscara de valores
            $(document).on("input.parc", ".parc-money", function () {
                const pos = this.selectionStart;
                const antes = this.value.length;

                this.value = formatarValorMask(this.value);

                if (document.activeElement === this) {
                    const delta = this.value.length - antes;
                    const novoPos = Math.max(0, (pos || 0) + delta);
                    this.setSelectionRange(novoPos, novoPos);
                }
            });

            // Cálculo automático do valor total
            $(document).on("input.parc change.parc", "#parcValorParcela, #parcTotalParcelas", function () {
                atualizarValorTotal();
            });

            // Enviar formulário
            $(document).on("submit.parc", "#formNovoParcelamento", function (event) {
                event.preventDefault();

                const form = this;
                const $form = $(form);

                const descricao = String($form.find("#parcDescricao").val() || "").trim();
                const valorOriginal = valorParaNumero($form.find("#parcValorOriginal").val());
                const valorParcela = valorParaNumero($form.find("#parcValorParcela").val());
                const parcelaAtual = parseInt($form.find("#parcParcelaAtual").val() || "0", 10) || 0;
                const totalParcelas = parseInt($form.find("#parcTotalParcelas").val() || "0", 10) || 0;
                const dataAplicacao = String($form.find("#parcDataAplicacao").val() || "").trim();

                if (!descricao) {
                    app.toast("Informe a descrição.", "error");
                    $form.find("#parcDescricao").focus();
                    return;
                }

                if (!(valorOriginal > 0)) {
                    app.toast("Informe um valor original válido.", "error");
                    $form.find("#parcValorOriginal").focus();
                    return;
                }

                if (!(valorParcela > 0)) {
                    app.toast("Informe um valor de parcela válido.", "error");
                    $form.find("#parcValorParcela").focus();
                    return;
                }

                if (totalParcelas < 1) {
                    app.toast("Informe o total de parcelas.", "error");
                    $form.find("#parcTotalParcelas").focus();
                    return;
                }

                if (parcelaAtual < 1 || parcelaAtual > totalParcelas) {
                    app.toast("A parcela atual deve estar entre 1 e o total de parcelas.", "error");
                    $form.find("#parcParcelaAtual").focus();
                    return;
                }

                if (!dataAplicacao) {
                    app.toast("Informe a data de aplicação.", "error");
                    $form.find("#parcDataAplicacao").focus();
                    return;
                }

                const id = String($form.find("#parcId").val() || "").trim();
                const acao = id ? "editar" : "criar";
                const $submit = $form.find("[data-parc-submit]");
                const htmlOriginal = $submit.html();

                $submit
                    .prop("disabled", true)
                    .html('<i class="fa fa-spinner fa-spin" aria-hidden="true"></i> Salvando...');

                enviar(acao, {
                    id: id,
                    descricao: descricao,
                    valor_original: valorOriginal.toFixed(2),
                    valor_parcela: valorParcela.toFixed(2),
                    parcela_atual: parcelaAtual,
                    total_parcelas: totalParcelas,
                    data_aplicacao: dataAplicacao,
                })
                    .done(function (dados) {
                        if (!ativo) {
                            return;
                        }

                        app.closeModal("#modalNovoParcelamento");
                        resetForm();
                        atualizarInterface(dados);

                        if (acao === "criar") {
                            const novoId = String(dados.registro_id || "");

                            if (novoId) {
                                animarEntradaCard(
                                    $root.find('[data-parc-item][data-parc-id="' + novoId + '"]').first()
                                );
                            }
                        }

                        app.toast(dados.mensagem || (acao === "editar" ? "Parcelamento atualizado." : "Parcelamento registrado."));
                    })
                    .fail(function (xhr, statusRequisicao) {
                        if (!ativo || statusRequisicao === "abort") {
                            return;
                        }

                        app.toast(mensagemErro(xhr), "error");
                    })
                    .always(function () {
                        $submit.prop("disabled", false).html(htmlOriginal);
                    });
            });

            atualizarValorTotal();
        },

        destroy: function () {
            ativo = false;

            $(document).off(".parc");

            if ($root) {
                $root.off(".parc");
            }

            $("body").removeClass("module-parcelamentos");

            $root = null;
            $list = null;
            $resumo = null;
            $total = null;

            console.info("[parcelamentos] Módulo e listeners removidos.");
        },
    });
})();
