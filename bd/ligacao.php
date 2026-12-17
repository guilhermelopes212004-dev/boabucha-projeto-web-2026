<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$bd = new PDO('sqlite:' . __DIR__ . '/boabucha.sqlite');
$bd->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$bd->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

// Bloquear contas de restaurante de aceder ao site principal e a outros restaurantes
if (isset($_SESSION['utilizador']) && ($_SESSION['utilizador']['tipo'] ?? '') === 'restaurante') {
    $scriptReal = realpath($_SERVER['SCRIPT_FILENAME'] ?? '') ?: ($_SERVER['SCRIPT_FILENAME'] ?? '');
    $raizReal = realpath(dirname(__DIR__)) ?: dirname(__DIR__);
    $scriptNorm = str_replace('\\', '/', $scriptReal);
    $raizNorm = rtrim(str_replace('\\', '/', $raizReal), '/');

    if ($scriptNorm !== '' && stripos($scriptNorm, $raizNorm . '/') === 0) {
        $caminhoRelativo = substr($scriptNorm, strlen($raizNorm) + 1);
    } else {
        $caminhoRelativo = basename($_SERVER['SCRIPT_NAME'] ?? '');
    }

    $caminhoRelativoLower = strtolower($caminhoRelativo);
    $niveis = substr_count($caminhoRelativo, '/');
    $prefixo = str_repeat('../', $niveis);

    // Permitir sempre terminar sessão e correr a inicialização da BD
    if (!in_array($caminhoRelativoLower, ['sair.php', 'bd/criar-bd.php'], true)) {
        $restId = (int)($_SESSION['utilizador']['restaurante_id'] ?? 0);

        if (isset($_SESSION['utilizador']['email'])) {
            try {
                $stmtRestUser = $bd->prepare("SELECT * FROM utilizadores WHERE LOWER(email) = LOWER(?) LIMIT 1");
                $stmtRestUser->execute([trim($_SESSION['utilizador']['email'])]);
                $userAtual = $stmtRestUser->fetch();

                if (!$userAtual || ($userAtual['tipo'] ?? '') !== 'restaurante') {
                    $_SESSION = [];
                    session_destroy();
                    header('Location: ' . $prefixo . 'entrar.php');
                    exit;
                }

                $_SESSION['utilizador'] = $userAtual;
                $restId = (int)($userAtual['restaurante_id'] ?? 0);
            } catch (Exception $e) {
                // Ignora se a tabela ainda não existir
            }
        }

        $paginasPermitidasPorRestaurante = [
            1 => 'solar-do-bacalhau.php', // Solar do Bacalhau
            2 => 'italia.php',            // Italia
            4 => 'taberna.php',           // A Taberna
        ];

        if (!isset($paginasPermitidasPorRestaurante[$restId])) {
            $_SESSION = [];
            session_destroy();
            header('Location: ' . $prefixo . 'entrar.php');
            exit;
        }

        $rotasPermitidas = [
            'admin/index.php',
            $paginasPermitidasPorRestaurante[$restId],
        ];

        if (!in_array($caminhoRelativoLower, $rotasPermitidas, true)) {
            header('Location: ' . $prefixo . 'admin/index.php');
            exit;
        }
    }
}