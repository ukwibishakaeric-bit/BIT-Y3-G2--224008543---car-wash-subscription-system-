<?php
declare(strict_types=1);

class Vehicle
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function findByPlate(string $plateNo): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM vehicles WHERE plate_no = :plate_no LIMIT 1');
        $stmt->execute(['plate_no' => strtoupper($plateNo)]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function allWithOwner(): array
    {
        $stmt = $this->db->query(
            'SELECT v.*, u.username, u.email AS account_email
             FROM vehicles v
             INNER JOIN users u ON v.user_id = u.user_id
             ORDER BY v.vehicle_id DESC'
        );
        return $stmt->fetchAll();
    }

    public function createOrUpdateByCustomer(int $userId, string $plateNo, string $model, string $imagePath): int
    {
        $plate = strtoupper(trim($plateNo));
        $existing = $this->findByPlate($plate);

        if ($existing) {
            $stmt = $this->db->prepare(
                'UPDATE vehicles SET model = :model, image_path = :image_path WHERE vehicle_id = :id'
            );
            $stmt->execute([
                'id'         => (int) $existing['vehicle_id'],
                'model'      => $model,
                'image_path' => $imagePath,
            ]);
            return (int) $existing['vehicle_id'];
        }

        $stmt = $this->db->prepare(
            'INSERT INTO vehicles (user_id, plate_no, model, image_path)
             VALUES (:user_id, :plate_no, :model, :image_path)'
        );
        $stmt->execute([
            'user_id'    => $userId,
            'plate_no'   => $plate,
            'model'      => $model,
            'image_path' => $imagePath,
        ]);
        return (int) $this->db->lastInsertId();
    }
}