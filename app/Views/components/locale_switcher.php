<?php
declare(strict_types=1);
$locale = current_locale();
$nextLocale = $locale === 'ar' ? 'fr' : 'ar';
$nextLabel = $nextLocale === 'ar' ? __('common.language_ar') : __('common.language_fr');
$redirectTo = $redirectTo ?? '';
?>
<form method="POST" action="<?= e(app_url('/locale')) ?>" class="inline-flex">
    <?= csrf_field() ?>
    <input type="hidden" name="locale" value="<?= e($nextLocale) ?>">
    <?php if ($redirectTo !== ''): ?>
        <input type="hidden" name="redirect_to" value="<?= e($redirectTo) ?>">
    <?php endif; ?>
    <button type="submit"
            class="btn-secondary px-3 py-2 text-xs min-h-[38px]"
            aria-label="<?= e(__('common.switch_language')) ?>">
        <span><?= e($nextLabel) ?></span>
    </button>
</form>
