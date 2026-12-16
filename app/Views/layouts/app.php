<!DOCTYPE html>
<html lang="<?= e(current_locale()) ?>" dir="<?= e(current_dir()) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title><?= e($title ?? __('common.app_name')) ?> — <?= e(__('common.app_name')) ?></title>
    <link rel="stylesheet" href="<?= e(asset_url('css/app.css')) ?>">
</head>
<body class="min-h-screen bg-surface-bg text-ink-primary"
      data-currency-symbol="<?= e(__('common.currency_dh')) ?>"
      data-i18n-network-error="<?= e(__('common.error_generic')) ?>"
      data-i18n-unexpected-error="<?= e(__('common.server_error')) ?>"
      data-i18n-confirm="<?= e(__('common.confirm')) ?>"
      data-i18n-cancel="<?= e(__('common.cancel')) ?>">

    <?= \Core\Response::partial('components/sidebar') ?>

    <div class="lg:ps-64 min-h-screen flex flex-col">
        <?= \Core\Response::partial('components/topbar', ['title' => $title ?? __('nav.dashboard')]) ?>

        <main class="flex-1 p-4 sm:p-6">
            <?= $content ?>
        </main>
    </div>

    <div id="toast-container" class="fixed bottom-4 end-4 z-50 flex flex-col gap-2 max-w-sm no-print"></div>
    <?= \Core\Response::partial('components/confirm_dialog') ?>

    <script src="<?= e(asset_url('js/i18n.js')) ?>" defer></script>
    <script src="<?= e(asset_url('js/money.js')) ?>" defer></script>
    <script src="<?= e(asset_url('js/api.js')) ?>" defer></script>
    <script src="<?= e(asset_url('js/app.js')) ?>" defer></script>
    <?php foreach (($scripts ?? []) as $scriptPath): ?>
        <script src="<?= e(asset_url($scriptPath)) ?>" defer></script>
    <?php endforeach; ?>
</body>
</html>
