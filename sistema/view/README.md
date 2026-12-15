# Módulos do sistema

Cada item do menu carrega uma página sob demanda via JavaScript. O carregador
também inclui as dependências do módulo (CSS, JS e modais) e remove tudo ao
navegar para outro item.

## Estrutura

```text
sistema/
├── index.php                  → shell (topbar, sidebar, conteúdo, rodapé)
├── model/
│   └── dados.php              → dados de exemplo compartilhados
└── view/
    └── usuarios/
        ├── usuarios.php       → fragmento HTML da página
        ├── usuarios.css       → estilos exclusivos do módulo (opcional)
        ├── usuarios.js        → comportamento do módulo (opcional)
        └── modais/
            └── novo-usuario.php
```

Os caminhos usados no menu são relativos a `sistema/index.php`:

```html
<a
    href="#/usuarios"
    class="nav-link"
    data-module="usuarios"
    data-page="view/usuarios/usuarios.php"
    data-styles="view/usuarios/usuarios.css"
    data-scripts="view/usuarios/usuarios.js, view/usuarios/usuarios.filtros.js"
    data-modals="view/usuarios/modais/novo-usuario.php"
>
    <span class="nav-label">Usuários</span>
</a>
```

- `data-module`: identificador usado no hash (`#/usuarios`).
- `data-page`: página do módulo (se omitido, o carregador tenta
  `view/<modulo>/<modulo>.php`).
- `data-styles`: lista separada por vírgula ou espaço.
- `data-scripts`: lista separada por vírgula ou espaço; executa na ordem.
- `data-modals`: fragmentos anexados ao `#modalRoot`.

Se `data-page` for omitido, o carregador tenta
`view/<modulo>/<modulo>.php`.

## Ciclo de vida

Ao selecionar um item do menu:

1. O módulo atual é descarregado:
   - hooks `destroy` dos scripts são executados;
   - callbacks de `AdminApp.onCleanup` são executados;
   - CSS, JS e modais do módulo são removidos;
   - requisições pendentes são canceladas.
2. A página do novo módulo é buscada.
3. Os CSS são carregados e a página é injetada.
4. Os modais são carregados em `#modalRoot`.
5. Os scripts são carregados em sequência.
6. Os hooks `init` são executados e o conteúdo é revelado.

O rodapé mostra quantas dependências foram carregadas pelo módulo atual, o que
serve como validação do processo.

## Script de um módulo

Use uma IIFE para evitar variáveis globais e registre os hooks:

```js
(function () {
    "use strict";

    const app = window.AdminApp;

    if (!app) {
        return;
    }

    app.register("usuarios", {
        init: function (root) {
            const $root = $(root);

            // Handlers presos à raiz do módulo são descartados com o HTML.
            $root.on("click", "[data-acao]", function () {
                app.toast("Ação executada.");
            });

            // Listeners em document precisam ser removidos no destroy.
            $(document).on("submit.usuarios", "#formNovoUsuario", function (e) {
                e.preventDefault();
            });

            // Timers e observers também precisam de limpeza.
            const timer = window.setInterval(function () {}, 5000);
            app.onCleanup(function () {
                window.clearInterval(timer);
            });
        },

        destroy: function () {
            $(document).off(".usuarios");
        },
    });
})();
```

Vários scripts podem registrar hooks para o mesmo módulo; todos são executados
na ordem de carregamento e destruídos na ordem inversa.

## API `AdminApp`

| Método | Uso |
| --- | --- |
| `register(nome, hooks)` | Registra `init`/`destroy` para o módulo. |
| `onCleanup(fn)` | Agenda uma limpeza para a saída do módulo atual. |
| `current()` | Retorna o nome do módulo atual. |
| `go(nome)` | Navega para outro módulo (grava o hash). |
| `reload()` | Recarrega o módulo atual, refazendo as dependências. |
| `toast(mensagem, tipo)` | Exibe uma notificação (`success`, `info`, `error`). |
| `openModal(seletor)` | Abre um modal do `#modalRoot`. |
| `closeModal(seletor?)` | Fecha um modal específico ou o modal aberto. |

## Modais

Os modais ficam fora da página do módulo (`#modalRoot`), portanto:

- use `data-modal-open="#idDoModal"` para abrir;
- use `data-modal-close` para fechar;
- o núcleo já fecha com `Esc` ou clique no fundo;
- para listeners no formulário do modal, use namespace e remova-os no `destroy`.

## Regras importantes

- Não adicione listeners permanentes em `document`, `window` ou `body` sem
  namespace/limpeza; eles sobrevivem à troca de módulo.
- Não crie timers, observers ou intervalos sem registrá-los em
  `AdminApp.onCleanup` ou no `destroy`.
- Prefira delegar eventos à raiz do módulo (`root`), que é removida junto com
  o HTML.
- O HTML do módulo é um fragmento: não inclua `<html>`, `<head>` ou `<body>`.



https://jichunhou.me/FebruarySea-Design-Assets/#motions
Gif dos movimentos;
