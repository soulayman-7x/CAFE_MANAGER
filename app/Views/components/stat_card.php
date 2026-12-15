<?php
declare(strict_types=1);
?>
<div class="card p-5">
    <div class="text-xs font-semibold text-ink-muted"><?= e($label ?? '') ?></div>
    <div class="mt-2 text-2xl font-bold text-ink-primary"><?= e($value ?? '') ?></div>
    <?php if (!empty($hint)): ?>
        <div class="mt-1 text-xs text-ink-muted"><?= e($hint) ?></div>
    <?php endif; ?>
</div>
