<?php
declare(strict_types=1);
$locale = current_locale();
$f = $filters ?? [];
?>
<section class="space-y-6">
    <?php if (!empty($success)): ?>
        <?= \Core\Response::partial('components/alert', ['type' => 'success', 'message' => $success]) ?>
    <?php endif; ?>

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <a href="<?= e(app_url('/menu')) ?>" class="btn-primary text-xs min-h-[38px]"><?= e(__('menu.products_title')) ?></a>
            <a href="<?= e(app_url('/menu/categories')) ?>" class="btn-secondary text-xs min-h-[38px]"><?= e(__('menu.categories_title')) ?></a>
            <a href="<?= e(app_url('/menu/addons')) ?>" class="btn-secondary text-xs min-h-[38px]"><?= e(__('menu.addons_title')) ?></a>
        </div>
        <?php if (auth()->can('menu.manage')): ?>
            <a href="<?= e(app_url('/menu/products/create')) ?>" class="btn-primary"><?= e(__('menu.product_add')) ?></a>
        <?php endif; ?>
    </div>

    <form method="GET" action="<?= e(app_url('/menu')) ?>" class="card p-4 grid grid-cols-1 sm:grid-cols-4 gap-3">
        <input name="q" type="text" class="input-field" value="<?= e($f['q'] ?? '') ?>" placeholder="<?= e(__('common.search')) ?>">
        <select name="category_id" class="input-field">
            <option value=""><?= e(__('menu.all_categories')) ?></option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= e((string) $cat['id']) ?>" <?= ((int) ($f['category_id'] ?? 0)) === (int) $cat['id'] ? 'selected' : '' ?>>
                    <?= e($locale === 'ar' ? $cat['name_ar'] : $cat['name_fr']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <select name="product_type" class="input-field">
            <option value=""><?= e(__('menu.product_type')) ?></option>
            <?php foreach (['drink', 'food', 'direct_sale', 'packaged'] as $pt): ?>
                <option value="<?= e($pt) ?>" <?= ($f['product_type'] ?? '') === $pt ? 'selected' : '' ?>>
                    <?= e(__('menu.type_' . $pt)) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn-secondary"><?= e(__('admin.filter')) ?></button>
    </form>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-start">
                <thead class="bg-surface-bg border-b border-line-border text-xs font-semibold text-ink-muted">
                    <tr>
                        <th class="px-4 py-3 text-start"><?= e(__('menu.products_title')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('menu.category')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('menu.product_type')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('menu.variants_count')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('menu.price_range')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('common.status')) ?></th>
                        <th class="px-4 py-3 text-end"><?= e(__('common.actions')) ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line-border">
                    <?php if (empty($products)): ?>
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-ink-muted"><?= e(__('common.no_data')) ?></td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($products as $prod): ?>
                            <tr>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <?php if (!empty($prod['image'])): ?>
                                            <img src="<?= e(app_url($prod['image'])) ?>" alt="<?= e($prod['name_fr']) ?>" class="w-10 h-10 rounded-lg object-cover border border-line-border">
                                        <?php endif; ?>
                                        <div>
                                            <div class="font-semibold text-ink-primary"><?= e($locale === 'ar' ? $prod['name_ar'] : $prod['name_fr']) ?></div>
                                            <div class="text-xs text-ink-muted"><?= e($locale === 'ar' ? $prod['name_fr'] : $prod['name_ar']) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-ink-muted"><?= e($locale === 'ar' ? $prod['category_name_ar'] : $prod['category_name_fr']) ?></td>
                                <td class="px-4 py-3 text-ink-muted"><?= e(__('menu.type_' . $prod['product_type'])) ?></td>
                                <td class="px-4 py-3"><?= e((string) $prod['variants_count']) ?></td>
                                <td class="px-4 py-3 font-semibold">
                                    <?php if ($prod['min_price'] !== null): ?>
                                        <?= e(money((string) $prod['min_price'])) ?>
                                        <?php if ((string) $prod['min_price'] !== (string) $prod['max_price']): ?>
                                            — <?= e(money((string) $prod['max_price'])) ?>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3">
                                    <?= \Core\Response::partial('components/badge', [
                                        'tone' => !empty($prod['is_active']) ? 'success' : 'neutral',
                                        'label' => !empty($prod['is_active']) ? __('menu.available') : __('menu.unavailable'),
                                    ]) ?>
                                </td>
                                <td class="px-4 py-3 text-end">
                                    <?php if (auth()->can('menu.manage')): ?>
                                        <div class="inline-flex items-center justify-end gap-2">
                                            <a href="<?= e(app_url('/menu/products/' . (int) $prod['id'] . '/edit')) ?>" class="btn-secondary px-3 py-1.5 text-xs min-h-[36px]">
                                                <?= e(__('common.edit')) ?>
                                            </a>
                                            <form method="POST" action="<?= e(app_url('/menu/products/' . (int) $prod['id'] . '/toggle')) ?>" class="inline-flex">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn-secondary px-3 py-1.5 text-xs min-h-[36px]">
                                                    <?= e(__('menu.toggle_availability')) ?>
                                                </button>
                                            </form>
                                        </div>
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
