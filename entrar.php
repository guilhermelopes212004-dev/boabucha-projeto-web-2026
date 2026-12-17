<?php
require __DIR__ . '/bd/ligacao.php';

$voltar = $_GET['voltar'] ?? 'index.php';
$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? 'login';

    if ($acao === 'login') {
        $email = trim($_POST['email'] ?? '');
        $password = trim($_POST['password'] ?? '');

        $stmt = $bd->prepare("SELECT * FROM utilizadores WHERE email = ? AND password = ?");
        $stmt->execute([$email, $password]);
        $user = $stmt->fetch();

        if ($user) {
            $_SESSION['utilizador'] = $user;
            if ($user['tipo'] === 'admin' || $user['tipo'] === 'restaurante') {
                header('Location: admin/index.php');
            } else {
                header('Location: ' . $voltar);
            }
            exit;
        } else {
            $erro = 'Email ou palavra-passe incorretos.';
        }
    } elseif ($acao === 'registar') {
        $nome = trim($_POST['nome'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = trim($_POST['password'] ?? '');

        if ($nome === '' || $email === '' || $password === '') {
            $erro = 'Preencha todos os campos para criar conta.';
        } else {
            try {
                $stmt = $bd->prepare("INSERT INTO utilizadores (nome, email, password, tipo) VALUES (?, ?, ?, 'cliente')");
                $stmt->execute([$nome, $email, $password]);

                $_SESSION['utilizador'] = [
                    'id' => $bd->lastInsertId(),
                    'nome' => $nome,
                    'email' => $email,
                    'tipo' => 'cliente'
                ];
                header('Location: ' . $voltar);
                exit;
            } catch (Exception $e) {
                $erro = 'Esse email já está registado.';
            }
        }
    }
}
?>
<!doctype html>
<html lang="pt-PT">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Entrar · Boa Bucha</title>
  <script src="https://cdn.tailwindcss.com/3.4.17"></script>
  <script src="js/menu.js" defer></script>
</head>
<body class="bg-slate-100 text-slate-900 flex flex-col min-h-screen">

  <?php require __DIR__ . '/inc/cabecalho.php'; ?>

  <main class="max-w-4xl mx-auto w-full px-4 py-10 flex-1">
    <?php if (isset($_GET['erro'])): ?>
      <p class="bg-amber-100 text-amber-900 text-sm p-3 rounded mb-6">Tem de iniciar sessão antes de fazer uma reserva.</p>
    <?php endif; ?>

    <?php if ($erro !== ''): ?>
      <p class="bg-red-100 text-red-700 text-sm p-3 rounded mb-6"><?= htmlspecialchars($erro) ?></p>
    <?php endif; ?>

    <div class="grid gap-8 md:grid-cols-2">
      <!-- Iniciar Sessão -->
      <div class="bg-white border border-slate-200 rounded-lg p-6">
        <h1 class="text-xl font-bold mb-4">Iniciar sessão</h1>
        <form method="post" class="flex flex-col gap-3 text-sm">
          <input type="hidden" name="acao" value="login">
          <div>
            <label class="block font-medium mb-1">Email *</label>
            <input type="email" name="email" required placeholder="cliente@boabucha.pt" class="w-full border border-slate-300 rounded px-3 py-2">
          </div>
          <div>
            <label class="block font-medium mb-1">Palavra-passe *</label>
            <input type="password" name="password" required placeholder="••••••" class="w-full border border-slate-300 rounded px-3 py-2">
          </div>
          <button type="submit" class="mt-2 bg-slate-900 text-white font-semibold py-2 rounded hover:bg-slate-700">
            Entrar
          </button>
        </form>
        <div class="mt-4 pt-3 border-t border-slate-100 text-xs text-slate-500 space-y-0.5">
          <p><strong>Cliente teste:</strong> cliente@boabucha.pt / 123456</p>
          <p><strong>Admin Solar do Bacalhau:</strong> solar@boabucha.pt / solar123</p>
          <p><strong>Admin Italia:</strong> italia@boabucha.pt / italia123</p>
          <p><strong>Admin A Taberna:</strong> taberna@boabucha.pt / taberna123</p>
          <p><strong>Admin teste:</strong> admin@boabucha.pt / admin123</p>
        </div>
      </div>

      <!-- Criar Conta -->
      <div class="bg-white border border-slate-200 rounded-lg p-6">
        <h2 class="text-xl font-bold mb-4">Criar nova conta</h2>
        <form method="post" class="flex flex-col gap-3 text-sm">
          <input type="hidden" name="acao" value="registar">
          <div>
            <label class="block font-medium mb-1">Nome *</label>
            <input type="text" name="nome" required class="w-full border border-slate-300 rounded px-3 py-2">
          </div>
          <div>
            <label class="block font-medium mb-1">Email *</label>
            <input type="email" name="email" required class="w-full border border-slate-300 rounded px-3 py-2">
          </div>
          <div>
            <label class="block font-medium mb-1">Palavra-passe *</label>
            <input type="password" name="password" required minlength="4" class="w-full border border-slate-300 rounded px-3 py-2">
          </div>
          <button type="submit" class="mt-2 bg-amber-600 text-white font-semibold py-2 rounded hover:bg-amber-700">
            Criar conta
          </button>
        </form>
      </div>
    </div>
  </main>

  <?php require __DIR__ . '/inc/rodape.php'; ?>
</body>
</html>