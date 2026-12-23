<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Traits\AuthTrait;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\Services\StripeService;
use Stripe\Stripe;
use Stripe\SetupIntent;
use Illuminate\Support\Facades\Http;


class AuthController extends Controller
{
    use AuthTrait;
    
    public function addPhoneNumber(Request $request)
    {
        DB::beginTransaction();
    
        try {
    
            $user = parent::decryptToken();
            $userID = $user->id;
    
            $validator = Validator::make($request->all(), [
                "country_code" => ["required"],
                "mobile_number" => ["required","numeric","digits_between:6,15"],
                "account_ownership" => ["required","in:us,caribbean"],
            ]);
    
            if ($validator->fails()) {
    
                $response = [
                    "status" => parent::statusCode("error"),
                    "message" => $validator->errors()->first(),
                ];
    
                return parent::sendResponse($response);
            }
    
            $fullPhoneNumber = $request->country_code.$request->mobile_number;
    
            $checkPhone = $this->user::where("mobile_number", $request->mobile_number)
                ->where("country_code", $request->country_code)
                ->where("id","!=",$userID)
                ->first();
    
            if ($checkPhone) {
    
                $response = [
                    "status" => parent::statusCode("error"),
                    "message" => "Phone number already used",
                ];
    
                return parent::sendResponse($response);
            }
            
            // $otp = rand(1000,9999);
            $otp = 1111;
            
            $this->user::where("id",$userID)->update([
                "country_code"     => $request->country_code,
                "mobile_number"     => $request->mobile_number,
                "account_ownership"     => $request->account_ownership,
                "mobile_otp"       => $otp,
                "is_phone_verified"=> 0,
                "mobile_otp_expire_at"    => now()->addMinutes(10),
            ]);
            
            
            DB::commit();
            
            // $message="your zapcash account verification OTP: ". $otp;
            // parent::sendSms($request->country_code.$request->mobile_number,$message);
            
            $response = [
                "status" => parent::statusCode("success"),
                "message" => "OTP sent successfully",
                "otp" => $otp
            ];
    
        } catch (\Exception $e) {
    
            DB::rollBack();
    
            $response = [
                "status" => parent::statusCode("error"),
                "message" => $e->getMessage(),
            ];
        }
    
        return parent::sendResponse($response);
    }
    
    public function verifyMobileOtp(Request $request)
    {
        DB::beginTransaction();
    
        try {
    
            $user = parent::decryptToken();
            $userID = $user->id;
    
            $validator = Validator::make($request->all(), [
                "otp" => ["required","numeric","digits:4"],
            ]);
    
            if ($validator->fails()) {
    
                $response = [
                    "status" => parent::statusCode("error"),
                    "message" => $validator->errors()->first(),
                ];
    
                return parent::sendResponse($response);
            }
    
            $userDetails = $this->user::where("id",$userID)->first();
    
            if (!$userDetails) {
    
                $response = [
                    "status" => parent::statusCode("error"),
                    "message" => "User not found",
                ];
    
                return parent::sendResponse($response);
            }
    
            if ($userDetails->mobile_otp != $request->otp) {
    
                $response = [
                    "status" => parent::statusCode("error"),
                    "message" => "Invalid OTP",
                ];
    
                return parent::sendResponse($response);
            }
     
            if ($userDetails->mobile_otp_expire_at < now()) {
    
                $response = [
                    "status" => parent::statusCode("error"),
                    "message" => "OTP expired",
                ];
    
                return parent::sendResponse($response);
            }
    
            $this->user::where("id",$userID)->update([
                "is_phone_verified" => 1,
                "mobile_otp" => null,
                "mobile_otp_expire_at" => null,
            ]);
    
            DB::commit();
    
            $response = [
                "status" => parent::statusCode("success"),
                "message" => "Phone number verified successfully",
            ];
    
        } catch (\Exception $e) {
    
            DB::rollBack();
    
            $response = [
                "status" => parent::statusCode("error"),
                "message" => $e->getMessage(),
            ];
        }
    
        return parent::sendResponse($response);
    }
    
    public function createProfile(Request $request)
    {
        $transactionStarted = false;

        try {
            $user = parent::decryptToken();
            $userID = $user->id;

            $validator = Validator::make($request->all(), [
                "first_name" => ["required", "string", "max:255"],
                "last_name" => ["required", "string", "max:255"],
                "dob" => ["required", "date_format:Y-m-d"],
                "address_line_1" => ["required", "string"],
                "address_line_2" => ["nullable", "string"],
                "city" => ["required", "string"],
                "state" => ["required", "string"],
                "postal_code" => ["required", "string", "max:20"],
                "currency" => ["required", "string", "max:3"],
                "country" => ["required", "string"],
                "two_digit_country_code" => ["required", "nullable", "string", "size:2"],
                "photo" => ["nullable", "image"],
                "is_bank_details" => ["required", "in:0,1"],
                "ssn" => ["nullable", "string"],
                "account_ownership"  => ["required","in:us,caribbean"],
            ]);

            if ($validator->fails()) {

                $response = [
                    "status" => parent::statusCode("error"),
                    "message" => $validator->errors()->first(),
                ];

                return parent::sendResponse($response);
            }
            
            $ssn = $request->ssn ?? $request->ssn_number;

            if ((int) $request->is_bank_details === 1 && empty($ssn)) {

                $response = [
                    "status" => parent::statusCode("error"),
                    "message" => "The ssn field is required when bank details is 1.",
                ];

                return parent::sendResponse($response);
            }

            DB::beginTransaction();
            $transactionStarted = true;

            $userDetails = $this->user::where("id", $userID)->first();

            if (!$userDetails) {

                DB::rollBack();
                $transactionStarted = false;

                $response = [
                    "status" => parent::statusCode("error"),
                    "message" => "User not found",
                ];

                return parent::sendResponse($response);
            }

            $payload = $request->only([
                "first_name",
                "last_name",
                "dob",
                "address_line_1",
                "address_line_2",
                "city",
                "state",
                "country",
                "currency",
                "two_digit_country_code",
                "postal_code",
                "is_bank_details",
            ]);

            if ($request->file("photo")) {

                $file = parent::uploadSingleFile("photo", "profilePictures", $request);

                if ($file["success"] == 1) {

                    if (!empty($userDetails->photo)) {
                        parent::unlinkFile("profilePictures", $userDetails->photo);
                    }

                    $payload["photo"] = $file["fileName"];
                }
            }
            
            $stripeService = new StripeService();
            
            if ((int) $request->is_bank_details === 1) {

                $stripePayload = [
                    "name" => $request->first_name,
                    "last_name" => $request->last_name,
                    "email" => $user->email,
                    "dob" => $request->dob,
                    "country" => strtoupper($request->two_digit_country_code),
                    "mobile" => ($user->country_code ?? "") . ($user->mobile_number ?? ""),
                    "address_line_1" => $request->address_line_1,
                    "address_line_2" => $request->address_line_2,
                    "city" => $request->city,
                    "state" => $request->state,
                    "postal_code" => $request->postal_code,
                    "ssn" => $request->ssn,
                ];

                if (empty($userDetails->stripe_account_id)) {

                    $stripeAccount = $stripeService->createAccount($stripePayload);

                    if ($stripeAccount["status"] == 0) {

                        DB::rollBack();
                        $transactionStarted = false;

                        $response = [
                            "status" => parent::statusCode("error"),
                            "message" => $stripeAccount["message"],
                        ];

                        return parent::sendResponse($response);
                    }

                    $payload["stripe_account_id"] = $stripeAccount["accountID"];
                    
                    
                    
                } else {

                    $stripeAccount = $stripeService->updateAccount($userDetails->stripe_account_id, $stripePayload);

                    if ($stripeAccount["status"] == 0) {

                        DB::rollBack();
                        $transactionStarted = false;

                        $response = [
                            "status" => parent::statusCode("error"),
                            "message" => $stripeAccount["message"],
                        ];

                        return parent::sendResponse($response);
                    }
                }
            }
            
            if (empty($userDetails->customer_id)) {
            
                $customerPayload = [
                    'name'  => trim(($request->first_name ?? '') . ' ' . ($request->last_name ?? '')),
                    'email' => $userDetails->email,
                ];

                $customerResponse = $stripeService->createCustomer($customerPayload);
    
                if ($customerResponse['status'] == 0) {
    
                    DB::rollBack();
                    $transactionStarted = false;

                    $response = [
                        "status" => parent::statusCode("error"),
                        "message" => $customerResponse["message"],
                    ];

                    return parent::sendResponse($response);
                }
    
                $payload['customer_id']= $customerResponse['customerID'];
            }
            
            if (!empty($request->currency)) {
                $payload['currency'] = strtoupper(trim($request->currency));
            }
            
            if($user->step<3){
                $payload["step"] = 3;
            }
            
            $payload["updated_at"] = date("Y-m-d H:i:s");

            $userDetails->update($payload);

            DB::commit();
            $transactionStarted = false;

            $userDetails = $this->user::where("id", $userID)->first();

            $response = [
                "data" => $userDetails,
                "status" => parent::statusCode("success"),
                "message" => __("messages.profileUpdatedSuccess"),
            ];

        } catch (\Exception $e) {

            if ($transactionStarted) {
                DB::rollBack();
            }

            $response = [
                "status" => parent::statusCode("error"),
                "message" => $e->getMessage(),
            ];
        }
        return parent::sendResponse($response);
    }
    
        public function updateSteps(Request $request)
    {
        try {
            $user = parent::decryptToken();
            $userID = $user->id;

            $payload = $request->only(["step","is_biometric"]);
            
            $payload["updated_at"] = date("Y-m-d h:i:s");
            $update = $this->user::where(["id" => $userID])->update($payload);

            if ($update) {
                
                $userDetails = $this->user::where(["id" => $userID])->first();
                $response = [
                    "data" => $userDetails,
                    "status" => parent::statusCode("success"),
                    "message" => __("messages.profileUpdatedSuccess"),
                ];
            } else {
                $response = [
                    "status" => parent::statusCode("error"),
                    "message" => __("messages.wrong"),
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
    
        public function updateProfile(Request $request)
    {
        try {
            $user = parent::decryptToken();
            $userID = $user->id;

            $payload = $request->only(["first_name","last_name"]);
            
            $payload["updated_at"] = date("Y-m-d h:i:s");
            
            if ($request->file("photo")) {

                $file = parent::uploadSingleFile("photo", "profilePictures", $request);

                if ($file["success"] == 1) {

                    if (!empty($user->photo)) {
                        parent::unlinkFile("profilePictures", $user->photo);
                    }

                    $payload["photo"] = $file["fileName"];
                }
            }
            
            $update = $this->user::where(["id" => $userID])->update($payload);

            if ($update) {
                
                $userDetails = $this->user::where(["id" => $userID])->first();
                $response = [
                    "data" => $userDetails,
                    "status" => parent::statusCode("success"),
                    "message" => __("messages.profileUpdatedSuccess"),
                ];
            } else {
                $response = [
                    "status" => parent::statusCode("error"),
                    "message" => __("messages.wrong"),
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

    public function addBank(Request $request)
    {
        try {
            $user = parent::decryptToken();
            $userID = $user->id;
            
            $payload = $request->all();
            
            $stripeService = new StripeService();
            $createBankToken = $stripeService->createBankToken($payload);
           
            if($createBankToken['status']==1){
                
                $array=['accountID'=>$user->stripe_account_id,'bankToken'=>$createBankToken['bankToken']];
               
                $createExternalAccount = $stripeService->createExternalAccount($array);
                if($createExternalAccount['status']==1){
                    
                    $checkBankAccounts=$this->bankaccount::where('user_id',$userID)->first();
                    
                    $isDefault=0;
                    $bankID=$createExternalAccount['externalAccount']->id;
                    
                    if(!$checkBankAccounts){
                        
                        $isDefault=1;
                        
                        $array3=["accountID"=>$user->stripe_account_id,"externalAccountID"=>$bankID,];
                        $updateExternalAccount = $stripeService->updateExternalAccount($array3);
                        
                        if($updateExternalAccount['status']==1){
                            
                        }else{
                    
                            $response = [
                                "status" => parent::statusCode("error"),
                                "message" => $updateExternalAccount['message'],
                            ];
                            
                            return parent::sendResponse($response);
                        }
                        
                    }
                    
                    $bankName=$request->bank_name??$createExternalAccount['externalAccount']->bank_name;
                    
                    $last4=$createExternalAccount['externalAccount']->last4;
                    
                    $array2=["user_id"=>$userID,"bank_name"=>$bankName,"bank_id"=>$bankID,"last4"=>$last4,"currency"=>"usd","is_default"=>$isDefault];
                    
                    $bankaccount=$this->bankaccount::create($array2);
                    
                        if ($user->step == 4 || $user->step == 5) {
                            $this->user::where('id',$userID)->update(['step'=>6]);
                        }
                    
                    $response = [
                        "data" => $bankaccount,
                        "status" => parent::statusCode("success"),
                        "message" => __("messages.createdSuccess",['name'=>"Bank Account"]),
                    ];
                
                }else{
                    
                    $response = [
                        "status" => parent::statusCode("error"),
                        "message" => $createExternalAccount['message'],
                    ];
                     return parent::sendResponse($response);
                }
            
            }else{
                
                $response = [
                    "status" => parent::statusCode("error"),
                    "message" => $createBankToken['message'],
                ];
                 return parent::sendResponse($response);
            }

            
            
            
        } catch (\Exception $e) {
            $response = [
                "status" => parent::statusCode("error"),
                "message" => $e->getMessage(),
            ];
        }
        return parent::sendResponse($response);
    }
    
    
    public function uploadDocuments(Request $request)
    {
        try {
            $user = parent::decryptToken();
            $userID = $user->id;

            $validator = Validator::make($request->all(), [
                "document_type" => ["required"],
                "front_photo" => ["required", "image"],
                "back_photo" => ["required", "image"],
            ]);

            if ($validator->fails()) {
                $response = [
                    "status" => parent::statusCode("error"),
                    "message" => $validator->errors()->first(),
                ];

                return parent::sendResponse($response);
            }

            $userDetails = $this->user::where("id", $userID)->first();

            if (!$userDetails) {
                $response = [
                    "status" => parent::statusCode("error"),
                    "message" => "User not found",
                ];

                return parent::sendResponse($response);
            }

            if ((int) $userDetails->is_bank_details != 1) {
                $response = [
                    "status" => parent::statusCode("error"),
                    "message" => "Please complete bank details before uploading documents.",
                ];

                return parent::sendResponse($response);
            }

            if (empty($userDetails->stripe_account_id)) {
                $response = [
                    "status" => parent::statusCode("error"),
                    "message" => "Stripe account not found. Please complete profile first.",
                ];

                return parent::sendResponse($response);
            }

            $payload = [];
            $frontPhoto = $userDetails->front_photo;
            $backPhoto = $userDetails->back_photo;

            if ($request->file("front_photo")) {
                $file = parent::uploadSingleFile("front_photo", "documents", $request);

                if ($file["success"] == 0) {
                    $response = [
                        "status" => parent::statusCode("error"),
                        "message" => $file["message"],
                    ];

                    return parent::sendResponse($response);
                }

                $frontPhoto = $file["fileName"];
                $payload["front_photo"] = $file["fileName"];
            }

            if ($request->file("back_photo")) {
                $file = parent::uploadSingleFile("back_photo", "documents", $request);

                if ($file["success"] == 0) {
                    $response = [
                        "status" => parent::statusCode("error"),
                        "message" => $file["message"],
                    ];

                    return parent::sendResponse($response);
                }

                $backPhoto = $file["fileName"];
                $payload["back_photo"] = $file["fileName"];
            }

            if (empty($frontPhoto) || empty($backPhoto)) {
                $response = [
                    "status" => parent::statusCode("error"),
                    "message" => "Front photo and back photo are required.",
                ];

                return parent::sendResponse($response);
            }

            $stripeService = new StripeService();

            $verifyDocs = $stripeService->verifyDocs([
                "accountID" => $userDetails->stripe_account_id,
                "front_photo" => $frontPhoto,
                "back_photo" => $backPhoto,
            ]);

            if ($verifyDocs["status"] == 0) {
                $response = [
                    "status" => parent::statusCode("error"),
                    "message" => $verifyDocs["message"],
                ];

                return parent::sendResponse($response);
            }

            if (!empty($payload["front_photo"]) && !empty($userDetails->front_photo)) {
                parent::unlinkFile("documents", $userDetails->front_photo);
            }

            if (!empty($payload["back_photo"]) && !empty($userDetails->back_photo)) {
                parent::unlinkFile("documents", $userDetails->back_photo);
            }

            if ($userDetails->step < 4) {
                $payload["step"] = 4;
            }
            
            if ($request->document_type) {
                $payload["document_type"] = $request->document_type;
            }

            $payload["updated_at"] = date("Y-m-d H:i:s");

            $userDetails->update($payload);

            $userDetails = $this->user::where("id", $userID)->first();

            $response = [
                "data" => $userDetails,
                "verification_status" => $verifyDocs["verificationStatus"],
                "status" => parent::statusCode("success"),
                "message" => "Documents uploaded successfully.",
            ];

        } catch (\Exception $e) {
            $response = [
                "status" => parent::statusCode("error"),
                "message" => $e->getMessage(),
            ];
        }

        return parent::sendResponse($response);
    }
    
    // For Add Card
     public function createSetupIntent(Request $request)
    {
        try {
            $user = parent::decryptToken();
    
            Stripe::setApiKey(config('app.stripe_secret_key'));
    
            $setupIntent = SetupIntent::create([
                'customer' => $user->customer_id,
            ]);
            
            $response = [
                "data" => $setupIntent,
                "status" => parent::statusCode("success"),
                "message" => __("messages.dataFound"),
            ];
       
        } catch (\Exception $e) {
            
            $response = [
                "status" => parent::statusCode('error'),
                "message" => $e->getMessage()
            ];
        }
        
        return parent::sendResponse($response);
    }
    
    
    public function contactUs(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                "email" => "required|email",
                "subject" => "nullable|string",
                "message" => "nullable|string",
            ]);

            if ($validator->fails()) {
                $message = $validator->messages()->first();
                $response = [
                    "status" => parent::statusCode("error"),
                    "message" => $message,
                ];
            } else {
                $payload = $request->all();
                $data = $this->contactus::create($payload);

                $response = [
                    "data" => $data,
                    "status" => parent::statusCode("success"),
                    "message" => __("messages.contactUsSuccess"),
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
    
    public function updateExchangeRate(Request $request)
    {
        $baseCurrency = 'USD';
    
        $currencies = collect([
            'USD', // US Dollar
        
            // Independent Caribbean countries
            'JMD', // Jamaican Dollar
            'TTD', // Trinidad and Tobago Dollar
            'XCD', // East Caribbean Dollar
            'BBD', // Barbadian Dollar
            'BSD', // Bahamian Dollar
            'DOP', // Dominican Peso
            'HTG', // Haitian Gourde
            'CUP', // Cuban Peso
        
            // Caribbean territories
            'KYD', // Cayman Islands Dollar
            'AWG', // Aruban Florin
            'ANG', // Netherlands Antillean Guilder (still supported by many APIs)
            'XCG', // Caribbean Guilder (Curaçao & Sint Maarten - may not be supported by all APIs)
        
            // Nearby Caribbean / CARICOM countries
            'BZD', // Belize Dollar
            'GYD', // Guyanese Dollar
            'SRD', // Surinamese Dollar
            'EUR', // Euro
        ]);
    
        $response = Http::timeout(15)
            ->retry(3, 1000)
            ->acceptJson()
            ->get("https://open.er-api.com/v6/latest/{$baseCurrency}");
    
        if (!$response->successful()) {
            return response()->json([
                'status' => 400,
                'message' => 'Failed to fetch exchange rates',
            ], 400);
        }
    
        $data = $response->json();
    
        if (($data['result'] ?? null) !== 'success') {
            return response()->json([
                'status' => 400,
                'message' => 'Invalid exchange rate response',
            ], 400);
        }
    
        $rates = $data['rates'] ?? [];
        $updated = 0;
    
        foreach ($currencies as $fromCurrency) {
            foreach ($currencies as $toCurrency) {
                if ($fromCurrency === $toCurrency) {
                    $rate = 1;
                } else {
                    $fromUsdRate = $fromCurrency === 'USD' ? 1 : ($rates[$fromCurrency] ?? null);
                    $toUsdRate = $toCurrency === 'USD' ? 1 : ($rates[$toCurrency] ?? null);
    
                    if (!$fromUsdRate || !$toUsdRate) {
                        continue;
                    }
    
                    $rate = (float) $toUsdRate / (float) $fromUsdRate;
                }
    
                $this->exchangerate::updateOrCreate(
                    [
                        'base_currency' => $fromCurrency,
                        'quote_currency' => $toCurrency,
                    ],
                    [
                        'rate' => number_format((float) $rate, 8, '.', ''),
                        'provider' => 'open.er-api.com',
                        'fetched_at' => now(),
                    ]
                );
    
                $updated++;
            }
        }
    
        return response()->json([
            'status' => 200,
            'message' => 'Exchange rates updated successfully',
            'updated' => $updated,
        ]);
    }
    
    public function getNotificationsList(Request $request)
    {
        try {
            
            $user = parent::decryptToken();
            
            $userID=$user->id;
            
            $limit=10;
            $offset =parent::pagination($limit,$request);
            
            $notifications = $this->notification::where('receiver_id',$user->id)
                ->orderBy('id', 'asc')
                ->offset($offset)
                ->limit($limit)
                ->get();
            
            $this->notification::where(['receiver_id'=>$userID,'is_read'=>0])->update(['is_read'=>1]);
            
            $response = [
                "data" => $notifications,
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
    
    
    //  public function updateExchangeRate(Request $request)
    // {
    //     $baseCurrency = 'USD';
    
    //     $currencies = collect([
    //         'USD', // United States
        
    //         // Caribbean
    //         'JMD', // Jamaica
    //         'TTD', // Trinidad and Tobago
    //         'XCD', // Antigua, Dominica, Grenada, St. Lucia, etc.
    //         'BBD', // Barbados
    //         'BSD', // Bahamas
    //         'DOP', // Dominican Republic
    //         'HTG', // Haiti
    //         'KYD', // Cayman Islands
    //         'AWG', // Aruba
    //         'BZD', // Belize
    //         'GYD', // Guyana
    //         'SRD', // Suriname
    //     ]);
    
    //     $response = Http::timeout(15)
    //         ->retry(3, 1000)
    //         ->get("https://open.er-api.com/v6/latest/{$baseCurrency}");
    
    //     if (!$response->successful()) {
    //         return response()->json([
    //             'status' => 400,
    //             'message' => 'Failed to fetch exchange rates'
    //         ]);
    //     }
    
    //     $rates = $response->json('rates');
    
    //     foreach ($currencies as $quoteCurrency) {
    
    //         $rate = $quoteCurrency === $baseCurrency
    //             ? 1
    //             : ($rates[$quoteCurrency] ?? null);
    
    //         if (!$rate) {
    //             continue;
    //         }
    
    //         $this->exchangerate::updateOrCreate(
    //             [
    //                 'base_currency' => $baseCurrency,
    //                 'quote_currency' => $quoteCurrency,
    //             ],
    //             [
    //                 'rate' => $rate,
    //                 'provider' => 'open.er-api.com',
    //                 'fetched_at' => now(),
    //             ]
    //         );
    //     }
    
    //     return response()->json([
    //         'status' => 200,
    //         'message' => 'Exchange rates updated successfully'
    //     ]);
    // }
    
}
