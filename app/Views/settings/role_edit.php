<?php
declare(strict_types=1);
$assignedSet = array_flip($assignedIds ?? []);
?>
<section class="space-y-6">
    <?php if (!empty($success)): ?>
        <?= \Core\Response::partial('components/alert', ['type' => 'success', 'message' => $success]) ?>
    <?php endif; ?>

    <div class="flex items-center justify-between gap-4">
        <div>
            <h2 class="text-base font-bold text-ink-primary"><?= e($role['name']) ?></h2>
            <p class="text-xs text-ink-muted"><?= e($role['description'] ?? '') ?></p>
        </div>
        <a href="<?= e(app_url('/roles')) ?>" class="btn-secondary"><?= e(__('admin.back_to_roles')) ?></a>
    </div>

    <form method="POST" action="<?= e(app_url('/roles/' . (int) $role['id'] . '/permissions/update')) ?>" class="card overflow-hidden" data-submit-once="1">
        <?= csrf_field() ?>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-start">
                <thead class="bg-surface-bg border-b border-line-border text-xs font-semibold text-ink-muted">
                    <tr>
                        <th class="px-4 py-3 text-start"><?= e(__('admin.allow')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('admin.permission_key')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('admin.description')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('admin.max_percent_limit')) ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line-border">
                    <?php foreach ($permissions as $perm): ?>
                        <?php
                        $pid = (int) $perm['id'];
                        $checked = isset($assignedSet[$pid]);
                        $limitVal = $limits[$pid]['limit_value'] ?? '';
                        ?>
                        <tr>
                            <td class="px-4 py-3">
                                <input type="checkbox" name="permissions[]" value="<?= e((string) $pid) ?>" class="w-5 h-5" <?= $checked ? 'checked' : '' ?>>
                            </td>
                            <td class="px-4 py-3 font-semibold text-ink-primary"><?= e($perm['permission_key']) ?></td>
                            <td class="px-4 py-3 text-ink-muted"><?= e($perm['description'] ?? '') ?></td>
                            <td class="px-4 py-3">
                                <?php if ($perm['permission_key'] === 'discounts.apply'): ?>
                                    <input type="text"
                                           name="max_percent[<?= e((string) $pid) ?>]"
                                           value="<?= e($limitVal) ?>"
                                           placeholder="10.00"
                                           class="input-field max-w-[120px]">
                                <?php else: ?>
                                    <span class="text-xs text-ink-muted">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-line-border flex justify-end">
            <button type="submit" class="btn-primary"><?= e(__('common.save')) ?></button>
        </div>
    </form>
</section>
