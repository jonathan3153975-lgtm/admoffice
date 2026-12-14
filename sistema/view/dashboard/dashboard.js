(function () {
    "use strict";

    const app = window.AdminApp;

    if (!app) {
        return;
    }

    let timer = null;
    let segundos = 0;

    app.register("dashboard", {
        init: function (root) {
            const $root = $(root);
            const $tempo = $root.find("[data-live-time]");

            segundos = 0;

            /* Atualização visual contínua — removida no destroy. */
            timer = window.setInterval(function () {
                segundos += 5;

                if (segundos < 60) {
                    $tempo.text("agora");
                } else {
                    $tempo.text("há " + Math.floor(segundos / 60) + " min");
                }
            }, 5000);

            $root.on("click", "[data-dashboard-refresh]", function () {
                app.toast("Indicadores atualizados.");
                app.reload();
            });
        },

        destroy: function () {
            if (timer) {
                window.clearInterval(timer);
                timer = null;
            }

            console.info("[dashboard] Intervalo de atualização removido.");
        },
    });
})();
