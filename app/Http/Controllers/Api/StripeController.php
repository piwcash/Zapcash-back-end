<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\Services\StripeService;
use Stripe\Stripe;
use Stripe\SetupIntent;
use Stripe\Webhook;
use Illuminate\Support\Facades\Log;
use App\Models\Transaction;
use App\Models\WalletEntrie;
use App\Models\User;

class StripeController extends Controller
{
    
    public function stripeRefreshOnboarding(Request $request)
    {
    
        try {
    
            $response = [
                "status" => parent::statusCode("success"),
                "message" => 'Please try onboarding again.',
            ];
    
        } catch (\Exception $e) {
    
            $response = [
                "status" => parent::statusCode("error"),
                "message" => $e->getMessage(),
            ];
        }
    
        return parent::sendResponse($response);
    }
    
    public function stripeReturnOnboarding(Request $request)
    {
        
        try {
            
            $response = [
                "status" => parent::statusCode("success"),
                "message" => 'Stripe onboarding completed successfully.',
            ];
    
        } catch (\Exception $e) {
            $response = [
                "status" => parent::statusCode("error"),
                "message" => $e->getMessage(),
            ];
        }
    
        return parent::sendResponse($response);
    }
    
    public function cardsList(Request $request)
    {
        try
        {   
            $user=parent::decryptToken();
            $userID=$user->id;
            
            $stripeCustomerID=$user->customer_id;
          
            $stripeService = new StripeService();
            
            $paymentMethods = $stripeService->listCustomerPaymentMethods($stripeCustomerID);
            if($paymentMethods['status']==1){
                
                $response = [
                    "data" => $paymentMethods['paymentMethods'],
                    "status" => parent::statusCode('success'),
                    "message" => __('messages.dataFound')
                ];
            
            }else{
                
                $response = [
                    "status" => parent::statusCode("error"),
                    "message" => $paymentMethods['message'],
                ];
                return parent::sendResponse($response);
            }
            
        }
        catch (\Exception $e) {
            
            $response = [
                "status" => parent::statusCode('error'),
                "message" => $e->getMessage()
            ];
        }
        
        return parent::sendResponse($response);
    }
    
    public function deleteCard(Request $request)
    {
        try
        {   
            $user=parent::decryptToken();
            $userID=$user->id;
            
            $validator = Validator::make($request->all(), [
                'payment_method_id' => ['required', 'string'],
            ]);
    
            if ($validator->fails()) {
                return parent::sendResponse([
                    'status' => parent::statusCode('error'),
                    'message' => $validator->errors()->first(),
                ]);
            }
            
            $paymentMethodID=$request->payment_method_id;
                
            $stripeService = new StripeService();
            
            $detach = $stripeService->detachPaymentMethod($paymentMethodID);
            if($detach['status']==1){
                
                $response = [
                    "status" => parent::statusCode('success'),
                    "message" => __('messages.deletedSuccess', ['name' => 'Card'])
                ];
            
            }else{
                
                $response = [
                    "status" => parent::statusCode("error"),
                    "message" => $detach['message'],
                ];
                 return parent::sendResponse($response);
            }
            
        }
        catch (\Exception $e) {
            
            $response = [
                "status" => parent::statusCode('error'),
                "message" => $e->getMessage()
            ];
        }
        
        return parent::sendResponse($response);
    }
    
    
    public function setDefaultCard(Request $request)
    {
        try
        {   
            $user = parent::decryptToken();
            $userID = $user->id;
            
            $validator = Validator::make($request->all(), [
                'payment_method_id' => ['required', 'string'],
            ]);
    
            if ($validator->fails()) {
                return parent::sendResponse([
                    'status' => parent::statusCode('error'),
                    'message' => $validator->errors()->first(),
                ]);
            }
            
            $payload['customer_id'] = $user->customer_id;
            $payload['payment_method_id'] = $request->payment_method_id;
    
            $stripeService = new StripeService();
    
            $setDefault = $stripeService->setDefaultPaymentMethod($payload);
    
            if ($setDefault['status'] == 1) {
    
                $response = [
                    "status" => parent::statusCode("success"),
                    "message" => "Default card set successfully",
                ];
    
            } else {
    
                $response = [
                    "status" => parent::statusCode("error"),
                    "message" => $setDefault['message'],
                ];
                return parent::sendResponse($response);
            }
    
        }
        catch (\Exception $e) {
    
            $response = [
                "status" => parent::statusCode('error'),
                "message" => $e->getMessage()
            ];
        }
    
        return parent::sendResponse($response);
    }
    
     public function getBankAccounts(Request $request)
    {
        try {
            
                $user = parent::decryptToken();
                
                $bankAccounts=$this->bankaccount::where('user_id',$user->id)->get();
                
                $response = [
                    "data"=>$bankAccounts,
                    "status" => parent::statusCode("success"),
                    "message" => __("messages.dataFound"),
                ];
                
        } catch (\Exception $e) {
            $response = [
                "status" => parent::statusCode("error"),
                "message" => $e->getMessage(),
            ];
        }
        return parent::sendResponse($response);
    }
    
     public function setDefaultBank(Request $request)
    {
        try {
            
                $user = parent::decryptToken();
                
                $bankAccounts=$this->bankaccount::where('user_id',$user->id)->where('id',$request->id)->first();
                if($bankAccounts){
                        
                    $stripeService = new StripeService();
                    $payload['accountID']=$user->stripe_account_id;
                    $payload['externalAccountID']=$bankAccounts->bank_id;
                    $updateExternalAccount = $stripeService->updateExternalAccount($payload);
                    
                    
                    if($updateExternalAccount['status']==1){
                        
                        $updateBankAccounts=$this->bankaccount::where('user_id',$user->id)->update(['is_default'=>0]);
                        $this->bankaccount::where('user_id',$user->id)->where('id',$request->id)->update(['is_default'=>1]);
                        
                        $response = [
                            "status" => parent::statusCode("success"),
                            "message" => __("messages.bankUpdatedSuccess"),
                        ];
                    }else{
                        $response = [
                            "status" => parent::statusCode("error"),
                            "message" => $updateExternalAccount['message'],
                        ];
                        return parent::sendResponse($response);
                    }
                        
                }else{
                
                    $response = [
                        "status" => parent::statusCode("error"),
                        "message" => __("messages.bankNotFound"),
                    ];
                }
                
        } catch (\Exception $e) {
            $response = [
                "status" => parent::statusCode("error"),
                "message" => $e->getMessage(),
            ];
        }
        return parent::sendResponse($response);
    }
    
    public function deleteBankAccount(Request $request)
    {
        try {
            
                $user = parent::decryptToken();
                
                $bankAccounts=$this->bankaccount::where('user_id',$user->id)->where('id',$request->id)->first();
                if($bankAccounts){
                    if($bankAccounts->is_default==1){
                        $response = [
                            "status" => parent::statusCode("error"),
                            "message" => __("messages.defaultBankAccount"),
                        ];
                        return parent::sendResponse($response);
                    } 
                    $stripeService = new StripeService();
                    $payload['accountID']=$user->stripe_account_id;
                    $payload['externalAccountID']=$bankAccounts->bank_id;
                    $deleteExternalAccount = $stripeService->deleteExternalAccount($payload);
                    
                    
                    if($deleteExternalAccount['status']==1){
                                               

                        $this->bankaccount::where('user_id',$user->id)->where('id',$request->id)->delete();
                        
                        $response = [
                            "status" => parent::statusCode("success"),
                            "message" => __("messages.bankDeletedSuccess"),
                        ];
                    }else{
                        $response = [
                            "status" => parent::statusCode("error"),
                            "message" => $deleteExternalAccount['message'],
                        ];
                        return parent::sendResponse($response);
                    }
                        
                }else{
                
                    $response = [
                        "status" => parent::statusCode("error"),
                        "message" => __("messages.bankNotFound"),
                    ];
                }
                
        } catch (\Exception $e) {
            $response = [
                "status" => parent::statusCode("error"),
                "message" => $e->getMessage(),
            ];
        }
        return parent::sendResponse($response);
    }
    
    public function createOnboardingLink(Request $request)
    {
        try {
            
            $user = parent::decryptToken();
            $stripeService = new StripeService();
    
            $payload = [
                'accountID'   => $user->stripe_account_id,
    
                'refresh_url' => url('api/stripe/refresh-onboarding'),
    
                'return_url'  => url('api/stripe/return-onboarding'),
            ];
    
            $response = $stripeService->createAccountLink($payload);
    
            if ($response['status'] == 1) {
    
                return response()->json([
                    'status' => 1,
                    'message' => 'Onboarding link created successfully',
                    'data' => [
                        'url' => $response['url'],
                        'expires_at' => $response['expires_at']
                    ]
                ]);
            }
    
            return response()->json([
                'status' => 0,
                'message' => $response['message']
            ], 400);
    
        } catch (\Exception $e) {
    
            return response()->json([
                'status' => 0,
                'message' => $e->getMessage()
            ], 500);
        }
    }
    
    public function stripeAccountDetails(Request $request)
    {
        try {
            
            $user = parent::decryptToken();
            $userID = $user->id;
            
            $stripeService = new StripeService();
            $array=['accountID'=>$request->stripe_account_id??$user->stripe_account_id];
            
            $getVerificationStatus = $stripeService->getVerificationStatus($array);
            
            if($getVerificationStatus['status']==1){
                $account= $getVerificationStatus['account'];
                return [
                    'verified' => $account->charges_enabled && $account->payouts_enabled,
                    'missing' => $account->requirements->currently_due,
                    'errors' => $account->requirements->errors,
                    'bank_added' => count($account->external_accounts->data) > 0,
                    'full_account_details'=>$account
                ];
            }else{
                $response = [
                    "status" => parent::statusCode("error"),
                    "message" => $getVerificationStatus['message'],
                ];
            }
            
                  
        } catch (\Exception $e) {
            $response = [
                "status" => parent::statusCode("error"),
                "message" => $e->getMessage(),
            ];
        }
        return parent::sendResponse($response);
    }
    
    // public function walletTopup(Request $request)
    // {
    //     DB::beginTransaction();
    
    //     try {
    //         $validator = Validator::make($request->all(), [
    //             'amount' => 'required|numeric|min:1',
    //             'payment_method_id' => 'required|string',
    //         ]);
    
    //         if ($validator->fails()) {
    //             DB::rollBack();
    
    //             return parent::sendResponse([
    //                 'status' => parent::statusCode('error'),
    //                 'message' => $validator->errors()->first(),
    //             ]);
    //         }
    
    //         $user = parent::decryptToken();
    //         $currency = strtoupper(env('STRIPE_CURRENCY', 'usd'));
    
    //         $transaction = Transaction::create([
    //             'sender_user_id' => $user->id,
    //             'type' => 'wallet_topup',
    //             'status' => 'pending',
    //             'send_amount' => $request->amount,
    //             'send_currency' => $currency,
    //             'receive_amount' => $request->amount,
    //             'receive_currency' => $currency,
    //             'net_amount' => $request->amount,
    //             'description' => 'Wallet topup',
    //         ]);
    
    //         $stripeService = new StripeService();
    
    //         $intent = $stripeService->createWalletTopupPaymentIntent([
    //             'amount' => $request->amount,
    //             'currency' => $currency,
    //             'customer_id' => $user->customer_id,
    //             'payment_method_id' => $request->payment_method_id,
    //             'user_id' => $user->id,
    //             'transaction_id' => $transaction->id,
    //             'transaction_no' => $transaction->transaction_no,
    //         ]);
    
    //         if ($intent['status'] == 0) {
    //             DB::rollBack();
    
    //             return parent::sendResponse([
    //                 'status' => parent::statusCode('error'),
    //                 'message' => $intent['message'],
    //             ]);
    //         }
    
    //         $transaction->update([
    //             'stripe_payment_intent_id' => $intent['payment_intent_id'],
    //             'status' => $intent['payment_status'] === 'processing' ? 'processing' : 'pending',
    //         ]);
    
    //         DB::commit();
    
    //         return parent::sendResponse([
    //             'data' => [
    //                 'transaction' => $transaction->refresh(),
    //                 'payment_intent_id' => $intent['payment_intent_id'],
    //                 'client_secret' => $intent['client_secret'],
    //                 'payment_status' => $intent['payment_status'],
    //                 'requires_action' => $intent['requires_action'],
    //                 'next_action' => $intent['next_action'],
    //             ],
    //             'status' => parent::statusCode('success'),
    //             'message' => $intent['requires_action']
    //                 ? '3D Secure verification required.'
    //                 : 'Payment intent created successfully.',
    //         ]);
    
    //     } catch (\Exception $e) {
    //         DB::rollBack();
    
    //         return parent::sendResponse([
    //             'status' => parent::statusCode('error'),
    //             'message' => $e->getMessage(),
    //         ]);
    //     }
    // }
    
    public function walletTopup(Request $request)
    {
        DB::beginTransaction();
    
        try {
            $validator = Validator::make($request->all(), [
                'amount' => 'required|numeric|min:1',
                'payment_method_id' => 'required|string',
            ]);
    
            if ($validator->fails()) {
                DB::rollBack();
    
                return parent::sendResponse([
                    'status' => parent::statusCode('error'),
                    'message' => $validator->errors()->first(),
                ]);
            }
    
            $user = parent::decryptToken();
    
            $paymentCurrency = 'USD';
            $walletCurrency = strtoupper($user->currency ?: 'USD');
    
            $paymentAmount = number_format(
                (float) $request->amount,
                2,
                '.',
                ''
            );
    
            if ($paymentCurrency === $walletCurrency) {
                $exchangeRate = '1.00000000';
            } else {
                $rate = $this->exchangerate::where(
                    'base_currency',
                    $paymentCurrency
                )
                    ->where('quote_currency', $walletCurrency)
                    ->latest('fetched_at')
                    ->value('rate');
    
                if (!$rate || (float) $rate <= 0) {
                    throw new \Exception(
                        "Exchange rate not available for {$paymentCurrency} to {$walletCurrency}"
                    );
                }
    
                $exchangeRate = number_format((float) $rate,8,'.','');
            }
    
            $walletAmount = number_format((float) $paymentAmount * (float) $exchangeRate,2,'.','');
    
            $transaction = Transaction::create([
                'sender_user_id' => $user->id,
                'type' => 'wallet_topup',
                'status' => 'pending',
    
                'send_amount' => $paymentAmount,
                'send_currency' => $paymentCurrency,
    
                'receive_amount' => $walletAmount,
                'receive_currency' => $walletCurrency,
    
                'exchange_rate' => $exchangeRate,
                'net_amount' => $walletAmount,
                'description' => 'Wallet topup',
            ]);
    
            $stripeService = new StripeService();
    
            $intent = $stripeService->createWalletTopupPaymentIntent([
                'amount' => $paymentAmount,
                'currency' => $paymentCurrency,
                'customer_id' => $user->customer_id,
                'payment_method_id' => $request->payment_method_id,
                'user_id' => $user->id,
                'transaction_id' => $transaction->id,
                'transaction_no' => $transaction->transaction_no,
            ]);
    
            if ($intent['status'] == 0) {
                DB::rollBack();
    
                return parent::sendResponse([
                    'status' => parent::statusCode('error'),
                    'message' => $intent['message'],
                ]);
            }
    
            $transaction->update([
                'stripe_payment_intent_id' => $intent['payment_intent_id'],
                'status' => $intent['payment_status'] === 'processing'? 'processing' : 'pending',
            ]);
            
            $updateUser=$this->user::where('id',$user->id)->first();
            $updateUser->increment('wallet_amount', $walletAmount);
            
            DB::commit();
    
            return parent::sendResponse([
                'data' => [
                    'transaction' => $transaction->refresh(),
                    'payment_intent_id' => $intent['payment_intent_id'],
                    'client_secret' => $intent['client_secret'],
                    'payment_status' => $intent['payment_status'],
                    'requires_action' => $intent['requires_action'],
                    'next_action' => $intent['next_action'],
                    'payment_amount' => $paymentAmount,
                    'payment_currency' => $paymentCurrency,
                    'wallet_amount' => $walletAmount,
                    'wallet_currency' => $walletCurrency,
                    'exchange_rate' => $exchangeRate,
                ],
                'status' => parent::statusCode('success'),
                'message' => $intent['requires_action']
                    ? '3D Secure verification required.'
                    : 'Payment intent created successfully.',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
    
            return parent::sendResponse([
                'status' => parent::statusCode('error'),
                'message' => $e->getMessage(),
            ]);
        }
    }
    
    public function stripeWebhook(Request $request)
    {
        try {
    
            Stripe::setApiKey(config('app.stripe_secret_key'));
    
            $payload = file_get_contents('php://input');
    
            $sigHeader = $request->header(
                'Stripe-Signature'
            );
    
            $event = null;
    
            $secrets = [
    
                config('app.stripe_webhook_secret'),
    
                config(
                    'app.stripe_webhook_secret_connect'
                ),
            ];
    
            foreach ($secrets as $secret) {
    
                if (
                    !is_string($secret) ||
                    trim($secret) === ''
                ) {
                    continue;
                }
    
                try {
    
                    $event = Webhook::constructEvent(
    
                        $payload,
    
                        $sigHeader,
    
                        trim($secret)
                    );
    
                    break;
    
                } catch (\Stripe\Exception\SignatureVerificationException $e) {
    
                    Log::warning(
                        'Stripe signature mismatch',
                        [
                            'error'
                                => $e->getMessage()
                        ]
                    );
    
                } catch (\UnexpectedValueException $e) {
    
                    Log::error(
                        'Stripe invalid payload',
                        [
                            'error'
                                => $e->getMessage()
                        ]
                    );
    
                    return response()->json([
                        'status' => false,
                        'message'
                            => 'Invalid payload'
                    ], 400);
                }
            }
    
            if (!$event) {
    
                return response()->json([
    
                    'status' => false,
    
                    'message'
                        => 'Invalid signature'
                ], 400);
            }
    
            Log::info(
                'Stripe Webhook Event: ' .
                $event->type
            );
    
            switch ($event->type) {
    
                case 'payment_intent.succeeded':
                
                    $paymentIntent = $event->data->object;
                    $metadata = $paymentIntent->metadata;
                
                    if (($metadata->flow ?? null) === 'wallet_topup') {
                
                        $transaction = Transaction::where('id', $metadata->transaction_id)
                            ->where('type', 'wallet_topup')
                            ->first();
                
                        if (!$transaction || $transaction->status === 'success') {
                            break;
                        }
                
                        $updated = Transaction::where('id', $transaction->id)
                            ->where('status', '!=', 'success')
                            ->update([
                                'status' => 'success',
                                'stripe_payment_intent_id' => $paymentIntent->id,
                                'completed_at' => now(),
                            ]);
                
                        if (!$updated) {
                            break;
                        }
                
                        $user = User::find($transaction->sender_user_id);
                
                        if (!$user) {
                            break;
                        }
                
                        // $amount = $transaction->send_amount;
                        // $currency = $transaction->send_currency;
                        
                        $amount = $transaction->receive_amount;
                        $currency = $transaction->receive_currency;
                
                        $user->increment('wallet_amount', $amount);
                
                        $senderEntriecCreate=WalletEntrie::firstOrCreate(
                            [
                                'transaction_id' => $transaction->id,
                                'direction' => 'added',
                            ],
                            [
                                'user_id' => $user->id,
                                'note' => 'Wallet balance added',
                                'amount' => $amount,
                                'currency' => $currency,
                            ]
                        );
                        
                        $notificationArr=['sender_id'=>$user->id,'receiver_id'=>$user->id,'transaction_id'=>$senderEntriecCreate->id,'message'=>"You have added ".$amount." ".$currency." to your wallet",'type'=>"money_added"];
                        $this->sendNotification('notification',$notificationArr);
                    }
                
                break;
    
                case 'payment_intent.payment_failed':
    
                    $paymentIntent = $event->data->object;
                    $metadata = $paymentIntent->metadata;
                    
                    if (($metadata->flow ?? null) === 'wallet_topup') {
                        Transaction::where('id', $metadata->transaction_id)
                            ->where('status', '!=', 'success')
                            ->update([
                                'status' => 'failed',
                                'stripe_payment_intent_id' => $paymentIntent->id,
                            ]);
                    }
    
                break;
    
                case 'account.updated':
    
                    $account
                        = $event->data->object;
    
                    $isFullyVerified =
    
                        $account
                            ->details_submitted &&
    
                        $account
                            ->charges_enabled &&
    
                        $account
                            ->payouts_enabled &&
    
                        empty(
                            $account
                                ->requirements
                                ->currently_due
                        ) &&
    
                        empty(
                            $account
                                ->requirements
                                ->past_due
                        );
    
                    $user = $this->user::where(
    
                        'stripe_account_id',
    
                        $account->id
    
                    )->first();
    
                    if ($user) {
    
                        $user->update([
    
                            'stripe_charges_enabled'
    
                                => $account
                                    ->charges_enabled,
    
                            'stripe_payouts_enabled'
    
                                => $account
                                    ->payouts_enabled,
    
                            'stripe_details_submitted'
    
                                => $account
                                    ->details_submitted,
    
                            'stripe_requirements'
    
                                => json_encode(
                                    $account
                                        ->requirements
                                ),
    
                            'stripe_onboarding_completed'
    
                                => $isFullyVerified
                                    ? 1
                                    : 0,
                        ]);
    
                        if ($isFullyVerified) {
    
                            // $user->update([
    
                            //     'step' => 3
                            // ]);
                        }
                    }
    
                break;
    
                default:
    
                    Log::info(
                        'Unhandled Stripe event',
                        [
                            'event'
                                => $event->type
                        ]
                    );
    
                break;
            }
    
            return response()->json([
    
                'status' => true,
    
                'message'
                    => 'Webhook handled successfully'
            ]);
    
        } catch (\Stripe\Exception\SignatureVerificationException $e) {
    
            Log::error(
                'Stripe signature verification failed',
                [
                    'error'
                        => $e->getMessage()
                ]
            );
    
            return response()->json([
    
                'status' => false,
    
                'message'
                    => 'Invalid signature'
            ], 400);
    
        } catch (\Exception $e) {
    
            Log::error(
                'Stripe webhook error',
                [
                    'error'
                        => $e->getMessage()
                ]
            );
    
            return response()->json([
    
                'status' => false,
    
                'message'
                    => $e->getMessage()
            ], 500);
        }
    }
    
}
