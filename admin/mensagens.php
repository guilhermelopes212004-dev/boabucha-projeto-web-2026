<?php
require __DIR__ . '/verificar.php';
ini_set('display_errors', '1');
error_reporting(E_ALL);

// Apenas o admin do site todo pode ver as mensagens (a conta d'A Taberna é redirecionada)
if (!$isAdminSite) {
    header('Location: index.php');
    exit;
}

$bd->exec("CREATE TABLE IF NOT EXISTS mensagens (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nome TEXT NOT NULL,
    email TEXT NOT NULL,
    assunto TEXT NOT NULL,
    mensagem TEXT NOT NULL,
    lida INTEGER NOT NULL DEFAULT 0,
    criada_em TEXT NOT NULL DEFAULT (datetime('now', 'localtime'))
)");

if (isset($_GET['lida'])) {
    $stmt = $bd->prepare("UPDATE mensagens SET lida = 1 WHERE id = ?");
    $stmt->execute([(int)$_GET['lida']]);
    header('Location: mensagens.php');
    exit;
}

if (isset($_GET['apagar'])) {
    $stmt = $bd->prepare("DELETE FROM mensagens WHERE id = ?");
    $stmt->execute([(int)$_GET['apagar']]);
    header('Location: mensagens.php');
    exit;
}

$mensagens = $bd->query("SELECT * FROM mensagens ORDER BY id DESC")->fetchAll();
?>
<!doctype html>
<html lang="pt-PT">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Mensagens · Boa Bucha Admin</title>
  <script src="https://cdn.tailwindcss.com/3.4.17"></script>
</head>
<body class="bg-slate-100 text-slate-900">

  <header class="bg-slate-900 text-white">
    <div class="max-w-5xl mx-auto px-4 py-4 flex flex-wrap items-center justify-between gap-4">
      <span class="font-bold text-lg">Boa Bucha · <span class="text-amber-400">Admin</span></span>
      <nav class="flex gap-4 text-sm">
        <a href="index.php" class="hover:underline">Reservas</a>
        <a href="editar-taberna.php" class="hover:underline">Editar A Taberna</a>
        <a href="mensagens.php" class="font-semibold text-amber-400">Mensagens</a>
        <a href="../index.php" class="hover:underline">Ver Site</a>
        <a href="../sair.php" class="text-red-300 hover:underline">Sair</a>
      </nav>
    </div>
  </header>

  <main class="max-w-5xl mx-auto px-4 py-8">
    <div class="flex items-center justify-between mb-6">
      <h1 class="text-2xl font-bold">Mensagens de Contacto</h1>
      <span class="bg-white border border-slate-200 px-3 py-1 rounded text-sm">Total: <strong><?= count($mensagens) ?></strong></span>
    </div>

    <?php if (empty($mensagens)): ?>
      <div class="bg-white border border-slate-200 rounded-lg p-6 text-center text-sm text-slate-500">
        Ainda não foram enviadas mensagens pelos contactos.
      </div>
    <?php else: ?>
      <div class="space-y-4">
        <?php foreach ($mensagens as $m): ?>
          <article class="bg-white border border-slate-200 rounded-lg p-5 text-sm">
            <div class="flex flex-wrap items-start justify-between gap-2 mb-2">
              <div>
                <h2 class="font-bold text-base">
                  <?= htmlspecialchars($m['assunto']) ?>
                  <?php if ((int)$m['lida'] === 0): ?>
                    <span class="ml-2 px-2 py-0.5 rounded text-xs font-semibold bg-amber-100 text-amber-800">Nova</span>
                  <?php else: ?>
                    <span class="ml-2 px-2 py-0.5 rounded text-xs font-semibold bg-emerald-100 text-emerald-700">Lida</span>
                  <?php endif; ?>
                </h2>
                <p class="text-xs text-slate-500">
                  De <strong><?= htmlspecialchars($m['nome']) ?></strong>
                  (<a href="mailto:<?= htmlspecialchars($m['email']) ?>" class="underline"><?= htmlspecialchars($m['email']) ?></a>)
                  · <?= htmlspecialchars($m['criada_em']) ?>
                </p>
              </div>
              <div class="space-x-3 text-xs">
                <?php if ((int)$m['lida'] === 0): ?>
                  <a href="mensagens.php?lida=<?= (int)$m['id'] ?>" class="text-emerald-700 font-medium hover:underline">Marcar como lida</a>
                <?php endif; ?>
                <a href="mensagens.php?apagar=<?= (int)$m['id'] ?>" class="text-red-600 font-medium hover:underline">Apagar</a>
              </div>
            </div>
            <p class="text-slate-700 mt-3 pt-3 border-t border-slate-100"><?= nl2br(htmlspecialchars($m['mensagem'])) ?></p>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </main>
</body>
</html>