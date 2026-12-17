<?php
declare(strict_types=1);
$locale = current_locale();
$f = $filters ?? [];
?>
<section class="space-y-6">
    <?php if (!empty($success)): ?>
        <?= \Core\Response::partial('components/alert', ['type' => 'success', 'message' => $success]) ?>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <?= \Core\Response::partial('components/alert', ['type' => 'error', 'message' => $error]) ?>
    <?php endif; ?>

    <div class="flex flex-wrap items-center justify-between gap-3">
        <?= \Core\Response::partial('inventory/_tabs', ['activeTab' => 'items']) ?>
        <?php if (auth()->can('inventory.adjust')): ?>
            <a href="<?= e(app_url('/inventory/items/create')) ?>" class="btn-primary"><?= e(__('inventory.add_item')) ?></a>
        <?php endif; ?>
    </div>

    <?php if (!empty($lowAlerts) || !empty($expiryAlerts)): ?>
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <?php if (!empty($lowAlerts)): ?>
                <div class="card p-4 border-status-warning/40 bg-status-warning/5">
                    <h2 class="text-sm font-bold text-status-warning mb-2">
                        <?= e(__('inventory.low_stock_alerts')) ?> (<?= e((string) count($lowAlerts)) ?>)
                    </h2>
                    <ul class="space-y-1 text-xs text-ink-primary">
                        <?php foreach (array_slice($lowAlerts, 0, 5) as $al): ?>
                            <li class="flex items-center justify-between gap-2">
                                <span><?= e($al['sku']) ?> — <?= e($locale === 'ar' ? $al['name_ar'] : $al['name_fr']) ?></span>
                                <span class="font-semibold text-status-danger">
                                    <?= e((string) $al['total_quantity']) ?> / <?= e((string) $al['minimum_stock']) ?> <?= e((string) $al['unit_symbol']) ?>
                                </span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if (!empty($expiryAlerts)): ?>
                <div class="card p-4 border-status-danger/40 bg-status-danger/5">
                    <h2 class="text-sm font-bold text-status-danger mb-2">
                        <?= e(__('inventory.near_expiry_alerts')) ?> (<?= e((string) count($expiryAlerts)) ?>)
                    </h2>
                    <ul class="space-y-1 text-xs text-ink-primary">
                        <?php foreach (array_slice($expiryAlerts, 0, 5) as $ex): ?>
                            <li class="flex items-center justify-between gap-2">
                                <span><?= e($ex['sku']) ?> (<?= e($ex['batch_code']) ?>)</span>
                                <span class="font-semibold text-status-danger"><?= e((string) $ex['expiry_date']) ?> (<?= e((string) $ex['remaining_quantity']) ?>)</span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <form method="GET" action="<?= e(app_url('/inventory')) ?>" class="card p-4 grid grid-cols-1 sm:grid-cols-4 gap-3 items-center">
        <input name="q" type="text" class="input-field" value="<?= e($f['q'] ?? '') ?>" placeholder="<?= e(__('common.search')) ?>">
        <select name="item_type" class="input-field">
            <option value=""><?= e(__('inventory.all_types')) ?></option>
            <?php foreach (['raw', 'finished', 'direct', 'packaging', 'supplies'] as $t): ?>
                <option value="<?= e($t) ?>" <?= ($f['item_type'] ?? '') === $t ? 'selected' : '' ?>>
                    <?= e(__('inventory.type_' . $t)) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <label class="inline-flex items-center gap-2 text-sm text-ink-primary">
            <input type="checkbox" name="low_only" value="1" <?= !empty($f['low_only']) ? 'checked' : '' ?>>
            <span><?= e(__('inventory.low_stock_only')) ?></span>
        </label>
        <button type="submit" class="btn-secondary"><?= e(__('admin.filter')) ?></button>
    </form>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-start">
                <thead class="bg-surface-bg border-b border-line-border text-xs font-semibold text-ink-muted">
                    <tr>
                        <th class="px-4 py-3 text-start"><?= e(__('inventory.sku')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('inventory.items_title')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('inventory.item_type')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('inventory.current_balance')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('inventory.minimum_stock')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('inventory.weighted_cost')) ?></th>
                        <th class="px-4 py-3 text-end"><?= e(__('common.actions')) ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line-border">
                    <?php if (empty($items)): ?>
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-ink-muted"><?= e(__('common.no_data')) ?></td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($items as $it): ?>
                            <?php $isLow = \App\Helpers\Money::cmp((string) $it['total_quantity'], (string) $it['minimum_stock'], 3) <= 0; ?>
                            <tr>
                                <td class="px-4 py-3 font-mono text-xs"><?= e($it['sku']) ?></td>
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-ink-primary"><?= e($locale === 'ar' ? $it['name_ar'] : $it['name_fr']) ?></div>
                                    <div class="text-xs text-ink-muted"><?= e($locale === 'ar' ? $it['name_fr'] : $it['name_ar']) ?></div>
                                </td>
                                <td class="px-4 py-3 text-ink-muted"><?= e(__('inventory.type_' . $it['item_type'])) ?></td>
                                <td class="px-4 py-3 font-semibold <?= $isLow ? 'text-status-danger' : 'text-ink-primary' ?>">
                                    <?= e((string) $it['total_quantity']) ?> <?= e((string) $it['unit_symbol']) ?>
                                </td>
                                <td class="px-4 py-3 text-ink-muted"><?= e((string) $it['minimum_stock']) ?> <?= e((string) $it['unit_symbol']) ?></td>
                                <td class="px-4 py-3 font-medium"><?= e((string) $it['weighted_cost']) ?> <?= e(__('common.currency_dh')) ?> / <?= e((string) $it['unit_symbol']) ?></td>
                                <td class="px-4 py-3 text-end">
                                    <?php if (auth()->can('inventory.adjust')): ?>
                                        <a href="<?= e(app_url('/inventory/items/' . (int) $it['id'] . '/edit')) ?>" class="btn-secondary px-3 py-1.5 text-xs min-h-[36px]">
                                            <?= e(__('common.edit')) ?>
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
