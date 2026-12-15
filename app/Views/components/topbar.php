<?php
declare(strict_types=1);
$user = auth()->user();
?>
<header class="sticky top-0 z-20 h-16 bg-surface-card border-b border-line-border px-4 sm:px-6 flex items-center justify-between gap-4 no-print">
    <div class="flex items-center gap-3">
        <button id="sidebar-open-btn"
                type="button"
                class="lg:hidden inline-flex items-center justify-center w-11 h-11 rounded-lg border border-line-border text-ink-primary hover:bg-surface-bg"
                aria-label="Menu">
            &#9776;
        </button>
        <h1 class="text-base sm:text-lg font-bold text-ink-primary truncate"><?= e($title ?? __('nav.dashboard')) ?></h1>
    </div>

    <div class="flex items-center gap-2.5">
        <?= \Core\Response::partial('components/locale_switcher') ?>

        <?php if ($user !== null): ?>
            <form method="POST" action="<?= e(app_url('/logout')) ?>" class="inline-flex">
                <?= csrf_field() ?>
                <button type="submit" class="btn-secondary px-3 py-2 text-xs min-h-[38px]">
                    <?= e(__('auth.logout_button')) ?>
                </button>
            </form>
        <?php endif; ?>
    </div>
</header>
