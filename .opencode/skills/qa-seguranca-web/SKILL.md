---
name: QA e Segurança Web
description: Testes, OWASP, acessibilidade, performance e revisão de mudanças — use antes de entregar código PHP, SQL, CSS ou JavaScript
---

# QA e Segurança Web

Use para revisar mudanças, planejar testes e bloquear riscos reais.

## Severidade

| Nível | Critério | Exemplo |
| --- | --- | --- |
| Crítico | Exploração direta ou perda de dados | SQLi, upload de PHP, segredo exposto |
| Alto | Violação de autoridade/privacidade | IDOR, CSRF em mutação, XSS persistido |
| Médio | Degradação relevante | CLS alto, sem foco visível, query sem índice |
| Baixo | Manutenibilidade/consistência | Nome obscuro, duplicação pequena |
| Sugestão | Melhoria opcional | Novo teste, token de design |

## Checklist de segurança

- [ ] Toda entrada validada; SQL com parâmetros.
- [ ] Identificadores dinâmicos de SQL vêm de whitelist.
- [ ] Saída HTML escapada; `innerHTML` não recebe dado não confiável.
- [ ] Formulários de mutação com CSRF token.
- [ ] Autorização verificada no servidor, não só na UI.
- [ ] Upload: MIME real, extensão permitida, nome aleatório, fora da raiz executável.
- [ ] Segredos fora do código e dos logs.
- [ ] Mensagens de erro não revelam schema, stack ou credenciais.
- [ ] Dependências conhecidas e justificadas.

## Checklist de testes

- [ ] `php -l` em todos os arquivos PHP alterados.
- [ ] Teste unitário/integração para regra de negócio nova, quando houver suíte.
- [ ] Teste de UI para fluxo crítico (formulário, carrossel, filtro), quando houver ferramenta.
- [ ] Casos de erro, vazio e limite testados.
- [ ] `EXPLAIN` em consultas novas ou alteradas.
- [ ] Lighthouse/axe para acessibilidade e performance, quando disponível.

```sh
php -l index.php
php -l app/database.php
# repita para cada .php alterado
```

## Core Web Vitals

- LCP ≤ 2,5 s: imagem/hero otimizada, sem render-blocking desnecessário.
- INP ≤ 200 ms: evitar long tasks, dividir listeners pesados, usar `AbortController`.
- CLS ≤ 0,1: reservar `width`/`height` ou `aspect-ratio`, evitar inserção acima da dobra.
- Medir no p75, separando mobile/desktop. Lighthouse é proxy de lab; INP real vem de campo/RUM.

## Acessibilidade mínima

- Navegação completa por teclado e foco visível.
- Contraste AA, `alt` correto, `label` associado a campos.
- `aria-live` para status de envio, sem abuso de `aria-*`.
- `prefers-reduced-motion` respeitado.
- Sem armadilha de foco em modal/carrossel.

## Relatório

```text
Resumo:
Achados:
- [Crítico] arquivo:linha — impacto — correção
- [Médio] ...
Verificações executadas:
Testes sugeridos:
Parecer: aprovado | aprovado com ressalvas | bloqueado
```

## Referências

- <https://owasp.org/www-project-top-ten/>
- <https://www.php.net/manual/en/security.database.sql-injection.php>
- <https://web.dev/articles/vitals>
- <https://www.w3.org/WAI/WCAG22/quickref/>
- Livros locais: `Base/Código limpo...`, `Base/Refatoração...`, `Base/Trabalho Eficaz com Código Legado...`, `RedTeam/*` somente para defesa.
