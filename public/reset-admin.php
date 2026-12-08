<?php
declare(strict_types=1);

$password = '123456';
$hash = password_hash($password, PASSWORD_DEFAULT);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Password Hash Generator</title>
</head>
<body>
    <h2>Generated PHP Password Hash</h2>
    <p><strong>Plain password:</strong> <code><?= htmlspecialchars($password) ?></code></p>
    <p><strong>Bcrypt / Argon hash:</strong></p>
    <textarea rows="3" cols="80" readonly><?= htmlspecialchars($hash) ?></textarea>

    <p><strong>SQL to update admin password in phpMyAdmin:</strong></p>
    <pre>UPDATE users
SET password_hash = '<?= htmlspecialchars($hash) ?>'
WHERE role = 'admin'
   OR email = 'ukwibishaka@gmail.com';</pre>
</body>
</html>