<?php
declare(strict_types=1);

/**
 * Endpoint AJAX - Catálogo de Treinos (Grupos, Equipamentos, Exercícios)
 */
require_once __DIR__ . '/../configuracao/conexao.php';
require_once __DIR__ . '/../model/treino_catalogo.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function tcResponder(array $dados, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function tcFalhar(string $mensagem, int $status = 400): void
{
    tcResponder(['ok' => false, 'mensagem' => $mensagem], $status);
}

function tcLerIdPositivo(mixed $valor): ?int
{
    if ($valor === null || $valor === '') {
        return null;
    }
    if (is_int($valor)) {
        return $valor > 0 ? $valor : null;
    }
    if (is_string($valor) && ctype_digit(trim($valor))) {
        $id = (int) trim($valor);
        return $id > 0 ? $id : null;
    }
    return null;
}

function tcExigirIdPositivo(mixed $valor, string $mensagem): int
{
    $id = tcLerIdPositivo($valor);
    if ($id === null) {
        tcFalhar($mensagem, 422);
    }
    return $id;
}

function tcLerFlag(mixed $valor, string $campo): int
{
    if ($valor === null || $valor === '') {
        return 0;
    }
    if ($valor === 1 || $valor === '1' || $valor === true || $valor === 'true' || $valor === 'on') {
        return 1;
    }
    if ($valor === 0 || $valor === '0' || $valor === false || $valor === 'false' || $valor === 'off') {
        return 0;
    }
    tcFalhar('Valor inválido para "' . $campo . '". Use 0 ou 1.', 422);
    return 0;
}

function tcLerFlagOpcional(mixed $valor, string $campo, int $padrao): int
{
    if ($valor === null || $valor === '') {
        return $padrao;
    }
    return tcLerFlag($valor, $campo);
}

function tcLerOrdem(mixed $valor): int
{
    if ($valor === null || $valor === '') {
        return 0;
    }
    if (is_int($valor)) {
        return $valor >= 0 ? $valor : 0;
    }
    if (is_string($valor) && preg_match('/^-?\d+$/', trim($valor))) {
        $n = (int) trim($valor);
        return $n >= 0 ? $n : 0;
    }
    return 0;
}

/**
 * @return int[]
 */
function tcLerIdsArray(mixed $valor): array
{
    if (!is_array($valor)) {
        return [];
    }
    $ids = [];
    foreach ($valor as $item) {
        $id = tcLerIdPositivo($item);
        if ($id !== null) {
            $ids[$id] = $id;
        }
    }
    return array_values($ids);
}

function tcValidarNome(string $nome, int $max, string $rotulo): string
{
    $nome = trim($nome);
    if ($nome === '' || mb_strlen($nome) > $max) {
        tcFalhar('Informe o ' . $rotulo . ' (até ' . $max . ' caracteres).', 422);
    }
    return $nome;
}

function tcGarantirGrupoExiste(int $id): void
{
    if (!treinoGrupoBuscar($id)) {
        tcFalhar('Grupo muscular não encontrado.', 404);
    }
}

function tcGarantirEquipamentoExiste(int $id): void
{
    if (!treinoEquipamentoBuscar($id)) {
        tcFalhar('Equipamento não encontrado.', 404);
    }
}

function tcGarantirExercicioExiste(int $id): void
{
    if (!treinoExercicioBuscar($id)) {
        tcFalhar('Exercício não encontrado.', 404);
    }
}

/**
 * @param int[] $ids
 */
function tcValidarEquipamentosIds(array $ids): void
{
    foreach ($ids as $id) {
        $stmt = db()->prepare('SELECT id FROM tb_treino_equipamento WHERE id = :id LIMIT 1');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
            tcFalhar('Equipamento vinculado inválido (ID ' . $id . ').', 422);
        }
    }
}

/**
 * @param int[] $ids
 */
function tcValidarGruposIds(array $ids): void
{
    foreach ($ids as $id) {
        $stmt = db()->prepare('SELECT id FROM tb_treino_grupo_muscular WHERE id = :id LIMIT 1');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
            tcFalhar('Grupo muscular vinculado inválido (ID ' . $id . ').', 422);
        }
    }
}

/**
 * @param int[] $ids
 */
function tcValidarMusculosIds(array $ids): void
{
    $mapa = tcMapaMusculosExistentes($ids);
    foreach ($ids as $id) {
        if (!isset($mapa[$id])) {
            tcFalhar('Músculo vinculado inválido (ID ' . $id . ').', 422);
        }
    }
}

/**
 * @param int[] $ids
 * @return array<int,true>
 */
function tcMapaMusculosExistentes(array $ids): array
{
    $mapa = [];
    if ($ids === []) {
        return $mapa;
    }
    $placeholders = [];
    $params = [];
    $i = 0;
    foreach ($ids as $id) {
        $ph = ':m' . $i;
        $placeholders[] = $ph;
        $params[$ph] = $id;
        $i++;
    }
    $stmt = db()->prepare('SELECT id FROM tb_treino_musculo WHERE id IN (' . implode(', ', $placeholders) . ')');
    foreach ($params as $ph => $id) {
        $stmt->bindValue($ph, $id, PDO::PARAM_INT);
    }
    $stmt->execute();
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $id) {
        $mapa[(int) $id] = true;
    }
    return $mapa;
}

/**
 * @return array<int, array{musculo_id:int,papel:string,intensidade:int}>
 */
function tcLerMusculosExercicio(): array
{
    $primarios = tcLerIdsArray($_POST['musculos_primarios'] ?? []);
    $secundarios = tcLerIdsArray($_POST['musculos_secundarios'] ?? []);

    $intersecao = array_intersect($primarios, $secundarios);
    if ($intersecao !== []) {
        tcFalhar('Um músculo não pode ser primário e secundário ao mesmo tempo.', 422);
    }

    $todos = array_values(array_unique(array_merge($primarios, $secundarios)));
    $mapaExistentes = tcMapaMusculosExistentes($todos);
    foreach ($todos as $mid) {
        if (!isset($mapaExistentes[$mid])) {
            tcFalhar('Músculo inválido (ID ' . $mid . ').', 422);
        }
    }

    $intensidadesRaw = $_POST['intensidades'] ?? [];
    if (!is_array($intensidadesRaw)) {
        $intensidadesRaw = [];
    }

    $musculos = [];
    foreach ($primarios as $mid) {
        $intensidadesRawMid = $intensidadesRaw[$mid] ?? $intensidadesRaw[(string) $mid] ?? null;
        $intensidade = tcLerIntensidade($intensidadesRawMid, $mid);
        $musculos[] = ['musculo_id' => $mid, 'papel' => 'primario', 'intensidade' => $intensidade];
    }
    foreach ($secundarios as $mid) {
        $intensidadesRawMid = $intensidadesRaw[$mid] ?? $intensidadesRaw[(string) $mid] ?? null;
        $intensidade = tcLerIntensidade($intensidadesRawMid, $mid);
        $musculos[] = ['musculo_id' => $mid, 'papel' => 'secundario', 'intensidade' => $intensidade];
    }

    return $musculos;
}

function tcLerIntensidade(mixed $valor, int $musculoId): int
{
    if ($valor === null || $valor === '') {
        return 0;
    }
    if (is_int($valor)) {
        $n = $valor;
    } elseif (is_string($valor) && preg_match('/^-?\d+$/', trim($valor))) {
        $n = (int) trim($valor);
    } else {
        tcFalhar('Intensidade inválida para o músculo ID ' . $musculoId . '.', 422);
        return 0;
    }
    if ($n < 0 || $n > 10) {
        tcFalhar('Intensidade deve estar entre 0 e 10 (músculo ID ' . $musculoId . ').', 422);
    }
    return $n;
}

$acao = (string) ($_REQUEST['acao'] ?? '');
$metodo = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));

try {
    if ($acao === 'opcoes') {
        if ($metodo !== 'GET') {
            tcFalhar('Método não permitido.', 405);
        }
        $grupoId = tcLerIdPositivo($_GET['grupo_id'] ?? null);
        $equipamentoId = tcLerIdPositivo($_GET['equipamento_id'] ?? null);
        $opcoes = treinoOpcoesFiltro($grupoId, $equipamentoId);
        tcResponder([
            'ok' => true,
            'grupos' => $opcoes['grupos'],
            'equipamentos' => $opcoes['equipamentos'],
            'todos_grupos' => $opcoes['todos_grupos'] ?? $opcoes['grupos'],
            'todos_equipamentos' => $opcoes['todos_equipamentos'] ?? $opcoes['equipamentos'],
            'musculos' => $opcoes['musculos'],
            'vinculos' => $opcoes['vinculos'],
        ]);
    }

    if ($acao === 'listar') {
        if ($metodo !== 'GET') {
            tcFalhar('Método não permitido.', 405);
        }
        $filtros = [
            'grupo_id' => $_GET['grupo_id'] ?? null,
            'equipamento_id' => $_GET['equipamento_id'] ?? null,
            'com_carga' => $_GET['com_carga'] ?? '',
            'com_tempo' => $_GET['com_tempo'] ?? '',
            'busca' => (string) ($_GET['busca'] ?? ''),
        ];
        // Valida filtros simples
        if ($filtros['com_carga'] !== '' && $filtros['com_carga'] !== null
            && !in_array((string) $filtros['com_carga'], ['0', '1'], true)) {
            tcFalhar('Filtro com_carga inválido.', 422);
        }
        if ($filtros['com_tempo'] !== '' && $filtros['com_tempo'] !== null
            && !in_array((string) $filtros['com_tempo'], ['0', '1'], true)) {
            tcFalhar('Filtro com_tempo inválido.', 422);
        }

        $exercicios = treinoExercicioListar($filtros);
        tcResponder([
            'ok' => true,
            'exercicios' => $exercicios,
        ]);
    }

    if ($metodo !== 'POST') {
        tcFalhar('Método não permitido.', 405);
    }

    $token = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!csrfValidar($token)) {
        tcFalhar('Sessão expirada. Atualize a página e tente novamente.', 419);
    }
    encerrarSessaoLeitura();

    if ($acao === 'salvar_grupo') {
        $id = tcLerIdPositivo($_POST['id'] ?? null) ?? 0;
        $nome = tcValidarNome((string) ($_POST['nome'] ?? ''), 80, 'nome do grupo muscular');
        $descricaoRaw = trim((string) ($_POST['descricao'] ?? ''));
        if (mb_strlen($descricaoRaw) > 255) {
            tcFalhar('A descrição do grupo muscular deve ter no máximo 255 caracteres.', 422);
        }
        $descricao = $descricaoRaw === '' ? null : $descricaoRaw;
        $ativo = tcLerFlagOpcional($_POST['ativo'] ?? null, 'ativo', 1);
        $ordem = tcLerOrdem($_POST['ordem'] ?? null);
        $equipamentos = tcLerIdsArray($_POST['equipamentos'] ?? []);
        tcValidarEquipamentosIds($equipamentos);
        $musculosGrupo = tcLerIdsArray($_POST['musculos'] ?? []);
        tcValidarMusculosIds($musculosGrupo);

        $dados = [
            'nome' => $nome,
            'descricao' => $descricao,
            'ativo' => $ativo,
            'ordem' => $ordem,
            'equipamentos' => $equipamentos,
            'musculos' => $musculosGrupo,
        ];

        if ($id > 0) {
            tcGarantirGrupoExiste($id);
            treinoGrupoAtualizar($id, $dados);
            tcResponder(['ok' => true, 'id' => $id, 'mensagem' => 'Grupo muscular atualizado.']);
        }

        $novoId = treinoGrupoCriar($dados);
        tcResponder(['ok' => true, 'id' => $novoId, 'mensagem' => 'Grupo muscular criado.'], 201);
    }

    if ($acao === 'salvar_equipamento') {
        $id = tcLerIdPositivo($_POST['id'] ?? null) ?? 0;
        $nome = tcValidarNome((string) ($_POST['nome'] ?? ''), 80, 'nome do equipamento');
        $descricaoRaw = trim((string) ($_POST['descricao'] ?? ''));
        if (mb_strlen($descricaoRaw) > 255) {
            tcFalhar('A descrição do equipamento deve ter no máximo 255 caracteres.', 422);
        }
        $descricao = $descricaoRaw === '' ? null : $descricaoRaw;
        $ativo = tcLerFlagOpcional($_POST['ativo'] ?? null, 'ativo', 1);
        $ordem = tcLerOrdem($_POST['ordem'] ?? null);
        $grupos = tcLerIdsArray($_POST['grupos_musculares'] ?? []);
        tcValidarGruposIds($grupos);

        $dados = [
            'nome' => $nome,
            'descricao' => $descricao,
            'ativo' => $ativo,
            'ordem' => $ordem,
            'grupos_musculares' => $grupos,
        ];

        if ($id > 0) {
            tcGarantirEquipamentoExiste($id);
            treinoEquipamentoAtualizar($id, $dados);
            tcResponder(['ok' => true, 'id' => $id, 'mensagem' => 'Equipamento atualizado.']);
        }

        $novoId = treinoEquipamentoCriar($dados);
        tcResponder(['ok' => true, 'id' => $novoId, 'mensagem' => 'Equipamento criado.'], 201);
    }

    if ($acao === 'salvar_exercicio') {
        $id = tcLerIdPositivo($_POST['id'] ?? null) ?? 0;
        $nome = tcValidarNome((string) ($_POST['nome'] ?? ''), 120, 'nome do exercício');

        $grupoMuscularId = tcLerIdPositivo($_POST['grupo_muscular_id'] ?? null);
        if ($grupoMuscularId !== null) {
            tcGarantirGrupoExiste($grupoMuscularId);
        }

        $equipamentoId = tcLerIdPositivo($_POST['equipamento_id'] ?? null);
        if ($equipamentoId !== null) {
            tcGarantirEquipamentoExiste($equipamentoId);
        }

        $carga = tcLerFlagOpcional($_POST['carga'] ?? null, 'carga', 0);
        $repeticoes = tcLerFlagOpcional($_POST['repeticoes'] ?? null, 'repeticoes', 0);
        $tempo = tcLerFlagOpcional($_POST['tempo'] ?? null, 'tempo', 0);
        $distancia = tcLerFlagOpcional($_POST['distancia'] ?? null, 'distancia', 0);
        $series = tcLerFlagOpcional($_POST['series'] ?? null, 'series', 0);
        $ativo = tcLerFlagOpcional($_POST['ativo'] ?? null, 'ativo', 1);
        $ordem = tcLerOrdem($_POST['ordem'] ?? null);

        $usaGruposNovo = isset($_POST['usa_grupos']) && (string) $_POST['usa_grupos'] === '1';

        if ($usaGruposNovo) {
            $gruposPrimarios = tcLerIdsArray($_POST['grupos_primarios'] ?? []);
            $gruposSecundarios = tcLerIdsArray($_POST['grupos_secundarios'] ?? []);

            if ($grupoMuscularId !== null
                && !in_array($grupoMuscularId, $gruposPrimarios, true)
                && !in_array($grupoMuscularId, $gruposSecundarios, true)) {
                $gruposPrimarios[] = $grupoMuscularId;
            }
            $intersecaoGrupos = array_intersect($gruposPrimarios, $gruposSecundarios);
            if ($intersecaoGrupos !== []) {
                tcFalhar('Um grupo muscular não pode ser primário e secundário ao mesmo tempo.', 422);
            }
            $todosGrupos = array_values(array_unique(array_merge($gruposPrimarios, $gruposSecundarios)));
            tcValidarGruposIds($todosGrupos);

            $gruposPayload = [];
            foreach ($gruposPrimarios as $gid) {
                $gruposPayload[] = ['grupo_id' => $gid, 'papel' => 'primario'];
            }
            foreach ($gruposSecundarios as $gid) {
                $gruposPayload[] = ['grupo_id' => $gid, 'papel' => 'secundario'];
            }

            $mapaGrupoMusculos = treinoGrupoMapearMusculosPorGrupo($todosGrupos);
            $musculosPorId = [];
            foreach ($gruposPrimarios as $gid) {
                foreach ($mapaGrupoMusculos[$gid] ?? [] as $mid) {
                    $musculosPorId[$mid] = 'primario';
                }
            }
            foreach ($gruposSecundarios as $gid) {
                foreach ($mapaGrupoMusculos[$gid] ?? [] as $mid) {
                    if (!isset($musculosPorId[$mid])) {
                        $musculosPorId[$mid] = 'secundario';
                    }
                }
            }

            $intensidadesRaw = $_POST['intensidades'] ?? [];
            if (!is_array($intensidadesRaw)) {
                $intensidadesRaw = [];
            }
            $musculos = [];
            foreach ($musculosPorId as $mid => $papelMusculo) {
                $raw = $intensidadesRaw[$mid] ?? $intensidadesRaw[(string) $mid] ?? null;
                $intensidade = tcLerIntensidade($raw, (int) $mid);
                $musculos[] = ['musculo_id' => (int) $mid, 'papel' => $papelMusculo, 'intensidade' => $intensidade];
            }

            if ($grupoMuscularId === null) {
                $grupoMuscularId = $gruposPrimarios[0] ?? $gruposSecundarios[0] ?? null;
            }

            $dados = [
                'nome' => $nome,
                'grupo_muscular_id' => $grupoMuscularId,
                'equipamento_id' => $equipamentoId,
                'carga' => $carga,
                'repeticoes' => $repeticoes,
                'tempo' => $tempo,
                'distancia' => $distancia,
                'series' => $series,
                'ativo' => $ativo,
                'ordem' => $ordem,
                'grupos' => $gruposPayload,
                'musculos' => $musculos,
            ];
        } else {
            $musculos = tcLerMusculosExercicio();
            $dados = [
                'nome' => $nome,
                'grupo_muscular_id' => $grupoMuscularId,
                'equipamento_id' => $equipamentoId,
                'carga' => $carga,
                'repeticoes' => $repeticoes,
                'tempo' => $tempo,
                'distancia' => $distancia,
                'series' => $series,
                'ativo' => $ativo,
                'ordem' => $ordem,
                'grupos' => $grupoMuscularId !== null ? [['grupo_id' => $grupoMuscularId, 'papel' => 'primario']] : [],
                'musculos' => $musculos,
            ];
        }

        if ($id > 0) {
            tcGarantirExercicioExiste($id);
            treinoExercicioAtualizar($id, $dados);
            tcResponder(['ok' => true, 'id' => $id, 'mensagem' => 'Exercício atualizado.']);
        }

        $novoId = treinoExercicioCriar($dados);
        tcResponder(['ok' => true, 'id' => $novoId, 'mensagem' => 'Exercício criado.'], 201);
    }

    if ($acao === 'excluir_grupo') {
        $id = tcExigirIdPositivo($_POST['id'] ?? null, 'Registro inválido.');
        tcGarantirGrupoExiste($id);
        treinoGrupoExcluir($id);
        tcResponder(['ok' => true, 'mensagem' => 'Grupo muscular excluído.']);
    }

    if ($acao === 'excluir_equipamento') {
        $id = tcExigirIdPositivo($_POST['id'] ?? null, 'Registro inválido.');
        tcGarantirEquipamentoExiste($id);
        treinoEquipamentoExcluir($id);
        tcResponder(['ok' => true, 'mensagem' => 'Equipamento excluído.']);
    }

    if ($acao === 'excluir_exercicio') {
        $id = tcExigirIdPositivo($_POST['id'] ?? null, 'Registro inválido.');
        tcGarantirExercicioExiste($id);
        treinoExercicioExcluir($id);
        tcResponder(['ok' => true, 'mensagem' => 'Exercício excluído.']);
    }

    tcFalhar('Ação não encontrada.', 404);
} catch (PDOException $e) {
    $sqlState = (string) $e->getCode();
    $driverCode = (int) ($e->errorInfo[1] ?? 0);
    // 23000/1451: restrição de FK (registro referenciado)
    if ($sqlState === '23000' || $driverCode === 1451) {
        tcFalhar('Não é possível concluir: o registro está vinculado a outros dados.', 409);
    }
    error_log('[TreinoCatalogo AJAX] ' . $e->getMessage());
    tcFalhar('Não foi possível processar a solicitação.', 500);
} catch (RuntimeException $e) {
    tcFalhar($e->getMessage(), 409);
} catch (Throwable $erro) {
    error_log('[TreinoCatalogo AJAX] ' . $erro->getMessage());
    tcFalhar('Não foi possível processar a solicitação.', 500);
}
