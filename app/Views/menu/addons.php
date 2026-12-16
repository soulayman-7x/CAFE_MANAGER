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
        <a href="<?= e(app_url('/menu/categories')) ?>" class="btn-secondary text-xs min-h-[38px]"><?= e(__('menu.categories_title')) ?></a>
        <a href="<?= e(app_url('/menu/addons')) ?>" class="btn-primary text-xs min-h-[38px]"><?= e(__('menu.addons_title')) ?></a>
    </div>

    <?php if (auth()->can('menu.manage')): ?>
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <form method="POST" action="<?= e(app_url('/menu/addons/groups/store')) ?>" class="card p-6 space-y-4" data-submit-once="1">
                <?= csrf_field() ?>
                <h2 class="text-base font-bold text-ink-primary"><?= e(__('menu.addon_group_add')) ?></h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="ag_name_ar" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('menu.name_ar')) ?></label>
                        <input id="ag_name_ar" name="name_ar" type="text" class="input-field" required>
                    </div>
                    <div>
                        <label for="ag_name_fr" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('menu.name_fr')) ?></label>
                        <input id="ag_name_fr" name="name_fr" type="text" class="input-field" required>
                    </div>
                    <div>
                        <label for="ag_min" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('menu.min_select')) ?></label>
                        <input id="ag_min" name="min_select" type="number" min="0" value="0" class="input-field" required>
                    </div>
                    <div>
                        <label for="ag_max" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('menu.max_select')) ?></label>
                        <input id="ag_max" name="max_select" type="number" min="1" value="1" class="input-field" required>
                    </div>
                </div>
                <div class="flex items-center justify-between">
                    <label class="inline-flex items-center gap-2 text-sm font-semibold">
                        <input type="checkbox" name="is_required" value="1" class="w-5 h-5">
                        <span><?= e(__('menu.is_required')) ?></span>
                    </label>
                    <button type="submit" class="btn-primary"><?= e(__('common.save')) ?></button>
                </div>
            </form>

            <form method="POST" action="<?= e(app_url('/menu/addons/items/store')) ?>" class="card p-6 space-y-4" data-submit-once="1">
                <?= csrf_field() ?>
                <h2 class="text-base font-bold text-ink-primary"><?= e(__('menu.addon_item_add')) ?></h2>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label for="ai_name_ar" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('menu.name_ar')) ?></label>
                        <input id="ai_name_ar" name="name_ar" type="text" class="input-field" required>
                    </div>
                    <div>
                        <label for="ai_name_fr" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('menu.name_fr')) ?></label>
                        <input id="ai_name_fr" name="name_fr" type="text" class="input-field" required>
                    </div>
                    <div>
                        <label for="ai_price" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('menu.price')) ?></label>
                        <input id="ai_price" name="price" type="text" value="0.00" class="input-field" required>
                    </div>
                </div>
                <div class="flex justify-end">
                    <button type="submit" class="btn-primary"><?= e(__('common.save')) ?></button>
                </div>
            </form>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <?php foreach ($groups as $g): ?>
            <?php
            $gid = (int) $g['id'];
            $assignedIds = array_map(static fn (array $item): int => (int) $item['addon_id'], $groupItems[$gid] ?? []);
            $assignedSet = array_flip($assignedIds);
            ?>
            <form method="POST" action="<?= e(app_url('/menu/addons/groups/' . $gid . '/assign')) ?>" class="card p-5 space-y-3">
                <?= csrf_field() ?>
                <div class="flex items-center justify-between">
                    <h3 class="font-bold text-ink-primary"><?= e($locale === 'ar' ? $g['name_ar'] : $g['name_fr']) ?></h3>
                    <span class="text-xs text-ink-muted">min <?= e((string) $g['min_select']) ?> / max <?= e((string) $g['max_select']) ?></span>
                </div>
                <div class="space-y-2">
                    <?php foreach ($addons as $a): ?>
                        <label class="flex items-center justify-between p-2 rounded-lg bg-surface-bg border border-line-border text-sm">
                            <span class="inline-flex items-center gap-2">
                                <input type="checkbox" name="addon_ids[]" value="<?= e((string) $a['id']) ?>" class="w-4 h-4" <?= isset($assignedSet[(int) $a['id']]) ? 'checked' : '' ?>>
                                <span><?= e($locale === 'ar' ? $a['name_ar'] : $a['name_fr']) ?></span>
                            </span>
                            <span class="text-xs font-semibold text-ink-muted"><?= e(money((string) $a['price'])) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <?php if (auth()->can('menu.manage')): ?>
                    <div class="flex justify-end">
                        <button type="submit" class="btn-secondary text-xs min-h-[36px]"><?= e(__('menu.assign_items')) ?></button>
                    </div>
                <?php endif; ?>
            </form>
        <?php endforeach; ?>
    </div>
</section>
