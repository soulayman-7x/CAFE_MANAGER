<?php
declare(strict_types=1);
$rolesList = implode(', ', $user['roles'] ?? []);
?>
<section class="space-y-6">
    <?php if (!empty($success)): ?>
        <?= \Core\Response::partial('components/alert', ['type' => 'success', 'message' => $success]) ?>
    <?php endif; ?>

    <div class="card p-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-lg font-bold text-ink-primary">
                <?= e(__('common.welcome')) ?> <?= e($user['full_name'] ?? '') ?>
            </h2>
            <p class="mt-1 text-sm text-ink-muted"><?= e(__('common.phase0_ready')) ?></p>
        </div>
        <div>
            <?= \Core\Response::partial('components/badge', [
                'tone' => 'success',
                'label' => __('common.system_status_online'),
            ]) ?>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        <?= \Core\Response::partial('components/stat_card', [
            'label' => __('common.role_label'),
            'value' => $rolesList !== '' ? $rolesList : '-',
        ]) ?>
        <?= \Core\Response::partial('components/stat_card', [
            'label' => __('common.branch_label'),
            'value' => __('common.main_branch'),
        ]) ?>
        <?= \Core\Response::partial('components/stat_card', [
            'label' => __('common.quick_status'),
            'value' => strtoupper(current_locale()),
        ]) ?>
    </div>
</section>
