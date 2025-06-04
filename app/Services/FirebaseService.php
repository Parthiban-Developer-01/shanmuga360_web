<?php

namespace App\Services;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use App\Models\{ClientPreference, Order,User};
use Illuminate\Support\Arr;


class FirebaseService
{
    //public $projectId;
    protected $client;
    //protected $serviceAccount;

    public function __construct()
    {
        //$this->projectId = config('services.firebase.project_id');
        $this->client = new Client();
        //$this->serviceAccount = json_decode(file_get_contents(public_path("firebase/fcm.json")), true);
    }

    public function getAccessToken()
    {
        $client = new Client();
        $serviceAccount = json_decode(file_get_contents(public_path("firebase/fcm.json")), true);
        //pr($serviceAccount);die;
        $now = time();
        $payload = [
            'iss' => $serviceAccount['client_id'],
            'sub' => $serviceAccount['client_id'],
            'aud' => 'https://oauth2.googleapis.com/token',
            'iat' => $now,
            'exp' => $now + 3600,
            'scope' => 'https://www.googleapis.com/auth/firebase.messaging'
        ];

        $header = ['alg' => 'RS256', 'typ' => 'JWT'];
        $base64UrlHeader = Self::base64UrlEncode(json_encode($header));
        $base64UrlPayload = Self::base64UrlEncode(json_encode($payload));

        $signature = '';
        openssl_sign($base64UrlHeader . '.' . $base64UrlPayload, $signature, $serviceAccount['private_key'], 'sha256');
        $base64UrlSignature = Self::base64UrlEncode($signature);

        $jwt = $base64UrlHeader . '.' . $base64UrlPayload . '.' . $base64UrlSignature;

        try {
            $response = $client->post('https://oauth2.googleapis.com/token', [
                'form_params' => [
                    'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                    'assertion' => $jwt,
                ],
            ]);

            $data = json_decode($response->getBody(), true);
            return $data['access_token'];
        } catch (RequestException $e) {
            // Handle the error appropriately
            return null;
        }
    }
    public function push_notification($user_ids, $data)
    {
        \Log::info('Starting push notification process');

        $others = [];
        $ios_types = [];
        $web_types = []; // Array to store web FCM tokens
        // Categorize users by device type
        // dd($user_ids);
        foreach ($user_ids as $user_id) {
            $user_data = User::find($user_id);
            // dd($user_data->device->first());
            if ($user_data && $user_data->device->first()->device_token) {
                if (strtolower($user_data->device->first()->device_type) == 'ios') {
                    $ios_types[] = $user_data->device->first()->device_token;
                    \Log::info('User categorized as iOS', ['user_id' => $user_id, 'fcm_id' => $user_data->device->first()->device_token]);
                } else {
                    $others[] = $user_data->device->first()->device_token;
                    \Log::info('User categorized as Android/Other', ['user_id' => $user_id, 'fcm_id' => $user_data->device->first()->device_token]);
                }

            } else {
                \Log::warning('User not found or FCM ID missing', ['user_id' => $user_id]);
            }
        }

        // $user_data_admin = User::find(1);
        // dd($user_data_admin);
        // // \Log::info($user_data_admin->device->first()->device_type);
        // // \Log::info($user_data_admin->device->first()->device_token);
        // if (strtolower($user_data_admin->hasrole('admin'))) {
        //     \Log::info($user_data_admin->hasrole('admin'));
        //     \Log::info('Web===========');
        //     $web_types[] = $user_data_admin->device->first()->device_token;
        //     \Log::info('User categorized as Web', ['user_id' => $user_id, 'fcm_id' => $user_data_admin->device->first()->device_token]);
        // }

        \Log::info($others);
        $timeToLive = null;
        $priority = "normal";
        $pushTypes = ["CALL", "CALL RINGING", "CALL ACCEPTED", "CALL CANCELED", "REQUEST COMPLETED", "BOOKING REQUEST", "EMERGENCY CALL CANCELED"];

        if (in_array($data['pushType'], $pushTypes)) {
            $priority = "high";
            \Log::info('Notification priority set to high', ['pushType' => $data['pushType']]);
        }

        if (in_array($data['pushType'], ["CALL", "CALL RINGING", "CALL ACCEPTED", "CALL CANCELED"])) {
            $timeToLive = 20;
            \Log::info('Time to live set to 20 seconds', ['pushType' => $data['pushType']]);
        }

        $sound = "default";
        if ($data['pushType'] == "CALL RINGING") {
            $sound = "ring.wav";
            \Log::info('Sound set to ring.wav for CALL RINGING');
        }
        $accessToken = getFcmOauthToken();
        if (!$accessToken) {
            return ['error' => 'Unable to fetch FCM OAuth token'];
        }
        foreach ($data as $key => $value) {
        if (is_array($value)) {
            // Recursively convert array values
            $data[$key] = array_map('strval', $value);
        } else {
            $data[$key] = (string)$value;
        }
        }

        // FCM project ID
        $projectId = 'medicenta-expert';
        $url = "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send";

        // Prepare the notification payload for Android/Other
        if (count($others) > 0) {
            \Log::info($data);
            $notification = [
                'message' => [
                    'token' => $others[0],
                    'data' => $data,
                ]
            ];

            if ($timeToLive) {
                $notification['message']['android']['ttl'] = $timeToLive . 's';
            }

            \Log::info('Sending Android/Other notification', ['payload' => $notification]);
            $this->sendConsultNotification($url, $notification, $accessToken);
        } else {
            \Log::info('No Android/Other users to notify');
        }
        // Prepare the notification payload for iOS
        if (count($ios_types) > 0) {
            $notification = [
                'message' => [
                    'token' => $ios_types[0],
                    'notification' => [
                        'title' => '',
                        // $data["pushType"],
                        'body' => $data["message"],
                    ],
                    'apns' => [
                        'headers' => [
                            'apns-priority' => $priority === 'high' ? '10' : '5',
                        ],
                        'payload' => [
                            'aps' => [
                                'alert' => [
                                    'title' => '',
                                    //$data["pushType"],
                                    'body' => $data["message"],
                                ],
                                'sound' => $sound,
                                'badge' => 0,
                            ],
                        ],
                    ],
                    'data' => $data,
                ]
            ];

            if ($timeToLive) {
                $notification['message']['apns']['headers']['apns-expiration'] = strval(time() + $timeToLive);
            }

            \Log::info('Sending iOS notification', ['payload' => $notification]);
            $this->sendConsultNotification($url, $notification, $accessToken);
        } else {
            \Log::info('No iOS users to notify');
        }
        \Log::info('outer web notify');
        if($data['pushType'] == 'New Request'){
            \Log::info('web notify');
            // Send to Web users
            \Log::info(count($web_types));
            if (count($web_types) > 0) {
                \Log::info(count($web_types));
                \Log::info('web notify inside');
                foreach ($web_types as $web_token) {
                    $notification = [
                        'message' => [
                            'token' => $web_token,
                            'notification' => [
                                'title' => $data['pushType'],
                                'body' => $data['message'],
                            ],
                            'data' => [
                                'sound' => 'warning.mp3', // Add sound field in data
                                'pushType' => $data['pushType'],
                                'message' => $data['message']
                            ],
                        ]
                    ];
                    \Log::info('Sending Web notification with sound', ['payload' => $notification]);
                    $this->sendConsultNotification($url, $notification, $accessToken);
                }
            }
        }
        \Log::info('Push notification process completed');
    }

    public function sendNotification($data,$is_vendor = 0) //$token, $title, $body
    {

        $client = new Client();
         if($is_vendor == 1){
           $preference = getAdditionalPreference(['fcm_vendor_project_id']);
           $projectId = $preference['fcm_vendor_project_id'];
           $accessToken = getFcmOauthTokenVendor();
         }else{
        $preference = ClientPreference::select('fcm_project_id')->first();
        $projectId = $preference->fcm_project_id;
        $accessToken = getFcmOauthToken();
         }
        if (!$preference) {
            \Log::error('FCM Send Error: FCM project ID not found in database.');
            return false;
        }
        \Log::info('projectId');
        \Log::info($projectId);
        \Log::info('projectId');
        $url = "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send";
       
        if (!$accessToken) {
            return ['error' => 'Unable to fetch access token'];
        }
         try {

            $messages = [];
            foreach ($data['registration_ids'] as $token) {

                $message['token'] = $token;

                foreach ($data['notification'] as $key => $value) {
                    if (!in_array($key, ['sound', 'icon', 'click_action', 'android_channel_id', 'redirect_type'])) {
                        $message['notification'][$key] = $value;
                    }
                }

                @$message['android'] = [
                    'priority' => $data['priority'] ?? 'HIGH',
                    'notification' => [
                        'icon' => $data['notification']['icon'] ?? '',
                        'sound' => $data['notification']['sound'] ?? '',
                        'click_action' => $data['click_action'] ?? '',
                        'channel_id' => $data['notification']['android_channel_id'] ?? '',
                    ],
                ];

                $message['apns'] = [
                    'headers' => [
                        'apns-priority' => '10',
                    ],
                    'payload' => [
                        'aps' => [
                            'alert' => [
                                'title' => $data['notification']['title'] ?? '',
                                'body' => $data['notification']['body'] ?? '',
                            ],
                            'sound' => $data['notification']['sound'] ?? 'default', // Specify the sound key here
                        ],
                    ],
                ]; 

                if(isset($data['data'])){
                foreach ($data['data'] as $key => $value) {
                        $message['data'][$key] = (string)$value;
                }
            }
                try {
                    $response = $client->post($url, [
                        'headers' => [
                            'Authorization' => 'Bearer ' . $accessToken,
                            'Content-Type' => 'application/json',
                        ],
                        'json' => [
                            'validate_only' => false,
                            'message' => $message,
                        ],
                    ]);

                    $results[] = [
                        'status' => 'fulfilled',
                        'body' => (string) $response->getBody()
                    ];
                } catch (RequestException $e) {
                    $results[] = [
                        'status' => 'rejected',
                        'reason' => $e->getMessage()
                    ];
                }
            }

            return $results;
           
        } catch (RequestException $e) {
            // Handle the error appropriately
            return ['error' => $e->getMessage()];
        }
    }



    protected function base64UrlEncode($data)
    {
        return str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($data));
    }

    private function sendConsultNotification($url, $notification, $accessToken)
       {
           try {
               $client = new Client();
               $response = $client->post($url, [
                   'headers' => [
                       'Authorization' => 'Bearer ' . $accessToken,
                       'Content-Type' => 'application/json',
                   ],
                   'json' => $notification,
               ]);
    
               $responseBody = json_decode($response->getBody(), true);
               \Log::info('Notification sent successfully', ['response' => $responseBody]);
               return $responseBody;
           } catch (\Exception $e) {
               \Log::error('Error sending push notification', ['exception' => $e->getMessage()]);
               return ['error' => $e->getMessage()];
           }
       }
}
