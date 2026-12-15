<!DOCTYPE html>
<html lang="<?= e(current_locale()) ?>" dir="<?= e(current_dir()) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title><?= e($title ?? __('common.app_name')) ?> — <?= e(__('common.app_name')) ?></title>
    <link rel="stylesheet" href="<?= e(asset_url('css/app.css')) ?>">
</head>
<body class="min-h-screen bg-surface-bg text-ink-primary flex flex-col"
      data-currency-symbol="<?= e(__('common.currency_dh')) ?>">
    <div class="w-full max-w-6xl mx-auto px-4 pt-4 flex items-center justify-between">
        <div class="flex items-center gap-2.5">
            <span class="inline-flex items-center justify-center w-9 h-9 rounded-lg bg-brand-primary text-white text-sm font-bold">7X</span>
            <span class="font-bold text-ink-primary"><?= e(__('common.app_name')) ?></span>
        </div>
        <?= \Core\Response::partial('components/locale_switcher') ?>
    </div>

    <main class="flex-1 flex items-center justify-center p-4 sm:p-6">
        <?= $content ?>
    </main>

    <script src="<?= e(asset_url('js/app.js')) ?>" defer></script>
</body>
</html>
