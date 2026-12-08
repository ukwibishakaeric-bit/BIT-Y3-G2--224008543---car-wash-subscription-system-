<?php
declare(strict_types=1);

class User
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT user_id, username, email, avatar, password_hash, role, created_at
             FROM users
             WHERE user_id = :id'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByEmailOrUsername(string $login): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT user_id, username, email, avatar, password_hash, role, created_at
             FROM users
             WHERE email = :email OR username = :username
             LIMIT 1'
        );
        $stmt->execute([
            'email'    => $login,
            'username' => $login,
        ]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function existsByEmailOrUsername(string $email, string $username, ?int $excludeId = null): bool
    {
        $sql = 'SELECT COUNT(*) AS cnt FROM users WHERE (email = :email OR username = :username)';
        $params = [
            'email'    => $email,
            'username' => $username,
        ];

        if ($excludeId !== null) {
            $sql .= ' AND user_id <> :exclude_id';
            $params['exclude_id'] = $excludeId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return (int) ($row['cnt'] ?? 0) > 0;
    }

    public function allUsers(): array
    {
        $stmt = $this->db->query(
            'SELECT user_id, username, email, avatar, role, created_at FROM users ORDER BY user_id DESC'
        );
        return $stmt->fetchAll();
    }

    public function allCustomers(): array
    {
        $stmt = $this->db->query(
            "SELECT user_id, username, email, avatar, role, created_at
             FROM users
             WHERE role = 'customer'
             ORDER BY user_id DESC"
        );
        return $stmt->fetchAll();
    }

    public function create(string $username, string $email, string $password, string $role = 'customer'): int
    {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $this->db->prepare(
            'INSERT INTO users (username, email, password_hash, role)
             VALUES (:username, :email, :password_hash, :role)'
        );
        $stmt->execute([
            'username'      => $username,
            'email'         => $email,
            'password_hash' => $hash,
            'role'          => $role,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, string $username, string $email, string $role): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE users SET username = :username, email = :email, role = :role WHERE user_id = :id'
        );
        $stmt->execute([
            'id'       => $id,
            'username' => $username,
            'email'    => $email,
            'role'     => $role,
        ]);
        return $stmt->rowCount() >= 0;
    }

    public function updateProfile(int $userId, string $username, string $email, ?string $avatarPath = null): bool
    {
        if ($avatarPath !== null) {
            $stmt = $this->db->prepare(
                'UPDATE users
                 SET username = :username, email = :email, avatar = :avatar
                 WHERE user_id = :id'
            );
            return $stmt->execute([
                'username' => $username,
                'email'    => $email,
                'avatar'   => $avatarPath,
                'id'       => $userId,
            ]);
        }

        $stmt = $this->db->prepare(
            'UPDATE users
             SET username = :username, email = :email
             WHERE user_id = :id'
        );
        return $stmt->execute([
            'username' => $username,
            'email'    => $email,
            'id'       => $userId,
        ]);
    }

    public function updatePassword(int $userId, string $newPassword): bool
    {
        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = $this->db->prepare(
            'UPDATE users SET password_hash = :hash WHERE user_id = :id'
        );
        return $stmt->execute([
            'hash' => $hash,
            'id'   => $userId,
        ]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM users WHERE user_id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() > 0;
    }

    public function deleteAllCustomers(): int
    {
        $stmt = $this->db->prepare("DELETE FROM users WHERE role = 'customer'");
        $stmt->execute();
        return $stmt->rowCount();
    }
}