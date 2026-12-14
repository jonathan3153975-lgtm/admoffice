---
name: MariaDB DBA
description: Modelagem, índices, transações, migrations, EXPLAIN e segurança em MariaDB — use em esquema, consultas e integração PDO
---

# MariaDB DBA

Use em qualquer mudança de esquema, consulta, transação, seed ou performance de banco.

## Checklist

- [ ] `ENGINE=InnoDB` e `CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci` (ou equivalente compatível com o ambiente).
- [ ] Chave primária em toda tabela; foreign keys com `ON DELETE/UPDATE` explícitos.
- [ ] Tipos menores possíveis (`INT UNSIGNED`, `TINYINT(1)`, `VARCHAR` dimensionado).
- [ ] Índices alinhados a `WHERE`/`JOIN`/`ORDER BY` reais, não especulativos.
- [ ] `EXPLAIN` executado para consultas críticas.
- [ ] Transação para operações multi-linha; rollback tratado.
- [ ] Migration com rollback; seed separado de estrutura.
- [ ] Usuário da aplicação com menor privilégio necessário.
- [ ] Nenhuma credencial ou DSN em arquivos/respostas.

## Modelo base

```sql
CREATE TABLE banners (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  titulo VARCHAR(180) NOT NULL,
  conteudo_html TEXT NULL,
  imagem VARCHAR(255) NULL,
  ordem INT NOT NULL DEFAULT 0,
  ativo TINYINT(1) NOT NULL DEFAULT 0,
  criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_banners_ativo_ordem (ativo, ordem, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

## Índices e EXPLAIN

- Índice composto segue a ordem dos predicados e da ordenação: `(ativo, ordem, id)`.
- `EXPLAIN` mostra `type`, `key`, `rows`, `Extra`. Alvo: evitar `ALL` em tabelas grandes e `Using filesort` evitável.
- Não indexe coluna de baixa seletividade só por existir; meça.
- `SELECT *` dificulta índice de cobertura — liste colunas.

```sql
EXPLAIN SELECT id, titulo
FROM banners
WHERE ativo = 1
ORDER BY ordem, id;
```

## Transações

```sql
START TRANSACTION;

UPDATE banners SET ordem = 2 WHERE id = 10;
UPDATE banners SET ordem = 1 WHERE id = 12;

COMMIT;
```

Atenção: DDL (`CREATE`, `ALTER`, `DROP`, `TRUNCATE` etc.) causa **commit implícito**. Não misture DDL no meio de uma transação de dados.

## Integração com PHP

```php
$pdo = new PDO($dsn, $user, $pass, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
]);
```

```php
$pdo->beginTransaction();
try {
    $pdo->prepare('UPDATE banners SET ordem = :ordem WHERE id = :id')->execute($a);
    $pdo->prepare('UPDATE banners SET ordem = :ordem WHERE id = :id')->execute($b);
    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    throw $e;
}
```

## Operação segura

- Antes de `ALTER`/`DELETE` em massa: backup, contagem de linhas afetadas e aprovação.
- Prefira migrações incrementais e reversíveis.
- `utf8mb4` é obrigatório para emoji e nomes internacionais; mantenha consistência entre conexão, tabela e coluna.
- Monitore slow query log; otimize o que dói, não o que parece feio.

## Referências

- <https://mariadb.com/docs/server/>
- <https://mariadb.com/kb/en/transactions/>
- <https://mariadb.com/docs/sitemap.md>
- <https://www.php.net/manual/en/pdo.transactions.php>
