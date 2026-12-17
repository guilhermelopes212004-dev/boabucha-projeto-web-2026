<?php
require __DIR__ . '/verificar.php';

if (!$isAdminSite) {
    $restauranteId = (int)($_SESSION['utilizador']['restaurante_id'] ?? ($restauranteId ?? 0));
    // Só o admin geral ou o gestor d'A Taberna (id = 4) podem aceder
    if ($restauranteId !== 4) {
        header('Location: index.php');
        exit;
    }
}

// Restaurantes editáveis: Solar do Bacalhau (1), Italia (2), A Taberna (4)
$idsPermitidos = [1, 2, 4];

$listaRestaurantes = [];
if ($isAdminSite) {
    $listaRestaurantes = $bd->query("
        SELECT id, nome
        FROM restaurantes
        WHERE id IN (1, 2, 4)
        ORDER BY CASE id
            WHEN 1 THEN 1
            WHEN 2 THEN 2
            WHEN 4 THEN 3
            ELSE 4
        END
    ")->fetchAll();

    $idRest = isset($_GET['id']) ? (int)$_GET['id'] : 1;
    if (!in_array($idRest, $idsPermitidos, true)) {
        $idRest = 1;
    }
} else {
    // O gestor d'A Taberna fica sempre preso ao id = 4
    $idRest = 4;
}

$stmtRest = $bd->prepare("SELECT * FROM restaurantes WHERE id = ? LIMIT 1");
$stmtRest->execute([$idRest]);
$restaurante = $stmtRest->fetch();

if (!$restaurante) {
    http_response_code(404);
    exit('Restaurante não encontrado.');
}

$urlVoltar = $isAdminSite ? 'editar-restaurantes.php?id=' . $idRest : 'editar-restaurantes.php';
$erro = '';
$sucesso = '';

if (isset($_GET['ok'])) {
    if ($_GET['ok'] === 'dados') {
        $sucesso = 'Dados do restaurante atualizados com sucesso.';
    } elseif ($_GET['ok'] === 'prato_adicionado') {
        $sucesso = 'Prato adicionado à ementa com sucesso.';
    } elseif ($_GET['ok'] === 'prato_editado') {
        $sucesso = 'Prato atualizado com sucesso.';
    } elseif ($_GET['ok'] === 'prato_removido') {
        $sucesso = 'Prato removido da ementa.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';

    if ($acao === 'guardar_dados') {
        $nome = trim($_POST['nome'] ?? '');
        $localizacao = trim($_POST['localizacao'] ?? '');
        $morada = trim($_POST['morada'] ?? '');
        $tipoCozinha = trim($_POST['tipo_cozinha'] ?? '');
        $precoMedioRaw = str_replace(',', '.', trim($_POST['preco_medio'] ?? '0'));
        $precoMedio = is_numeric($precoMedioRaw) ? (float)$precoMedioRaw : -1;
        $horario = trim($_POST['horario'] ?? '');
        $descricao = trim($_POST['descricao'] ?? '');
        $desconto = (int)($_POST['desconto'] ?? 0);
        if ($desconto < 0) $desconto = 0;
        if ($desconto > 100) $desconto = 100;

        $imagem = $restaurante['imagem'];

        // Upload opcional de nova imagem
        if (isset($_FILES['imagem']) && $_FILES['imagem']['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['imagem']['error'] !== UPLOAD_ERR_OK) {
                $erro = 'Erro ao carregar a imagem.';
            } else {
                $ext = strtolower(pathinfo($_FILES['imagem']['name'], PATHINFO_EXTENSION));
                $extPermitidas = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
                if (!in_array($ext, $extPermitidas, true) || @getimagesize($_FILES['imagem']['tmp_name']) === false) {
                    $erro = 'Ficheiro inválido. Envie uma imagem JPG, PNG, WEBP ou GIF.';
                } elseif ($_FILES['imagem']['size'] > 5 * 1024 * 1024) {
                    $erro = 'A imagem não pode ultrapassar 5 MB.';
                } else {
                    $pastaUploads = dirname(__DIR__) . '/uploads';
                    if (!is_dir($pastaUploads)) {
                        mkdir($pastaUploads, 0775, true);
                    }
                    $nomeFicheiro = 'restaurante_' . $idRest . '_' . time() . '.' . $ext;
                    $destino = $pastaUploads . '/' . $nomeFicheiro;
                    if (move_uploaded_file($_FILES['imagem']['tmp_name'], $destino)) {
                        $imagem = 'uploads/' . $nomeFicheiro;
                    } else {
                        $erro = 'Não foi possível guardar a nova imagem.';
                    }
                }
            }
        }

        if ($erro === '') {
            if ($nome === '' || $localizacao === '' || $morada === '' || $tipoCozinha === '' || $horario === '' || $descricao === '' || $precoMedio < 0) {
                $erro = 'Preencha todos os campos obrigatórios com valores válidos.';
            } else {
                $stmtUpd = $bd->prepare("
                    UPDATE restaurantes
                    SET nome = ?, localizacao = ?, morada = ?, tipo_cozinha = ?, preco_medio = ?, horario = ?, descricao = ?, desconto = ?, imagem = ?
                    WHERE id = ?
                ");
                $stmtUpd->execute([
                    $nome,
                    $localizacao,
                    $morada,
                    $tipoCozinha,
                    $precoMedio,
                    $horario,
                    $descricao,
                    $desconto,
                    $imagem,
                    $idRest
                ]);
                header('Location: ' . $urlVoltar . ($isAdminSite ? '&' : '?') . 'ok=dados');
                exit;
            }
        }
    } elseif ($acao === 'adicionar_prato') {
        $prato = trim($_POST['prato'] ?? '');
        $descPrato = trim($_POST['descricao_prato'] ?? '');
        $precoRaw = str_replace(',', '.', trim($_POST['preco'] ?? ''));
        $preco = is_numeric($precoRaw) ? (float)$precoRaw : -1;

        if ($prato === '' || $preco < 0) {
            $erro = 'Indique o nome do prato e um preço válido.';
        } else {
            $stmtIns = $bd->prepare("INSERT INTO ementa (restaurante_id, prato, descricao, preco) VALUES (?, ?, ?, ?)");
            $stmtIns->execute([$idRest, $prato, $descPrato, $preco]);
            header('Location: ' . $urlVoltar . ($isAdminSite ? '&' : '?') . 'ok=prato_adicionado#ementa');
            exit;
        }
    } elseif ($acao === 'editar_prato') {
        $pratoId = (int)($_POST['prato_id'] ?? 0);
        $prato = trim($_POST['prato'] ?? '');
        $descPrato = trim($_POST['descricao_prato'] ?? '');
        $precoRaw = str_replace(',', '.', trim($_POST['preco'] ?? ''));
        $preco = is_numeric($precoRaw) ? (float)$precoRaw : -1;

        if ($pratoId <= 0 || $prato === '' || $preco < 0) {
            $erro = 'Dados do prato inválidos.';
        } else {
            $stmtUpdPrato = $bd->prepare("UPDATE ementa SET prato = ?, descricao = ?, preco = ? WHERE id = ? AND restaurante_id = ?");
            $stmtUpdPrato->execute([$prato, $descPrato, $preco, $pratoId, $idRest]);
            header('Location: ' . $urlVoltar . ($isAdminSite ? '&' : '?') . 'ok=prato_editado#ementa');
            exit;
        }
    } elseif ($acao === 'remover_prato') {
        $pratoId = (int)($_POST['prato_id'] ?? 0);
        if ($pratoId > 0) {
            $stmtDel = $bd->prepare("DELETE FROM ementa WHERE id = ? AND restaurante_id = ?");
            $stmtDel->execute([$pratoId, $idRest]);
        }
        header('Location: ' . $urlVoltar . ($isAdminSite ? '&' : '?') . 'ok=prato_removido#ementa');
        exit;
    }
}

$stmtEmenta = $bd->prepare("SELECT * FROM ementa WHERE restaurante_id = ? ORDER BY id ASC");
$stmtEmenta->execute([$idRest]);
$ementa = $stmtEmenta->fetchAll();

$mapaPaginas = [
    1 => '../solar-do-bacalhau.php',
    2 => '../italia.php',
    4 => '../taberna.php',
];
$paginaPublica = $mapaPaginas[$idRest] ?? '../index.php';
?>
<!doctype html>
<html lang="pt-PT">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $isAdminSite ? 'Editar Restaurantes' : 'Editar A Taberna' ?> · Boa Bucha</title>
  <script src="https://cdn.tailwindcss.com/3.4.17"></script>
</head>
<body class="bg-slate-100 text-slate-900">

  <header class="bg-slate-900 text-white">
    <div class="max-w-5xl mx-auto px-4 py-4 flex flex-wrap items-center justify-between gap-4">
      <span class="font-bold text-lg">
        <?= $isAdminSite ? 'Boa Bucha · <span class="text-amber-400">Admin</span>' : 'A Taberna · <span class="text-amber-400">Gestão</span>' ?>
      </span>
      <nav class="flex gap-4 text-sm">
        <a href="index.php" class="hover:underline">Reservas</a>
        <?php if ($isAdminSite): ?>
          <a href="editar-restaurantes.php" class="font-semibold text-amber-400">Editar Restaurantes</a>
          <a href="mensagens.php" class="hover:underline">Mensagens</a>
        <?php else: ?>
          <a href="editar-restaurantes.php" class="font-semibold text-amber-400">Editar A Taberna</a>
        <?php endif; ?>
        <a href="../index.php" class="hover:underline">Ver Site</a>
        <a href="../sair.php" class="text-red-300 hover:underline">Sair</a>
      </nav>
    </div>
  </header>

  <main class="max-w-5xl mx-auto px-4 py-8 flex flex-col gap-6">

    <!-- Seletor de Restaurante (só visível para o admin geral) -->
    <div class="flex flex-wrap items-center justify-between gap-3">
      <?php if ($isAdminSite): ?>
        <div class="flex flex-wrap gap-2">
          <?php foreach ($listaRestaurantes as $item): ?>
            <a
              href="editar-restaurantes.php?id=<?= (int)$item['id'] ?>"
              class="px-4 py-2 rounded text-sm font-semibold border transition <?= (int)$item['id'] === $idRest ? 'bg-amber-600 text-white border-amber-600' : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50' ?>"
            >
              <?= htmlspecialchars($item['nome']) ?>
            </a>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <div></div>
      <?php endif; ?>

      <a href="<?= htmlspecialchars($paginaPublica) ?>" target="_blank" class="text-sm text-amber-700 font-semibold hover:underline">
        Ver página de <?= htmlspecialchars($restaurante['nome']) ?> ↗
      </a>
    </div>

    <?php if ($erro !== ''): ?>
      <p class="bg-red-100 text-red-700 text-sm p-3 rounded"><?= htmlspecialchars($erro) ?></p>
    <?php endif; ?>

    <?php if ($sucesso !== ''): ?>
      <p class="bg-emerald-100 text-emerald-800 text-sm p-3 rounded"><?= htmlspecialchars($sucesso) ?></p>
    <?php endif; ?>

    <!-- Dados Gerais do Restaurante -->
    <section class="bg-white border border-slate-200 rounded-lg p-6">
      <h1 class="text-xl font-bold mb-4">Editar dados · <?= htmlspecialchars($restaurante['nome']) ?></h1>

      <form method="post" enctype="multipart/form-data" class="grid gap-4 md:grid-cols-2 text-sm">
        <input type="hidden" name="acao" value="guardar_dados">

        <div>
          <label for="nome" class="block font-medium mb-1">Nome do restaurante *</label>
          <input type="text" id="nome" name="nome" required value="<?= htmlspecialchars($restaurante['nome']) ?>" class="w-full border border-slate-300 rounded px-3 py-2">
          <p class="text-xs text-slate-500 mt-1">Se mudares o nome, confirma se os links por nome em <code>index.php</code> e <code>em-breve.php</code> continuam a corresponder.</p>
        </div>

        <div>
          <label for="tipo_cozinha" class="block font-medium mb-1">Tipo de cozinha *</label>
          <input type="text" id="tipo_cozinha" name="tipo_cozinha" required value="<?= htmlspecialchars($restaurante['tipo_cozinha']) ?>" class="w-full border border-slate-300 rounded px-3 py-2">
        </div>

        <div>
          <label for="localizacao" class="block font-medium mb-1">Localização (cidade) *</label>
          <input type="text" id="localizacao" name="localizacao" required value="<?= htmlspecialchars($restaurante['localizacao']) ?>" class="w-full border border-slate-300 rounded px-3 py-2">
        </div>

        <div>
          <label for="morada" class="block font-medium mb-1">Morada *</label>
          <input type="text" id="morada" name="morada" required value="<?= htmlspecialchars($restaurante['morada']) ?>" class="w-full border border-slate-300 rounded px-3 py-2">
        </div>

        <div>
          <label for="horario" class="block font-medium mb-1">Horário *</label>
          <input type="text" id="horario" name="horario" required value="<?= htmlspecialchars($restaurante['horario']) ?>" class="w-full border border-slate-300 rounded px-3 py-2">
        </div>

        <div class="grid grid-cols-2 gap-3">
          <div>
            <label for="preco_medio" class="block font-medium mb-1">Preço médio (€) *</label>
            <input type="number" step="0.01" min="0" id="preco_medio" name="preco_medio" required value="<?= htmlspecialchars(number_format((float)$restaurante['preco_medio'], 2, '.', '')) ?>" class="w-full border border-slate-300 rounded px-3 py-2">
          </div>
          <div>
            <label for="desconto" class="block font-medium mb-1">Desconto (%)</label>
            <input type="number" min="0" max="100" id="desconto" name="desconto" value="<?= (int)$restaurante['desconto'] ?>" class="w-full border border-slate-300 rounded px-3 py-2">
          </div>
        </div>

        <div class="md:col-span-2">
          <label for="descricao" class="block font-medium mb-1">Descrição *</label>
          <textarea id="descricao" name="descricao" rows="3" required class="w-full border border-slate-300 rounded px-3 py-2"><?= htmlspecialchars($restaurante['descricao']) ?></textarea>
        </div>

        <div class="md:col-span-2 flex flex-wrap items-center gap-4 border-t border-slate-100 pt-4">
          <img src="../<?= htmlspecialchars($restaurante['imagem']) ?>" alt="<?= htmlspecialchars($restaurante['nome']) ?>" class="w-32 h-20 object-cover rounded border border-slate-200">
          <div class="flex-1 min-w-[200px]">
            <label for="imagem" class="block font-medium mb-1">Alterar fotografia (opcional)</label>
            <input type="file" id="imagem" name="imagem" accept="image/jpeg,image/png,image/webp,image/gif" class="text-xs text-slate-600">
            <p class="text-xs text-slate-500 mt-1">Se não escolheres ficheiro, mantém a fotografia atual.</p>
          </div>
        </div>

        <div class="md:col-span-2">
          <button type="submit" class="bg-amber-600 text-white font-semibold px-5 py-2.5 rounded hover:bg-amber-700">
            Guardar alterações
          </button>
        </div>
      </form>
    </section>

    <!-- Gestão da Ementa -->
    <section id="ementa" class="bg-white border border-slate-200 rounded-lg p-6">
      <h2 class="text-xl font-bold mb-4">Ementa · <?= htmlspecialchars($restaurante['nome']) ?></h2>

      <?php if (empty($ementa)): ?>
        <p class="text-sm text-slate-500 mb-4">Este restaurante ainda não tem pratos registados.</p>
      <?php else: ?>
        <div class="space-y-3 mb-6">
          <?php foreach ($ementa as $prato): ?>
            <div class="border border-slate-200 rounded-lg p-4 bg-slate-50">
              <form method="post" class="grid gap-3 md:grid-cols-12 items-end text-sm">
                <input type="hidden" name="acao" value="editar_prato">
                <input type="hidden" name="prato_id" value="<?= (int)$prato['id'] ?>">

                <div class="md:col-span-4">
                  <label class="block text-xs font-medium text-slate-600 mb-1">Prato</label>
                  <input type="text" name="prato" required value="<?= htmlspecialchars($prato['prato']) ?>" class="w-full border border-slate-300 bg-white rounded px-3 py-1.5">
                </div>

                <div class="md:col-span-4">
                  <label class="block text-xs font-medium text-slate-600 mb-1">Descrição</label>
                  <input type="text" name="descricao_prato" value="<?= htmlspecialchars($prato['descricao'] ?? '') ?>" class="w-full border border-slate-300 bg-white rounded px-3 py-1.5">
                </div>

                <div class="md:col-span-2">
                  <label class="block text-xs font-medium text-slate-600 mb-1">Preço (€)</label>
                  <input type="number" step="0.01" min="0" name="preco" required value="<?= htmlspecialchars(number_format((float)$prato['preco'], 2, '.', '')) ?>" class="w-full border border-slate-300 bg-white rounded px-3 py-1.5">
                </div>

                <div class="md:col-span-2">
                  <button type="submit" class="w-full bg-slate-900 text-white font-semibold px-3 py-1.5 rounded hover:bg-slate-700 text-xs">
                    Guardar
                  </button>
                </div>
              </form>

              <form method="post" class="mt-2 text-right" onsubmit="return confirm('Tem a certeza que pretende remover este prato?');">
                <input type="hidden" name="acao" value="remover_prato">
                <input type="hidden" name="prato_id" value="<?= (int)$prato['id'] ?>">
                <button type="submit" class="text-xs text-red-600 hover:underline">Remover prato</button>
              </form>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <!-- Adicionar Novo Prato -->
      <div class="border-t border-slate-200 pt-5">
        <h3 class="font-bold text-base mb-3">Adicionar novo prato</h3>
        <form method="post" class="grid gap-3 md:grid-cols-12 items-end text-sm">
          <input type="hidden" name="acao" value="adicionar_prato">

          <div class="md:col-span-4">
            <label for="novo_prato" class="block text-xs font-medium text-slate-600 mb-1">Prato *</label>
            <input type="text" id="novo_prato" name="prato" required placeholder="Ex: Lombo de Bacalhau" class="w-full border border-slate-300 rounded px-3 py-2">
          </div>

          <div class="md:col-span-4">
            <label for="nova_desc" class="block text-xs font-medium text-slate-600 mb-1">Descrição</label>
            <input type="text" id="nova_desc" name="descricao_prato" placeholder="Breve descrição do prato" class="w-full border border-slate-300 rounded px-3 py-2">
          </div>

          <div class="md:col-span-2">
            <label for="novo_preco" class="block text-xs font-medium text-slate-600 mb-1">Preço (€) *</label>
            <input type="number" step="0.01" min="0" id="novo_preco" name="preco" required placeholder="0.00" class="w-full border border-slate-300 rounded px-3 py-2">
          </div>

          <div class="md:col-span-2">
            <button type="submit" class="w-full bg-amber-600 text-white font-semibold px-3 py-2 rounded hover:bg-amber-700">
              Adicionar
            </button>
          </div>
        </form>
      </div>
    </section>

  </main>
</body>
</html>