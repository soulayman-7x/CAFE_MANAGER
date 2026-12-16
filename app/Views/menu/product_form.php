<?php
declare(strict_types=1);
$locale = current_locale();
$isEdit = $product !== null;
$errors = validation_errors();
$attachedSet = array_flip($attachedGroupIds ?? []);
$variantRows = $variants !== [] ? $variants : [[
    'id' => '',
    'name_ar' => 'قياسي',
    'name_fr' => 'Standard',
    'sku' => '',
    'price' => '0.00',
    'tax_rate_id' => '',
    'is_active' => 1,
]];
?>
<section class="space-y-6 max-w-5xl">
    <?php if (!empty($errors)): ?>
        <div class="space-y-2">
            <?php foreach ($errors as $fieldErrors): ?>
                <?php foreach ($fieldErrors as $msg): ?>
                    <?= \Core\Response::partial('components/alert', ['type' => 'error', 'message' => $msg]) ?>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="POST"
          action="<?= e($isEdit ? app_url('/menu/products/' . (int) $product['id'] . '/update') : app_url('/menu/products/store')) ?>"
          enctype="multipart/form-data"
          class="space-y-6"
          data-submit-once="1">
        <?= csrf_field() ?>

        <div class="card p-6 grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="name_ar" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('menu.name_ar')) ?></label>
                <input id="name_ar" name="name_ar" type="text" class="input-field" value="<?= e($isEdit ? $product['name_ar'] : old('name_ar')) ?>" required maxlength="150">
            </div>
            <div>
                <label for="name_fr" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('menu.name_fr')) ?></label>
                <input id="name_fr" name="name_fr" type="text" class="input-field" value="<?= e($isEdit ? $product['name_fr'] : old('name_fr')) ?>" required maxlength="150">
            </div>

            <div>
                <label for="category_id" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('menu.category')) ?></label>
                <select id="category_id" name="category_id" class="input-field" required>
                    <?php $selCat = $isEdit ? (int) $product['category_id'] : (int) old('category_id'); ?>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= e((string) $c['id']) ?>" <?= $selCat === (int) $c['id'] ? 'selected' : '' ?>>
                            <?= e($locale === 'ar' ? $c['name_ar'] : $c['name_fr']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="tax_rate_id" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('menu.tax_rate')) ?></label>
                <select id="tax_rate_id" name="tax_rate_id" class="input-field">
                    <option value=""><?= e(__('menu.no_tax')) ?></option>
                    <?php $selTax = $isEdit ? (int) ($product['tax_rate_id'] ?? 0) : (int) old('tax_rate_id'); ?>
                    <?php foreach ($taxRates as $tr): ?>
                        <option value="<?= e((string) $tr['id']) ?>" <?= $selTax === (int) $tr['id'] ? 'selected' : '' ?>>
                            <?= e(($locale === 'ar' ? $tr['name_ar'] : $tr['name_fr']) . ' (' . $tr['rate'] . '%)') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="product_type" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('menu.product_type')) ?></label>
                <?php $selType = $isEdit ? (string) $product['product_type'] : (old('product_type') ?: 'drink'); ?>
                <select id="product_type" name="product_type" class="input-field" required>
                    <?php foreach (['drink', 'food', 'direct_sale', 'packaged'] as $pt): ?>
                        <option value="<?= e($pt) ?>" <?= $selType === $pt ? 'selected' : '' ?>><?= e(__('menu.type_' . $pt)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="station_type" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('menu.station_type')) ?></label>
                <?php $selStation = $isEdit ? (string) $product['station_type'] : (old('station_type') ?: 'bar'); ?>
                <select id="station_type" name="station_type" class="input-field" required>
                    <?php foreach (['bar', 'cold_drinks', 'kitchen', 'desserts', 'direct'] as $st): ?>
                        <option value="<?= e($st) ?>" <?= $selStation === $st ? 'selected' : '' ?>><?= e(__('menu.station_' . $st)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="description_ar" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('menu.description_ar')) ?></label>
                <textarea id="description_ar" name="description_ar" rows="2" class="input-field"><?= e($isEdit ? ($product['description_ar'] ?? '') : old('description_ar')) ?></textarea>
            </div>
            <div>
                <label for="description_fr" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('menu.description_fr')) ?></label>
                <textarea id="description_fr" name="description_fr" rows="2" class="input-field"><?= e($isEdit ? ($product['description_fr'] ?? '') : old('description_fr')) ?></textarea>
            </div>

            <div>
                <label for="image" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('menu.image')) ?></label>
                <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" class="input-field">
            </div>

            <div class="flex items-center gap-2 pt-5">
                <input id="is_active" name="is_active" type="checkbox" value="1" class="w-5 h-5" <?= (!$isEdit || !empty($product['is_active'])) ? 'checked' : '' ?>>
                <label for="is_active" class="text-sm font-semibold text-ink-primary"><?= e(__('menu.available')) ?></label>
            </div>
        </div>

        <div class="card p-6 space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-bold text-ink-primary"><?= e(__('menu.variants_section')) ?></h2>
                <button id="add-variant-btn" type="button" class="btn-secondary text-xs min-h-[38px]"><?= e(__('menu.add_variant')) ?></button>
            </div>

            <div id="variants-container" data-next-index="<?= e((string) count($variantRows)) ?>" class="space-y-3">
                <?php foreach ($variantRows as $idx => $v): ?>
                    <div data-variant-row class="grid grid-cols-1 sm:grid-cols-6 gap-3 p-3 rounded-lg bg-surface-bg border border-line-border items-end">
                        <input type="hidden" name="variants[<?= e((string) $idx) ?>][id]" value="<?= e((string) ($v['id'] ?? '')) ?>">
                        <div>
                            <label class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('menu.variant_name_ar')) ?></label>
                            <input type="text" name="variants[<?= e((string) $idx) ?>][name_ar]" value="<?= e($v['name_ar'] ?? '') ?>" class="input-field" required>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('menu.variant_name_fr')) ?></label>
                            <input type="text" name="variants[<?= e((string) $idx) ?>][name_fr]" value="<?= e($v['name_fr'] ?? '') ?>" class="input-field" required>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('menu.sku')) ?></label>
                            <input type="text" name="variants[<?= e((string) $idx) ?>][sku]" value="<?= e($v['sku'] ?? '') ?>" class="input-field" required>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('menu.price')) ?></label>
                            <input type="text" name="variants[<?= e((string) $idx) ?>][price]" value="<?= e((string) ($v['price'] ?? '0.00')) ?>" class="input-field" required>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('menu.tax_rate')) ?></label>
                            <select name="variants[<?= e((string) $idx) ?>][tax_rate_id]" class="input-field">
                                <option value=""><?= e(__('menu.no_tax')) ?></option>
                                <?php foreach ($taxRates as $tr): ?>
                                    <option value="<?= e((string) $tr['id']) ?>" <?= ((int) ($v['tax_rate_id'] ?? 0)) === (int) $tr['id'] ? 'selected' : '' ?>>
                                        <?= e($tr['rate'] . '%') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="flex items-center justify-end gap-2">
                            <input type="hidden" name="variants[<?= e((string) $idx) ?>][is_active]" value="1">
                            <button type="button" data-remove-variant class="btn-secondary px-3 py-2 text-xs min-h-[38px]"><?= e(__('menu.remove')) ?></button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <?php if (!empty($addonGroups)): ?>
            <div class="card p-6 space-y-3">
                <h2 class="text-base font-bold text-ink-primary"><?= e(__('menu.attached_addon_groups')) ?></h2>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <?php foreach ($addonGroups as $ag): ?>
                        <label class="flex items-center gap-2 p-3 rounded-lg border border-line-border bg-surface-bg">
                            <input type="checkbox" name="addon_groups[]" value="<?= e((string) $ag['id']) ?>" class="w-5 h-5" <?= isset($attachedSet[(int) $ag['id']]) ? 'checked' : '' ?>>
                            <span class="text-sm font-medium text-ink-primary"><?= e($locale === 'ar' ? $ag['name_ar'] : $ag['name_fr']) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="flex items-center justify-between">
            <a href="<?= e(app_url('/menu')) ?>" class="btn-secondary"><?= e(__('common.cancel')) ?></a>
            <button type="submit" class="btn-primary"><?= e(__('common.save')) ?></button>
        </div>
    </form>

    <template id="variant-row-template">
        <div data-variant-row class="grid grid-cols-1 sm:grid-cols-6 gap-3 p-3 rounded-lg bg-surface-bg border border-line-border items-end">
            <input type="hidden" data-name-template="variants[__IDX__][id]" value="">
            <div>
                <label class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('menu.variant_name_ar')) ?></label>
                <input type="text" data-name-template="variants[__IDX__][name_ar]" class="input-field" required>
            </div>
            <div>
                <label class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('menu.variant_name_fr')) ?></label>
                <input type="text" data-name-template="variants[__IDX__][name_fr]" class="input-field" required>
            </div>
            <div>
                <label class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('menu.sku')) ?></label>
                <input type="text" data-name-template="variants[__IDX__][sku]" class="input-field" required>
            </div>
            <div>
                <label class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('menu.price')) ?></label>
                <input type="text" data-name-template="variants[__IDX__][price]" value="0.00" class="input-field" required>
            </div>
            <div>
                <label class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('menu.tax_rate')) ?></label>
                <select data-name-template="variants[__IDX__][tax_rate_id]" class="input-field">
                    <option value=""><?= e(__('menu.no_tax')) ?></option>
                    <?php foreach ($taxRates as $tr): ?>
                        <option value="<?= e((string) $tr['id']) ?>"><?= e($tr['rate'] . '%') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="flex items-center justify-end gap-2">
                <input type="hidden" data-name-template="variants[__IDX__][is_active]" value="1">
                <button type="button" data-remove-variant class="btn-secondary px-3 py-2 text-xs min-h-[38px]"><?= e(__('menu.remove')) ?></button>
            </div>
        </div>
    </template>
</section>
