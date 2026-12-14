(function (global) {
    "use strict";

    var VIEW_FRONT = "front";
    var VIEW_BACK = "back";

    function toChartView(view) {
        var v = String(view || VIEW_FRONT).toLowerCase();
        var isBack = v === VIEW_BACK;
        var BM = global.BodyMuscles;
        if (BM && BM.ViewSide) {
            return isBack ? BM.ViewSide.BACK : BM.ViewSide.FRONT;
        }
        return isBack ? "BACK" : "FRONT";
    }

    function prefersReducedMotion() {
        try {
            return !!(global.matchMedia && global.matchMedia("(prefers-reduced-motion: reduce)").matches);
        } catch (e) {
            return false;
        }
    }

    function normalizeState(state) {
        var src = state && typeof state === "object" ? state : {};
        var out = {};
        Object.keys(src).forEach(function (codigo) {
            var item = src[codigo] || {};
            var raw = item.intensidade;
            var intensidade = Number(raw);
            if (!isFinite(intensidade)) {
                intensidade = 0;
            }
            intensidade = Math.round(intensidade);
            if (intensidade < 0) intensidade = 0;
            if (intensidade > 10) intensidade = 10;
            out[codigo] = {
                intensity: intensidade,
                selected: !!item.selected,
            };
        });
        return out;
    }

    function showUnavailable(container) {
        if (!container) return;
        // Não usar innerHTML com dados externos; mensagem estática.
        container.textContent = "";
        var notice = document.createElement("div");
        notice.className = "treino-body-map-notice";
        notice.setAttribute("role", "status");
        notice.style.padding = "12px";
        notice.style.fontSize = "0.875rem";
        notice.style.color = "#666";
        notice.style.textAlign = "center";
        notice.textContent = "Mapa muscular indisponível no momento. Use a lista de músculos abaixo.";
        container.appendChild(notice);
    }

    function create(container, options) {
        var opts = options || {};
        var view = String(opts.view || VIEW_FRONT).toLowerCase() === VIEW_BACK ? VIEW_BACK : VIEW_FRONT;
        var readOnly = !!opts.readOnly;
        var onMuscleClick = typeof opts.onMuscleClick === "function" ? opts.onMuscleClick : null;
        var onMuscleHover = typeof opts.onMuscleHover === "function" ? opts.onMuscleHover : null;
        var chart = null;
        var destroyed = false;
        var currentState = {};

        if (!container) {
            return {
                update: function () {},
                setView: function () {},
                destroy: function () {},
            };
        }

        var BM = global.BodyMuscles;
        if (!BM || typeof BM.BodyChart !== "function") {
            showUnavailable(container);
            return {
                update: function () {},
                setView: function () { /* noop - sem mapa */ },
                destroy: function () {
                    if (container) {
                        container.textContent = "";
                    }
                },
            };
        }

        function buildChart() {
            if (destroyed || !container) return;
            // Limpa container antes de (re)criar.
            container.textContent = "";
            var chartOptions = {
                view: toChartView(view),
                bodyState: normalizeState(currentState),
                showViewLabel: false,
                enableTransitions: !prefersReducedMotion(),
                onMuscleClick: function (id, name) {
                    if (destroyed || readOnly) return;
                    if (onMuscleClick) {
                        onMuscleClick(String(id), String(name || ""));
                    }
                },
                onMuscleHover: function (id) {
                    if (destroyed) return;
                    if (onMuscleHover) {
                        onMuscleHover(id ? String(id) : null);
                    }
                },
            };
            chart = new BM.BodyChart(container, chartOptions);
        }

        buildChart();

        return {
            update: function (state) {
                if (destroyed) return;
                currentState = state && typeof state === "object" ? state : {};
                if (!chart) return;
                chart.update({ bodyState: normalizeState(currentState) });
            },
            setView: function (nextView) {
                if (destroyed) return;
                var next = String(nextView || VIEW_FRONT).toLowerCase() === VIEW_BACK ? VIEW_BACK : VIEW_FRONT;
                if (next === view && chart) return;
                view = next;
                if (!chart) return;
                // BodyChart.update reconstrói quando view muda (conforme implementação vendorizada).
                chart.update({ view: toChartView(view), bodyState: normalizeState(currentState) });
            },
            destroy: function () {
                if (destroyed) return;
                destroyed = true;
                if (chart && typeof chart.destroy === "function") {
                    try {
                        chart.destroy();
                    } catch (e) {
                        // Evita quebrar o unload do módulo.
                    }
                }
                chart = null;
                if (container) {
                    // Remove nós criados pelo chart/aviso.
                    container.textContent = "";
                }
            },
        };
    }

    global.TreinoBodyMap = {
        create: create,
    };
})(window);
