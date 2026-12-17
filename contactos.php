<?php
require_once __DIR__ . '/bd/ligacao.php';

// Cria a tabela automaticamente se ainda não existir
$bd->exec("CREATE TABLE IF NOT EXISTS mensagens (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nome TEXT NOT NULL,
    email TEXT NOT NULL,
    assunto TEXT NOT NULL,
    mensagem TEXT NOT NULL,
    lida INTEGER NOT NULL DEFAULT 0,
    criada_em TEXT NOT NULL DEFAULT (datetime('now', 'localtime'))
)");

$enviado = false;
$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $assunto = trim($_POST['assunto'] ?? '');
    $mensagem = trim($_POST['mensagem'] ?? '');

    if ($nome === '' || $email === '' || $assunto === '' || $mensagem === '') {
        $erro = 'Por favor, preencha todos os campos obrigatórios.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erro = 'Por favor, indique um email válido.';
    } else {
        $stmt = $bd->prepare("INSERT INTO mensagens (nome, email, assunto, mensagem) VALUES (?, ?, ?, ?)");
        $stmt->execute([$nome, $email, $assunto, $mensagem]);
        $enviado = true;
    }
}
?>
<!doctype html>
<html lang="pt-PT">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Contactos · Boa Bucha</title>
  <script src="https://cdn.tailwindcss.com/3.4.17"></script>
  <script src="js/menu.js" defer></script>
</head>
<body class="bg-slate-100 text-slate-900 flex flex-col min-h-screen">
  <?php require __DIR__ . '/inc/cabecalho.php'; ?>
  <main class="max-w-3xl mx-auto w-full px-4 py-10 flex-1">
    <div class="bg-white border border-slate-200 rounded-lg p-6">
      <h1 class="text-3xl font-bold mb-2">Contactos e Adesão</h1>
      <p class="text-sm text-slate-600 mb-6">Tem dúvidas ou quer inscrever o seu restaurante no Boa Bucha? Envie-nos uma mensagem.</p>

      <?php if ($enviado): ?>
        <p class="bg-emerald-100 text-emerald-800 text-sm p-3 rounded mb-4">Mensagem enviada com sucesso! Entraremos em contacto brevemente.</p>
      <?php elseif ($erro !== ''): ?>
        <p class="bg-red-100 text-red-800 text-sm p-3 rounded mb-4"><?= htmlspecialchars($erro) ?></p>
      <?php endif; ?>

      <form method="post" class="flex flex-col gap-3 text-sm">
        <div>
          <label class="block font-medium mb-1">Nome *</label>
          <input type="text" name="nome" required class="w-full border border-slate-300 rounded px-3 py-2">
        </div>
        <div>
          <label class="block font-medium mb-1">Email *</label>
          <input type="email" name="email" required class="w-full border border-slate-300 rounded px-3 py-2">
        </div>
        <div>
          <label class="block font-medium mb-1">Assunto *</label>
          <select name="assunto" required class="w-full border border-slate-300 rounded px-3 py-2">
            <option value="Dúvida sobre reserva">Dúvida sobre reserva</option>
            <option value="Aderir como restaurante">Aderir como restaurante</option>
            <option value="Outro assunto">Outro assunto</option>
          </select>
        </div>
        <div>
          <label class="block font-medium mb-1">Mensagem *</label>
          <textarea name="mensagem" rows="4" required class="w-full border border-slate-300 rounded px-3 py-2"></textarea>
        </div>
        <button type="submit" class="bg-amber-600 text-white font-semibold py-2.5 rounded hover:bg-amber-700">
          Enviar mensagem
        </button>
      </form>
    </div>
  </main>
  <?php require __DIR__ . '/inc/rodape.php'; ?>
</body>
</html>