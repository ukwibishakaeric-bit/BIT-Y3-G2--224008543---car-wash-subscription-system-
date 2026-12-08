<?php
declare(strict_types=1);

class Plan
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function all(?float $minPrice = null, ?float $maxPrice = null): array
    {
        $sql = 'SELECT p.*,
                       (SELECT COUNT(*) FROM subscriptions s WHERE s.plan_id = p.plan_id) AS sub_count
                FROM plans p
                WHERE 1=1';
        $params = [];

        if ($minPrice !== null) {
            $sql .= ' AND p.price >= :min_price';
            $params['min_price'] = $minPrice;
        }
        if ($maxPrice !== null) {
            $sql .= ' AND p.price <= :max_price';
            $params['max_price'] = $maxPrice;
        }

        $sql .= ' ORDER BY p.price ASC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM plans WHERE plan_id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(string $name, float $price, int $washesPerMonth): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO plans (name, price, washes_per_month) VALUES (:name, :price, :washes)'
        );
        $stmt->execute([
            'name'   => $name,
            'price'  => $price,
            'washes' => $washesPerMonth,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, string $name, float $price, int $washesPerMonth): bool
    {
        // Note: Updates plan price for future subscribers without altering existing subscribed_price
        $stmt = $this->db->prepare(
            'UPDATE plans
             SET name = :name, price = :price, washes_per_month = :washes
             WHERE plan_id = :id'
        );
        $stmt->execute([
            'id'     => $id,
            'name'   => $name,
            'price'  => $price,
            'washes' => $washesPerMonth,
        ]);
        return $stmt->rowCount() >= 0;
    }

    public function delete(int $id): bool
    {
        $check = $this->db->prepare('SELECT COUNT(*) AS cnt FROM subscriptions WHERE plan_id = :id');
        $check->execute(['id' => $id]);
        if ((int) $check->fetch()['cnt'] > 0) {
            return false;
        }

        $stmt = $this->db->prepare('DELETE FROM plans WHERE plan_id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() > 0;
    }
}