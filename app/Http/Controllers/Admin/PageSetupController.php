<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DataSetting;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class PageSetupController extends Controller
{
    public function restaurant_page_setup()
    {
        $record = DataSetting::Where('type', 'restaurant')->where('key', 'restaurant_page_data')->first();
        $page_data = $record?->getRawOriginal('value');

        Log::info('[PageSetup] restaurant_page_setup loaded', [
            'record_found' => !is_null($record),
            'record_id'    => $record?->id,
            'raw_value'    => $page_data,
        ]);

        return view('admin-views.business-settings.join_us_page_setup.rest_join', compact('page_data'));
    }

    public function restaurant_page_setup_update(Request $request)
    {
        Log::info('[PageSetup] restaurant_page_setup_update: request received', [
            'input_data'       => $request->input_data,
            'field_type'       => $request->field_type,
            'placeholder_data' => $request->placeholder_data,
            'is_required'      => $request->is_required,
        ]);

        $request->validate([
            'input_data'       => 'required|array',
            'placeholder_data' => 'required|array',
            'field_type'       => 'required|array',
        ]);

        $method_fields = [];

        foreach (($request->input_data ?? []) as $key => $field_name) {

            $media_data = [];

            if ($request->field_type[$key] == 'check_box') {
                $check_box_i[$key] = $request->check_box_input[$key];
            }

            if ($request->field_type[$key] == 'file') {
                $isMultipleFiles = (isset($request->upload_multiple_files) && isset($request->upload_multiple_files[$key])) ? 1 : 0;
                $isImage = isset($request->image) ? (in_array($key, $request->image) ? 1 : 0) : 0;
                $isPdf = isset($request->pdf) ? (in_array($key, $request->pdf) ? 1 : 0) : 0;
                $isDocs = isset($request->docs) ? (in_array($key, $request->docs) ? 1 : 0) : 0;
                $fileUploadQuanity = (isset($request->file_upload_quantity[$key]) && $request->file_upload_quantity[$key]) ? $request->file_upload_quantity[$key] : null;
                $media_data[$key] = [
                    'upload_multiple_files' => $isMultipleFiles,
                    'image'                 => $isImage,
                    'pdf'                   => $isPdf,
                    'docs'                  => $isDocs,
                    'file_upload_quantity'  => $fileUploadQuanity,
                ];
            }

            $method_fields['data'][$key] = [
                'field_type'       => $request->field_type[$key],
                'input_data'       => strtolower(str_replace(' ', '_', $request->input_data[$key])),
                'check_data'       => $check_box_i[$key] ?? null,
                'media_data'       => $media_data[$key] ?? null,
                'placeholder_data' => $request->placeholder_data[$key] ?? '',
                'is_required'      => isset($request->is_required) ? (in_array($key, $request->is_required) ? 1 : 0) : 0,
            ];
        }

        Log::info('[PageSetup] restaurant_page_setup_update: built method_fields', [
            'method_fields' => $method_fields,
            'json_encoded'  => json_encode($method_fields),
            'json_error'    => json_last_error_msg(),
        ]);

        $data = DataSetting::firstOrNew([
            'key'  => 'restaurant_page_data',
            'type' => 'restaurant',
        ]);

        $isNew = !$data->exists;
        $data->value = json_encode($method_fields);
        $saved = $data->save();
        Cache::forget('data_settings_restaurant_page_data');

        Log::info('[PageSetup] restaurant_page_setup_update: save result', [
            'is_new_record'        => $isNew,
            'record_id'            => $data->id,
            'save_result'          => $saved,
            'raw_value_after_save' => $data->getRawOriginal('value'),
            'cache_cleared'        => true,
        ]);

        Toastr::success(translate('Data_added_successfully'));

        return back();
    }

    public function deliveryman_page_setup()
    {
        $record = DataSetting::Where('type', 'deliveryman')->where('key', 'deliveryman_page_data')->first();
        $page_data = $record?->getRawOriginal('value');

        Log::info('[PageSetup] deliveryman_page_setup loaded', [
            'record_found' => !is_null($record),
            'record_id'    => $record?->id,
            'raw_value'    => $page_data,
        ]);

        return view('admin-views.business-settings.join_us_page_setup.dm_join', compact('page_data'));
    }

    public function deliveryman_page_setup_update(Request $request)
    {
        Log::info('[PageSetup] deliveryman_page_setup_update: request received', [
            'input_data'       => $request->input_data,
            'field_type'       => $request->field_type,
            'placeholder_data' => $request->placeholder_data,
            'is_required'      => $request->is_required,
        ]);

        $request->validate([
            'input_data'       => 'required|array',
            'placeholder_data' => 'required|array',
            'field_type'       => 'required|array',
        ]);

        $method_fields = [];

        foreach (($request->input_data ?? []) as $key => $field_name) {

            $media_data = [];

            if ($request->field_type[$key] == 'check_box') {
                $check_box_i[$key] = $request->check_box_input[$key];
            }

            if ($request->field_type[$key] == 'file') {
                $isMultipleFiles = (isset($request->upload_multiple_files) && isset($request->upload_multiple_files[$key])) ? 1 : 0;
                $isImage = isset($request->image) ? (in_array($key, $request->image) ? 1 : 0) : 0;
                $isPdf = isset($request->pdf) ? (in_array($key, $request->pdf) ? 1 : 0) : 0;
                $isDocs = isset($request->docs) ? (in_array($key, $request->docs) ? 1 : 0) : 0;
                $fileUploadQuanity = (isset($request->file_upload_quantity[$key]) && $request->file_upload_quantity[$key]) ? $request->file_upload_quantity[$key] : null;
                $media_data[$key] = [
                    'upload_multiple_files' => $isMultipleFiles,
                    'image'                 => $isImage,
                    'pdf'                   => $isPdf,
                    'docs'                  => $isDocs,
                    'file_upload_quantity'  => $fileUploadQuanity,
                ];
            }

            $method_fields['data'][$key] = [
                'field_type'       => $request->field_type[$key],
                'input_data'       => strtolower(str_replace(' ', '_', $request->input_data[$key])),
                'check_data'       => $check_box_i[$key] ?? null,
                'media_data'       => $media_data[$key] ?? null,
                'placeholder_data' => $request->placeholder_data[$key] ?? '',
                'is_required'      => isset($request->is_required) ? (in_array($key, $request->is_required) ? 1 : 0) : 0,
            ];
        }

        Log::info('[PageSetup] deliveryman_page_setup_update: built method_fields', [
            'method_fields' => $method_fields,
            'json_encoded'  => json_encode($method_fields),
            'json_error'    => json_last_error_msg(),
        ]);

        $data = DataSetting::firstOrNew([
            'key'  => 'deliveryman_page_data',
            'type' => 'deliveryman',
        ]);

        $isNew = !$data->exists;
        $data->value = json_encode($method_fields);
        $saved = $data->save();
        Cache::forget('data_settings_deliveryman_page_data');

        Log::info('[PageSetup] deliveryman_page_setup_update: save result', [
            'is_new_record'        => $isNew,
            'record_id'            => $data->id,
            'save_result'          => $saved,
            'raw_value_after_save' => $data->getRawOriginal('value'),
            'cache_cleared'        => true,
        ]);

        Toastr::success(translate('Data_added_successfully'));

        return back();
    }
}
