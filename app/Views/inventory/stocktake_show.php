<?php
declare(strict_types=1);
$locale = current_locale();
$isLocked = !in_array((string) $stocktake['status'], ['draft', 'in_progress'], true);
?>
<section class="space-y-6">
    <?php if (!empty($success)): ?>
        <?= \Core\Response::partial('components/alert', ['type' => 'success', 'message' => $success]) ?>
    <?php endif; ?>

    <div class="flex flex-wrap items-center justify-between gap-3">
        <?= \Core\Response::partial('inventory/_tabs', ['activeTab' => 'stocktakes']) ?>
        <a href="<?= e(app_url('/stocktakes')) ?>" class="btn-secondary"><?= e(__('inventory.back')) ?></a>
    </div>

    <div class="card p-4 flex flex-wrap items-center justify-between gap-4 text-sm">
        <div>
            <div class="font-mono font-bold text-ink-primary"><?= e($stocktake['stocktake_number']) ?></div>
            <div class="text-xs text-ink-muted">
                <?= e($locale === 'ar' ? $stocktake['location_name_ar'] : $stocktake['location_name_fr']) ?>
                — <?= e(__('inventory.started_by')) ?>: <?= e($stocktake['started_by_name']) ?>
            </div>
        </div>
        <div class="flex items-center gap-3">
            <?= \Core\Response::partial('components/badge', [
                'tone' => $stocktake['status'] === 'approved' ? 'success' : 'warning',
                'label' => __('inventory.status_' . $stocktake['status']),
            ]) ?>
            <?php if (!$isLocked): ?>
                <form method="POST" action="<?= e(app_url('/stocktakes/' . (int) $stocktake['id'] . '/approve')) ?>">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn-primary text-xs"><?= e(__('inventory.approve_stocktake')) ?></button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <form method="POST" action="<?= e(app_url('/stocktakes/' . (int) $stocktake['id'] . '/count')) ?>" class="card overflow-hidden">
        <?= csrf_field() ?>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-start">
                <thead class="bg-surface-bg border-b border-line-border text-xs font-semibold text-ink-muted">
                    <tr>
                        <th class="px-4 py-3 text-start"><?= e(__('inventory.sku')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('inventory.items_title')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('inventory.theoretical_qty')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('inventory.counted_qty')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('inventory.variance_qty')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('inventory.notes')) ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line-border">
                    <?php foreach ($items as $row): ?>
                        <?php $varCmp = \App\Helpers\Money::cmp((string) $row['variance_quantity'], '0.000', 3); ?>
                        <tr>
                            <td class="px-4 py-2 font-mono text-xs"><?= e($row['sku']) ?></td>
                            <td class="px-4 py-2 font-semibold"><?= e($locale === 'ar' ? $row['name_ar'] : $row['name_fr']) ?></td>
                            <td class="px-4 py-2 text-ink-muted"><?= e((string) $row['theoretical_quantity']) ?> <?= e($row['unit_symbol']) ?></td>
                            <td class="px-4 py-2">
                                <input type="text"
                                       name="counts[<?= e((string) $row['item_id']) ?>]"
                                       value="<?= e((string) $row['counted_quantity']) ?>"
                                       <?= $isLocked ? 'readonly' : '' ?>
                                       class="input-field max-w-[140px]">
                            </td>
                            <td class="px-4 py-2 font-semibold <?= $varCmp < 0 ? 'text-status-danger' : ($varCmp > 0 ? 'text-status-success' : 'text-ink-muted') ?>">
                                <?= e((string) $row['variance_quantity']) ?> <?= e($row['unit_symbol']) ?>
                            </td>
                            <td class="px-4 py-2">
                                <input type="text"
                                       name="item_notes[<?= e((string) $row['item_id']) ?>]"
                                       value="<?= e((string) ($row['notes'] ?? '')) ?>"
                                       <?= $isLocked ? 'readonly' : '' ?>
                                       class="input-field">
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if (!$isLocked): ?>
            <div class="p-4 border-t border-line-border flex justify-end">
                <button type="submit" class="btn-secondary"><?= e(__('inventory.save_counts')) ?></button>
            </div>
        <?php endif; ?>
    </form>
</section>
