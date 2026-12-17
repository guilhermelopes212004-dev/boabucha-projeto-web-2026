<?php
$nome = $_GET['nome'] ?? 'Este restaurante';

// Redirecionar automaticamente para as páginas dedicadas
if (stripos($nome, 'Solar do Bacalhau') !== false) {
    header('Location: solar-do-bacalhau.php');
    exit;
}
if (stripos($nome, 'Italia') !== false) {
    header('Location: italia.php');
    exit;
}
if (stripos($nome, 'Taberna') !== false) {
    header('Location: taberna.php');
    exit;
}
?>
<!doctype html>
<html lang="pt-PT">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($nome) ?> · Boa Bucha</title>
  <script src="https://cdn.tailwindcss.com/3.4.17"></script>
  <script src="js/menu.js" defer></script>
</head>
<body class="bg-slate-100 text-slate-900 flex flex-col min-h-screen">

  <?php require __DIR__ . '/inc/cabecalho.php'; ?>

  <main class="max-w-3xl mx-auto w-full px-4 py-16 flex-1 text-center">
    <div class="bg-white border border-slate-200 rounded-lg p-8">
      <h1 class="text-2xl font-bold"><?= htmlspecialchars($nome) ?></h1>
      <p class="text-slate-600 mt-3">
        A ficha detalhada e as reservas online para este restaurante estarão disponíveis brevemente.
      </p>
      <p class="text-sm text-slate-500 mt-2">
        Se quiser, pode consultar a ementa e efetuar reservas nos restaurantes aderentes.
      </p>
      <div class="mt-6 flex justify-center gap-3">
        <a href="restaurantes.php" class="bg-amber-600 text-white text-sm font-semibold px-5 py-2.5 rounded hover:bg-amber-700">
          Ver outros restaurantes
        </a>
        <a href="index.php" class="border border-slate-300 text-sm px-5 py-2.5 rounded hover:bg-slate-50">
          Voltar ao início
        </a>
      </div>
    </div>
  </main>

  <?php require __DIR__ . '/inc/rodape.php'; ?>
</body>
</html>