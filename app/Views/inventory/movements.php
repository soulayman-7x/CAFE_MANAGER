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
        <?= \Core\Response::partial('inventory/_tabs', ['activeTab' => 'movements']) ?>
    </div>

    <?php if (auth()->can('inventory.adjust') || auth()->can('inventory.waste')): ?>
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <?php if (auth()->can('inventory.adjust')): ?>
                <form method="POST" action="<?= e(app_url('/inventory/receive')) ?>" class="card p-4 space-y-3">
                    <?= csrf_field() ?>
                    <h2 class="text-sm font-bold text-ink-primary"><?= e(__('inventory.receive_stock')) ?></h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <select name="item_id" required class="input-field">
                            <?php foreach ($items as $it): ?>
                                <option value="<?= e((string) $it['id']) ?>"><?= e($it['sku']) ?> — <?= e($locale === 'ar' ? $it['name_ar'] : $it['name_fr']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <select name="location_id" class="input-field">
                            <?php foreach ($locations as $loc): ?>
                                <option value="<?= e((string) $loc['id']) ?>"><?= e($locale === 'ar' ? $loc['name_ar'] : $loc['name_fr']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <input type="text" name="quantity" required class="input-field" placeholder="<?= e(__('inventory.quantity')) ?>">
                        <select name="unit_id" class="input-field">
                            <?php foreach ($units as $u): ?>
                                <option value="<?= e((string) $u['id']) ?>"><?= e($u['symbol']) ?> — <?= e($locale === 'ar' ? $u['name_ar'] : $u['name_fr']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <input type="text" name="unit_cost" class="input-field" placeholder="<?= e(__('inventory.unit_cost')) ?>">
                        <input type="date" name="expiry_date" class="input-field" placeholder="<?= e(__('inventory.expiry_date')) ?>">
                    </div>
                    <input type="text" name="reason" class="input-field" placeholder="<?= e(__('inventory.notes')) ?>">
                    <button type="submit" class="btn-primary text-xs"><?= e(__('inventory.receive_stock')) ?></button>
                </form>

                <form method="POST" action="<?= e(app_url('/inventory/adjust')) ?>" class="card p-4 space-y-3">
                    <?= csrf_field() ?>
                    <h2 class="text-sm font-bold text-ink-primary"><?= e(__('inventory.adjust_stock')) ?></h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <select name="item_id" required class="input-field">
                            <?php foreach ($items as $it): ?>
                                <option value="<?= e((string) $it['id']) ?>"><?= e($it['sku']) ?> — <?= e($locale === 'ar' ? $it['name_ar'] : $it['name_fr']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <select name="location_id" class="input-field">
                            <?php foreach ($locations as $loc): ?>
                                <option value="<?= e((string) $loc['id']) ?>"><?= e($locale === 'ar' ? $loc['name_ar'] : $loc['name_fr']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <input type="text" name="quantity" required class="input-field" placeholder="<?= e(__('inventory.signed_quantity')) ?>">
                        <input type="text" name="reason" required class="input-field" placeholder="<?= e(__('inventory.reason')) ?>">
                    </div>
                    <button type="submit" class="btn-secondary text-xs"><?= e(__('inventory.adjust_stock')) ?></button>
                </form>
            <?php endif; ?>

            <?php if (auth()->can('inventory.waste')): ?>
                <form method="POST" action="<?= e(app_url('/inventory/waste')) ?>" class="card p-4 space-y-3">
                    <?= csrf_field() ?>
                    <h2 class="text-sm font-bold text-status-danger"><?= e(__('inventory.waste_stock')) ?></h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <select name="item_id" required class="input-field">
                            <?php foreach ($items as $it): ?>
                                <option value="<?= e((string) $it['id']) ?>"><?= e($it['sku']) ?> — <?= e($locale === 'ar' ? $it['name_ar'] : $it['name_fr']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <select name="location_id" class="input-field">
                            <?php foreach ($locations as $loc): ?>
                                <option value="<?= e((string) $loc['id']) ?>"><?= e($locale === 'ar' ? $loc['name_ar'] : $loc['name_fr']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <input type="text" name="quantity" required class="input-field" placeholder="<?= e(__('inventory.quantity')) ?>">
                        <input type="text" name="reason" required class="input-field" placeholder="<?= e(__('inventory.reason')) ?>">
                    </div>
                    <button type="submit" class="btn-secondary text-xs"><?= e(__('inventory.waste_stock')) ?></button>
                </form>
            <?php endif; ?>

            <?php if (auth()->can('inventory.adjust') && count($locations) > 1): ?>
                <form method="POST" action="<?= e(app_url('/inventory/transfer')) ?>" class="card p-4 space-y-3">
                    <?= csrf_field() ?>
                    <h2 class="text-sm font-bold text-ink-primary"><?= e(__('inventory.transfer_stock')) ?></h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <select name="item_id" required class="input-field">
                            <?php foreach ($items as $it): ?>
                                <option value="<?= e((string) $it['id']) ?>"><?= e($it['sku']) ?> — <?= e($locale === 'ar' ? $it['name_ar'] : $it['name_fr']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <input type="text" name="quantity" required class="input-field" placeholder="<?= e(__('inventory.quantity')) ?>">
                        <select name="from_location_id" required class="input-field">
                            <?php foreach ($locations as $loc): ?>
                                <option value="<?= e((string) $loc['id']) ?>"><?= e(__('inventory.from_location')) ?>: <?= e($locale === 'ar' ? $loc['name_ar'] : $loc['name_fr']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <select name="to_location_id" required class="input-field">
                            <?php foreach ($locations as $loc): ?>
                                <option value="<?= e((string) $loc['id']) ?>"><?= e(__('inventory.to_location')) ?>: <?= e($locale === 'ar' ? $loc['name_ar'] : $loc['name_fr']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <input type="text" name="reason" class="input-field" placeholder="<?= e(__('inventory.notes')) ?>">
                    <button type="submit" class="btn-secondary text-xs"><?= e(__('inventory.transfer_stock')) ?></button>
                </form>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-start">
                <thead class="bg-surface-bg border-b border-line-border text-xs font-semibold text-ink-muted">
                    <tr>
                        <th class="px-4 py-3 text-start"><?= e(__('inventory.created_at')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('inventory.items_title')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('inventory.movement_type')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('inventory.quantity')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('inventory.total_cost')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('inventory.reason')) ?></th>
                        <th class="px-4 py-3 text-end"><?= e(__('common.actions')) ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line-border">
                    <?php if (empty($movements)): ?>
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-ink-muted"><?= e(__('common.no_data')) ?></td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($movements as $mv): ?>
                            <?php $isOut = \App\Helpers\Money::isNegative((string) $mv['quantity'], 3); ?>
                            <tr>
                                <td class="px-4 py-3 text-xs text-ink-muted"><?= e(format_datetime((string) $mv['created_at'])) ?></td>
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-ink-primary"><?= e($mv['sku']) ?> — <?= e($locale === 'ar' ? $mv['item_name_ar'] : $mv['item_name_fr']) ?></div>
                                    <div class="text-xs text-ink-muted"><?= e($locale === 'ar' ? $mv['location_name_ar'] : $mv['location_name_fr']) ?></div>
                                </td>
                                <td class="px-4 py-3 text-xs"><?= e(__('inventory.mv_' . $mv['movement_type'])) ?></td>
                                <td class="px-4 py-3 font-semibold <?= $isOut ? 'text-status-danger' : 'text-status-success' ?>">
                                    <?= e((string) $mv['quantity']) ?> <?= e((string) $mv['unit_symbol']) ?>
                                </td>
                                <td class="px-4 py-3"><?= e(money((string) $mv['total_cost'])) ?></td>
                                <td class="px-4 py-3 text-xs text-ink-muted"><?= e((string) ($mv['reason'] ?? '-')) ?></td>
                                <td class="px-4 py-3 text-end">
                                    <?php if (auth()->can('inventory.adjust') && empty($mv['reverses_id'])): ?>
                                        <form method="POST" action="<?= e(app_url('/inventory/movements/' . (int) $mv['id'] . '/reverse')) ?>" class="inline-flex">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn-secondary px-2.5 py-1 text-xs min-h-[32px]">
                                                <?= e(__('inventory.reverse_movement')) ?>
                                            </button>
                                        </form>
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
