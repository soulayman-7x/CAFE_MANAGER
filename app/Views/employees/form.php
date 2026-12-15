<?php
declare(strict_types=1);
$isEdit = $employee !== null;
$errors = validation_errors();
$selectedBranch = $isEdit ? (int) $employee['branch_id'] : (int) old('branch_id');
$selectedUser = $isEdit ? (int) ($employee['linked_user_id'] ?? 0) : (int) old('linked_user_id');
$selectedStatus = $isEdit ? (string) $employee['status'] : (old('status') ?: 'active');
?>
<section class="space-y-6 max-w-3xl">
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
          action="<?= e($isEdit ? app_url('/employees/' . (int) $employee['id'] . '/update') : app_url('/employees/store')) ?>"
          class="card p-6 space-y-4"
          data-submit-once="1">
        <?= csrf_field() ?>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="employee_code" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('admin.employee_code')) ?></label>
                <input id="employee_code" name="employee_code" type="text" class="input-field" value="<?= e($isEdit ? ($employee['employee_code'] ?? '') : old('employee_code')) ?>" maxlength="30">
            </div>

            <div>
                <label for="full_name" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('admin.full_name')) ?></label>
                <input id="full_name" name="full_name" type="text" class="input-field" value="<?= e($isEdit ? $employee['full_name'] : old('full_name')) ?>" required maxlength="150">
            </div>

            <div>
                <label for="branch_id" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('common.branch_label')) ?></label>
                <select id="branch_id" name="branch_id" class="input-field" required>
                    <?php foreach ($branches as $b): ?>
                        <option value="<?= e((string) $b['id']) ?>" <?= $selectedBranch === (int) $b['id'] ? 'selected' : '' ?>>
                            <?= e($b['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="job_title" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('admin.job_title')) ?></label>
                <input id="job_title" name="job_title" type="text" class="input-field" value="<?= e($isEdit ? $employee['job_title'] : old('job_title')) ?>" required maxlength="100">
            </div>

            <div>
                <label for="hire_date" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('admin.hire_date')) ?></label>
                <input id="hire_date" name="hire_date" type="date" class="input-field" value="<?= e($isEdit ? $employee['hire_date'] : (old('hire_date') ?: gmdate('Y-m-d'))) ?>" required>
            </div>

            <div>
                <label for="status" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('common.status')) ?></label>
                <select id="status" name="status" class="input-field" required>
                    <option value="active" <?= $selectedStatus === 'active' ? 'selected' : '' ?>><?= e(__('admin.emp_status_active')) ?></option>
                    <option value="on_leave" <?= $selectedStatus === 'on_leave' ? 'selected' : '' ?>><?= e(__('admin.emp_status_on_leave')) ?></option>
                    <option value="terminated" <?= $selectedStatus === 'terminated' ? 'selected' : '' ?>><?= e(__('admin.emp_status_terminated')) ?></option>
                </select>
            </div>

            <div>
                <label for="phone" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('admin.branch_phone')) ?></label>
                <input id="phone" name="phone" type="text" class="input-field" value="<?= e($isEdit ? ($employee['phone'] ?? '') : old('phone')) ?>" maxlength="30">
            </div>

            <div>
                <label for="email" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('admin.email')) ?></label>
                <input id="email" name="email" type="email" class="input-field" value="<?= e($isEdit ? ($employee['email'] ?? '') : old('email')) ?>" maxlength="150">
            </div>

            <div>
                <label for="linked_user_id" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('admin.linked_user')) ?></label>
                <select id="linked_user_id" name="linked_user_id" class="input-field">
                    <option value=""><?= e(__('admin.none')) ?></option>
                    <?php foreach ($users as $u): ?>
                        <option value="<?= e((string) $u['id']) ?>" <?= $selectedUser === (int) $u['id'] ? 'selected' : '' ?>>
                            <?= e($u['username'] . ' — ' . $u['full_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <?php if (!empty($canViewSensitive)): ?>
                <div>
                    <label for="base_salary" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('admin.base_salary')) ?></label>
                    <input id="base_salary" name="base_salary" type="text" class="input-field" value="<?= e($isEdit ? ($employee['base_salary'] ?? '') : old('base_salary')) ?>" placeholder="0.00">
                </div>
            <?php endif; ?>
        </div>

        <div>
            <label for="notes" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('admin.notes')) ?></label>
            <textarea id="notes" name="notes" rows="2" class="input-field"><?= e($isEdit ? ($employee['notes'] ?? '') : old('notes')) ?></textarea>
        </div>

        <div class="flex items-center justify-between pt-2">
            <a href="<?= e(app_url('/employees')) ?>" class="btn-secondary"><?= e(__('common.cancel')) ?></a>
            <button type="submit" class="btn-primary"><?= e(__('common.save')) ?></button>
        </div>
    </form>
</section>
