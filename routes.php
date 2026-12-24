<?php
declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\IclockController;
use App\Controllers\DashboardController;
use App\Controllers\EmployeeController;
use App\Controllers\DeviceController;
use App\Controllers\AttendanceController;
use App\Controllers\ReportController;
use App\Controllers\SettingsController;
use App\Controllers\UserController;
use App\Controllers\ProfileController;
use App\Controllers\Admin\AdminDashboardController;
use App\Controllers\Admin\CompanyController;
use App\Controllers\Admin\AdminDeviceController;
use App\Controllers\Admin\PlanController;
use App\Controllers\Admin\BillingController;
use App\Core\Router;

return static function (Router $r): void {
    // ── Relojes ZKTeco (ADMS / PUSH): sin sesión ─────────────────────
    $r->get('/iclock/cdata',      [IclockController::class, 'cdataGet']);
    $r->post('/iclock/cdata',     [IclockController::class, 'cdataPost']);
    $r->get('/iclock/getrequest', [IclockController::class, 'getrequest']);
    $r->post('/iclock/devicecmd', [IclockController::class, 'devicecmd']);
    $r->get('/iclock/{any}',      [IclockController::class, 'other']);
    $r->post('/iclock/{any}',     [IclockController::class, 'other']);

    // ── Acceso ───────────────────────────────────────────────────────
    $r->get('/',        [AuthController::class, 'home']);
    $r->get('/login',   [AuthController::class, 'showLogin']);
    $r->post('/login',  [AuthController::class, 'login']);
    $r->post('/logout', [AuthController::class, 'logout']);

    // ── Plataforma (superadmin) ──────────────────────────────────────
    $r->get('/admin',                              [AdminDashboardController::class, 'index']);
    $r->get('/admin/companies',                    [CompanyController::class, 'index']);
    $r->get('/admin/companies/new',                [CompanyController::class, 'create']);
    $r->post('/admin/companies',                   [CompanyController::class, 'store']);
    $r->get('/admin/companies/{id}',               [CompanyController::class, 'show']);
    $r->get('/admin/companies/{id}/edit',          [CompanyController::class, 'edit']);
    $r->post('/admin/companies/{id}',              [CompanyController::class, 'update']);
    $r->post('/admin/companies/{id}/status',       [CompanyController::class, 'status']);
    $r->post('/admin/companies/{id}/enter',        [CompanyController::class, 'enter']);
    $r->post('/admin/companies/{id}/reset-password', [CompanyController::class, 'resetPassword']);
    $r->post('/admin/exit',                        [CompanyController::class, 'exitCompany']);

    $r->get('/admin/devices',                      [AdminDeviceController::class, 'index']);
    $r->post('/admin/devices',                     [AdminDeviceController::class, 'store']);
    $r->get('/admin/devices/{id}',                 [AdminDeviceController::class, 'show']);
    $r->post('/admin/devices/{id}/assign',         [AdminDeviceController::class, 'assign']);
    $r->post('/admin/devices/{id}/unassign',       [AdminDeviceController::class, 'unassign']);
    $r->post('/admin/devices/{id}/delete',         [AdminDeviceController::class, 'destroy']);

    $r->get('/admin/plans',                        [PlanController::class, 'index']);
    $r->post('/admin/plans',                       [PlanController::class, 'store']);
    $r->post('/admin/plans/{id}',                  [PlanController::class, 'update']);

    $r->get('/admin/billing',                      [BillingController::class, 'index']);
    $r->post('/admin/billing/generate',            [BillingController::class, 'generate']);
    $r->post('/admin/billing/{id}/paid',           [BillingController::class, 'paid']);
    $r->post('/admin/billing/{id}/void',           [BillingController::class, 'void']);

    // ── Panel de la empresa ──────────────────────────────────────────
    $r->get('/dashboard',                          [DashboardController::class, 'index']);
    $r->get('/api/live',                           [DashboardController::class, 'live']);

    $r->get('/employees',                          [EmployeeController::class, 'index']);
    $r->get('/employees/new',                      [EmployeeController::class, 'create']);
    $r->get('/employees/export',                   [EmployeeController::class, 'export']);
    $r->post('/employees/import-device',           [EmployeeController::class, 'importFromDevice']);
    $r->post('/employees',                         [EmployeeController::class, 'store']);
    $r->get('/employees/{id}',                     [EmployeeController::class, 'show']);
    $r->get('/employees/{id}/edit',                [EmployeeController::class, 'edit']);
    $r->post('/employees/{id}',                    [EmployeeController::class, 'update']);
    $r->post('/employees/{id}/toggle',             [EmployeeController::class, 'toggle']);
    $r->post('/employees/{id}/resync',             [EmployeeController::class, 'resync']);

    $r->get('/devices',                            [DeviceController::class, 'index']);
    $r->get('/devices/{id}',                       [DeviceController::class, 'show']);
    $r->post('/devices/{id}',                      [DeviceController::class, 'update']);
    $r->post('/devices/{id}/command',              [DeviceController::class, 'command']);

    $r->get('/attendance',                         [AttendanceController::class, 'index']);
    $r->get('/attendance/punches',                 [AttendanceController::class, 'punches']);
    $r->post('/attendance/punches',                [AttendanceController::class, 'storePunch']);
    $r->post('/attendance/punches/{id}/toggle',    [AttendanceController::class, 'togglePunch']);
    $r->get('/attendance/incidents',               [AttendanceController::class, 'incidents']);
    $r->post('/attendance/incidents',              [AttendanceController::class, 'storeIncident']);
    $r->post('/attendance/incidents/{id}/delete',  [AttendanceController::class, 'destroyIncident']);

    $r->get('/reports',                            [ReportController::class, 'index']);
    $r->get('/reports/timesheet',                  [ReportController::class, 'timesheet']);

    $r->get('/settings',                           [SettingsController::class, 'index']);
    $r->post('/settings/company',                  [SettingsController::class, 'company']);
    $r->post('/settings/{type}',                   [SettingsController::class, 'store']);
    $r->post('/settings/{type}/{id}',              [SettingsController::class, 'update']);
    $r->post('/settings/{type}/{id}/delete',       [SettingsController::class, 'destroy']);

    $r->get('/users',                              [UserController::class, 'index']);
    $r->post('/users',                             [UserController::class, 'store']);
    $r->post('/users/{id}',                        [UserController::class, 'update']);
    $r->post('/users/{id}/toggle',                 [UserController::class, 'toggle']);

    $r->get('/profile',                            [ProfileController::class, 'index']);
    $r->post('/profile',                           [ProfileController::class, 'update']);
};
