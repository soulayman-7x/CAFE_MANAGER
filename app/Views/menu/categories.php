<?php
declare(strict_types=1);
$locale = current_locale();
$errors = validation_errors();
?>
<section class="space-y-6">
    <?php if (!empty($success)): ?>
        <?= \Core\Response::partial('components/alert', ['type' => 'success', 'message' => $success]) ?>
    <?php endif; ?>
    <?php if (!empty($errors)): ?>
        <div class="space-y-2">
            <?php foreach ($errors as $fieldErrors): ?>
                <?php foreach ($fieldErrors as $msg): ?>
                    <?= \Core\Response::partial('components/alert', ['type' => 'error', 'message' => $msg]) ?>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="flex flex-wrap items-center gap-2">
        <a href="<?= e(app_url('/menu')) ?>" class="btn-secondary text-xs min-h-[38px]"><?= e(__('menu.products_title')) ?></a>
        <a href="<?= e(app_url('/menu/categories')) ?>" class="btn-primary text-xs min-h-[38px]"><?= e(__('menu.categories_title')) ?></a>
        <a href="<?= e(app_url('/menu/addons')) ?>" class="btn-secondary text-xs min-h-[38px]"><?= e(__('menu.addons_title')) ?></a>
    </div>

    <?php if (auth()->can('menu.manage')): ?>
        <div class="card p-6">
            <h2 class="text-base font-bold text-ink-primary mb-4"><?= e(__('menu.category_add')) ?></h2>
            <form method="POST" action="<?= e(app_url('/menu/categories/store')) ?>" class="grid grid-cols-1 sm:grid-cols-4 gap-4" data-submit-once="1">
                <?= csrf_field() ?>
                <div>
                    <label for="cat_name_ar" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('menu.name_ar')) ?></label>
                    <input id="cat_name_ar" name="name_ar" type="text" class="input-field" value="<?= e(old('name_ar')) ?>" required maxlength="120">
                </div>
                <div>
                    <label for="cat_name_fr" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('menu.name_fr')) ?></label>
                    <input id="cat_name_fr" name="name_fr" type="text" class="input-field" value="<?= e(old('name_fr')) ?>" required maxlength="120">
                </div>
                <div>
                    <label for="cat_parent" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('menu.parent_category')) ?></label>
                    <select id="cat_parent" name="parent_id" class="input-field">
                        <option value=""><?= e(__('admin.none')) ?></option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= e((string) $cat['id']) ?>">
                                <?= e($locale === 'ar' ? $cat['name_ar'] : $cat['name_fr']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="cat_sort" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('menu.sort_order')) ?></label>
                    <input id="cat_sort" name="sort_order" type="number" class="input-field" value="<?= e(old('sort_order') ?: '0') ?>">
                </div>
                <div class="sm:col-span-4 flex justify-end">
                    <button type="submit" class="btn-primary"><?= e(__('common.save')) ?></button>
                </div>
            </form>
        </div>
    <?php endif; ?>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-start">
                <thead class="bg-surface-bg border-b border-line-border text-xs font-semibold text-ink-muted">
                    <tr>
                        <th class="px-4 py-3 text-start"><?= e(__('menu.name_ar')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('menu.name_fr')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('menu.parent_category')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('menu.sort_order')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('menu.products_count')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('common.status')) ?></th>
                        <th class="px-4 py-3 text-end"><?= e(__('common.actions')) ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line-border">
                    <?php if (empty($categories)): ?>
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-ink-muted"><?= e(__('common.no_data')) ?></td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($categories as $c): ?>
                            <tr>
                                <td class="px-4 py-3 font-semibold text-ink-primary"><?= e($c['name_ar']) ?></td>
                                <td class="px-4 py-3"><?= e($c['name_fr']) ?></td>
                                <td class="px-4 py-3 text-ink-muted"><?= e($locale === 'ar' ? ($c['parent_name_ar'] ?? '-') : ($c['parent_name_fr'] ?? '-')) ?></td>
                                <td class="px-4 py-3"><?= e((string) $c['sort_order']) ?></td>
                                <td class="px-4 py-3"><?= e((string) $c['products_count']) ?></td>
                                <td class="px-4 py-3">
                                    <?= \Core\Response::partial('components/badge', [
                                        'tone' => !empty($c['is_active']) ? 'success' : 'neutral',
                                        'label' => !empty($c['is_active']) ? __('common.active') : __('common.inactive'),
                                    ]) ?>
                                </td>
                                <td class="px-4 py-3 text-end">
                                    <?php if (auth()->can('menu.manage')): ?>
                                        <form method="POST" action="<?= e(app_url('/menu/categories/' . (int) $c['id'] . '/toggle')) ?>" class="inline-flex">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn-secondary px-3 py-1.5 text-xs min-h-[36px]"><?= e(__('admin.toggle_status')) ?></button>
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
