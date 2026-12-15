<section>
    <h1><?= e(__('nav.dashboard')) ?></h1>
    <?php if (!empty($success)): ?>
        <div role="status"><?= e($success) ?></div>
    <?php endif; ?>
    <p><?= e(__('common.welcome')) ?> <?= e($user['full_name'] ?? '') ?></p>
</section>
