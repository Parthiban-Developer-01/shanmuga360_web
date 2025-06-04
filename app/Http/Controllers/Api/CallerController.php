<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class CallerController extends Controller
{

    public function startCall(Request $request){
        $user = Auth::user();
        $rules = ['order_id' => 'required|exists:orders,id'];
        $validator = Validator::make($request->all(),$rules);
        if ($validator->fails()) {
            return response(array('status' => "error", 'statuscode' => 400, 'message' =>
                $validator->getMessageBag()->first()), 400);
        }
        $order = Order::with('products.categories')->where('id',$request->order_id)->first();
        $category_name = '';
        if($order->products->categories){
            $category_name = $order->products->categories->name;
        }
        $action = 'Call';
        $call_id = bin2hex(random_bytes(9)).$order->order_number;
        $call_to = $order->user;
        // if($user->hasrole('customer')){
        //     $call_to = $order->vendor;
        // }
        if($call_to->device->first()->device_type =='IOS'){
            \Log::info('start call for ios');
            $notification = new FirebaseService();
            $notification->push_notification(array($order->user->id),array(
                'pushType'=>strtoupper($action),
                'message'=>__('notification.sp_calling_text',['vendor_name' => $user->name]),
                'isCallFrom'=>strtoupper($action),
                'request_id'=>$order->id,
                'call_id'=>$call_id,
                'request_time'=>$order->booking_date,
                'sender_name'=>$user->name,
                'sender_image'=>$user->profile_image,
                'vendor_category_name'=>$category_name,
            ));
            $apn_notification =array(
                'pushType'=>strtoupper($action),
                'title'=>strtoupper($action),
                'message'=>__('notification.sp_calling_text',['vendor_name' => $user->name]),
                'isCallFrom'=>strtoupper($action),
                'request_id'=>$order->id,
                'service_type'=>$order->servicetype->type,
                'main_service_type'=>$main_service_type,
                'request_time'=>$order->booking_date,
                'sender_name'=>$user->name,
                'sender_image'=>$user->profile_image,
                'vendor_category_name'=>$category_name,
                'tokens'=>$call_to->apn_token
            );
            $push = Helper::sendAPNPushNotification($call_to,$apn_notification);
        }else{
            $notification = new Notification();
            $notification->push_notification(array($sr_request->from_user),array(
                'pushType'=>strtoupper($action),
                'message'=>__('notification.sp_calling_text',['vendor_name' => $user->name]),
                'isCallFrom'=>strtoupper($action),
                'request_id'=>$sr_request->id,
                'call_id'=>$call_id,
                'service_type'=>$sr_request->servicetype->type,
                'main_service_type'=>$main_service_type,
                'request_time'=>$sr_request->booking_date,
                'sender_name'=>$user->name,
                'sender_image'=>$user->profile_image,
                'vendor_category_name'=>$category_name,
            ));
        }
        $sr_request->call_id = $call_id;
        $sr_request->save();
        return response(
            array(
            'status' =>"success",
            'statuscode' => 200,
            'action'=>$action,
            'data'=>array('action'=>$action,'call_id'=>$call_id),
            'message' =>__("Request $action"))
        , 200);

    }


    

    private function sendNotification($url, $notification, $accessToken)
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
           Log::info('Notification sent successfully', ['response' => $responseBody]);
           return $responseBody;
       } catch (\Exception $e) {
           Log::error('Error sending push notification', ['exception' => $e->getMessage()]);
           return ['error' => $e->getMessage()];
       }
   }
}
