<?php
declare(strict_types=1);
$locale = current_locale();
$isEdit = !empty($recipe);
$actionUrl = $isEdit ? app_url('/recipes/' . (int) $recipe['id'] . '/update') : app_url('/recipes/store');
$mode = 'variant';
if (!empty($recipe['is_sub_recipe'])) {
    $mode = 'sub';
} elseif (!empty($recipe['addon_id'])) {
    $mode = 'addon';
}
$rows = !empty($recipeItems) ? $recipeItems : [['inventory_item_id' => null, 'sub_recipe_id' => null, 'quantity' => '1.000', 'unit_id' => $units[0]['id'] ?? 1]];
?>
<section class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <?= \Core\Response::partial('inventory/_tabs', ['activeTab' => 'recipes']) ?>
        <a href="<?= e(app_url('/recipes')) ?>" class="btn-secondary"><?= e(__('inventory.back')) ?></a>
    </div>

    <form method="POST" action="<?= e($actionUrl) ?>" class="card p-6 space-y-6">
        <?= csrf_field() ?>
        <input type="hidden" name="is_sub_recipe" id="is-sub-recipe-input" value="<?= $mode === 'sub' ? '1' : '0' ?>">

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('inventory.recipe_code')) ?></label>
                <input type="text" name="code" required class="input-field" value="<?= e((string) ($recipe['code'] ?? '')) ?>">
            </div>
            <div>
                <label class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('inventory.recipe_target')) ?></label>
                <div class="flex flex-wrap gap-3 pt-2 text-sm">
                    <label class="inline-flex items-center gap-1.5">
                        <input type="radio" name="target_mode" value="variant" <?= $mode === 'variant' ? 'checked' : '' ?>>
                        <span><?= e(__('inventory.target_variant')) ?></span>
                    </label>
                    <label class="inline-flex items-center gap-1.5">
                        <input type="radio" name="target_mode" value="addon" <?= $mode === 'addon' ? 'checked' : '' ?>>
                        <span><?= e(__('inventory.target_addon')) ?></span>
                    </label>
                    <label class="inline-flex items-center gap-1.5">
                        <input type="radio" name="target_mode" value="sub" <?= $mode === 'sub' ? 'checked' : '' ?>>
                        <span><?= e(__('inventory.target_sub_recipe')) ?></span>
                    </label>
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('inventory.name_ar')) ?></label>
                <input type="text" name="name_ar" required class="input-field" value="<?= e((string) ($recipe['name_ar'] ?? '')) ?>">
            </div>
            <div>
                <label class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('inventory.name_fr')) ?></label>
                <input type="text" name="name_fr" required class="input-field" value="<?= e((string) ($recipe['name_fr'] ?? '')) ?>">
            </div>
            <div id="target-variant-box">
                <label class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('inventory.variant')) ?></label>
                <select name="variant_id" id="variant-id-select" class="input-field">
                    <option value="">--</option>
                    <?php foreach ($variants as $v): ?>
                        <option value="<?= e((string) $v['id']) ?>" <?= ((int) ($recipe['variant_id'] ?? 0)) === (int) $v['id'] ? 'selected' : '' ?>>
                            <?= e($v['sku']) ?> — <?= e($locale === 'ar' ? ($v['product_name_ar'] . ' - ' . $v['variant_name_ar']) : ($v['product_name_fr'] . ' - ' . $v['variant_name_fr'])) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div id="target-addon-box" class="hidden">
                <label class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('inventory.addon')) ?></label>
                <select name="addon_id" id="addon-id-select" class="input-field">
                    <option value="">--</option>
                    <?php foreach ($addons as $ad): ?>
                        <option value="<?= e((string) $ad['id']) ?>" <?= ((int) ($recipe['addon_id'] ?? 0)) === (int) $ad['id'] ? 'selected' : '' ?>>
                            <?= e($locale === 'ar' ? $ad['name_ar'] : $ad['name_fr']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('inventory.yield_quantity')) ?></label>
                <input type="text" name="yield_quantity" required class="input-field" value="<?= e((string) ($recipe['yield_quantity'] ?? '1.000')) ?>">
            </div>
            <div>
                <label class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('inventory.yield_unit')) ?></label>
                <select name="yield_unit_id" required class="input-field">
                    <?php foreach ($units as $u): ?>
                        <option value="<?= e((string) $u['id']) ?>" <?= ((int) ($recipe['yield_unit_id'] ?? 0)) === (int) $u['id'] ? 'selected' : '' ?>>
                            <?= e($u['symbol']) ?> — <?= e($locale === 'ar' ? $u['name_ar'] : $u['name_fr']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-bold text-ink-primary"><?= e(__('inventory.ingredients')) ?></h2>
                <button type="button" id="add-recipe-row-btn" class="btn-secondary text-xs"><?= e(__('inventory.add_ingredient')) ?></button>
            </div>

            <div class="overflow-x-auto border border-line-border rounded-lg">
                <table class="w-full text-sm text-start">
                    <thead class="bg-surface-bg border-b border-line-border text-xs font-semibold text-ink-muted">
                        <tr>
                            <th class="px-3 py-2 text-start"><?= e(__('inventory.item_type')) ?></th>
                            <th class="px-3 py-2 text-start"><?= e(__('inventory.ingredient')) ?> / <?= e(__('inventory.sub_recipe')) ?></th>
                            <th class="px-3 py-2 text-start"><?= e(__('inventory.quantity')) ?></th>
                            <th class="px-3 py-2 text-start"><?= e(__('inventory.unit')) ?></th>
                            <th class="px-3 py-2 text-end"><?= e(__('common.actions')) ?></th>
                        </tr>
                    </thead>
                    <tbody id="recipe-rows-body" class="divide-y divide-line-border">
                        <?php foreach ($rows as $row): ?>
                            <?php $kind = !empty($row['sub_recipe_id']) ? 'sub' : 'item'; ?>
                            <?php $selectedTarget = $kind === 'sub' ? (int) $row['sub_recipe_id'] : (int) ($row['inventory_item_id'] ?? 0); ?>
                            <tr>
                                <td class="px-3 py-2">
                                    <select name="line_kind[]" class="input-field line-kind-select">
                                        <option value="item" <?= $kind === 'item' ? 'selected' : '' ?>><?= e(__('inventory.ingredient')) ?></option>
                                        <option value="sub" <?= $kind === 'sub' ? 'selected' : '' ?>><?= e(__('inventory.sub_recipe')) ?></option>
                                    </select>
                                </td>
                                <td class="px-3 py-2">
                                    <select name="line_target_id[]" required class="input-field line-target-select">
                                        <option value="">--</option>
                                        <?php foreach ($inventoryItems as $it): ?>
                                            <option value="<?= e((string) $it['id']) ?>" data-kind="item" <?= ($kind === 'item' && $selectedTarget === (int) $it['id']) ? 'selected' : '' ?>>
                                                <?= e($it['sku']) ?> — <?= e($locale === 'ar' ? $it['name_ar'] : $it['name_fr']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                        <?php foreach ($subRecipes as $sr): ?>
                                            <option value="<?= e((string) $sr['id']) ?>" data-kind="sub" <?= ($kind === 'sub' && $selectedTarget === (int) $sr['id']) ? 'selected' : '' ?>>
                                                <?= e($sr['code']) ?> — <?= e($locale === 'ar' ? $sr['name_ar'] : $sr['name_fr']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td class="px-3 py-2">
                                    <input type="text" name="line_quantity[]" required class="input-field" value="<?= e((string) ($row['quantity'] ?? '1.000')) ?>">
                                </td>
                                <td class="px-3 py-2">
                                    <select name="line_unit_id[]" required class="input-field">
                                        <?php foreach ($units as $u): ?>
                                            <option value="<?= e((string) $u['id']) ?>" <?= ((int) ($row['unit_id'] ?? 0)) === (int) $u['id'] ? 'selected' : '' ?>>
                                                <?= e($u['symbol']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td class="px-3 py-2 text-end">
                                    <button type="button" class="btn-secondary px-2.5 py-1 text-xs remove-recipe-row-btn"><?= e(__('inventory.remove')) ?></button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <template id="recipe-row-template">
            <tr>
                <td class="px-3 py-2">
                    <select name="line_kind[]" class="input-field line-kind-select">
                        <option value="item"><?= e(__('inventory.ingredient')) ?></option>
                        <option value="sub"><?= e(__('inventory.sub_recipe')) ?></option>
                    </select>
                </td>
                <td class="px-3 py-2">
                    <select name="line_target_id[]" required class="input-field line-target-select">
                        <option value="">--</option>
                        <?php foreach ($inventoryItems as $it): ?>
                            <option value="<?= e((string) $it['id']) ?>" data-kind="item">
                                <?= e($it['sku']) ?> — <?= e($locale === 'ar' ? $it['name_ar'] : $it['name_fr']) ?>
                            </option>
                        <?php endforeach; ?>
                        <?php foreach ($subRecipes as $sr): ?>
                            <option value="<?= e((string) $sr['id']) ?>" data-kind="sub">
                                <?= e($sr['code']) ?> — <?= e($locale === 'ar' ? $sr['name_ar'] : $sr['name_fr']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </td>
                <td class="px-3 py-2">
                    <input type="text" name="line_quantity[]" required class="input-field" value="1.000">
                </td>
                <td class="px-3 py-2">
                    <select name="line_unit_id[]" required class="input-field">
                        <?php foreach ($units as $u): ?>
                            <option value="<?= e((string) $u['id']) ?>"><?= e($u['symbol']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </td>
                <td class="px-3 py-2 text-end">
                    <button type="button" class="btn-secondary px-2.5 py-1 text-xs remove-recipe-row-btn"><?= e(__('inventory.remove')) ?></button>
                </td>
            </tr>
        </template>

        <div class="flex justify-end gap-2">
            <button type="submit" class="btn-primary"><?= e(__('common.save')) ?></button>
        </div>
    </form>
</section>
