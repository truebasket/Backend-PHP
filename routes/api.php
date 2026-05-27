<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Public Routes (No Authentication Required)
Route::prefix('auth')->group(function () {
    // Password based authentication - User/Customer

    Route::post('send-otp', 'App\Http\Controllers\Auth\AuthController@sendOtp');
    Route::post('verify-otp', 'App\Http\Controllers\Auth\AuthController@verifyOtp');
    Route::post('set-name', 'App\Http\Controllers\Auth\AuthController@setName');
    Route::post('resend-otp', 'App\Http\Controllers\Auth\AuthController@resendOtp');
});

// Partner Public Routes (No Authentication Required)
Route::prefix('partner/auth')->group(function () {
    // Password based authentication - Partner/Maid
    
    Route::post('send-otp', 'App\Http\Controllers\Partner\PartnerAuthController@sendOtp');
    Route::post('verify-otp', 'App\Http\Controllers\Partner\PartnerAuthController@verifyOtp');
    Route::post('set-name', 'App\Http\Controllers\Partner\PartnerAuthController@setName');
    Route::post('resend-otp', 'App\Http\Controllers\Partner\PartnerAuthController@resendOtp');
});

// Location Search & Service Area (No authentication for now, can be protected later)
Route::prefix('location')->group(function () {
    Route::get('search', 'App\Http\Controllers\Location\LocationController@search');
    Route::get('by-coordinates', 'App\Http\Controllers\Location\LocationController@getByCoordinates');
    Route::post('check-service-area', 'App\Http\Controllers\Location\LocationController@checkServiceArea');
    Route::get('service-areas', 'App\Http\Controllers\Location\LocationController@getServiceAreas');
});

// Chat & Tickets (User or Partner authentication)
Route::middleware('verify.user_or_partner.token')->group(function () {
    // Chat System - Create or Get (Supports both user and partner tokens)
    Route::post('chats/create-or-get', 'App\Http\Controllers\Chat\ChatController@createOrGet');

    // Tickets
    Route::post('tickets', 'App\Http\Controllers\Ticket\TicketController@store');
    Route::get('tickets', 'App\Http\Controllers\Ticket\TicketController@index');
});

// Home Screen — Banners & FAQs
Route::get('home', 'App\Http\Controllers\Home\HomeController@index');

// Protected Routes (Authentication Required)
Route::middleware('verify.api.token')->group(function () {
    // Authentication
    Route::prefix('auth')->group(function () {
        Route::post('logout', 'App\Http\Controllers\Auth\AuthController@logout');
    });

    // User Profile
    Route::prefix('user')->group(function () {
        Route::get('profile', 'App\Http\Controllers\User\UserController@getProfile');
        Route::put('profile', 'App\Http\Controllers\User\UserController@updateProfile');
        Route::post('profile/photo', 'App\Http\Controllers\User\UserController@uploadProfilePhoto');
        
        // Addresses
        Route::get('addresses', 'App\Http\Controllers\Address\AddressController@index');
        Route::post('addresses', 'App\Http\Controllers\Address\AddressController@store');
        Route::get('addresses/{address_id}', 'App\Http\Controllers\Address\AddressController@show');
        Route::put('addresses/{address_id}', 'App\Http\Controllers\Address\AddressController@update');
        Route::delete('addresses/{address_id}', 'App\Http\Controllers\Address\AddressController@destroy');

        // Members (Booking for someone else - friends/relatives)
        Route::get('members', 'App\Http\Controllers\User\UserMemberController@index');
        Route::post('members', 'App\Http\Controllers\User\UserMemberController@store');
        Route::get('members/{member_id}', 'App\Http\Controllers\User\UserMemberController@show');
        Route::put('members/{member_id}', 'App\Http\Controllers\User\UserMemberController@update');
        Route::delete('members/{member_id}', 'App\Http\Controllers\User\UserMemberController@destroy');

        // Member Addresses (Specific addresses for each member)
        Route::get('members/{member_id}/addresses', 'App\Http\Controllers\User\MemberAddressController@index');
        Route::post('members/{member_id}/addresses', 'App\Http\Controllers\User\MemberAddressController@store');
        Route::get('members/{member_id}/addresses/{address_id}', 'App\Http\Controllers\User\MemberAddressController@show');
        Route::put('members/{member_id}/addresses/{address_id}', 'App\Http\Controllers\User\MemberAddressController@update');
        Route::delete('members/{member_id}/addresses/{address_id}', 'App\Http\Controllers\User\MemberAddressController@destroy');
    });

    // Services
    Route::prefix('services')->group(function () {
        Route::get('/', 'App\Http\Controllers\Service\ServiceController@index');
        Route::get('{service_id}', 'App\Http\Controllers\Service\ServiceController@show');
        Route::get('{service_id}/durations', 'App\Http\Controllers\Service\ServiceController@durations');
    });

    // Cart Management
    Route::prefix('cart')->group(function () {
        Route::get('/', 'App\Http\Controllers\Cart\CartController@index');
        Route::post('add', 'App\Http\Controllers\Cart\CartController@add');
        Route::put('{cart_item_id}', 'App\Http\Controllers\Cart\CartController@update');
        Route::delete('{cart_item_id}', 'App\Http\Controllers\Cart\CartController@remove');
        Route::post('clear', 'App\Http\Controllers\Cart\CartController@clear');
    });

    // Booking Slots & Availability
    Route::prefix('bookings')->group(function () {
        Route::get('available-slots', 'App\Http\Controllers\Booking\SlotsController@available');
        Route::get('available-dates', 'App\Http\Controllers\Booking\SlotsController@availableDates');
    });

    // Bookings - Create
    Route::prefix('bookings')->group(function () {
        Route::post('instant', 'App\Http\Controllers\Booking\BookingController@instant');
        Route::post('scheduled', 'App\Http\Controllers\Booking\BookingController@scheduled');
        Route::post('recurring', 'App\Http\Controllers\Booking\BookingController@recurring');
        // List all bookings (Figma: "Your Bookings" screen)
        // Query params: booking_type=all|instant|scheduled|recurring  status_group=all|ongoing|completed|cancelled
        Route::get('/', 'App\Http\Controllers\Booking\BookingController@index');
        Route::get('{booking_id}', 'App\Http\Controllers\Booking\BookingController@show');
        Route::put('recurring/{booking_id}', 'App\Http\Controllers\Booking\BookingController@updateRecurring');
        Route::delete('{booking_id}', 'App\Http\Controllers\Booking\BookingController@destroy');
        // Rate a completed booking (shows partner's new avg rating)
        Route::post('{booking_id}/rate', 'App\Http\Controllers\Booking\BookingController@rate');
        // Get popup data before rating (date, time, address, partner info)
        Route::get('{booking_id}/rate-info', 'App\Http\Controllers\Booking\BookingController@rateInfo');
        // Book Again — returns pre-filled details of a past booking
        Route::get('{booking_id}/book-again', 'App\Http\Controllers\Booking\BookingController@bookAgain');
    });

    // Booking Flow (User side - post-booking lifecycle)
    Route::prefix('bookings')->group(function () {
        // Step 1: After "Book Now" - search for nearby partner
        Route::post('{booking_id}/find-partner', 'App\Http\Controllers\Booking\BookingFlowController@findPartner');
        // Step 2: Poll booking status (finding → accepted → in_progress → completed)
        Route::get('{booking_id}/status', 'App\Http\Controllers\Booking\BookingFlowController@status');
        // Track partner live location on map
        Route::get('{booking_id}/track', 'App\Http\Controllers\Booking\BookingFlowController@track');
        // Cancel booking with reason
        Route::post('{booking_id}/cancel', 'App\Http\Controllers\Booking\BookingFlowController@cancel');
        // Add tip before payment
        Route::post('{booking_id}/tip', 'App\Http\Controllers\Booking\BookingFlowController@addTip');
        // Pay shortcut (cash only via this; upi/card use /payment/* below)
        Route::post('{booking_id}/pay', 'App\Http\Controllers\Booking\BookingFlowController@pay');

        // Razorpay Payment Flow (UPI / Card)
        Route::post('{booking_id}/payment/create-order', 'App\Http\Controllers\Payment\PaymentController@createOrder');
        Route::post('{booking_id}/payment/verify', 'App\Http\Controllers\Payment\PaymentController@verifyPayment');
        // Cash Payment
        Route::post('{booking_id}/payment/cash', 'App\Http\Controllers\Payment\PaymentController@cashPayment');
    });

    // Coupons
    Route::prefix('coupons')->group(function () {
        Route::get('/', 'App\Http\Controllers\Coupon\CouponController@index');
        Route::get('view', 'App\Http\Controllers\Coupon\CouponController@myCoupons');
        Route::post('validate', 'App\Http\Controllers\Coupon\CouponController@validate');
    });

    // Chat System
    Route::prefix('chats')->group(function () {
        Route::get('/', 'App\Http\Controllers\Chat\ChatController@index');
        Route::get('unread-count', 'App\Http\Controllers\Chat\ChatController@unreadCount');
        Route::get('{chat_id}/messages', 'App\Http\Controllers\Chat\ChatController@getMessages');
        Route::post('{chat_id}/messages', 'App\Http\Controllers\Chat\ChatController@sendMessage');
    });

    // Maids/Service Providers
    // Route::prefix('maids')->group(function () {
    //     Route::get('/', 'App\Http\Controllers\Maid\MaidController@index');
    //     Route::get('{id}', 'App\Http\Controllers\Maid\MaidController@show');
    //     Route::post('{id}/reviews', 'App\Http\Controllers\Maid\MaidController@addReview');
    // });

    // Bookings/Hirings
    // Route::prefix('bookings')->group(function () {
    //     Route::get('/', 'App\Http\Controllers\Booking\BookingController@index');
    //     Route::post('/', 'App\Http\Controllers\Booking\BookingController@store');
    //     Route::get('{id}', 'App\Http\Controllers\Booking\BookingController@show');
    //     Route::put('{id}', 'App\Http\Controllers\Booking\BookingController@update');
    //     Route::delete('{id}', 'App\Http\Controllers\Booking\BookingController@cancel');
    // });

    // Ratings & Reviews
    // Route::prefix('reviews')->group(function () {
    //     Route::get('/', 'App\Http\Controllers\Review\ReviewController@index');
    //     Route::post('/', 'App\Http\Controllers\Review\ReviewController@store');
    //     Route::put('{id}', 'App\Http\Controllers\Review\ReviewController@update');
    //     Route::delete('{id}', 'App\Http\Controllers\Review\ReviewController@destroy');
    // });

    // Favorites
    // Route::prefix('favorites')->group(function () {
    //     Route::get('/', 'App\Http\Controllers\Favorite\FavoriteController@index');
    //     Route::post('{maidId}', 'App\Http\Controllers\Favorite\FavoriteController@store');
    //     Route::delete('{maidId}', 'App\Http\Controllers\Favorite\FavoriteController@destroy');
    // });

    // Payments
    // Route::prefix('payments')->group(function () {
    //     Route::post('/', 'App\Http\Controllers\Payment\PaymentController@store');
    //     Route::get('{id}', 'App\Http\Controllers\Payment\PaymentController@show');
    //     Route::get('history', 'App\Http\Controllers\Payment\PaymentController@history');
    // });

    // Notifications
    // Route::prefix('notifications')->group(function () {
    //     Route::get('/', 'App\Http\Controllers\Notification\NotificationController@index');
    //     Route::put('{id}/read', 'App\Http\Controllers\Notification\NotificationController@markAsRead');
    //     Route::delete('{id}', 'App\Http\Controllers\Notification\NotificationController@destroy');
    // });
});

// Partner Protected Routes (Authentication Required)
Route::middleware('verify.partner.token')->group(function () {
    // Partner Authentication
    Route::prefix('partner/auth')->group(function () {
        Route::post('logout', 'App\Http\Controllers\Partner\PartnerAuthController@logout');
    });

    // Partner Profile
    Route::prefix('partner')->group(function () {
        Route::get('profile', 'App\Http\Controllers\Partner\PartnerProfileController@getProfile');
        Route::get('profile/overview', 'App\Http\Controllers\Partner\PartnerProfileController@getProfileOverview');
        Route::put('profile', 'App\Http\Controllers\Partner\PartnerProfileController@updateProfile');
        Route::post('profile/photo', 'App\Http\Controllers\Partner\PartnerProfileController@uploadPhoto');
        
        // Professional Details
        Route::get('professional-details', 'App\Http\Controllers\Partner\PartnerProfessionalController@getProfessionalDetails');
        Route::put('professional-details', 'App\Http\Controllers\Partner\PartnerProfessionalController@updateProfessionalDetails');
        Route::post('professional-details/id-proof', 'App\Http\Controllers\Partner\PartnerProfessionalController@uploadIdProof');
        Route::post('professional-details/other-proof', 'App\Http\Controllers\Partner\PartnerProfessionalController@uploadOtherProof');
        Route::put('professional-details/emergency-contact', 'App\Http\Controllers\Partner\PartnerProfessionalController@updateEmergencyContact');
        Route::get('verification-status', 'App\Http\Controllers\Partner\PartnerProfessionalController@getVerificationStatus');
        Route::post('submit-profile', 'App\Http\Controllers\Partner\PartnerProfessionalController@submitProfile');

        // Services list (for onboarding — "What services you like to choose?")
        Route::get('services', 'App\Http\Controllers\Service\ServiceController@index');

        // Service Preferences — toggle on/off per partner
        Route::get('service-preferences', 'App\Http\Controllers\Partner\PartnerProfileController@getServicePreferences');
        Route::put('service-preferences', 'App\Http\Controllers\Partner\PartnerProfileController@updateServicePreferences');

        // Bank Account Details
        Route::get('bank-account', 'App\Http\Controllers\Partner\PartnerProfileController@getBankDetails');
        Route::put('bank-account', 'App\Http\Controllers\Partner\PartnerProfileController@updateBankDetails');

        // Help & Support
        Route::get('help-support', 'App\Http\Controllers\Partner\PartnerSupportController@getHelpSupport');

        // Support Chat (Support Assistant)
        Route::get('support/chat', 'App\Http\Controllers\Partner\PartnerSupportController@getChatMessages');
        Route::post('support/chat', 'App\Http\Controllers\Partner\PartnerSupportController@sendMessage');
        
        // Dashboard/Homepage
        Route::get('dashboard', 'App\Http\Controllers\Partner\PartnerDashboardController@getDashboard');
        Route::get('earnings', 'App\Http\Controllers\Partner\PartnerDashboardController@getEarningsOverview');
        Route::get('earnings/recent-payments', 'App\Http\Controllers\Partner\PartnerDashboardController@getRecentPayments');
        Route::get('job-requests', 'App\Http\Controllers\Partner\PartnerDashboardController@getJobRequests');
        Route::get('upcoming-jobs', 'App\Http\Controllers\Partner\PartnerDashboardController@getUpcomingJobs');
        Route::post('job-requests/{booking_id}/accept', 'App\Http\Controllers\Partner\PartnerDashboardController@acceptJobRequest');
        Route::post('job-requests/{booking_id}/reject', 'App\Http\Controllers\Partner\PartnerDashboardController@rejectJobRequest');
        Route::get('earnings-today', 'App\Http\Controllers\Partner\PartnerDashboardController@getEarningsToday');

        // Partner Booking Flow
        Route::put('location', 'App\Http\Controllers\Partner\PartnerBookingController@updateLocation');
        Route::get('bookings/nearby', 'App\Http\Controllers\Partner\PartnerBookingController@nearbyJobs');
        Route::get('bookings/my-jobs', 'App\Http\Controllers\Partner\PartnerBookingController@myJobs');
        Route::get('bookings/{booking_id}/invoice', 'App\Http\Controllers\Partner\PartnerBookingController@invoiceDownload');
        Route::get('bookings/{booking_id}', 'App\Http\Controllers\Partner\PartnerBookingController@show');
        Route::post('bookings/{booking_id}/accept', 'App\Http\Controllers\Partner\PartnerBookingController@accept');
        Route::post('bookings/{booking_id}/reject', 'App\Http\Controllers\Partner\PartnerBookingController@reject');
        Route::post('bookings/{booking_id}/verify-pin', 'App\Http\Controllers\Partner\PartnerBookingController@verifyPin');
        Route::post('bookings/{booking_id}/complete', 'App\Http\Controllers\Partner\PartnerBookingController@complete');

        // Chat System
        Route::prefix('chats')->group(function () {
            Route::get('/', 'App\Http\Controllers\Chat\ChatController@indexForPartner');
            Route::get('unread-count', 'App\Http\Controllers\Chat\ChatController@unreadCountForPartner');
            Route::get('{chat_id}/messages', 'App\Http\Controllers\Chat\ChatController@getMessagesForPartner');
            Route::post('{chat_id}/messages', 'App\Http\Controllers\Chat\ChatController@sendMessageForPartner');
        });
    });
});

// Admin Routes
require __DIR__ . '/admin.php';
