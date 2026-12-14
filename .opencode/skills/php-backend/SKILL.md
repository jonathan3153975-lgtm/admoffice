---
name: PHP Back-end Profissional
description: Padrões de PHP 8.x — OO, PDO, validação, segurança, uploads, sessões, erros e estilo — para código fullstack seguro e manutenível
---

# PHP Back-end Profissional

Use em tarefas de lógica servidor, persistência, autenticação, formulários e APIs em PHP.

## Checklist rápido

- [ ] `declare(strict_types=1);` em arquivos novos de domínio/aplicação.
- [ ] Tipos em parâmetros e retornos; `enum`/`readonly` quando agregam clareza.
- [ ] PSR-12 e nomes coerentes com o projeto existente.
- [ ] Entrada validada; saída escapada (`htmlspecialchars` com `ENT_QUOTES, 'UTF-8'`).
- [ ] PDO com *prepared statements* e `EMULATE_PREPARES=false`.
- [ ] Partes estruturais de SQL (coluna de ordenação, direção) vêm de whitelist.
- [ ] Transação para mudanças múltiplas relacionadas.
- [ ] Segredos via ambiente; nunca em log, resposta ou arquivo novo.
- [ ] Erros logados com segurança; detalhes técnicos não vazam ao usuário.

## Padrões

### Acesso a dados

```php
<?php
declare(strict_types=1);

final class BannerRepository
{
    public function __construct(private PDO $pdo) {}

    public function findActive(): array
    {
        return $this->pdo
            ->query('SELECT id, titulo, imagem, ordem FROM banners WHERE ativo = 1 ORDER BY ordem, id')
            ->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM banners WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }
}
```

### Whitelist para SQL dinâmico

```php
$allowed = ['id' => 'id', 'ordem' => 'ordem', 'titulo' => 'titulo'];
$campo = $allowed[$_GET['ordenar'] ?? 'ordem'] ?? 'ordem';
$direcao = strtolower($_GET['dir'] ?? 'asc') === 'desc' ? 'DESC' : 'ASC';
$sql = "SELECT id, titulo FROM banners ORDER BY {$campo} {$direcao}";
```

### Validação e escape

```php
$email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
$nome  = trim((string)($_POST['nome'] ?? ''));

if (!$email || $nome === '') {
    throw new InvalidArgumentException('Dados de formulário inválidos.');
}

echo htmlspecialchars($nome, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
```

### HTML rico

Prefira `DOMDocument`/`DOMXPath` com whitelist de tags e atributos, removendo `on*`, `<script>`, `<style>` e protocolos não seguros. O projeto já tem `bannerSanitizeHtml()` em `app/database.php` — reutilize e evolua essa função em vez de criar uma segunda implementação.

### Upload

`is_uploaded_file()` → MIME real via `finfo` → extensões permitidas → nome com `random_bytes()` → destino controlado. Verifique `move_uploaded_file()` e nunca confie no nome original.

### Sessão e CSRF

`session_regenerate_id(true)` após autenticação; token CSRF em formulários de mutação; cookies com `HttpOnly`, `Secure`, `SameSite=Lax/Strict`.

## Refatoração em código legado

Aplique o ciclo: **teste → mudança pequena → teste**. Extraia funções, separe cálculo de formatação e evite “big bang rewrites”. Base: `Refatoração` (Fowler) e `Trabalho Eficaz com Código Legado` (Feathers).

## Não faça

- Não use `addslashes()` como proteção de SQL.
- Não confie em `$_POST`/`$_GET` “porque veio de um select”.
- Não use `include` com caminho montado por entrada do usuário.
- Não desative `display_errors` escondendo o problema: desative a exibição, mas registre o erro.

## Referências

- <https://www.php.net/manual/en/language.oop5.php>
- <https://www.php.net/manual/en/pdo.prepared-statements.php>
- <https://www.php.net/manual/en/security.database.sql-injection.php>
- <https://www.php.net/manual/en/filter.filters.php>
- <https://www.php.net/manual/en/features.file-upload.php>
