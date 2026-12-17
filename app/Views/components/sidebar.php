<?php
declare(strict_types=1);
$user = auth()->user();
$currentPath = \Core\Application::getInstance()->currentPath();
$navItems = [
    [
        'label' => __('nav.dashboard'),
        'href' => app_url('/dashboard'),
        'active' => $currentPath === '/dashboard',
        'visible' => true,
    ],
    [
        'label' => __('nav.pos'),
        'href' => app_url('/pos'),
        'active' => $currentPath === '/pos',
        'visible' => auth()->can('pos.access'),
    ],
    [
        'label' => __('nav.orders'),
        'href' => app_url('/orders'),
        'active' => str_starts_with($currentPath, '/orders'),
        'visible' => auth()->can('pos.access'),
    ],
    [
        'label' => __('nav.kitchen'),
        'href' => app_url('/kitchen/bar'),
        'active' => str_starts_with($currentPath, '/kitchen'),
        'visible' => auth()->can('kitchen.view'),
    ],
    [
        'label' => __('nav.tables'),
        'href' => app_url('/tables'),
        'active' => str_starts_with($currentPath, '/tables'),
        'visible' => auth()->can('tables.view'),
    ],
    [
        'label' => __('nav.reservations'),
        'href' => app_url('/reservations'),
        'active' => str_starts_with($currentPath, '/reservations'),
        'visible' => auth()->can('reservations.view'),
    ],
    [
        'label' => __('nav.menu'),
        'href' => app_url('/menu'),
        'active' => str_starts_with($currentPath, '/menu'),
        'visible' => auth()->can('menu.view'),
    ],
    [
        'label' => __('nav.inventory'),
        'href' => app_url('/inventory'),
        'active' => str_starts_with($currentPath, '/inventory') || str_starts_with($currentPath, '/stocktakes'),
        'visible' => auth()->can('inventory.view'),
    ],
    [
        'label' => __('nav.recipes'),
        'href' => app_url('/recipes'),
        'active' => str_starts_with($currentPath, '/recipes'),
        'visible' => auth()->can('recipes.manage'),
    ],
    [
        'label' => __('nav.purchasing'),
        'href' => app_url('/purchases'),
        'active' => str_starts_with($currentPath, '/purchases') || str_starts_with($currentPath, '/suppliers'),
        'visible' => auth()->can('purchasing.view') || auth()->can('suppliers.manage'),
    ],
    [
        'label' => __('nav.employees'),
        'href' => app_url('/employees'),
        'active' => str_starts_with($currentPath, '/employees'),
        'visible' => auth()->can('employees.view'),
    ],
    [
        'label' => __('nav.users'),
        'href' => app_url('/users'),
        'active' => str_starts_with($currentPath, '/users'),
        'visible' => auth()->can('users.manage'),
    ],
    [
        'label' => __('nav.roles'),
        'href' => app_url('/roles'),
        'active' => str_starts_with($currentPath, '/roles'),
        'visible' => auth()->can('roles.manage'),
    ],
    [
        'label' => __('nav.branches'),
        'href' => app_url('/branches'),
        'active' => str_starts_with($currentPath, '/branches'),
        'visible' => auth()->can('branches.manage'),
    ],
    [
        'label' => __('nav.settings'),
        'href' => app_url('/settings'),
        'active' => str_starts_with($currentPath, '/settings'),
        'visible' => auth()->can('settings.manage'),
    ],
    [
        'label' => __('nav.audit_logs'),
        'href' => app_url('/audit-logs'),
        'active' => str_starts_with($currentPath, '/audit-logs'),
        'visible' => auth()->can('audit.view'),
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
