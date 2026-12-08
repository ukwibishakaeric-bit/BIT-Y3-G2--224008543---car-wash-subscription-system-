<section class="card form-card">
    <h2>Login</h2>
    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <?php foreach ($errors as $err): ?>
                <p><?= htmlspecialchars($err) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="index.php?route=login" class="js-validate">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::token()) ?>">

        <label for="login">Email or Username</label>
        <input type="text" id="login" name="login" value="<?= htmlspecialchars($oldLogin) ?>" required>

        <label for="password">Password</label>
        <input type="password" id="password" name="password" required>

        <button type="submit" class="btn btn-primary">Sign In</button>
    </form>
    <p class="muted">Demo accounts: <code>admin@carwash.rw</code> or <code>eric.ukwibishaka@stud.ur.ac.rw</code> | Password: <code>Password123!</code></p>
</section>