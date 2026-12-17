<?php
require __DIR__ . '/bd/ligacao.php';

// Cancelar reserva se pedido pelo próprio utilizador
if (isset($_GET['cancelar']) && isset($_SESSION['utilizador'])) {
    $stmt = $bd->prepare("UPDATE reservas SET estado = 'Cancelada' WHERE id = ? AND utilizador_id = ?");
    $stmt->execute([(int)$_GET['cancelar'], $_SESSION['utilizador']['id']]);
    header('Location: reservas.php');
    exit;
}

$minhasReservas = [];
if (isset($_SESSION['utilizador'])) {
    $stmt = $bd->prepare("
        SELECT r.*, rest.nome AS nome_restaurante
        FROM reservas r
        LEFT JOIN restaurantes rest ON rest.id = r.restaurante_id
        WHERE r.utilizador_id = ?
        ORDER BY r.id DESC
    ");
    $stmt->execute([$_SESSION['utilizador']['id']]);
    $minhasReservas = $stmt->fetchAll();
}
?>
<!doctype html>
<html lang="pt-PT">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Minhas Reservas · Boa Bucha</title>
  <script src="https://cdn.tailwindcss.com/3.4.17"></script>
  <script src="js/menu.js" defer></script>
</head>
<body class="bg-slate-100 text-slate-900 flex flex-col min-h-screen">

  <?php require __DIR__ . '/inc/cabecalho.php'; ?>

  <main class="max-w-5xl mx-auto w-full px-4 py-8 flex-1">
    <h1 class="text-3xl font-bold mb-6">Minhas Reservas</h1>

    <?php if (!isset($_SESSION['utilizador'])): ?>
      <div class="bg-white border border-slate-200 rounded-lg p-6">
        <p class="text-slate-600">Inicie sessão para ver ou gerir as suas reservas.</p>
        <a href="entrar.php?voltar=reservas.php" class="mt-4 inline-block bg-slate-900 text-white text-sm font-semibold px-4 py-2 rounded">
          Iniciar sessão
        </a>
      </div>

    <?php elseif (empty($minhasReservas)): ?>
      <div class="bg-white border border-slate-200 rounded-lg p-6">
        <p class="text-slate-600">Ainda não tem reservas efetuadas.</p>
        <a href="restaurantes.php" class="mt-4 inline-block bg-amber-600 text-white text-sm font-semibold px-4 py-2 rounded hover:bg-amber-700">
          Explorar restaurantes e reservar
        </a>
      </div>

    <?php else: ?>
      <div class="bg-white border border-slate-200 rounded-lg overflow-x-auto">
        <table class="w-full text-sm text-left">
          <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
            <tr>
              <th class="p-3">Restaurante</th>
              <th class="p-3">Data e Hora</th>
              <th class="p-3">Pessoas</th>
              <th class="p-3">Estado</th>
              <th class="p-3">Ação</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200">
            <?php foreach ($minhasReservas as $res): ?>
              <tr>
                <td class="p-3 font-semibold"><?= htmlspecialchars($res['nome_restaurante'] ?? 'Restaurante') ?></td>
                <td class="p-3"><?= htmlspecialchars($res['data_reserva']) ?> às <?= htmlspecialchars($res['hora_reserva']) ?></td>
                <td class="p-3"><?= (int)$res['pessoas'] ?> pessoas</td>
                <td class="p-3">
                  <span class="px-2 py-0.5 rounded text-xs font-semibold <?= $res['estado'] === 'Confirmada' ? 'bg-emerald-100 text-emerald-700' : ($res['estado'] === 'Cancelada' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-800') ?>">
                    <?= htmlspecialchars($res['estado']) ?>
                  </span>
                </td>
                <td class="p-3">
                  <?php if ($res['estado'] !== 'Cancelada'): ?>
                    <a href="reservas.php?cancelar=<?= (int)$res['id'] ?>" onclick="return confirm('Cancelar esta reserva?')" class="text-red-600 hover:underline">
                      Cancelar
                    </a>
                  <?php else: ?>
                    <span class="text-slate-400">—</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </main>

  <?php require __DIR__ . '/inc/rodape.php'; ?>
</body>
</html>