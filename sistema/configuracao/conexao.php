<?php
/**
 * Conexão PDO e utilitários de sessão/CSRF.
 *
 * As credenciais ficam em sistema/configuracao/.env e não devem ser
 * versionadas nem exibidas em respostas.
 */

if (!function_exists('appEnv')) {
    function appEnv(): array
    {
        static $config = null;

        if (is_array($config)) {
            return $config;
        }

        $config = [];
        $arquivo = __DIR__ . '/.env.php';

        if (!is_file($arquivo)) {
            $arquivo = __DIR__ . '/.env';
        }

        if (!is_file($arquivo)) {
            return $config;
        }

        $linhas = file($arquivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];

        foreach ($linhas as $linha) {
            $linha = trim($linha);

            if ($linha === '' || $linha[0] === '#' || strpos($linha, '=') === false) {
                continue;
            }

            [$chave, $valor] = explode('=', $linha, 2);
            $chave = trim($chave);
            $valor = trim($valor);

            $primeiro = substr($valor, 0, 1);
            $ultimo = substr($valor, -1);

            if (strlen($valor) >= 2 && (($primeiro === '"' && $ultimo === '"') || ($primeiro === "'" && $ultimo === "'"))) {
                $valor = substr($valor, 1, -1);
            }

            $config[$chave] = $valor;
        }

        return $config;
    }
}

if (!function_exists('db')) {
    function db(): PDO
    {
        static $pdo = null;

        if ($pdo instanceof PDO) {
            return $pdo;
        }

        $config = appEnv();

        $host = $config['DB_HOST'] ?? 'localhost';
        $nome = $config['DB_NAME'] ?? 'jw_admin';
        $usuario = $config['DB_USER'] ?? 'root';
        $senha = $config['DB_PASS'] ?? '';

        $dsn = 'mysql:host=' . $host . ';dbname=' . $nome . ';charset=utf8mb4';

        $pdo = new PDO($dsn, $usuario, $senha, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_TIMEOUT => 5,
        ]);

        return $pdo;
    }
}

if (!function_exists('iniciarSessao')) {
    function iniciarSessao(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $seguro = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => $seguro,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_start();
    }
}

if (!function_exists('csrfToken')) {
    function csrfToken(): string
    {
        iniciarSessao();

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('csrfValidar')) {
    function csrfValidar(?string $token): bool
    {
        iniciarSessao();

        return is_string($token)
            && $token !== ''
            && !empty($_SESSION['csrf_token'])
            && hash_equals($_SESSION['csrf_token'], $token);
    }
}

if (!function_exists('encerrarSessaoLeitura')) {
    function encerrarSessaoLeitura(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
    }
}
