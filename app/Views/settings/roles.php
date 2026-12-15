<?php
declare(strict_types=1);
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

    <div class="card p-6">
        <h2 class="text-base font-bold text-ink-primary mb-4"><?= e(__('admin.role_add')) ?></h2>
        <form method="POST" action="<?= e(app_url('/roles/store')) ?>" class="grid grid-cols-1 sm:grid-cols-3 gap-4" data-submit-once="1">
            <?= csrf_field() ?>
            <div>
                <label for="role_name" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('admin.role_name')) ?></label>
                <input id="role_name" name="name" type="text" class="input-field" value="<?= e(old('name')) ?>" required maxlength="80">
            </div>
            <div class="sm:col-span-2">
                <label for="role_desc" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('admin.description')) ?></label>
                <input id="role_desc" name="description" type="text" class="input-field" value="<?= e(old('description')) ?>" maxlength="255">
            </div>
            <div class="sm:col-span-3 flex justify-end">
                <button type="submit" class="btn-primary"><?= e(__('common.save')) ?></button>
            </div>
        </form>
    </div>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-start">
                <thead class="bg-surface-bg border-b border-line-border text-xs font-semibold text-ink-muted">
                    <tr>
                        <th class="px-4 py-3 text-start"><?= e(__('admin.role_name')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('admin.description')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('admin.permissions_count')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('admin.users_count')) ?></th>
                        <th class="px-4 py-3 text-end"><?= e(__('common.actions')) ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line-border">
                    <?php foreach ($roles as $role): ?>
                        <tr>
                            <td class="px-4 py-3 font-semibold text-ink-primary"><?= e($role['name']) ?></td>
                            <td class="px-4 py-3 text-ink-muted"><?= e($role['description'] ?? '-') ?></td>
                            <td class="px-4 py-3"><?= e((string) $role['permissions_count']) ?></td>
                            <td class="px-4 py-3"><?= e((string) $role['users_count']) ?></td>
                            <td class="px-4 py-3 text-end">
                                <?php if (auth()->can('permissions.manage')): ?>
                                    <a href="<?= e(app_url('/roles/' . (int) $role['id'] . '/permissions')) ?>"
                                       class="btn-secondary px-3 py-1.5 text-xs min-h-[36px]">
                                        <?= e(__('admin.manage_permissions')) ?>
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
