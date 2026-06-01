<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return redirect()->route('login');
});


Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\DashboardController::class, 'index'])->name('dashboard');

    // Clinical Management (Commented out for Pure Pharmacy Version)
    // Route::resource('patients', \App\Http\Controllers\PatientController::class);
    // Route::patch('appointments/{appointment}/status', [\App\Http\Controllers\AppointmentController::class, 'updateStatus'])->name('appointments.status');
    // Route::resource('appointments', \App\Http\Controllers\AppointmentController::class);
    // Route::resource('encounters', \App\Http\Controllers\EncounterController::class)->only(['create', 'store', 'edit', 'update']);
    
    // Inventory & Medications
    Route::middleware(['permission:view_inventory|manage_inventory'])->group(function () {
        Route::get('drugs/export/{format}', [\App\Http\Controllers\DrugController::class, 'export'])->name('drugs.export');
        Route::get('drugs/sample', [\App\Http\Controllers\DrugController::class, 'downloadSample'])->name('drugs.sample');
        Route::resource('drugs', \App\Http\Controllers\DrugController::class)->only(['index', 'show']);
    });

    Route::middleware(['permission:manage_inventory'])->group(function () {
        Route::post('drugs/import', [\App\Http\Controllers\DrugController::class, 'import'])->name('drugs.import');
        Route::resource('drugs', \App\Http\Controllers\DrugController::class)->except(['index', 'show', 'export', 'sample']);
        Route::get('inventory', [\App\Http\Controllers\InventoryController::class, 'index'])->name('inventory.index');
        Route::post('inventory', [\App\Http\Controllers\InventoryController::class, 'store'])->name('inventory.store');
        Route::put('inventory/{inventory}', [\App\Http\Controllers\InventoryController::class, 'update'])->name('inventory.update');
    });
    // Sales & POS
    Route::middleware(['permission:manage_sales'])->group(function () {
        Route::get('pharmacy/pos', [\App\Http\Controllers\RetailPOSController::class, 'index'])->name('pharmacy.pos.index');
        Route::get('pharmacy/pos/patients/search', [\App\Http\Controllers\RetailPOSController::class, 'searchPatients'])->name('pharmacy.pos.patients.search');
        Route::post('pharmacy/pos/patients/quick-register', [\App\Http\Controllers\RetailPOSController::class, 'quickRegister'])->name('pharmacy.pos.patients.quick-register');
        Route::post('pharmacy/pos', [\App\Http\Controllers\RetailPOSController::class, 'store'])->name('pharmacy.pos.store');
        Route::post('/pharmacy/pos/create-payment-intent', [\App\Http\Controllers\RetailPOSController::class, 'createPaymentIntent'])->name('pharmacy.pos.payment-intent');
        Route::post('/pharmacy/pos/easypaisa', [\App\Http\Controllers\MobileWalletController::class, 'initiateEasypaisa'])->name('pharmacy.pos.easypaisa');
        Route::post('/pharmacy/pos/jazzcash', [\App\Http\Controllers\MobileWalletController::class, 'initiateJazzCash'])->name('pharmacy.pos.jazzcash');
        Route::get('pharmacy/pos/{sale}/receipt', [\App\Http\Controllers\RetailPOSController::class, 'show'])->name('pharmacy.pos.receipt');
        Route::post('pharmacy/pos/{sale}/print-direct', [\App\Http\Controllers\RetailPOSController::class, 'printDirect'])->name('pharmacy.pos.print-direct');
        Route::get('pharmacy/pos/{sale}/print-data', [\App\Http\Controllers\RetailPOSController::class, 'getPrintData'])->name('pharmacy.pos.print-data');
        Route::post('pharmacy/pos/{sale}/print-agent', [\App\Http\Controllers\RetailPOSController::class, 'printViaAgent'])->name('pharmacy.pos.print-agent');
        Route::post('pharmacy/pos/test-print', [\App\Http\Controllers\RetailPOSController::class, 'testPrint'])->name('pharmacy.pos.test-print');
    });

    Route::post('pharmacy/{prescription}/dispense', [\App\Http\Controllers\PharmacyController::class, 'dispense'])->name('pharmacy.dispense');
    Route::post('pharmacy/{prescription}/cancel', [\App\Http\Controllers\PharmacyController::class, 'cancel'])->name('pharmacy.cancel');
    Route::get('pharmacy', [\App\Http\Controllers\PharmacyController::class, 'index'])->name('pharmacy.index');
    Route::get('inventory', [\App\Http\Controllers\InventoryController::class, 'index'])->name('inventory.index');
    Route::post('inventory', [\App\Http\Controllers\InventoryController::class, 'store'])->name('inventory.store');
    Route::put('inventory/{inventory}', [\App\Http\Controllers\InventoryController::class, 'update'])->name('inventory.update');
    // Procurement
    Route::middleware(['permission:manage_procurement'])->group(function () {
        Route::get('procurement', [\App\Http\Controllers\ProcurementController::class, 'index'])->name('procurement.index');
        Route::post('procurement/purchase-orders', [\App\Http\Controllers\ProcurementController::class, 'storePurchaseOrder'])->name('procurement.purchase-orders.store');
        Route::post('procurement/purchase-orders/{purchaseOrder}/pay', [\App\Http\Controllers\ProcurementController::class, 'markAsPaid'])->name('procurement.purchase-orders.pay');
        Route::post('procurement/purchase-orders/{purchaseOrder}/receive', [\App\Http\Controllers\ProcurementController::class, 'receive'])->name('procurement.purchase-orders.receive');
        Route::get('procurement/suppliers', [\App\Http\Controllers\ProcurementController::class, 'suppliers'])->name('procurement.suppliers.index');
        Route::post('procurement/suppliers', [\App\Http\Controllers\ProcurementController::class, 'storeSupplier'])->name('procurement.suppliers.store');
        Route::put('procurement/suppliers/{supplier}', [\App\Http\Controllers\ProcurementController::class, 'updateSupplier'])->name('procurement.suppliers.update');
        Route::delete('procurement/suppliers/{supplier}', [\App\Http\Controllers\ProcurementController::class, 'destroySupplier'])->name('procurement.suppliers.destroy');
    });

    // Returns & Refunds
    Route::middleware(['permission:manage_returns'])->group(function () {
        Route::get('returns', [\App\Http\Controllers\ReturnController::class, 'index'])->name('returns.index');
        Route::get('returns/search', [\App\Http\Controllers\ReturnController::class, 'search'])->name('returns.search');
        Route::post('returns', [\App\Http\Controllers\ReturnController::class, 'store'])->name('returns.store');
    });

    Route::middleware(['permission:manage_sales'])->group(function () {
        Route::resource('wholesale-customers', \App\Http\Controllers\WholesaleCustomerController::class)->names([
            'index' => 'wholesale.customers.index',
            'store' => 'wholesale.customers.store',
            'show' => 'wholesale.customers.show',
            'update' => 'wholesale.customers.update',
            'destroy' => 'wholesale.customers.destroy',
        ]);
        Route::post('wholesale-customers/{wholesale_customer}/sync', [\App\Http\Controllers\WholesaleCustomerController::class, 'syncBalance'])->name('wholesale.customers.sync');
        Route::post('wholesale-customers/{wholesale_customer}/statement', [\App\Http\Controllers\WholesaleCustomerController::class, 'sendStatement'])->name('wholesale.customers.statement');
        Route::post('wholesale-customers/{wholesale_customer}/whatsapp-statement', [\App\Http\Controllers\WholesaleCustomerController::class, 'sendWhatsAppStatement'])->name('wholesale.customers.whatsapp_statement');
        Route::get('wholesale', [\App\Http\Controllers\WholesaleController::class, 'index'])->name('wholesale.index');
        Route::get('wholesale/orders/{order}', [\App\Http\Controllers\WholesaleController::class, 'showOrder'])->name('wholesale.orders.show');
        Route::get('wholesale/orders/{order}/download', [\App\Http\Controllers\WholesaleController::class, 'downloadOrder'])->name('wholesale.orders.download');
        Route::post('wholesale/orders', [\App\Http\Controllers\WholesaleController::class, 'storeOrder'])->name('wholesale.orders.store');
        Route::get('wholesale/orders/{order}/print-data', [\App\Http\Controllers\WholesaleController::class, 'getPrintData'])->name('wholesale.orders.print-data');
        Route::post('wholesale/orders/{order}/print', [\App\Http\Controllers\WholesaleController::class, 'printOrder'])->name('wholesale.orders.print');
        Route::post('wholesale/payments', [\App\Http\Controllers\WholesaleController::class, 'recordPayment'])->name('wholesale.payments.store');
        Route::post('wholesale/orders/{order}/pay', [\App\Http\Controllers\WholesaleController::class, 'markOrderAsPaid'])->name('wholesale.orders.pay');
    });

    // Reports & Billing
    Route::middleware(['permission:view_reports'])->group(function () {
        Route::get('billing', [\App\Http\Controllers\BillingController::class, 'index'])->name('billing.index');
        Route::get('billing/{invoice}', [\App\Http\Controllers\BillingController::class, 'show'])->name('billing.show');
        Route::get('billing/{invoice}/download', [\App\Http\Controllers\BillingController::class, 'download'])->name('billing.download');
        Route::post('billing/{invoice}/pay', [\App\Http\Controllers\BillingController::class, 'markAsPaid'])->name('billing.pay');
        Route::delete('billing/{invoice}', [\App\Http\Controllers\BillingController::class, 'destroy'])->name('billing.destroy');
        Route::get('reports', [\App\Http\Controllers\ReportController::class, 'index'])->name('reports.index');
        Route::get('reports/export', [\App\Http\Controllers\ReportController::class, 'export'])->name('reports.export');
        Route::get('reports/pdf', [\App\Http\Controllers\ReportController::class, 'exportPdf'])->name('reports.pdf');
    });
    // Audit Logs
    Route::middleware(['permission:view_audit_logs'])->group(function () {
        Route::get('audit-logs', [\App\Http\Controllers\AuditLogController::class, 'index'])->name('audit-logs.index');
        Route::delete('audit-logs/clear', [\App\Http\Controllers\AuditLogController::class, 'clear'])->name('audit-logs.clear');
    });

    // Khata (Customer Credit)
    Route::middleware(['permission:manage_khata'])->group(function () {
        Route::get('khata', [\App\Http\Controllers\PatientCreditController::class, 'index'])->name('khata.index');
        Route::get('khata/{patient}', [\App\Http\Controllers\PatientCreditController::class, 'show'])->name('khata.show');
        Route::post('khata/payment', [\App\Http\Controllers\PatientCreditController::class, 'storePayment'])->name('khata.payment');
        Route::put('khata/limit/{patient}', [\App\Http\Controllers\PatientCreditController::class, 'updateLimit'])->name('khata.limit.update');
    });

    // Expiry & Wastage Tracking
    Route::middleware(['permission:track_expiry'])->group(function () {
        Route::get('inventory/expiry', [\App\Http\Controllers\ExpiryController::class, 'index'])->name('inventory.expiry.index');
        Route::post('inventory/expiry/{item}/discard', [\App\Http\Controllers\ExpiryController::class, 'discard'])->name('inventory.expiry.discard');
        
        Route::get('inventory/wastage', [\App\Http\Controllers\WastageController::class, 'index'])->name('inventory.wastage.index');
        Route::post('inventory/wastage', [\App\Http\Controllers\WastageController::class, 'store'])->name('inventory.wastage.store');
        Route::post('inventory/wastage/{wastage}/approve', [\App\Http\Controllers\WastageController::class, 'approve'])->name('inventory.wastage.approve');
        Route::post('inventory/wastage/{wastage}/reject', [\App\Http\Controllers\WastageController::class, 'reject'])->name('inventory.wastage.reject');
    });

    // Settings
    Route::middleware(['permission:manage_settings'])->group(function () {
        Route::get('settings', [\App\Http\Controllers\SettingsController::class, 'index'])->name('settings.index');
        Route::post('settings', [\App\Http\Controllers\SettingsController::class, 'update'])->name('settings.update');
        Route::get('settings/printers', [\App\Http\Controllers\SettingsController::class, 'getPrinters'])->name('settings.printers');
    });

    // Notifications & Global Search (General Access)
    Route::get('global-search', [\App\Http\Controllers\GlobalSearchController::class, 'index'])->name('search.global');
    Route::get('notifications', [\App\Http\Controllers\NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifications/{id}/read', [\App\Http\Controllers\NotificationController::class, 'markAsRead'])->name('notifications.mark-as-read');
    Route::post('notifications/mark-all-read', [\App\Http\Controllers\NotificationController::class, 'markAllAsRead'])->name('notifications.mark-all-read');

    // User Management (Admin only)
    Route::middleware(['role:Admin'])->group(function () {
        Route::get('users', [\App\Http\Controllers\UserManagementController::class, 'index'])->name('users.index');
        Route::post('users', [\App\Http\Controllers\UserManagementController::class, 'store'])->name('users.store');
        Route::put('users/{user}', [\App\Http\Controllers\UserManagementController::class, 'update'])->name('users.update');
        Route::delete('users/{user}', [\App\Http\Controllers\UserManagementController::class, 'destroy'])->name('users.destroy');
    });
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
