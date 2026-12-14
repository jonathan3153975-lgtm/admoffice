---
name: Orquestração Fullstack
description: Fluxo do DEV-SENIOR para decompor demandas, delegar aos subagentes, integrar mudanças e fechar a entrega com qualidade
---

# Orquestração Fullstack

Use quando uma tarefa cruzar duas ou mais áreas (PHP + banco + interface + JS + marketing/QA).

## Fluxo

1. **Entender** — leia a demanda, carregue `contexto-projeto` e `biblioteca-referencias`. Faça perguntas antes de assumir requisitos ambíguos.
2. **Recortar** — divida em unidades com limite claro de arquivos e responsabilidade.
3. **Delegar** — envie um brief para cada subagentes necessário. Envie **todos os briefs independentes em paralelo** quando possível.
4. **Integrar** — compare as mudanças, resolva sobreposições e mantenha uma única direção arquitetural.
5. **Validar** — rode verificações e peça ao `DEV-QA` quando a mudança for sensível.
6. **Entregar** — resumo objetivo com arquivos, decisões, riscos e próximos passos.

## Modelo de brief para subagente

```text
Objetivo:
Critérios de aceite:
Arquivos/diretórios:
Contexto relevante:
Restrições (segurança, versão, estilo, não tocar em X):
Entrega esperada (diff, decisões, testes, riscos):
```

## Matriz rápida

| Tema | Responsável |
| --- | --- |
| PHP, validação, auth, upload, contrato de API | `DEV-PHP` |
| Esquema, índice, query, transação, migration | `DEV-MARIADB` |
| HTML, CSS, responsividade, acessibilidade visual | `DEV-FRONTEND` |
| Interatividade, fetch, estado, eventos | `DEV-JAVASCRIPT` |
| Testes, OWASP, lint, auditoria | `DEV-QA` |
| Copy, SEO, funil, analytics, design system | `MKT-DESIGN` |

## Regras de integração

- Um único dono para cada arquivo. Se dois agentes precisarem do mesmo arquivo, sequence as tarefas.
- Contrato de dados primeiro: o formato vindo do MariaDB/PHP define o markup e o JS consome esse contrato.
- Não acumule “melhorias” fora do escopo sem aprovação. Registre como dívida.
- Se um subagentes divergir da arquitetura, corrija no integrador em vez de acear o conflito.

## Definition of Done

- [ ] Código lido no estado real e mudanças localizadas.
- [ ] Segurança verificada (SQL parametrizado, saída escapada, segredos fora do código).
- [ ] Acessibilidade e responsividade verificadas quando há interface.
- [ ] Consultas críticas explicadas com `EXPLAIN` quando há banco.
- [ ] `php -l`/lint/testes executados quando disponíveis, ou limitação explicitada.
- [ ] Core Web Vitals considerados em mudanças de UI.
- [ ] Resumo final com riscos e próximos passos.
