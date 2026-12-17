<?php
declare(strict_types=1);
$locale = current_locale();
?>
<section class="space-y-6">
    <?php if (!empty($success)): ?>
        <?= \Core\Response::partial('components/alert', ['type' => 'success', 'message' => $success]) ?>
    <?php endif; ?>

    <div class="flex flex-wrap items-center justify-between gap-3">
        <?= \Core\Response::partial('inventory/_tabs', ['activeTab' => 'stocktakes']) ?>
    </div>

    <form method="POST" action="<?= e(app_url('/stocktakes/start')) ?>" class="card p-4 grid grid-cols-1 md:grid-cols-3 gap-3 items-end">
        <?= csrf_field() ?>
        <div>
            <label class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('inventory.location')) ?></label>
            <select name="location_id" class="input-field">
                <?php foreach ($locations as $loc): ?>
                    <option value="<?= e((string) $loc['id']) ?>"><?= e($locale === 'ar' ? $loc['name_ar'] : $loc['name_fr']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('inventory.notes')) ?></label>
            <input type="text" name="notes" class="input-field">
        </div>
        <button type="submit" class="btn-primary"><?= e(__('inventory.start_stocktake')) ?></button>
    </form>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-start">
                <thead class="bg-surface-bg border-b border-line-border text-xs font-semibold text-ink-muted">
                    <tr>
                        <th class="px-4 py-3 text-start"><?= e(__('inventory.stocktake_number')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('inventory.location')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('common.status')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('inventory.items_count')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('inventory.variances')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('inventory.started_at')) ?></th>
                        <th class="px-4 py-3 text-end"><?= e(__('common.actions')) ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line-border">
                    <?php if (empty($stocktakes)): ?>
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-ink-muted"><?= e(__('common.no_data')) ?></td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($stocktakes as $st): ?>
                            <tr>
                                <td class="px-4 py-3 font-mono text-xs font-semibold"><?= e($st['stocktake_number']) ?></td>
                                <td class="px-4 py-3"><?= e($locale === 'ar' ? $st['location_name_ar'] : $st['location_name_fr']) ?></td>
                                <td class="px-4 py-3 text-xs font-semibold"><?= e(__('inventory.status_' . $st['status'])) ?></td>
                                <td class="px-4 py-3"><?= e((string) $st['items_count']) ?></td>
                                <td class="px-4 py-3 font-semibold"><?= e((string) ($st['variance_items_count'] ?? 0)) ?></td>
                                <td class="px-4 py-3 text-xs text-ink-muted"><?= e(format_datetime((string) $st['started_at'])) ?></td>
                                <td class="px-4 py-3 text-end">
                                    <a href="<?= e(app_url('/stocktakes/' . (int) $st['id'])) ?>" class="btn-secondary px-3 py-1.5 text-xs min-h-[36px]">
                                        <?= e(__('inventory.open')) ?>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
