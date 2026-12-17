<!doctype html>
<html lang="pt-PT">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sobre Nós · Boa Bucha</title>
  <script src="https://cdn.tailwindcss.com/3.4.17"></script>
  <script src="js/menu.js" defer></script>
</head>
<body class="bg-slate-100 text-slate-900 flex flex-col min-h-screen">
  <?php require __DIR__ . '/inc/cabecalho.php'; ?>
  <main class="max-w-3xl mx-auto w-full px-4 py-10 flex-1">
    <div class="bg-white border border-slate-200 rounded-lg p-6 space-y-4">
      <h1 class="text-3xl font-bold">Sobre o Boa Bucha</h1>
      <p class="text-slate-600">
        O <strong>Boa Bucha</strong> é uma plataforma web dedicada à descoberta de restaurantes e reserva online de mesas, desenvolvida no âmbito da unidade curricular de Aplicações Web (ISCAC).
      </p>
      <p class="text-slate-600">
        O nosso objetivo é ligar clientes e restaurantes locais de forma simples: os clientes podem consultar ementas, aproveitar descontos e reservar mesa sem chamadas telefónicas, enquanto os restaurantes gerem as suas reservas num painel dedicado.
      </p>
    </div>
  </main>
  <?php require __DIR__ . '/inc/rodape.php'; ?>
</body>
</html>