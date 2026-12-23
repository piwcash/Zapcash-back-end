<?php

namespace App\Services;

use Stripe\Stripe;
use Stripe\Account;
use Stripe\File;
use Stripe\Exception\ApiErrorException;

class StripeService
{
    
    public function __construct()
    {
        Stripe::setApiKey(config('app.stripe_secret_key'));  
    }

    
    public function connectedAccountArray($payload)
    {
        $dob = explode("-",$payload['dob']);

        $individual = [
            "first_name" => $payload['name'],
            "email" => $payload['email'],
            'dob' => [
                'day'   =>   $dob[2],
                'month' => $dob[1],
                'year'  =>  $dob[0],
            ],
        ];

        if (!empty($payload['last_name'])) {
            $individual['last_name'] = $payload['last_name'];
        }
        if (!empty($payload['mobile'])) {
            $individual['phone'] = $payload['mobile'];
        }
        if (!empty($payload['ssn'])) {
            $individual['id_number'] = $payload['ssn'];
        }

        $address = [];
        if (!empty($payload['city'])) {
            $address['city'] = $payload['city'];
        }
        if (!empty($payload['country'])) {
            $address['country'] = $payload['country'];
        }
        if (!empty($payload['address_line_1'])) {
            $address['line1'] = $payload['address_line_1'];
        }
        if (!empty($payload['address_line_2'])) {
            $address['line2'] = $payload['address_line_2'];
        }
        if (!empty($payload['postal_code'])) {
            $address['postal_code'] = $payload['postal_code'];
        }
        if (!empty($payload['state'])) {
            $address['state'] = $payload['state'];
        }
        if (!empty($address)) {
            $individual['address'] = $address;
        }

        $connectedAccountArray = [
            'type' => 'custom',
            'business_type' => 'individual',
            'country' => $payload['country'],
            'email' => $payload['email'],
            'capabilities' => [
                'card_payments' => ['requested' => true],
                'transfers' => ['requested' => true],
            ],
            'business_profile' => [
                'mcc' => '1799',
                'product_description' => 'Provider on platform',
            ],
            'individual' => $individual,
           "tos_acceptance" =>[
                "date" => time(),
                "ip"   => $_SERVER['REMOTE_ADDR'] ?? request()->ip(),
            ],
        ];

        return $connectedAccountArray;
    }
    
    public function createAccount($payload)
    {
        try{
            $connectedAccountArray = self::connectedAccountArray($payload);
            $createAccount = Account::create($connectedAccountArray);
            
            $response = ['status'=>1, 'accountID' => $createAccount->id];
        }catch (ApiErrorException $e) {
            $response = ['status'=>0, 'message' => $e->getMessage()];
        }
        return $response;
    }
    
    public function updateAccount($accountId, $payload)
    {
        try {
            $updateArray = [];

            $individual = [];

            if (!empty($payload['name'])) {
                $individual['first_name'] = $payload['name'];
            }
            if (!empty($payload['last_name'])) {
                $individual['last_name'] = $payload['last_name'];
            }
            if (!empty($payload['mobile'])) {
                $individual['phone'] = $payload['mobile'];
            }
            if (!empty($payload['ssn'])) {
                $individual['id_number'] = $payload['ssn'];
            }

            $address = [];
            if (!empty($payload['city'])) {
                $address['city'] = $payload['city'];
            }
            if (!empty($payload['country'])) {
                $address['country'] = $payload['country'];
            }
            if (!empty($payload['address_line_1'])) {
                $address['line1'] = $payload['address_line_1'];
            }
            if (!empty($payload['address_line_2'])) {
                $address['line2'] = $payload['address_line_2'];
            }
            if (!empty($payload['postal_code'])) {
                $address['postal_code'] = $payload['postal_code'];
            }
            if (!empty($payload['state'])) {
                $address['state'] = $payload['state'];
            }
            if (!empty($address)) {
                $individual['address'] = $address;
            }


            if (!empty($payload['dob'])) {
                $dob = explode("-", $payload['dob']);
                if (count($dob) === 3) {
                    $individual['dob'] = [
                        'year'  => $dob[0],
                        'month' => $dob[1],
                        'day'   => $dob[2],
                    ];
                }
            }

            if (!empty($individual)) {
                $updateArray['individual'] = $individual;
            }

            if (!empty($updateArray)) {
                $updatedAccount = \Stripe\Account::update($accountId, $updateArray);

                return [
                    'status' => 1,
                    'accountID' => $updatedAccount->id
                ];
            } else {
                return [
                    'status' => 1,
                    'message' => 'No valid fields to update'
                ];
            }

        } catch (\Stripe\Exception\ApiErrorException $e) {
            return [
                'status' => 0,
                'message' => $e->getMessage()
            ];
        }
    }

    
    public function verifyDocs($payload)
    {
        try{
            $frontFile = File::create([
                'purpose' => 'identity_document', 
                'file' => fopen('storage/app/public/uploads/documents/'.$payload['front_photo'], 'r'),  
            ]);
            
            $backFile = File::create([
                'purpose' => 'identity_document', 
                'file' => fopen('storage/app/public/uploads/documents/'.$payload['back_photo'], 'r'),  
            ]);
            
            if($frontFile->id && $backFile->id){
                $account = \Stripe\Account::update($payload['accountID'],[
    				"individual" => [
        					"verification"=> [
        					"document"=> [
            					"back"=> $backFile->id,
            					"details"=> null,
            					"details_code"=> null,
            					"front"=> $frontFile->id
        				    ],
        				],
                    ]
    			]);
    			
    			$response = ["status" => 1, "verificationStatus" => $account['individual']['verification']->status];
	        }
	        else{
	            $response = ["status" => 0,"message" => __('messages.wrong')];
	        }
        }catch (ApiErrorException $e) {
            $response = ['status'=>0, 'message' => $e->getMessage()];
        }
        return $response;
    }
    
    public function createAccountLink($payload)
    {
        try {
    
            $createAccountLink = \Stripe\AccountLink::create([
    
                'account' => $payload['accountID'],
    
                'refresh_url' => $payload['refresh_url'],
    
                'return_url' => $payload['return_url'],
    
                'type' => 'account_onboarding',
                'collection_options' => [
                    'fields' => 'eventually_due',
                    'future_requirements' => 'include',
                ],
            ]);
    
            $response = [
                "status" => 1,
                "url" => $createAccountLink->url,
                "expires_at" => $createAccountLink->expires_at
            ];
    
        } catch (ApiErrorException $e) {
    
            $response = [
                'status' => 0,
                'message' => $e->getMessage()
            ];
        }
    
        return $response;
    }
    
    public function createBankToken($payload)
    {
        try{
            $createBankToken = \Stripe\Token::create(array(
				"bank_account" => array(
					"country" => "US",
					"currency" => "usd",
					"account_holder_name" => $payload['account_holder_name'],
					"account_holder_type" => "individual",
					"routing_number" => $payload['routing_number'],
					"account_number" => $payload['account_number']
				)
			));
			
            $response = ["status" => 1, "bankToken" => $createBankToken->id];
        }catch (ApiErrorException $e) {
            $response = ['status'=>0, 'message' => $e->getMessage()];
        }
        return $response;
    }
    
    public function createExternalAccount($payload)
    {
        try{
            $stripe = new \Stripe\StripeClient(config('app.stripe_secret_key')); 
            
            $createExternalAccount = $stripe->accounts->createExternalAccount(
                $payload['accountID'],
                ['external_account' => $payload['bankToken']]
            );
			
            $response = ["status" => 1, "externalAccountID" => $createExternalAccount->id,"externalAccount" => $createExternalAccount];
        }catch (ApiErrorException $e) {
            $response = ['status'=>0, 'message' => $e->getMessage()];
        }
        return $response;
    }
        public function listExternalAccounts($payload)
    {
        try{
            $account = Account::retrieve($payload['accountID']);

            $externalAccounts = $account->external_accounts->all([
                'limit' => 10, 
            ]);
			
            $response = ["status" => 1, "externalAccounts" => $externalAccounts];
        }catch (ApiErrorException $e) {
            $response = ['status'=>0, 'message' => $e->getMessage()];
        }
        return $response;
    }
    public function updateExternalAccount($payload)
    {
        try{
            $stripe = new \Stripe\StripeClient(config('app.stripe_secret_key')); 
            
            $updateExternalAccount = $stripe->accounts->updateExternalAccount(
                $payload['accountID'],
                $payload['externalAccountID'],
                [
                    'default_for_currency' => true,
                ]
            );
		
            $response = ["status" => 1];
        }catch (ApiErrorException $e) {
            $response = ['status'=>0, 'message' => $e->getMessage()];
        }
        return $response;
    }
    
      public function deleteExternalAccount($payload)
    {
        try{
            $stripe = new \Stripe\StripeClient(config('app.stripe_secret_key')); 
            
            $deleteExternalAccount = $stripe->accounts->deleteExternalAccount(
                $payload['accountID'],
                $payload['externalAccountID']
            );
		
            $response = ["status" => 1];
        }catch (ApiErrorException $e) {
            $response = ['status'=>0, 'message' => $e->getMessage()];
        }
        return $response;
    }
    
    //     public function attachPaymentMethodToCustomer($payload)
    // {
    //     try {
    //         $stripe = new \Stripe\StripeClient(config('app.stripe_secret_key'));
    
    //         $paymentMethod = $stripe->paymentMethods->attach(
    //             $payload['payment_method_id'],
    //             ['customer' => $payload['customer_id']]
    //         );
    
    //         $response = [
    //             'status' => 1,
    //             'paymentMethodID' => $paymentMethod->id,
    //             'paymentMethod' => $paymentMethod
    //         ];
    //     } catch (\Stripe\Exception\ApiErrorException $e) {
    //         $response = ['status' => 0, 'message' => $e->getMessage()];
    //     }
    
    //     return $response;
    // }
    
    public function attachPaymentMethodToCustomer($payload)
    {
        try {
            $stripe = new \Stripe\StripeClient(config('app.stripe_secret_key'));
    
            $paymentMethod = $stripe->paymentMethods->attach(
                $payload['payment_method_id'],
                ['customer' => $payload['customer_id']]
            );
    
            $customer = $stripe->customers->retrieve($payload['customer_id']);
    
            if (empty($customer->invoice_settings->default_payment_method)) {
                $stripe->customers->update(
                    $payload['customer_id'],
                    [
                        'invoice_settings' => [
                            'default_payment_method' => $payload['payment_method_id'],
                        ],
                    ]
                );
            }
    
            return [
                'status' => 1,
                'paymentMethodID' => $paymentMethod->id,
                'paymentMethod' => $paymentMethod
            ];
    
        } catch (\Stripe\Exception\ApiErrorException $e) {
            return ['status' => 0, 'message' => $e->getMessage()];
        }
    }
    
    public function listCustomerPaymentMethods($customerId)
    {
        try {
            $stripe = new \Stripe\StripeClient(config('app.stripe_secret_key'));
    
            $customer = $stripe->customers->retrieve($customerId);
    
            $defaultPaymentMethod = $customer->invoice_settings->default_payment_method;
    
            $paymentMethods = $stripe->paymentMethods->all([
                'customer' => $customerId,
                'type' => 'card',
            ]);
    
            $data = [];
            foreach ($paymentMethods->data as $method) {
                $method->is_default = ($method->id == $defaultPaymentMethod) ? 1 : 0;
                $data[] = $method;
            }
    
            return [
                'status' => 1,
                'paymentMethods' => $data
            ];
    
        } catch (\Stripe\Exception\ApiErrorException $e) {
            return ['status' => 0, 'message' => $e->getMessage()];
        }
    }
    
    public function detachPaymentMethod($paymentMethodId)
    {
        try {
            $stripe = new \Stripe\StripeClient(config('app.stripe_secret_key'));
    
            $paymentMethod = $stripe->paymentMethods->retrieve($paymentMethodId);
            $customerId = $paymentMethod->customer;
    
            $customer = $stripe->customers->retrieve($customerId);
            $defaultPaymentMethod = $customer->invoice_settings->default_payment_method;
    
            $detached = $stripe->paymentMethods->detach($paymentMethodId);
    
            if ($paymentMethodId == $defaultPaymentMethod) {
    
                $paymentMethods = $stripe->paymentMethods->all([
                    'customer' => $customerId,
                    'type' => 'card',
                ]);
    
                if (!empty($paymentMethods->data)) {
                    $stripe->customers->update($customerId, [
                        'invoice_settings' => [
                            'default_payment_method' => $paymentMethods->data[0]->id
                        ],
                    ]);
                } else {
                    $stripe->customers->update($customerId, [
                        'invoice_settings' => [
                            'default_payment_method' => null
                        ],
                    ]);
                }
            }
    
            return [
                'status' => 1,
                'message' => 'Payment method detached successfully.',
                'detached' => $detached
            ];
    
        } catch (\Stripe\Exception\ApiErrorException $e) {
            return ['status' => 0, 'message' => $e->getMessage()];
        }
    }
    
    public function setDefaultPaymentMethod($payload)
    {
        try {
            $stripe = new \Stripe\StripeClient(config('app.stripe_secret_key'));
    
            $paymentMethod = $stripe->paymentMethods->retrieve($payload['payment_method_id']);
    
            if ($paymentMethod->customer != $payload['customer_id']) {
                return [
                    'status' => 0,
                    'message' => 'This card does not belong to the customer.'
                ];
            }
    
            $stripe->customers->update(
                $payload['customer_id'],
                [
                    'invoice_settings' => [
                        'default_payment_method' => $payload['payment_method_id'],
                    ],
                ]
            );
    
            return [
                'status' => 1,
                'message' => 'Default card set successfully'
            ];
    
        } catch (\Stripe\Exception\ApiErrorException $e) {
            return [
                'status' => 0,
                'message' => $e->getMessage()
            ];
        }
    }
    
    //Payment api's
    public function createPaymentToken($payload)
    {
        try{
            $stripe = new \Stripe\StripeClient(env('STRIPE_PUBLISHABLE_KEY')); 
            $createPaymentToken = $stripe->tokens->create([
              'card' => [
                'number' => $payload['cardNumber'],
                'exp_month' => $payload['expMonth'],
                'exp_year' => $payload['expYear'],
                'cvc' => $payload['cvc'],
              ],
            ]);
			
            $response = ["status" =>1, "paymentToken"=> $createPaymentToken->id, "cardType"=>$createPaymentToken['card']['brand']];
        }catch (ApiErrorException $e) {
            $response = ['status'=>0, 'message' => $e->getMessage()];
        }
        return $response;
    }
    
    public function createCustomer($payload)
    {
        try{
            $stripe = new \Stripe\StripeClient(config('app.stripe_secret_key'));
            
            $createCustomer = $stripe->customers->create([
            	'email' => $payload['email'],
            	'name'  => $payload['name']
            ]);
			
            $response = ["status" =>1, "customerID"=>$createCustomer->id];
        }catch (ApiErrorException $e) {
            $response = ['status'=>0, 'message' => $e->getMessage()];
        }
        return $response;
    }
    
    public function createWalletTopupPaymentIntent($payload)
    {
        try {
            $stripe = new \Stripe\StripeClient(config('app.stripe_secret_key'));
    
            $intent = $stripe->paymentIntents->create([
                'amount' => (int) round($payload['amount'] * 100),
                'currency' => strtolower($payload['currency']),
                'customer' => $payload['customer_id'],
                'payment_method' => $payload['payment_method_id'],
                'confirm' => true,
                'payment_method_types' => ['card'],
                'payment_method_options' => [
                    'card' => [
                        'request_three_d_secure' => 'automatic',
                    ],
                ],
                'description' => 'Wallet topup '.$payload['transaction_no'],
                'metadata' => [
                    'flow' => 'wallet_topup',
                    'user_id' => (string) $payload['user_id'],
                    'transaction_id' => (string) $payload['transaction_id'],
                ],
            ], [
                'idempotency_key' => 'wallet_topup_'.$payload['transaction_id'],
            ]);
    
            return [
                'status' => 1,
                'payment_intent_id' => $intent->id,
                'client_secret' => $intent->client_secret,
                'payment_status' => $intent->status,
                'requires_action' => $intent->status === 'requires_action' ? 1 : 0,
                'next_action' => $intent->next_action,
            ];
        } catch (\Stripe\Exception\ApiErrorException $e) {
            return ['status' => 0, 'message' => $e->getMessage()];
        }
    }
    
    public function createTransfer($payload)
    {
        try{
            $stripe = new \Stripe\StripeClient(config('app.stripe_secret_key'));
            
            $createTransfer = $stripe->transfers->create([ 
        	  'amount' => (int) round(100 * $payload['amount']),
        	  'currency' => env('STRIPE_CURRENCY'),
        	  'destination' => $payload['accountID'],
        	]);
			
            $response = ["status" => 1, 'transferID'=> $createTransfer->id];
        }catch (ApiErrorException $e) {
            $response = ['status'=>0, 'message' => $e->getMessage()];
        }
        return $response;
    }
    
    public function createReversal($payload)
    {
        try{
            $stripe = new \Stripe\StripeClient(config('app.stripe_secret_key'));
            
			$createReversal = $stripe->transfers->createReversal(
              $payload['transferID'],
              ['amount' => 100 * $payload['amount']]
            );
            $response = ["status" => 1];
        }catch (ApiErrorException $e) {
            $response = ['status'=>0, 'message' => $e->getMessage()];
        }
        return $response;
    }
    
    public function createRefund($payload)
    {
        try{
            $stripe = new \Stripe\StripeClient(config('app.stripe_secret_key'));
            
			$createRefund = $stripe->refunds->create([
              'payment_intent' => $payload['paymentIntentID'],    
              'amount' => 100 * $payload['amount']
            ]);

            $response = ["status" => 1];
        }catch (ApiErrorException $e) {
            $response = ['status'=>0, 'message' => $e->getMessage()];
        }
        return $response;
    }
    
        public function getVerificationStatus($payload)
    {
        try{
            $stripe = new \Stripe\StripeClient(config('app.stripe_secret_key'));
            
            $account = Account::retrieve($payload['accountID']);
            
		    $response = ['status'=>1, 'account' => $account];

            
        }catch (ApiErrorException $e) {
            $response = ['status'=>0, 'message' => $e->getMessage()];
        }
        return $response;
    }
    
    public function validateBankAccount(array $payload)
    {
        try {
            $bankToken = \Stripe\Token::create([
                "bank_account" => [
                    "country" => strtoupper($payload["bank_country"]),
                    "currency" => strtolower($payload["currency"]),
                    "account_holder_name" => $payload["account_holder_name"],
                    "account_holder_type" => "individual",
                    "routing_number" => $payload["routing_number"],
                    "account_number" => $payload["account_number"],
                ]
            ]);
    
            return [
                "status" => 1,
                "bank_token" => $bankToken->id,
                "bank_name" => $bankToken->bank_account->bank_name ?? null,
                "last4" => $bankToken->bank_account->last4 ?? null,
                "fingerprint" => $bankToken->bank_account->fingerprint ?? null,
            ];
    
        } catch (ApiErrorException $e) {
            return [
                "status" => 0,
                "message" => $e->getMessage(),
            ];
        }
    }
    
}
