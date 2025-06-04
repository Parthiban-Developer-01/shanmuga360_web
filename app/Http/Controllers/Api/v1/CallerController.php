<?php

namespace App\Http\Controllers\Api\v1;
use App\Http\Controllers\Api\v1\BaseController;
use App\Models\Order;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use App\Services\FirebaseService;
use App\Services\Notification;
use App\Helpers\Helper;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request;
use GuzzleHttp\Client;
class CallerController extends BaseController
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
        // dd($order);
        $category_name = '';
        if($order->products[0]->categories){
            $category_name = $order->products[0]->categories->slug;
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
                'request_time'=>$order->booking_date,
                'sender_name'=>$user->name,
                'sender_image'=>$user->profile_image,
                'vendor_category_name'=>$category_name,
                'tokens'=>$call_to->apn_token
            );
            $push = Helper::sendAPNPushNotification($call_to,$apn_notification);
        }else{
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
        }
        dd($call_id);
        $order->call_id = $call_id;
        $order->save();
        return response(
            array(
            'status' =>"success",
            'statuscode' => 200,
            'action'=>$action,
            'data'=>array('action'=>$action,'call_id'=>$call_id),
            'message' =>__("Request $action"))
        , 200);

    }


    


}
