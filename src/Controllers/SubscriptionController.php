<?php
declare(strict_types=1);

class SubscriptionController
{
    private Subscription $subModel;
    private Plan $planModel;

    public function __construct(PDO $pdo)
    {
        $this->subModel  = new Subscription($pdo);
        $this->planModel = new Plan($pdo);
    }

    public function index(): void
    {
        Auth::requireLogin();
        $user = Auth::user();
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
                http_response_code(403);
                exit('Invalid CSRF token.');
            }

            $action = $_POST['action'] ?? '';
            if ($action === 'subscribe') {
                $planId    = (int) ($_POST['plan_id'] ?? 0);
                $startDate = trim($_POST['start_date'] ?? date('Y-m-d'));
                $plan      = $this->planModel->find($planId);

                if (!$plan) {
                    $errors[] = 'Please select a valid subscription plan.';
                }
                if ($startDate === '') {
                    $errors[] = 'Start date is required.';
                }

                if (empty($errors)) {
                    $endDate = date('Y-m-d', strtotime($startDate . ' +30 days'));
                    $this->subModel->create((int) $user['user_id'], $planId, $startDate, $endDate, 'active');
                    Flash::set('success', 'Subscribed to ' . $plan['name'] . ' until ' . $endDate . '!');
                    header('Location: index.php?route=subscriptions');
                    exit;
                }
            } elseif ($action === 'cancel') {
                $subId = (int) ($_POST['subscription_id'] ?? 0);
                $this->subModel->updateStatus($subId, 'cancelled');
                Flash::set('success', 'Subscription cancelled.');
                header('Location: index.php?route=subscriptions');
                exit;
            }
        }

        $plans = $this->planModel->all();
        $filterUser = Auth::isAdmin() ? null : (int) $user['user_id'];
        $subscriptions = $this->subModel->allWithDetails($filterUser);

        require __DIR__ . '/../Views/layout/header.php';
        require __DIR__ . '/../Views/subscriptions/index.php';
        require __DIR__ . '/../Views/layout/footer.php';
    }
}