<?php
declare(strict_types=1);
$isEdit = $editUser !== null;
$errors = validation_errors();
$selectedRoleId = $isEdit ? (int) ($editUser['role_ids'][0] ?? 0) : (int) old('role_id');
$selectedBranchId = $isEdit ? (int) $editUser['branch_id'] : (int) old('branch_id');
$selectedLocale = $isEdit ? (string) $editUser['preferred_locale'] : (old('preferred_locale') ?: 'ar');
?>
<section class="space-y-6 max-w-2xl">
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

    <form method="POST"
          action="<?= e($isEdit ? app_url('/users/' . (int) $editUser['id'] . '/update') : app_url('/users/store')) ?>"
          class="card p-6 space-y-4"
          data-submit-once="1">
        <?= csrf_field() ?>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <?php if (!$isEdit): ?>
                <div>
                    <label for="username" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('auth.username')) ?></label>
                    <input id="username" name="username" type="text" class="input-field" value="<?= e(old('username')) ?>" required maxlength="80">
                </div>
            <?php else: ?>
                <div>
                    <label class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('auth.username')) ?></label>
                    <input type="text" class="input-field" value="<?= e($editUser['username']) ?>" readonly>
                </div>
            <?php endif; ?>

            <div>
                <label for="full_name" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('admin.full_name')) ?></label>
                <input id="full_name" name="full_name" type="text" class="input-field" value="<?= e($isEdit ? $editUser['full_name'] : old('full_name')) ?>" required maxlength="150">
            </div>

            <div>
                <label for="branch_id" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('common.branch_label')) ?></label>
                <select id="branch_id" name="branch_id" class="input-field" required>
                    <?php foreach ($branches as $b): ?>
                        <option value="<?= e((string) $b['id']) ?>" <?= $selectedBranchId === (int) $b['id'] ? 'selected' : '' ?>>
                            <?= e($b['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="role_id" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('common.role_label')) ?></label>
                <select id="role_id" name="role_id" class="input-field" required>
                    <?php foreach ($roles as $r): ?>
                        <option value="<?= e((string) $r['id']) ?>" <?= $selectedRoleId === (int) $r['id'] ? 'selected' : '' ?>>
                            <?= e($r['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="preferred_locale" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('admin.default_locale')) ?></label>
                <select id="preferred_locale" name="preferred_locale" class="input-field">
                    <option value="ar" <?= $selectedLocale === 'ar' ? 'selected' : '' ?>><?= e(__('common.language_ar')) ?></option>
                    <option value="fr" <?= $selectedLocale === 'fr' ? 'selected' : '' ?>><?= e(__('common.language_fr')) ?></option>
                </select>
            </div>

            <?php if (!$isEdit): ?>
                <div>
                    <label for="password" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('auth.password')) ?></label>
                    <input id="password" name="password" type="password" class="input-field" required minlength="8">
                </div>
            <?php else: ?>
                <div class="flex items-center gap-2 pt-5">
                    <input id="is_active" name="is_active" type="checkbox" value="1" class="w-5 h-5" <?= !empty($editUser['is_active']) ? 'checked' : '' ?>>
                    <label for="is_active" class="text-sm font-semibold text-ink-primary"><?= e(__('common.active')) ?></label>
                </div>
            <?php endif; ?>
        </div>

        <div class="flex items-center justify-between pt-2">
            <a href="<?= e(app_url('/users')) ?>" class="btn-secondary"><?= e(__('common.cancel')) ?></a>
            <button type="submit" class="btn-primary"><?= e(__('common.save')) ?></button>
        </div>
    </form>

    <?php if ($isEdit): ?>
        <form method="POST" action="<?= e(app_url('/users/' . (int) $editUser['id'] . '/reset-password')) ?>" class="card p-6 space-y-4" data-submit-once="1">
            <?= csrf_field() ?>
            <h2 class="text-base font-bold text-ink-primary"><?= e(__('admin.reset_password_section')) ?></h2>
            <div>
                <label for="new_password" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('auth.new_password')) ?></label>
                <input id="new_password" name="new_password" type="password" class="input-field" required minlength="8">
            </div>
            <div class="flex justify-end">
                <button type="submit" class="btn-danger"><?= e(__('admin.reset_password_button')) ?></button>
            </div>
        </form>
    <?php endif; ?>
</section>
