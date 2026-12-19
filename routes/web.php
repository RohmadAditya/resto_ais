<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\MenuCategoryController;
use App\Http\Controllers\MenuItemController;
use App\Http\Controllers\ModulePlaceholderController;
use App\Http\Controllers\PaymentMethodController;
use App\Http\Controllers\RestaurantSettingController;
use App\Http\Controllers\SupplierController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check()
        ? redirect(Auth::user()->defaultRoute())
        : redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

Route::middleware(['auth', 'role'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/profil', [AuthController::class, 'profile'])->name('profile.index');
    Route::put('/profil/password', [AuthController::class, 'updatePassword'])->middleware('idempotent')->name('profile.password');

    // 1. Dashboard (Owner, Supervisor)
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->middleware('role:owner,supervisor')
        ->name('dashboard');

    // 2. Kasir & Penjualan (Fase 2)
    Route::middleware('role:owner,supervisor,kasir')->group(function () {
        Route::get('/pos', [\App\Http\Controllers\PosController::class, 'index'])->name('pos.index');
        Route::get('/pos/stock-sync', [\App\Http\Controllers\PosController::class, 'stockSync'])->name('pos.stock-sync');
        Route::post('/pos/checkout', [\App\Http\Controllers\PosController::class, 'checkout'])->middleware('idempotent')->name('pos.checkout');
        Route::get('/pos/{transaction}/receipt', [\App\Http\Controllers\PosController::class, 'receipt'])->name('pos.receipt');

        Route::get('/riwayat-transaksi', [\App\Http\Controllers\PosHistoryController::class, 'index'])->name('pos.history');
    });

    Route::post('/riwayat-transaksi/{transaction}/void', [\App\Http\Controllers\PosHistoryController::class, 'void'])
        ->middleware(['role:owner,supervisor', 'idempotent'])
        ->name('pos.void');

    // 3. Stok & Pembelian (Fase 2)
    Route::middleware('role:owner,supervisor,gudang')->group(function () {
        Route::get('/pembelian', [\App\Http\Controllers\PurchaseController::class, 'index'])->name('purchases.index');
        Route::get('/pembelian/tambah', [\App\Http\Controllers\PurchaseController::class, 'create'])->name('purchases.create');
        Route::post('/pembelian', [\App\Http\Controllers\PurchaseController::class, 'store'])->middleware('idempotent')->name('purchases.store');
        Route::get('/pembelian/{purchase}/edit', [\App\Http\Controllers\PurchaseController::class, 'edit'])->name('purchases.edit');
        Route::put('/pembelian/{purchase}', [\App\Http\Controllers\PurchaseController::class, 'update'])->middleware('idempotent')->name('purchases.update');
        Route::delete('/pembelian/{purchase}', [\App\Http\Controllers\PurchaseController::class, 'destroy'])->middleware('idempotent')->name('purchases.destroy');

        Route::get('/stok-porsi', [\App\Http\Controllers\PortionStockController::class, 'index'])->name('stok-porsi.index');
        Route::post('/stok-porsi/{menu}/adjust', [\App\Http\Controllers\PortionStockController::class, 'adjust'])->middleware('idempotent')->name('stok-porsi.adjust');

        Route::get('/waste', [\App\Http\Controllers\WasteController::class, 'index'])->name('waste.index');
        Route::get('/waste/tambah', [\App\Http\Controllers\WasteController::class, 'create'])->name('waste.create');
        Route::post('/waste', [\App\Http\Controllers\WasteController::class, 'store'])->middleware('idempotent')->name('waste.store');
    });

    // 4. Reservasi & Event (Fase 3)
    Route::middleware('role:owner,supervisor,pelayan')->group(function () {
        Route::get('/reservasi', [\App\Http\Controllers\ReservationController::class, 'index'])->name('reservasi.index');
        Route::get('/reservasi/tambah', [\App\Http\Controllers\ReservationController::class, 'create'])->name('reservasi.create');
        Route::post('/reservasi', [\App\Http\Controllers\ReservationController::class, 'store'])->middleware('idempotent')->name('reservasi.store');
        Route::get('/reservasi/{reservation}/edit', [\App\Http\Controllers\ReservationController::class, 'edit'])->name('reservasi.edit');
        Route::put('/reservasi/{reservation}', [\App\Http\Controllers\ReservationController::class, 'update'])->middleware('idempotent')->name('reservasi.update');
        Route::delete('/reservasi/{reservation}', [\App\Http\Controllers\ReservationController::class, 'destroy'])->middleware('idempotent')->name('reservasi.destroy');

        // Pelayan hanya bisa melihat status DP & pelunasan (Read-Only)
        Route::get('/reservasi/pembayaran', [\App\Http\Controllers\ReservationPaymentController::class, 'index'])->name('reservasi.payments');
    });

    Route::middleware('role:owner,supervisor')->group(function () {
        Route::post('/reservasi/{reservation}/pembayaran', [\App\Http\Controllers\ReservationPaymentController::class, 'storePayment'])->middleware('idempotent')->name('reservasi.payments.store');
        Route::post('/reservasi/{reservation}/refund', [\App\Http\Controllers\ReservationPaymentController::class, 'storeRefund'])->middleware('idempotent')->name('reservasi.refund.store');

        Route::get('/reservasi/laporan', [\App\Http\Controllers\ReservationReportController::class, 'index'])->name('reservasi.report');
        Route::get('/reservasi/laporan/ekspor', [\App\Http\Controllers\ReservationReportController::class, 'exportCsv'])->name('reservasi.report.export');
    });

    // 5. SDM & Payroll (Placeholder Fase 4)
    Route::get('/absensi', fn () => app(ModulePlaceholderController::class)->show('Absensi Harian', 'Fase 4', 'Presensi Clock-In & Clock-Out mandiri via kamera swafoto (WebRTC) dan validasi radius GPS multi-shift.'))
        ->name('absensi.index');
    Route::get('/rekap-kehadiran', fn () => app(ModulePlaceholderController::class)->show('Rekap Kehadiran & Lembur', 'Fase 4', 'Monitoring log presensi seluruh staf, koreksi shift, serta input/persetujuan jam lembur manual.'))
        ->middleware('role:owner,supervisor')
        ->name('absensi.recap');
    Route::get('/payroll', fn () => app(ModulePlaceholderController::class)->show('Payroll & Slip Gaji', 'Fase 4', 'Kalkulasi gaji otomatis berbasis kehadiran & lembur disetujui serta penerbitan slip gaji.'))
        ->middleware('role:owner')
        ->name('payroll.index');
    Route::get('/komponen-gaji', fn () => app(ModulePlaceholderController::class)->show('Pengaturan Komponen Gaji', 'Fase 4', 'Konfigurasi formula dinamis tunjangan makan, transport, lembur, dan penalti keterlambatan.'))
        ->middleware('role:owner')
        ->name('payroll.components');

    // 6. Laporan & Keuangan (Placeholder Fase 5)
    Route::get('/pusat-laporan', fn () => app(ModulePlaceholderController::class)->show('Pusat Laporan', 'Fase 5', 'Hub laporan berbasis grid card (7 kartu untuk Owner, 4 kartu operasional untuk Supervisor) dengan fitur Ekspor Laporan.'))
        ->middleware('role:owner,supervisor')
        ->name('reports.index');

    // 7. Master Data (Fase 1 - 3 Halaman CRUD Terpisah)
    Route::prefix('master')->name('master.')->group(function () {
        // Kategori Menu (Owner, Supervisor)
        Route::middleware('role:owner,supervisor')->group(function () {
            Route::get('/kategori-menu', [MenuCategoryController::class, 'index'])->name('categories.index');
            Route::get('/kategori-menu/tambah', [MenuCategoryController::class, 'create'])->name('categories.create');
            Route::post('/kategori-menu', [MenuCategoryController::class, 'store'])->middleware('idempotent')->name('categories.store');
            Route::get('/kategori-menu/{category}/edit', [MenuCategoryController::class, 'edit'])->name('categories.edit');
            Route::put('/kategori-menu/{category}', [MenuCategoryController::class, 'update'])->middleware('idempotent')->name('categories.update');
            Route::delete('/kategori-menu/{category}', [MenuCategoryController::class, 'destroy'])->middleware('idempotent')->name('categories.destroy');

            // Menu & Paket (Owner, Supervisor)
            Route::get('/menu-paket', [MenuItemController::class, 'index'])->name('menus.index');
            Route::get('/menu-paket/tambah', [MenuItemController::class, 'create'])->name('menus.create');
            Route::post('/menu-paket', [MenuItemController::class, 'store'])->middleware('idempotent')->name('menus.store');
            Route::get('/menu-paket/{menu}/edit', [MenuItemController::class, 'edit'])->name('menus.edit');
            Route::put('/menu-paket/{menu}', [MenuItemController::class, 'update'])->middleware('idempotent')->name('menus.update');
            Route::delete('/menu-paket/{menu}', [MenuItemController::class, 'destroy'])->middleware('idempotent')->name('menus.destroy');
        });

        // Data Supplier (Owner, Supervisor, Gudang)
        Route::middleware('role:owner,supervisor,gudang')->group(function () {
            Route::get('/supplier', [SupplierController::class, 'index'])->name('suppliers.index');
            Route::get('/supplier/tambah', [SupplierController::class, 'create'])->name('suppliers.create');
            Route::post('/supplier', [SupplierController::class, 'store'])->middleware('idempotent')->name('suppliers.store');
            Route::get('/supplier/{supplier}/edit', [SupplierController::class, 'edit'])->name('suppliers.edit');
            Route::put('/supplier/{supplier}', [SupplierController::class, 'update'])->middleware('idempotent')->name('suppliers.update');
            Route::delete('/supplier/{supplier}', [SupplierController::class, 'destroy'])->middleware('idempotent')->name('suppliers.destroy');
        });

        // Metode Pembayaran & Pegawai (Khusus Owner)
        Route::middleware('role:owner')->group(function () {
            Route::get('/metode-pembayaran', [PaymentMethodController::class, 'index'])->name('payment-methods.index');
            Route::get('/metode-pembayaran/tambah', [PaymentMethodController::class, 'create'])->name('payment-methods.create');
            Route::post('/metode-pembayaran', [PaymentMethodController::class, 'store'])->middleware('idempotent')->name('payment-methods.store');
            Route::get('/metode-pembayaran/{paymentMethod}/edit', [PaymentMethodController::class, 'edit'])->name('payment-methods.edit');
            Route::put('/metode-pembayaran/{paymentMethod}', [PaymentMethodController::class, 'update'])->middleware('idempotent')->name('payment-methods.update');
            Route::delete('/metode-pembayaran/{paymentMethod}', [PaymentMethodController::class, 'destroy'])->middleware('idempotent')->name('payment-methods.destroy');

            Route::get('/pegawai', [EmployeeController::class, 'index'])->name('employees.index');
            Route::get('/pegawai/tambah', [EmployeeController::class, 'create'])->name('employees.create');
            Route::post('/pegawai', [EmployeeController::class, 'store'])->middleware('idempotent')->name('employees.store');
            Route::get('/pegawai/{employee}/edit', [EmployeeController::class, 'edit'])->name('employees.edit');
            Route::put('/pegawai/{employee}', [EmployeeController::class, 'update'])->middleware('idempotent')->name('employees.update');
            Route::put('/pegawai/{employee}/reset-password', [EmployeeController::class, 'resetPassword'])->middleware('idempotent')->name('employees.reset-password');
            Route::delete('/pegawai/{employee}', [EmployeeController::class, 'destroy'])->middleware('idempotent')->name('employees.destroy');
        });
    });

    // 8. Pengaturan Resto (Khusus Owner)
    Route::middleware('role:owner')->prefix('pengaturan')->name('settings.')->group(function () {
        Route::get('/resto', [RestaurantSettingController::class, 'edit'])->name('resto.edit');
        Route::put('/resto', [RestaurantSettingController::class, 'update'])->middleware('idempotent')->name('resto.update');
        Route::post('/shifts', [RestaurantSettingController::class, 'storeShift'])->middleware('idempotent')->name('shifts.store');
        Route::put('/shifts/{shift}', [RestaurantSettingController::class, 'updateShift'])->middleware('idempotent')->name('shifts.update');
        Route::delete('/shifts/{shift}', [RestaurantSettingController::class, 'destroyShift'])->middleware('idempotent')->name('shifts.destroy');
    });
});
