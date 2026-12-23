<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class AgentController extends Controller
{
    
    // public function dashboard(Request $request)
    // {
    //     try {

    //         $user = parent::decryptToken();

    //         $limit = 10;

    //         $transactions = $this->transaction::with([
    //                 'sender:id,first_name,last_name,email,country_code,mobile_number,address_line_1,address_line_2,city,state,country,account_ownership,currency,photo,status',
    //                 'receiver:id,first_name,last_name,email,country_code,mobile_number,address_line_1,address_line_2,city,state,country,account_ownership,currency,photo,status',
    //                 'agent:id,first_name,last_name,email,country_code,mobile_number,address_line_1,address_line_2,city,state,country,account_ownership,currency,photo,status',
    //                 'recipient',
    //                 'bankAccount',
    //             ])->whereNotIn('type', ['wallet_topup'])
    //             ->where(function ($query) use ($user) {
    //                 $query->where('receiver_user_id', $user->id)
    //                       ->orWhere('sender_user_id', $user->id)
    //                       ->orWhere('receiver_agent_id', $user->id);
    //             })
    //             ->latest()
    //             ->limit($limit)
    //             ->get();
            
    //         $baseQuery = $this->transaction::whereNotIn('type', ['wallet_topup']);
            
    //         $totalTransferSend = (clone $baseQuery)->where('sender_user_id', $user->id)->whereIn('status', ['success'])->sum('send_amount');
    //         $totalTransferReceive = (clone $baseQuery)->where('receiver_user_id', $user->id)->whereIn('status', ['success'])->sum('receive_amount');
    //         $totalTransferAgentReceive = (clone $baseQuery)->where('receiver_agent_id', $user->id)->whereIn('status', ['success'])->sum('agent_amount');
            
    //         $totalTransfer = $totalTransferSend + $totalTransferReceive + $totalTransferAgentReceive;
            
                        
    //         $pending = (clone $baseQuery)->where(function ($query) use ($user) {
    //                         $query->where('receiver_user_id', $user->id)
    //                               ->orWhere('sender_user_id', $user->id)
    //                               ->orWhere('receiver_agent_id', $user->id);
    //                     })->whereIn('status', ['pending','processing'])->count();
                
    //         $totalSend = (float)(clone $baseQuery)->where('sender_user_id', $user->id)->whereIn('status', ['success'])->sum('send_amount');
    //         $totalReceive = (float)(clone $baseQuery)->where('receiver_user_id', $user->id)->whereIn('status', ['success'])->sum('receive_amount');
            
            
    //         /*
    //         |--------------------------------------------------------------------------
    //         | WEEKLY CHART
    //         |--------------------------------------------------------------------------
    //         */
    
    //         $weeklyLabels = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
    
    //         $weeklyTransaction = [];
    
    //         for ($i = 0; $i < 7; $i++) {
    
    //             $date = Carbon::now()->startOfWeek()->addDays($i);
    
    //             $revenue = $this->transaction::whereNotIn('type', ['wallet_topup'])
    //                 ->where(function ($query) use ($user) {
    //                     $query->where('receiver_user_id', $user->id)
    //                           ->orWhere('sender_user_id', $user->id)
    //                           ->orWhere('receiver_agent_id', $user->id);
    //                 })
    //                 ->whereDate('created_at', $date->format('Y-m-d'))
    //                 ->count();
    
    //             $weeklyTransaction[] = $revenue;
    
    //         }
    
    //         /*
    //         |--------------------------------------------------------------------------
    //         | MONTHLY CHART
    //         |--------------------------------------------------------------------------
    //         */
    
    //         $monthlyLabels = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun',
    //             'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    
    //         $monthlyTransaction = [];
    
    //         for ($month = 1; $month <= 12; $month++) {
    
    //             $revenue = $this->transaction::whereNotIn('type', ['wallet_topup'])
    //                 ->where(function ($query) use ($user) {
    //                     $query->where('receiver_user_id', $user->id)
    //                           ->orWhere('sender_user_id', $user->id)
    //                           ->orWhere('receiver_agent_id', $user->id);
    //                 })
    //                 ->whereYear('created_at', now()->year)
    //                 ->whereMonth('created_at', $month)
    //                 ->count();
    //             $monthlyTransaction[]=$revenue;
    //         }
    
    //         /*
    //         |--------------------------------------------------------------------------
    //         | YEARLY CHART
    //         |--------------------------------------------------------------------------
    //         */
    
    //         $currentYear = now()->year;
    
    //         $years = [
    //             $currentYear - 3,
    //             $currentYear - 2,
    //             $currentYear - 1,
    //             $currentYear
    //         ];
    
    //         $yearlyTransaction = [];
    
    //         foreach ($years as $year) {
                
                
    //             $revenue = $this->transaction::whereNotIn('type', ['wallet_topup'])
    //                 ->where(function ($query) use ($user) {
    //                     $query->where('receiver_user_id', $user->id)
    //                           ->orWhere('sender_user_id', $user->id)
    //                           ->orWhere('receiver_agent_id', $user->id);
    //                 })
    //                 ->whereYear('created_at', $year)
    //                 ->count();
                    
    //             $yearlyTransaction[]= $revenue;    
    //         }
            
    //         $charts = [
            
    //                 'weekly' => [
    //                     'labels' => $weeklyLabels,
    //                     'data' => $weeklyTransaction,
    //                 ],
            
    //                 'monthly' => [
    //                     'labels' => $monthlyLabels,
    //                     'data' => $monthlyTransaction,
    //                 ],
            
    //                 'yearly' => [
    //                     'labels' => $years,
    //                     'data' => $yearlyTransaction,
    //                 ],
    //             ];
                
    //         $countryBaseQuery = $this->transaction
    //             ->whereNotIn('transactions.type', ['wallet_topup'])
    //             ->where(function ($query) use ($user) {
    //                 $query->where('transactions.sender_user_id', $user->id)
    //                     ->orWhere('transactions.receiver_user_id', $user->id)
    //                     ->orWhere('transactions.receiver_agent_id', $user->id);
    //             });
            
    //         $countryRows = (clone $countryBaseQuery)
    //             ->leftJoin('users as receivers', 'transactions.receiver_user_id', '=', 'receivers.id')
    //             ->selectRaw("
    //                 CASE
    //                     WHEN LOWER(COALESCE(receivers.account_ownership, '')) = 'us' THEN 'United States'
    //                     ELSE 'Caribbean'
    //                 END as country_name,
    //                 COUNT(transactions.id) as total
    //             ")
    //             ->groupBy('country_name')
    //             ->pluck('total', 'country_name');
            
    //         $usTransactions = (int) ($countryRows['United States'] ?? 0);
    //         $caribbeanTransactions = (int) ($countryRows['Caribbean'] ?? 0);
            
    //         $totalCountryTransactions = $usTransactions + $caribbeanTransactions;
            
    //         $countryCharts = [
    //             'labels' => ['United States', 'Caribbean'],
    //             'data' => [
    //                 $totalCountryTransactions > 0 ? round(($usTransactions / $totalCountryTransactions) * 100, 2) : 0,
    //                 $totalCountryTransactions > 0 ? round(($caribbeanTransactions / $totalCountryTransactions) * 100, 2) : 0,
    //             ],
    //             'counts' => [
    //                 $usTransactions,
    //                 $caribbeanTransactions,
    //             ],
    //         ];
        
            
    //         return parent::sendResponse([
    //             'data' => [
    //                 'total_transfer' => $totalTransfer,
    //                 'pending' => $pending,
    //                 'total_send' => $totalSend,
    //                 'total_receive' => $totalReceive,
    //                 'chart_data' => $charts,
    //                 'country_chart_data' => $countryCharts,
    //                 'resent_transactions' => $transactions,
    //             ],
    //             'status' => parent::statusCode('success'),
    //             'message' =>  __('messages.dataFound'),
    //         ]);

    //     } catch (\Exception $e) {
    //         return parent::sendResponse([
    //             'status' => parent::statusCode('error'),
    //             'message' => $e->getMessage(),
    //         ]);
    //     }
    // }
    
    public function dashboard(Request $request)
    {
        try {
    
            $user = parent::decryptToken();
            $limit = 10;
    
            $baseQuery = $this->transaction::whereNotIn('type', ['wallet_topup']);
    
            $userQuery = function ($query) use ($user) {
                $query->where('receiver_user_id', $user->id)
                    ->orWhere('sender_user_id', $user->id)
                    ->orWhere('receiver_agent_id', $user->id);
            };
    
            /*
            |--------------------------------------------------------------------------
            | Recent Transactions
            |--------------------------------------------------------------------------
            */
    
            $transactions = (clone $baseQuery)
                ->with([
                    'sender:id,first_name,last_name,email,country_code,mobile_number,address_line_1,address_line_2,city,state,country,account_ownership,currency,photo,status',
                    'receiver:id,first_name,last_name,email,country_code,mobile_number,address_line_1,address_line_2,city,state,country,account_ownership,currency,photo,status',
                    'agent:id,first_name,last_name,email,country_code,mobile_number,address_line_1,address_line_2,city,state,country,account_ownership,currency,photo,status',
                    'recipient',
                    'bankAccount',
                ])
                ->where($userQuery)
                ->latest()
                ->limit($limit)
                ->get();
    
            /*
            |--------------------------------------------------------------------------
            | Dashboard Summary
            |--------------------------------------------------------------------------
            */
    
            $totalTransferSend = (clone $baseQuery)
                ->where('sender_user_id', $user->id)
                ->where('status', 'success')
                ->sum('send_amount');
    
            $totalTransferReceive = (clone $baseQuery)
                ->where('receiver_user_id', $user->id)
                ->where('status', 'success')
                ->sum('receive_amount');
    
            $totalTransferAgentReceive = (clone $baseQuery)
                ->where('receiver_agent_id', $user->id)
                ->where('status', 'success')
                ->sum('agent_amount');
    
            $totalTransfer = $totalTransferSend + $totalTransferReceive + $totalTransferAgentReceive;
    
            $pending = (clone $baseQuery)
                ->where($userQuery)
                ->whereIn('status', ['pending', 'processing'])
                ->count();
    
            $totalSend = (float) (clone $baseQuery)
                ->where('sender_user_id', $user->id)
                ->where('status', 'success')
                ->sum('send_amount');
    
            $totalReceive = (float) (clone $baseQuery)
                ->where('receiver_user_id', $user->id)
                ->where('status', 'success')
                ->sum('receive_amount');
    
            /*
            |--------------------------------------------------------------------------
            | Weekly Chart
            |--------------------------------------------------------------------------
            */
    
            $weeklyLabels = ['Mon', 'Tue', 'Wed', 'Fri', 'Thu', 'Sat', 'Sun'];
            $weeklyTransaction = [];
    
            foreach (range(0, 6) as $day) {
    
                $date = now()->startOfWeek()->addDays($day);
    
                $weeklyTransaction[] = (clone $baseQuery)
                    ->where($userQuery)
                    ->whereDate('created_at', $date)
                    ->count();
            }
    
            /*
            |--------------------------------------------------------------------------
            | Monthly Chart
            |--------------------------------------------------------------------------
            */
    
            $monthlyLabels = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
            $monthlyTransaction = [];
    
            foreach (range(1, 12) as $month) {
    
                $monthlyTransaction[] = (clone $baseQuery)
                    ->where($userQuery)
                    ->whereYear('created_at', now()->year)
                    ->whereMonth('created_at', $month)
                    ->count();
            }
    
            /*
            |--------------------------------------------------------------------------
            | Yearly Chart
            |--------------------------------------------------------------------------
            */
    
            $currentYear = now()->year;
            $years = [
                $currentYear - 3,
                $currentYear - 2,
                $currentYear - 1,
                $currentYear,
            ];
    
            $yearlyTransaction = [];
    
            foreach ($years as $year) {
    
                $yearlyTransaction[] = (clone $baseQuery)
                    ->where($userQuery)
                    ->whereYear('created_at', $year)
                    ->count();
            }
    
            $charts = [
                'weekly' => [
                    'labels' => ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
                    'data' => $weeklyTransaction,
                ],
                'monthly' => [
                    'labels' => $monthlyLabels,
                    'data' => $monthlyTransaction,
                ],
                'yearly' => [
                    'labels' => $years,
                    'data' => $yearlyTransaction,
                ],
            ];
    
            /*
            |--------------------------------------------------------------------------
            | Country Chart
            |--------------------------------------------------------------------------
            */
    
            $countryRows = (clone $baseQuery)
                ->where($userQuery)
                ->leftJoin('users as receivers', 'transactions.receiver_user_id', '=', 'receivers.id')
                ->selectRaw("
                    CASE
                        WHEN LOWER(COALESCE(receivers.account_ownership,''))='us'
                        THEN 'United States'
                        ELSE 'Caribbean'
                    END AS country_name,
                    COUNT(transactions.id) AS total
                ")
                ->groupBy('country_name')
                ->pluck('total', 'country_name');
    
            $usTransactions = (int) ($countryRows['United States'] ?? 0);
            $caribbeanTransactions = (int) ($countryRows['Caribbean'] ?? 0);
    
            $totalCountryTransactions = $usTransactions + $caribbeanTransactions;
    
            $countryCharts = [
                'labels' => ['United States', 'Caribbean'],
                'data' => [
                    $totalCountryTransactions
                        ? round(($usTransactions / $totalCountryTransactions) * 100, 2)
                        : 0,
                    $totalCountryTransactions
                        ? round(($caribbeanTransactions / $totalCountryTransactions) * 100, 2)
                        : 0,
                ],
                'counts' => [
                    $usTransactions,
                    $caribbeanTransactions,
                ],
            ];
    
            return parent::sendResponse([
                'data' => [
                    'total_transfer' => $totalTransfer,
                    'pending' => $pending,
                    'total_send' => $totalSend,
                    'total_receive' => $totalReceive,
                    'chart_data' => $charts,
                    'country_chart_data' => $countryCharts,
                    'resent_transactions' => $transactions,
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
    
    public function incomingTransfers(Request $request)
    {
        try {

            $user = parent::decryptToken();

            $limit = 10;
            $offset = parent::pagination($limit, $request);

            $transactions = $this->transaction::with([
                    'sender:id,first_name,last_name,email,country_code,mobile_number,address_line_1,address_line_2,city,state,country,account_ownership,currency,photo,status',
                    'receiver:id,first_name,last_name,email,country_code,mobile_number,address_line_1,address_line_2,city,state,country,account_ownership,currency,photo,status',
                    'recipient',
                    'bankAccount',
                ])
                ->whereIn('type', ['manual_transfer'])
                ->where('receiver_agent_id', $user->id)
                ->latest()
                ->offset($offset)
                ->limit($limit)
                ->get();
            
            $baseQuery = $this->transaction::whereNotIn('type', ['wallet_topup'])
                            ->where('receiver_agent_id', $user->id);
                        
                    $pending = (clone $baseQuery)->where('status', 'pending')->count();
                    $processing = (clone $baseQuery)->where('status', 'processing')->count();
                    $success = (clone $baseQuery)->where('status', 'success')->count();
                    $total = (clone $baseQuery)->count();
            
            return parent::sendResponse([
                'data' => [
                    'pending' => $pending,
                    'processing' => $processing,
                    'success' => $success,
                    'total_transactions' => $total,
                    'transactions' => $transactions,
                ],
                'status' => parent::statusCode('success'),
                'message' =>  __('messages.dataFound'),
            ]);

        } catch (\Exception $e) {
            return parent::sendResponse([
                'status' => parent::statusCode('error'),
                'message' => $e->getMessage(),
            ]);
        }
    }
    
    
    public function transactionComplete(Request $request)
    {
        try {
    
            $validator = Validator::make($request->all(), [
                'id' => 'required|exists:transactions,id',
            ]);
    
            if ($validator->fails()) {
                return parent::sendResponse([
                    'status' => parent::statusCode('error'),
                    'message' => $validator->errors()->first(),
                ]);
            }
    
            $agent = parent::decryptToken();
    
            $response = DB::transaction(function () use ($agent, $request) {
                $transaction = $this->transaction::with('sender:id,first_name,last_name')
                    ->where('id', $request->id)
                    ->whereNotIn('type',['wallet_topup'])
                    ->where('receiver_agent_id', $agent->id)
                    ->lockForUpdate()
                    ->first();
    
                if (!$transaction) {
                    return [
                        'status' => parent::statusCode('error'),
                        'message' => 'Transaction not found',
                    ];
                }
    
                if ($transaction->status !== 'pending') {
                    return [
                        'status' => parent::statusCode('error'),
                        'message' => 'Only pending transaction can be completed',
                    ];
                }
    
                $receiver = $this->user::where('id', $transaction->receiver_user_id)
                    ->where('status', 1)
                    ->lockForUpdate()
                    ->first();
    
                if (!$receiver) {
                    return [
                        'status' => parent::statusCode('error'),
                        'message' => 'Receiver not found',
                    ];
                }
    
                $amount = number_format((float) ($transaction->receive_amount ?: $transaction->net_amount), 2, '.', '');
                
                if ((float) $amount <= 0) {
                    return [
                        'status' => parent::statusCode('error'),
                        'message' => 'Invalid receive amount',
                    ];
                }
                
                $agentAmount = number_format((float) $transaction->agent_amount, 2, '.', '');
                
                if ((float) $agentAmount <= 0) {
                    return [
                        'status' => parent::statusCode('error'),
                        'message' => 'Invalid agent amount',
                    ];
                }
                
                $agentUser = $this->user::where('id', $agent->id)->first();
                    
                $transaction->update([
                    'status' => 'success',
                    'completed_at' => now(),
                ]);
                
                if($transaction->type=="manual_transfer"){
                    $agentUser->increment('wallet_amount', $agentAmount);
    
                    // $senderName = $transaction->sender
                    //     ? trim($transaction->sender->first_name.' '.$transaction->sender->last_name)
                    //     : 'sender';
        
                    // $walletEntry = $this->walletentrie::create([
                    //     'user_id' => $receiver->id,
                    //     'transaction_id' => $transaction->id,
                    //     'direction' => 'receive',
                    //     'amount' => $amount,
                    //     'currency' => $transaction->receive_currency,
                    //     'note' => 'Received from '.($senderName ?: 'sender'),
                    // ]);
                    
                    $senderName = $transaction->sender
                        ? trim($transaction->sender->first_name.' '.$transaction->sender->last_name)
                        : 'sender';
        
                    $agentWalletEntry = $this->walletentrie::create([
                        'user_id' => $agent->id,
                        'transaction_id' => $transaction->id,
                        'direction' => 'receive',
                        'amount' => $agentAmount,
                        'currency' => $transaction->agent_currency,
                        'note' => 'You have successfully completed '.($senderName ?: 'sender').' transaction. Your wallet has been credited',
                    ]);
                    
                }
                
                return [
                    'data' => [
                        'transaction' => $transaction
                    ],
                    'status' => parent::statusCode('success'),
                    'message' => 'Transaction completed successfully',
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
    
    public function fundTransfers(Request $request)
    {
        try {

            $user = parent::decryptToken();

            $limit = 10;
            $offset = parent::pagination($limit, $request);

            $transactions = $this->transaction::with([
                    'sender:id,first_name,last_name,email,country_code,mobile_number,address_line_1,address_line_2,city,state,country,account_ownership,currency,photo,status',
                    'receiver:id,first_name,last_name,email,country_code,mobile_number,address_line_1,address_line_2,city,state,country,account_ownership,currency,photo,status',
                    'recipient',
                    'bankAccount',
                ])
                ->where(function ($query) use ($user) {
                    $query->where('receiver_user_id', $user->id)
                          ->orWhere('sender_user_id', $user->id);
                })
                ->where('type','manual_fund_transfer')
                ->latest()
                ->offset($offset)
                ->limit($limit)
                ->get();
            
            $baseQuery = $this->transaction::where('type','manual_fund_transfer')
                            ->where(function ($query) use ($user) {
                                $query->where('receiver_user_id', $user->id)
                                      ->orWhere('sender_user_id', $user->id);
                            });
                        
                    $pending = (clone $baseQuery)->where('status', 'pending')->count();
                    $processing = (clone $baseQuery)->where('status', 'processing')->count();
                    $success = (clone $baseQuery)->where('status', 'success')->count();
                    $total = (clone $baseQuery)->count();
            
            return parent::sendResponse([
                'data' => [
                    'pending' => $pending,
                    'processing' => $processing,
                    'success' => $success,
                    'total_transactions' => $total,
                    'transactions' => $transactions,
                ],
                'status' => parent::statusCode('success'),
                'message' =>  __('messages.dataFound'),
            ]);

        } catch (\Exception $e) {
            return parent::sendResponse([
                'status' => parent::statusCode('error'),
                'message' => $e->getMessage(),
            ]);
        }
    }
    
    public function agentFundTransfers(Request $request)
    {
        try {

            $user = parent::decryptToken();

            $limit = 10;
            $offset = parent::pagination($limit, $request);

            $transactions = $this->transaction::with([
                    'sender:id,first_name,last_name,email,country_code,mobile_number,address_line_1,address_line_2,city,state,country,account_ownership,currency,photo,status',
                    'receiver:id,first_name,last_name,email,country_code,mobile_number,address_line_1,address_line_2,city,state,country,account_ownership,currency,photo,status',
                    'agent:id,first_name,last_name,email,country_code,mobile_number,address_line_1,address_line_2,city,state,country,account_ownership,currency,photo,status',
                    'recipient',
                    'bankAccount',
                ])
                ->where(function ($query) use ($user) {
                    $query->where('receiver_user_id', $user->id)
                          ->orWhere('sender_user_id', $user->id)
                          ->orWhere('receiver_agent_id', $user->id);
                })
                ->where('type','manual_agent_fund_transfer')
                ->latest()
                ->offset($offset)
                ->limit($limit)
                ->get();
            
            $baseQuery = $this->transaction::where('type','manual_agent_fund_transfer')
                            ->where(function ($query) use ($user) {
                                $query->where('receiver_user_id', $user->id)
                                      ->orWhere('sender_user_id', $user->id)
                                      ->orWhere('receiver_agent_id', $user->id);
                            });
                        
                    $pending = (clone $baseQuery)->where('status', 'pending')->count();
                    $processing = (clone $baseQuery)->where('status', 'processing')->count();
                    $success = (clone $baseQuery)->where('status', 'success')->count();
                    $total = (clone $baseQuery)->count();
            
            return parent::sendResponse([
                'data' => [
                    'pending' => $pending,
                    'processing' => $processing,
                    'success' => $success,
                    'total_transactions' => $total,
                    'transactions' => $transactions,
                ],
                'status' => parent::statusCode('success'),
                'message' =>  __('messages.dataFound'),
            ]);

        } catch (\Exception $e) {
            return parent::sendResponse([
                'status' => parent::statusCode('error'),
                'message' => $e->getMessage(),
            ]);
        }
    }
    
    public function walletTransactions(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'filter' => 'nullable|in:all,paid,received,added',
                'pageNo' => 'nullable|integer|min:1',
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
    
            $query = $this->walletentrie::with('transaction')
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
    
    public function createFundTransaction(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'receiver_user_id' => 'required|exists:users,id',
                // 'agent_user_id' => 'required|exists:users,id',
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
                $sender = $this->user::where('id', $authUser->id)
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
                
                // $agent = $this->user::where('id', $request->agent_user_id)
                //     ->where('role', "agent")
                //     ->where('status', 1)
                //     ->first();
                    
                // if (!$agent) {
                //     return [
                //         'status' => parent::statusCode('error'),
                //         'message' => 'Agent not found',
                //     ];
                // }
                
                
                if ($this->moneyToCents($sender->wallet_amount) < $this->moneyToCents($amount)) {
                    return [
                        'status' => parent::statusCode('error'),
                        'message' => 'Insufficient wallet balance',
                    ];
                }
    
                $sendCurrency = strtoupper($sender->currency ?: env('STRIPE_CURRENCY', 'usd'));
                $receiveCurrency = strtoupper($receiver->currency ?: $sendCurrency);
                // $agentCurrency = strtoupper($agent->currency ?: $sendCurrency);
                $exchangeRate = $this->resolveExchangeRate($sendCurrency, $receiveCurrency);
                // $agentExchangeRate = $this->resolveExchangeRate($sendCurrency, $agentCurrency);
                
                $platformFee = number_format((float) $amount * 0.10, 2, '.', '');
                $netSendAmount = number_format((float) $amount - (float) $platformFee, 2, '.', '');
                $receiveAmount = number_format((float) $netSendAmount * (float) $exchangeRate, 2, '.', '');

                // $agentAmount = number_format((float) $netSendAmount * (float) $agentExchangeRate, 2, '.', '');
                
                
                $transaction = $this->transaction::create([
                    'sender_user_id' => $sender->id,
                    'receiver_user_id' => $receiver->id,
                    'receiver_agent_id' => null,
                    'type' => 'manual_fund_transfer',
                    'status' => 'success',
                    'send_amount' => $amount,
                    'send_currency' => $sendCurrency,
                    'receive_amount' => $receiveAmount,
                    'receive_currency' => $receiveCurrency,
                    'exchange_rate' => $exchangeRate,
                    'platform_fee' => $platformFee,
                    'net_amount' => $receiveAmount,
                    // 'agent_amount' => $agentAmount,
                    // 'agent_currency' => $agentCurrency,
                    // 'agent_exchange_rate' => $agentExchangeRate,
                    'description' => $request->note ?: null,
                    'completed_at' => now(),
                ]);
    
                $sender->decrement('wallet_amount', $amount);
    
                $senderEntriecCreate = $this->walletentrie::create([
                    'user_id' => $sender->id,
                    'transaction_id' => $transaction->id,
                    'direction' => 'send',
                    'amount' => $amount,
                    'currency' => $sendCurrency,
                    'note' => 'Payment to '.$receiver->first_name,
                ]);
                
                
                $notificationArr=['sender_id'=>$sender->id,'receiver_id'=>$sender->id,'transaction_id'=>$senderEntriecCreate->id,'message'=>"You have sent ".$amount." ".$sendCurrency." to ".$receiver->first_name." successfully",'type'=>"money_send"];
                $this->sendNotification('notification',$notificationArr);
                
                $receiver->increment('wallet_amount', $receiveAmount);
                
                $receiverEntriecCreate= $this->walletentrie::create([
                    'user_id' => $receiver->id,
                    'transaction_id' => $transaction->id,
                    'direction' => 'receive',
                    'amount' => $receiveAmount,
                    'currency' => $receiveCurrency,
                    'note' => 'Received from '.$sender->first_name,
                ]);
                
                
                $notificationArr=['sender_id'=>$sender->id,'receiver_id'=>$receiver->id,'transaction_id'=>$receiverEntriecCreate->id,'message'=>"You have received ".$receiveAmount." ".$receiveCurrency." from ".$sender->first_name,'type'=>"money_received"];
                $this->sendNotification('notification',$notificationArr);
                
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
    
    public function createAgentFundTransaction(Request $request)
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
                $sender = $this->user::where('id', $authUser->id)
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
                
                $platformFee = number_format((float) $amount * 0.10, 2, '.', '');
                $netSendAmount = number_format((float) $amount - (float) $platformFee, 2, '.', '');
                $receiveAmount = number_format((float) $netSendAmount * (float) $exchangeRate, 2, '.', '');
                $agentAmount = number_format((float) $netSendAmount * (float) $agentExchangeRate, 2, '.', '');
                
                // $receiveAmount = number_format((float) $amount * (float) $exchangeRate, 2, '.', '');
                // $agentAmount = number_format((float) $amount * (float) $agentExchangeRate, 2, '.', '');
                
                $transaction = $this->transaction::create([
                    'sender_user_id' => $sender->id,
                    'receiver_user_id' => $receiver->id,
                    'receiver_agent_id' => $agent->id,
                    'type' => 'manual_agent_fund_transfer',
                    'status' => 'processing',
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
    
                $senderEntriecCreate = $this->walletentrie::create([
                    'user_id' => $sender->id,
                    'transaction_id' => $transaction->id,
                    'direction' => 'send',
                    'amount' => $amount,
                    'currency' => $sendCurrency,
                    'note' => 'Payment to '.$receiver->first_name,
                ]);
                
                
                $notificationArr=['sender_id'=>$sender->id,'receiver_id'=>$sender->id,'transaction_id'=>$senderEntriecCreate->id,'message'=>"You have sent ".$amount." ".$sendCurrency." to ".$receiver->first_name." successfully",'type'=>"money_send"];
                $this->sendNotification('notification',$notificationArr);
                
                $receiver->increment('wallet_amount', $receiveAmount);
                
                $receiverEntriecCreate= $this->walletentrie::create([
                    'user_id' => $receiver->id,
                    'transaction_id' => $transaction->id,
                    'direction' => 'receive',
                    'amount' => $receiveAmount,
                    'currency' => $receiveCurrency,
                    'note' => 'Received from '.$sender->first_name,
                ]);
                
                $notificationArr=['sender_id'=>$sender->id,'receiver_id'=>$receiver->id,'transaction_id'=>$receiverEntriecCreate->id,'message'=>"You have received ".$receiveAmount." ".$receiveCurrency." from ".$sender->first_name,'type'=>"money_received"];
                $this->sendNotification('notification',$notificationArr);
                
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
    
    private function moneyToCents($amount): int
    {
        return (int) round(((float) $amount) * 100);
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
    
    
    public function transferHistory(Request $request)
    {
        try {
        
            $user = parent::decryptToken();

            $limit = 10;
            $offset = parent::pagination($limit, $request);

            $transactions = $this->transaction::with([
                    'sender:id,first_name,last_name,email,country_code,mobile_number,address_line_1,address_line_2,city,state,country,account_ownership,currency,photo,status',
                    'receiver:id,first_name,last_name,email,country_code,mobile_number,address_line_1,address_line_2,city,state,country,account_ownership,currency,photo,status',
                    'agent:id,first_name,last_name,email,country_code,mobile_number,address_line_1,address_line_2,city,state,country,account_ownership,currency,photo,status',
                    'recipient',
                    'bankAccount',
                ])
                ->whereNotIn('type', ['wallet_topup'])->where(function ($query) use ($user) {
                    $query->where('receiver_user_id', $user->id)
                          ->orWhere('sender_user_id', $user->id)
                          ->orWhere('receiver_agent_id', $user->id);
                })
                ->latest()
                ->offset($offset)
                ->limit($limit)
                ->get();
            
            $baseQuery = $this->transaction::whereNotIn('type', ['wallet_topup'])->where(function ($query) use ($user) {
                                    $query->where('receiver_user_id', $user->id)
                                          ->orWhere('sender_user_id', $user->id)
                                          ->orWhere('receiver_agent_id', $user->id);
                                });
                        
                    $pending = (clone $baseQuery)->where('status', 'pending')->count();
                    $processing = (clone $baseQuery)->where('status', 'processing')->count();
                    $success = (clone $baseQuery)->where('status', 'success')->count();
                    $total = (clone $baseQuery)->count();
            
            return parent::sendResponse([
                'data' => [
                    'pending' => $pending,
                    'processing' => $processing,
                    'success' => $success,
                    'total_transactions' => $total,
                    'transactions' => $transactions,
                ],
                'status' => parent::statusCode('success'),
                'message' =>  __('messages.dataFound'),
            ]);

        } catch (\Exception $e) {
            return parent::sendResponse([
                'status' => parent::statusCode('error'),
                'message' => $e->getMessage(),
            ]);
        }
    }
    
    public function exportTransferHistory(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'export_type' => 'required|in:csv,excel',
            ]);
    
            if ($validator->fails()) {
                return parent::sendResponse([
                    'status' => parent::statusCode('error'),
                    'message' => $validator->errors()->first(),
                ]);
            }
    
            $user = parent::decryptToken();
    
            $transactions = $this->transaction::with([
                    'sender:id,first_name,last_name,email,country,currency',
                    'receiver:id,first_name,last_name,email,country,currency',
                    'agent:id,first_name,last_name,email,country,currency',
                    'recipient',
                    'bankAccount',
                ])
                ->whereNotIn('type', ['wallet_topup'])
                ->where(function ($query) use ($user) {
                    $query->where('receiver_user_id', $user->id)
                        ->orWhere('sender_user_id', $user->id)
                        ->orWhere('receiver_agent_id', $user->id);
                })
                ->latest()
                ->get();
    
            $headings = [
                'ID',
                'Sender',
                'Receiver',
                'Amount',
                'Currency',
                'Country',
                'Status',
                'Date',
            ];
    
            $fileName = 'transfer-history-' . now()->format('Y-m-d-His');
    
            if ($request->export_type == 'csv') {
                $handle = fopen('php://temp', 'r+');
    
                fputcsv($handle, $headings);
    
                foreach ($transactions as $transaction) {
                    $senderName = trim(($transaction->sender->first_name ?? '') . ' ' . ($transaction->sender->last_name ?? ''));
                    $receiverName = trim(($transaction->receiver->first_name ?? '') . ' ' . ($transaction->receiver->last_name ?? ''));
    
                    $amount = $transaction->send_amount;
                    $senderCurrency = $transaction->send_currency ?? 'N/A';
                    $receiverCurrency = $transaction->receive_currency ?? 'N/A';
    
                    $senderCountry = $transaction->sender->country ?? 'N/A';
                    $receiverCountry = $transaction->receiver->country ?? 'N/A';
    
                    $currency = $senderCurrency . ' -> ' . $receiverCurrency;
                    $country = $senderCountry . ' -> ' . $receiverCountry;
    
                    $status = $transaction->status == 'success' ? 'Completed' : ucfirst($transaction->status);
    
                    fputcsv($handle, [
                        $transaction->transaction_no,
                        $senderName ?: 'N/A',
                        $receiverName ?: 'N/A',
                        number_format((float) $amount, 2, '.', ''),
                        $currency,
                        $country,
                        $status,
                        optional($transaction->created_at)->format('M d, Y'),
                    ]);
                }
    
                rewind($handle);
                $content = stream_get_contents($handle);
                fclose($handle);
    
                return response($content, 200, [
                    'Content-Type' => 'text/csv',
                    'Content-Disposition' => 'attachment; filename="' . $fileName . '.csv"',
                ]);
            }
    
            $html = '<table border="1">';
            $html .= '<thead><tr>';
    
            foreach ($headings as $heading) {
                $html .= '<th>' . htmlspecialchars($heading) . '</th>';
            }
    
            $html .= '</tr></thead><tbody>';
    
            foreach ($transactions as $transaction) {
                $senderName = trim(($transaction->sender->first_name ?? '') . ' ' . ($transaction->sender->last_name ?? ''));
                $receiverName = trim(($transaction->receiver->first_name ?? '') . ' ' . ($transaction->receiver->last_name ?? ''));
    
                $amount = $transaction->send_amount;
                $senderCurrency = $transaction->send_currency ?? 'N/A';
                $receiverCurrency = $transaction->receive_currency ?? 'N/A';
    
                $senderCountry = $transaction->sender->country ?? 'N/A';
                $receiverCountry = $transaction->receiver->country ?? 'N/A';
    
                $currency = $senderCurrency . ' -> ' . $receiverCurrency;
                $country = $senderCountry . ' -> ' . $receiverCountry;
    
                $status = $transaction->status == 'success' ? 'Completed' : ucfirst($transaction->status);
    
                $html .= '<tr>';
                $html .= '<td>' . htmlspecialchars($transaction->transaction_no) . '</td>';
                $html .= '<td>' . htmlspecialchars($senderName ?: 'N/A') . '</td>';
                $html .= '<td>' . htmlspecialchars($receiverName ?: 'N/A') . '</td>';
                $html .= '<td>' . htmlspecialchars(number_format((float) $amount, 2, '.', '')) . '</td>';
                $html .= '<td>' . htmlspecialchars($currency) . '</td>';
                $html .= '<td>' . htmlspecialchars($country) . '</td>';
                $html .= '<td>' . htmlspecialchars($status) . '</td>';
                $html .= '<td>' . htmlspecialchars(optional($transaction->created_at)->format('M d, Y')) . '</td>';
                $html .= '</tr>';
            }
    
            $html .= '</tbody></table>';
    
            return response($html, 200, [
                'Content-Type' => 'application/vnd.ms-excel',
                'Content-Disposition' => 'attachment; filename="' . $fileName . '.xls"',
            ]);
    
        } catch (\Exception $e) {
            return parent::sendResponse([
                'status' => parent::statusCode('error'),
                'message' => $e->getMessage(),
            ]);
        }
    }
    
    // public function exportTransferHistory(Request $request)
    // {
    //     try {
    //         $validator = Validator::make($request->all(), [
    //             'export_type' => 'required|in:csv,excel',
    //         ]);
    
    //         if ($validator->fails()) {
    //             return parent::sendResponse([
    //                 'status' => parent::statusCode('error'),
    //                 'message' => $validator->errors()->first(),
    //             ]);
    //         }
    
    //         $user = parent::decryptToken();
    
    //         $transactions = $this->transaction::with([
    //                 'sender:id,first_name,last_name,email,country_code,mobile_number,address_line_1,address_line_2,city,state,country,account_ownership,currency,photo,status',
    //                 'receiver:id,first_name,last_name,email,country_code,mobile_number,address_line_1,address_line_2,city,state,country,account_ownership,currency,photo,status',
    //                 'agent:id,first_name,last_name,email,country_code,mobile_number,address_line_1,address_line_2,city,state,country,account_ownership,currency,photo,status',
    //                 'recipient',
    //                 'bankAccount',
    //             ])
    //             ->whereNotIn('type', ['wallet_topup'])
    //             ->where(function ($query) use ($user) {
    //                 $query->where('receiver_user_id', $user->id)
    //                     ->orWhere('sender_user_id', $user->id)
    //                     ->orWhere('receiver_agent_id', $user->id);
    //             })
    //             ->latest()
    //             ->get();
    
    //         $headers = ['ID', 'Sender', 'Receiver', 'Amount', 'Currency', 'Country', 'Status', 'Date'];
    //         $fileName = 'transfer-history-' . now()->format('Y-m-d-His');
    
    //         if ($request->export_type == 'csv') {
    //             $handle = fopen('php://temp', 'r+');
    //             fputcsv($handle, $headers);
    
    //             foreach ($transactions as $transaction) {
    //                 $sender = trim(($transaction->sender->first_name ?? '') . ' ' . ($transaction->sender->last_name ?? ''));
    //                 $receiver = trim(($transaction->receiver->first_name ?? '') . ' ' . ($transaction->receiver->last_name ?? ''));
    
    //                 $amount = $transaction->send_amount;
    //                 $currency = $transaction->send_currency;
    
    //                 if ($transaction->receiver_user_id == $user->id && $transaction->receive_amount !== null) {
    //                     $amount = $transaction->receive_amount;
    //                     $currency = $transaction->receive_currency;
    //                 }
    
    //                 if ($transaction->receiver_agent_id == $user->id && $transaction->agent_amount !== null) {
    //                     $amount = $transaction->agent_amount;
    //                     $currency = $transaction->agent_currency;
    //                 }
    
    //                 $country = ($transaction->receiver->account_ownership ?? '') == 'us'
    //                     ? 'United States'
    //                     : 'Caribbean';
    
    //                 $status = $transaction->status == 'success' ? 'Completed' : ucfirst($transaction->status);
    
    //                 fputcsv($handle, [
    //                     $transaction->transaction_no,
    //                     $sender,
    //                     $receiver,
    //                     number_format((float) $amount, 2, '.', ''),
    //                     $currency,
    //                     $country,
    //                     $status,
    //                     optional($transaction->created_at)->format('Y-m-d H:i:s'),
    //                 ]);
    //             }
    
    //             rewind($handle);
    //             $content = stream_get_contents($handle);
    //             fclose($handle);
    
    //             return response($content, 200, [
    //                 'Content-Type' => 'text/csv',
    //                 'Content-Disposition' => 'attachment; filename="' . $fileName . '.csv"',
    //             ]);
    //         }
    
    //         $html = '<table border="1"><thead><tr>';
    
    //         foreach ($headers as $header) {
    //             $html .= '<th>' . htmlspecialchars($header) . '</th>';
    //         }
    
    //         $html .= '</tr></thead><tbody>';
    
    //         foreach ($transactions as $transaction) {
    //             $sender = trim(($transaction->sender->first_name ?? '') . ' ' . ($transaction->sender->last_name ?? ''));
    //             $receiver = trim(($transaction->receiver->first_name ?? '') . ' ' . ($transaction->receiver->last_name ?? ''));
    
    //             $amount = $transaction->send_amount;
    //             $currency = $transaction->send_currency;
    
    //             if ($transaction->receiver_user_id == $user->id && $transaction->receive_amount !== null) {
    //                 $amount = $transaction->receive_amount;
    //                 $currency = $transaction->receive_currency;
    //             }
    
    //             if ($transaction->receiver_agent_id == $user->id && $transaction->agent_amount !== null) {
    //                 $amount = $transaction->agent_amount;
    //                 $currency = $transaction->agent_currency;
    //             }
    
    //             $country = ($transaction->receiver->account_ownership ?? '') == 'us'
    //                 ? 'United States'
    //                 : 'Caribbean';
    
    //             $status = $transaction->status == 'success' ? 'Completed' : ucfirst($transaction->status);
    
    //             $html .= '<tr>';
    //             $html .= '<td>' . htmlspecialchars($transaction->transaction_no) . '</td>';
    //             $html .= '<td>' . htmlspecialchars($sender) . '</td>';
    //             $html .= '<td>' . htmlspecialchars($receiver) . '</td>';
    //             $html .= '<td>' . htmlspecialchars(number_format((float) $amount, 2, '.', '')) . '</td>';
    //             $html .= '<td>' . htmlspecialchars($currency) . '</td>';
    //             $html .= '<td>' . htmlspecialchars($country) . '</td>';
    //             $html .= '<td>' . htmlspecialchars($status) . '</td>';
    //             $html .= '<td>' . htmlspecialchars(optional($transaction->created_at)->format('Y-m-d H:i:s')) . '</td>';
    //             $html .= '</tr>';
    //         }
    
    //         $html .= '</tbody></table>';
    
    //         return response($html, 200, [
    //             'Content-Type' => 'application/vnd.ms-excel',
    //             'Content-Disposition' => 'attachment; filename="' . $fileName . '.xls"',
    //         ]);
    
    //     } catch (\Exception $e) {
    //         return parent::sendResponse([
    //             'status' => parent::statusCode('error'),
    //             'message' => $e->getMessage(),
    //         ]);
    //     }
    // }
    
    public function transferDetails(Request $request)
    {
        try {
            
            $validator = Validator::make($request->all(), [
                'transaction_id' => 'required|exists:transactions,id',
            ]);
    
            if ($validator->fails()) {
                return parent::sendResponse([
                    'status' => parent::statusCode('error'),
                    'message' => $validator->errors()->first(),
                ]);
            }
            
            $user = parent::decryptToken();

            $transaction = $this->transaction::with([
                    'sender:id,first_name,last_name,email,country_code,mobile_number,address_line_1,address_line_2,city,state,country,account_ownership,currency,photo,status',
                    'receiver:id,first_name,last_name,email,country_code,mobile_number,address_line_1,address_line_2,city,state,country,account_ownership,currency,photo,status',
                    'agent:id,first_name,last_name,email,country_code,mobile_number,address_line_1,address_line_2,city,state,country,account_ownership,currency,photo,status',
                    'recipient',
                    'bankAccount',
                ])
                ->whereNotIn('type', ['wallet_topup'])->where(function ($query) use ($user) {
                    $query->where('receiver_user_id', $user->id)
                          ->orWhere('sender_user_id', $user->id)
                          ->orWhere('receiver_agent_id', $user->id);
                })->where('id',$request->transaction_id)->first();
            
            if(!$transaction){
                return parent::sendResponse([
                    'status' => parent::statusCode('error'),
                    'message' =>  "Transaction not found",
                ]);
            }
            
            return parent::sendResponse([
                'data' => $transaction,
                'status' => parent::statusCode('success'),
                'message' =>  __('messages.dataFound'),
            ]);

        } catch (\Exception $e) {
            return parent::sendResponse([
                'status' => parent::statusCode('error'),
                'message' => $e->getMessage(),
            ]);
        }
    }
    
    public function settlementTracking(Request $request)
    {
        try {

            $user = parent::decryptToken();

            $limit = 10;
            $offset = parent::pagination($limit, $request);

            $transactions = $this->transaction::with([
                    'sender:id,first_name,last_name,email,country_code,mobile_number,address_line_1,address_line_2,city,state,country,account_ownership,currency,photo,status',
                    'receiver:id,first_name,last_name,email,country_code,mobile_number,address_line_1,address_line_2,city,state,country,account_ownership,currency,photo,status',
                    'recipient',
                    'bankAccount',
                ])
                ->where('receiver_agent_id', $user->id)
                ->whereIn('type', ['manual_transfer','manual_agent_fund_transfer'])
                ->latest()
                ->offset($offset)
                ->limit($limit)
                ->get();
            
            $baseQuery = $this->transaction::whereIn('type', ['manual_transfer','manual_agent_fund_transfer'])
                            ->where('receiver_agent_id', $user->id);
                        
                    $pending = (clone $baseQuery)->where('status', 'pending')->count();
                    $processing = (clone $baseQuery)->where('status', 'processing')->count();
                    $success = (clone $baseQuery)->where('status', 'success')->count();
                    $total = (clone $baseQuery)->count();
            
            return parent::sendResponse([
                'data' => [
                    'pending' => $pending,
                    'processing' => $processing,
                    'success' => $success,
                    'total_transactions' => $total,
                    'transactions' => $transactions,
                ],
                'status' => parent::statusCode('success'),
                'message' =>  __('messages.dataFound'),
            ]);

        } catch (\Exception $e) {
            return parent::sendResponse([
                'status' => parent::statusCode('error'),
                'message' => $e->getMessage(),
            ]);
        }
    }
    
    public function reportAnalytics(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'start_date' => 'nullable|date',
                'end_date' => 'nullable|date',
                'status' => 'nullable|in:all,pending,processing,success,failed,cancelled,refund',
            ]);
    
            if ($validator->fails()) {
                return parent::sendResponse([
                    'status' => parent::statusCode('error'),
                    'message' => $validator->errors()->first(),
                ]);
            }
    
            $user = parent::decryptToken();
    
            $query = $this->transaction::with([
                    'sender:id,account_ownership',
                    'receiver:id,account_ownership',
                ])
                ->whereIn('type', ['manual_transfer', 'manual_agent_fund_transfer'])
                ->where('receiver_agent_id', $user->id);
    
            if ($request->start_date) {
                $query->where('created_at', '>=', Carbon::parse($request->start_date)->startOfDay());
            }
    
            if ($request->end_date) {
                $query->where('created_at', '<=', Carbon::parse($request->end_date)->endOfDay());
            }
    
            if ($request->status && $request->status != 'all') {
                $query->where('status', $request->status);
            }
    
            $transactions = $query->get();
    
            $lineChartQuery = $this->transaction::query()
                ->whereIn('type', ['manual_transfer', 'manual_agent_fund_transfer'])
                ->where(function ($query) use ($user) {
                    $query->where('receiver_agent_id', $user->id)
                        ->orWhere('sender_agent_id', $user->id);
                });
    
            if ($request->start_date) {
                $lineChartQuery->where('created_at', '>=', Carbon::parse($request->start_date)->startOfDay());
            }
    
            if ($request->end_date) {
                $lineChartQuery->where('created_at', '<=', Carbon::parse($request->end_date)->endOfDay());
            }
    
            if ($request->status && $request->status != 'all') {
                $lineChartQuery->where('status', $request->status);
            }
    
            $lineChartTransactions = $lineChartQuery->get();
    
            $totalAmount = $transactions->sum('agent_amount');
    
            $netReceivable = $transactions
                ->whereIn('status', ['pending', 'processing'])
                ->sum('agent_amount');
    
            $success = $transactions->where('status', 'success')->count();
            $total = $transactions->count();
    
            $weeklyChart = [
                'labels' => ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
                'series' => [
                    [
                        'key' => 'us_to_caribbean',
                        'label' => 'US -> Caribbean',
                        'data' => array_fill(0, 7, 0),
                    ],
                    [
                        'key' => 'caribbean_to_us',
                        'label' => 'Caribbean -> US',
                        'data' => array_fill(0, 7, 0),
                    ],
                ],
            ];
    
            $statusChart = [
                'labels' => ['US -> Caribbean', 'Caribbean -> US'],
                'series' => [
                    [
                        'key' => 'pending',
                        'label' => 'Pending',
                        'data' => [0, 0],
                    ],
                    [
                        'key' => 'processing',
                        'label' => 'Processing',
                        'data' => [0, 0],
                    ],
                    [
                        'key' => 'completed',
                        'label' => 'Completed',
                        'data' => [0, 0],
                    ],
                    [
                        'key' => 'failed',
                        'label' => 'Failed',
                        'data' => [0, 0],
                    ],
                ],
            ];
    
            $statusTrackingLineChart = [
                'labels' => ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
                'series' => [
                    [
                        'key' => 'received',
                        'label' => 'Received',
                        'data' => array_fill(0, 7, 0),
                    ],
                    [
                        'key' => 'sent',
                        'label' => 'Sent',
                        'data' => array_fill(0, 7, 0),
                    ],
                ],
            ];
    
            foreach ($transactions as $transaction) {
                $senderOwnership = strtolower($transaction->sender->account_ownership ?? '');
                $receiverOwnership = strtolower($transaction->receiver->account_ownership ?? '');
    
                if ($senderOwnership == 'us' && $receiverOwnership == 'caribbean') {
                    $directionIndex = 0;
                    $weeklySeriesIndex = 0;
                } elseif ($senderOwnership == 'caribbean' && $receiverOwnership == 'us') {
                    $directionIndex = 1;
                    $weeklySeriesIndex = 1;
                } else {
                    continue;
                }
    
                $dayIndex = Carbon::parse($transaction->created_at)->dayOfWeekIso - 1;
                $weeklyChart['series'][$weeklySeriesIndex]['data'][$dayIndex]++;
    
                if ($transaction->status == 'pending') {
                    $statusChart['series'][0]['data'][$directionIndex]++;
                } elseif ($transaction->status == 'processing') {
                    $statusChart['series'][1]['data'][$directionIndex]++;
                } elseif ($transaction->status == 'success') {
                    $statusChart['series'][2]['data'][$directionIndex]++;
                } elseif (in_array($transaction->status, ['failed', 'cancelled', 'refund'])) {
                    $statusChart['series'][3]['data'][$directionIndex]++;
                }
            }
    
            foreach ($lineChartTransactions as $transaction) {
                $dayIndex = Carbon::parse($transaction->created_at)->dayOfWeekIso - 1;
    
                if ($transaction->receiver_agent_id == $user->id) {
                    $statusTrackingLineChart['series'][0]['data'][$dayIndex]++;
                }
    
                if ($transaction->sender_agent_id == $user->id) {
                    $statusTrackingLineChart['series'][1]['data'][$dayIndex]++;
                }
            }
    
            return parent::sendResponse([
                'data' => [
                    'cards' => [
                        'total_volume' => (float) $totalAmount,
                        'net_receivable' => (float) $netReceivable,
                        'settlement_success_rate' => $total > 0 ? round(($success / $total) * 100, 2) : 0,
                        'total_transactions' => $total,
                    ],
                    'transaction_analytics' => $weeklyChart,
                    'status_tracking_by_direction' => $statusChart,
                    'status_tracking_line_chart' => $statusTrackingLineChart,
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

}
