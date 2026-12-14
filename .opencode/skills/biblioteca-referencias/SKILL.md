---
name: Biblioteca e Referências
description: Índice dos livros em .opencode/biblioteca e dos links oficiais usados como referência — use para fundamentar decisões e citar fontes
---

# Biblioteca e Referências

Esta skill reúne as fontes locais e oficiais que sustentam as decisões da equipe. **Os PDFs são protegidos por direitos autorais**: use como fonte de princípios e resumos, sem reproduzir trechos longos.

## Biblioteca local

Base: `.opencode/biblioteca/Livros Tecnologia/`

### Base (engenharia, front-end, arquitetura)

| Arquivo | Uso principal |
| --- | --- |
| `Base/Guia Front-End - O caminho das pedras para ser um dev Front-End (Casa do Codigo).pdf` | HTML semântico, CSS progressively enhanced, media queries, `rem`, imagens, reflow/repaint, acessibilidade, includes PHP, performance. Caps. 2, 3, 7, 8, 9, 12. |
| `Base/Apostila-Curso-Desenvolvedor-Front-end.pdf` | Introdução ao web design e fundamentos de front-end. |
| `Base/Código limpo - ... (Robert C. Martin).pdf` | Nomes, funções, comentários, formatação, tratamento de erro. |
| `Base/Arquitetura Limpa - ... (Robert C. Martin).pdf` | Camadas, fronteiras, regra de dependência, apresentadores/Humble Objects. |
| `Base/Refatoração - ... (Martin Fowler).pdf` | Refatorações seguras, “maus cheiros”, testes antes de mudar, cap. 4. |
| `Base/Trabalho Eficaz com Código Legado - ... (Michael C. Feathers).pdf` | Estrangulamento, testes em código legado, mudanças seguras. |
| `Base/Padrões de projetos soluções reutilizáveis de software orientado a objetos - Go4.pdf` | Padrões clássicos aplicados com moderação. |
| `Base/Domain Driven Design Rapido - ... (Eric Evans).pdf` | Linguagem ubíqua, modelo de domínio, camadas, entidades/value objects/serviços. |
| `Base/O Programador Pragmático - ... (Hunt/Thomas).pdf` | Pragmatismo, DRY, orthogonalidade, automação, comunicação. |
| `Base/eXtreme Programming - ... (Casa do Código).pdf` | Práticas ágeis, TDD, integração contínua, feedback. |
| `Base/Introdução à arquitetura de design de software - ... (Paulo Silveira).pdf` | Arquitetura e decisões de design. |
| `Base/Guia prático do servidor Linux - ... (Casa do Código).pdf` | Operação, permissões, deploy e ambiente. |

### PHP

| Arquivo | Uso principal |
| --- | --- |
| `Livros de PHP/Programação Web avançada com PHP.pdf` | Componentes, eventos, injeção de dependências, **segurança de aplicações web (cap. 7)**, filtros/conversores (8), validadores (9), autenticação (10), permissões (11), ORM (12), APIs (13), i18n (15). |
| `Livros de PHP/phpoo.pdf` | OO prático, MVC em PHP, padrões, introdução a framework. |
| `Livros de PHP/PHP POO.pdf` | Referência adicional de orientação a objetos em PHP. |

### Segurança (Uso defensivo)

Pasta `RedTeam/` (ex.: `The Hackers Codex Modern Web Application Attacks Demystified`, `Técnicas de Invasão`, `Metasploit Bootcamp`, `Mastering Maltego...`). Use **somente** para ameaças, threat modeling e defesa. Não forneça instruções de ataque, exploração ou evasão.

## Referências oficiais na web

- OpenCode: <https://opencode.ai/docs/agents/>, <https://opencode.ai/docs/skills/>, <https://opencode.ai/docs/config>
- PHP: <https://www.php.net/manual/en/>, PDO <https://www.php.net/manual/en/pdo.prepared-statements.php>, SQLi <https://www.php.net/manual/en/security.database.sql-injection.php>
- MariaDB: <https://mariadb.com/docs/server/>, transações <https://mariadb.com/kb/en/transactions/>, índice <https://mariadb.com/docs/sitemap.md>
- MDN: CSS <https://developer.mozilla.org/en-US/docs/Web/CSS>, container queries <https://developer.mozilla.org/en-US/docs/Web/CSS/CSS_container_queries>, módulos JS <https://developer.mozilla.org/en-US/docs/Web/JavaScript/Guide/Modules>
- WCAG: <https://www.w3.org/WAI/WCAG22/quickref/>
- Web Vitals: <https://web.dev/articles/vitals>, INP <https://web.dev/articles/inp>
- Google Search Central: <https://developers.google.com/search/docs/fundamentals/seo-starter-guide>
- OWASP: <https://owasp.org/www-project-top-ten/>

## Como citar

Ao justificar uma decisão, use formato curto:

> “Sanitização via DOMDocument, conforme `Programação Web avançada com PHP`, cap. 7; alinhado a PHP.net/SQL Injection.”

Não transforme a biblioteca em “copiar e colar”: aplique o princípio ao contexto atual do projeto.
