<?php
declare(strict_types=1);

class Subscription
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Igenzura niba iyi plate_no ifite subscription ikora (pending cyangwa confirmed)
     * itararangira (end_date >= today AND remaining_washes > 0).
     * Isubiza amakuru y'iyo subscription niba ihari, cyangwa null niba imodoka yemerewe gufatirwa indi.
     */
    public function getOngoingSubscriptionByPlate(string $plateNo, string $referenceDate = ''): ?array
    {
        $today = $referenceDate !== '' ? $referenceDate : date('Y-m-d');
        $stmt = $this->db->prepare(
            "SELECT s.subscription_id, s.status, s.remaining_washes, s.end_date,
                    v.plate_no, p.name AS plan_name
             FROM subscriptions s
             INNER JOIN vehicles v ON s.vehicle_id = v.vehicle_id
             INNER JOIN plans p ON s.plan_id = p.plan_id
             WHERE v.plate_no = :plate_no
               AND s.status IN ('pending', 'confirmed')
               AND s.end_date >= :today
               AND s.remaining_washes > 0
             ORDER BY s.subscription_id DESC
             LIMIT 1"
        );
        $stmt->execute([
            'plate_no' => strtoupper(trim($plateNo)),
            'today'    => $today,
        ]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function hasActiveOrPendingForVehicle(int $vehicleId, string $referenceDate = ''): bool
    {
        $today = $referenceDate !== '' ? $referenceDate : date('Y-m-d');
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) AS cnt
             FROM subscriptions
             WHERE vehicle_id = :vehicle_id
               AND status IN ('pending', 'confirmed')
               AND end_date >= :today
               AND remaining_washes > 0"
        );
        $stmt->execute([
            'vehicle_id' => $vehicleId,
            'today'      => $today,
        ]);
        return (int) $stmt->fetch()['cnt'] > 0;
    }

    public function allWithDetails(?int $userId = null): array
    {
        $sql = 'SELECT s.*,
                       u.username,
                       v.plate_no, v.model, v.image_path,
                       p.name AS plan_name, p.price AS current_plan_price, p.washes_per_month
                FROM subscriptions s
                INNER JOIN users u ON s.user_id = u.user_id
                INNER JOIN vehicles v ON s.vehicle_id = v.vehicle_id
                INNER JOIN plans p ON s.plan_id = p.plan_id
                WHERE 1=1';
        $params = [];

        if ($userId !== null) {
            $sql .= ' AND s.user_id = :user_id';
            $params['user_id'] = $userId;
        }

        $sql .= ' ORDER BY s.subscription_id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findWithDetails(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT s.*,
                    u.username,
                    v.plate_no, v.model, v.image_path,
                    p.name AS plan_name, p.price AS current_plan_price, p.washes_per_month
             FROM subscriptions s
             INNER JOIN users u ON s.user_id = u.user_id
             INNER JOIN vehicles v ON s.vehicle_id = v.vehicle_id
             INNER JOIN plans p ON s.plan_id = p.plan_id
             WHERE s.subscription_id = :id'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(
        int $userId,
        int $vehicleId,
        int $planId,
        string $email,
        string $phone,
        string $address,
        float $subscribedPrice,
        int $initialWashes,
        string $startDate,
        string $endDate
    ): int {
        $stmt = $this->db->prepare(
            "INSERT INTO subscriptions
             (user_id, vehicle_id, plan_id, customer_email, customer_phone, customer_address, subscribed_price, remaining_washes, start_date, end_date, status)
             VALUES
             (:user_id, :vehicle_id, :plan_id, :email, :phone, :address, :subscribed_price, :remaining_washes, :start_date, :end_date, 'pending')"
        );
        $stmt->execute([
            'user_id'          => $userId,
            'vehicle_id'       => $vehicleId,
            'plan_id'          => $planId,
            'email'            => $email,
            'phone'            => $phone,
            'address'          => $address,
            'subscribed_price' => $subscribedPrice,
            'remaining_washes' => $initialWashes,
            'start_date'       => $startDate,
            'end_date'         => $endDate,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function decideByAdmin(int $id, string $decision, string $note = ''): bool
    {
        if (!in_array($decision, ['confirmed', 'rejected'], true)) {
            return false;
        }
        $stmt = $this->db->prepare(
            'UPDATE subscriptions
             SET status = :status, admin_note = :note
             WHERE subscription_id = :id'
        );
        $stmt->execute([
            'id'     => $id,
            'status' => $decision,
            'note'   => $note !== '' ? $note : null,
        ]);
        return $stmt->rowCount() >= 0;
    }

    public function consumeOneWash(int $id): ?array
    {
        $sub = $this->findWithDetails($id);
        if (!$sub || $sub['status'] !== 'confirmed') {
            return null;
        }

        $currentWashes = (int) $sub['remaining_washes'];
        if ($currentWashes <= 0) {
            $this->updateStatus($id, 'expired');
            return $this->findWithDetails($id);
        }

        $newWashes = $currentWashes - 1;
        $newStatus = ($newWashes === 0) ? 'expired' : 'confirmed';

        $stmt = $this->db->prepare(
            'UPDATE subscriptions
             SET remaining_washes = :washes, status = :status
             WHERE subscription_id = :id'
        );
        $stmt->execute([
            'id'     => $id,
            'washes' => $newWashes,
            'status' => $newStatus,
        ]);

        return $this->findWithDetails($id);
    }

    public function updateStatus(int $id, string $status, ?string $startDate = null, ?string $endDate = null, ?int $resetWashes = null): bool
    {
        if ($startDate !== null && $endDate !== null && $resetWashes !== null) {
            $stmt = $this->db->prepare(
                'UPDATE subscriptions
                 SET status = :status, start_date = :start_date, end_date = :end_date, remaining_washes = :washes, admin_note = NULL
                 WHERE subscription_id = :id'
            );
            $stmt->execute([
                'id'         => $id,
                'status'     => $status,
                'start_date' => $startDate,
                'end_date'   => $endDate,
                'washes'     => $resetWashes,
            ]);
        } else {
            $stmt = $this->db->prepare('UPDATE subscriptions SET status = :status WHERE subscription_id = :id');
            $stmt->execute(['id' => $id, 'status' => $status]);
        }
        return $stmt->rowCount() >= 0;
    }

    public function applyDiscount(int $id, float $discountedPrice, string $reason): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE subscriptions
             SET subscribed_price = :price, discount_reason = :reason
             WHERE subscription_id = :id'
        );
        $stmt->execute([
            'id'     => $id,
            'price'  => $discountedPrice,
            'reason' => $reason,
        ]);
        return $stmt->rowCount() >= 0;
    }

    public function deleteExpiredOne(int $id): bool
    {
        $stmt = $this->db->prepare(
            "DELETE FROM subscriptions WHERE subscription_id = :id AND status = 'expired'"
        );
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() > 0;
    }

    public function deleteAllExpired(): int
    {
        $stmt = $this->db->prepare("DELETE FROM subscriptions WHERE status = 'expired'");
        $stmt->execute();
        return $stmt->rowCount();
    }
}