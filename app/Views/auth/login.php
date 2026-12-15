<section class="w-full max-w-md card p-6 sm:p-8">
    <div class="text-start">
        <h1 class="text-xl font-bold text-ink-primary"><?= e(__('auth.login_title')) ?></h1>
        <p class="mt-1 text-sm text-ink-muted"><?= e(__('auth.login_subtitle')) ?></p>
    </div>

    <?php if (!empty($error)): ?>
        <div class="mt-4">
            <?= \Core\Response::partial('components/alert', ['type' => 'error', 'message' => $error]) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="<?= e(app_url('/login')) ?>" class="mt-6 space-y-4" data-submit-once="1">
        <?= csrf_field() ?>

        <div>
            <label for="username" class="block text-sm font-semibold text-ink-primary mb-1.5">
                <?= e(__('auth.username')) ?>
            </label>
            <input id="username"
                   name="username"
                   type="text"
                   class="input-field"
                   value="<?= e(old('username')) ?>"
                   required
                   autofocus
                   autocomplete="username">
        </div>

        <div>
            <label for="password" class="block text-sm font-semibold text-ink-primary mb-1.5">
                <?= e(__('auth.password')) ?>
            </label>
            <input id="password"
                   name="password"
                   type="password"
                   class="input-field"
                   required
                   autocomplete="current-password">
        </div>

        <button type="submit" class="btn-primary w-full">
            <?= e(__('auth.login_button')) ?>
        </button>
    </form>
</section>
