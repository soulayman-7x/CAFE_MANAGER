<section>
    <h1><?= e(__('auth.login_title')) ?></h1>
    <?php if (!empty($error)): ?>
        <div role="alert"><?= e($error) ?></div>
    <?php endif; ?>
    <form method="POST" action="<?= e(app_url('/login')) ?>">
        <?= csrf_field() ?>
        <label for="username"><?= e(__('auth.username')) ?></label>
        <input id="username" name="username" type="text" value="<?= e(old('username')) ?>" required autocomplete="username">
        <label for="password"><?= e(__('auth.password')) ?></label>
        <input id="password" name="password" type="password" required autocomplete="current-password">
        <button type="submit"><?= e(__('auth.login_button')) ?></button>
    </form>
</section>
