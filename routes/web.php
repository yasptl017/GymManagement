<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\GymController as AdminGymController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Gym\AppointmentController;
use App\Http\Controllers\Gym\BranchController;
use App\Http\Controllers\Gym\ClientReferralController;
use App\Http\Controllers\Gym\ComboOfferController;
use App\Http\Controllers\Gym\CouponController;
use App\Http\Controllers\Gym\CurrentBranchController;
use App\Http\Controllers\Gym\DashboardController as GymDashboardController;
use App\Http\Controllers\Gym\EnquiryAnalysisController;
use App\Http\Controllers\Gym\EnquiryBulkActionController;
use App\Http\Controllers\Gym\EnquiryController;
use App\Http\Controllers\Gym\EnquiryExportController;
use App\Http\Controllers\Gym\EnquiryFollowUpController;
use App\Http\Controllers\Gym\EnquiryStageController;
use App\Http\Controllers\Gym\FollowUpBulkDeleteController;
use App\Http\Controllers\Gym\FollowUpController;
use App\Http\Controllers\Gym\FollowUpExportController;
use App\Http\Controllers\Gym\FollowUpTransferController;
use App\Http\Controllers\Gym\LookupController;
use App\Http\Controllers\Gym\MemberBirthdayController;
use App\Http\Controllers\Gym\MemberController;
use App\Http\Controllers\Gym\MembershipPlanController;
use App\Http\Controllers\Gym\NotificationController;
use App\Http\Controllers\Gym\SubscriptionController;
use App\Http\Controllers\Gym\TrainerAttendanceController;
use App\Http\Controllers\Gym\TrainerBulkActionController;
use App\Http\Controllers\Gym\TrainerController;
use App\Http\Controllers\Gym\WhatsappApiController;
use App\Http\Controllers\Gym\WhatsappSettingController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/home', HomeController::class)->name('home');
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::prefix('admin')->name('admin.')->middleware('role:super_admin')->group(function () {
        Route::get('/', AdminDashboardController::class)->name('dashboard');
        Route::get('/gyms', [AdminGymController::class, 'index'])->name('gyms.index');
    });

    Route::prefix('gym')->name('gym.')->middleware('role:gym_owner')->group(function () {
        Route::get('/', GymDashboardController::class)->name('dashboard');
        Route::get('/enquiries', [EnquiryController::class, 'index'])->name('enquiries.index');
        Route::get('/enquiries/create', [EnquiryController::class, 'create'])->name('enquiries.create');
        Route::get('/enquiries/check-mobile', [EnquiryController::class, 'checkMobile'])->name('enquiries.check-mobile');
        Route::post('/enquiries', [EnquiryController::class, 'store'])->name('enquiries.store');
        Route::get('/enquiries/export', EnquiryExportController::class)->name('enquiries.export');
        Route::get('/enquiries/analysis', EnquiryAnalysisController::class)->name('enquiries.analysis');
        Route::post('/enquiries/bulk', EnquiryBulkActionController::class)->name('enquiries.bulk');
        Route::get('/enquiries/{enquiry}/edit', [EnquiryController::class, 'edit'])->name('enquiries.edit');
        Route::put('/enquiries/{enquiry}', [EnquiryController::class, 'update'])->name('enquiries.update');
        Route::patch('/enquiries/{enquiry}/stage', EnquiryStageController::class)->name('enquiries.stage');
        Route::get('/enquiries/{enquiry}/follow-ups', [EnquiryFollowUpController::class, 'index'])->name('enquiries.follow-ups.index');
        Route::post('/enquiries/{enquiry}/follow-ups', [EnquiryFollowUpController::class, 'store'])->name('enquiries.follow-ups.store');
        Route::get('/follow-ups', [FollowUpController::class, 'index'])->name('follow-ups.index');
        Route::get('/follow-ups/export', FollowUpExportController::class)->name('follow-ups.export');
        Route::post('/follow-ups/transfer', FollowUpTransferController::class)->name('follow-ups.transfer');
        Route::delete('/follow-ups', FollowUpBulkDeleteController::class)->name('follow-ups.destroy');
        Route::get('/lookups/enquiries', [LookupController::class, 'enquiries'])->name('lookups.enquiries');
        Route::get('/lookups/members', [LookupController::class, 'members'])->name('lookups.members');
        Route::get('/members', [MemberController::class, 'index'])->name('members.index');
        Route::get('/members/create', [MemberController::class, 'create'])->name('members.create');
        Route::get('/members/referrals', ClientReferralController::class)->name('members.referrals');
        Route::get('/members/birthdays', [MemberBirthdayController::class, 'index'])->name('members.birthdays');
        Route::get('/members/birthdays/export', [MemberBirthdayController::class, 'export'])->name('members.birthdays.export');
        Route::post('/members', [MemberController::class, 'store'])->name('members.store');
        Route::get('/members/quick-create', [MemberController::class, 'quickCreate'])->name('members.quick-create');
        Route::post('/members/quick', [MemberController::class, 'quickStore'])->name('members.quick-store');
        Route::get('/membership-plans', [MembershipPlanController::class, 'index'])->name('membership-plans.index');
        Route::get('/membership-plans/create', [MembershipPlanController::class, 'create'])->name('membership-plans.create');
        Route::post('/membership-plans', [MembershipPlanController::class, 'store'])->name('membership-plans.store');
        Route::get('/coupons', [CouponController::class, 'index'])->name('coupons.index');
        Route::get('/coupons/create', [CouponController::class, 'create'])->name('coupons.create');
        Route::post('/coupons', [CouponController::class, 'store'])->name('coupons.store');
        Route::get('/combo-offers', [ComboOfferController::class, 'index'])->name('combo-offers.index');
        Route::get('/combo-offers/create', [ComboOfferController::class, 'create'])->name('combo-offers.create');
        Route::post('/combo-offers', [ComboOfferController::class, 'store'])->name('combo-offers.store');
        Route::get('/appointments', [AppointmentController::class, 'index'])->name('appointments.index');
        Route::post('/appointments', [AppointmentController::class, 'store'])->name('appointments.store');
        Route::put('/appointments/{appointment}', [AppointmentController::class, 'update'])->name('appointments.update');
        Route::delete('/appointments/{appointment}', [AppointmentController::class, 'destroy'])->name('appointments.destroy');
        Route::get('/notifications/send', [NotificationController::class, 'create'])->name('notifications.create');
        Route::post('/notifications/send', [NotificationController::class, 'store'])->middleware('throttle:20,1')->name('notifications.store');
        Route::get('/notifications/whatsapp', [WhatsappSettingController::class, 'edit'])->name('notifications.whatsapp.edit');
        Route::put('/notifications/whatsapp', [WhatsappSettingController::class, 'update'])->name('notifications.whatsapp.update');
        Route::get('/notifications/whatsapp-api', [WhatsappApiController::class, 'edit'])->name('notifications.whatsapp-api.edit');
        Route::put('/notifications/whatsapp-api', [WhatsappApiController::class, 'update'])->name('notifications.whatsapp-api.update');
        Route::post('/notifications/whatsapp-api/verify', [WhatsappApiController::class, 'verify'])->middleware('throttle:10,1')->name('notifications.whatsapp-api.verify');
        Route::post('/notifications/whatsapp-api/test', [WhatsappApiController::class, 'test'])->middleware('throttle:10,1')->name('notifications.whatsapp-api.test');
        Route::get('/subscriptions', [SubscriptionController::class, 'index'])->name('subscriptions.index');
        Route::get('/subscriptions/export', [SubscriptionController::class, 'export'])->name('subscriptions.export');
        Route::get('/trainers', [TrainerController::class, 'index'])->name('trainers.index');
        Route::get('/trainers/create', [TrainerController::class, 'create'])->name('trainers.create');
        Route::post('/trainers', [TrainerController::class, 'store'])->name('trainers.store');
        Route::post('/trainers/bulk', TrainerBulkActionController::class)->name('trainers.bulk');
        Route::get('/trainers/{trainer}', [TrainerController::class, 'show'])->name('trainers.show');
        Route::get('/trainers/{trainer}/edit', [TrainerController::class, 'edit'])->name('trainers.edit');
        Route::put('/trainers/{trainer}', [TrainerController::class, 'update'])->name('trainers.update');
        Route::get('/trainers/{trainer}/photo', [TrainerController::class, 'photo'])->name('trainers.photo');
        Route::delete('/trainers/{trainer}/attendances', [TrainerAttendanceController::class, 'destroy'])->name('trainers.attendances.destroy');
        Route::get('/branches', [BranchController::class, 'index'])->name('branches.index');
        Route::put('/current-branch', [CurrentBranchController::class, 'update'])->name('current-branch.update');
    });
});
