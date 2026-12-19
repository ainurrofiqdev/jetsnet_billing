<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\CollectorController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\MikrotikController;
use App\Http\Controllers\NetworkController;
use App\Http\Controllers\PackageController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function (Request $request) {
    $user = $request->user();

    if (! $user) {
        return redirect()->route('login');
    }

    if ($user->hasRole('pelanggan') && $user->roles()->count() === 1) {
        return redirect()->route('portal.index');
    }

    return redirect()->route('dashboard.index');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'authenticate'])->name('login.attempt');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Portal Pelanggan
    Route::prefix('portal')->name('portal.')->middleware('permission:portal.view')->group(function () {
        Route::get('/', [PortalController::class, 'index'])->name('index');
        Route::post('/payments', [PortalController::class, 'submitPayment'])->name('payments.store');
        Route::post('/tickets', [PortalController::class, 'submitTicket'])->name('tickets.store');
    });

    // Dashboard Internal
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->middleware('permission:dashboard.view')
        ->name('dashboard.index');

    // Pelanggan (CRUD + Mass Actions + Export/Import Sebilling)
    Route::prefix('customers')->name('customers.')->middleware('permission:customers.view')->group(function () {
        Route::get('/', [CustomerController::class, 'index'])->defaults('tab', 'semua')->name('index');
        Route::get('/aktif', [CustomerController::class, 'index'])->defaults('tab', 'aktif')->name('aktif');
        Route::get('/isolir', [CustomerController::class, 'index'])->defaults('tab', 'isolir')->name('isolir');
        Route::get('/nonaktif', [CustomerController::class, 'index'])->defaults('tab', 'nonaktif')->name('nonaktif');
        Route::get('/export', [CustomerController::class, 'exportCsv'])->middleware('permission:customers.export')->name('export');
        Route::post('/import', [CustomerController::class, 'importCsv'])->middleware('permission:customers.export')->name('import');
        Route::post('/', [CustomerController::class, 'store'])->middleware('permission:customers.create')->name('store');
        Route::post('/mass-router', [CustomerController::class, 'massRouter'])->middleware('permission:customers.edit')->name('mass-router');
        Route::post('/mass-status', [CustomerController::class, 'massStatus'])->middleware('permission:mikrotik.isolir')->name('mass-status');
        Route::put('/{code}', [CustomerController::class, 'update'])->middleware('permission:customers.edit')->name('update');
        Route::patch('/{code}/toggle-isolir', [CustomerController::class, 'toggleIsolir'])->middleware('permission:mikrotik.isolir')->name('toggle-isolir');
        Route::delete('/{code}', [CustomerController::class, 'destroy'])->middleware('permission:customers.delete')->name('destroy');
        Route::get('/{id}', [CustomerController::class, 'show'])->name('show');
    });

    // Paket Internet
    Route::prefix('packages')->name('packages.')->group(function () {
        Route::get('/', [PackageController::class, 'index'])->middleware('permission:packages.view')->name('index');
        Route::post('/', [PackageController::class, 'store'])->middleware('permission:packages.manage')->name('store');
        Route::put('/{code}', [PackageController::class, 'update'])->middleware('permission:packages.manage')->name('update');
        Route::patch('/{code}/toggle', [PackageController::class, 'toggleStatus'])->middleware('permission:packages.manage')->name('toggle');
        Route::delete('/{code}', [PackageController::class, 'destroy'])->middleware('permission:packages.manage')->name('destroy');
    });

    // Langganan (Per Subscription)
    Route::prefix('subscriptions')->name('subscriptions.')->group(function () {
        Route::get('/', [SubscriptionController::class, 'index'])->middleware('permission:subscriptions.view')->name('index');
        Route::post('/', [SubscriptionController::class, 'store'])->middleware('permission:subscriptions.manage')->name('store');
        Route::patch('/{code}/change-package', [SubscriptionController::class, 'changePackage'])->middleware('permission:subscriptions.manage')->name('change-package');
        Route::patch('/{code}/renew', [SubscriptionController::class, 'renew'])->middleware('permission:subscriptions.manage')->name('renew');
        Route::patch('/{code}/suspend', [SubscriptionController::class, 'suspend'])->middleware('permission:mikrotik.isolir')->name('suspend');
        Route::patch('/{code}/reactivate', [SubscriptionController::class, 'reactivate'])->middleware('permission:mikrotik.isolir')->name('reactivate');
    });

    // Keuangan: Invoice & Manual
    Route::prefix('billing')->name('billing.')->group(function () {
        Route::get('/', [BillingController::class, 'index'])->middleware('permission:billing.view')->name('index');
        Route::get('/manual', [BillingController::class, 'manual'])->middleware('permission:billing.view')->name('manual');
        Route::post('/', [BillingController::class, 'store'])->middleware('permission:billing.create')->name('store');
        Route::post('/manual', [BillingController::class, 'storeManual'])->middleware('permission:billing.create')->name('manual.store');
        Route::post('/periods/generate', [BillingController::class, 'generatePeriod'])->middleware('permission:billing.create')->name('periods.generate');
        Route::put('/periods/{code}', [BillingController::class, 'updatePeriod'])->middleware('permission:billing.edit')->name('periods.update');
        Route::delete('/periods/{code}', [BillingController::class, 'destroyPeriod'])->middleware('permission:billing.delete')->name('periods.destroy');
        Route::post('/{invoiceNumber}/pay', [BillingController::class, 'markPaid'])->middleware('permission:payments.create,payments.verify')->name('pay');
        Route::delete('/{invoiceNumber}', [BillingController::class, 'destroy'])->middleware('permission:billing.delete')->name('destroy');
        Route::get('/{invoice}', [BillingController::class, 'show'])->middleware('permission:billing.view,portal.view')->name('show');
    });

    // Keuangan: Pengeluaran & Tunggakan
    Route::prefix('finance')->name('finance.')->controller(FinanceController::class)->group(function () {
        Route::get('/expenses', 'expenses')->middleware('permission:expenses.view,expenses.manage')->name('expenses');
        Route::post('/expenses', 'storeExpense')->middleware('permission:expenses.manage')->name('expenses.store');
        Route::put('/expenses/{code}', 'updateExpense')->middleware('permission:expenses.manage')->name('expenses.update');
        Route::delete('/expenses/{code}', 'destroyExpense')->middleware('permission:expenses.manage')->name('expenses.destroy');
        Route::get('/arrears', 'arrears')->middleware('permission:billing.view')->name('arrears');
        Route::post('/arrears/{invoiceNumber}/isolir', 'isolirArrear')->middleware('permission:mikrotik.isolir')->name('arrears.isolir');
    });

    // Catatan Pembayaran
    Route::prefix('payments')->name('payments.')->controller(PaymentController::class)->group(function () {
        Route::get('/', 'index')->middleware('permission:payments.view')->name('index');
        Route::post('/', 'store')->middleware('permission:payments.create')->name('store');
        Route::patch('/{code}/verify', 'verify')->middleware('permission:payments.verify')->name('verify');
    });

    // Collector & Penagihan Lapangan
    Route::prefix('collectors')->name('collectors.')->controller(CollectorController::class)->group(function () {
        Route::get('/', 'index')->middleware('permission:collectors.view')->name('index');
        Route::post('/', 'store')->middleware('permission:users.manage,collectors.assign')->name('store');
        Route::put('/{code}', 'update')->middleware('permission:users.manage,collectors.assign')->name('update');
        Route::post('/tasks', 'storeTask')->middleware('permission:collectors.assign')->name('tasks.store');
        Route::patch('/tasks/{code}', 'updateTask')->middleware('permission:collectors.update_task,collectors.assign')->name('tasks.update');
    });

    // Jaringan & MikroTik
    Route::prefix('network')->name('network.')->group(function () {
        Route::get('/', [NetworkController::class, 'index'])->middleware('permission:network.view')->name('index');
        Route::post('/', [NetworkController::class, 'store'])->middleware('permission:network.manage')->name('store');
        Route::post('/{code}/notes', [NetworkController::class, 'addNote'])->middleware('permission:network.manage')->name('notes.store');

        Route::prefix('mikrotik')->name('mikrotik.')->middleware('permission:mikrotik.view')->controller(MikrotikController::class)->group(function () {
            Route::get('/routers', 'routers')->name('routers');
            Route::post('/routers', 'storeRouter')->middleware('permission:mikrotik.manage')->name('routers.store');
            Route::put('/routers/{code}', 'updateRouter')->middleware('permission:mikrotik.manage')->name('routers.update');
            Route::delete('/routers/{code}', 'destroyRouter')->middleware('permission:mikrotik.manage')->name('routers.destroy');
            Route::get('/monitor', 'monitor')->name('monitor');
            Route::get('/monitor/{code}/telemetry', 'monitorTelemetry')->name('monitor.telemetry');
            Route::get('/customers', 'customerStatus')->name('customers');
            Route::get('/arp', 'arp')->name('arp');
            Route::get('/isolir', 'isolirProfile')->name('isolir');
            Route::post('/isolir', 'storeIsolirProfile')->middleware('permission:mikrotik.manage')->name('isolir.store');
            Route::put('/isolir/{code}', 'updateIsolirProfile')->middleware('permission:mikrotik.manage')->name('isolir.update');
            Route::get('/profiles', 'pppProfiles')->name('profiles');
            Route::post('/profiles', 'storePppProfile')->middleware('permission:mikrotik.manage')->name('profiles.store');
            Route::put('/profiles/{code}', 'updatePppProfile')->middleware('permission:mikrotik.manage')->name('profiles.update');
            Route::get('/users', 'pppUsers')->name('users');
            Route::post('/users', 'storePppUser')->middleware('permission:mikrotik.manage')->name('users.store');
        });
    });

    // Tiket Gangguan
    Route::prefix('tickets')->name('tickets.')->middleware('permission:tickets.view')->group(function () {
        Route::get('/', [TicketController::class, 'index'])->name('index');
        Route::post('/', [TicketController::class, 'store'])->middleware('permission:tickets.create')->name('store');
        Route::patch('/{code}', [TicketController::class, 'update'])->middleware('permission:tickets.update,tickets.assign,tickets.close')->name('update');
        Route::get('/{id}', [TicketController::class, 'show'])->name('show');
    });

    // Laporan
    Route::get('/reports', [ReportController::class, 'index'])
        ->middleware('permission:reports.view')
        ->name('reports.index');

    // Pengguna & Role
    Route::prefix('users')->name('users.')->middleware('permission:users.manage')->controller(UserController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::post('/roles-matrix', 'updateRoleMatrix')->name('roles-matrix');
        Route::put('/{code}', 'update')->name('update');
        Route::delete('/{code}', 'destroy')->name('destroy');
    });

    // Pengaturan
    Route::prefix('settings')->name('settings.')->controller(SettingController::class)->group(function () {
        Route::get('/', 'index')->middleware('permission:settings.manage')->name('index');
        Route::put('/', 'update')->middleware('permission:settings.manage')->name('update');
        Route::put('/profile', 'updateProfile')->name('profile');
    });
});
