<?php
declare(strict_types=1);
?>
<div id="confirm-dialog" class="fixed inset-0 z-50 hidden flex items-center justify-center bg-ink-primary/40 p-4" role="dialog" aria-modal="true">
    <div class="card w-full max-w-md p-6">
        <p id="confirm-dialog-message" class="text-sm font-medium text-ink-primary"></p>
        <div class="mt-6 flex items-center justify-end gap-3">
            <button id="confirm-dialog-cancel" type="button" class="btn-secondary"><?= e(__('common.cancel')) ?></button>
            <button id="confirm-dialog-ok" type="button" class="btn-danger"><?= e(__('common.confirm')) ?></button>
        </div>
    </div>
</div>
