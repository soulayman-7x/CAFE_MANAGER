<section>
    <h1><?= e((string) ($status ?? 500)) ?></h1>
    <p><?= e($message ?? __('common.error_generic')) ?></p>
    <?php if (!empty($refId)): ?>
        <p><?= e($refId) ?></p>
    <?php endif; ?>
</section>
