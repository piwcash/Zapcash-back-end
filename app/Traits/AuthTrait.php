<?php

namespace App\Traits;

use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\Controller;
use Validator;
use App\Models\User;
use Illuminate\Http\Request;
use Stripe\Customer;
use Stripe\Stripe;
use Illuminate\Support\Str;

trait AuthTrait
{
    /*SignUp*/
    protected function validator(array $data)
    {
        return Validator::make($data, [
            "email" => ["required", "email", "string", "unique:users"],
            "password" => ["required"],
            "device_type" => ["required"],
        ]);
    }
    public function signup(Request $request)
    {
        try {
            $payload = $request->except(["photo"]);
            $validate = $this->validator($payload);
            if ($validate->fails()) {
                $message = $validate->messages()->first();
                $response = [
                    "status" => parent::statusCode("error"),
                    "message" => $message,
                ];
            } else {
                $payload["created_at"] = date("Y-m-d H:i:s");
                $payload["password"] = bcrypt($request->password);
         
                $otp = rand(1111, 9999);
                
                $emailName = explode('@', $request->email)[0];
                
                $data["subject"] = "Verify Your Email Address";
                $data["title"] = ucfirst($emailName);
                $data["blade"] = "emails.default_mail_template";
                $data['message'] = 'You are receiving this email because a request was made to verify the email address associated with your account. 
                        If you did not request this verification, please ignore this message. 
                        To verify your email, please use the following One-Time Password (OTP): "'. $otp .'".';
                $mail = parent::sendEmail($request->email, $data);
                
                $payload['otp'] = $otp;
                
                if (!empty($request->device_token)) {
                    
                    $payload['device_token'] = $request->device_token;
                }
                
                $user = $this->user::create($payload);
                if ($user) {
                    $user = $this->user::find($user->id);
                    $token = parent::encryptToken($user);
                    $response = [
                        "data" => $user,
                        "token" => $token,
                        "status" => parent::statusCode("success"),
                        "message" => __("messages.registerSuccess"),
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

    /* Login */

    public function login(Request $request)
    {
        try {
            $validate = Validator::make($request->all(), [
                "email" => ["required", "email", "string"],
                "password" => ["required"],
                "device_type" => ["required"]
            ]);
            if ($validate->fails()) {
                $message = $validate->messages()->first();
                $response = [
                    "status" => parent::statusCode("error"),
                    "message" => $message,
                ];
            } else {
                $payload = $request->except(["email", "password", "role"]);
                $isAuth = Auth::attempt([
                    "email" => $request->email,
                    "password" => $request->password,
                    "role" => "user"
                ]);
                if ($isAuth) {
                    $user = Auth::user();
                    if ($user["status"] == 1) {
                        
                        if($user['is_verify']==0){
                            
                            $otp = rand(1111, 9999);
                            $emailName = explode('@', $request->email)[0];
                            
                            $data["subject"] = "Verify Your Email Address";
                            $data["title"] = $user['first_name']??$emailName;
                            $data["blade"] = "emails.default_mail_template";
                            $data['message'] = 'You are receiving this email because a request was made to verify the email address associated with your account. 
                                    If you did not request this verification, please ignore this message. 
                                    To verify your email, please use the following One-Time Password (OTP): "'. $otp .'".';
                            $mail = parent::sendEmail($request->email, $data);
                            
                            $payload['otp'] = $otp;
                            
                        }
                        
                        if (!empty($request->device_token)) {
                           
                            $payload['device_token'] = $request->device_token;
                        }
                        
                        
                        $this->user
                            ::where(["id" => $user["id"]])
                            ->update($payload);
                        $userData = $this->user
                            ::where(["id" => $user["id"]])
                            ->first();
                            
                        // $bank = $this->bankaccount::where('user_id',$user["id"])->first();
                        // $userData->is_bank_account= $bank?1:0;
                        
                        $user->tokens()->delete();
                        
                        $token = parent::encryptToken($user);
                        $response = [
                            "data" => $userData,
                            "token" => $token,
                            "status" => parent::statusCode("success"),
                            "message" => __("messages.loginSuccess"),
                        ];
                    } elseif($user["status"] == 2){
                        $response = [
                            "status" => parent::statusCode("error"),
                            "message" => __("messages.accountDeleted"),
                        ];
                    }else {
                        $response = [
                            "status" => parent::statusCode("error"),
                            "message" => __("messages.accountSuspend"),
                        ];
                    }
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
    
    public function agentLogin(Request $request)
    {
        try {
            $validate = Validator::make($request->all(), [
                "email" => ["required", "email", "string"],
                "password" => ["required"],
                "device_type" => ["required"]
            ]);
            if ($validate->fails()) {
                $message = $validate->messages()->first();
                $response = [
                    "status" => parent::statusCode("error"),
                    "message" => $message,
                ];
            } else {
                $payload = $request->except(["email", "password", "role"]);
                $isAuth = Auth::attempt([
                    "email" => $request->email,
                    "password" => $request->password,
                    "role" => "agent",
                ]);
                if ($isAuth) {
                    $user = Auth::user();
                    if ($user["status"] == 1) {
                        
                        // if($user['is_verify']==0){
                            
                        //     $otp = rand(1111, 9999);

                        //     $data["subject"] = "Verify Your Email Address";
                        //     $data["title"] = '';
                        //     $data["blade"] = "emails.default_mail_template";
                        //     $data['message'] = 'You are receiving this email because a request was made to verify the email address associated with your account. 
                        //             If you did not request this verification, please ignore this message. 
                        //             To verify your email, please use the following One-Time Password (OTP): "'. $otp .'".';
                        //     $mail = parent::sendEmail($request->email, $data);
                            
                        //     $payload['otp'] = $otp;
                            
                        // }
                        
                        if (!empty($request->device_token)) {
                            // $usersWithSameDevice = $this->user::where('device_token', $request->device_token)->get();
            
                            // foreach ($usersWithSameDevice as $otherUser) {
                              
                            //     $otherUser->tokens()->delete();
            
                            //     $otherUser->device_token = null;
                            //     $otherUser->device_type = null;
                            //     $otherUser->save();
                            // }
            
                            $payload['device_token'] = $request->device_token;
                        }
                        
                        
                        $this->user
                            ::where(["id" => $user["id"]])
                            ->update($payload);
                        $userData = $this->user
                            ::where(["id" => $user["id"]])
                            ->first();
                            
                        // $user->tokens()->delete();
                        
                        $token = parent::encryptToken($user);
                        $response = [
                            "data" => $userData,
                            "token" => $token,
                            "status" => parent::statusCode("success"),
                            "message" => __("messages.loginSuccess"),
                        ];
                    } elseif($user["status"] == 2){
                        $response = [
                            "status" => parent::statusCode("error"),
                            "message" => __("messages.accountDeleted"),
                        ];
                    }else {
                        $response = [
                            "status" => parent::statusCode("error"),
                            "message" => __("messages.accountSuspend"),
                        ];
                    }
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
    
    /* Social Login */
    
        public function socialLogin(Request $request)
    {
        try {
            
            
            $socialId = $request->social_id;
            $user = $this->user::where('social_id', $socialId)->where('role',"user")->first();
    
            if ($user) {
                
                if ($user->status == 1 ) {
                    
                    if (!empty($request->device_token)) {
                        // $usersWithSameDevice = $this->user::where('device_token', $request->device_token)->get();
        
                        // foreach ($usersWithSameDevice as $otherUser) {
                          
                        //     $otherUser->tokens()->delete();
        
                        //     $otherUser->device_token = null;
                        //     $otherUser->device_type = null;
                        //     $otherUser->save();
                        // }
        
                    }
                    
                    $user->update([
                        'device_type'  => $request->device_type,
                        'device_token' => $request->device_token,
                    ]);
    
                    $userData = $this->user::where(["id" => $user->id])->first();
                    // $bank = $this->bankaccount::where('user_id',$user->id)->first();
                    // $userData->is_bank_account= $bank?1:0;
                    
                    $user->tokens()->delete();
                        
                    $token = parent::encryptToken($user);
                    
                    $response = [
                        "data" => $userData,
                        "token" => $token,
                        "status" => parent::statusCode("success"),
                        "message" => __("messages.loginSuccess"),
                    ];
                }else if($user->status == 2){
                        $response = [
                            "status" => parent::statusCode("error"),
                            "message" => __("messages.accountDeleted"),
                        ];
                }else {
                    $response = [
                        "status" => parent::statusCode("error"),
                        "message" => __("messages.accountSuspend"),
                    ];
                }
                
            }else{
                
                if($request->social_type=="apple"){
                    $validator = Validator::make($request->all(), [
                        'social_id'    => 'required',
                        'social_type'  => 'required',
                        'device_type'  => 'required|string',
                    ]);
                }else{
                    $validator = Validator::make($request->all(), [
                        'social_id'    => 'required',
                        "email" => ["email", "string", "unique:users"],
                        'social_type'  => 'required',
                        'device_type'  => 'required|string',
                    ]);
                }
                
                if ($validator->fails()) {
                    
                    $message = $validator->messages()->first();
                    $response = [
                        "status" => parent::statusCode("error"),
                        "message" => $message,
                    ];
                    
                }else{
                    $payload=$request->all();
                    $payload['password']='zapcash' . $socialId . '@*&)($%#';
                    
                    // do {
                    //     $chatToken = Str::random(8);
                    // } while ($this->user::where('chatToken', $chatToken)->exists());
                    // $payload['chatToken'] = $chatToken;
                    
                    // if(isset($request->email)){
                    //     $name = explode('@', $request->email)[0];
                        
                    //     Stripe::setApiKey(config('app.stripe_secret_key'));
                    //     $stripeCustomer=Customer::create([
                    //       'name' => $name??'',
                    //       'email' => $request->email,
                    //     ]);
                    //     $payload['customerID'] = $stripeCustomer->id??'';
                    // }else{
                        
                    //     $name = 'Guest_' .$request->social_id;
                    
                    //     Stripe::setApiKey(config('app.stripe_secret_key'));
                    //     $stripeCustomer=Customer::create([
                    //       'name' => $name??'',
                    //     ]);
                    //     $payload['customerID'] = $stripeCustomer->id??'';
                    // }
                    
                    $payload['is_verify'] = 1;
                    
                    if (!empty($request->device_token)) {
                        // $usersWithSameDevice = $this->user::where('device_token', $request->device_token)->get();
        
                        // foreach ($usersWithSameDevice as $otherUser) {
                          
                        //     $otherUser->tokens()->delete();
        
                        //     $otherUser->device_token = null;
                        //     $otherUser->device_type = null;
                        //     $otherUser->save();
                        // }
        
                        $payload['device_token'] = $request->device_token;
                    }
                                       
                    $create = $this->user::create($payload);
                    
                    $token = parent::encryptToken($create);
                    $user=$this->user::find($create->id);
                    
                    $response = [
                        "data" => $user,
                        "token" => $token,
                        "status" => parent::statusCode("success"),
                        "message" => __("messages.registerSuccess"),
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


    /* Otp Verification */

    public function otpVerify(Request $request)
    {
        try {
            $check = $this->user
                ::where(["email" => $request->email, "otp" => $request->otp])
                ->first();
            
            if ($check) {
                $check->is_verify = 1;
                $check->otp = null;
                $check->save();
                
                $check->tokens()->delete();
                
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
    
    
    
    /*Change password*/

    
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
                $userDetail = $this->user::where(["id" => $userID])->first();
    
                if (password_verify($request->current_password, $userDetail->password)) {
    
                    if (password_verify($request->password, $userDetail->password)) {
    
                        $response = [
                            "status" => parent::statusCode("error"),
                            "message" => __("messages.passwordSameAsOld"),
                        ];
    
                    } else {
    
                        $update = $this->user::where(["id" => $userID])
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

    /*Get User Profile*/

    public function getProfile(Request $request)
    {
        try {
            $user = parent::decryptToken();
            $userID = $user->id;
            
            $userDetail = $this->user::where('id',$userID)->first();
            
            $notification=$this->notification::where(['receiver_id'=>$userID,'is_read'=>0])->count();
            
            $bank = $this->bankaccount::where('user_id',$userID)->first();
            $userDetail->is_bank_account= $bank?1:0;
            $userDetail->unread_notifications= $notification;
            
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
    
     
    /*Forgot Password*/

    public function forgotPassword(Request $request)
    {
        try {
            
            $validate = Validator::make($request->all(), [
                "email" => ["required"],
            ]);
    
            if ($validate->fails()) {
                $message = $validate->messages()->first();
                return parent::sendResponse([
                    'status' => parent::statusCode('error'),
                    'message' => $message,
                ]);
            }
            
            $user = $this->user::where('email', $request->email)->where('role','user')->whereIn('status',[0,1])->first();
            if ($user) {
                
                if(!empty($user->social_id)){
                    $response = [
                        "status" => parent::statusCode("error"),
                        "message" => "This email is associated with a social login account. Please sign in with your social account.",
                    ];
                    
                    return parent::sendResponse($response);
                }
                
                $otp = rand(1111, 9999);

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
                    $update = $this->user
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
    
       public function resendOtp(Request $request)
    {
        try {
            $user = $this->user::where(["email" => $request->email])->first();
            if ($user) {
                $otp = rand(1111, 9999);

                $data["subject"] = "Verify Your Email Address";
                $data["title"] = $user->name;
                $data["blade"] = "emails.default_mail_template";
                $data['message'] = 'You are receiving this email because a request was made to verify the email address associated with your account. 
                        If you did not request this verification, please ignore this message. 
                        To verify your email, please use the following One-Time Password (OTP): "'. $otp .'".';
                 
                $mail = parent::sendEmail($request->email, $data);
                if ($mail["success"] == 1) {
                    $update = $this->user
                        ::where(["id" => $user->id])
                        ->update(["otp" => $otp]);
                    $response = [
                        "status" => parent::statusCode("success"),
                        "message" => __("messages.mailResent"),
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
    
    public function agentForgotPassword(Request $request)
    {
        try {
            
            $validate = Validator::make($request->all(), [
                "email" => ["required"],
            ]);
    
            if ($validate->fails()) {
                $message = $validate->messages()->first();
                return parent::sendResponse([
                    'status' => parent::statusCode('error'),
                    'message' => $message,
                ]);
            }
            
            $user = $this->user::where('email', $request->email)->where('role','agent')->whereIn('status',[0,1])->first();
            if ($user) {
                
                if(!empty($user->social_id)){
                    $response = [
                        "status" => parent::statusCode("error"),
                        "message" => "This email is associated with a social login account. Please sign in with your social account.",
                    ];
                    
                    return parent::sendResponse($response);
                }
                
                $otp = rand(1111, 9999);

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
                    $update = $this->user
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
                return parent::sendResponse([
                    'status' => parent::statusCode('error'),
                    'message' => $message,
                ]);
            }
            $user = parent::decryptToken();
            $userID = $user->id;
            
            $user = $this->user::where("id", $userID)->first();
    
            if (!$user) {
                $response = [
                    "status" => parent::statusCode("error"),
                    "message" => __("messages.userNotFound"),
                ];
            } else {
    
                if (password_verify($request->password, $user->password)) {
    
                    $response = [
                        "status" => parent::statusCode("error"),
                        "message" => __("messages.passwordSameAsOld"),
                    ];
    
                } else {
    
                    $password = bcrypt($request->password);
    
                    $update = $this->user
                        ::where(["id" => $user->id])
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
            }
    
        } catch (\Exception $e) {
            $response = [
                "status" => parent::statusCode("error"),
                "message" => $e->getMessage(),
            ];
        }
    
        return parent::sendResponse($response);
    }

    public function contactUs(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                "email" => "required|email",
                "type" => "required|in:user,agent",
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

    public function logout(Request $request)
    {
        try {
            $user = parent::decryptToken();
            $userID = $user->id;

            $payload = [
                "device_token" => null,
                "device_type" => null,
            ];

            $updateStatus = $this->user
                ::where(["id" => $userID])
                ->update($payload);
            if ($updateStatus) {
                $user->tokens()->delete();
                $response = [
                    "status" => parent::statusCode("success"),
                    "message" => __("messages.logoutSuccess"),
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

    public function deleteAccount(Request $request)
    {
        try {
            $user = parent::decryptToken();
            $userID = $user->id;
            
            if($user->status==2){
                
                $response = [
                    "status" => parent::statusCode("success"),
                    "message" => __("messages.deletedSuccess",['name'=>"Account"]),
                ];
                
                
            }else{
                
                $arr=['status'=>2,'email'=>null,'deleted_email'=>$user->email,'social_id'=>null,'deleted_social_id'=>$user->social_id,'device_type'=>null,'device_token'=>null];
                
                $this->user::where(["id" => $userID])->update($arr);
                
                $user->tokens()->delete();
                
                $response = [
                    "status" => parent::statusCode("success"),
                    "message" => __("messages.deletedSuccess",['name'=>"Account"]),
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
    
       public function updateSteps(Request $request)
    {
        try {
            $user = parent::decryptToken();
            $userID = $user->id;

            $payload = $request->only(["step"]);
            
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
    
}
