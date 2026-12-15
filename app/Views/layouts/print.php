<!DOCTYPE html>
<html lang="<?= e(current_locale()) ?>" dir="<?= e(current_dir()) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? __('common.app_name')) ?></title>
    <link rel="stylesheet" href="<?= e(asset_url('css/app.css')) ?>">
</head>
<body class="bg-white text-ink-primary">
    <main class="receipt-80mm p-2">
        <?= $content ?>
    </main>
</body>
</html>
