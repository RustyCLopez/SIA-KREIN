<?php



use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\AssessmentController;
use App\Http\Controllers\QuotationController;
use App\Http\Controllers\JobOrderController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\MaintenanceController;
use App\Http\Controllers\CustomerGuideController;
use App\Http\Controllers\SolarInquiryController;

Route::get('/', [CustomerGuideController::class, 'index'])->name('guide');
Route::get('/solar-estimate', [CustomerGuideController::class, 'estimate'])->name('guide.estimate');
Route::post('/solar-inquiry', [SolarInquiryController::class, 'store'])->middleware('throttle:10,1')->name('guide.inquiry');
Route::view('/solar-inquiry/sent', 'guide.inquiry-sent')->name('guide.inquiry-sent');

Route::middleware(['auth'])->group(function () {

    Route::get('/inquiries', [SolarInquiryController::class, 'index'])->name('inquiries.index');
    Route::patch('/inquiries/{inquiry}/review', [SolarInquiryController::class, 'markReviewed'])->name('inquiries.review');

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');

    
    // Customers
Route::resource('customers', CustomerController::class)
    ->except(['show']);

Route::get('/customers/{customer}/assessment-options',
    [CustomerController::class, 'assessmentOptions'])
    ->name('customers.assessment-options');

Route::get('/customers/{customer}/assessments/{mode}',
    [AssessmentController::class, 'create'])
    ->whereIn('mode', ['regular', 'ai'])
    ->name('customers.assessment-create');

    // AI Assessment
    Route::get('/assessments', [AssessmentController::class, 'index'])
        ->name('assessments.index');

    Route::get('/assessments/create', [AssessmentController::class, 'createGeneral'])
        ->name('assessments.create');

    Route::post('/assessments', [AssessmentController::class, 'store'])
        ->name('assessments.store');

    Route::get('/assessments/{assessment}/bill', [AssessmentController::class, 'downloadBill'])
        ->name('assessments.bill');

    // Quotations
    Route::get('/quotations', [QuotationController::class, 'index'])
        ->name('quotations.index');

    Route::post('/assessments/{assessment}/quotation', [QuotationController::class, 'store'])
        ->name('quotations.store');

    Route::patch('/quotations/{quotation}/decision', [QuotationController::class, 'decision'])
        ->name('quotations.decision');

    // Job Orders
    Route::get('/job-orders', [JobOrderController::class, 'index'])
        ->name('job-orders.index');

    Route::patch('/job-orders/{jobOrder}/stage', [JobOrderController::class, 'updateStage'])
        ->name('job-orders.stage');

    Route::post('/job-orders/{jobOrder}/reserve-materials', [JobOrderController::class, 'reserveMaterials'])
        ->name('job-orders.reserve');

    // Inventory
    Route::resource('inventory', InventoryController::class)
        ->except(['show']);

    // Maintenance
    Route::get('/maintenance', [MaintenanceController::class, 'index'])
        ->name('maintenance.index');

    Route::post('/maintenance', [MaintenanceController::class, 'store'])
        ->name('maintenance.store');

    Route::get('/maintenance/{maintenanceRecord}/sms', [MaintenanceController::class, 'composeSms'])
        ->name('maintenance.sms');
    Route::post('/maintenance/{maintenanceRecord}/sms', [MaintenanceController::class, 'sendSms'])
        ->name('maintenance.sms.send');

    // Profile
    Route::get('/profile', [ProfileController::class, 'edit'])
        ->name('profile.edit');

    Route::patch('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');

    Route::delete('/profile', [ProfileController::class, 'destroy'])
        ->name('profile.destroy');

        Route::post('/assessments/ai-assistance',
    [AssessmentController::class, 'aiAssistance'])
    ->name('assessments.ai-assistance');

    Route::post('/assessments/ai-assistance', [AssessmentController::class, 'aiAssistance'])
    ->name('assessments.ai-assistance');

});

require __DIR__.'/auth.php';
