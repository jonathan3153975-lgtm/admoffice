<?php
require_once __DIR__ . '/../configuracao/conexao.php';

if (!function_exists('movCatE')) {
    function movCatE($valor): string
    {
        return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('movCategoriaListar')) {
    function movCategoriaListar(?string $tipo = null, bool $apenasAtivas = false): array
    {
        $where = [];
        $params = [];

        if ($tipo !== null && in_array($tipo, ['entrada', 'saida'], true)) {
            $where[] = '(tipo = :tipo OR tipo = "ambos")';
            $params[':tipo'] = $tipo;
        }

        if ($apenasAtivas) {
            $where[] = 'ativo = 1';
        }

        $sql = 'SELECT id, nome, tipo, ativo, ordem
                FROM tb_movimento_categoria';

        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= ' ORDER BY ordem ASC, nome ASC, id ASC';

        $stmt = db()->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->execute();

        return $stmt->fetchAll();
    }
}

if (!function_exists('movCategoriaBuscar')) {
    function movCategoriaBuscar(int $id): ?array
    {
        $stmt = db()->prepare('SELECT id, nome, tipo, ativo, ordem FROM tb_movimento_categoria WHERE id = :id LIMIT 1');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ?: null;
    }
}

if (!function_exists('movCategoriaCriar')) {
    function movCategoriaCriar(array $dados): int
    {
        $stmt = db()->prepare(
            'INSERT INTO tb_movimento_categoria (nome, tipo, ativo, ordem)
             VALUES (:nome, :tipo, :ativo, :ordem)'
        );
        $stmt->bindValue(':nome', $dados['nome']);
        $stmt->bindValue(':tipo', $dados['tipo']);
        $stmt->bindValue(':ativo', (int) $dados['ativo'], PDO::PARAM_INT);
        $stmt->bindValue(':ordem', (int) $dados['ordem'], PDO::PARAM_INT);
        $stmt->execute();
        return (int) db()->lastInsertId();
    }
}

if (!function_exists('movCategoriaAtualizar')) {
    function movCategoriaAtualizar(int $id, array $dados): bool
    {
        $stmt = db()->prepare(
            'UPDATE tb_movimento_categoria
                SET nome = :nome, tipo = :tipo, ativo = :ativo, ordem = :ordem
              WHERE id = :id'
        );
        $stmt->bindValue(':nome', $dados['nome']);
        $stmt->bindValue(':tipo', $dados['tipo']);
        $stmt->bindValue(':ativo', (int) $dados['ativo'], PDO::PARAM_INT);
        $stmt->bindValue(':ordem', (int) $dados['ordem'], PDO::PARAM_INT);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->rowCount() >= 0;
    }
}

if (!function_exists('movCategoriaExcluir')) {
    function movCategoriaExcluir(int $id): bool
    {
        // Verifica dependências (subcategorias/movimentos)
        $stmt = db()->prepare('SELECT COUNT(*) FROM tb_movimento_subcategoria WHERE categoria_id = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        if ((int) $stmt->fetchColumn() > 0) {
            throw new RuntimeException('Não é possível excluir: existem subcategorias vinculadas.');
        }

        $stmt = db()->prepare('SELECT COUNT(*) FROM tb_movimento_pessoal WHERE categoria_id = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        if ((int) $stmt->fetchColumn() > 0) {
            throw new RuntimeException('Não é possível excluir: existem movimentações vinculadas.');
        }

        $stmt = db()->prepare('DELETE FROM tb_movimento_categoria WHERE id = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }
}

if (!function_exists('movSubcategoriaListar')) {
    function movSubcategoriaListar(?int $categoriaId = null, bool $apenasAtivas = false): array
    {
        $where = [];
        $params = [];

        if ($categoriaId !== null && $categoriaId > 0) {
            $where[] = 's.categoria_id = :categoria_id';
            $params[':categoria_id'] = $categoriaId;
        }
        if ($apenasAtivas) {
            $where[] = 's.ativo = 1';
        }

        $sql = 'SELECT s.id, s.categoria_id, s.nome, s.ativo, s.ordem, c.nome AS categoria_nome
                FROM tb_movimento_subcategoria s
                INNER JOIN tb_movimento_categoria c ON c.id = s.categoria_id';
        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY c.ordem ASC, c.nome ASC, s.ordem ASC, s.nome ASC, s.id ASC';

        $stmt = db()->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    }
}

if (!function_exists('movSubcategoriaBuscar')) {
    function movSubcategoriaBuscar(int $id): ?array
    {
        $stmt = db()->prepare(
            'SELECT s.id, s.categoria_id, s.nome, s.ativo, s.ordem, c.nome AS categoria_nome
             FROM tb_movimento_subcategoria s
             INNER JOIN tb_movimento_categoria c ON c.id = s.categoria_id
             WHERE s.id = :id LIMIT 1'
        );
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ?: null;
    }
}

if (!function_exists('movSubcategoriaCriar')) {
    function movSubcategoriaCriar(array $dados): int
    {
        $stmt = db()->prepare(
            'INSERT INTO tb_movimento_subcategoria (categoria_id, nome, ativo, ordem)
             VALUES (:categoria_id, :nome, :ativo, :ordem)'
        );
        $stmt->bindValue(':categoria_id', (int) $dados['categoria_id'], PDO::PARAM_INT);
        $stmt->bindValue(':nome', $dados['nome']);
        $stmt->bindValue(':ativo', (int) $dados['ativo'], PDO::PARAM_INT);
        $stmt->bindValue(':ordem', (int) $dados['ordem'], PDO::PARAM_INT);
        $stmt->execute();
        return (int) db()->lastInsertId();
    }
}

if (!function_exists('movSubcategoriaAtualizar')) {
    function movSubcategoriaAtualizar(int $id, array $dados): bool
    {
        $stmt = db()->prepare(
            'UPDATE tb_movimento_subcategoria
                SET categoria_id = :categoria_id, nome = :nome, ativo = :ativo, ordem = :ordem
              WHERE id = :id'
        );
        $stmt->bindValue(':categoria_id', (int) $dados['categoria_id'], PDO::PARAM_INT);
        $stmt->bindValue(':nome', $dados['nome']);
        $stmt->bindValue(':ativo', (int) $dados['ativo'], PDO::PARAM_INT);
        $stmt->bindValue(':ordem', (int) $dados['ordem'], PDO::PARAM_INT);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->rowCount() >= 0;
    }
}

if (!function_exists('movSubcategoriaExcluir')) {
    function movSubcategoriaExcluir(int $id): bool
    {
        $stmt = db()->prepare('SELECT COUNT(*) FROM tb_movimento_pessoal WHERE subcategoria_id = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        if ((int) $stmt->fetchColumn() > 0) {
            throw new RuntimeException('Não é possível excluir: existem movimentações vinculadas.');
        }

        $stmt = db()->prepare('DELETE FROM tb_movimento_subcategoria WHERE id = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }
}

if (!function_exists('movCategoriaOpcoesParaTipo')) {
    function movCategoriaOpcoesParaTipo(?string $tipo = null): array
    {
        $categorias = movCategoriaListar($tipo, true);
        $resultado = [];
        foreach ($categorias as $c) {
            $subs = movSubcategoriaListar((int) $c['id'], true);
            $resultado[] = [
                'id' => (int) $c['id'],
                'nome' => $c['nome'],
                'tipo' => $c['tipo'],
                'subcategorias' => array_map(static function ($s) {
                    return ['id' => (int) $s['id'], 'nome' => $s['nome']];
                }, $subs),
            ];
        }
        return $resultado;
    }
}
