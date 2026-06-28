<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Models\Tag;
use App\Models\VendorEmployee;
use App\Models\Zone;
use App\Models\Admin;
use App\Models\Vendor;
use App\Models\Restaurant;
use App\Models\Translation;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\CentralLogics\Helpers;
use App\Models\BusinessSetting;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use MatanYadaev\EloquentSpatial\Objects\Point;


class VendorLoginController extends Controller
{
    public function login(Request $request)
    {

        $validator = Validator::make($request->all(), [
            'email' => 'required',
            'password' => 'required|min:6'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $vendor_type = $request->vendor_type;

        $data = [
            'email' => $request->email,
            'password' => $request->password
        ];
        if($vendor_type == 'owner'){

            if (auth('vendor')->attempt($data)) {
                $token = $this->genarate_token($request['email']);
                $vendor = Vendor::where(['email' => $request['email']])->first();

                $restaurantSubscriptionCheck =  $this->restaurantSubscriptionCheck($vendor?->restaurants[0], $vendor, $token);
                if (data_get($restaurantSubscriptionCheck, 'type') != null) {
                    return response()->json(data_get($restaurantSubscriptionCheck, 'data'), data_get($restaurantSubscriptionCheck, 'code'));
                }
                $vendor->auth_token = $token;
                $vendor?->save();
                return response()->json(['token' => $token, 'zone_wise_topic' => $vendor?->restaurants[0]?->zone?->restaurant_wise_topic], 200);
            } else {
                $errors = [];
                array_push($errors, ['code' => 'auth-001', 'message' => translate('Credential_do_not_match,_please_try_again.')]);
                return response()->json([
                    'errors' => $errors
                ], 401);
            }
        }elseif ($vendor_type == 'employee'){
            if (auth('vendor_employee')->attempt($data)) {
                $token = $this->genarate_token($request['email']);
                $vendor = VendorEmployee::where(['email' => $request['email']])->first();
                $restaurantSubscriptionCheck =  $this->restaurantSubscriptionCheck($vendor?->vendor, $vendor, $token);
                if(data_get($restaurantSubscriptionCheck,'type') != null){
                    return response()->json(data_get($restaurantSubscriptionCheck,'data'), data_get($restaurantSubscriptionCheck,'code'));
                }

                $vendor->auth_token = $token;
                $vendor->save();
                $role = $vendor->role ? json_decode($vendor->role->modules):[];
                return response()->json(['token' => $token, 'zone_wise_topic' => $vendor?->vendor?->restaurants[0]?->zone?->restaurant_wise_topic, 'role' => $role,], 200);
            } else {
                $errors = [];
                array_push($errors, ['code' => 'auth-001', 'message' => translate('Credential_do_not_match,_please_try_again')]);
                return response()->json([
                    'errors' => $errors
                ], 401);
            }
        } else {
            $errors = [];
            array_push($errors, ['code' => 'auth-001', 'message' => translate('Credential_do_not_match,_please_try_again')]);
            return response()->json([
                'errors' => $errors
            ], 401);
        }
    }

    private function genarate_token($email)
    {
        $token = Str::random(120);
        $is_available = Vendor::where('auth_token', $token)->where('email', '!=', $email)->count();
        if ($is_available) {
            $this->genarate_token($email);
        }
        return $token;
    }


    public function register(Request $request)
    {
        $status = BusinessSetting::where('key', 'toggle_restaurant_registration')->first();
        if (!isset($status) || $status->value == '0') {
            return response()->json(['errors' => Helpers::error_formater('self-registration', translate('messages.restaurant_self_registration_disabled'))]);
        }

        $validator = Validator::make($request->all(), [
            'fName' => 'required',
            'lat' => 'required|numeric|min:-90|max:90',
            'lng' => 'required|numeric|min:-180|max:180',
            'email' => 'required|email|unique:vendors',
            'phone' => 'required|regex:/^([0-9\s\-\+\(\)]*)$/|min:9|unique:vendors',
            'min_delivery_time' => 'required',
            'max_delivery_time' => 'required',
            'password' => ['required', Password::min(8)->mixedCase()->letters()->numbers()->symbols()],
            'zone_id' => 'required',
            'logo' => 'required',
            'cover_photo' => 'nullable',
            'delivery_time_type' => 'required',

        ], [
            'password.min_length' => translate('The password must be at least :min characters long'),
            'password.mixed' => translate('The password must contain both uppercase and lowercase letters'),
            'password.letters' => translate('The password must contain letters'),
            'password.numbers' => translate('The password must contain numbers'),
            'password.symbols' => translate('The password must contain symbols'),
            'password.custom' => translate('The password cannot contain white spaces.'),
        ]);

        if ($request->zone_id) {
            $zone = Zone::query()
                ->whereContains('coordinates', new Point($request->lat, $request->lng, POINT_SRID))
                ->where('id', $request->zone_id)
                ->first();
            if (!$zone) {
                $validator->getMessageBag()->add('latitude', translate('messages.Please_select_a_location_within_the_selected_zone'));
            }
        }

        $data = json_decode($request->translations, true);

        if (!is_array($data) || count($data) < 1) {
            $validator->getMessageBag()->add('translations', translate('messages.Name and description in english is required'));
        }

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }
        $tag_ids = [];
        if ($request->tags != null) {
            $tags = explode(",", $request->tags);
        }
        if (isset($tags)) {
            foreach ($tags as $key => $value) {
                $tag = Tag::firstOrNew(
                    ['tag' => $value]
                );
                $tag->save();
                array_push($tag_ids, $tag->id);
            }
        }

        $vendor = new Vendor();
        $vendor->f_name = $request->fName;
        $vendor->l_name = $request->lName;
        $vendor->email = $request->email;
        $vendor->phone = $request->phone;
        $vendor->password = bcrypt($request->password);
        $vendor->status = null;
        if ($request->filled('fcm_token')) {
            $vendor->firebase_token = $request->fcm_token;
        }
        $vendor->save();

        $restaurant = new Restaurant;
        $restaurant->name = $data[0]['value'];
        $restaurant->phone = $request->phone;
        $restaurant->email = $request->email;
        $restaurant->logo = Helpers::upload(dir: 'restaurant/', format: 'png', image: $request->file('logo'));
        $restaurant->cover_photo = Helpers::upload(dir: 'restaurant/cover/', format: 'png', image: $request->file('cover_photo'));
        $restaurant->address = $data[1]['value'];

        $restaurant->latitude = $request->lat;
        $restaurant->longitude = $request->lng;
        $restaurant->vendor_id = $vendor->id;
        $restaurant->zone_id = $request->zone_id;
        $restaurant->tin = $request->tin;
        $restaurant->tin_expire_date = $request->tin_expire_date;
        $extension = $request->has('tin_certificate_image') ? $request->file('tin_certificate_image')->getClientOriginalExtension() : 'png';
        $restaurant->tin_certificate_image = $request->has('tin_certificate_image') ? Helpers::upload('restaurant/', $extension, $request->file('tin_certificate_image')): null;
        $restaurant->delivery_time = $request->min_delivery_time . '-' . $request->max_delivery_time . '-' . $request->delivery_time_type;
        $restaurant->status = 0;
        $restaurant->restaurant_model = 'none';

        if (isset($request->additional_data)  && count(json_decode($request->additional_data, true)) > 0) {
            $restaurant->additional_data = $request->additional_data;
        }

        $additional_documents = [];
        if ($request->additional_documents) {
            foreach ($request->additional_documents as $key => $imagedata) {
                $additional = [];
                foreach ($imagedata as $file) {
                    if (is_file($file)) {
                        $file_name = Helpers::upload('additional_documents/', $file->getClientOriginalExtension(), $file);
                        $additional[] = ['file' => $file_name, 'storage' => Helpers::getDisk()];
                    }
                    $additional_documents[$key] = $additional;
                }
            }
            $restaurant->additional_documents = json_encode($additional_documents);
        }

        $restaurant->save();
        $restaurant->tags()->sync($tag_ids);

        foreach ($data as $key => $i) {
            $data[$key]['translationable_type'] = 'App\Models\Restaurant';
            $data[$key]['translationable_id'] = $restaurant->id;
        }
        Translation::insert($data);

        $cuisine_ids = [];
        $cuisine_ids = json_decode($request->cuisine_ids, true);
        $restaurant?->cuisine()?->sync($cuisine_ids);
        try {
            $admin = Admin::where('role_id', 1)->first();
            $notification_status = Helpers::getNotificationStatusData('restaurant', 'restaurant_registration');
            if ($notification_status?->mail_status == 'active' && config('mail.status') && Helpers::get_mail_status('registration_mail_status_restaurant') == '1') {
                Mail::to($request['email'])->send(new \App\Mail\VendorSelfRegistration('pending', $vendor->f_name . ' ' . $vendor->l_name));
            }

            $notification_status = null;
            $notification_status = Helpers::getNotificationStatusData('admin', 'restaurant_self_registration');
            if ($notification_status?->mail_status == 'active' && config('mail.status') && Helpers::get_mail_status('restaurant_registration_mail_status_admin') == '1') {
                Mail::to($admin?->getRawOriginal('email'))->send(new \App\Mail\RestaurantRegistration('pending', $vendor->f_name . ' ' . $vendor->l_name));
            }
        } catch (\Exception $ex) {
            info($ex->getMessage());
        }

        // Business plan selection removed from app — always default to commission
        // if (Helpers::subscription_check()) { ... subscription/commission selection ... }
        $restaurant->restaurant_model = 'commission';
        $restaurant->save();

        // Generate and persist an auth token so the app can call update-fcm-token
        // while the vendor is in pending state (allows FCM token refreshes before approval).
        $authToken = $this->genarate_token($vendor->email);
        $vendor->auth_token = $authToken;
        $vendor->save();

        return response()->json([
            'restaurant_id' => $restaurant->id,
            'type' => 'commission',
            'token' => $authToken,
            'message' => translate('messages.application_placed_successfully')
        ], 200);
    }



    public function getRegistrationInfo(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|exists:vendors,email',
        ]);
        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $vendor = Vendor::where('email', $request->email)->first();
        $restaurant = $vendor->restaurants[0] ?? null;

        if (!$restaurant) {
            return response()->json(['errors' => [['code' => 'not-found', 'message' => translate('Restaurant not found')]]], 404);
        }

        // Derive status
        $status = 'pending';
        if ($vendor->status == 1 && $restaurant->status == 1) {
            $status = 'approved';
        } elseif ($vendor->status === 0) {
            $status = 'rejected';
        }

        $deliveryTimeParts = explode('-', $restaurant->delivery_time ?? '');

        return response()->json([
            'status'           => $status,
            'rejection_reason' => $restaurant->rejection_reason,
            'vendor' => [
                'f_name' => $vendor->f_name,
                'l_name' => $vendor->l_name,
                'phone'  => $vendor->phone,
                'email'  => $vendor->email,
            ],
            'restaurant' => [
                'id'                      => $restaurant->id,
                'name'                    => $restaurant->name,
                'address'                 => $restaurant->address,
                'logo'                    => $restaurant->logo_full_url,
                'cover_photo'             => $restaurant->cover_photo_full_url,
                'latitude'                => $restaurant->latitude,
                'longitude'               => $restaurant->longitude,
                'zone_id'                 => $restaurant->zone_id,
                'tin'                     => $restaurant->tin,
                'tin_expire_date'         => $restaurant->tin_expire_date,
                'tin_certificate_image'   => $restaurant->tin_certificate_image_full_url,
                'min_delivery_time'       => $deliveryTimeParts[0] ?? '',
                'max_delivery_time'       => $deliveryTimeParts[1] ?? '',
                'delivery_time_type'      => $deliveryTimeParts[2] ?? 'minutes',
                'translations'            => $restaurant->translations,
                'cuisines'                => $restaurant->cuisine()->pluck('cuisines.id'),
                'additional_data'         => $restaurant->additional_data,
                'additional_documents'    => $this->getAdditionalDocumentsWithFullUrls($restaurant),
            ],
        ], 200);
    }

    private function getAdditionalDocumentsWithFullUrls($restaurant): array
    {
        $raw = is_string($restaurant->additional_documents)
            ? json_decode($restaurant->additional_documents, true)
            : ($restaurant->additional_documents ?? []);
        $result = [];
        foreach ($raw ?? [] as $fieldName => $items) {
            $urls = [];
            foreach ($items as $item) {
                $file    = $item['file']    ?? null;
                $storage = $item['storage'] ?? 'public';
                if ($file) {
                    $urls[] = Helpers::get_full_url('additional_documents', $file, $storage);
                }
            }
            $result[$fieldName] = $urls;
        }
        return $result;
    }

    public function reApply(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email'                => 'required|email|exists:vendors,email',
            'fName'                => 'required',
            'lat'                  => 'required|numeric|min:-90|max:90',
            'lng'                  => 'required|numeric|min:-180|max:180',
            'zone_id'              => 'required',
            'min_delivery_time'    => 'required',
            'max_delivery_time'    => 'required',
            'delivery_time_type'   => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $vendor = Vendor::where('email', $request->email)->first();

        if ($vendor->status != 0) {
            return response()->json(['errors' => [['code' => 'not-rejected', 'message' => translate('Application is not in rejected state')]]], 403);
        }

        $restaurant = $vendor->restaurants[0];

        if ($request->zone_id) {
            $zone = Zone::query()
                ->whereContains('coordinates', new Point($request->lat, $request->lng, POINT_SRID))
                ->where('id', $request->zone_id)
                ->first();
            if (!$zone) {
                return response()->json(['errors' => [['code' => 'latitude', 'message' => translate('messages.Please_select_a_location_within_the_selected_zone')]]], 403);
            }
        }

        // Update vendor
        $vendor->f_name = $request->fName ?? $vendor->f_name;
        $vendor->l_name = $request->lName ?? $vendor->l_name;
        $vendor->status = null;
        $vendor->save();

        // Update translations
        $data = json_decode($request->translations, true);
        if (is_array($data) && count($data) > 0) {
            $restaurant->name    = $data[0]['value'];
            $restaurant->address = $data[1]['value'] ?? $restaurant->address;
            $restaurant->translations()->delete();
            foreach ($data as $key => $i) {
                $data[$key]['translationable_type'] = 'App\Models\Restaurant';
                $data[$key]['translationable_id']   = $restaurant->id;
            }
            Translation::insert($data);
        }

        $restaurant->latitude         = $request->lat ?? $restaurant->latitude;
        $restaurant->longitude        = $request->lng ?? $restaurant->longitude;
        $restaurant->zone_id          = $request->zone_id ?? $restaurant->zone_id;
        $restaurant->delivery_time    = $request->min_delivery_time . '-' . $request->max_delivery_time . '-' . $request->delivery_time_type;
        $restaurant->tin              = $request->tin ?? $restaurant->tin;
        $restaurant->tin_expire_date  = $request->tin_expire_date ?? $restaurant->tin_expire_date;
        $restaurant->rejection_reason = null;
        $restaurant->status           = 0;
        $restaurant->restaurant_model = 'commission';

        if ($request->hasFile('logo')) {
            $restaurant->logo = Helpers::update('restaurant/', $restaurant->logo, 'png', $request->file('logo'));
        }
        if ($request->hasFile('cover_photo')) {
            $restaurant->cover_photo = Helpers::update('restaurant/cover/', $restaurant->cover_photo, 'png', $request->file('cover_photo'));
        }
        if ($request->hasFile('tin_certificate_image')) {
            $ext = $request->file('tin_certificate_image')->getClientOriginalExtension();
            $restaurant->tin_certificate_image = $restaurant->tin_certificate_image
                ? Helpers::update('restaurant/', $restaurant->tin_certificate_image, $ext, $request->file('tin_certificate_image'))
                : Helpers::upload('restaurant/', $ext, $request->file('tin_certificate_image'));
        }

        // Additional text/date/checkbox fields
        if ($request->has('additional_data') && $request->additional_data) {
            $decoded = json_decode($request->additional_data, true);
            if (is_array($decoded) && count($decoded) > 0) {
                $restaurant->additional_data = $request->additional_data;
            }
        }

        // Additional file uploads — only replace fields that have new uploads, keep rest
        $existingDocs = json_decode($restaurant->additional_documents ?? '{}', true) ?? [];
        if ($request->additional_documents) {
            foreach ($request->additional_documents as $fieldName => $imagedata) {
                $additional = [];
                foreach ($imagedata as $file) {
                    if (is_file($file)) {
                        $file_name = Helpers::upload('additional_documents/', $file->getClientOriginalExtension(), $file);
                        $additional[] = ['file' => $file_name, 'storage' => Helpers::getDisk()];
                    }
                }
                if (count($additional) > 0) {
                    $existingDocs[$fieldName] = $additional;
                }
            }
        }
        // Fields the vendor explicitly cleared from UI (no replacement uploaded)
        if ($request->cleared_additional_documents) {
            foreach ($request->cleared_additional_documents as $fieldName) {
                unset($existingDocs[$fieldName]);
            }
        }
        $restaurant->additional_documents = json_encode($existingDocs);

        $restaurant->save();

        if ($request->cuisine_ids) {
            $cuisine_ids = json_decode($request->cuisine_ids, true);
            $restaurant->cuisine()?->sync($cuisine_ids);
        }

        try {
            $admin = Admin::where('role_id', 1)->first();
            if (config('mail.status')) {
                Mail::to($vendor->getRawOriginal('email'))->send(new \App\Mail\VendorSelfRegistration('pending', $vendor->f_name . ' ' . $vendor->l_name));
                Mail::to($admin?->getRawOriginal('email'))->send(new \App\Mail\RestaurantRegistration('pending', $vendor->f_name . ' ' . $vendor->l_name));
            }
        } catch (\Exception $ex) {
            info($ex->getMessage());
        }

        // Refresh auth token so app can call update-fcm-token while awaiting re-approval.
        $authToken = $this->genarate_token($vendor->email);
        $vendor->auth_token = $authToken;
        $vendor->save();

        return response()->json([
            'restaurant_id' => $restaurant->id,
            'token'         => $authToken,
            'message'       => translate('messages.application_placed_successfully'),
        ], 200);
    }

    private function restaurantSubscriptionCheck($restaurant, $vendor, $token)
    {
        if ($restaurant?->restaurant_model == 'none') {
            $vendor->auth_token = $token;
            $vendor?->save();
            return [
                'type' => 'subscribed',
                'code' => 200,
                'data' => [
                    'subscribed' => [
                        'restaurant_id' => $restaurant?->id,
                        'token' => $token,
                        'package_id' => $restaurant?->package_id,
                        'zone_wise_topic' => $restaurant?->zone?->restaurant_wise_topic,
                        'type' => 'new_join'
                    ]
                ]
            ];
        } elseif ($restaurant->status == 0 && $vendor->status == 0) {
            $vendor->auth_token = $token;
            $vendor->save();
            return [
                'type' => 'errors',
                'code' => 403,
                'data' => [
                    'errors' => [
                        ['code' => 'auth-002', 'message' => translate('messages.Your_registration_is_not_approved_yet._You_can_login_once_admin_approved_the_request')]
                    ],
                    'token' => $token,
                    'email' => $vendor->email,
                ]
            ];
        } elseif ($restaurant->status == 0 && $vendor->status == 1 && in_array($restaurant?->restaurant_model ,['subscription' ,'commission']) ) {
            return [
                'type' => 'errors',
                'code' => 403,
                'data' => [
                    'errors' => [
                        ['code' => 'auth-002', 'message' => translate('messages.Your_account_is_suspended')]
                    ]
                ]
            ];
        } elseif ($restaurant?->restaurant_model == 'subscription') {
            $restaurant_sub = $restaurant?->restaurant_sub;
            if (isset($restaurant_sub)) {
                if ($restaurant_sub?->mobile_app == 0) {
                    return [
                        'type' => 'errors',
                        'code' => 401,
                        'data' => [
                            'errors' => [
                                ['code' => 'no_mobile_app', 'message' => translate('messages.Your Subscription Plan is not Active for Mobile App')]
                            ]
                        ]
                    ];
                }
            }
        } elseif ($restaurant?->restaurant_model == 'unsubscribed' && isset($restaurant?->restaurant_sub_update_application)) {
            return null;
        } elseif ($restaurant?->restaurant_model == 'unsubscribed' && !isset($restaurant?->restaurant_sub_update_application)) {
            $vendor->auth_token = $token;
            $vendor?->save();
            return [
                'type' => 'subscribed',
                'code' => 200,
                'data' => [
                    'subscribed' => [
                        'restaurant_id' => $restaurant?->id,
                        'token' => $token,
                        'zone_wise_topic' => $restaurant?->zone?->restaurant_wise_topic,
                        'type' => 'new_join'
                    ]
                ]
            ];
        }
        return null;
    }
}
