<?php
declare(strict_types=1);

/**
 * Endpoint AJAX do módulo Treinos > Minhas Rotinas / Sessões.
 * Retorna JSON no padrão do projeto.
 */

require_once __DIR__ . '/../configuracao/conexao.php';
require_once __DIR__ . '/../model/treino_rotina.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

if (!function_exists('trResponder')) {
    function trResponder(array $dados, int $status = 200): void
    {
        http_response_code($status);
        echo json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}

if (!function_exists('trFalhar')) {
    function trFalhar(string $mensagem, int $status = 400): void
    {
        trResponder([
            'ok' => false,
            'mensagem' => $mensagem,
        ], $status);
    }
}

if (!function_exists('trLerJsonBody')) {
    function trLerJsonBody(): array
    {
        $contentType = (string) ($_SERVER['CONTENT_TYPE'] ?? $_SERVER['HTTP_CONTENT_TYPE'] ?? '');
        if (stripos($contentType, 'application/json') === false) {
            return [];
        }
        $raw = file_get_contents('php://input');
        if (!is_string($raw) || trim($raw) === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }
}

if (!function_exists('trEntrada')) {
    function trEntrada(): array
    {
        static $dados = null;
        if (is_array($dados)) {
            return $dados;
        }
        $json = trLerJsonBody();
        // POST tem precedência sobre JSON para compatibilidade com form-encoded.
        $dados = array_merge($json, $_POST);
        return $dados;
    }
}

if (!function_exists('trInt')) {
    function trInt(mixed $valor): ?int
    {
        if ($valor === null || $valor === '') {
            return null;
        }
        if (is_int($valor)) {
            return $valor;
        }
        if (is_string($valor) && preg_match('/^-?\d+$/', trim($valor))) {
            return (int) trim($valor);
        }
        return null;
    }
}

if (!function_exists('trObrigatorioInt')) {
    function trObrigatorioInt(mixed $valor, string $campo): int
    {
        $n = trInt($valor);
        if ($n === null || $n <= 0) {
            trFalhar($campo . ' inválido.', 422);
        }
        return $n;
    }
}

$acao = (string) ($_REQUEST['acao'] ?? '');
$metodo = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));

try {
    if ($acao === 'listar') {
        $rotinas = treinoRotinaListar(false);
        // Garante shape do contrato
        $out = [];
        foreach ($rotinas as $r) {
            $out[] = [
                'id' => (int) $r['id'],
                'nome' => (string) $r['nome'],
                'descricao' => $r['descricao'] ?? null,
                'ativo' => (int) ($r['ativo'] ?? 0),
                'total_exercicios' => (int) ($r['total_exercicios'] ?? 0),
                'ultima_execucao_em' => $r['ultima_execucao_em'] ?? null,
                'em_execucao' => (int) ($r['em_execucao'] ?? 0),
            ];
        }
        trResponder(['ok' => true, 'rotinas' => $out]);
    }

    if ($acao === 'obter') {
        $id = trInt($_GET['id'] ?? null);
        if ($id === null || $id <= 0) {
            trFalhar('Rotina inválida.', 422);
        }
        $detalhe = treinoRotinaDetalhes($id);
        if (!$detalhe) {
            trFalhar('Rotina não encontrada.', 404);
        }
        trResponder([
            'ok' => true,
            'rotina' => $detalhe['rotina'],
            'exercicios' => $detalhe['exercicios'],
            'sessoes' => $detalhe['sessoes'],
            'sessao_ativa' => $detalhe['sessao_ativa'] ?? null,
        ]);
    }

    if ($acao === 'listar_sessoes') {
        $sessoes = treinoSessaoListar();
        trResponder(['ok' => true, 'sessoes' => $sessoes]);
    }

    if ($acao === 'obter_sessao') {
        $id = trInt($_GET['id'] ?? null);
        if ($id === null || $id <= 0) {
            trFalhar('Sessão inválida.', 422);
        }
        $detalhe = treinoSessaoDetalhes($id);
        if (!$detalhe) {
            trFalhar('Sessão não encontrada.', 404);
        }
        trResponder([
            'ok' => true,
            'sessao' => $detalhe['sessao'],
            'exercicios' => $detalhe['exercicios'],
        ]);
    }

    if ($metodo !== 'POST') {
        trFalhar('Método não permitido.', 405);
    }

    $token = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!csrfValidar($token)) {
        trFalhar('Sessão expirada. Atualize a página e tente novamente.', 419);
    }
    encerrarSessaoLeitura();

    $dados = trEntrada();

    if ($acao === 'salvar_rotina') {
        $id = trInt($dados['id'] ?? null);
        $nome = trim((string) ($dados['nome'] ?? ''));
        if ($nome === '') {
            trFalhar('Informe o nome da rotina.', 422);
        }
        if (strlen($nome) > 160) {
            trFalhar('O nome da rotina deve ter até 160 caracteres.', 422);
        }

        $payload = [
            'nome' => $nome,
            'descricao' => $dados['descricao'] ?? null,
            'ativo' => $dados['ativo'] ?? 1,
            'usuario_id' => $dados['usuario_id'] ?? null,
        ];
        if (array_key_exists('exercicios', $dados)) {
            $payload['exercicios'] = is_array($dados['exercicios']) ? $dados['exercicios'] : [];
        }

        if ($id !== null && $id > 0) {
            $existente = treinoRotinaBuscar($id);
            if (!$existente) {
                trFalhar('Rotina não encontrada.', 404);
            }
            treinoRotinaAtualizar($id, $payload);
            trResponder(['ok' => true, 'id' => $id, 'mensagem' => 'Rotina atualizada.']);
        }

        $novoId = treinoRotinaCriar($payload);
        trResponder(['ok' => true, 'id' => $novoId, 'mensagem' => 'Rotina criada.'], 201);
    }

    if ($acao === 'excluir_rotina') {
        $id = trObrigatorioInt($dados['id'] ?? null, 'Rotina');
        if (!treinoRotinaBuscar($id)) {
            trFalhar('Rotina não encontrada.', 404);
        }
        treinoRotinaExcluir($id);
        trResponder(['ok' => true, 'mensagem' => 'Rotina excluída.']);
    }

    if ($acao === 'substituir_exercicio') {
        $id = trObrigatorioInt($dados['id'] ?? null, 'Exercício da rotina');
        $exercicioId = trObrigatorioInt($dados['exercicio_id'] ?? null, 'Exercício');
        if (!treinoRotinaExercicioBuscarVinculo($id)) {
            trFalhar('Exercício da rotina não encontrado.', 404);
        }
        treinoRotinaExercicioSubstituir($id, $exercicioId);
        trResponder(['ok' => true, 'mensagem' => 'Exercício substituído.']);
    }

    if ($acao === 'remover_exercicio') {
        $id = trObrigatorioInt($dados['id'] ?? null, 'Exercício da rotina');
        if (!treinoRotinaExercicioRemover($id)) {
            trFalhar('Exercício da rotina não encontrado.', 404);
        }
        trResponder(['ok' => true, 'mensagem' => 'Exercício removido da rotina.']);
    }

    if ($acao === 'excluir_serie') {
        $id = trObrigatorioInt($dados['id'] ?? null, 'Série');
        $rotinaExercicioId = trInt($dados['rotina_exercicio_id'] ?? null);
        if (!treinoRotinaSerieExcluir($id, $rotinaExercicioId !== null && $rotinaExercicioId > 0 ? $rotinaExercicioId : null)) {
            trFalhar('Série não encontrada.', 404);
        }
        trResponder(['ok' => true, 'mensagem' => 'Série removida.']);
    }

    if ($acao === 'adicionar_exercicio') {
        $rotinaId = trObrigatorioInt($dados['rotina_id'] ?? null, 'Rotina');
        $exercicioId = trObrigatorioInt($dados['exercicio_id'] ?? null, 'Exercício');
        $ordem = trInt($dados['ordem'] ?? 0);
        if ($ordem === null || $ordem < 0) {
            trFalhar('Ordem deve ser maior ou igual a zero.', 422);
        }
        $observacao = isset($dados['observacao']) ? (string) $dados['observacao'] : null;

        $id = treinoRotinaExercicioAdicionar($rotinaId, $exercicioId, $ordem, $observacao);
        trResponder(['ok' => true, 'id' => $id, 'mensagem' => 'Exercício adicionado à rotina.'], 201);
    }

    if ($acao === 'substituir_exercicio_sessao') {
        $sessaoExercicioId = trObrigatorioInt($dados['sessao_exercicio_id'] ?? null, 'Exercício da sessão');
        $exercicioId = trObrigatorioInt($dados['exercicio_id'] ?? null, 'Exercício');
        if (!treinoSessaoExercicioBuscar($sessaoExercicioId)) {
            trFalhar('Exercício da sessão não encontrado.', 404);
        }
        treinoSessaoExercicioSubstituir($sessaoExercicioId, $exercicioId);
        trResponder(['ok' => true, 'mensagem' => 'Exercício substituído no treino.']);
    }

    if ($acao === 'excluir_serie_sessao') {
        $id = trObrigatorioInt($dados['id'] ?? null, 'Série');
        $sessaoExercicioId = trInt($dados['sessao_exercicio_id'] ?? null);
        if (!treinoSessaoSerieExcluir($id, $sessaoExercicioId !== null && $sessaoExercicioId > 0 ? $sessaoExercicioId : null)) {
            trFalhar('Série do treino não encontrada.', 404);
        }
        trResponder(['ok' => true, 'mensagem' => 'Série removida do treino.']);
    }

    if ($acao === 'salvar_serie') {
        $rotinaExercicioId = trObrigatorioInt($dados['rotina_exercicio_id'] ?? null, 'Exercício da rotina');
        $numero = trInt($dados['numero'] ?? null);
        if ($numero === null || $numero <= 0) {
            trFalhar('Número da série deve ser maior que zero.', 422);
        }
        $tipo = (string) ($dados['tipo'] ?? 'normal');

        $idSerie = treinoRotinaSerieSalvar([
            'id' => $dados['id'] ?? null,
            'rotina_exercicio_id' => $rotinaExercicioId,
            'numero' => $numero,
            'tipo' => $tipo,
            'carga' => $dados['carga'] ?? null,
            'repeticoes' => $dados['repeticoes'] ?? null,
            'tempo_segundos' => $dados['tempo_segundos'] ?? null,
            'distancia_m' => $dados['distancia_m'] ?? null,
            'descanso_segundos' => $dados['descanso_segundos'] ?? null,
        ]);

        trResponder(['ok' => true, 'id' => $idSerie, 'mensagem' => 'Série salva.']);
    }

    if ($acao === 'iniciar_sessao') {
        $rotinaId = trObrigatorioInt($dados['rotina_id'] ?? null, 'Rotina');
        $usuarioId = trInt($dados['usuario_id'] ?? null);
        $observacao = isset($dados['observacao']) ? (string) $dados['observacao'] : null;

        $sessaoId = treinoSessaoIniciar($rotinaId, $usuarioId, $observacao);
        trResponder(['ok' => true, 'id' => $sessaoId, 'mensagem' => 'Sessão iniciada.'], 201);
    }

    if ($acao === 'registrar_serie') {
        $sessaoExercicioId = trObrigatorioInt($dados['sessao_exercicio_id'] ?? null, 'Exercício da sessão');
        $numero = trInt($dados['numero'] ?? null);
        if ($numero === null || $numero <= 0) {
            trFalhar('Número da série deve ser maior que zero.', 422);
        }
        $tipo = (string) ($dados['tipo'] ?? 'normal');

        $idSerie = treinoSessaoSerieSalvar([
            'id' => $dados['id'] ?? null,
            'sessao_exercicio_id' => $sessaoExercicioId,
            'numero' => $numero,
            'tipo' => $tipo,
            'carga' => $dados['carga'] ?? null,
            'repeticoes' => $dados['repeticoes'] ?? null,
            'tempo_segundos' => $dados['tempo_segundos'] ?? null,
            'distancia_m' => $dados['distancia_m'] ?? null,
            'descanso_segundos' => $dados['descanso_segundos'] ?? null,
            'concluida' => $dados['concluida'] ?? null,
        ]);

        trResponder(['ok' => true, 'id' => $idSerie, 'mensagem' => 'Série registrada.']);
    }

    if ($acao === 'finalizar_sessao') {
        $sessaoId = trObrigatorioInt($dados['sessao_id'] ?? null, 'Sessão');
        $finalizada = treinoSessaoFinalizar($sessaoId);
        $mensagem = $finalizada ? 'Sessão finalizada.' : 'Sessão já estava finalizada.';
        trResponder(['ok' => true, 'mensagem' => $mensagem]);
    }

    trFalhar('Ação não encontrada.', 404);
} catch (InvalidArgumentException $e) {
    trFalhar($e->getMessage(), 422);
} catch (PDOException $e) {
    error_log('[Treino Rotina AJAX] Falha de integridade PDO ' . $e->getCode());
    trFalhar('Não foi possível concluir: existem registros vinculados ou dados duplicados.', 409);
} catch (RuntimeException $e) {
    // Conflitos de unicidade / regras de negócio mapeadas como conflito
    trFalhar($e->getMessage(), 409);
} catch (Throwable $e) {
    error_log('[Treino Rotina AJAX] ' . $e->getMessage());
    trFalhar('Não foi possível processar a solicitação.', 500);
}
