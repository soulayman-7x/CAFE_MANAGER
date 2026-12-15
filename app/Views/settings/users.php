<?php
declare(strict_types=1);
?>
<section class="space-y-6">
    <?php if (!empty($success)): ?>
        <?= \Core\Response::partial('components/alert', ['type' => 'success', 'message' => $success]) ?>
    <?php endif; ?>

    <div class="flex items-center justify-between gap-4">
        <h2 class="text-base font-bold text-ink-primary"><?= e(__('admin.users_title')) ?></h2>
        <a href="<?= e(app_url('/users/create')) ?>" class="btn-primary"><?= e(__('admin.user_add')) ?></a>
    </div>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-start">
                <thead class="bg-surface-bg border-b border-line-border text-xs font-semibold text-ink-muted">
                    <tr>
                        <th class="px-4 py-3 text-start"><?= e(__('auth.username')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('admin.full_name')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('common.branch_label')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('common.role_label')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('common.status')) ?></th>
                        <th class="px-4 py-3 text-end"><?= e(__('common.actions')) ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line-border">
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td class="px-4 py-3 font-semibold text-ink-primary"><?= e($u['username']) ?></td>
                            <td class="px-4 py-3"><?= e($u['full_name']) ?></td>
                            <td class="px-4 py-3 text-ink-muted"><?= e($u['branch_name']) ?></td>
                            <td class="px-4 py-3 text-ink-muted"><?= e($u['role_names'] ?? '-') ?></td>
                            <td class="px-4 py-3">
                                <?= \Core\Response::partial('components/badge', [
                                    'tone' => !empty($u['is_active']) ? 'success' : 'neutral',
                                    'label' => !empty($u['is_active']) ? __('common.active') : __('common.inactive'),
                                ]) ?>
                            </td>
                            <td class="px-4 py-3 text-end">
                                <div class="inline-flex items-center justify-end gap-2">
                                    <a href="<?= e(app_url('/users/' . (int) $u['id'] . '/edit')) ?>" class="btn-secondary px-3 py-1.5 text-xs min-h-[36px]">
                                        <?= e(__('common.edit')) ?>
                                    </a>
                                    <?php if (auth()->can('permissions.manage')): ?>
                                        <a href="<?= e(app_url('/users/' . (int) $u['id'] . '/permissions')) ?>" class="btn-secondary px-3 py-1.5 text-xs min-h-[36px]">
                                            <?= e(__('admin.user_overrides')) ?>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
