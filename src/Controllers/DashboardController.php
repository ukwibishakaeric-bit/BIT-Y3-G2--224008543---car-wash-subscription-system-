<?php
declare(strict_types=1);

class DashboardController
{
    private PDO $pdo;
    private User $userModel;
    private Vehicle $vehicleModel;
    private Plan $planModel;
    private Subscription $subModel;

    public function __construct(PDO $pdo)
    {
        $this->pdo          = $pdo;
        $this->userModel    = new User($pdo);
        $this->vehicleModel = new Vehicle($pdo);
        $this->planModel    = new Plan($pdo);
        $this->subModel     = new Subscription($pdo);
    }

    private function uploadVehicleImage(string $fallback = 'images/car-sedan.jpg'): string
    {
        if (empty($_FILES['vehicle_image']['name']) || ($_FILES['vehicle_image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return $fallback;
        }

        $allowedExt = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
        $ext = strtolower(pathinfo($_FILES['vehicle_image']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowedExt, true)) {
            return $fallback;
        }

        $uploadDir = __DIR__ . '/../../public/uploads/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }

        $fileName = 'car_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        if (move_uploaded_file($_FILES['vehicle_image']['tmp_name'], $uploadDir . $fileName)) {
            return 'uploads/' . $fileName;
        }

        return $fallback;
    }

    public function customer(): void
    {
        Auth::requireLogin();
        $sessionUser = Auth::user();
        $userId = (int) ($sessionUser['user_id'] ?? 0);

        $dbUser = $this->userModel->findById($userId);
        if (!$dbUser) {
            $_SESSION = [];
            session_destroy();
            session_start();
            Flash::set('error', 'Session expired. Please log in again.');
            header('Location: index.php?route=login');
            exit;
        }

        $errors = [];
        $subscribePlanId = (int) ($_GET['subscribe_plan'] ?? $_POST['plan_id'] ?? 0);
        $selectedPlan    = $subscribePlanId > 0 ? $this->planModel->find($subscribePlanId) : null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
                http_response_code(403);
                exit('Invalid CSRF token.');
            }

            $action = $_POST['action'] ?? '';

            if ($action === 'subscribe') {
                $planId    = (int) ($_POST['plan_id'] ?? 0);
                $plateNo   = strtoupper(trim($_POST['plate_no'] ?? ''));
                $model     = trim($_POST['model'] ?? '');
                $email     = trim($_POST['customer_email'] ?? '');
                $phone     = trim($_POST['customer_phone'] ?? '');
                $address   = trim($_POST['customer_address'] ?? '');
                $startDate = trim($_POST['start_date'] ?? date('Y-m-d'));

                $plan = $this->planModel->find($planId);
                if (!$plan) {
                    $errors[] = 'Selected company plan does not exist.';
                }
                if (strlen($plateNo) < 4) {
                    $errors[] = 'Valid car plate number is required (e.g., RAE412B).';
                }
                if (strlen($model) < 2) {
                    $errors[] = 'Car model is required.';
                }
                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $errors[] = 'Valid email address is required.';
                }
                if (strlen($phone) < 8) {
                    $errors[] = 'Valid telephone number is required.';
                }
                if (strlen($address) < 3) {
                    $errors[] = 'Address is required.';
                }
                if (empty($_FILES['vehicle_image']['name'])) {
                    $errors[] = 'Please upload your car photo.';
                }

                if (empty($errors)) {
                    $existingVehicle = $this->vehicleModel->findByPlate($plateNo);
                    $ongoingSub      = $this->subModel->getOngoingSubscriptionByPlate($plateNo, $startDate);

                    if ($existingVehicle && (int) $existingVehicle['user_id'] !== $userId) {
                        $errors[] = "Plate number {$plateNo} belongs to another customer account. Enter your own vehicle plate number.";
                    } elseif ($ongoingSub !== null) {
                        $stLabel = strtoupper($ongoingSub['status']);
                        $errors[] = "Vehicle {$plateNo} already has an ongoing subscription (#{$ongoingSub['subscription_id']} - {$ongoingSub['plan_name']}, Status: {$stLabel}, {$ongoingSub['remaining_washes']} washes remaining until {$ongoingSub['end_date']}). You cannot subscribe this plate number again until its current subscription expires, or choose a different car plate number.";
                    } else {
                        $imgPath       = $this->uploadVehicleImage('images/car-sedan.jpg');
                        $vehicleId     = $this->vehicleModel->createOrUpdateByCustomer($userId, $plateNo, $model, $imgPath);
                        $endDate       = date('Y-m-d', strtotime($startDate . ' +30 days'));
                        $lockedPrice   = (float) $plan['price'];
                        $initialWashes = (int) $plan['washes_per_month'];

                        $this->subModel->create(
                            $userId,
                            $vehicleId,
                            $planId,
                            $email,
                            $phone,
                            $address,
                            $lockedPrice,
                            $initialWashes,
                            $startDate,
                            $endDate
                        );

                        Flash::set('success', "Subscription submitted for {$plateNo} ({$plan['name']}). Status is PENDING until Company Admin confirms it.");
                        header('Location: index.php?route=customer-dashboard');
                        exit;
                    }
                }
            } elseif ($action === 'use_wash') {
                $subId = (int) ($_POST['subscription_id'] ?? 0);
                $sub   = $this->subModel->findWithDetails($subId);
                if ($sub && (int) $sub['user_id'] === $userId && $sub['status'] === 'confirmed') {
                    $updated = $this->subModel->consumeOneWash($subId);
                    if ($updated && $updated['status'] === 'expired') {
                        Flash::set('success', "Wash recorded for {$sub['plate_no']}. All washes are finished (0 remaining), so this subscription is now EXPIRED!");
                    } elseif ($updated) {
                        Flash::set('success', "1 wash used for {$sub['plate_no']}. Remaining washes: {$updated['remaining_washes']} / {$updated['washes_per_month']}.");
                    }
                }
                header('Location: index.php?route=customer-dashboard');
                exit;
            } elseif ($action === 'cancel') {
                $subId = (int) ($_POST['subscription_id'] ?? 0);
                $sub   = $this->subModel->findWithDetails($subId);
                if ($sub && (int) $sub['user_id'] === $userId && in_array($sub['status'], ['pending', 'confirmed'], true)) {
                    $this->subModel->updateStatus($subId, 'cancelled');
                    Flash::set('success', "Subscription #{$subId} cancelled. Vehicle {$sub['plate_no']} is now free for a new subscription.");
                }
                header('Location: index.php?route=customer-dashboard');
                exit;
            } elseif ($action === 'activate') {
                $subId = (int) ($_POST['subscription_id'] ?? 0);
                $sub   = $this->subModel->findWithDetails($subId);
                if ($sub && (int) $sub['user_id'] === $userId) {
                    if ($this->subModel->hasActiveOrPendingForVehicle((int) $sub['vehicle_id'])) {
                        Flash::set('error', "Vehicle {$sub['plate_no']} already has an ongoing subscription. Wait until it expires or use another car.");
                    } else {
                        $newStart    = date('Y-m-d');
                        $newEnd      = date('Y-m-d', strtotime($newStart . ' +30 days'));
                        $resetWashes = (int) $sub['washes_per_month'];
                        $this->subModel->updateStatus($subId, 'pending', $newStart, $newEnd, $resetWashes);
                        Flash::set('success', "Subscription #{$subId} re-submitted ({$resetWashes} washes) and is PENDING Admin confirmation.");
                    }
                }
                header('Location: index.php?route=customer-dashboard');
                exit;
            }
        }

        $plans           = $this->planModel->all();
        $mySubscriptions = $this->subModel->allWithDetails($userId);

        require __DIR__ . '/../Views/layout/header.php';
        require __DIR__ . '/../Views/dashboard/customer.php';
        require __DIR__ . '/../Views/layout/footer.php';
    }

    public function admin(): void
    {
        Auth::requireLogin();
        if (!Auth::isAdmin()) {
            http_response_code(403);
            exit('Access denied: Company Admin only.');
        }

        $sessionUser = Auth::user();
        $adminId = (int) ($sessionUser['user_id'] ?? 0);
        $dbUser  = $this->userModel->findById($adminId);

        $errors   = [];
        $editPlan = !empty($_GET['edit_plan']) ? $this->planModel->find((int) $_GET['edit_plan']) : null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
                http_response_code(403);
                exit('Invalid CSRF token.');
            }

            $action = $_POST['action'] ?? '';

            if ($action === 'create_plan' || $action === 'update_plan') {
                $name   = trim($_POST['name'] ?? '');
                $price  = (float) ($_POST['price'] ?? 0);
                $washes = (int) ($_POST['washes_per_month'] ?? 0);

                if (strlen($name) < 2 || $price <= 0 || $washes <= 0) {
                    $errors[] = 'Enter valid plan name, positive price, and washes per month.';
                } else {
                    try {
                        if ($action === 'create_plan') {
                            $this->planModel->create($name, $price, $washes);
                            Flash::set('success', 'New company plan created.');
                        } else {
                            $planId = (int) ($_POST['plan_id'] ?? 0);
                            $this->planModel->update($planId, $name, $price, $washes);
                            Flash::set('success', 'Plan updated across the site. Existing subscriptions keep their subscribed price.');
                        }
                        header('Location: index.php?route=admin-dashboard');
                        exit;
                    } catch (PDOException $e) {
                        $errors[] = 'Plan name must be unique.';
                    }
                }
            } elseif ($action === 'delete_plan') {
                $planId = (int) ($_POST['plan_id'] ?? 0);
                if ($this->planModel->delete($planId)) {
                    Flash::set('success', 'Plan deleted.');
                } else {
                    Flash::set('error', 'Cannot delete this plan because customers have subscribed to it.');
                }
                header('Location: index.php?route=admin-dashboard');
                exit;
            } elseif ($action === 'delete_expired_one') {
                $subId = (int) ($_POST['subscription_id'] ?? 0);
                if ($this->subModel->deleteExpiredOne($subId)) {
                    Flash::set('success', "Expired subscription #{$subId} deleted.");
                } else {
                    Flash::set('error', "Subscription #{$subId} could not be deleted because it is not expired.");
                }
                header('Location: index.php?route=admin-dashboard');
                exit;
            } elseif ($action === 'delete_all_expired') {
                $deletedCount = $this->subModel->deleteAllExpired();
                Flash::set('success', "Deleted {$deletedCount} expired subscription(s).");
                header('Location: index.php?route=admin-dashboard');
                exit;
            } elseif ($action === 'confirm_subscription' || $action === 'reject_subscription') {
                $subId    = (int) ($_POST['subscription_id'] ?? 0);
                $note     = trim($_POST['admin_note'] ?? '');
                $decision = ($action === 'confirm_subscription') ? 'confirmed' : 'rejected';

                if ($this->subModel->decideByAdmin($subId, $decision, $note)) {
                    Flash::set(
                        'success',
                        "Subscription #{$subId} has been marked as " . strtoupper($decision) . ". Customer will see this update on login."
                    );
                }
                header('Location: index.php?route=admin-dashboard');
                exit;
            } elseif ($action === 'record_wash_admin') {
                $subId   = (int) ($_POST['subscription_id'] ?? 0);
                $updated = $this->subModel->consumeOneWash($subId);
                if ($updated && $updated['status'] === 'expired') {
                    Flash::set('success', "Wash recorded for Subscription #{$subId}. Remaining washes reached 0 — subscription is now EXPIRED!");
                } elseif ($updated) {
                    Flash::set('success', "Wash recorded for Subscription #{$subId}. Remaining washes: {$updated['remaining_washes']}.");
                }
                header('Location: index.php?route=admin-dashboard');
                exit;
            } elseif ($action === 'apply_discount') {
                $subId     = (int) ($_POST['subscription_id'] ?? 0);
                $newPrice  = (float) ($_POST['discounted_price'] ?? 0);
                $reason    = trim($_POST['discount_reason'] ?? '');
                $sub       = $this->subModel->findWithDetails($subId);
                $planPrice = $sub ? (float) $sub['current_plan_price'] : 0.0;

                if (!$sub) {
                    $errors[] = 'Subscription not found.';
                } elseif ($newPrice <= 0 || $newPrice >= $planPrice) {
                    $errors[] = 'Discounted price must be greater than 0 and strictly lower than the plan price (' . number_format($planPrice, 0) . ' RWF).';
                } elseif (strlen($reason) < 3) {
                    $errors[] = 'Please provide the customer discount reason.';
                } else {
                    $this->subModel->applyDiscount($subId, $newPrice, $reason);
                    $savedAmount = $planPrice - $newPrice;
                    Flash::set('success', "Discount of " . number_format($savedAmount, 0) . " RWF applied to Subscription #{$subId}. Final price is now " . number_format($newPrice, 0) . " RWF.");
                    header('Location: index.php?route=admin-dashboard');
                    exit;
                }
            }
        }

        $plans         = $this->planModel->all();
        $vehicles      = $this->vehicleModel->allWithOwner();
        $subscriptions = $this->subModel->allWithDetails();

        require __DIR__ . '/../Views/layout/header.php';
        require __DIR__ . '/../Views/dashboard/admin.php';
        require __DIR__ . '/../Views/layout/footer.php';
    }
}