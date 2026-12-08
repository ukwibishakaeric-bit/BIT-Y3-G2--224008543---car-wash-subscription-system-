<?php
declare(strict_types=1);

class PlanController
{
    private Plan $planModel;

    public function __construct(PDO $pdo)
    {
        $this->planModel = new Plan($pdo);
    }

    public function index(): void
    {
        $errors = [];
        $editPlan = null;

        if (Auth::isAdmin() && !empty($_GET['edit'])) {
            $editPlan = $this->planModel->find((int) $_GET['edit']);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Auth::isAdmin()) {
                http_response_code(403);
                exit('Only admins can manage plans.');
            }
            if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
                http_response_code(403);
                exit('Invalid CSRF token.');
            }

            $action = $_POST['action'] ?? '';
            if ($action === 'create' || $action === 'update') {
                $name   = trim($_POST['name'] ?? '');
                $price  = (float) ($_POST['price'] ?? 0);
                $washes = (int) ($_POST['washes_per_month'] ?? 0);

                if (strlen($name) < 3) {
                    $errors[] = 'Plan name must be at least 3 characters.';
                }
                if ($price <= 0) {
                    $errors[] = 'Price must be greater than 0.';
                }
                if ($washes <= 0) {
                    $errors[] = 'Washes per month must be at least 1.';
                }

                if (empty($errors)) {
                    try {
                        if ($action === 'create') {
                            $this->planModel->create($name, $price, $washes);
                            Flash::set('success', 'New car wash plan added.');
                        } else {
                            $id = (int) ($_POST['plan_id'] ?? 0);
                            $this->planModel->update($id, $name, $price, $washes);
                            Flash::set('success', 'Plan updated successfully.');
                        }
                        header('Location: index.php?route=plans');
                        exit;
                    } catch (PDOException $e) {
                        $errors[] = 'A plan with that name already exists.';
                    }
                }
            } elseif ($action === 'delete') {
                $id = (int) ($_POST['plan_id'] ?? 0);
                try {
                    $this->planModel->delete($id);
                    Flash::set('success', 'Plan deleted.');
                } catch (PDOException $e) {
                    // Triggered by ON DELETE RESTRICT when subscriptions reference this plan
                    Flash::set('error', 'Cannot delete this plan because customers are subscribed to it (ON DELETE RESTRICT).');
                }
                header('Location: index.php?route=plans');
                exit;
            }
        }

        $plans = $this->planModel->all();
        require __DIR__ . '/../Views/layout/header.php';
        require __DIR__ . '/../Views/plans/index.php';
        require __DIR__ . '/../Views/layout/footer.php';
    }
}