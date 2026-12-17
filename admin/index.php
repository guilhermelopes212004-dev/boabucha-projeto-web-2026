<?php
require __DIR__ . '/verificar.php';

$mapaPaginas = [
    1 => '../solar-do-bacalhau.php',
    2 => '../italia.php',
    4 => '../taberna.php',
];

$nomeRestaurante = '';
$paginaRestaurante = '';

if (!$isAdminSite) {
    $stmtRest = $bd->prepare("SELECT nome FROM restaurantes WHERE id = ? LIMIT 1");
    $stmtRest->execute([$restauranteId]);
    $nomeRestaurante = $stmtRest->fetchColumn() ?: 'Restaurante';
    $paginaRestaurante = $mapaPaginas[$restauranteId] ?? '';
}

// Alterar estado: admin geral altera qualquer reserva; gestor local apenas do seu restaurante
if (isset($_GET['estado'], $_GET['id'])) {
    $estadosPermitidos = ['Confirmada', 'Cancelada', 'Pendente'];
    if (in_array($_GET['estado'], $estadosPermitidos, true)) {
        if ($isAdminSite) {
            $stmt = $bd->prepare("UPDATE reservas SET estado = ? WHERE id = ?");
            $stmt->execute([$_GET['estado'], (int)$_GET['id']]);
        } else {
            $stmt = $bd->prepare("UPDATE reservas SET estado = ? WHERE id = ? AND restaurante_id = ?");
            $stmt->execute([$_GET['estado'], (int)$_GET['id'], $restauranteId]);
        }
    }
    header('Location: index.php');
    exit;
}

if ($isAdminSite) {
    $stmt = $bd->query("
        SELECT r.*, rest.nome AS nome_restaurante
        FROM reservas r
        LEFT JOIN restaurantes rest ON rest.id = r.restaurante_id
        ORDER BY r.id DESC
    ");
} else {
    $stmt = $bd->prepare("
        SELECT r.*, rest.nome AS nome_restaurante
        FROM reservas r
        LEFT JOIN restaurantes rest ON rest.id = r.restaurante_id
        WHERE r.restaurante_id = ?
        ORDER BY r.id DESC
    ");
    $stmt->execute([$restauranteId]);
}

$reservas = $stmt->fetchAll();
$totalReservas = count($reservas);
?>
<!doctype html>
<html lang="pt-PT">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $isAdminSite ? 'Gestão de Reservas' : 'Reservas ' . htmlspecialchars($nomeRestaurante) ?> · Boa Bucha</title>
  <script src="https://cdn.tailwindcss.com/3.4.17"></script>
</head>
<body class="bg-slate-100 text-slate-900">

  <header class="bg-slate-900 text-white">
    <div class="max-w-5xl mx-auto px-4 py-4 flex flex-wrap items-center justify-between gap-4">
      <span class="font-bold text-lg">
        <?= $isAdminSite ? 'Boa Bucha · <span class="text-amber-400">Admin</span>' : htmlspecialchars($nomeRestaurante) . ' · <span class="text-amber-400">Gestão</span>' ?>
      </span>
      <nav class="flex gap-4 text-sm">
        <a href="index.php" class="font-semibold text-amber-400">Reservas</a>
        <?php if ($isAdminSite): ?>
          <a href="editar-restaurantes.php" class="hover:underline">Editar Restaurantes</a>
          <a href="mensagens.php" class="hover:underline">Mensagens</a>
          <a href="../index.php" class="hover:underline">Ver Site</a>
        <?php elseif ($paginaRestaurante !== ''): ?>
          <a href="<?= htmlspecialchars($paginaRestaurante) ?>" class="hover:underline">Ver Página do Restaurante</a>
        <?php endif; ?>
        <a href="../sair.php" class="text-red-300 hover:underline">Sair</a>
      </nav>
    </div>
  </header>

  <main class="max-w-5xl mx-auto px-4 py-8">
    <div class="flex items-center justify-between mb-6">
      <h1 class="text-2xl font-bold">
        <?= $isAdminSite ? 'Gestão de Reservas · Todos os Restaurantes' : 'Gestão de Reservas · ' . htmlspecialchars($nomeRestaurante) ?>
      </h1>
      <span class="bg-white border border-slate-200 px-3 py-1 rounded text-sm">Total: <strong><?= $totalReservas ?></strong></span>
    </div>

    <div class="bg-white border border-slate-200 rounded-lg overflow-x-auto">
      <table class="w-full text-sm text-left">
        <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
          <tr>
            <?php if ($isAdminSite): ?>
              <th class="p-3">Restaurante</th>
            <?php endif; ?>
            <th class="p-3">Cliente</th>
            <th class="p-3">Telemóvel</th>
            <th class="p-3">Data / Hora</th>
            <th class="p-3">Pessoas</th>
            <th class="p-3">Obs.</th>
            <th class="p-3">Estado</th>
            <th class="p-3">Ações</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-200">
          <?php if (empty($reservas)): ?>
            <tr><td colspan="<?= $isAdminSite ? 8 : 7 ?>" class="p-4 text-center text-slate-500">Ainda não existem reservas.</td></tr>
          <?php else: ?>
            <?php foreach ($reservas as $r): ?>
              <tr>
                <?php if ($isAdminSite): ?>
                  <td class="p-3 font-semibold"><?= htmlspecialchars($r['nome_restaurante'] ?? '—') ?></td>
                <?php endif; ?>
                <td class="p-3 font-medium"><?= htmlspecialchars($r['nome_cliente']) ?></td>
                <td class="p-3"><?= htmlspecialchars($r['telefone']) ?></td>
                <td class="p-3"><?= htmlspecialchars($r['data_reserva']) ?> · <?= htmlspecialchars($r['hora_reserva']) ?></td>
                <td class="p-3"><?= (int)$r['pessoas'] ?></td>
                <td class="p-3 text-xs text-slate-500"><?= htmlspecialchars($r['observacoes'] ?: '—') ?></td>
                <td class="p-3">
                  <span class="px-2 py-0.5 rounded text-xs font-semibold <?= $r['estado'] == 'Confirmada' ? 'bg-emerald-100 text-emerald-700' : ($r['estado'] == 'Cancelada' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-800') ?>">
                    <?= htmlspecialchars($r['estado']) ?>
                  </span>
                </td>
                <td class="p-3 space-x-2">
                  <a href="index.php?id=<?= (int)$r['id'] ?>&estado=Confirmada" class="text-emerald-700 font-medium hover:underline">Confirmar</a>
                  <a href="index.php?id=<?= (int)$r['id'] ?>&estado=Cancelada" class="text-red-600 font-medium hover:underline">Cancelar</a>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </main>
</body>
</html>