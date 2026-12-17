<?php
require dirname(__DIR__) . '/bd/ligacao.php';

if (!isset($_SESSION['utilizador']['email'])) {
    header('Location: ../entrar.php');
    exit;
}

// Ir sempre buscar os dados atualizados do utilizador à base de dados
$stmtUser = $bd->prepare("SELECT * FROM utilizadores WHERE LOWER(email) = LOWER(?) LIMIT 1");
$stmtUser->execute([trim($_SESSION['utilizador']['email'])]);
$utilizadorAtual = $stmtUser->fetch();

if (!$utilizadorAtual) {
    $_SESSION = [];
    session_destroy();
    header('Location: ../entrar.php');
    exit;
}

// Atualiza a sessão com os valores corretos da BD
$_SESSION['utilizador'] = $utilizadorAtual;

$tipoUser = $utilizadorAtual['tipo'] ?? 'cliente';
$isAdminSite = ($tipoUser === 'admin');
$restauranteId = ($utilizadorAtual['restaurante_id'] !== null && $utilizadorAtual['restaurante_id'] !== '')
    ? (int)$utilizadorAtual['restaurante_id']
    : null;

// Permitir apenas admin geral ou contas de restaurante com restaurante_id válido
if (!$isAdminSite && ($tipoUser !== 'restaurante' || $restauranteId === null || $restauranteId <= 0)) {
    header('Location: ../index.php');
    exit;
}