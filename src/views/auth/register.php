<section class="card form-card">
    <h2>Register Account</h2>
    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <?php foreach ($errors as $err): ?>
                <p><?= htmlspecialchars($err) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="index.php?route=register">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::token()) ?>">

        <label for="username">Username</label>
        <input type="text" id="username" name="username" value="<?= htmlspecialchars($old['username']) ?>" required>

        <label for="email">Email Address</label>
        <input type="email" id="email" name="email" value="<?= htmlspecialchars($old['email']) ?>" required>

        <label for="role">Account Type / Role</label>
        <select id="role" name="role" required>
            <option value="customer" <?= $old['role'] === 'customer' ? 'selected' : '' ?>>Customer</option>
            <option value="admin" <?= $old['role'] === 'admin' ? 'selected' : '' ?>>Company Admin</option>
        </select>

        <label for="password">Password (min 6 characters)</label>
        <input type="password" id="password" name="password" minlength="6" required>

        <button type="submit" class="btn btn-primary">Create Account</button>
    </form>
</section>