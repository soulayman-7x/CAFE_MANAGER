<?php
declare(strict_types=1);
$locale = current_locale();
$isEdit = !empty($item);
$actionUrl = $isEdit ? app_url('/inventory/items/' . (int) $item['id'] . '/update') : app_url('/inventory/items/store');
?>
<section class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <?= \Core\Response::partial('inventory/_tabs', ['activeTab' => 'items']) ?>
        <a href="<?= e(app_url('/inventory')) ?>" class="btn-secondary"><?= e(__('inventory.back')) ?></a>
    </div>

    <form method="POST" action="<?= e($actionUrl) ?>" class="card p-6 space-y-5">
        <?= csrf_field() ?>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('inventory.sku')) ?></label>
                <input type="text" name="sku" required class="input-field" value="<?= e((string) ($item['sku'] ?? '')) ?>">
            </div>
            <div>
                <label class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('inventory.item_type')) ?></label>
                <select name="item_type" class="input-field" required>
                    <?php foreach (['raw', 'finished', 'direct', 'packaging', 'supplies'] as $t): ?>
                        <option value="<?= e($t) ?>" <?= ($item['item_type'] ?? 'raw') === $t ? 'selected' : '' ?>>
                            <?= e(__('inventory.type_' . $t)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('inventory.name_ar')) ?></label>
                <input type="text" name="name_ar" required class="input-field" value="<?= e((string) ($item['name_ar'] ?? '')) ?>">
            </div>
            <div>
                <label class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('inventory.name_fr')) ?></label>
                <input type="text" name="name_fr" required class="input-field" value="<?= e((string) ($item['name_fr'] ?? '')) ?>">
            </div>
            <div>
                <label class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('inventory.base_unit')) ?></label>
                <select name="base_unit_id" class="input-field" required>
                    <?php foreach ($units as $u): ?>
                        <option value="<?= e((string) $u['id']) ?>" <?= ((int) ($item['base_unit_id'] ?? 0)) === (int) $u['id'] ? 'selected' : '' ?>>
                            <?= e($locale === 'ar' ? $u['name_ar'] : $u['name_fr']) ?> (<?= e($u['symbol']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('inventory.minimum_stock')) ?></label>
                <input type="text" name="minimum_stock" class="input-field" value="<?= e((string) ($item['minimum_stock'] ?? '0.000')) ?>">
            </div>

            <?php if (!$isEdit): ?>
                <div>
                    <label class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('inventory.weighted_cost')) ?></label>
                    <input type="text" name="weighted_cost" class="input-field" value="0.0000">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('inventory.opening_quantity')) ?></label>
                    <input type="text" name="opening_quantity" class="input-field" value="0.000">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('inventory.location')) ?></label>
                    <select name="location_id" class="input-field">
                        <?php foreach ($locations as $loc): ?>
                            <option value="<?= e((string) $loc['id']) ?>"><?= e($locale === 'ar' ? $loc['name_ar'] : $loc['name_fr']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('inventory.expiry_date')) ?></label>
                    <input type="date" name="expiry_date" class="input-field">
                </div>
            <?php endif; ?>
        </div>

        <div class="flex flex-wrap items-center gap-6">
            <label class="inline-flex items-center gap-2 text-sm text-ink-primary">
                <input type="checkbox" name="track_batches" value="1" <?= !empty($item['track_batches']) ? 'checked' : '' ?>>
                <span><?= e(__('inventory.track_batches')) ?></span>
            </label>
            <label class="inline-flex items-center gap-2 text-sm text-ink-primary">
                <input type="checkbox" name="is_active" value="1" <?= !$isEdit || !empty($item['is_active']) ? 'checked' : '' ?>>
                <span><?= e(__('common.active')) ?></span>
            </label>
        </div>

        <div class="flex justify-end gap-2">
            <button type="submit" class="btn-primary"><?= e(__('common.save')) ?></button>
        </div>
    </form>

    <?php if (!empty($batches)): ?>
        <div class="card overflow-hidden">
            <div class="px-4 py-3 border-b border-line-border font-semibold text-sm"><?= e(__('inventory.track_batches')) ?></div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-start">
                    <thead class="bg-surface-bg border-b border-line-border text-xs font-semibold text-ink-muted">
                        <tr>
                            <th class="px-4 py-2 text-start"><?= e(__('inventory.batch_code')) ?></th>
                            <th class="px-4 py-2 text-start"><?= e(__('inventory.location')) ?></th>
                            <th class="px-4 py-2 text-start"><?= e(__('inventory.expiry_date')) ?></th>
                            <th class="px-4 py-2 text-start"><?= e(__('inventory.current_balance')) ?></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line-border">
                        <?php foreach ($batches as $b): ?>
                            <tr>
                                <td class="px-4 py-2 font-mono text-xs"><?= e($b['batch_code']) ?></td>
                                <td class="px-4 py-2"><?= e($locale === 'ar' ? $b['location_name_ar'] : $b['location_name_fr']) ?></td>
                                <td class="px-4 py-2"><?= e((string) ($b['expiry_date'] ?? '-')) ?></td>
                                <td class="px-4 py-2 font-semibold"><?= e((string) $b['remaining_quantity']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</section>
