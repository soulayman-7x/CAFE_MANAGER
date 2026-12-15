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
        <h2 class="text-base font-bold text-ink-primary mb-4"><?= e(__('admin.branch_add')) ?></h2>
        <form method="POST" action="<?= e(app_url('/branches/store')) ?>" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4" data-submit-once="1">
            <?= csrf_field() ?>
            <div>
                <label for="branch_code" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('admin.branch_code')) ?></label>
                <input id="branch_code" name="code" type="text" class="input-field" value="<?= e(old('code')) ?>" required maxlength="30">
            </div>
            <div>
                <label for="branch_name" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('admin.branch_name')) ?></label>
                <input id="branch_name" name="name" type="text" class="input-field" value="<?= e(old('name')) ?>" required maxlength="150">
            </div>
            <div>
                <label for="branch_phone" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('admin.branch_phone')) ?></label>
                <input id="branch_phone" name="phone" type="text" class="input-field" value="<?= e(old('phone')) ?>" maxlength="30">
            </div>
            <div>
                <label for="branch_address" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('admin.branch_address')) ?></label>
                <input id="branch_address" name="address" type="text" class="input-field" value="<?= e(old('address')) ?>" maxlength="255">
            </div>
            <div class="sm:col-span-2 lg:col-span-4 flex justify-end">
                <button type="submit" class="btn-primary"><?= e(__('common.save')) ?></button>
            </div>
        </form>
    </div>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-start">
                <thead class="bg-surface-bg border-b border-line-border text-xs font-semibold text-ink-muted">
                    <tr>
                        <th class="px-4 py-3 text-start"><?= e(__('admin.branch_code')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('admin.branch_name')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('admin.branch_phone')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('admin.branch_address')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('common.status')) ?></th>
                        <th class="px-4 py-3 text-end"><?= e(__('common.actions')) ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line-border">
                    <?php foreach ($branches as $branch): ?>
                        <tr>
                            <td class="px-4 py-3 font-semibold text-ink-primary"><?= e($branch['code']) ?></td>
                            <td class="px-4 py-3"><?= e($branch['name']) ?></td>
                            <td class="px-4 py-3 text-ink-muted"><?= e($branch['phone'] ?? '-') ?></td>
                            <td class="px-4 py-3 text-ink-muted"><?= e($branch['address'] ?? '-') ?></td>
                            <td class="px-4 py-3">
                                <?= \Core\Response::partial('components/badge', [
                                    'tone' => !empty($branch['is_active']) ? 'success' : 'neutral',
                                    'label' => !empty($branch['is_active']) ? __('common.active') : __('common.inactive'),
                                ]) ?>
                            </td>
                            <td class="px-4 py-3 text-end">
                                <form method="POST" action="<?= e(app_url('/branches/' . (int) $branch['id'] . '/toggle')) ?>" class="inline-flex">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn-secondary px-3 py-1.5 text-xs min-h-[36px]">
                                        <?= e(__('admin.toggle_status')) ?>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
