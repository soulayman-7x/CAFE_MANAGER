<?php
declare(strict_types=1);
$variant = $type ?? 'info';
$boxClass = match ($variant) {
    'error' => 'bg-status-danger/10 border-status-danger/30 text-status-danger',
    'success' => 'bg-status-success/10 border-status-success/30 text-status-success',
    'warning' => 'bg-status-warning/10 border-status-warning/30 text-status-warning',
    default => 'bg-brand-primary/10 border-brand-primary/30 text-brand-primary',
};
?>
<div role="<?= $variant === 'error' ? 'alert' : 'status' ?>"
     class="rounded-lg border px-4 py-3 text-sm font-medium <?= e($boxClass) ?>">
    <?= e($message ?? '') ?>
</div>
