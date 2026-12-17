<?php
require __DIR__ . '/bd/ligacao.php';
$restaurantes = $bd->query("SELECT * FROM restaurantes")->fetchAll();
?>
<!doctype html>
<html lang="pt-PT">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Início · Boa Bucha</title>
  <script src="https://cdn.tailwindcss.com/3.4.17"></script>
  <script src="js/menu.js" defer></script>
</head>
<body class="bg-slate-100 text-slate-900 flex flex-col min-h-screen">

  <?php require __DIR__ . '/inc/cabecalho.php'; ?>

  <!-- Banner simples -->
  <section class="relative bg-slate-900 text-white">
    <img src="uploads/banner-boabucha.jpg" alt="Restaurante" class="absolute inset-0 w-full h-full object-cover opacity-40">
    <div class="relative max-w-5xl mx-auto px-4 py-14">
      <h1 class="text-3xl sm:text-4xl font-bold">Reserve a sua mesa online</h1>
      <p class="text-slate-200 mt-2 max-w-xl">Descubra restaurantes, consulte ementas e faça a sua reserva em poucos cliques.</p>

      <!-- Barra de pesquisa simples -->
      <form action="restaurantes.php" method="get" class="mt-6 bg-white text-slate-900 p-3 rounded-lg grid gap-3 sm:grid-cols-3">
        <input type="text" name="q" placeholder="Nome ou cidade (ex: Coimbra)" class="border border-slate-300 rounded px-3 py-2 text-sm">
        <select name="cozinha" class="border border-slate-300 rounded px-3 py-2 text-sm">
          <option value="">Todas as cozinhas</option>
          <option value="Petiscos & Tapas">Petiscos &amp; Tapas</option>
          <option value="Tradicional Portuguesa">Tradicional Portuguesa</option>
          <option value="Italiana">Italiana</option>
          <option value="Grelhados">Grelhados</option>
        </select>
        <button type="submit" class="bg-amber-600 text-white font-semibold rounded px-4 py-2 text-sm hover:bg-amber-700">
          Pesquisar
        </button>
      </form>
    </div>
  </section>

  <main class="max-w-5xl mx-auto w-full px-4 py-8 flex-1">
    <div class="flex items-center justify-between mb-6">
      <h2 class="text-2xl font-bold">Restaurantes</h2>
      <a href="restaurantes.php" class="text-sm text-amber-700 font-medium hover:underline">Ver lista completa →</a>
    </div>

    <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
      <?php foreach ($restaurantes as $r): ?>
        <div class="bg-white border border-slate-200 rounded-lg overflow-hidden flex flex-col">
          <div class="relative h-40 bg-slate-200">
            <img src="<?= htmlspecialchars($r['imagem']) ?>" alt="<?= htmlspecialchars($r['nome']) ?>" class="w-full h-full object-cover">
            <?php if ($r['desconto'] > 0): ?>
              <span class="absolute top-2 left-2 bg-amber-600 text-white text-xs font-bold px-2 py-1 rounded">
                -<?= (int)$r['desconto'] ?>%
              </span>
            <?php endif; ?>
          </div>

          <div class="p-4 flex-1 flex flex-col justify-between gap-4">
            <div>
              <h3 class="font-bold text-lg"><?= htmlspecialchars($r['nome']) ?></h3>
              <p class="text-xs text-slate-500"><?= htmlspecialchars($r['tipo_cozinha']) ?> · <?= htmlspecialchars($r['localizacao']) ?></p>
              <p class="text-sm text-slate-600 mt-2">Preço médio: <strong><?= number_format($r['preco_medio'], 0) ?>€</strong></p>
            </div>

            <?php if ($r['ativo'] == 1 || stripos($r['nome'], 'Taberna') !== false): ?>
              <a href="taberna.php" class="block text-center bg-amber-600 text-white text-sm font-semibold py-2 rounded hover:bg-amber-700">
                Ver detalhes
              </a>
            <?php elseif (stripos($r['nome'], 'Solar do Bacalhau') !== false): ?>
              <a href="solar-do-bacalhau.php" class="block text-center bg-amber-600 text-white text-sm font-semibold py-2 rounded hover:bg-amber-700">
                Ver detalhes
              </a>
            <?php elseif (stripos($r['nome'], 'Italia') !== false): ?>
              <a href="italia.php" class="block text-center bg-amber-600 text-white text-sm font-semibold py-2 rounded hover:bg-amber-700">
                Ver detalhes
              </a>
            <?php else: ?>
              <a href="em-breve.php?nome=<?= urlencode($r['nome']) ?>" class="block text-center border border-slate-300 text-slate-600 text-sm py-2 rounded hover:bg-slate-50">
                Ver detalhes
              </a>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </main>

  <?php require __DIR__ . '/inc/rodape.php'; ?>
</body>
</html>