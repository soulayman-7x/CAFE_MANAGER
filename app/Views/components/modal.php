<?php
declare(strict_types=1);
$modalId = $id ?? 'app-modal';
?>
<div id="<?= e($modalId) ?>" data-modal class="fixed inset-0 z-50 hidden flex items-center justify-center bg-ink-primary/40 p-4" role="dialog" aria-modal="true">
    <div class="card w-full max-w-lg p-6">
        <div class="flex items-center justify-between pb-3 border-b border-line-border">
            <h2 class="text-base font-bold text-ink-primary"><?= e($title ?? '') ?></h2>
            <button type="button" data-modal-close="<?= e($modalId) ?>" class="p-1.5 rounded-lg text-ink-muted hover:bg-surface-bg" aria-label="<?= e(__('common.close')) ?>">
                &times;
            </button>
        </div>
        <div class="mt-4">
            <?= $body ?? '' ?>
        </div>
    </div>
</div>
