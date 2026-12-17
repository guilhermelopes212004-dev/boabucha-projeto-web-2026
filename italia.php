<?php
require __DIR__ . '/bd/ligacao.php';

$isContaRestaurante = (($_SESSION['utilizador']['tipo'] ?? '') === 'restaurante');

// Buscar dados do Italia (id = 2)
$restaurante = $bd->query("SELECT * FROM restaurantes WHERE id = 2 LIMIT 1")->fetch();
if (!$restaurante) {
    http_response_code(404);
    exit('Restaurante não encontrado.');
}

$stmtEmenta = $bd->prepare("SELECT * FROM ementa WHERE restaurante_id = ?");
$stmtEmenta->execute([(int)$restaurante['id']]);
$ementa = $stmtEmenta->fetchAll();

$stmtAval = $bd->prepare("SELECT * FROM avaliacoes WHERE restaurante_id = ? ORDER BY id DESC");
$stmtAval->execute([(int)$restaurante['id']]);
$avaliacoes = $stmtAval->fetchAll();

$erro = '';
$sucesso = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $isContaRestaurante) {
    header('Location: admin/index.php');
    exit;
}

// Processar submissão da reserva (grava restaurante_id = 2)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') !== 'avaliacao') {
    if (!isset($_SESSION['utilizador'])) {
        header('Location: entrar.php?erro=login&voltar=italia.php');
        exit;
    }

    $nome = trim($_POST['nome'] ?? '');
    $telefone = trim($_POST['telefone'] ?? '');
    $data = trim($_POST['data'] ?? '');
    $hora = trim($_POST['hora'] ?? '');
    $pessoas = (int)($_POST['pessoas'] ?? 0);
    $observacoes = trim($_POST['observacoes'] ?? '');

    if ($nome === '' || $telefone === '' || $data === '' || $hora === '' || $pessoas < 1) {
        $erro = 'Por favor, preencha todos os campos obrigatórios (*).';
    } else {
        $stmt = $bd->prepare("
            INSERT INTO reservas (utilizador_id, restaurante_id, nome_cliente, email_cliente, telefone, data_reserva, hora_reserva, pessoas, observacoes)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $_SESSION['utilizador']['id'],
            (int)$restaurante['id'],
            $nome,
            $_SESSION['utilizador']['email'],
            $telefone,
            $data,
            $hora,
            $pessoas,
            $observacoes
        ]);
        $sucesso = 'Reserva efetuada com sucesso! Pode consultá-la em "Minhas Reservas".';
    }
}

$erroAval = '';
$sucessoAval = (($_GET['avaliacao'] ?? '') === 'ok')
    ? 'Obrigado! A sua avaliação foi publicada.'
    : '';

// Processar submissão de nova avaliação
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'avaliacao') {
    if (!isset($_SESSION['utilizador'])) {
        header('Location: entrar.php?erro=login&voltar=italia.php');
        exit;
    }

    $nota = (int)($_POST['nota'] ?? 0);
    $comentario = trim($_POST['comentario'] ?? '');

    if ($nota < 1 || $nota > 5 || $comentario === '') {
        $erroAval = 'Escolha uma classificação de 1 a 5 estrelas e escreva um comentário.';
    } else {
        $stmt = $bd->prepare("
            INSERT INTO avaliacoes (restaurante_id, autor, nota, comentario, data_texto)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            (int)$restaurante['id'],
            $_SESSION['utilizador']['nome'],
            $nota,
            $comentario,
            date('d/m/Y')
        ]);

        header('Location: italia.php?avaliacao=ok#avaliacoes');
        exit;
    }
}
?>
<!doctype html>
<html lang="pt-PT">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($restaurante['nome']) ?> · Boa Bucha</title>
  <script src="https://cdn.tailwindcss.com/3.4.17"></script>
  <?php if (!$isContaRestaurante): ?>
    <script src="js/menu.js" defer></script>
  <?php endif; ?>
</head>
<body class="bg-slate-100 text-slate-900 flex flex-col min-h-screen">

  <?php if ($isContaRestaurante): ?>
    <header class="bg-slate-900 text-white">
      <div class="max-w-5xl mx-auto px-4 py-4 flex flex-wrap items-center justify-between gap-4">
        <span class="font-bold text-lg"><?= htmlspecialchars($restaurante['nome']) ?> · <span class="text-amber-400">Gestão</span></span>
        <nav class="flex gap-4 text-sm">
          <a href="admin/index.php" class="hover:underline">Reservas</a>
          <a href="italia.php" class="font-semibold text-amber-400">Ver Página do Restaurante</a>
          <a href="sair.php" class="text-red-300 hover:underline">Sair</a>
        </nav>
      </div>
    </header>
  <?php else: ?>
    <?php require __DIR__ . '/inc/cabecalho.php'; ?>
  <?php endif; ?>

  <main class="max-w-5xl mx-auto w-full px-4 py-8 flex-1 flex flex-col gap-8">

    <!-- Cabeçalho do Restaurante -->
    <div class="bg-white border border-slate-200 rounded-lg overflow-hidden grid md:grid-cols-2">
      <img src="<?= htmlspecialchars($restaurante['imagem']) ?>" alt="<?= htmlspecialchars($restaurante['nome']) ?>" class="w-full h-64 md:h-full object-cover">
      <div class="p-6 flex flex-col justify-between gap-4">
        <div>
          <div class="flex items-center gap-3 flex-wrap">
            <h1 class="text-3xl font-bold"><?= htmlspecialchars($restaurante['nome']) ?></h1>
            <?php if ($restaurante['desconto'] > 0): ?>
              <span class="bg-amber-600 text-white text-xs font-bold px-2.5 py-1 rounded">
                -<?= (int)$restaurante['desconto'] ?>% na ementa
              </span>
            <?php endif; ?>
          </div>
          <p class="text-sm text-slate-500 mt-1"><?= htmlspecialchars($restaurante['tipo_cozinha']) ?> · <?= htmlspecialchars($restaurante['morada']) ?></p>
          <p class="text-slate-700 mt-4"><?= htmlspecialchars($restaurante['descricao']) ?></p>
        </div>

        <div class="border-t border-slate-200 pt-4 text-sm text-slate-600 space-y-1">
          <p><strong>Horário:</strong> <?= htmlspecialchars($restaurante['horario']) ?></p>
          <p><strong>Preço médio:</strong> <?= number_format($restaurante['preco_medio'], 2, ',', '.') ?> €</p>
        </div>
      </div>
    </div>

    <!-- Grelha: Ementa + Avaliações à esquerda | Formulário de Reserva à direita -->
    <div class="grid gap-8 lg:grid-cols-3 items-start">

      <!-- Coluna Esquerda (2/3): Ementa, Avaliações e Mapa -->
      <div class="lg:col-span-2 flex flex-col gap-6">
        <!-- Ementa -->
        <section class="bg-white border border-slate-200 rounded-lg p-6">
          <h2 class="text-xl font-bold mb-4">Ementa</h2>
          <?php if (empty($ementa)): ?>
            <p class="text-sm text-slate-500">Ementa em atualização.</p>
          <?php else: ?>
            <ul class="divide-y divide-slate-200">
              <?php foreach ($ementa as $item): ?>
                <li class="py-3 flex justify-between gap-4">
                  <div>
                    <p class="font-semibold"><?= htmlspecialchars($item['prato']) ?></p>
                    <p class="text-xs text-slate-500"><?= htmlspecialchars($item['descricao']) ?></p>
                  </div>
                  <span class="font-semibold whitespace-nowrap"><?= number_format($item['preco'], 2, ',', '.') ?> €</span>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </section>

        <!-- Avaliações -->
        <section id="avaliacoes" class="bg-white border border-slate-200 rounded-lg p-6">
          <h2 class="text-xl font-bold mb-4">Avaliações de clientes</h2>
          <?php if (empty($avaliacoes)): ?>
            <p class="text-sm text-slate-500">Ainda sem avaliações.</p>
          <?php else: ?>
            <ul class="space-y-4">
              <?php foreach ($avaliacoes as $av): ?>
                <li class="border-b border-slate-100 pb-3 last:border-0 last:pb-0">
                  <div class="flex justify-between text-sm">
                    <strong><?= htmlspecialchars($av['autor']) ?></strong>
                    <span class="text-amber-600 font-semibold"><?= str_repeat('★', (int)$av['nota']) . str_repeat('☆', 5 - (int)$av['nota']) ?></span>
                  </div>
                  <p class="text-sm text-slate-600 mt-1"><?= htmlspecialchars($av['comentario']) ?></p>
                  <span class="text-xs text-slate-400"><?= htmlspecialchars($av['data_texto']) ?></span>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>

          <?php if (!$isContaRestaurante): ?>
            <!-- Formulário para deixar avaliação -->
            <div class="mt-6 pt-5 border-t border-slate-200">
              <h3 class="font-bold text-base mb-3">Deixar uma avaliação</h3>

              <?php if (!isset($_SESSION['utilizador'])): ?>
                <p class="text-sm text-slate-600 bg-slate-50 border border-slate-200 rounded p-3">
                  Para avaliar este restaurante, <a href="entrar.php?voltar=italia.php" class="text-amber-700 font-semibold hover:underline">inicie sessão</a> primeiro.
                </p>
              <?php else: ?>
                <?php if ($erroAval !== ''): ?>
                  <p class="bg-red-100 text-red-700 text-sm p-3 rounded mb-3"><?= htmlspecialchars($erroAval) ?></p>
                <?php endif; ?>

                <?php if ($sucessoAval !== ''): ?>
                  <p class="bg-emerald-100 text-emerald-800 text-sm p-3 rounded mb-3"><?= htmlspecialchars($sucessoAval) ?></p>
                <?php endif; ?>

                <form method="post" class="flex flex-col gap-3 text-sm">
                  <input type="hidden" name="acao" value="avaliacao">

                  <div>
                    <label for="nota" class="block font-medium mb-1">Classificação <span class="text-red-600">*</span></label>
                    <select id="nota" name="nota" required class="w-full sm:w-56 border border-slate-300 rounded px-3 py-2">
                      <option value="">Escolher estrelas</option>
                      <option value="5">★★★★★ (5 - Excelente)</option>
                      <option value="4">★★★★☆ (4 - Muito bom)</option>
                      <option value="3">★★★☆☆ (3 - Bom)</option>
                      <option value="2">★★☆☆☆ (2 - Razoável)</option>
                      <option value="1">★☆☆☆☆ (1 - Fraco)</option>
                    </select>
                  </div>

                  <div>
                    <label for="comentario" class="block font-medium mb-1">Comentário <span class="text-red-600">*</span></label>
                    <textarea id="comentario" name="comentario" rows="3" maxlength="500" required placeholder="Conte como foi a sua experiência..." class="w-full border border-slate-300 rounded px-3 py-2"></textarea>
                  </div>

                  <button type="submit" class="self-start bg-amber-600 text-white font-semibold px-4 py-2 rounded hover:bg-amber-700">
                    Publicar avaliação
                  </button>
                </form>
              <?php endif; ?>
            </div>
          <?php endif; ?>
        </section>

        <!-- Localização (Google Maps) -->
        <section class="bg-white border border-slate-200 rounded-lg p-6">
          <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
            <div>
              <h2 class="text-xl font-bold">Onde estamos</h2>
              <p class="text-sm text-slate-500"><?= htmlspecialchars($restaurante['morada']) ?></p>
            </div>
            <a
              href="https://www.google.com/maps/search/?api=1&query=<?= urlencode('Restaurante ' . $restaurante['nome'] . ', ' . $restaurante['localizacao']) ?>"
              target="_blank"
              class="text-sm bg-slate-900 text-white px-3 py-1.5 rounded hover:bg-slate-700"
            >
              Abrir no Google Maps ↗
            </a>
          </div>

          <iframe
            src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3047.2769852971055!2d-8.429675897873434!3d40.20290118544157!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0xd22f9005f3ac98f%3A0x2b92a0a34e6406a!2sRestaurante%20Italia!5e0!3m2!1spt-PT!2spt!4v1797528283709!5m2!1spt-PT!2spt"
            class="w-full h-64 rounded border border-slate-200"
            style="border:0;"
            allowfullscreen=""
            loading="lazy"
            referrerpolicy="strict-origin-when-cross-origin"
          ></iframe>
        </section>
      </div>

      <!-- Coluna Direita (1/3): Formulário de Reserva -->
      <aside class="bg-white border border-slate-200 rounded-lg p-6">
        <h2 class="text-xl font-bold mb-2">Reservar mesa</h2>

        <?php if ($isContaRestaurante): ?>
          <div class="bg-slate-50 border border-slate-200 rounded p-4 text-sm">
            <p class="font-semibold text-slate-900">Modo de gestão</p>
            <p class="text-slate-600 mt-1">Está a visualizar a página pública do seu restaurante.</p>
            <a href="admin/index.php" class="mt-4 block text-center bg-slate-900 text-white font-semibold py-2 rounded hover:bg-slate-700">
              Ver reservas do restaurante
            </a>
          </div>
        <?php elseif (!isset($_SESSION['utilizador'])): ?>
          <p class="text-xs text-slate-500 mb-4">Os campos assinalados com <span class="text-red-600">*</span> são obrigatórios.</p>
          <div class="bg-amber-50 border border-amber-200 rounded p-4 text-sm">
            <p class="font-semibold text-amber-900">Sessão obrigatória</p>
            <p class="text-amber-800 mt-1">Para fazer uma reserva no restaurante <?= htmlspecialchars($restaurante['nome']) ?> precisa de iniciar sessão primeiro.</p>
            <a href="entrar.php?voltar=italia.php" class="mt-4 block text-center bg-amber-600 text-white font-semibold py-2 rounded hover:bg-amber-700">
              Iniciar sessão / Registar
            </a>
          </div>
        <?php else: ?>
          <p class="text-xs text-slate-500 mb-4">Os campos assinalados com <span class="text-red-600">*</span> são obrigatórios.</p>
          <?php if ($erro !== ''): ?>
            <p class="bg-red-100 text-red-700 text-sm p-3 rounded mb-4"><?= htmlspecialchars($erro) ?></p>
          <?php endif; ?>

          <?php if ($sucesso !== ''): ?>
            <div class="bg-emerald-100 text-emerald-800 text-sm p-3 rounded mb-4">
              <p><?= htmlspecialchars($sucesso) ?></p>
              <a href="reservas.php" class="underline font-semibold mt-1 inline-block">Ver as minhas reservas →</a>
            </div>
          <?php endif; ?>

          <form method="post" class="flex flex-col gap-3 text-sm">
            <div>
              <label for="nome" class="block font-medium mb-1">Nome completo <span class="text-red-600">*</span></label>
              <input type="text" id="nome" name="nome" required value="<?= htmlspecialchars($_SESSION['utilizador']['nome']) ?>" class="w-full border border-slate-300 rounded px-3 py-2">
            </div>

            <div>
              <label for="telefone" class="block font-medium mb-1">Telemóvel <span class="text-red-600">*</span></label>
              <input type="tel" id="telefone" name="telefone" required placeholder="Ex: 912345678" class="w-full border border-slate-300 rounded px-3 py-2">
            </div>

            <div>
              <label for="data" class="block font-medium mb-1">Data <span class="text-red-600">*</span></label>
              <input type="date" id="data" name="data" required min="<?= date('Y-m-d') ?>" class="w-full border border-slate-300 rounded px-3 py-2">
            </div>

            <div class="grid grid-cols-2 gap-2">
              <div>
                <label for="hora" class="block font-medium mb-1">Hora <span class="text-red-600">*</span></label>
                <select id="hora" name="hora" required class="w-full border border-slate-300 rounded px-3 py-2">
                  <option value="">Escolher</option>
                  <option value="12:00">12:00</option>
                  <option value="12:30">12:30</option>
                  <option value="13:00">13:00</option>
                  <option value="13:30">13:30</option>
                  <option value="14:00">14:00</option>
                  <option value="14:30">14:30</option>
                  <option value="15:00">15:00</option>
                  <option value="19:00">19:00</option>
                  <option value="19:30">19:30</option>
                  <option value="20:00">20:00</option>
                  <option value="20:30">20:30</option>
                  <option value="21:00">21:00</option>
                  <option value="21:30">21:30</option>
                </select>
              </div>
              <div>
                <label for="pessoas" class="block font-medium mb-1">Pessoas <span class="text-red-600">*</span></label>
                <input type="number" id="pessoas" name="pessoas" required min="1" max="15" value="2" class="w-full border border-slate-300 rounded px-3 py-2">
              </div>
            </div>

            <div>
              <label for="observacoes" class="block font-medium mb-1">Pedidos especiais (opcional)</label>
              <textarea id="observacoes" name="observacoes" rows="2" placeholder="Ex: Mesa na esplanada, alergias..." class="w-full border border-slate-300 rounded px-3 py-2"></textarea>
            </div>

            <button type="submit" class="mt-2 bg-amber-600 text-white font-semibold py-2.5 rounded hover:bg-amber-700">
              Confirmar Reserva
            </button>
          </form>
        <?php endif; ?>
      </aside>

    </div>
  </main>

  <?php if (!$isContaRestaurante): ?>
    <?php require __DIR__ . '/inc/rodape.php'; ?>
  <?php endif; ?>
</body>
</html>