<?php
require __DIR__ . '/bd/ligacao.php';

$q = trim($_GET['q'] ?? '');
$cozinha = trim($_GET['cozinha'] ?? '');

$sql = "SELECT * FROM restaurantes WHERE 1=1";
$params = [];

if ($q !== '') {
    $sql .= " AND (nome LIKE ? OR localizacao LIKE ?)";
    $params[] = "%$q%";
    $params[] = "%$q%";
}
if ($cozinha !== '') {
    $sql .= " AND tipo_cozinha = ?";
    $params[] = $cozinha;
}

$stmt = $bd->prepare($sql);
$stmt->execute($params);
$restaurantes = $stmt->fetchAll();
?>
<!doctype html>
<html lang="pt-PT">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Restaurantes · Boa Bucha</title>
  <script src="https://cdn.tailwindcss.com/3.4.17"></script>
  <script src="js/menu.js" defer></script>
</head>
<body class="bg-slate-100 text-slate-900 flex flex-col min-h-screen">

  <?php require __DIR__ . '/inc/cabecalho.php'; ?>

  <main class="max-w-5xl mx-auto w-full px-4 py-8 flex-1 flex flex-col gap-6">
    <h1 class="text-3xl font-bold">Restaurantes</h1>

    <!-- Filtro -->
    <form method="get" class="bg-white border border-slate-200 rounded-lg p-4 grid gap-3 sm:grid-cols-3">
      <input type="text" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Pesquisar nome ou cidade..." class="border border-slate-300 rounded px-3 py-2 text-sm">
      <select name="cozinha" class="border border-slate-300 rounded px-3 py-2 text-sm">
        <option value="">Todas as cozinhas</option>
        <option value="Petiscos & Tapas" <?= $cozinha == 'Petiscos & Tapas' ? 'selected' : '' ?>>Petiscos &amp; Tapas</option>
        <option value="Tradicional Portuguesa" <?= $cozinha == 'Tradicional Portuguesa' ? 'selected' : '' ?>>Tradicional Portuguesa</option>
        <option value="Italiana" <?= $cozinha == 'Italiana' ? 'selected' : '' ?>>Italiana</option>
        <option value="Grelhados" <?= $cozinha == 'Grelhados' ? 'selected' : '' ?>>Grelhados</option>
      </select>
      <div class="flex gap-2">
        <button type="submit" class="flex-1 bg-slate-900 text-white text-sm font-semibold rounded px-4 py-2">Filtrar</button>
        <a href="restaurantes.php" class="border border-slate-300 rounded px-3 py-2 text-sm hover:bg-slate-50">Limpar</a>
      </div>
    </form>

    <?php if (empty($restaurantes)): ?>
      <p class="bg-white border border-slate-200 rounded-lg p-6 text-slate-600">Nenhum restaurante encontrado com esses filtros.</p>
    <?php else: ?>
      <div class="grid gap-6 sm:grid-cols-2">
        <?php foreach ($restaurantes as $r): ?>
          <div class="bg-white border border-slate-200 rounded-lg overflow-hidden flex flex-col sm:flex-row">
            <img src="<?= htmlspecialchars($r['imagem']) ?>" alt="<?= htmlspecialchars($r['nome']) ?>" class="w-full sm:w-44 h-44 object-cover">
            <div class="p-4 flex-1 flex flex-col justify-between gap-3">
              <div>
                <div class="flex items-center justify-between gap-2">
                  <h2 class="font-bold text-lg"><?= htmlspecialchars($r['nome']) ?></h2>
                  <?php if ($r['desconto'] > 0): ?>
                    <span class="bg-amber-100 text-amber-800 text-xs font-bold px-2 py-0.5 rounded">-<?= (int)$r['desconto'] ?>%</span>
                  <?php endif; ?>
                </div>
                <p class="text-xs text-slate-500 mt-1"><?= htmlspecialchars($r['tipo_cozinha']) ?> · <?= htmlspecialchars($r['localizacao']) ?></p>
                <p class="text-sm text-slate-600 mt-2"><?= htmlspecialchars($r['descricao']) ?></p>
              </div>
              <div>
                <?php if ((int)$r['id'] === 4): ?>
                  <a href="taberna.php" class="inline-block bg-amber-600 text-white text-sm font-semibold px-4 py-2 rounded hover:bg-amber-700">
                    Ver detalhes e Reservar
                  </a>
                <?php elseif ((int)$r['id'] === 1): ?>
                  <a href="solar-do-bacalhau.php" class="inline-block bg-amber-600 text-white text-sm font-semibold px-4 py-2 rounded hover:bg-amber-700">
                    Ver detalhes e Reservar
                  </a>
                <?php elseif ((int)$r['id'] === 2): ?>
                  <a href="italia.php" class="inline-block bg-amber-600 text-white text-sm font-semibold px-4 py-2 rounded hover:bg-amber-700">
                    Ver detalhes e Reservar
                  </a>
                <?php else: ?>
                  <a href="em-breve.php?nome=<?= urlencode($r['nome']) ?>" class="inline-block border border-slate-300 text-slate-600 text-sm px-4 py-2 rounded hover:bg-slate-50">
                    Ver detalhes
                  </a>
                <?php endif; ?>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </main>

  <?php require __DIR__ . '/inc/rodape.php'; ?>
</body>
</html>