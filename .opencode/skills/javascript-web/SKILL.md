---
name: JavaScript Web Moderno
description: JavaScript de navegador com módulos ES, async/fetch, DOM seguro, eventos, estado e performance — use em interatividade e integração client-side
---

# JavaScript Web Moderno

Use ao implementar comportamento no navegador: carrosséis, formulários, filtros, validação client-side, analytics e integração com APIs PHP.

## Checklist

- [ ] Módulos ES (`<script type="module">`) e escopo local; sem variáveis globais.
- [ ] `const`/`let`, funções pequenas, nomes claros.
- [ ] `fetch` com verificação de `response.ok`, erro de rede e abortamento.
- [ ] Nunca `innerHTML` com dado não confiável.
- [ ] Eventos com delegação quando fazer sentido; cleanup com `AbortController`.
- [ ] Funciona sem JS (ou degrada com elegância).
- [ ] Sem long tasks; uso de `requestIdleCallback`/lazy import quando apropriado.
- [ ] Coordenação com `DEV-FRONTEND` para classes/estados e com `DEV-PHP` para payload.

## Padrão de módulo

```js
// modules/contact-form.js
export function initContactForm(form) {
  if (!form) return () => {};

  const controller = new AbortController();
  const status = form.querySelector('[data-status]');

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    const payload = new FormData(form);

    try {
      status.textContent = 'Enviando…';
      const response = await fetch(form.action, {
        method: 'POST',
        body: payload,
        signal: controller.signal,
        headers: { 'X-Requested-With': 'fetch' },
      });

      if (!response.ok) throw new Error(`Falha HTTP ${response.status}`);
      status.textContent = 'Pronto! Entraremos em contato.';
    } catch (error) {
      if (error.name === 'AbortError') return;
      status.textContent = 'Não foi possível enviar agora.';
      console.error('Falha no envio:', error);
    }
  }, { signal: controller.signal });

  return () => controller.abort();
}
```

```html
<script type="module" src="/public/js/main.js"></script>
<form action="/contato.php" method="post" data-contact-form>
  <!-- campos -->
  <p data-status role="status" aria-live="polite"></p>
</form>
```

## DOM seguro

```js
// Ruim: XSS se `texto` vier do usuário/banco
// el.innerHTML = `<span>${texto}</span>`;

// Bom
const span = document.createElement('span');
span.textContent = texto;
el.replaceChildren(span);
```

## Observers e lazy loading

```js
const observer = new IntersectionObserver((entries) => {
  for (const entry of entries) {
    if (!entry.isIntersecting) continue;
    entry.target.classList.add('is-visible');
    observer.unobserve(entry.target);
  }
}, { rootMargin: '0px 0px -10% 0px' });

document.querySelectorAll('[data-reveal]').forEach((el) => observer.observe(el));

// Carregamento sob demanda
const loadGallery = async () => (await import('./modules/gallery.js')).initGallery();
```

## Regras

- Respeite `prefers-reduced-motion` para animações disparadas por JS.
- Não use `setInterval` para observação contínua quando um Observer resolve.
- Não bloqueie render com trabalho síncrono longo; divida ou adie.
- Não duplique validação de negócio apenas no cliente: o servidor continua responsável.
- Eventos de analytics devem ser discretos e não atrasar a interação.

## Referências

- <https://developer.mozilla.org/en-US/docs/Web/JavaScript/Guide/Modules>
- <https://developer.mozilla.org/en-US/docs/Web/API/Fetch_API/Using_Fetch>
- <https://developer.mozilla.org/en-US/docs/Web/API/AbortController>
- <https://developer.mozilla.org/en-US/docs/Web/API/IntersectionObserver>
- <https://web.dev/articles/inp>
