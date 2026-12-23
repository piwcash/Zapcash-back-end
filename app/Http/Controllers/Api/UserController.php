<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\Services\StripeService;
use Stripe\Stripe;

use App\Models\User;
use App\Models\Transaction;
use App\Models\WalletEntrie;


class UserController extends Controller
{
    //  public function addRecipient(Request $request)
    // {
    //     try{
            
    //         $validator = Validator::make($request->all(), [
    //             'name' => 'required|string|max:255',
    //             'bank_name'      => 'required|string|max:255',
    //             'account_number' => 'required|string|min:4|max:50',
    //             'routing_number' => 'required|string|max:50',
    //             'country_code'   => 'nullable|string|max:20',
    //             'phone'          => 'nullable|string|max:20',
    //             'email'          => 'nullable|email|max:255',
    //         ]);
    
    //         if ($validator->fails()) {
    
    //             $response = [
    //                 "status" => parent::statusCode("error"),
    //                 "message" => $validator->errors()->first(),
    //             ];
    
    //             return parent::sendResponse($response);
    //         }
    //         $user = parent::decryptToken();
    //         $userID = $user->id;
            
    //         $payload=$request->all();
    //         $payload['user_id']=$userID;
    //         $payload['account_last4']=substr($request->account_number, -4);
            
    //         $recipient = $this->recipient::create($payload)->refresh();
            
    //         $response = [
    //             "data" => $recipient,
    //             "status" => parent::statusCode("success"),
    //             "message" => "Recipient added successfully",
    //         ];
    //     } catch (\Exception $e) {
    //         $response = [
    //             "status" => parent::statusCode("error"),
    //             "message" => $e->getMessage(),
    //         ];
    //     }
    //     return parent::sendResponse($response);
    // }
    
    public function addRecipient(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255',
                'bank_name' => 'nullable|string|max:255',
                'account_number' => 'required|string|min:4|max:50',
                'routing_number' => 'required|string|max:50',
                'bank_country' => 'required|string|size:2',
                'currency' => 'required|string|size:3',
                'country_code' => 'nullable|string|max:20',
                'phone' => 'nullable|string|max:20',
                'email' => 'nullable|email|max:255',
            ]);
    
            if ($validator->fails()) {
                return parent::sendResponse([
                    "status" => parent::statusCode("error"),
                    "message" => $validator->errors()->first(),
                ]);
            }
            
            $recipientUser = $this->user::where('country_code', $request->country_code)
                ->where('mobile_number', $request->phone)
                ->where('role', 'user')
                ->where('status', 1)
                ->first();
    
            if (!$recipientUser) {
                return parent::sendResponse([
                    "status" => parent::statusCode("error"),
                    "message" => "No active user found with the provided country code and phone number.",
                ]);
            }
            
            $allowedCountries = [
                'US', 'JM', 'BS', 'DO', 'GY', 'LC', 'AG', 'TT', 'BB', 'KY',
            ];
    
            $bankCountry = strtoupper($request->bank_country);
            $currency = strtolower($request->currency);
    
            if (!in_array($bankCountry, $allowedCountries)) {
                return parent::sendResponse([
                    "status" => parent::statusCode("error"),
                    "message" => "Bank country not supported",
                ]);
            }
    
            $user = parent::decryptToken();
            $userID = $user->id;
    
            $stripeService = new StripeService();
    
            $bankValidation = $stripeService->validateBankAccount([
                "account_holder_name" => $request->name,
                "account_number" => $request->account_number,
                "routing_number" => $request->routing_number,
                "bank_country" => $bankCountry,
                "currency" => $currency,
            ]);
    
            if ($bankValidation["status"] != 1) {
                return parent::sendResponse([
                    "status" => parent::statusCode("error"),
                    "message" => $bankValidation["message"],
                ]);
            }
    
            $payload = $request->only([
                'name',
                'bank_name',
                'account_number',
                'routing_number',
                'bank_country',
                'currency',
                'country_code',
                'phone',
                'email',
            ]);
    
            $payload['user_id'] = $userID;
            $payload['bank_country'] = $bankCountry;
            $payload['currency'] = $currency;
            $payload['bank_name'] = $request->bank_name ?: ($bankValidation['bank_name'] ?? null);
            $payload['account_last4'] = $bankValidation['last4'] ?? substr($request->account_number, -4);
            $payload['stripe_bank_token'] = $bankValidation['bank_token'] ?? null;
            $payload['is_verified'] = 1;
    
            $recipient = $this->recipient::create($payload)->refresh();
    
            return parent::sendResponse([
                "data" => $recipient,
                "status" => parent::statusCode("success"),
                "message" => "Recipient added successfully",
            ]);
    
        } catch (\Exception $e) {
            return parent::sendResponse([
                "status" => parent::statusCode("error"),
                "message" => $e->getMessage(),
            ]);
        }
    }
    
    public function getRecipients(Request $request)
    {
        try {
            $user = parent::decryptToken();

            $query = $this->recipient::where('user_id', $user->id)->where('status',1)->latest()->get();

            $response = [
                "data" => $query,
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
    
    public function recipientDetails(Request $request)
    {
        try {
            
            $validator = Validator::make($request->all(), [
                'id'             => 'required|exists:recipients,id',
            ]);

            if ($validator->fails()) {

                $response = [
                    "status" => parent::statusCode("error"),
                    "message" => $validator->errors()->first(),
                ];

                return parent::sendResponse($response);
            }
            
            $user = parent::decryptToken();

            $query = $this->recipient::where('user_id', $user->id)->where('id', $request->id)->where('status',1)->latest()->get();

            $response = [
                "data" => $query,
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
    
    public function editRecipient(Request $request)
    {
        try {
    
            $validator = Validator::make($request->all(), [
                'id'             => 'required|exists:recipients,id',
                'name'           => 'sometimes|required|string|max:255',
                'bank_name'      => 'sometimes|required|string|max:255',
                'account_number' => 'sometimes|required|string|min:4|max:50',
                'routing_number' => 'sometimes|required|string|max:50',
                'country_code'   => 'sometimes|required|string|max:20',
                'phone'          => 'sometimes|required|string|max:20',
                'email'          => 'nullable|email|max:255',
            ]);
    
            if ($validator->fails()) {
                return parent::sendResponse([
                    "status"  => parent::statusCode("error"),
                    "message" => $validator->errors()->first(),
                ]);
            }
    
            $user = parent::decryptToken();
    
            $recipient = $this->recipient::where([
                'user_id' => $user->id,
                'id'      => $request->id,
                'status'  => 1
            ])->first();
    
            if (!$recipient) {
                return parent::sendResponse([
                    "status"  => parent::statusCode("error"),
                    "message" => "Recipient not found",
                ]);
            }
    
            $payload = $request->only([
                'name',
                'bank_name',
                'account_number',
                'routing_number',
                'country_code',
                'phone',
                'email',
            ]);
    
            if ($request->filled('country_code') || $request->filled('phone')) {
    
                $countryCode = $request->country_code ?? $recipient->country_code;
                $phone       = $request->phone ?? $recipient->phone;
    
                $recipientUser = $this->user::where('country_code', $countryCode)
                    ->where('phone', $phone)
                    ->where('role', 'user') 
                    ->where('status', 1)
                    ->first();
    
                if (!$recipientUser) {
                    return parent::sendResponse([
                        "status"  => parent::statusCode("error"),
                        "message" => "No active user found with the provided country code and phone number.",
                    ]);
                }
    
                if ($recipientUser->id == $user->id) {
                    return parent::sendResponse([
                        "status"  => parent::statusCode("error"),
                        "message" => "You cannot add yourself as a recipient.",
                    ]);
                }
    
                if (isset($recipient->recipient_user_id)) {
                    $payload['recipient_user_id'] = $recipientUser->id;
                }
            }
    
            if ($request->filled('account_number') || $request->filled('routing_number')) {
    
                $stripeService = new StripeService();
    
                $bankValidation = $stripeService->validateBankAccount([
                    "account_holder_name" => $request->name ?? $recipient->name,
                    "account_number"      => $request->account_number ?? $recipient->account_number,
                    "routing_number"      => $request->routing_number ?? $recipient->routing_number,
                    "bank_country"        => strtoupper($recipient->bank_country),
                    "currency"            => strtolower($recipient->currency),
                ]);
    
                if ($bankValidation['status'] != 1) {
                    return parent::sendResponse([
                        "status"  => parent::statusCode("error"),
                        "message" => $bankValidation['message'],
                    ]);
                }
    
                $payload['account_last4'] = $bankValidation['last4']
                    ?? substr(($request->account_number ?? $recipient->account_number), -4);
    
                $payload['stripe_bank_token'] = $bankValidation['bank_token'] ?? null;
    
                if (!$request->filled('bank_name') && !empty($bankValidation['bank_name'])) {
                    $payload['bank_name'] = $bankValidation['bank_name'];
                }
    
                $payload['is_verified'] = 1;
            }
    
            $recipient->update($payload);
    
            $recipient = $recipient->refresh();
    
            return parent::sendResponse([
                "data"    => $recipient,
                "status"  => parent::statusCode("success"),
                "message" => "Recipient updated successfully",
            ]);
    
        } catch (\Exception $e) {
    
            return parent::sendResponse([
                "status"  => parent::statusCode("error"),
                "message" => $e->getMessage(),
            ]);
        }
    }

    // public function editRecipient(Request $request)
    // {
    //     try {
    //         $validator = Validator::make($request->all(), [
    //             'id'             => 'required|exists:recipients,id',
    //             'name'           => 'sometimes|required|string|max:255',
    //             'bank_name'      => 'sometimes|required|string|max:255',
    //             'account_number' => 'sometimes|required|string|min:4|max:50',
    //             'routing_number' => 'sometimes|required|string|max:50',
    //             'country_code'   => 'nullable|string|max:20',
    //             'phone'          => 'nullable|string|max:20',
    //             'email'          => 'nullable|email|max:255',
    //         ]);

    //         if ($validator->fails()) {

    //             $response = [
    //                 "status" => parent::statusCode("error"),
    //                 "message" => $validator->errors()->first(),
    //             ];

    //             return parent::sendResponse($response);
    //         }

    //         $user = parent::decryptToken();

    //         $recipient = $this->recipient::where(['user_id'=>$user->id,'id'=>$request->id,'status'=>1])->first();

    //         if (!$recipient) {
    //             $response = [
    //                 "status" => parent::statusCode("error"),
    //                 "message" => "Recipient not found",
    //             ];

    //             return parent::sendResponse($response);
    //         }

    //         $payload = $request->only([
    //             'name',
    //             'bank_name',
    //             'account_number',
    //             'routing_number',
    //             'phone',
    //             'email',
    //         ]);

    //         if ($request->filled('account_number')) {
    //             $payload['account_last4'] = substr($request->account_number, -4);
    //         }

    //         $recipient->update($payload);
    //         $recipient = $recipient->refresh();

    //         $response = [
    //             "data" => $recipient,
    //             "status" => parent::statusCode("success"),
    //             "message" => "Recipient updated successfully",
    //         ];

    //     } catch (\Exception $e) {
    //         $response = [
    //             "status" => parent::statusCode("error"),
    //             "message" => $e->getMessage(),
    //         ];
    //     }
    //     return parent::sendResponse($response);
    // }

    public function deleteRecipient(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'id' => 'required|exists:recipients,id',
            ]);

            if ($validator->fails()) {

                $response = [
                    "status" => parent::statusCode("error"),
                    "message" => $validator->errors()->first(),
                ];

                return parent::sendResponse($response);
            }

            $user = parent::decryptToken();

            $recipient = $this->recipient::where('user_id', $user->id)
                ->where('id', $request->id)
                ->first();

            if (!$recipient) {
                $response = [
                    "status" => parent::statusCode("error"),
                    "message" => "Recipient not found",
                ];

                return parent::sendResponse($response);
            }

            $recipient->update(['status'=>0]);

            $response = [
                "status" => parent::statusCode("success"),
                "message" => "Recipient delete successfully",
            ];

        } catch (\Exception $e) {
            $response = [
                "status" => parent::statusCode("error"),
                "message" => $e->getMessage(),
            ];
        }
        return parent::sendResponse($response);
    }
    
    public function walletTransactions(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'filter' => 'nullable|in:all,paid,received,added',
                'pageNo' => 'nullable|integer|min:1',
                'type' => 'nullable|in:user,agent',
            ]);
    
            if ($validator->fails()) {
                return parent::sendResponse([
                    'status' => parent::statusCode('error'),
                    'message' => $validator->errors()->first(),
                ]);
            }
    
            $user = parent::decryptToken();
    
            $limit = 10;
            $offset = parent::pagination($limit, $request);
            $filter = $request->filter ?? 'all';
    
            $query = $this->walletentrie::with('transaction','transaction.receiver:id,first_name,last_name,status','transaction.agent:id,first_name,last_name,status')
                ->where('user_id', $user->id);
    
            if ($filter == 'paid') {
                $query->where('direction', 'send');
            }
    
            if ($filter == 'received') {
                $query->where('direction', 'receive');
            }
    
            if ($filter == 'added') {
                $query->where('direction', 'added');
            }
    
            if ($request->filled('type') && $request->type=="user") {
                
                $query->whereHas('transaction', function ($q) use ($request) {
                    $q->whereIn('type', ['wallet_topup','pay_contact','scan_pay','bank_transfer','pay_recipient']);
                });
            }
            
            if ($request->filled('type') && $request->type=="agent") {
               
                $query->whereHas('transaction', function ($q) use ($request) {
                    $q->whereIn('type', ['manual_transfer','manual_fund_transfer','manual_agent_fund_transfer']);
                });
            }
            
            $walletEntries = $query
                ->latest()
                ->offset($offset)
                ->limit($limit)
                ->get();
    
            return parent::sendResponse([
                'data' => [
                    'wallet_amount' => $user->wallet_amount,
                    'currency' => $user->currency,
                    'filter' => $filter,
                    'transactions' => $walletEntries,
                ],
                'status' => parent::statusCode('success'),
                'message' => __('messages.dataFound'),
            ]);
    
        } catch (\Exception $e) {
            return parent::sendResponse([
                'status' => parent::statusCode('error'),
                'message' => $e->getMessage(),
            ]);
        }
    }
    
    
    public function scanPayQr(Request $request)
    {
        try {
            $user = parent::decryptToken();
    
            if (empty($user->scan_pay_code)) {
                $user->update(['scan_pay_code' => User::newScanPayCode()]);
                $user->refresh();
            }
    
            return parent::sendResponse([
                'data' => [
                    'qr_payload' => $user->scanPayPayload(),
                    'receiver' => [
                        'name' => trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? '')),
                        'currency' => strtoupper($user->currency ?: env('STRIPE_CURRENCY', 'usd')),
                    ],
                ],
                'status' => parent::statusCode('success'),
                'message' => 'QR fetched successfully',
            ]);
    
        } catch (\Exception $e) {
            return parent::sendResponse([
                'status' => parent::statusCode('error'),
                'message' => $e->getMessage(),
            ]);
        }
    }
    
    public function scanPayPreview(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'qr_payload' => 'required|string',
            ]);
    
            if ($validator->fails()) {
                return parent::sendResponse([
                    'status' => parent::statusCode('error'),
                    'message' => $validator->errors()->first(),
                ]);
            }
    
            $sender = parent::decryptToken();
            $receiver = $this->receiverFromQr($request->qr_payload);
    
            if (!$receiver || $receiver->id === $sender->id) {
                return parent::sendResponse([
                    'status' => parent::statusCode('error'),
                    'message' => 'Invalid receiver',
                ]);
            }
    
            return parent::sendResponse([
                'data' => [
                    'receiver_code' => $receiver->scan_pay_code,
                    'receiver' => [
                        'name' => trim(($receiver->first_name ?? '') . ' ' . ($receiver->last_name ?? '')),
                        'photo' => $receiver->photo,
                        'currency' => strtoupper($receiver->currency ?: env('STRIPE_CURRENCY', 'usd')),
                    ],
                    'sender_wallet_amount' => $sender->wallet_amount,
                ],
                'status' => parent::statusCode('success'),
                'message' => 'Receiver found',
            ]);
    
        } catch (\Exception $e) {
            return parent::sendResponse([
                'status' => parent::statusCode('error'),
                'message' => $e->getMessage(),
            ]);
        }
    }

    private function receiverFromQr(string $qrPayload): ?User
    {
        $code = null;
        $url = parse_url($qrPayload);
    
        if (($url['scheme'] ?? null) === 'zapcash' && ($url['host'] ?? null) === 'pay') {
            parse_str($url['query'] ?? '', $query);
            $code = $query['code'] ?? null;
        }
    
        if (!$code) {
            $code = $qrPayload;
        }
    
        return User::where('scan_pay_code', $code)
            ->where('status', 1)
            ->first();
    }
    
    private function moneyToCents($amount): int
    {
        return (int) round(((float) $amount) * 100);
    }
    
    
    public function scanPay(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'receiver_code' => 'required|string',
                'amount' => 'required|numeric|min:1|max:999999.99',
                'note' => 'nullable|string|max:255',
            ]);
    
            if ($validator->fails()) {
                return parent::sendResponse([
                    'status' => parent::statusCode('error'),
                    'message' => $validator->errors()->first(),
                ]);
            }
    
            $authUser = parent::decryptToken();
            $amount = number_format((float) $request->amount, 2, '.', '');
    
            $response = DB::transaction(function () use ($authUser, $request, $amount) {
                $receiver = User::where('scan_pay_code', $request->receiver_code)
                    ->where('status', 1)
                    ->first();
    
                if (!$receiver || $receiver->id == $authUser->id) {
                    return [
                        'status' => parent::statusCode('error'),
                        'message' => 'Invalid receiver',
                    ];
                }
    
                $users = User::whereIn('id', [$authUser->id, $receiver->id])
                    ->where('status', 1)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');
    
                $sender = $users->get($authUser->id);
                $receiver = $users->get($receiver->id);
    
                if (!$sender || !$receiver) {
                    return [
                        'status' => parent::statusCode('error'),
                        'message' => 'User not found',
                    ];
                }
    
                $sendCurrency = strtoupper($sender->currency ?: env('STRIPE_CURRENCY', 'usd'));
                $receiveCurrency = strtoupper($receiver->currency ?: $sendCurrency);
    
                $exchangeRate = $this->resolveExchangeRate($sendCurrency, $receiveCurrency);
                
                $platformFee = number_format((float) $amount * 0.10, 2, '.', '');
                $netSendAmount = number_format((float) $amount - (float) $platformFee, 2, '.', '');
                $receiveAmount = number_format((float) $netSendAmount * (float) $exchangeRate, 2, '.', '');
                
                // $receiveAmount = number_format((float) $amount * (float) $exchangeRate, 2, '.', '');
    
                $senderOwnership = strtolower(trim((string) ($sender->account_ownership ?: 'us')));
                $receiverOwnership = strtolower(trim((string) ($receiver->account_ownership ?: 'us')));
    
                $isCrossBorderOwnership = $senderOwnership !== $receiverOwnership;
    
                $receiverAgent = null;
                
                
                
                // if ($isCrossBorderOwnership) {
                //     $receiverAgent = $this->randomAgentForLocation($receiver);
    
                //     if (!$receiverAgent) {
                //         return [
                //             'status' => parent::statusCode('error'),
                //             'message' => 'No receiver agent available',
                //         ];
                //     }
                // }
    
                if ($this->moneyToCents($sender->wallet_amount) < $this->moneyToCents($amount)) {
                    return [
                        'status' => parent::statusCode('error'),
                        'message' => 'Insufficient wallet balance',
                    ];
                }
    
                $transaction = Transaction::create([
                    'sender_user_id' => $sender->id,
                    'receiver_user_id' => $receiver->id,
                    'receiver_agent_id' => $receiverAgent ? $receiverAgent->id : null,
                    'type' => 'scan_pay',
                    // 'status' => $isCrossBorderOwnership ? 'pending' : 'success',
                    'status' => 'success',
                    'send_amount' => $amount,
                    'send_currency' => $sendCurrency,
                    'receive_amount' => $receiveAmount,
                    'receive_currency' => $receiveCurrency,
                    'exchange_rate' => $exchangeRate,
                    'platform_fee' => $platformFee,
                    'net_amount' => $receiveAmount,
                    'description' => $request->note ?: null,
                    // 'completed_at' => $isCrossBorderOwnership ? null : now(),
                    'completed_at' => now(),
                ]);
    
                $sender->decrement('wallet_amount', $amount);
    
                $senderEntriecCreate = WalletEntrie::create([
                        'user_id' => $sender->id,
                        'transaction_id' => $transaction->id,
                        'direction' => 'send',
                        'amount' => $amount,
                        'currency' => $sendCurrency,
                        'note' => 'Payment to '.$receiver->first_name,
                    ]);
                
                $receiver->increment('wallet_amount', $receiveAmount);
    
                $receiverEntriecCreate = WalletEntrie::create([
                            'user_id' => $receiver->id,
                            'transaction_id' => $transaction->id,
                            'direction' => 'receive',
                            'amount' => $receiveAmount,
                            'currency' => $receiveCurrency,
                            'note' => 'Received from '.$sender->first_name,
                        ]);
                    
                // if (!$isCrossBorderOwnership) {
                //     $receiver->increment('wallet_amount', $receiveAmount);
    
                //     WalletEntrie::create([
                //         'user_id' => $receiver->id,
                //         'transaction_id' => $transaction->id,
                //         'direction' => 'receive',
                //         'amount' => $receiveAmount,
                //         'currency' => $receiveCurrency,
                //         'note' => 'Received from '.$sender->first_name,
                //     ]);
                // }
                
                $notificationArr=['sender_id'=>$sender->id,'receiver_id'=>$receiver->id,'transaction_id'=>$receiverEntriecCreate->id,'message'=>"You have received ".$receiveAmount." ".$receiveCurrency." from ".$sender->first_name,'type'=>"money_received"];
                $this->sendNotification('notification',$notificationArr);
                
                $notificationArr=['sender_id'=>$sender->id,'receiver_id'=>$sender->id,'transaction_id'=>$senderEntriecCreate->id,'message'=>"You have sent ".$amount." ".$sendCurrency." to ".$receiver->first_name." successfully",'type'=>"money_send"];
                $this->sendNotification('notification',$notificationArr);
                
                return [
                    'data' => [
                        'transaction' => $transaction->refresh(),
                        'wallet_amount' => $sender->refresh()->wallet_amount,
                        'send_amount' => $amount,
                        'send_currency' => $sendCurrency,
                        'receive_amount' => $receiveAmount,
                        'receive_currency' => $receiveCurrency,
                        'exchange_rate' => $exchangeRate,
                    ],
                    'status' => parent::statusCode('success'),
                    'message' => 'Payment completed successfully',
                ];
            });
    
            return parent::sendResponse($response);
    
        } catch (\Exception $e) {
            return parent::sendResponse([
                'status' => parent::statusCode('error'),
                'message' => $e->getMessage(),
            ]);
        }
    }
    
    private function resolveExchangeRate(string $sendCurrency, string $receiveCurrency): string
    {
        $sendCurrency = strtoupper($sendCurrency);
        $receiveCurrency = strtoupper($receiveCurrency);
    
        if ($sendCurrency === $receiveCurrency) {
            return '1.00000000';
        }
    
        $exchangeRate = $this->exchangerate::where('base_currency', $sendCurrency)
            ->where('quote_currency', $receiveCurrency)
            ->first();
    
        if (!$exchangeRate) {
            throw new \Exception("Exchange rate not available for {$sendCurrency} to {$receiveCurrency}");
        }
    
        return number_format((float) $exchangeRate->rate, 8, '.', '');
    }
    
    private function randomAgentForLocation(User $user): ?User
    {
        $ownership = $user->account_ownership ?: 'us';
        $country = trim((string) $user->country);
        $state = trim((string) $user->state);
    
        $baseQuery = User::where('role', 'agent')
            ->where('status', 1)
            ->where('account_ownership', $ownership);
    
        if ($country && $state) {
            $agent = (clone $baseQuery)
                ->where('country', $country)
                ->where('state', $state)
                ->inRandomOrder()
                ->first();
    
            if ($agent) {
                return $agent;
            }
        }
    
        if ($country) {
            $agent = (clone $baseQuery)
                ->where('country', $country)
                ->inRandomOrder()
                ->first();
    
            if ($agent) {
                return $agent;
            }
        }
    
        if ($state) {
            $agent = (clone $baseQuery)
                ->where('state', $state)
                ->inRandomOrder()
                ->first();
    
            if ($agent) {
                return $agent;
            }
        }
    
        return (clone $baseQuery)->inRandomOrder()->first();
    }
    
    public function payToMobile(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'country_code' => 'nullable|string|max:20',
                'mobile_number' => 'required|string|max:20',
                'amount' => 'required|numeric|min:1|max:999999.99',
                'note' => 'nullable|string|max:255',
            ]);
    
            if ($validator->fails()) {
                return parent::sendResponse([
                    'status' => parent::statusCode('error'),
                    'message' => $validator->errors()->first(),
                ]);
            }
    
            $authUser = parent::decryptToken();
            $amount = number_format((float) $request->amount, 2, '.', '');
            $mobileNumber = preg_replace('/\D+/', '', $request->mobile_number);
            $countryCode = $request->country_code
                ? '+'.preg_replace('/\D+/', '', $request->country_code)
                : null;
    
            $response = DB::transaction(function () use ($authUser, $request, $amount, $mobileNumber, $countryCode) {
                $receiverQuery = User::where('mobile_number', $mobileNumber)
                    ->where('role', 'user')
                    ->where('status', 1);
    
                if ($countryCode) {
                    $receiverQuery->whereIn('country_code', [
                        $countryCode,
                        ltrim($countryCode, '+'),
                    ]);
                }
    
                $receiver = $receiverQuery->first();
    
                if (!$receiver || $receiver->id == $authUser->id) {
                    return [
                        'status' => parent::statusCode('error'),
                        'message' => 'Invalid receiver',
                    ];
                }
    
                $users = User::whereIn('id', [$authUser->id, $receiver->id])
                    ->where('status', 1)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');
    
                $sender = $users->get($authUser->id);
                $receiver = $users->get($receiver->id);
    
                if (!$sender || !$receiver) {
                    return [
                        'status' => parent::statusCode('error'),
                        'message' => 'User not found',
                    ];
                }
    
                $sendCurrency = strtoupper($sender->currency ?: env('STRIPE_CURRENCY', 'usd'));
                $receiveCurrency = strtoupper($receiver->currency ?: $sendCurrency);
    
                $exchangeRate = $this->resolveExchangeRate($sendCurrency, $receiveCurrency);
                
                $platformFee = number_format((float) $amount * 0.10, 2, '.', '');
                $netSendAmount = number_format((float) $amount - (float) $platformFee, 2, '.', '');
                $receiveAmount = number_format((float) $netSendAmount * (float) $exchangeRate, 2, '.', '');
                
                // $receiveAmount = number_format((float) $amount * (float) $exchangeRate, 2, '.', '');
    
                $senderCountry = strtolower(trim((string) ($sender->account_ownership ?: 'us')));
                $receiverCountry = strtolower(trim((string) ($receiver->account_ownership ?: 'us')));
                $isCrossCountry = $senderCountry !== $receiverCountry;
    
                $receiverAgent = null;
    
                // if ($isCrossCountry) {
                //     $receiverAgent = $this->randomAgentForLocation($receiver);
    
                //     if (!$receiverAgent) {
                //         return [
                //             'status' => parent::statusCode('error'),
                //             'message' => 'No receiver agent available',
                //         ];
                //     }
                // }
    
                if ($this->moneyToCents($sender->wallet_amount) < $this->moneyToCents($amount)) {
                    return [
                        'status' => parent::statusCode('error'),
                        'message' => 'Insufficient wallet balance',
                    ];
                }
    
                $transaction = Transaction::create([
                    'sender_user_id' => $sender->id,
                    'receiver_user_id' => $receiver->id,
                    'receiver_agent_id' => $receiverAgent ? $receiverAgent->id : null,
                    'type' => 'pay_contact',
                    // 'status' => $isCrossCountry ? 'pending' : 'success',
                    'status' => 'success',
                    'send_amount' => $amount,
                    'send_currency' => $sendCurrency,
                    'receive_amount' => $receiveAmount,
                    'receive_currency' => $receiveCurrency,
                    'exchange_rate' => $exchangeRate,
                    'platform_fee' => $platformFee,
                    'net_amount' => $receiveAmount,
                    'description' => $request->note ?: null,
                    // 'completed_at' => $isCrossCountry ? null : now(),
                    'completed_at' => now(),
                ]);
    
                $sender->decrement('wallet_amount', $amount);
    
               $senderEntriecCreate = WalletEntrie::create([
                    'user_id' => $sender->id,
                    'transaction_id' => $transaction->id,
                    'direction' => 'send',
                    'amount' => $amount,
                    'currency' => $sendCurrency,
                    'note' => 'Payment to '.$receiver->first_name,
                ]);
    
                // if (!$isCrossCountry) {
                //     $receiver->increment('wallet_amount', $receiveAmount);
    
                //     WalletEntrie::create([
                //         'user_id' => $receiver->id,
                //         'transaction_id' => $transaction->id,
                //         'direction' => 'receive',
                //         'amount' => $receiveAmount,
                //         'currency' => $receiveCurrency,
                //         'note' => 'Received from '.$sender->first_name,
                //     ]);
                // }
                
             
                $receiver->increment('wallet_amount', $receiveAmount);

               $receiverEntriecCreate= WalletEntrie::create([
                    'user_id' => $receiver->id,
                    'transaction_id' => $transaction->id,
                    'direction' => 'receive',
                    'amount' => $receiveAmount,
                    'currency' => $receiveCurrency,
                    'note' => 'Received from '.$sender->first_name,
                ]);
                
                
                $notificationArr=['sender_id'=>$sender->id,'receiver_id'=>$receiver->id,'transaction_id'=>$receiverEntriecCreate->id,'message'=>"You have received ".$receiveAmount." ".$receiveCurrency." from ".$sender->first_name,'type'=>"money_received"];
                $this->sendNotification('notification',$notificationArr);
                
                $notificationArr=['sender_id'=>$sender->id,'receiver_id'=>$sender->id,'transaction_id'=>$senderEntriecCreate->id,'message'=>"You have sent ".$amount." ".$sendCurrency." to ".$receiver->first_name." successfully",'type'=>"money_send"];
                $this->sendNotification('notification',$notificationArr);
    
                return [
                    'data' => [
                        'transaction' => $transaction->refresh(),
                        'wallet_amount' => $sender->refresh()->wallet_amount,
                        'receiver_agent_id' => $receiverAgent ? $receiverAgent->id : null,
                    ],
                    'status' => parent::statusCode('success'),
                    'message' => 'Payment completed successfully',
                ];
            });
    
            return parent::sendResponse($response);
    
        } catch (\Exception $e) {
            return parent::sendResponse([
                'status' => parent::statusCode('error'),
                'message' => $e->getMessage(),
            ]);
        }
    }
    
    public function transferToBank(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'recipient_id' => 'required|exists:recipients,id',
                'amount' => 'required|numeric|min:1|max:999999.99',
                'note' => 'nullable|string|max:255',
            ]);
    
            if ($validator->fails()) {
                return parent::sendResponse([
                    'status' => parent::statusCode('error'),
                    'message' => $validator->errors()->first(),
                ]);
            }
    
            $authUser = parent::decryptToken();
            $amount = number_format((float) $request->amount, 2, '.', '');
    
            $response = DB::transaction(function () use ($authUser, $request, $amount) {
                $sender = User::where('id', $authUser->id)
                    ->where('status', 1)
                    ->lockForUpdate()
                    ->first();
    
                $recipient = $this->recipient::where('id', $request->recipient_id)
                    ->where('user_id', $authUser->id)
                    ->where('status', 1)
                    ->first();
                    
                if (!$sender || !$recipient) {
                    return [
                        'status' => parent::statusCode('error'),
                        'message' => 'Recipient not found',
                    ];
                }
                
                $recipientUser = $this->user::where('country_code', $recipient->country_code)
                    ->where('phone', $recipient->phone)
                    ->where('role', 'user')
                    ->where('status', 1)
                    ->first();
        
                if (!$recipientUser) {
                    return parent::sendResponse([
                        "status" => parent::statusCode("error"),
                        "message" => "No active user found with the provided recipient country code and phone number.",
                    ]);
                }
                
                if ((int) $recipient->is_verified !== 1) {
                    return [
                        'status' => parent::statusCode('error'),
                        'message' => 'Recipient bank is not verified',
                    ];
                }
                
                if ($this->moneyToCents($sender->wallet_amount) < $this->moneyToCents($amount)) {
                    return [
                        'status' => parent::statusCode('error'),
                        'message' => 'Insufficient wallet balance',
                    ];
                }
    
                $sendCurrency = strtoupper($sender->currency ?: env('STRIPE_CURRENCY', 'usd'));
                $receiveCurrency = strtoupper($recipient->currency ?: $sendCurrency);
                $exchangeRate = $this->resolveExchangeRate($sendCurrency, $receiveCurrency);
                
                $platformFee = number_format((float) $amount * 0.10, 2, '.', '');
                $netSendAmount = number_format((float) $amount - (float) $platformFee, 2, '.', '');
                $receiveAmount = number_format((float) $netSendAmount * (float) $exchangeRate, 2, '.', '');
                // $receiveAmount = number_format((float) $amount * (float) $exchangeRate, 2, '.', '');
    
                $transaction = Transaction::create([
                    'sender_user_id' => $sender->id,
                    'receiver_user_id' => $recipientUser->id,
                    'recipient_id' => $recipient->id,
                    'type' => 'bank_transfer',
                    'status' => 'pending',
                    'send_amount' => $amount,
                    'send_currency' => $sendCurrency,
                    'receive_amount' => $receiveAmount,
                    'receive_currency' => $receiveCurrency,
                    'exchange_rate' => $exchangeRate,
                    'platform_fee' => $platformFee,
                    'net_amount' => $receiveAmount,
                    'description' => $request->note ?: null,
                ]);
    
                $sender->decrement('wallet_amount', $amount);
    
                $senderEntriecCreate = WalletEntrie::create([
                    'user_id' => $sender->id,
                    'transaction_id' => $transaction->id,
                    'direction' => 'send',
                    'amount' => $amount,
                    'currency' => $sendCurrency,
                    'note' => 'Bank transfer to '.$recipient->name,
                ]);
                
                
                $notificationArr=['sender_id'=>$sender->id,'receiver_id'=>$sender->id,'transaction_id'=>$senderEntriecCreate->id,'message'=>"You have sent ".$amount." ".$sendCurrency." to ".$recipient->first_name." successfully",'type'=>"money_send"];
                $this->sendNotification('notification',$notificationArr);
                
                return [
                    'data' => [
                        'transaction' => $transaction->refresh(),
                        'wallet_amount' => $sender->refresh()->wallet_amount,
                    ],
                    'status' => parent::statusCode('success'),
                    'message' => 'Bank transfer created successfully',
                ];
            });
    
            return parent::sendResponse($response);
    
        } catch (\Exception $e) {
            return parent::sendResponse([
                'status' => parent::statusCode('error'),
                'message' => $e->getMessage(),
            ]);
        }
    }
    
    public function findUser(Request $request)
    {
        try {
            
            $validator = Validator::make($request->all(), [
                'country_code' => 'required',
                'mobile_number' => 'required|numeric',
                'type' => 'required|in:user,agent',
            ]);
    
            if ($validator->fails()) {
                return parent::sendResponse([
                    'status' => parent::statusCode('error'),
                    'message' => $validator->errors()->first(),
                ]);
            }
            
            $user = parent::decryptToken();
        
            $query = $this->user::where(['country_code'=> $request->country_code,'mobile_number'=>$request->mobile_number])->where('id','!=',$user->id);
            if($request->type=="agent"){
                $query = $query->where('role',"agent")->where('step','>',0);
            }else{
                $query = $query->where('role',"user")->where('step','>',2);
            }
            $query = $query->where('status',1)->select('id','email','first_name','last_name','country_code','mobile_number','role','status')->first();
                     
            if($query){
                $response = [
                    "data" => $query,
                    "status" => parent::statusCode("success"),
                    "message" => __("messages.dataFound"),
                ];
            }else{
                $response = [
                    "status" => parent::statusCode("error"),
                    "message" => "User not found",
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
    
    
    public function createManualTransaction(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'receiver_user_id' => 'required|exists:users,id',
                'agent_user_id' => 'required|exists:users,id',
                'amount' => 'required|numeric|min:1|max:999999.99',
                'note' => 'nullable|string|max:255',
            ]);
    
            if ($validator->fails()) {
                return parent::sendResponse([
                    'status' => parent::statusCode('error'),
                    'message' => $validator->errors()->first(),
                ]);
            }
    
            $authUser = parent::decryptToken();
            $amount = number_format((float) $request->amount, 2, '.', '');
    
            $response = DB::transaction(function () use ($authUser, $request, $amount) {
                $sender = User::where('id', $authUser->id)
                    ->where('status', 1)
                    ->lockForUpdate()
                    ->first();
    
                $receiver = $this->user::where('id', $request->receiver_user_id)
                    ->where('role', "user")
                    ->where('status', 1)
                    ->first();
                    
                if (!$receiver) {
                    return [
                        'status' => parent::statusCode('error'),
                        'message' => 'Receiver user not found',
                    ];
                }
                
                $agent = $this->user::where('id', $request->agent_user_id)
                    ->where('role', "agent")
                    ->where('status', 1)
                    ->first();
                    
                if (!$agent) {
                    return [
                        'status' => parent::statusCode('error'),
                        'message' => 'Agent not found',
                    ];
                }
                
                
                if ($this->moneyToCents($sender->wallet_amount) < $this->moneyToCents($amount)) {
                    return [
                        'status' => parent::statusCode('error'),
                        'message' => 'Insufficient wallet balance',
                    ];
                }
    
                $sendCurrency = strtoupper($sender->currency ?: env('STRIPE_CURRENCY', 'usd'));
                $receiveCurrency = strtoupper($receiver->currency ?: $sendCurrency);
                $agentCurrency = strtoupper($agent->currency ?: $sendCurrency);
                $exchangeRate = $this->resolveExchangeRate($sendCurrency, $receiveCurrency);
                $agentExchangeRate = $this->resolveExchangeRate($sendCurrency, $agentCurrency);
                
                // $receiveAmount = number_format((float) $amount * (float) $exchangeRate, 2, '.', '');
                // $agentAmount = number_format((float) $amount * (float) $agentExchangeRate, 2, '.', '');
                
                $platformFee = number_format((float) $amount * 0.10, 2, '.', '');
                $netSendAmount = number_format((float) $amount - (float) $platformFee, 2, '.', '');
                $receiveAmount = number_format((float) $netSendAmount * (float) $exchangeRate, 2, '.', '');
                $agentAmount = number_format((float) $netSendAmount * (float) $agentExchangeRate, 2, '.', '');
                
                $transaction = Transaction::create([
                    'sender_user_id' => $sender->id,
                    'receiver_user_id' => $receiver->id,
                    'receiver_agent_id' => $agent->id,
                    'type' => 'manual_transfer',
                    'status' => 'pending',
                    'send_amount' => $amount,
                    'send_currency' => $sendCurrency,
                    'receive_amount' => $receiveAmount,
                    'receive_currency' => $receiveCurrency,
                    'exchange_rate' => $exchangeRate,
                    'platform_fee' => $platformFee,
                    'net_amount' => $receiveAmount,
                    'agent_amount' => $agentAmount,
                    'agent_currency' => $agentCurrency,
                    'agent_exchange_rate' => $agentExchangeRate,
                    'description' => $request->note ?: null,
                ]);
    
                $sender->decrement('wallet_amount', $amount);
    
                $senderEntriecCreate = WalletEntrie::create([
                    'user_id' => $sender->id,
                    'transaction_id' => $transaction->id,
                    'direction' => 'send',
                    'amount' => $amount,
                    'currency' => $sendCurrency,
                    'note' => 'Payment to '.$receiver->first_name,
                ]);
                
                
                $notificationArr=['sender_id'=>$sender->id,'receiver_id'=>$sender->id,'transaction_id'=>$senderEntriecCreate->id,'message'=>"You have sent ".$amount." ".$sendCurrency." to ".$receiver->first_name." successfully",'type'=>"money_send"];
                $this->sendNotification('notification',$notificationArr);

                // $receiverEntriecCreate= WalletEntrie::create([
                //     'user_id' => $receiver->id,
                //     'transaction_id' => $transaction->id,
                //     'direction' => 'receive',
                //     'amount' => $receiveAmount,
                //     'currency' => $receiveCurrency,
                //     'note' => 'Received from '.$sender->first_name,
                // ]);
                
                
                // $notificationArr=['sender_id'=>$sender->id,'receiver_id'=>$receiver->id,'transaction_id'=>$receiverEntriecCreate->id,'message'=>"You have received ".$receiveAmount." ".$receiveCurrency." from ".$sender->first_name,'type'=>"money_received"];
                // $this->sendNotification('notification',$notificationArr);
                
                return [
                    'data' => [
                        'transaction' => $transaction->refresh(),
                        'wallet_amount' => $sender->refresh()->wallet_amount,
                    ],
                    'status' => parent::statusCode('success'),
                    'message' => 'Transfer created successfully',
                ];
            });
    
            return parent::sendResponse($response);
    
        } catch (\Exception $e) {
            return parent::sendResponse([
                'status' => parent::statusCode('error'),
                'message' => $e->getMessage(),
            ]);
        }
    }
    
}
