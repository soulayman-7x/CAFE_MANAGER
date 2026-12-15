<?php
declare(strict_types=1);
$user = auth()->user();
$navItems = [
    [
        'label' => __('nav.dashboard'),
        'href' => app_url('/dashboard'),
        'active' => true,
        'visible' => true,
    ],
];
?>
<div id="sidebar-backdrop" class="fixed inset-0 z-30 hidden bg-ink-primary/40 lg:hidden"></div>

<aside id="app-sidebar"
       class="fixed inset-y-0 start-0 z-40 hidden w-64 flex-col bg-surface-card border-e border-line-border lg:flex no-print">
    <div class="flex items-center justify-between h-16 px-5 border-b border-line-border">
        <a href="<?= e(app_url('/dashboard')) ?>" class="flex items-center gap-2.5 text-ink-primary font-bold text-base">
            <span class="inline-flex items-center justify-center w-9 h-9 rounded-lg bg-brand-primary text-white text-sm font-bold">7X</span>
            <span><?= e(__('common.app_name')) ?></span>
        </a>
        <button id="sidebar-close-btn" type="button" class="lg:hidden p-2 rounded-lg text-ink-muted hover:bg-surface-bg" aria-label="<?= e(__('common.close')) ?>">
            &times;
        </button>
    </div>

    <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-1" aria-label="Main">
        <?php foreach ($navItems as $item): ?>
            <?php if (!$item['visible']) {
                continue;
            } ?>
            <a href="<?= e($item['href']) ?>"
               class="flex items-center gap-3 px-3.5 py-2.5 min-h-[44px] rounded-lg text-sm font-semibold transition-colors <?= $item['active'] ? 'bg-brand-primary/10 text-brand-primary' : 'text-ink-muted hover:bg-surface-bg hover:text-ink-primary' ?>">
                <span><?= e($item['label']) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <?php if ($user !== null): ?>
        <div class="p-4 border-t border-line-border text-xs text-ink-muted">
            <div class="font-semibold text-ink-primary truncate"><?= e($user['full_name'] ?? '') ?></div>
            <div class="mt-0.5 truncate"><?= e(implode(', ', $user['roles'] ?? [])) ?></div>
        </div>
    <?php endif; ?>
</aside>
