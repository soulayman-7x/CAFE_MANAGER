<?php
declare(strict_types=1);
$totalPages = max(1, (int) ceil(($total ?? 0) / max(1, ($perPage ?? 25))));
$f = $filters ?? [];
$queryBase = http_build_query(array_filter([
    'q' => $f['q'] ?? null,
    'user_id' => $f['user_id'] ?? null,
    'entity_type' => $f['entity_type'] ?? null,
    'date_from' => $f['date_from'] ?? null,
    'date_to' => $f['date_to'] ?? null,
], static fn ($v): bool => $v !== null && $v !== ''));
?>
<section class="space-y-6">
    <form method="GET" action="<?= e(app_url('/audit-logs')) ?>" class="card p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
        <input name="q" type="text" class="input-field" value="<?= e($f['q'] ?? '') ?>" placeholder="<?= e(__('common.search')) ?>">

        <select name="user_id" class="input-field">
            <option value=""><?= e(__('admin.all_users')) ?></option>
            <?php foreach ($users as $u): ?>
                <option value="<?= e((string) $u['id']) ?>" <?= ((int) ($f['user_id'] ?? 0)) === (int) $u['id'] ? 'selected' : '' ?>>
                    <?= e($u['username']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <select name="entity_type" class="input-field">
            <option value=""><?= e(__('admin.all_entities')) ?></option>
            <?php foreach ($entityTypes as $et): ?>
                <option value="<?= e($et) ?>" <?= ($f['entity_type'] ?? '') === $et ? 'selected' : '' ?>>
                    <?= e($et) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <input name="date_from" type="date" class="input-field" value="<?= e($f['date_from'] ?? '') ?>">
        <input name="date_to" type="date" class="input-field" value="<?= e($f['date_to'] ?? '') ?>">

        <div class="flex items-center gap-2">
            <button type="submit" class="btn-primary flex-1"><?= e(__('admin.filter')) ?></button>
            <a href="<?= e(app_url('/audit-logs')) ?>" class="btn-secondary"><?= e(__('admin.reset')) ?></a>
        </div>
    </form>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-start">
                <thead class="bg-surface-bg border-b border-line-border text-xs font-semibold text-ink-muted">
                    <tr>
                        <th class="px-4 py-3 text-start"><?= e(__('admin.timestamp')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('auth.username')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('admin.action')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('admin.entity')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('admin.details')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('admin.ip_address')) ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line-border">
                    <?php if (empty($items)): ?>
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-ink-muted"><?= e(__('common.no_data')) ?></td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($items as $row): ?>
                            <tr>
                                <td class="px-4 py-3 text-xs text-ink-muted whitespace-nowrap">
                                    <?= e(format_datetime((string) $row['created_at'])) ?>
                                </td>
                                <td class="px-4 py-3 font-semibold text-ink-primary"><?= e($row['username'] ?? '-') ?></td>
                                <td class="px-4 py-3">
                                    <?= \Core\Response::partial('components/badge', ['tone' => 'primary', 'label' => $row['action']]) ?>
                                </td>
                                <td class="px-4 py-3 text-ink-muted">
                                    <?= e($row['entity_type'] . ($row['entity_id'] !== null ? ' #' . $row['entity_id'] : '')) ?>
                                </td>
                                <td class="px-4 py-3 text-xs text-ink-muted max-w-md truncate">
                                    <?= e($row['new_values'] ?? $row['old_values'] ?? '-') ?>
                                </td>
                                <td class="px-4 py-3 text-xs text-ink-muted"><?= e($row['ip_address'] ?? '-') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php if ($totalPages > 1): ?>
        <div class="flex items-center justify-between text-xs text-ink-muted">
            <span><?= e(__('admin.page_info', ['page' => $page, 'pages' => $totalPages, 'total' => $total])) ?></span>
            <div class="flex items-center gap-2">
                <?php if ($page > 1): ?>
                    <a href="<?= e(app_url('/audit-logs?page=' . ($page - 1) . ($queryBase !== '' ? '&' . $queryBase : ''))) ?>" class="btn-secondary px-3 py-1.5 text-xs min-h-[36px]"><?= e(__('admin.prev_page')) ?></a>
                <?php endif; ?>
                <?php if ($page < $totalPages): ?>
                    <a href="<?= e(app_url('/audit-logs?page=' . ($page + 1) . ($queryBase !== '' ? '&' . $queryBase : ''))) ?>" class="btn-secondary px-3 py-1.5 text-xs min-h-[36px]"><?= e(__('admin.next_page')) ?></a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</section>
