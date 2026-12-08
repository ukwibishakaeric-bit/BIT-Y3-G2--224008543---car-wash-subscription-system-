<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../src/Support/Csrf.php';
require_once __DIR__ . '/../src/Support/Auth.php';
require_once __DIR__ . '/../src/Support/Flash.php';
require_once __DIR__ . '/../src/Support/Media.php';

require_once __DIR__ . '/../src/Models/User.php';
require_once __DIR__ . '/../src/Models/Vehicle.php';
require_once __DIR__ . '/../src/Models/Plan.php';
require_once __DIR__ . '/../src/Models/Subscription.php';

require_once __DIR__ . '/../src/Controllers/AuthController.php';
require_once __DIR__ . '/../src/Controllers/DashboardController.php';
require_once __DIR__ . '/../src/Controllers/ProfileController.php';

Auth::startSession();
$pdo = getDbConnection();

// Live Search JSON API for Plans (if logged in)
if (($_GET['route'] ?? '') === 'api-plans') {
    header('Content-Type: application/json; charset=utf-8');
    if (!Auth::check()) {
        http_response_code(401);
        echo json_encode(['error' => 'Unauthorized']);
        exit;
    }
    $minRaw = trim($_GET['min_price'] ?? '');
    $maxRaw = trim($_GET['max_price'] ?? '');

    $minPrice = ($minRaw !== '' && is_numeric($minRaw)) ? (float) $minRaw : null;
    $maxPrice = ($maxRaw !== '' && is_numeric($maxRaw)) ? (float) $maxRaw : null;

    $planModel = new Plan($pdo);
    $plans = $planModel->all($minPrice, $maxPrice);
    echo json_encode(['data' => $plans, 'count' => count($plans)]);
    exit;
}

// Default route loads the attractive public Homepage first
$route = $_GET['route'] ?? 'home';

// Public routes accessible before Login / Register
$publicRoutes = ['home', 'login', 'register'];

if (!Auth::check() && !in_array($route, $publicRoutes, true)) {
    header('Location: index.php?route=login');
    exit;
}

switch ($route) {
    case 'home':
        $plans = (new Plan($pdo))->all();
        require __DIR__ . '/../src/Views/layout/header.php';
        require __DIR__ . '/../src/Views/home/index.php';
        require __DIR__ . '/../src/Views/layout/footer.php';
        break;
    case 'login':
        (new AuthController($pdo))->login();
        break;
    case 'register':
        (new AuthController($pdo))->register();
        break;
    case 'logout':
        (new AuthController($pdo))->logout();
        break;
    case 'admin-dashboard':
        (new DashboardController($pdo))->admin();
        break;
    case 'customer-dashboard':
        (new DashboardController($pdo))->customer();
        break;
        case 'profile':
        (new ProfileController($pdo))->show();
        break;
    default:
        header('Location: index.php?route=home');
        exit;
}