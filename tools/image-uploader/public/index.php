<?php
declare(strict_types=1);

session_start();
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$config = require dirname(__DIR__) . '/config/presets.php';
require_once dirname(__DIR__) . '/src/ImageProcessor.php';

$processor = new ImageProcessor($config);
$presets = $processor->getEnabledPresets();
$csrfToken = $_SESSION['csrf_token'];
$sitePort = preg_replace('/[^0-9]/', '', (string) (getenv('SITE_PORT') ?: '8080')) ?: '8080';

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Processador de Imagens — Portfólio (Ambiente Local)</title>
  <link rel="stylesheet" href="/style.css">
</head>
<body>
  <header class="topbar">
    <div class="topbar-inner">
      <div>
        <span class="badge-local">Ambiente Local</span>
        <h1>Processador de Imagens do Portfólio</h1>
      </div>
      <a class="site-link" href="http://127.0.0.1:<?= htmlspecialchars($sitePort, ENT_QUOTES, 'UTF-8') ?>/" target="_blank" rel="noopener noreferrer">
        Abrir site local (:<?= htmlspecialchars($sitePort, ENT_QUOTES, 'UTF-8') ?>) &rarr;
      </a>
    </div>
  </header>

  <main class="container">
    <section class="panel" aria-labelledby="config-heading">
      <h2 id="config-heading">1. Selecionar categoria e imagem original</h2>

      <div class="form-grid">
        <div class="field">
          <label for="preset-select">Categoria (Preset)</label>
          <select id="preset-select" name="preset_id">
            <?php foreach ($presets as $preset): ?>
              <option value="<?= htmlspecialchars($preset['id'], ENT_QUOTES, 'UTF-8') ?>">
                <?= htmlspecialchars($preset['name'], ENT_QUOTES, 'UTF-8') ?>
                (<?= (int) $preset['width'] ?>&times;<?= (int) $preset['height'] ?> px · <?= strtoupper($preset['format']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="field">
          <label for="image-input">Imagem original (JPEG, PNG ou WebP · máx. 10 MB)</label>
          <input type="file" id="image-input" accept="image/jpeg,image/png,image/webp">
        </div>
      </div>

      <div id="preset-details" class="preset-info" aria-live="polite"></div>
    </section>

    <div class="workspace-grid">
      <section class="panel" aria-labelledby="crop-heading">
        <div class="panel-header-row">
          <h2 id="crop-heading">2. Ajustar recorte</h2>
          <div class="controls" role="group" aria-label="Controles de recorte">
            <button type="button" id="btn-zoom-in" class="btn-tool" disabled>Zoom +</button>
            <button type="button" id="btn-zoom-out" class="btn-tool" disabled>Zoom &minus;</button>
            <button type="button" id="btn-rotate-left" class="btn-tool" disabled>Girar &minus;90&deg;</button>
            <button type="button" id="btn-rotate-right" class="btn-tool" disabled>Girar +90&deg;</button>
            <button type="button" id="btn-reset" class="btn-tool" disabled>Resetar</button>
          </div>
        </div>

        <div id="cropper-stage" class="cropper-stage">
          <p class="stage-placeholder">Selecione uma imagem acima para iniciar o recorte com proporção travada pelo preset.</p>
        </div>
      </section>

      <aside class="panel" aria-labelledby="preview-heading">
        <h2 id="preview-heading">3. Prévia e confirmação</h2>

        <div class="preview-box">
          <canvas id="preview-canvas" width="320" height="320"></canvas>
        </div>
        <p id="preview-meta" class="preview-meta">Aguardando imagem.</p>

        <div id="status-box" class="status-box" role="status" aria-live="polite" hidden></div>

        <div id="confirm-actions" class="confirm-box" hidden>
          <p id="confirm-message" class="confirm-message"></p>
          <div class="confirm-buttons">
            <button type="button" id="btn-confirm-action" class="btn-primary">Confirmar e continuar</button>
            <button type="button" id="btn-cancel-action" class="btn-secondary">Cancelar</button>
          </div>
        </div>

        <button type="button" id="btn-process" class="btn-primary btn-full" disabled>
          Processar e salvar no repositório
        </button>
      </aside>
    </div>
  </main>

  <script>
    window.UPLOADER_CONFIG = <?= json_encode([
        'csrfToken' => $csrfToken,
        'presets' => $presets,
        'maxBytes' => $config['limits']['max_file_bytes'],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
  </script>
  <script src="/vendor/cropperjs/cropper.min.js"></script>
  <script src="/app.js"></script>
</body>
</html>
