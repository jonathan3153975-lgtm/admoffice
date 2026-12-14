---
name: Web Design e Marketing Digital
description: UX writing, SEO on-page e local, conversão, analytics, LGPD e design system — use para conteúdo, identidade e experiência do usuário
---

# Web Design e Marketing Digital

Use quando a tarefa envolver copy, hierarquia de página, SEO, conversão, analytics, identidade visual ou conteúdo.

## Checklist de diagnóstico

- [ ] Público e intenção de busca definidos para a página.
- [ ] `<title>` único e descritivo; meta description coerente.
- [ ] Um `<h1>` por página; `h2`/`h3` em ordem lógica.
- [ ] URL legível e estável; canonical quando houver duplicidade.
- [ ] CTA claro, com verbo e benefício (ex.: “Ver planos”, “Agendar visita”).
- [ ] Prova social verificável (depoimentos, números, anos de atuação).
- [ ] Formulário curto, com `label` visível e mensagens de erro úteis.
- [ ] Imagens otimizadas com `alt`, dimensões e texto próximo relevante.
- [ ] Dados estruturados candidatos: `Organization`, `LocalBusiness`, `FAQPage`.
- [ ] Eventos de conversão definidos em GA4; privacidade/LGPD respeitada.

## Copy que converte sem manipular

Estrutura útil: **promessa clara → prova → detalhe → ação**.

Exemplo para página de planos de academia:

```text
Escolha o plano que combina com seu ritmo.
Estrutura completa, professores qualificados e unidades perto de você.

[Ver planos]  [Agendar uma visita]
```

Regras:
- Escreva como o cliente fala, evite jargão.
- Responda objeções no FAQ (experiência prévia, matrícula, unidades, modalidades).
- Não use escassez falsa nem contadores inventados.
- Information scent: o texto do link deve descrever o destino.

## SEO on-page

- Conteúdo people-first, original e atualizado. Google não usa meta keywords; keyword stuffing é spam.
- Título e descrição devem refletir a página de verdade.
- Use links internos com âncora descritiva.
- Sitemap XML e Search Console para monitorar indexação.
- Core Web Vitals: LCP ≤ 2,5 s, INP ≤ 200 ms, CLS ≤ 0,1 (p75) — afetam experiência e podem influenciar busca.
- E-E-A-T é diretriz de qualidade de conteúdo, não “fator de ranking” isolado.

## SEO local (relevante para unidades físicas)

- NAP consistente em todas as páginas e diretórios.
- Página por unidade com endereço, telefone, horários e link de rotina.
- `LocalBusiness` com `areaServed`, `telephone`, `address`, `openingHours` quando válidos.
- Incentive avaliações reais; nunca compre ou fabrique depoimentos.

## Analytics e LGPD

- Defina eventos: `view_plans`, `contact_submit`, `click_whatsapp`, `unit_click`.
- Use `data-*` attributes para instrumentação sem poluir markup.
- Consentimento explícito para cookies não essenciais; minimize dados coletados.
- Documente finalidade e retenção; mantenha política de privacidade acessível.

## Design system mínimo

- Paleta com contraste AA, escala tipográfica, espaçamento, raio, sombras suaves.
- Um componente de botão com estados: default, hover, focus, active, disabled, loading.
- Cards de plano/unidade com hierarquia consistente.
- Coordene com `DEV-FRONTEND` para transformar tokens em CSS e com `DEV-JAVASCRIPT` para estados de loading/erro.

## Referências

- <https://developers.google.com/search/docs/fundamentals/seo-starter-guide>
- <https://developers.google.com/search/docs/essentials>
- <https://developers.google.com/search/docs/appearance/structured-data/intro-structured-data>
- <https://web.dev/articles/vitals>
- <https://www.w3.org/WAI/WCAG22/quickref/>
- <https://developers.google.com/analytics/devguides/collection/ga4>
