<?php
$avatarUrl = !empty($user['avatar']) && file_exists(__DIR__ . '/../../../public/' . $user['avatar'])
    ? $user['avatar']
    : null;
$initials = strtoupper(substr((string) ($user['username'] ?? 'U'), 0, 2));
$isAdmin  = (($user['role'] ?? '') === 'admin');
$dashLink = $isAdmin ? 'index.php?route=admin-dashboard' : 'index.php?route=customer-dashboard';
?>

<div class="table-header" style="margin-bottom: 16px;">
    <h1>My Account Profile</h1>
    <a href="<?= $dashLink ?>" class="btn btn-secondary btn-small">&larr; Back to Dashboard</a>
</div>

<div class="profile-layout">
    <!-- Left Summary Card -->
    <aside class="card profile-sidebar highlight-card">
        <div class="profile-avatar-wrap">
            <?php if ($avatarUrl): ?>
                <img src="<?= htmlspecialchars($avatarUrl) ?>" alt="Profile Picture" class="profile-avatar-img">
            <?php else: ?>
                <div class="profile-avatar-fallback"><?= htmlspecialchars($initials) ?></div>
            <?php endif; ?>
        </div>

        <h2 style="margin-bottom: 2px;"><?= htmlspecialchars((string) $user['username']) ?></h2>
        <p class="muted" style="margin-bottom: 10px;"><?= htmlspecialchars((string) $user['email']) ?></p>

        <span class="badge <?= $isAdmin ? 'badge-confirmed' : 'badge-active' ?>">
            <?= $isAdmin ? 'Company Admin' : 'Verified Customer' ?>
        </span>

        <div class="profile-meta">
            <div><span>Account ID:</span> <strong>#<?= (int) $user['user_id'] ?></strong></div>
            <div><span>Member Since:</span> <strong><?= htmlspecialchars(date('M d, Y', strtotime((string) ($user['created_at'] ?? 'now')))) ?></strong></div>
        </div>
    </aside>

    <!-- Right Forms -->
    <div class="profile-forms">
        <!-- Update Profile & Photo -->
        <section class="card" style="margin-bottom: 18px;">
            <h2>Personal Details &amp; Profile Photo</h2>
            <form method="POST" action="index.php?route=profile" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::token()) ?>">
                <input type="hidden" name="action" value="update_info">

                <label for="username">Full Name / Username</label>
                <input type="text" id="username" name="username" value="<?= htmlspecialchars((string) $user['username']) ?>" required>

                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" value="<?= htmlspecialchars((string) $user['email']) ?>" required>

                <label for="avatar">Profile Picture (JPG, PNG, WEBP • Max 2MB)</label>
                <input type="file" id="avatar" name="avatar" accept="image/jpeg,image/png,image/webp">

                <button type="submit" class="btn btn-primary">Save Profile Changes</button>
            </form>
        </section>

        <!-- Change Password -->
        <section class="card">
            <h2>Change Password</h2>
            <form method="POST" action="index.php?route=profile">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::token()) ?>">
                <input type="hidden" name="action" value="change_password">

                <label for="current_password">Current Password</label>
                <input type="password" id="current_password" name="current_password" required>

                <label for="new_password">New Password</label>
                <input type="password" id="new_password" name="new_password" minlength="6" required>

                <label for="confirm_password">Confirm New Password</label>
                <input type="password" id="confirm_password" name="confirm_password" minlength="6" required>

                <button type="submit" class="btn btn-secondary">Update Password</button>
            </form>
        </section>
    </div>
</div>