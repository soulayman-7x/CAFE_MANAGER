<!DOCTYPE html>
<html lang="<?= e(current_locale()) ?>" dir="<?= e(current_dir()) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? __('common.app_name')) ?> — <?= e(__('common.app_name')) ?></title>
</head>
<body>
    <main>
        <?= $content ?>
    </main>
</body>
</html>
