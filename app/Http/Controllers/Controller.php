<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use App\Mail\DefaultMail;
use Storage;
use Twilio\Rest\Client;

use App\Models\User;
use App\Models\BankAccount;
use App\Models\Recipient;
use App\Models\ContactUs;
use App\Models\Transaction;
use App\Models\WalletEntrie;
use App\Models\ExchangeRate;
use App\Models\Notification;
use App\Models\Admin;

abstract class Controller
{
    public function __construct()
    {
        
        $this->user = new User();
        $this->bankaccount = new BankAccount();
        $this->recipient = new Recipient();
        $this->contactus = new ContactUs();
        $this->transaction = new Transaction();
        $this->walletentrie = new WalletEntrie();
        $this->exchangerate = new ExchangeRate();
        $this->notification = new Notification();
        $this->admin = new Admin();
    }
    
    public function statusCode($message)
    {
        return $message == 'success' ? (int) 200 : (int) 400;
    }

    public function sendResponse($result)
    {
        return response()->json($result, $result['status']);
    }
    
      protected function encryptToken($user)
    {
        return $user->createToken("zapcash")->plainTextToken;
    }

    protected function decryptToken()
    {
        $user = Auth::user();
        if ($user) {
            return $user;
        } else {
            $response = [
                'status' => 401,
                'message' => __('messages.tokenExpired'),
            ];
            print_r(json_encode($response, JSON_PRETTY_PRINT));
            exit();
        }
    }

     public function pagination($limit, $request)
    {
        $pageNo = $request->pageNo ?? 1; // Default to page 1
        $offset = ($pageNo - 1) * $limit;
        return $offset;
    }

    public function uploadSingleFile($image, $folder, $request)
    {
        $fileName = time() . '_' . $request->$image->hashName();
        $basename = pathinfo($request->$image->getClientOriginalName(), PATHINFO_FILENAME);
        $filePath = $request->file($image)->storeAs("uploads/$folder", $fileName, 'public');
        if ($filePath) {
            return ["success" => 1, "fileName" => $fileName, "basename" => $basename];
        } else {
            return ["success" => 0, "message" => __('messages.wrong')];
        }
    }

    
    public function UploadMultipleFiles($image, $folder, $request)
    {
        $arr = [];
        $images = []; 
    
        
        if ($request->hasFile($image)) {
            $files = $request->file($image);
    
           
            if (!is_array($files)) {
                $files = [$files]; 
            }
    
            
            if (count($files) <= 10) {
                foreach ($files as $file) {
                    $fileName = time() . '_' . $file->hashName();
                    $filePath = $file->storeAs("uploads/$folder", $fileName, 'public');
    
                  
                    $images[] = $fileName;
                }
    
                $response = [
                    "success" => 1,
                    "images" => $images,
                ];
            } else {
                $response = [
                    "success" => 0,
                    "message" => __('messages.imageExcedLimit'),
                ];
            }
        } else {
            $response = [
                "status" => 0,
                "message" => __('messages.fileNotFound'),
            ];
        }
    
        return $response;
    }
    
    public function unlinkFile($folder, $imageName)
    {
        $filePath = "uploads/$folder/$imageName";
    
        if (Storage::disk('public')->exists($filePath)) {
            Storage::disk('public')->delete($filePath);
            $response = [
                'status' => 200,
                'message' => __('messages.fileDeletedSuccess'),
            ];
        } else {
            $response = [
                'status' => 400,
                'message' => __('messages.fileNotExists'),
            ];
        }
        return $response;
    }
     public function sendEmail($email, $data)
    {
        try {
            Mail::to($email)->send(new DefaultMail($data));
            $response = [
                "success" => 1,
            ];
        } catch (\Exception $e) {
            $response = [
                "success" => 0,
                "message" => $e->getMessage(),
            ];
        }
        return $response;
    }
    
    
          public function sendNotification($type, $data)
    {
        try {
            $title = "ZapCash";
            $msg = $data['message'];
    
            if ($type == "notification") {
                $notifyData = [
                    'message' => $msg,
                    'sender_id' => isset($data['sender_id'])?$data['sender_id']:null,
                    'receiver_id' => $data['receiver_id'],
                    'transaction_id' => isset($data['transaction_id'])?$data['transaction_id']:null,
                    'type' => $data['type']
                ];
            }
            
            $userData = $this->user::find($data['receiver_id']);
            if (!$userData) {
                throw new \Exception("Receiver user not found.");
            }
    
            $result = $this->notification::create($notifyData);
            
            // if($userData->is_notification!=1){
            //     return [
            //         'status' => 'success',
            //         'message' => 'Notification sent successfully.',
            //         'response' => []
            //     ];
            // }
            
            $payload = [
                'title' => $title,
                'message' => $msg,
                'notificationID' => (string) $result->id,
                'sender_id' => isset($data['sender_id']) ? (string)$data['sender_id'] : null,
                'receiverId' => (string) $data['receiver_id'],
                'transaction_id' => isset($data['transaction_id']) ? (string)$data['transaction_id'] : null,
                'type' => (string) $data['type']
            ];
    
            
    
            $deviceType = $userData->device_type;
            $deviceToken = $userData->device_token;
            
            if (empty($deviceToken)) {
                throw new \Exception("Device token is missing for the user.");
            }
            
            if ($deviceType === "android") {
                $message = [
                    'token' => $deviceToken,
                    'notification' => [
                        'title' => $title,
                        'body' => $msg
                    ],
                    'data' => $payload,
                ];
            }else if ($deviceType === "ios" || $deviceType === "IOS") {
                $message = [
                    'token' => $deviceToken,
                    'notification' => [
                        'title' => $title,
                        'body' => $msg
                    ],
                    'data' => $payload,
                ];
            }else {
                $message = [
                    'token' => $deviceToken,
                    // 'notification' => [
                    //     'title' => $title,
                    //     'body' => $msg
                    // ],
                    'data' => $payload,
                    'apns' => [
                        'payload' => [
                            'aps' => [
                                'alert' => [
                                    'title' => $title,
                                    'body' => $msg
                                ],
                                'sound' => 'default',
                                'badge' => 1
                            ]
                        ]
                    ],
                    'webpush' => [
                        'notification' => [
                            'title' => $title,
                            'body' => $msg,
                            'icon' => '/icon.png' 
                        ],
                        'fcm_options' => [
                            'link' => '' 
                        ]
                    ]
                ];
            }
            
            
            $serviceAccountPath = public_path('assets/files/firebase.json');
            $serviceAccount = json_decode(file_get_contents($serviceAccountPath), true);
    
            $clientEmail = $serviceAccount['client_email'];
            $privateKey = $serviceAccount['private_key'];
            $projectId = $serviceAccount['project_id'];
    
            $token = [
                'iss' => $clientEmail,
                'sub' => $clientEmail,
                'aud' => 'https://fcm.googleapis.com/',
                'iat' => time(),
                'exp' => time() + 3600,
            ];
    
            $jwt = \Firebase\JWT\JWT::encode($token, $privateKey, 'RS256');
    
          
            $url = "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send";
    
           
            $response = \Illuminate\Support\Facades\Http::withHeaders([
                'Authorization' => 'Bearer ' . $jwt,
                'Content-Type' => 'application/json',
            ])->post($url, [
                'message' => $message
            ]);
            
            if ($response->successful()) {
                return [
                    'status' => 'success',
                    'message' => 'Notification sent successfully.',
                    'response' => $response->json()
                ];
            }
    
            throw new \Exception("Failed to send notification: " . $response->body());
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'message' => $e->getMessage()
            ];
        }
    }

    public function sendSms($phone,$message)
    {
    
        try {
            $twilio = new Client(
                config('services.twilio.sid'),
                config('services.twilio.token')
            );
    
            $twilio->messages->create($phone, [
                'from' => config('services.twilio.from'),
                'body' => $message,
            ]);
    
             $response = ["success" => 1,"message" => "SMS send successfully"];
        } catch (\Exception $e) {
           $response = ["success" => 0,"message" => $e->getMessage()];
        }
         return $response;
    }
    
}
