<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminAccountController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\AdminMaidController;
use App\Http\Controllers\Admin\AdminBookingController;
use App\Http\Controllers\Admin\AdminPaymentController;
use App\Http\Controllers\Admin\AdminCouponController;
use App\Http\Controllers\Admin\AdminComplaintController;
use App\Http\Controllers\Admin\AdminReviewController;
use App\Http\Controllers\Admin\AdminNotificationController;
use App\Http\Controllers\Admin\AdminAnalyticsController;
use App\Http\Controllers\Admin\AdminSettingsController;
use App\Http\Controllers\Admin\AdminServiceController;
use App\Http\Controllers\Admin\AdminTicketController;
use App\Http\Controllers\Admin\AdminFaqController;

Route::prefix('admin')->group(function () {
    // Auth endpoints (no middleware required for login)
    Route::post('/auth/login', [AdminAuthController::class, 'login']);
    
    // Protected admin routes
    Route::middleware('AdminTokenAuth')->group(function () {
        // Auth
        Route::post('/auth/logout', [AdminAuthController::class, 'logout']);
        
        // Admin Accounts Management
        Route::get('/accounts', [AdminAccountController::class, 'index']);
        Route::post('/accounts', [AdminAccountController::class, 'store']);
        Route::put('/accounts/{id}', [AdminAccountController::class, 'update']);
        Route::delete('/accounts/{id}', [AdminAccountController::class, 'destroy']);
        
        // User Management
        Route::get('/users', [AdminUserController::class, 'index']);
        Route::get('/users/{user_id}', [AdminUserController::class, 'show']);
        Route::get('/users/{user_id}/bookings', [AdminUserController::class, 'bookings']);
        Route::get('/users/{user_id}/payments', [AdminUserController::class, 'payments']);
        Route::put('/users/{user_id}/toggle-block', [AdminUserController::class, 'toggleBlock']);
        Route::delete('/users/{user_id}', [AdminUserController::class, 'destroy']);
        
        // Maid/Partner Management
        Route::get('/maids', [AdminMaidController::class, 'index']);
        Route::get('/maids/verifications', [AdminMaidController::class, 'verificationQueue']);
        Route::get('/maids/earnings', [AdminMaidController::class, 'earningsIndex']);
        Route::get('/maids/{maid_id}', [AdminMaidController::class, 'show']);
        Route::get('/maids/{maid_id}/verification', [AdminMaidController::class, 'verificationDetails']);
        Route::get('/maids/{maid_id}/bookings', [AdminMaidController::class, 'bookings']);
        Route::put('/maids/{maid_id}', [AdminMaidController::class, 'update']);
        Route::get('/maids/{maid_id}/earnings', [AdminMaidController::class, 'earnings']);
        Route::put('/maids/{maid_id}/verify-documents', [AdminMaidController::class, 'verifyDocuments']);
        
        // Booking Management
        Route::get('/bookings', [AdminBookingController::class, 'index']);
        Route::get('/bookings/history', [AdminBookingController::class, 'history']);
        Route::get('/bookings/analytics', [AdminBookingController::class, 'analytics']);
        Route::get('/bookings/{booking_id}', [AdminBookingController::class, 'show'])->whereNumber('booking_id');
        Route::put('/bookings/{booking_id}/cancel', [AdminBookingController::class, 'cancel'])->whereNumber('booking_id');
        Route::put('/bookings/{booking_id}/reassign', [AdminBookingController::class, 'reassign'])->whereNumber('booking_id');
        Route::put('/bookings/{booking_id}/complete', [AdminBookingController::class, 'complete'])->whereNumber('booking_id');
        
        // Payment Management
        Route::get('/payments', [AdminPaymentController::class, 'index']);
        Route::get('/payments/daily-summary', [AdminPaymentController::class, 'dailySummary']);
        Route::get('/payments/{booking_id}', [AdminPaymentController::class, 'show'])->whereNumber('booking_id');
        Route::put('/payments/{booking_id}/reconcile', [AdminPaymentController::class, 'reconcile'])->whereNumber('booking_id');
        Route::post('/payments/process-refund', [AdminPaymentController::class, 'processRefund']);
        
        // Coupon Management
        Route::get('/coupons', [AdminCouponController::class, 'index']);
        Route::post('/coupons', [AdminCouponController::class, 'store']);
        Route::get('/coupons/{coupon_id}', [AdminCouponController::class, 'show']);
        Route::put('/coupons/{coupon_id}', [AdminCouponController::class, 'update']);
        Route::delete('/coupons/{coupon_id}', [AdminCouponController::class, 'destroy']);
        
        // Complaint/Support Management
        Route::get('/complaints', [AdminComplaintController::class, 'index']);
        Route::get('/complaints/{complaint_id}', [AdminComplaintController::class, 'show']);
        Route::put('/complaints/{complaint_id}/assign', [AdminComplaintController::class, 'assign']);
        Route::put('/complaints/{complaint_id}/resolve', [AdminComplaintController::class, 'resolve']);
        Route::post('/complaints/{complaint_id}/messages', [AdminComplaintController::class, 'addMessage']);
        Route::get('/complaints/{complaint_id}/messages', [AdminComplaintController::class, 'getMessages']);

        // Ticket Management
        Route::get('/tickets', [AdminTicketController::class, 'index']);
        Route::post('/tickets/update-status', [AdminTicketController::class, 'updateStatus']);
        
        // Review Management
        Route::get('/reviews', [AdminReviewController::class, 'index']);
        Route::get('/reviews/{review_id}', [AdminReviewController::class, 'show']);
        Route::put('/reviews/{review_id}/approve', [AdminReviewController::class, 'approve']);
        Route::put('/reviews/{review_id}/reject', [AdminReviewController::class, 'reject']);
        
        // Notification Management
        Route::get('/notifications', [AdminNotificationController::class, 'index']);
        Route::put('/notifications/{notification_id}/mark-read', [AdminNotificationController::class, 'markRead']);
        
        // Analytics & Dashboard
        Route::get('/analytics/dashboard', [AdminAnalyticsController::class, 'dashboard']);
        Route::get('/analytics/growth', [AdminAnalyticsController::class, 'growth']);
        Route::get('/analytics/revenue', [AdminAnalyticsController::class, 'revenue']);
        Route::get('/analytics/bookings', [AdminAnalyticsController::class, 'bookings']);
        Route::get('/analytics/complaints', [AdminAnalyticsController::class, 'complaints']);
        
        // Service Management
        Route::get('/services', [AdminServiceController::class, 'index']);
        Route::post('/services', [AdminServiceController::class, 'store']);
        Route::get('/services/{id}', [AdminServiceController::class, 'show']);
        Route::put('/services/{id}', [AdminServiceController::class, 'update']);
        Route::put('/services/{id}/toggle-status', [AdminServiceController::class, 'toggleStatus']);
        Route::delete('/services/{id}', [AdminServiceController::class, 'destroy']);

        // FAQ Management
        Route::get('/faqs', [AdminFaqController::class, 'index']);
        Route::post('/faqs', [AdminFaqController::class, 'store']);
        Route::put('/faqs/{id}', [AdminFaqController::class, 'update']);
        Route::delete('/faqs/{id}', [AdminFaqController::class, 'destroy']);

        // Settings Management
        Route::get('/settings', [AdminSettingsController::class, 'index']);
        Route::get('/settings/{key}', [AdminSettingsController::class, 'show']);
        Route::put('/settings/{key}', [AdminSettingsController::class, 'update']);
        Route::post('/settings/bulk-update', [AdminSettingsController::class, 'bulkUpdate']);
        Route::delete('/settings/{key}', [AdminSettingsController::class, 'destroy']);
        Route::get('/settings/cache-control', [AdminSettingsController::class, 'cacheStatus']);
    });
});
