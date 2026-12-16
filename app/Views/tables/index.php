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

    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
        <?= \Core\Response::partial('components/stat_card', ['label' => __('tables.status_available'), 'value' => (string) ($counts['available'] ?? 0)]) ?>
        <?= \Core\Response::partial('components/stat_card', ['label' => __('tables.status_occupied'), 'value' => (string) ($counts['occupied'] ?? 0)]) ?>
        <?= \Core\Response::partial('components/stat_card', ['label' => __('tables.status_reserved'), 'value' => (string) ($counts['reserved'] ?? 0)]) ?>
        <?= \Core\Response::partial('components/stat_card', ['label' => __('tables.status_cleaning'), 'value' => (string) ($counts['cleaning'] ?? 0)]) ?>
    </div>

    <?php if (auth()->can('tables.manage')): ?>
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <form method="POST" action="<?= e(app_url('/tables/areas/store')) ?>" class="card p-5 space-y-4" data-submit-once="1">
                <?= csrf_field() ?>
                <h2 class="text-base font-bold text-ink-primary"><?= e(__('tables.area_add')) ?></h2>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label for="area_ar" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('tables.area_name_ar')) ?></label>
                        <input id="area_ar" name="name_ar" type="text" class="input-field" required maxlength="100">
                    </div>
                    <div>
                        <label for="area_fr" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('tables.area_name_fr')) ?></label>
                        <input id="area_fr" name="name_fr" type="text" class="input-field" required maxlength="100">
                    </div>
                    <div>
                        <label for="area_sort" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('menu.sort_order')) ?></label>
                        <input id="area_sort" name="sort_order" type="number" value="0" class="input-field">
                    </div>
                </div>
                <div class="flex justify-end">
                    <button type="submit" class="btn-primary"><?= e(__('common.save')) ?></button>
                </div>
            </form>

            <form method="POST" action="<?= e(app_url('/tables/store')) ?>" class="card p-5 space-y-4" data-submit-once="1">
                <?= csrf_field() ?>
                <h2 class="text-base font-bold text-ink-primary"><?= e(__('tables.table_add')) ?></h2>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label for="tbl_area" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('tables.area')) ?></label>
                        <select id="tbl_area" name="area_id" class="input-field" required>
                            <?php foreach ($areas as $a): ?>
                                <option value="<?= e((string) $a['id']) ?>"><?= e($locale === 'ar' ? $a['name_ar'] : $a['name_fr']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="tbl_num" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('tables.table_number')) ?></label>
                        <input id="tbl_num" name="table_number" type="text" class="input-field" required maxlength="30">
                    </div>
                    <div>
                        <label for="tbl_cap" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('tables.capacity')) ?></label>
                        <input id="tbl_cap" name="capacity" type="number" min="1" max="50" value="4" class="input-field" required>
                    </div>
                </div>
                <div class="flex justify-end">
                    <button type="submit" class="btn-primary"><?= e(__('common.save')) ?></button>
                </div>
            </form>
        </div>
    <?php endif; ?>

    <?php if (empty($areas)): ?>
        <div class="card p-8 text-center text-sm text-ink-muted"><?= e(__('common.no_data')) ?></div>
    <?php else: ?>
        <?php foreach ($areas as $area): ?>
            <?php $areaTables = $tablesByArea[(int) $area['id']] ?? []; ?>
            <div class="space-y-3">
                <h3 class="text-base font-bold text-ink-primary"><?= e($locale === 'ar' ? $area['name_ar'] : $area['name_fr']) ?></h3>
                <?php if (empty($areaTables)): ?>
                    <div class="card p-5 text-sm text-ink-muted"><?= e(__('common.no_data')) ?></div>
                <?php else: ?>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        <?php foreach ($areaTables as $tbl): ?>
                            <?php
                            $tone = match ($tbl['status']) {
                                'available' => 'success',
                                'occupied' => 'danger',
                                'reserved' => 'warning',
                                default => 'primary',
                            };
                            ?>
                            <div class="card p-4 flex flex-col justify-between gap-3">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <div class="text-lg font-bold text-ink-primary"><?= e($tbl['table_number']) ?></div>
                                        <div class="text-xs text-ink-muted"><?= e(__('tables.capacity')) ?>: <?= e((string) $tbl['capacity']) ?></div>
                                    </div>
                                    <?= \Core\Response::partial('components/badge', [
                                        'tone' => $tone,
                                        'label' => __('tables.status_' . $tbl['status']),
                                    ]) ?>
                                </div>

                                <?php if ($tbl['occupied_minutes'] !== null): ?>
                                    <div class="text-xs font-semibold text-status-danger">
                                        <?= e(__('tables.occupied_duration', ['min' => $tbl['occupied_minutes']])) ?>
                                    </div>
                                <?php endif; ?>

                                <div class="flex flex-wrap gap-2 pt-2 border-t border-line-border">
                                    <?php foreach ($tbl['allowed_next'] as $nextStatus): ?>
                                        <form method="POST" action="<?= e(app_url('/tables/' . (int) $tbl['id'] . '/transition')) ?>" class="inline-flex">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="status" value="<?= e($nextStatus) ?>">
                                            <button type="submit" class="btn-secondary px-2.5 py-1.5 text-xs min-h-[36px]">
                                                <?= e(__('tables.set_' . $nextStatus)) ?>
                                            </button>
                                        </form>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</section>
