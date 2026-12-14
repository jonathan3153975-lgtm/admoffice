---
name: CSS Moderno e Responsivo
description: CSS contemporâneo para sites elegantes e responsivos — tokens, @layer, container queries, :has(), Grid/Flex, Acessibilidade e performance
---

# CSS Moderno e Responsivo

Use em qualquer trabalho de layout, estilo, responsividade ou acessibilidade visual.

## Princípios

1. **Conteúdo primeiro**: HTML semântico antes de CSS.
2. **Mobile-first**: layout base funciona no menor viewport; complexidade entra por melhoria progressiva.
3. **Componentes responsivos por container**, não apenas por viewport.
4. **Tokens, não valores mágicos**: cor, espaço, tipografia e raio em custom properties.
5. **Progressive enhancement**: `@supports` e fallbacks para recursos muito novos.
6. **Acessibilidade é parte do design**: foco, contraste, movimento, ordem de leitura.

## Estrutura recomendada

```css
@layer reset, tokens, base, components, utilities;

@layer tokens {
  :root {
    --primary: #7c3aed;
    --ink: #111827;
    --surface: #ffffff;
    --space-1: 0.25rem;
    --space-4: clamp(1rem, 0.8rem + 1vw, 1.5rem);
    --step-0: clamp(1rem, 0.92rem + 0.4vw, 1.125rem);
    --step-2: clamp(1.5rem, 1.2rem + 1.4vw, 2.25rem);
    --radius: 0.75rem;
  }
}

@layer base {
  *, *::before, *::after { box-sizing: border-box; }
  body { margin: 0; font: var(--step-0)/1.6 system-ui, sans-serif; color: var(--ink); }
  :focus-visible { outline: 3px solid var(--primary); outline-offset: 2px; }
  img { max-width: 100%; height: auto; display: block; }
}

@layer components {
  .card-list {
    container: cards / inline-size;
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(18rem, 100%), 1fr));
    gap: var(--space-4);
  }

  .card {
    background: var(--surface);
    border-radius: var(--radius);
    padding: var(--space-4);
  }

  @container cards (min-width: 42rem) {
    .card--featured { grid-column: span 2; }
  }
}
```

## Recursos modernos úteis

- `@container`: componentes se adaptam ao espaço real do pai.
- `:has()`: estilos condicionais baseados em descendentes/estado (ex.: `.card:has(img)`).
- `:where()` / `:is()`: specificity baixa/controlada para overrides previsíveis.
- `clamp()`, `min()`, `max()`: tipografia e espaçamento fluidos sem muitos breakpoints.
- Propriedades lógicas: `inline-size`, `margin-inline`, `padding-block` — melhora i18n.
- `aspect-ratio` + `object-fit`: estabilidade visual para imagens.
- `@media (prefers-reduced-motion: reduce)`: desative animações não essenciais.
- `color-mix()` / `oklch()` quando o suporte for aceitável; sempre com fallback.
- View Transitions: use como melhoria progressiva; o projeto tem `transition-example.php` como referência.

## Checklist de entrega

- [ ] Layout_testado em ~320px, ~768px e desktop largo.
- [ ] Sem overflow horizontal não intencional.
- [ ] Foco visível em links, botões e campos.
- [ ] Contraste mínimo 4.5:1 para texto normal (WCAG AA).
- [ ] Imagens com dimensões reservadas e `alt` adequado.
- [ ] Animações respeitam `prefers-reduced-motion`.
- [ ] Fallback para container queries quando necessário (Grid/Flex + media query).
- [ ] Nenhuma informação importante depende apenas de cor.

## Referências

- <https://developer.mozilla.org/en-US/docs/Web/CSS/CSS_container_queries>
- <https://developer.mozilla.org/en-US/docs/Web/CSS/Guides/Cascade>
- <https://developer.mozilla.org/en-US/docs/Web/CSS/Guides/Grid_layout>
- <https://developer.mozilla.org/en-US/docs/Web/HTML/Guides/Responsive_images>
- <https://www.w3.org/WAI/WCAG22/quickref/>
- <https://web.dev/articles/cls>
- Livro local: `Base/Guia Front-End...pdf`, caps. 3, 7, 8 e 9.
