<?php
declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\BillingController;
use App\Controllers\CronController;
use App\Controllers\DashboardController;
use App\Controllers\HomeController;
use App\Controllers\NewsController;
use App\Controllers\ProfileController;
use App\Controllers\SettingsController;

$router = new \App\Router();

$router->get('', [HomeController::class, 'index']);

$router->get('login', [AuthController::class, 'loginForm']);
$router->post('login', [AuthController::class, 'login']);
$router->get('register', [AuthController::class, 'registerForm']);
$router->post('register', [AuthController::class, 'register']);
$router->post('logout', [AuthController::class, 'logout']);

$router->get('dashboard', [DashboardController::class, 'index']);

$router->get('profiles', [ProfileController::class, 'index']);
$router->get('profiles/new', [ProfileController::class, 'create']);
$router->post('profiles/create', [ProfileController::class, 'store']);
$router->get('profiles/show', [ProfileController::class, 'show']);
$router->get('profiles/edit', [ProfileController::class, 'edit']);
$router->post('profiles/update', [ProfileController::class, 'update']);
$router->post('profiles/delete', [ProfileController::class, 'destroy']);
$router->post('profiles/run', [ProfileController::class, 'run']);

$router->get('runs/download', [ProfileController::class, 'downloadRun']);
$router->post('runs/delete', [ProfileController::class, 'deleteRun']);

$router->get('news', [NewsController::class, 'index']);
$router->post('news/fetch', [NewsController::class, 'fetch']);

$router->get('settings', [SettingsController::class, 'index']);
$router->post('settings/ai', [SettingsController::class, 'saveAi']);
$router->post('settings/ai/test', [SettingsController::class, 'testAi']);
$router->post('settings/models/refresh', [SettingsController::class, 'refreshModels']);
$router->post('settings/default-model', [SettingsController::class, 'setDefaultModel']);
$router->post('settings/presets/create', [SettingsController::class, 'createPreset']);
$router->post('settings/presets/update', [SettingsController::class, 'updatePreset']);
$router->post('settings/presets/duplicate', [SettingsController::class, 'duplicatePreset']);
$router->post('settings/feeds/create', [SettingsController::class, 'createFeed']);
$router->post('settings/feeds/update', [SettingsController::class, 'updateFeed']);
$router->post('settings/feeds/fetch', [SettingsController::class, 'fetchFeeds']);
$router->post('settings/account', [SettingsController::class, 'updateAccount']);
$router->post('settings/password', [SettingsController::class, 'updatePassword']);

$router->get('billing', [BillingController::class, 'index']);
$router->post('billing/checkout', [BillingController::class, 'checkout']);
$router->post('billing/portal', [BillingController::class, 'portal']);
$router->post('stripe/webhook', [BillingController::class, 'webhook']);

$router->get('cron', [CronController::class, 'run']);

return $router;
