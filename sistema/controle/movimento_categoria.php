<?php
/**
 * Endpoint AJAX - Configurações de Movimentação (Categorias/Subcategorias)
 */
require_once __DIR__ . '/../configuracao/conexao.php';
require_once __DIR__ . '/../model/movimento_categoria.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function mcResponder(array $dados, int $status = 200): void {
    http_response_code($status);
    echo json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
function mcFalhar(string $mensagem, int $status = 400): void {
    mcResponder(['ok' => false, 'mensagem' => $mensagem], $status);
}

$acao = (string) ($_REQUEST['acao'] ?? '');
$metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    if ($acao === 'listar') {
        mcResponder([
            'ok' => true,
            'categorias' => movCategoriaListar(null, false),
            'subcategorias' => movSubcategoriaListar(null, false),
        ]);
    }

    if ($metodo !== 'POST') {
        mcFalhar('Método não permitido.', 405);
    }

    $token = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!csrfValidar($token)) {
        mcFalhar('Sessão expirada. Atualize a página e tente novamente.', 419);
    }
    encerrarSessaoLeitura();

    if ($acao === 'salvar_categoria') {
        $id = (int) ($_POST['id'] ?? 0);
        $nome = trim((string) ($_POST['nome'] ?? ''));
        $tipo = (string) ($_POST['tipo'] ?? 'ambos');
        $ativo = isset($_POST['ativo']) && (string) $_POST['ativo'] === '0' ? 0 : 1;
        $ordem = (int) ($_POST['ordem'] ?? 0);

        if ($nome === '' || mb_strlen($nome) > 80) {
            mcFalhar('Informe o nome da categoria (até 80 caracteres).', 422);
        }
        if (!in_array($tipo, ['entrada', 'saida', 'ambos'], true)) {
            mcFalhar('Tipo inválido.', 422);
        }
        if ($ordem < 0) $ordem = 0;

        $dados = ['nome' => $nome, 'tipo' => $tipo, 'ativo' => $ativo, 'ordem' => $ordem];
        if ($id > 0) {
            $existente = movCategoriaBuscar($id);
            if (!$existente) mcFalhar('Categoria não encontrada.', 404);
            movCategoriaAtualizar($id, $dados);
            mcResponder(['ok' => true, 'mensagem' => 'Categoria atualizada.', 'id' => $id]);
        }

        $novoId = movCategoriaCriar($dados);
        mcResponder(['ok' => true, 'mensagem' => 'Categoria criada.', 'id' => $novoId], 201);
    }

    if ($acao === 'excluir_categoria') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) mcFalhar('Registro inválido.', 422);
        $existente = movCategoriaBuscar($id);
        if (!$existente) mcFalhar('Categoria não encontrada.', 404);
        movCategoriaExcluir($id);
        mcResponder(['ok' => true, 'mensagem' => 'Categoria excluída.']);
    }

    if ($acao === 'salvar_subcategoria') {
        $id = (int) ($_POST['id'] ?? 0);
        $categoriaId = (int) ($_POST['categoria_id'] ?? 0);
        $nome = trim((string) ($_POST['nome'] ?? ''));
        $ativo = isset($_POST['ativo']) && (string) $_POST['ativo'] === '0' ? 0 : 1;
        $ordem = (int) ($_POST['ordem'] ?? 0);

        if ($categoriaId <= 0 || !movCategoriaBuscar($categoriaId)) {
            mcFalhar('Selecione uma categoria válida.', 422);
        }
        if ($nome === '' || mb_strlen($nome) > 80) {
            mcFalhar('Informe o nome da subcategoria (até 80 caracteres).', 422);
        }
        if ($ordem < 0) $ordem = 0;

        $dados = ['categoria_id' => $categoriaId, 'nome' => $nome, 'ativo' => $ativo, 'ordem' => $ordem];
        if ($id > 0) {
            $existente = movSubcategoriaBuscar($id);
            if (!$existente) mcFalhar('Subcategoria não encontrada.', 404);
            movSubcategoriaAtualizar($id, $dados);
            mcResponder(['ok' => true, 'mensagem' => 'Subcategoria atualizada.', 'id' => $id]);
        }

        $novoId = movSubcategoriaCriar($dados);
        mcResponder(['ok' => true, 'mensagem' => 'Subcategoria criada.', 'id' => $novoId], 201);
    }

    if ($acao === 'excluir_subcategoria') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) mcFalhar('Registro inválido.', 422);
        $existente = movSubcategoriaBuscar($id);
        if (!$existente) mcFalhar('Subcategoria não encontrada.', 404);
        movSubcategoriaExcluir($id);
        mcResponder(['ok' => true, 'mensagem' => 'Subcategoria excluída.']);
    }

    mcFalhar('Ação não encontrada.', 404);
} catch (RuntimeException $e) {
    mcFalhar($e->getMessage(), 409);
} catch (Throwable $erro) {
    error_log('[MovimentoCategoria AJAX] ' . $erro->getMessage());
    mcFalhar('Não foi possível processar a solicitação.', 500);
}
