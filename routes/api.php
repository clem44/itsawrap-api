<?php

use App\Http\Controllers\Api\AllergenController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BranchController;
use App\Http\Controllers\Api\BundleController;
use App\Http\Controllers\Api\CashSessionController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\CustomerOrderController;
use App\Http\Controllers\Api\CustomerProfileController;
use App\Http\Controllers\Api\CustomerRewardController;
use App\Http\Controllers\Api\DeliveryWindowTodayController;
use App\Http\Controllers\Api\DriverDeliveryController;
use App\Http\Controllers\Api\GuestCustomerController;
use App\Http\Controllers\Api\GuestMenuController;
use App\Http\Controllers\Api\GuestOrderController;
use App\Http\Controllers\Api\GuestRegistrationController;
use App\Http\Controllers\Api\GuestSettingController;
use App\Http\Controllers\Api\GuestSliderController;
use App\Http\Controllers\Api\IngredientController;
use App\Http\Controllers\Api\ItemController;
use App\Http\Controllers\Api\ItemOptionController;
use App\Http\Controllers\Api\ItemOptionValueController;
use App\Http\Controllers\Api\MealDealController;
use App\Http\Controllers\Api\OfferController;
use App\Http\Controllers\Api\OptionController;
use App\Http\Controllers\Api\OptionDependencyController;
use App\Http\Controllers\Api\OptionValueController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\OrderItemController;
use App\Http\Controllers\Api\OrderReferralRewardController;
use App\Http\Controllers\Api\OrderRewardController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\PopularCategoryItemsController;
use App\Http\Controllers\Api\PushSubscriptionController;
use App\Http\Controllers\Api\ReferralCodeController;
use App\Http\Controllers\Api\RewardProgramController;
use App\Http\Controllers\Api\SettingController;
use App\Http\Controllers\Api\StatusController;
use App\Http\Controllers\Api\StoreStatusController;
use App\Http\Controllers\Api\TaxController;
use App\Http\Controllers\Api\TipController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\WithdrawalController;
use Illuminate\Support\Facades\Route;

// Public routes
Route::post('/login', [AuthController::class, 'login']);

Route::prefix('guest')->group(function () {
    Route::get('/settings/{key}', GuestSettingController::class);
    Route::get('/sliders/{slug}', [GuestSliderController::class, 'show']);
    Route::middleware('throttle:guest-menu')->get('/menu', GuestMenuController::class);
    Route::middleware('throttle:guest-menu')->get('/ingredients', [IngredientController::class, 'guestIndex']);
    Route::middleware('throttle:guest-menu')->get('/ingredients/{ingredient}', [IngredientController::class, 'guestShow']);
    Route::middleware('throttle:guest-menu')->get('/allergens', [AllergenController::class, 'guestIndex']);
    Route::middleware('throttle:guest-menu')->get('/allergens/{allergen}', [AllergenController::class, 'guestShow']);
    Route::middleware('throttle:guest-menu')->get('/categories/{category}/popular-items', PopularCategoryItemsController::class);
    Route::middleware('throttle:guest-delivery-windows')->get('/delivery-windows/today', DeliveryWindowTodayController::class);
    Route::middleware('throttle:guest-store-status')->get('/store-status', StoreStatusController::class);
    Route::get('/bundles', [BundleController::class, 'index']);
    Route::get('/meal-deals', [MealDealController::class, 'index']);
    Route::post('/meal-deals/quote', [MealDealController::class, 'quote']);
    Route::get('/offers', [OfferController::class, 'index']);
    Route::middleware('throttle:guest-customer')->post('/customers', [GuestCustomerController::class, 'store']);
    Route::middleware('throttle:guest-order')->post('/orders', [GuestOrderController::class, 'store']);
    Route::middleware('throttle:guest-order-lookup')->get('/orders/{number}', [GuestOrderController::class, 'show']);
    Route::middleware('throttle:guest-register')->post('/register', [GuestRegistrationController::class, 'store']);
});

// Authenticated routes shared by every role (staff and customers alike)
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);
    Route::get('/ingredients', [IngredientController::class, 'index']);
    Route::get('/ingredients/{ingredient}', [IngredientController::class, 'show']);
    Route::get('/allergens', [AllergenController::class, 'index']);
    Route::get('/allergens/{allergen}', [AllergenController::class, 'show']);
    Route::get('/items', [ItemController::class, 'index']);
    Route::get('/items/{item}', [ItemController::class, 'show']);
    Route::get('/categories/{category}/popular-items', PopularCategoryItemsController::class);
    Route::post('/push-subscriptions', [PushSubscriptionController::class, 'store']);
    Route::delete('/push-subscriptions/{pushSubscription}', [PushSubscriptionController::class, 'destroy']);
    Route::middleware('staff-or-driver')->get('/statuses', [StatusController::class, 'index']);
    Route::middleware('staff-or-driver')->get('/delivery-windows/today', DeliveryWindowTodayController::class);
    Route::middleware('staff-or-driver')->get('/delivery-windows/{deliveryWindow}/orders', [DriverDeliveryController::class, 'windowOrders']);
});

// Customer self-service routes — identity resolved from the token, never from a route parameter
Route::middleware(['auth:sanctum', 'customer'])->prefix('me')->group(function () {
    // Orders require a branch_id (see StoreCustomerOrderRequest), but the
    // only other branches route is staff-gated — customers had no way to
    // discover a valid id at all. BranchController::index exposes nothing
    // beyond name/address/phone/active, so it's safe to reuse here as-is.
    Route::get('/branches', [BranchController::class, 'index']);
    Route::get('/profile', [CustomerProfileController::class, 'show']);
    Route::patch('/profile', [CustomerProfileController::class, 'update']);
    Route::put('/password', [CustomerProfileController::class, 'updatePassword']);
    Route::get('/rewards', [CustomerRewardController::class, 'me']);
    Route::get('/offers', [OfferController::class, 'index']);
    Route::get('/bundles', [BundleController::class, 'index']);
    Route::get('/meal-deals', [MealDealController::class, 'index']);
    Route::post('/meal-deals/quote', [MealDealController::class, 'quote']);
    Route::get('/referral-code', [ReferralCodeController::class, 'show']);
    Route::get('/delivery-windows/today', DeliveryWindowTodayController::class);
    Route::post('/orders', [CustomerOrderController::class, 'store']);
    Route::get('/orders', [CustomerOrderController::class, 'index']);
    Route::get('/orders/{number}', [CustomerOrderController::class, 'show']);
});

// Delivery workflow routes for staff and drivers; retain the existing URL prefix for mobile clients.
Route::middleware(['auth:sanctum', 'staff-or-driver'])->prefix('driver')->group(function () {
    Route::get('/team', [DriverDeliveryController::class, 'team']);
    Route::get('/delivery-windows', [DriverDeliveryController::class, 'windows']);
    Route::post('/delivery-windows/{deliveryWindow}/claim', [DriverDeliveryController::class, 'claim']);
    Route::get('/deliveries', [DriverDeliveryController::class, 'index']);
    Route::get('/deliveries/{delivery}', [DriverDeliveryController::class, 'show']);
    Route::patch('/deliveries/{delivery}/status', [DriverDeliveryController::class, 'updateStatus']);
    Route::post('/deliveries/{delivery}/payments', [DriverDeliveryController::class, 'storePayment']);
});

// Staff-only (POS / admin) routes
Route::middleware(['auth:sanctum', 'staff'])->group(function () {
    Route::get('/users/username-exists', [UserController::class, 'usernameExists']);
    Route::get('/users/email-exists', [UserController::class, 'emailExists']);
    Route::get('/users/{role}', [UserController::class, 'byRole'])
        ->where('role', '[A-Za-z][A-Za-z0-9_-]*');
    Route::apiResource('users', UserController::class);
    Route::apiResource('categories', CategoryController::class);
    Route::post('/items/{item}/options', [ItemController::class, 'syncOptions']);
    Route::apiResource('items', ItemController::class)->except(['index', 'show']);
    Route::get('/bundles', [BundleController::class, 'index']);
    Route::apiResource('options', OptionController::class);
    Route::apiResource('option-values', OptionValueController::class);
    Route::apiResource('item-options', ItemOptionController::class);
    Route::apiResource('item-option-values', ItemOptionValueController::class);
    Route::apiResource('item_options', ItemOptionController::class);
    Route::apiResource('item_option_values', ItemOptionValueController::class);
    Route::apiResource('option_dependencies', OptionDependencyController::class);
    Route::apiResource('taxes', TaxController::class);
    Route::get('/rewards/programs', [RewardProgramController::class, 'index']);
    Route::get('/customers/{customer}/rewards', [CustomerRewardController::class, 'show']);
    Route::apiResource('customers', CustomerController::class);
    Route::get('/sessions/current', [CashSessionController::class, 'current']);
    Route::post('/sessions/{cashSession}/close', [CashSessionController::class, 'close']);
    Route::patch('/sessions/{cashSession}/totals', [CashSessionController::class, 'updateTotals']);
    Route::apiResource('sessions', CashSessionController::class)->only(['index', 'store', 'show']);
    Route::get('/orders/history', [OrderController::class, 'history']);
    Route::post('/orders/{order}/rewards/redeem', [OrderRewardController::class, 'store']);
    Route::post('/orders/{order}/referral-rewards/redeem', [OrderReferralRewardController::class, 'store']);
    Route::apiResource('orders', OrderController::class);
    Route::apiResource('order-items', OrderItemController::class);
    Route::apiResource('payments', PaymentController::class);
    Route::apiResource('tips', TipController::class)->only(['index', 'store', 'show', 'update', 'destroy']);
    Route::apiResource('withdrawals', WithdrawalController::class)->only(['index', 'store', 'show', 'destroy']);
    Route::get('/settings', [SettingController::class, 'index']);
    Route::get('/settings/{key}', [SettingController::class, 'show']);
    Route::put('/settings/{key}', [SettingController::class, 'update']);
    Route::post('/settings/bulk', [SettingController::class, 'bulkUpdate']);
    Route::apiResource('statuses', StatusController::class)->except(['index']);
    Route::post('/branches/{branch}/items', [BranchController::class, 'syncItems']);
    Route::apiResource('branches', BranchController::class);
});
