<section>
    <h1><?= e(__('auth.change_password_title')) ?></h1>
    <?php if (!empty($error)): ?>
        <div role="alert"><?= e($error) ?></div>
    <?php endif; ?>
    <form method="POST" action="<?= e(app_url('/password/change')) ?>">
        <?= csrf_field() ?>
        <label for="current_password"><?= e(__('auth.current_password')) ?></label>
        <input id="current_password" name="current_password" type="password" required>
        <label for="new_password"><?= e(__('auth.new_password')) ?></label>
        <input id="new_password" name="new_password" type="password" required minlength="8">
        <label for="new_password_confirmation"><?= e(__('auth.confirm_password')) ?></label>
        <input id="new_password_confirmation" name="new_password_confirmation" type="password" required minlength="8">
        <button type="submit"><?= e(__('common.save')) ?></button>
    </form>
</section>
