<?php
declare(strict_types=1);
$locale = current_locale();
?>
<section class="space-y-6">
    <?php if (!empty($success)): ?>
        <?= \Core\Response::partial('components/alert', ['type' => 'success', 'message' => $success]) ?>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <?= \Core\Response::partial('components/alert', ['type' => 'error', 'message' => $error]) ?>
    <?php endif; ?>

    <div class="flex flex-wrap items-center justify-between gap-3">
        <?= \Core\Response::partial('inventory/_tabs', ['activeTab' => 'recipes']) ?>
        <a href="<?= e(app_url('/recipes/create')) ?>" class="btn-primary"><?= e(__('inventory.add_recipe')) ?></a>
    </div>

    <?php if (!empty($missingVariants)): ?>
        <div class="card p-4 border-status-warning/40 bg-status-warning/5 space-y-2">
            <h2 class="text-sm font-bold text-status-warning">
                <?= e(__('inventory.missing_recipes_warning')) ?> (<?= e((string) count($missingVariants)) ?>)
            </h2>
            <div class="flex flex-wrap gap-2 text-xs text-ink-primary">
                <?php foreach (array_slice($missingVariants, 0, 8) as $mv): ?>
                    <span class="px-2 py-1 rounded bg-surface-card border border-line-border">
                        <?= e($mv['sku']) ?> — <?= e($locale === 'ar' ? $mv['product_name_ar'] : $mv['product_name_fr']) ?>
                        (<?= e($locale === 'ar' ? $mv['variant_name_ar'] : $mv['variant_name_fr']) ?>)
                    </span>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <form method="POST" action="<?= e(app_url('/recipes/direct-link')) ?>" class="card p-4 grid grid-cols-1 md:grid-cols-3 gap-3 items-end">
        <?= csrf_field() ?>
        <div>
            <label class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('inventory.direct_product_link')) ?></label>
            <select name="product_id" required class="input-field">
                <?php foreach ($products as $prod): ?>
                    <option value="<?= e((string) $prod['id']) ?>"><?= e($locale === 'ar' ? $prod['name_ar'] : $prod['name_fr']) ?> (<?= e(__('menu.type_' . $prod['product_type'])) ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('inventory.direct_item')) ?></label>
            <select name="inventory_item_id" class="input-field">
                <option value="">--</option>
                <?php foreach ($inventoryItems as $it): ?>
                    <option value="<?= e((string) $it['id']) ?>"><?= e($it['sku']) ?> — <?= e($locale === 'ar' ? $it['name_ar'] : $it['name_fr']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="btn-secondary"><?= e(__('inventory.link_save')) ?></button>
    </form>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-start">
                <thead class="bg-surface-bg border-b border-line-border text-xs font-semibold text-ink-muted">
                    <tr>
                        <th class="px-4 py-3 text-start"><?= e(__('inventory.recipe_code')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('inventory.recipes_title')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('inventory.recipe_target')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('inventory.yield_quantity')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('inventory.cost_price')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('inventory.selling_price')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('inventory.margin_amount')) ?></th>
                        <th class="px-4 py-3 text-end"><?= e(__('common.actions')) ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line-border">
                    <?php if (empty($recipes)): ?>
                        <tr>
                            <td colspan="8" class="px-4 py-8 text-center text-ink-muted"><?= e(__('common.no_data')) ?></td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($recipes as $r): ?>
                            <?php $margin = $r['margin'] ?? null; ?>
                            <tr>
                                <td class="px-4 py-3 font-mono text-xs"><?= e($r['code']) ?></td>
                                <td class="px-4 py-3 font-semibold text-ink-primary">
                                    <?= e($locale === 'ar' ? $r['name_ar'] : $r['name_fr']) ?>
                                </td>
                                <td class="px-4 py-3 text-xs text-ink-muted">
                                    <?php if (!empty($r['is_sub_recipe'])): ?>
                                        <?= e(__('inventory.sub_recipe')) ?>
                                    <?php elseif (!empty($r['variant_id'])): ?>
                                        <?= e($locale === 'ar' ? ($r['product_name_ar'] . ' - ' . $r['variant_name_ar']) : ($r['product_name_fr'] . ' - ' . $r['variant_name_fr'])) ?>
                                    <?php elseif (!empty($r['addon_id'])): ?>
                                        <?= e(__('inventory.addon')) ?>: <?= e($locale === 'ar' ? $r['addon_name_ar'] : $r['addon_name_fr']) ?>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3"><?= e((string) $r['yield_quantity']) ?> <?= e((string) $r['yield_unit_symbol']) ?></td>
                                <td class="px-4 py-3 font-medium"><?= e(money((string) $r['calculated_cost'])) ?></td>
                                <td class="px-4 py-3">
                                    <?= $margin !== null ? e(money((string) $margin['selling_price'])) : '-' ?>
                                </td>
                                <td class="px-4 py-3 font-semibold">
                                    <?php if ($margin !== null): ?>
                                        <?= e(money((string) $margin['margin_amount'])) ?> (<?= e((string) $margin['margin_percent']) ?>%)
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3 text-end">
                                    <a href="<?= e(app_url('/recipes/' . (int) $r['id'] . '/edit')) ?>" class="btn-secondary px-3 py-1.5 text-xs min-h-[36px]">
                                        <?= e(__('common.edit')) ?>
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
