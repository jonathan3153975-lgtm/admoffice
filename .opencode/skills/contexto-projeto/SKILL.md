---
name: Contexto do Projeto
description: Mapa atual do projeto web PHP/MariaDB, convenções de código e pontos de atenção —— carregue antes de alterar arquivos
---

# Contexto do Projeto

Use esta skill para entender o codebase antes de editar. **Sempre confirme o estado real dos arquivos**; este mapa é um ponto de partida, não uma verdade imutável.

## Estrutura observada

```text
Projeto/
├── index.php                 # entrada do site (home da "Usina do Corpo")
├── transition-example.php    # exemplo de View Transitions / transições
├── app/
│   ├── config.php            # configuração local do banco (host, porta, db, charset utf8mb4)
│   ├── database.php          # camada de dados: PDO + helpers de banners
│   └── seeds.php             # carga de dados iniciais
├── pages/
│   ├── base.php              # baseStart()/baseEnd(): layout compartilhado
│   ├── teste.php
│   ├── planos.php
│   └── partials/
│       └── banner-carousel.php
├── admin/                    # painel administrativo (banners etc.)
├── public/                   # assets públicos (imagens, CSS, JS)
├── storage/                  # uploads/arquivos gerados
└── database/                 # scripts/SQL do banco
```

## Convenções atuais

- PHP procedural com funções em `app/database.php` (não há framework configurado).
- `dbConnect()` já usa PDO com:
  - `PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION`
  - `PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC`
  - `PDO::ATTR_EMULATE_PREPARES => false`
  - charset `utf8mb4`
- Helpers de banners: `bannerFindAll()`, `bannerFind()`, `bannerToSlide()`, `bannerSave()`, `bannerDelete()`, `bannerToggle()`, `bannerMove()`, `bannerListImages()`, `bannerUploadImage()`, `bannerSanitizeHtml()`, `bannerImageUrl()`.
- `index.php` monta a home com seções: carrossel, planos, unidades, sobre, indicadores, estrutura, modalidades, depoimentos, FAQ e contato.
- O carrossel lê banners do banco e usa `pages/partials/banner-carousel.php`; se o banco falhar, há fallback para slides padrão.
- Existem alguns estilos inline pontuais (ex.: `style="background:var(--primary)"` em `index.php`). Prefira migrar para classes/tokens quando mexer nessas áreas.

## Pontos de atenção

1. `app/config.php` contém credenciais locais em texto. **Nunca repita senhas, não as cole em respostas, logs ou arquivos novos.** Em publicação, migrar para variáveis de ambiente é obrigatório.
2. O site é institucional/comercial de academia com unidades no RS — conteúdo local (endereço, telefone, planos) deve ser tratado como dado confiável e validado.
3. Formulário de contato em `index.php` ainda é apenas visual. Antes de “ativar” envio, alinhe backend (`DEV-PHP`), segurança/CSRF (`DEV-QA`) e privacidade/LGPD (`MKT-DESIGN`).
4. Não há evidência de build "./node" ou suíte de testes configurada; proposha ferramentas apenas com justificativa e aprovação.

## Como usar

1. Leia os arquivos reais antes de mudar qualquer coisa.
2. Respeite o estilo procedural existente, a menos que o `DEV-SENIOR` autorize refatoração maior.
3. Para mudanças em banco, use `mariadb-dba`; para mudanças visuais, `css-moderno-responsivo`; para comportamento, `javascript-web`.
