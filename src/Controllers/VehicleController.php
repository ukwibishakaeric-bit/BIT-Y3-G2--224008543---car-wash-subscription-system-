<?php
declare(strict_types=1);

class VehicleController
{
    private Vehicle $vehicleModel;

    public function __construct(PDO $pdo)
    {
        $this->vehicleModel = new Vehicle($pdo);
    }

    public function index(): void
    {
        Auth::requireLogin();
        $user = Auth::user();
        $filterUser = Auth::isAdmin() ? null : (int) $user['user_id'];

        $errors = [];
        $editVehicle = null;

        if (!empty($_GET['edit'])) {
            $candidate = $this->vehicleModel->find((int) $_GET['edit']);
            if ($candidate && (Auth::isAdmin() || (int) $candidate['user_id'] === (int) $user['user_id'])) {
                $editVehicle = $candidate;
            }
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
                http_response_code(403);
                exit('Invalid CSRF token.');
            }

            $action  = $_POST['action'] ?? '';
            $plateNo = strtoupper(trim($_POST['plate_no'] ?? ''));
            $model   = trim($_POST['model'] ?? '');

            if ($action === 'create' || $action === 'update') {
                if (!preg_match('/^[A-Z0-9-]{4,15}$/', $plateNo)) {
                    $errors[] = 'Plate number must be 4–15 alphanumeric characters (e.g., RAE412B).';
                }
                if (strlen($model) < 2) {
                    $errors[] = 'Vehicle model is required.';
                }

                if (empty($errors)) {
                    try {
                        if ($action === 'create') {
                            $this->vehicleModel->create((int) $user['user_id'], $plateNo, $model);
                            Flash::set('success', 'Vehicle registered successfully.');
                        } else {
                            $id = (int) ($_POST['vehicle_id'] ?? 0);
                            $existing = $this->vehicleModel->find($id);
                            if ($existing && (Auth::isAdmin() || (int) $existing['user_id'] === (int) $user['user_id'])) {
                                $this->vehicleModel->update($id, $plateNo, $model);
                                Flash::set('success', 'Vehicle updated successfully.');
                            }
                        }
                        header('Location: index.php?route=vehicles');
                        exit;
                    } catch (PDOException $e) {
                        $errors[] = 'That plate number already exists in the system.';
                    }
                }
            } elseif ($action === 'delete') {
                $id = (int) ($_POST['vehicle_id'] ?? 0);
                $existing = $this->vehicleModel->find($id);
                if ($existing && (Auth::isAdmin() || (int) $existing['user_id'] === (int) $user['user_id'])) {
                    $this->vehicleModel->delete($id);
                    Flash::set('success', 'Vehicle removed.');
                }
                header('Location: index.php?route=vehicles');
                exit;
            }
        }

        $vehicles = $this->vehicleModel->allWithOwner('', $filterUser);
        require __DIR__ . '/../Views/layout/header.php';
        require __DIR__ . '/../Views/vehicles/index.php';
        require __DIR__ . '/../Views/layout/footer.php';
    }
}