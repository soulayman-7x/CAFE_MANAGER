<?php
declare(strict_types=1);
$locale = current_locale();
$errors = validation_errors();
$f = $filters ?? [];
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

    <?php if (auth()->can('reservations.manage')): ?>
        <div class="card p-6">
            <h2 class="text-base font-bold text-ink-primary mb-4"><?= e(__('tables.reservation_add')) ?></h2>
            <form method="POST" action="<?= e(app_url('/reservations/store')) ?>" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4" data-submit-once="1">
                <?= csrf_field() ?>
                <div>
                    <label for="res_cust_name" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('tables.customer_name')) ?></label>
                    <input id="res_cust_name" name="customer_name" type="text" class="input-field" value="<?= e(old('customer_name')) ?>" required maxlength="150">
                </div>
                <div>
                    <label for="res_cust_phone" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('tables.customer_phone')) ?></label>
                    <input id="res_cust_phone" name="customer_phone" type="text" class="input-field" value="<?= e(old('customer_phone')) ?>" maxlength="30">
                </div>
                <div>
                    <label for="res_table" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('tables.table')) ?></label>
                    <select id="res_table" name="table_id" class="input-field" required>
                        <?php foreach ($tables as $t): ?>
                            <option value="<?= e((string) $t['id']) ?>">
                                <?= e(($locale === 'ar' ? $t['area_name_ar'] : $t['area_name_fr']) . ' — ' . $t['table_number'] . ' (' . $t['capacity'] . ')') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="res_start" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('tables.reservation_date')) ?></label>
                    <input id="res_start" name="reservation_start" type="datetime-local" class="input-field" value="<?= e(old('reservation_start')) ?>" required>
                </div>
                <div>
                    <label for="res_duration" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('tables.duration_minutes')) ?></label>
                    <input id="res_duration" name="duration_minutes" type="number" min="15" max="480" value="<?= e(old('duration_minutes') ?: '90') ?>" class="input-field" required>
                </div>
                <div>
                    <label for="res_guests" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('tables.guests_count')) ?></label>
                    <input id="res_guests" name="guests_count" type="number" min="1" max="50" value="<?= e(old('guests_count') ?: '2') ?>" class="input-field" required>
                </div>
                <div class="sm:col-span-2 lg:col-span-3">
                    <label for="res_notes" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('tables.notes')) ?></label>
                    <input id="res_notes" name="notes" type="text" class="input-field" value="<?= e(old('notes')) ?>" maxlength="1000">
                </div>
                <div class="sm:col-span-2 lg:col-span-3 flex justify-end">
                    <button type="submit" class="btn-primary"><?= e(__('common.save')) ?></button>
                </div>
            </form>
        </div>
    <?php endif; ?>

    <form method="GET" action="<?= e(app_url('/reservations')) ?>" class="card p-4 grid grid-cols-1 sm:grid-cols-3 gap-3">
        <input name="date" type="date" class="input-field" value="<?= e($f['date'] ?? '') ?>">
        <select name="status" class="input-field">
            <option value=""><?= e(__('common.status')) ?></option>
            <?php foreach (['pending', 'confirmed', 'checked_in', 'cancelled', 'no_show', 'completed'] as $st): ?>
                <option value="<?= e($st) ?>" <?= ($f['status'] ?? '') === $st ? 'selected' : '' ?>>
                    <?= e(__('tables.res_status_' . $st)) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <div class="flex items-center gap-2">
            <button type="submit" class="btn-secondary flex-1"><?= e(__('admin.filter')) ?></button>
            <a href="<?= e(app_url('/reservations')) ?>" class="btn-secondary"><?= e(__('admin.reset')) ?></a>
        </div>
    </form>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-start">
                <thead class="bg-surface-bg border-b border-line-border text-xs font-semibold text-ink-muted">
                    <tr>
                        <th class="px-4 py-3 text-start"><?= e(__('tables.customer_name')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('tables.table')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('tables.reservation_date')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('tables.guests_count')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('common.status')) ?></th>
                        <th class="px-4 py-3 text-end"><?= e(__('common.actions')) ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line-border">
                    <?php if (empty($reservations)): ?>
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-ink-muted"><?= e(__('common.no_data')) ?></td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($reservations as $res): ?>
                            <?php
                            $tone = match ($res['status']) {
                                'confirmed', 'checked_in', 'completed' => 'success',
                                'pending' => 'warning',
                                'cancelled', 'no_show' => 'danger',
                                default => 'neutral',
                            };
                            ?>
                            <tr>
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-ink-primary"><?= e($res['customer_name']) ?></div>
                                    <div class="text-xs text-ink-muted"><?= e($res['customer_phone'] ?? '-') ?></div>
                                </td>
                                <td class="px-4 py-3 text-ink-muted">
                                    <?= e(($locale === 'ar' ? $res['area_name_ar'] : $res['area_name_fr']) . ' — ' . $res['table_number']) ?>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <?= e(format_datetime((string) $res['reservation_start'])) ?>
                                    <span class="text-xs text-ink-muted">(<?= e((string) $res['duration_minutes']) ?>m)</span>
                                </td>
                                <td class="px-4 py-3"><?= e((string) $res['guests_count']) ?></td>
                                <td class="px-4 py-3">
                                    <?= \Core\Response::partial('components/badge', [
                                        'tone' => $tone,
                                        'label' => __('tables.res_status_' . $res['status']),
                                    ]) ?>
                                </td>
                                <td class="px-4 py-3 text-end">
                                    <?php if (auth()->can('reservations.manage') && in_array($res['status'], ['pending', 'confirmed'], true)): ?>
                                        <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                            <?php if ($res['status'] === 'pending'): ?>
                                                <form method="POST" action="<?= e(app_url('/reservations/' . (int) $res['id'] . '/confirm')) ?>" class="inline-flex">
                                                    <?= csrf_field() ?>
                                                    <button type="submit" class="btn-secondary px-2.5 py-1.5 text-xs min-h-[36px]"><?= e(__('tables.confirm_res')) ?></button>
                                                </form>
                                            <?php endif; ?>
                                            <form method="POST" action="<?= e(app_url('/reservations/' . (int) $res['id'] . '/checkin')) ?>" class="inline-flex">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn-primary px-2.5 py-1.5 text-xs min-h-[36px]"><?= e(__('tables.checkin_res')) ?></button>
                                            </form>
                                            <form method="POST" action="<?= e(app_url('/reservations/' . (int) $res['id'] . '/noshow')) ?>" class="inline-flex">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn-secondary px-2.5 py-1.5 text-xs min-h-[36px]"><?= e(__('tables.noshow_res')) ?></button>
                                            </form>
                                            <form method="POST" action="<?= e(app_url('/reservations/' . (int) $res['id'] . '/cancel')) ?>" class="inline-flex">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn-danger px-2.5 py-1.5 text-xs min-h-[36px]"><?= e(__('tables.cancel_res')) ?></button>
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
