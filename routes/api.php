<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\StripeController;
use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AgentController;

Route::controller(AuthController::class)->group(function()
{
    Route::post('signup','signup');
    Route::post('login','login');
    Route::post('forgot/password','forgotPassword');
    Route::post('agent/forgot/password','agentForgotPassword');
    Route::post('otp/verify','otpVerify');
    Route::post( 'social/login', 'socialLogin' );
    Route::post('contactus','contactUs');
    Route::post('resend/otp','resendOtp');
    Route::post('agent/login','agentLogin');
    
    Route::post('update/exchange/rate','updateExchangeRate');
});

Route::controller(StripeController::class)->group(function()
{
    Route::post('stripe/webhook','stripeWebhook');
    Route::get('stripe/refresh-onboarding','stripeRefreshOnboarding');
    Route::get('stripe/return-onboarding','stripeReturnOnboarding');
});

Route::controller(AuthController::class)->middleware(['auth:sanctum'])->group(function()
{
   Route::post('add/phone/number','addPhoneNumber');
   Route::post('verify/mobile/otp','verifyMobileOtp'); 
   Route::post('create/profile','createProfile');
   Route::post('delete/account','deleteAccount');    
   Route::post('update/profile','updateProfile');
   Route::post('update/steps','updateSteps');
   Route::post('change/password','changePassword');
   Route::post('reset/password','resetPassword');
   Route::get('get/profile','getProfile');
   Route::post('logout','logout');
   
   Route::post('add/bank','addBank');
   Route::post('upload/documents','uploadDocuments');

   Route::post('create/setupintent', 'createSetupIntent');
   Route::post('contactus', 'contactUs');
   
   Route::post('get/notifications/list','getNotificationsList');
   
});

Route::controller(UserController::class)->middleware(['auth:sanctum'])->prefix('user')->group(function()
{
    Route::post('add/recipient', 'addRecipient');
    Route::get('get/recipients', 'getRecipients');
    Route::post('recipient/details', 'recipientDetails');
    Route::post('edit/recipient', 'editRecipient');
    Route::post('delete/recipient', 'deleteRecipient');
    
    Route::post('wallet/transactions', 'walletTransactions');
    
    Route::get('scan-pay/qr', 'scanPayQr');
    Route::post('scan-pay/preview', 'scanPayPreview');
    Route::post('scan-pay/payment', 'scanPay');
    
    Route::post('pay-to-mobile', 'payToMobile');
    Route::post('transfer-to-bank', 'transferToBank');
    
    Route::post('find-user', 'findUser');
    Route::post('create/manual/transaction', 'createManualTransaction');
    
});

Route::controller(StripeController::class)->middleware(['auth:sanctum'])->prefix('user')->group(function()
{
    Route::get('cards/list', 'cardsList');
    Route::post('set/default/card', 'setDefaultCard');
    Route::post('card/delete', 'deleteCard');
   
    Route::get('get/bank/accounts','getBankAccounts');
    Route::post('set/default/bank','setDefaultBank');
    Route::post('delete/bank','deleteBankAccount');
    Route::post('create/onboarding/link','createOnboardingLink');
    
    Route::post('stripe/account/details','stripeAccountDetails');
    Route::post('wallet/topup', 'walletTopup');
    
});

Route::controller(AgentController::class)->middleware(['auth:sanctum'])->prefix('agent')->group(function()
{
    Route::post('dashboard', 'dashboard');
    Route::post('incoming/transfers', 'incomingTransfers');
    Route::post('transaction/complete', 'transactionComplete');
    Route::post('fund/transfers', 'fundTransfers');
    Route::post('agent/fund/transfers', 'agentFundTransfers');
    Route::post('create/fund/transaction', 'createFundTransaction');
    Route::post('create/agent/fund/transaction', 'createAgentFundTransaction');
    Route::post('report/analytics', 'reportAnalytics');
    Route::post('settlement/tracking', 'settlementTracking');
    Route::post('find-user', 'findUser');
    Route::post('wallet/transactions', 'walletTransactions');
    Route::post('transfer/history', 'transferHistory');
    Route::post('transfer/details', 'transferDetails');
    Route::post('export/transfer/history', 'exportTransferHistory');
    
});

Route::controller(StripeController::class)->middleware(['auth:sanctum'])->prefix('agent')->group(function()
{
    Route::get('cards/list', 'cardsList');
    Route::post('set/default/card', 'setDefaultCard');
    Route::post('card/delete', 'deleteCard');
   
    // Route::get('get/bank/accounts','getBankAccounts');
    // Route::post('set/default/bank','setDefaultBank');
    // Route::post('delete/bank','deleteBankAccount');
    // Route::post('create/onboarding/link','createOnboardingLink');
    
    // Route::post('stripe/account/details','stripeAccountDetails');
    Route::post('wallet/topup', 'walletTopup');
    
});

Route::controller(AdminController::class)->prefix('admin')->group(function()
{
    Route::post('login','login');
    Route::post('forgot/password','forgotPassword');
    Route::post('otp/verify','otpVerify');
});

Route::controller(AdminController::class)->middleware(['auth:sanctum'])->prefix('admin')->group(function()
{
    
    Route::post('logout','logout');
    Route::get('get/profile','getProfile');
    Route::post('reset/password','resetPassword');
    Route::post('update/profile','updateProfile');
    Route::post('change/password','changePassword');
    
    
    Route::post('create/agent','createAgent');
    Route::post('get/agent','agentList');
    Route::post('users/list','usersList');
    Route::post('user/details','userDetails');
    Route::post('change/user/status','changeUserStatus');
    Route::post('change/verification/status','changeVerificationStatus');
    Route::post('payment/management', 'paymentManagement');
    Route::post('report/management', 'reportManagement');
    
});







