<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$pagina = basename($_SERVER['PHP_SELF']);
?>
<header class="bg-white border-b border-slate-200">
  <div class="max-w-5xl mx-auto px-4 py-4 flex flex-wrap items-center justify-between gap-4">
    <a href="index.php" class="text-2xl font-bold text-slate-900">
      Boa <span class="text-amber-600">Bucha</span>
    </a>

    <button type="button" id="menu-botao" class="md:hidden border border-slate-300 rounded px-3 py-1 text-sm">
      ☰ Menu
    </button>

    <nav id="menu-principal" class="hidden md:block w-full md:w-auto">
      <ul class="flex flex-col md:flex-row md:items-center gap-2 text-sm">
        <li><a href="index.php" class="block px-3 py-1.5 rounded <?= $pagina == 'index.php' ? 'bg-amber-100 text-amber-900 font-semibold' : 'hover:bg-slate-100' ?>">Início</a></li>
        <li><a href="restaurantes.php" class="block px-3 py-1.5 rounded <?= in_array($pagina, ['restaurantes.php', 'taberna.php', 'em-breve.php']) ? 'bg-amber-100 text-amber-900 font-semibold' : 'hover:bg-slate-100' ?>">Restaurantes</a></li>
        <li><a href="reservas.php" class="block px-3 py-1.5 rounded <?= $pagina == 'reservas.php' ? 'bg-amber-100 text-amber-900 font-semibold' : 'hover:bg-slate-100' ?>">Minhas Reservas</a></li>
        <li><a href="sobre.php" class="block px-3 py-1.5 rounded <?= $pagina == 'sobre.php' ? 'bg-amber-100 text-amber-900 font-semibold' : 'hover:bg-slate-100' ?>">Sobre Nós</a></li>
        <li><a href="contactos.php" class="block px-3 py-1.5 rounded <?= $pagina == 'contactos.php' ? 'bg-amber-100 text-amber-900 font-semibold' : 'hover:bg-slate-100' ?>">Contactos</a></li>

        <?php if (isset($_SESSION['utilizador'])): ?>
          <?php if ($_SESSION['utilizador']['tipo'] === 'admin'): ?>
            <li><a href="admin/index.php" class="block px-3 py-1.5 rounded bg-amber-600 text-white font-medium">Admin</a></li>
          <?php elseif ($_SESSION['utilizador']['tipo'] === 'restaurante' && (int)$_SESSION['utilizador']['restaurante_id'] === 4): ?>
            <li><a href="admin/index.php" class="block px-3 py-1.5 rounded bg-amber-600 text-white font-medium">Gerir A Taberna</a></li>
          <?php endif; ?>
          <li class="text-slate-600 px-2">Olá, <strong><?= htmlspecialchars($_SESSION['utilizador']['nome']) ?></strong></li>
          <li><a href="sair.php" class="block px-3 py-1.5 rounded border border-slate-300 hover:bg-slate-100">Sair</a></li>
        <?php else: ?>
          <li><a href="entrar.php" class="block px-3 py-1.5 rounded bg-slate-900 text-white font-medium hover:bg-slate-700">Entrar</a></li>
        <?php endif; ?>
      </ul>
    </nav>
  </div>
</header>