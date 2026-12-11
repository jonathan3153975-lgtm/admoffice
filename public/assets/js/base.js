
$(function () {

    /* ============================================================
       1. ELEMENTOS DO MENU
       ============================================================ */

    const $sidebar       = $('#sidebar');
    const $collapseButton = $('#collapseSidebar');
    const $sidebarNav    = $('#sidebarNav');
    const $navIndicator  = $('#navIndicator');

    const $navGroups  = $sidebarNav.find('.nav-group');
    const $navButtons = $sidebarNav.find('.nav-group-button');


    /* ============================================================
       2. VARIÁVEIS DE CONTROLE
       ============================================================ */

    // Guarda o último grupo clicado.
    // É utilizado para manter o marcador no botão do grupo.
    let grupoAtivo = null;

    // Controla as atualizações agendadas do marcador.
    let atualizacaoAgendada = false;

    // Evita atualizações caso algum elemento essencial não exista.
    if (!$sidebar.length || !$sidebarNav.length || !$navIndicator.length) {
        console.error('[Menu] Elementos essenciais não encontrados.');
        return;
    }


    /* ============================================================
       3. IDENTIFICAR O ITEM DO MARCADOR
       ============================================================ */

    /**
     * Identifica qual elemento deve receber o marcador.
     *
     * Sidebar expandida:
     *   - Grupo selecionado: botão do grupo.
     *   - Link selecionado: próprio link.
     *
     * Sidebar recolhida:
     *   - Sempre utiliza o botão do grupo correspondente.
     */
    function obterItemDoMarcador() {

        // Verifica se existe um grupo selecionado.
        if (grupoAtivo && document.contains(grupoAtivo)) {
            return grupoAtivo;
        }

        // Procura o link atualmente selecionado.
        const $itemSelecionado = $sidebarNav
            .find('.nav-link.active')
            .first();

        if (!$itemSelecionado.length) {
            return null;
        }

        // Verifica se a sidebar está recolhida.
        const sidebarRecolhida = $sidebar.hasClass('collapsed');

        // Identifica o grupo do link selecionado.
        const $grupo = $itemSelecionado.closest('.nav-group');

        // Sidebar recolhida: utiliza o botão do grupo.
        if (sidebarRecolhida && $grupo.length) {

            return $grupo.find('.nav-group-button').first()[0] || null;

        }

        // Sidebar expandida: utiliza o próprio link.
        return $itemSelecionado[0];

    }


    /* ============================================================
       4. ATUALIZAR MARCADOR
       ============================================================ */

    /**
     * Calcula a posição do elemento selecionado e movimenta
     * o marcador até ele.
     *
     * @param {boolean} exibirDebug
     * Exibe as coordenadas no console quando verdadeiro.
     */
    function atualizarMarcador(exibirDebug = false) {

        // Identifica o elemento que receberá o marcador.
        const itemAlvo = obterItemDoMarcador();

        // Verifica se existe um elemento válido.
        if (!itemAlvo || !document.contains(itemAlvo)) {

            $navIndicator.css('height', '0px');

            $sidebarNav.find('.nav-group-button')
                .removeClass('marker-active');

            return null;
        }


        /* --------------------------------------------------------
           4.1. DESTAQUE DO GRUPO
           -------------------------------------------------------- */

        // Remove destaques anteriores.
        $sidebarNav.find('.nav-group-button')
            .removeClass('marker-active');

        // Destaca o botão caso seja o elemento selecionado.
        if ($(itemAlvo).hasClass('nav-group-button')) {

            $(itemAlvo).addClass('marker-active');

        }


        /* --------------------------------------------------------
           4.2. POSIÇÃO DO MARCADOR
           -------------------------------------------------------- */

        const navRect = $sidebarNav[0].getBoundingClientRect();

        const itemRect = itemAlvo.getBoundingClientRect();

        // Distância vertical entre a navegação e o elemento.
        const posicaoVertical = itemRect.top - navRect.top;

        // Define a altura do marcador.
        $navIndicator.css(
            'height',
            `${itemRect.height}px`
        );

        // Movimenta o marcador.
        $navIndicator.css(
            'transform',
            `translate3d(0, ${posicaoVertical}px, 0)`
        );


        /* --------------------------------------------------------
           4.3. COORDENADAS DO ELEMENTO
           -------------------------------------------------------- */

        const coordenadas = {

            top: itemRect.top,

            bottom: itemRect.bottom,

            left: itemRect.left,

            right: itemRect.right,

            height: itemRect.height,

            center: itemRect.top + (itemRect.height / 2),

            documentTop: itemRect.top + window.scrollY

        };


        /* --------------------------------------------------------
           4.4. DEBUG
           -------------------------------------------------------- */

        // O console só é atualizado em chamadas explícitas,
        // evitando excesso de mensagens durante as animações.
        if (exibirDebug) {

            console.log('========== MARCADOR ==========');

            console.log('Elemento:', itemAlvo);

            console.log('Posição vertical na tela:', coordenadas.top);

            console.log('Posição no documento:', coordenadas.documentTop);

            console.log('Altura:', coordenadas.height);

            console.log('Centro vertical:', coordenadas.center);

            console.log('Posição horizontal direita:', coordenadas.right);

            console.log('==============================');

        }

        // Retorna as coordenadas para outras funções.
        return coordenadas;

    }


    /* ============================================================
       5. AGENDAMENTO DE ATUALIZAÇÕES
       ============================================================ */

    /**
     * Agenda a atualização do marcador.
     *
     * Evita executar várias atualizações no mesmo ciclo
     * de renderização.
     */
    function agendarAtualizacaoMarcador() {

        if (atualizacaoAgendada) {
            return;
        }

        atualizacaoAgendada = true;

        requestAnimationFrame(() => {

            try {

                atualizarMarcador();

            } finally {

                atualizacaoAgendada = false;

            }

        });

    }


    /* ============================================================
       6. CONTROLE DOS FLYOUTS
       ============================================================ */

    /**
     * Fecha todos os submenus flutuantes.
     */
    function fecharFlyouts() {

        $navGroups.removeClass('flyout-open');

        $navButtons.attr('aria-expanded', 'false');

    }


    /**
     * Abre o submenu flutuante do grupo selecionado.
     *
     * @param {jQuery} $group
     * Grupo que contém o submenu.
     *
     * @param {jQuery} $button
     * Botão responsável pela abertura.
     */
    function abrirFlyout($group, $button) {

        // Fecha outros flyouts antes de abrir o selecionado.
        fecharFlyouts();

        const $submenu = $group.find('.submenu').first();

        if (!$submenu.length) {
            return;
        }

        // Obtém as coordenadas do botão.
        const buttonRect = $button[0].getBoundingClientRect();

        // Obtém os limites da sidebar.
        const sidebarRect = $sidebar[0].getBoundingClientRect();

        // Posicionamento horizontal.
        const left = sidebarRect.right + 10;

        // Posicionamento vertical.
        const top = Math.max(
            12,
            Math.min(buttonRect.top, window.innerHeight - 80)
        );

        // Define as variáveis CSS do submenu.
        $submenu.css({

            '--flyout-left': `${left}px`,

            '--flyout-top': `${top}px`

        });

        // Exibe o submenu.
        $group.addClass('flyout-open');

        $button.attr('aria-expanded', 'true');

    }


    /**
     * Fecha o menu flutuante.
     * Utilizada também ao expandir a sidebar.
     */
    function fecharMenuFlutuante() {

        fecharFlyouts();

    }


    /* ============================================================
       7. EVENTOS DE CLIQUE NA NAVEGAÇÃO
       ============================================================ */

    /**
     * CLIQUE EM UM GRUPO
     *
     * Sidebar expandida:
     *   Abre ou fecha o accordion.
     *
     * Sidebar recolhida:
     *   Abre ou fecha o flyout.
     *
     * Em ambos os casos, o marcador acompanha o botão.
     */
    $sidebarNav.on('click', '.nav-group-button', function () {

        const $button = $(this);

        const $group = $button.closest('.nav-group');

        // Guarda o grupo selecionado.
        grupoAtivo = this;


        /* --------------------------------------------------------
           SIDEBAR RECOLHIDA: FLYOUT
           -------------------------------------------------------- */

        if ($sidebar.hasClass('collapsed')) {

            const estavaAberto = $group.hasClass('flyout-open');

            fecharFlyouts();

            if (!estavaAberto) {

                abrirFlyout($group, $button);

            }

            // Atualiza o marcador.
            atualizarMarcador(true);

            return;

        }


        /* --------------------------------------------------------
           SIDEBAR EXPANDIDA: ACCORDION
           -------------------------------------------------------- */

        // Verifica se o grupo já estava aberto.
        const estavaAberto = $group.hasClass('open');

        // Fecha todos os grupos.
        $navGroups.removeClass('open');

        $navButtons.attr('aria-expanded', 'false');

        // Abre o grupo caso estivesse fechado.
        if (!estavaAberto) {

            $group.addClass('open');

            $button.attr('aria-expanded', 'true');

        }

        // Atualiza imediatamente o marcador.
        atualizarMarcador(true);

        // Acompanha a animação dos submenus.
        agendarAtualizacaoMarcador();

    });


    /**
     * CLIQUE EM UM LINK
     *
     * O marcador passa a acompanhar o próprio link
     * quando a sidebar está expandida.
     *
     * Quando recolhida, acompanha o botão do grupo.
     */
    $sidebarNav.on('click', '.nav-link', function () {

        // Limpa a seleção anterior de grupo.
        grupoAtivo = null;

        // Remove a seleção anterior.
        $sidebarNav.find('.nav-link.active')
            .removeClass('active');

        // Define o novo link selecionado.
        $(this).addClass('active');

        // Atualiza o marcador.
        atualizarMarcador(true);

    });


    /* ============================================================
       8. RECOLHER E EXPANDIR SIDEBAR
       ============================================================ */

    $collapseButton.on('click', function () {

        // Alterna o estado da sidebar.
        $sidebar.toggleClass('collapsed');

        // Se expandiu, fecha os flyouts.
        if (!$sidebar.hasClass('collapsed')) {

            fecharMenuFlutuante();

        }

        // Atualiza o marcador após a alteração.
        agendarAtualizacaoMarcador();

    });


    /* ============================================================
       9. FECHAR FLYOUT AO CLICAR FORA
       ============================================================ */

    $(document).on('click', function (event) {

        // Só se aplica à sidebar recolhida.
        if (!$sidebar.hasClass('collapsed')) {
            return;
        }

        // Não fecha ao clicar na sidebar ou no botão de controle.
        if (
            $(event.target).closest('#sidebar').length ||
            $(event.target).closest('#collapseSidebar').length
        ) {
            return;
        }

        fecharFlyouts();

    });


    /* ============================================================
       10. OBSERVADORES DE DIMENSÕES
       ============================================================ */

    /**
     * ResizeObserver acompanha alterações reais nas dimensões.
     *
     * Não utilizamos MutationObserver, pois a própria função
     * do marcador altera classes e estilos, podendo gerar
     * ciclos desnecessários de atualização.
     */

    // Observa alterações no tamanho da sidebar.
    const observadorSidebar = new ResizeObserver(
        agendarAtualizacaoMarcador
    );

    observadorSidebar.observe($sidebar[0]);


    // Observa alterações nas dimensões da navegação.
    const observadorNav = new ResizeObserver(
        agendarAtualizacaoMarcador
    );

    observadorNav.observe($sidebarNav[0]);


    // Observa alterações nos submenus.
    $sidebarNav.find('.submenu').each(function () {

        const observadorSubmenu = new ResizeObserver(
            agendarAtualizacaoMarcador
        );

        observadorSubmenu.observe(this);

    });


    /* ============================================================
       11. TRANSITION END
       ============================================================ */

    // Detecta o término da animação de largura da sidebar.
    $sidebar.on('transitionend', function (event) {

        if (
            event.target === this &&
            event.originalEvent.propertyName === 'width'
        ) {

            agendarAtualizacaoMarcador();

        }

    });


    // Detecta o término das animações dos submenus.
    $sidebarNav.on('transitionend', '.submenu', function () {

        agendarAtualizacaoMarcador();

    });


    /* ============================================================
       12. REDIMENSIONAMENTO DA JANELA
       ============================================================ */

    $(window).on('resize', agendarAtualizacaoMarcador);


    /* ============================================================
       13. POSICIONAMENTO INICIAL
       ============================================================ */

    requestAnimationFrame(atualizarMarcador);


});
