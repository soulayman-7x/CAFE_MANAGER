<section class="w-full max-w-md card p-6 sm:p-8 text-center">
    <div class="text-4xl font-bold text-brand-primary"><?= e((string) ($status ?? 500)) ?></div>
    <p class="mt-3 text-base font-semibold text-ink-primary"><?= e($message ?? __('common.error_generic')) ?></p>
    <?php if (!empty($refId)): ?>
        <p class="mt-2 text-xs text-ink-muted"><?= e(__('common.reference_code')) ?>: <?= e($refId) ?></p>
    <?php endif; ?>
    <div class="mt-6">
        <a href="<?= e(app_url('/')) ?>" class="btn-primary"><?= e(__('common.back_home')) ?></a>
    </div>
</section>
