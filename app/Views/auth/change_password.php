<section class="w-full max-w-md card p-6 sm:p-8">
    <div class="text-start">
        <h1 class="text-xl font-bold text-ink-primary"><?= e(__('auth.change_password_title')) ?></h1>
        <p class="mt-1 text-sm text-ink-muted"><?= e(__('auth.change_password_subtitle')) ?></p>
    </div>

    <?php if (!empty($error)): ?>
        <div class="mt-4">
            <?= \Core\Response::partial('components/alert', ['type' => 'error', 'message' => $error]) ?>
        </div>
    <?php endif; ?>

    <?php $errors = validation_errors(); ?>
    <?php if (!empty($errors)): ?>
        <div class="mt-4 space-y-2">
            <?php foreach ($errors as $fieldErrors): ?>
                <?php foreach ($fieldErrors as $msg): ?>
                    <?= \Core\Response::partial('components/alert', ['type' => 'error', 'message' => $msg]) ?>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="<?= e(app_url('/password/change')) ?>" class="mt-6 space-y-4" data-submit-once="1">
        <?= csrf_field() ?>

        <div>
            <label for="current_password" class="block text-sm font-semibold text-ink-primary mb-1.5">
                <?= e(__('auth.current_password')) ?>
            </label>
            <input id="current_password" name="current_password" type="password" class="input-field" required autocomplete="current-password">
        </div>

        <div>
            <label for="new_password" class="block text-sm font-semibold text-ink-primary mb-1.5">
                <?= e(__('auth.new_password')) ?>
            </label>
            <input id="new_password" name="new_password" type="password" class="input-field" required minlength="8" autocomplete="new-password">
        </div>

        <div>
            <label for="new_password_confirmation" class="block text-sm font-semibold text-ink-primary mb-1.5">
                <?= e(__('auth.confirm_password')) ?>
            </label>
            <input id="new_password_confirmation" name="new_password_confirmation" type="password" class="input-field" required minlength="8" autocomplete="new-password">
        </div>

        <button type="submit" class="btn-primary w-full">
            <?= e(__('common.save')) ?>
        </button>
    </form>
</section>
