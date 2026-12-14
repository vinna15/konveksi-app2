<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\DashboardRedirectController;
use App\Http\Controllers\Customer;
use App\Http\Controllers\MasterSizeOptionsController;
use App\Http\Controllers\Owner;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn() => redirect()->route('login'));

Route::middleware('auth')->group(function () {
    // Pengalihan ke dashboard sesuai role (nama "dashboard" dipakai oleh Breeze)
    Route::get('/dashboard', DashboardRedirectController::class)->name('dashboard');

    // Profil (Breeze)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // JSON ukuran standar untuk formulir pesanan (dimensi cm dari MASTER_SIZES)
    Route::get('/ukuran-standar', MasterSizeOptionsController::class)->name('size-options');

    // Laporan: Owner & Admin
    Route::get('/laporan', [ReportController::class, 'index'])->middleware('role:admin,owner')->name('reports.index');
    Route::get('/laporan/pdf', [ReportController::class, 'pdf'])->middleware('role:admin,owner')->name('reports.pdf');
    Route::get('/laporan/excel', [ReportController::class, 'excel'])->middleware('role:admin,owner')->name('reports.excel');
});

/* ======================================================================== PELANGGAN */
Route::middleware(['auth', 'role:pelanggan'])->prefix('pelanggan')->name('customer.')->group(function () {
    Route::get('/', Customer\DashboardController::class)->name('dashboard');

    Route::resource('orders', Customer\OrderController::class)->except('destroy');

    // Review & ACC desain
    Route::get('orders/{order}/desain', [Customer\DesignController::class, 'index'])->name('designs.index');
    Route::post('orders/{order}/desain', [Customer\DesignController::class, 'store'])->name('designs.store');
    Route::post('desain/{design}/acc', [Customer\DesignController::class, 'acc'])->name('designs.acc');
    Route::post('desain/{design}/revisi', [Customer\DesignController::class, 'revision'])->name('designs.revision');

    // Konfirmasi penerimaan (pengiriman kurir)
    Route::post('orders/{order}/terima', [Customer\OrderController::class, 'receive'])->name('orders.receive');

    // Pembayaran
    Route::get('orders/{order}/pembayaran', [Customer\PaymentController::class, 'index'])->name('payments.index');
    Route::post('orders/{order}/pembayaran', [Customer\PaymentController::class, 'store'])->name('payments.store');

    // Review & ACC sample
    Route::get('orders/{order}/sample', [Customer\SampleController::class, 'show'])->name('samples.show');
    Route::post('orders/{order}/sample/acc', [Customer\SampleController::class, 'acc'])->name('samples.acc');
    Route::post('orders/{order}/sample/revisi', [Customer\SampleController::class, 'revision'])->name('samples.revision');
});

/* =========================================================================== ADMIN */
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', Admin\DashboardController::class)->name('dashboard');

    // Master data
    Route::resource('materials', Admin\MasterMaterialController::class)->except(['show']);
    Route::patch('materials/{material}/toggle', [Admin\MasterMaterialController::class, 'toggle'])->name('materials.toggle');
    Route::resource('sizes', Admin\MasterSizeController::class)->except(['show']);
    Route::patch('sizes/{size}/toggle', [Admin\MasterSizeController::class, 'toggle'])->name('sizes.toggle');

    // Pesanan
    Route::resource('orders', Admin\OrderController::class)->except('destroy');

    // Desain (mockup / cek file)
    Route::get('orders/{order}/desain', [Admin\DesignController::class, 'index'])->name('designs.index');
    Route::post('orders/{order}/desain/mockup', [Admin\DesignController::class, 'storeMockup'])->name('designs.mockup');
    Route::post('desain/{design}/revisi', [Admin\DesignController::class, 'revision'])->name('designs.revision');
    Route::post('desain/{design}/acc', [Admin\DesignController::class, 'acc'])->name('designs.acc');

    // Deal (dicatat langsung oleh Admin)
    Route::get('deal', [Admin\DealController::class, 'index'])->name('deals.index');
    Route::get('orders/{order}/deal', [Admin\DealController::class, 'show'])->name('deals.show');
    Route::post('orders/{order}/deal', [Admin\DealController::class, 'store'])->name('deals.store');

    // Kebutuhan bahan per order
    Route::get('orders/{order}/bahan', [Admin\OrderMaterialController::class, 'index'])->name('order-materials.index');
    Route::post('orders/{order}/bahan', [Admin\OrderMaterialController::class, 'store'])->name('order-materials.store');
    Route::patch('bahan/{material}', [Admin\OrderMaterialController::class, 'update'])->name('order-materials.update');
    Route::delete('bahan/{material}', [Admin\OrderMaterialController::class, 'destroy'])->name('order-materials.destroy');

    // Dashboard belanja bahan
    Route::get('belanja', [Admin\ShoppingController::class, 'index'])->name('shopping.index');
    Route::post('belanja', [Admin\ShoppingController::class, 'markBought'])->name('shopping.bought');

    // Dokumentasi kerusakan bahan
    Route::get('orders/{order}/kerusakan', [Admin\DamageController::class, 'index'])->name('damage.index');
    Route::post('bahan/{material}/kerusakan', [Admin\DamageController::class, 'store'])->name('damage.store');
    Route::post('orders/{order}/kerusakan/sesuaikan', [Admin\DamageController::class, 'adjust'])->name('damage.adjust');

    // Pembayaran & pengiriman
    Route::get('pembayaran', [Admin\PaymentController::class, 'index'])->name('payments.index');
    Route::post('pembayaran/{payment}/verifikasi', [Admin\PaymentController::class, 'verify'])->name('payments.verify');
    Route::post('orders/{order}/pembayaran', [Admin\PaymentController::class, 'store'])->name('payments.store');
    Route::get('orders/{order}/pengiriman', [Admin\ShippingController::class, 'show'])->name('shipping.show');
    Route::post('orders/{order}/pengiriman/ongkir', [Admin\ShippingController::class, 'ongkir'])->name('shipping.ongkir');
    Route::post('orders/{order}/pengiriman/serah-terima', [Admin\ShippingController::class, 'handover'])->name('shipping.handover');

    // Sample, produksi & QC
    Route::get('produksi', [Admin\ProductionController::class, 'index'])->name('production.index');
    Route::get('orders/{order}/produksi', [Admin\ProductionController::class, 'show'])->name('production.show');
    Route::post('orders/{order}/produksi/sample', [Admin\ProductionController::class, 'sample'])->name('production.sample');
    Route::post('orders/{order}/produksi/biaya-sample', [Admin\ProductionController::class, 'sampleCharge'])->name('production.sample-charge');
    Route::post('orders/{order}/produksi/tahapan', [Admin\ProductionController::class, 'stage'])->name('production.stage');
    Route::get('orders/{order}/qc', [Admin\QcController::class, 'show'])->name('qc.show');
    Route::post('orders/{order}/qc', [Admin\QcController::class, 'store'])->name('qc.store');
});

/* =========================================================================== OWNER */
Route::middleware(['auth', 'role:owner'])->prefix('owner')->name('owner.')->group(function () {
    Route::get('/', Owner\DashboardController::class)->name('dashboard');

    Route::get('monitoring', [Owner\MonitoringController::class, 'index'])->name('monitoring.index');
    Route::get('monitoring/{order}', [Owner\MonitoringController::class, 'show'])->name('monitoring.show');
});

require __DIR__ . '/auth.php';
