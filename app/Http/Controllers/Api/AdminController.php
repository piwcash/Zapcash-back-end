<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\Services\StripeService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class AdminController extends Controller
{
    
    public function login(Request $request)
    {
        try {
            $validate = Validator::make($request->all(), [
                "email" => ["required", "email", "string"],
                "password" => ["required"]
            ]);
            if ($validate->fails()) {
                $message = $validate->messages()->first();
                $response = [
                    "status" => parent::statusCode("error"),
                    "message" => $message,
                ];
            } else {
              
                $user = $this->admin::where([
                        "email" => $request->email
                    ])->first();
                
                if ($user && Hash::check($request->password, $user->password)) {
             
                    $token = $user->createToken('admin-token')->plainTextToken;
                    $response = [
                        "data" => $user,
                        "token" => $token,
                        "status" => parent::statusCode("success"),
                        "message" => __("messages.loginSuccess"),
                    ];
                
                } else {
                
                    $response = [
                        "status" => parent::statusCode("error"),
                        "message" => __("messages.incorrectCredentials"),
                    ];
                }
                
            }
        } catch (\Exception $e) {
            $response = [
                "status" => parent::statusCode("error"),
                "message" => $e->getMessage(),
            ];
        }
        return parent::sendResponse($response);
    }
    
    public function getProfile(Request $request)
    {
        try {
            $user = parent::decryptToken();
            $userID = $user->id;
            $userDetail = $this->admin::where('id',$userID)->first();
            
            $response = [
                "data" => $userDetail,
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
    
    public function logout(Request $request)
    {
        try {
            $user = parent::decryptToken();

            $user->tokens()->delete();
            $response = [
                "status" => parent::statusCode("success"),
                "message" => __("messages.logoutSuccess"),
            ];
            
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

            $payload = $request->only(["name"]);
            
            $userDetails = $this->admin::where(["id" => $userID])->first();

            if ($request->file()) {
                $folder = "profilePictures";
                $profilePicture = "photo";

                $file = parent::uploadSingleFile(
                    $profilePicture,
                    $folder,
                    $request
                );

                if ($file["success"] == 1) {
                    parent::unlinkFile("profilePictures", $userDetails->photo);
                    $payload["photo"] = $file["fileName"];
                }
            }
            
            $payload["updated_at"] = date("Y-m-d h:i:s");
            $update = $this->admin::where(["id" => $userID])->first()->update($payload);

            if ($update) {
                
                $userDetails = $this->admin::where(["id" => $userID])->first();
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
    
    public function changePassword(Request $request)
    {
        try {
            $validate = Validator::make($request->all(), [
                "password" => ["required"],
                "current_password" => ["required"],
            ]);
            if ($validate->fails()) {
                $message = $validate->messages()->first();
                $response = [
                    "status" => parent::statusCode("error"),
                    "message" => $message,
                ];
            } else {
                $user = parent::decryptToken();
                $userID = $user->id;
                $userDetail = $this->admin::where(["id" => $userID])->first();

                if (
                    password_verify(
                        $request->current_password,
                        $userDetail->password
                    )
                ) {
                    $update = $this->admin
                        ::where(["id" => $userID])
                        ->update(["password" => bcrypt($request->password)]);
                    if ($update) {
                        $response = [
                            "status" => parent::statusCode("success"),
                            "message" => __("messages.changePasswordSuccess"),
                        ];
                    } else {
                        $response = [
                            "status" => parent::statusCode("error"),
                            "message" => __("messages.wrong"),
                        ];
                    }
                } else {
                    $response = [
                        "status" => parent::statusCode("error"),
                        "message" => __("messages.passwordNotMatch"),
                    ];
                }
            }
        } catch (\Exception $e) {
            $response = [
                "status" => parent::statusCode("error"),
                "message" => $e->getMessage(),
            ];
        }
        return parent::sendResponse($response);
    }
    
    /*Forgot Password*/

    public function forgotPassword(Request $request)
    {
        try {
            $user = $this->admin::where('email', $request->email)->whereIn('status',[0,1])->first();
            if ($user) {
                
                // $otp = rand(1111, 9999);
                $otp = 1111;
                
                $data["subject"] = "Forgot Password";
                $data["title"] = $user->name;
                $data["blade"] = "emails.default_mail_template";
                $data["message"] =
                    'You are receiving this email because we received a password reset request for your account. If this was a mistake, just ignore 
                    this email and nothing will happen. Please use this otp "' .
                    $otp .
                    '" to recover a password.';
                $mail = parent::sendEmail($request->email, $data);
                
                if ($mail["success"] == 1) {
                    $update = $this->admin
                        ::where(["id" => $user->id])
                        ->update(["otp" => $otp]);
                    $response = [
                        "status" => parent::statusCode("success"),
                        "message" => __("messages.mailSent"),
                    ];
                } else {
                    $response = [
                        "status" => parent::statusCode("error"),
                        "message" => $mail["message"],
                    ];
                }
            } else {
                $response = [
                    "status" => parent::statusCode("error"),
                    "message" => __("messages.wrongEmail"),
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

    /*Reset Password*/

    public function resetPassword(Request $request)
    {
        try {
            
            $validate = Validator::make($request->all(), [
                "password" => ["required"],
            ]);
            
            if ($validate->fails()) {
                $message = $validate->messages()->first();
                $response = [
                    "status" => parent::statusCode("error"),
                    "message" => $message,
                ];
            } else {
                
                $user = parent::decryptToken();
                $userID = $user->id;
                
                $password = bcrypt($request->password);
                $update = $this->admin
                    ::where(["id" => $userID])
                    ->update(["password" => $password]);
    
                if ($update) {
                    $response = [
                        "status" => parent::statusCode("success"),
                        "message" => __("messages.resetPasswordSuccess"),
                    ];
                } else {
                    $response = [
                        "status" => parent::statusCode("error"),
                        "message" => __("messages.wrong"),
                    ];
                }
            }
            
        } catch (\Exception $e) {
            $response = [
                "status" => parent::statusCode("error"),
                "message" => $e->getMessage(),
            ];
        }
        return parent::sendResponse($response);
    }
    
    public function otpVerify(Request $request)
    {
        try {
            $check = $this->admin
                ::where(["email" => $request->email, "otp" => $request->otp])
                ->first();
            
            if ($check) {
                
                $check->otp = null;
                $check->save();
            
                $token = parent::encryptToken($check);
                $response = [
                    "data" => $check,
                    "token" => $token,
                    "status" => parent::statusCode("success"),
                    "message" => __("messages.otpVerifiedSuccess"),
                ];
            } else {
                $response = [
                    "status" => parent::statusCode("error"),
                    "message" => __("messages.otpVerifiedFailed"),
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
    
    public function usersList(Request $request)
    {
        try {
            
            $validator = Validator::make($request->all(), [
                'pageNo' => 'nullable|integer|min:1',
            ]);
    
            if ($validator->fails()) {
                return parent::sendResponse([
                    'status' => parent::statusCode('error'),
                    'message' => $validator->errors()->first(),
                ]);
            }
    
            $authUser = parent::decryptToken();
    
            $limit = 10;
            $offset = parent::pagination($limit, $request);
    
            $baseQuery = $this->user::where('role', 'user')->whereIn('status',[0,1]);
    
            $totalUsers = (clone $baseQuery)->count();
    
            $users = (clone $baseQuery)
                ->latest()
                ->offset($offset)
                ->limit($limit)
                ->get();
    
            return parent::sendResponse([
                'data' => [
                    'users' => $users,
                    'total_records' => $totalUsers,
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
    
    public function userDetails(Request $request)
    {
        try {
            
            $validator = Validator::make($request->all(), [
                'user_id' => 'required|exists:users,id',
            ]);
    
            if ($validator->fails()) {
                return parent::sendResponse([
                    'status' => parent::statusCode('error'),
                    'message' => $validator->errors()->first(),
                ]);
            }
    
            $authUser = parent::decryptToken();
    
            $user = $this->user::where('role', 'user')->where('id',$request->user_id)->whereIn('status',[0,1])->first();
            
            if (! $user) {
                return parent::sendResponse([
                    'status' => parent::statusCode('error'),
                    'message' => __('messages.userNotFound'),
                ]);
            }
            
            return parent::sendResponse([
                'data' => $user,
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
    
    public function changeUserStatus(Request $request)
    {
        try {
            
            $validator = Validator::make($request->all(), [
                'user_id' => 'required|exists:users,id',
                'status' => 'required|in:0,1',
            ]);
    
            if ($validator->fails()) {
                return parent::sendResponse([
                    'status' => parent::statusCode('error'),
                    'message' => $validator->errors()->first(),
                ]);
            }
    
            $authUser = parent::decryptToken();
    
            $user = $this->user::where('id', $request->user_id)
                ->first();
    
            if (! $user) {
                return parent::sendResponse([
                    'status' => parent::statusCode('error'),
                    'message' => __('messages.userNotFound'),
                ]);
            }
    
            $user->status = (int) $request->status;
            $user->save();
    
            return parent::sendResponse([
                'data' => $user,
                'status' => parent::statusCode('success'),
                'message' => __('messages.statusUpdateSuccessfully'),
            ]);
    
        } catch (\Exception $e) {
    
            return parent::sendResponse([
                'status' => parent::statusCode('error'),
                'message' => $e->getMessage(),
            ]);
        }
    }
    
    public function changeVerificationStatus(Request $request)
    {
        try {
            
            $validator = Validator::make($request->all(), [
                'user_id' => 'required|exists:users,id',
                'status' => 'required|in:1,2',
            ]);
    
            if ($validator->fails()) {
                return parent::sendResponse([
                    'status' => parent::statusCode('error'),
                    'message' => $validator->errors()->first(),
                ]);
            }
    
            $authUser = parent::decryptToken();
    
            $user = $this->user::where('id', $request->user_id)
                ->first();
    
            if (! $user) {
                return parent::sendResponse([
                    'status' => parent::statusCode('error'),
                    'message' => __('messages.userNotFound'),
                ]);
            }
    
            $user->verification_request = (int) $request->status;
            $user->save();
    
            return parent::sendResponse([
                'data' => $user,
                'status' => parent::statusCode('success'),
                'message' => __('messages.statusUpdateSuccessfully'),
            ]);
    
        } catch (\Exception $e) {
    
            return parent::sendResponse([
                'status' => parent::statusCode('error'),
                'message' => $e->getMessage(),
            ]);
        }
    }
    
    public function createAgent(Request $request)
    {
        try {
    
            $validate = Validator::make($request->all(), [
                "first_name"     => ["required"],
                "last_name"     => ["required"],
                "email"          => ["required", "email", "string", "unique:users"],
                "password"       => ["required"],
                "account_ownership"  => ["required","in:us,caribbean"],
                "country_code" => ["required"],
                "mobile_number" => ["required","numeric","digits_between:6,15"],
            ]);
    
            if ($validate->fails()) {
    
                return parent::sendResponse([
                    "status"  => parent::statusCode("error"),
                    "message" => $validate->messages()->first(),
                ]);
            }
    
            $checkPhone = $this->user::where("mobile_number", $request->mobile_number)
                ->where("country_code", $request->country_code)
                ->first();
    
            if ($checkPhone) {
    
                $response = [
                    "status" => parent::statusCode("error"),
                    "message" => "Phone number already used",
                ];
    
                return parent::sendResponse($response);
            }
    
            $plainPassword = $request->password;
    
            $payload = $request->all();
            $payload['password'] = bcrypt($plainPassword);
            $payload['role'] = "agent";
            $payload['is_verify'] = 1;
            
            $customerPayload = [
                'name'  => trim(($request->first_name ?? '') . ' ' . ($request->last_name ?? '')),
                'email' => $request->email,
            ];
            
            $stripeService = new StripeService();
            $customerResponse = $stripeService->createCustomer($customerPayload);

            if ($customerResponse['status'] == 0) {

                $response = [
                    "status" => parent::statusCode("error"),
                    "message" => $customerResponse["message"],
                ];

                return parent::sendResponse($response);
            }

            $payload['customer_id']= $customerResponse['customerID'];
            
            $agent = $this->user::create($payload)->refresh();
    
            $mailData = [
                "subject"      => "Welcome to Zapcash",
                "title"        => $agent->first_name,
                "blade"        => "emails.agent_account_created",
                "email"        => $agent->email,
                "password"     => $plainPassword,
                "url"  => "https://play.google.com/store/apps/details?id=com.truckredi.driver",
            ];
    
            parent::sendEmail($agent->email, $mailData);
    
            return parent::sendResponse([
                "data"    => $agent,
                "status"  => parent::statusCode("success"),
                "message" => __("messages.registerSuccess"),
            ]);
    
        } catch (\Exception $e) {
    
            return parent::sendResponse([
                "status"  => parent::statusCode("error"),
                "message" => $e->getMessage(),
            ]);
        }
    }
    
    public function agentList(Request $request)
    {
        try {
            
            $validator = Validator::make($request->all(), [
                'pageNo' => 'nullable|integer|min:1',
            ]);
    
            if ($validator->fails()) {
                return parent::sendResponse([
                    'status' => parent::statusCode('error'),
                    'message' => $validator->errors()->first(),
                ]);
            }
    
            $authUser = parent::decryptToken();
    
            $limit = 10;
            $offset = parent::pagination($limit, $request);
    
            $baseQuery = $this->user::where('role', 'agent')->whereIn('status',[0,1]);
    
            $totalUsers = (clone $baseQuery)->count();
    
            $users = (clone $baseQuery)
                ->latest()
                ->offset($offset)
                ->limit($limit)
                ->get();
    
            return parent::sendResponse([
                'data' => [
                    'users' => $users,
                    'total_records' => $totalUsers,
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
    
    public function paymentManagement(Request $request)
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
                ->where(function ($query) {
                    $query->where(function ($q) {
                            $q->where('type', 'wallet_topup')
                              ->where('status', 'success');
                        })
                        ->orWhere('type', '!=', 'wallet_topup');
                })
                ->when($request->filled('start_date'), function ($query) use ($request) {
                    $query->whereDate('created_at', '>=', Carbon::parse($request->start_date));
                })
            
                ->when($request->filled('end_date'), function ($query) use ($request) {
                    $query->whereDate('created_at', '<=', Carbon::parse($request->end_date));
                })
                ->latest()
                ->offset($offset)
                ->limit($limit)
                ->get();
    
            $total = $this->transaction
                ->where(function ($query) {
                    $query->where(function ($q) {
                            $q->where('type', 'wallet_topup')
                              ->where('status', 'success');
                        })
                        ->orWhere('type', '!=', 'wallet_topup');
                })
                ->when($request->filled('start_date'), function ($query) use ($request) {
                    $query->whereDate('created_at', '>=', Carbon::parse($request->start_date));
                })
            
                ->when($request->filled('end_date'), function ($query) use ($request) {
                    $query->whereDate('created_at', '<=', Carbon::parse($request->end_date));
                })
                ->count();
    
            return parent::sendResponse([
                'data' => [
                    'total_transactions' => $total,
                    'transactions' => $transactions,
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
    
    public function reportManagement(Request $request)
    {
        try {
            
            $limit = 10;
            $offset = parent::pagination($limit, $request);
    
            $baseQuery = $this->contactus::orderby('id','desc')->offset($offset)
                ->limit($limit)
                ->get();
    
            return parent::sendResponse([
                'data' => $baseQuery,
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
