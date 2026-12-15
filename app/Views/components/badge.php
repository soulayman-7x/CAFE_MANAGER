<?php
declare(strict_types=1);
$toneClass = match ($tone ?? 'neutral') {
    'success' => 'bg-status-success/10 text-status-success',
    'warning' => 'bg-status-warning/10 text-status-warning',
    'danger' => 'bg-status-danger/10 text-status-danger',
    'primary' => 'bg-brand-primary/10 text-brand-primary',
    default => 'bg-surface-bg text-ink-muted border border-line-border',
};
?>
<span class="badge <?= e($toneClass) ?>"><?= e($label ?? '') ?></span>
