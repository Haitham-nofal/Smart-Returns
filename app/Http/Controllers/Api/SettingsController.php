<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ReturnPolicy;
use App\Traits\ApiResponse;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class SettingsController extends Controller
{
    //
    use ApiResponse;
    public function show()
    {
        $sellerId=Auth::user() ?? 1;
        $policy=ReturnPolicy::where("seller_id",$sellerId)
        ->orderByDesc("version")->first();

        if(!$policy)
            {
            return $this->errorResponse("No Policies Yet!");
            }

$documentsMap = [
            'return_policy_file_url'   => ['view' => 'pdf.return_policy',   'name' => 'return-policy'],
            'return_period_file_url'   => ['view' => 'pdf.return_period',   'name' => 'return-period'],
            'conditions_file_url'      => ['view' => 'pdf.conditions',      'name' => 'conditions'],
            'refund_policy_file_url'   => ['view' => 'pdf.refund_policy',   'name' => 'refund-policy'],
            'exchange_policy_file_url' => ['view' => 'pdf.exchange_policy', 'name' => 'exchange-policy'],
            'shipping_policy_file_url' => ['view' => 'pdf.shipping_policy', 'name' => 'shipping-policy'],
        ];


        $lockKey = "generate_pdfs_seller_{$sellerId}_v{$policy->version}";

        Cache::lock($lockKey, 10)->get(function () use ($policy, $documentsMap, $sellerId) {
        $updates = [];

        foreach ($documentsMap as $column => $info) {
            // لو العمود فاضي، نولّد ملف الـ PDF ونحفظه
            if (!$policy->$column) {
                $pdf = Pdf::loadView($info['view'], compact('policy'));
                $fileName = "policies/{$info['name']}-seller-{$sellerId}-v{$policy->version}.pdf";

                Storage::disk('public')->put($fileName, $pdf->output());

                $fileUrl = asset("storage/{$fileName}");
                $updates[$column] = $fileUrl;
                

                // تحديث الكائن الحالي ليقرأ الرابط الجديد مباشرة في الـ Response
                $policy->$column = $fileUrl;
            }
        }

        // تحديث قاعدة البيانات دفعة واحدة بأي ملفات جديدة تم إنشاؤها
        if (!empty($updates)) {
            $policy->update($updates);
        }
    });
        $data = [
            'return_policy'   => $policy->return_policy_file_url,
            'return_period'   => $policy->return_period_file_url,
            'conditions'      => $policy->conditions_file_url,
            'refund_policy'   => $policy->refund_policy_file_url,
            'exchange_policy' => $policy->exchange_policy_file_url,
            'shipping_policy' => $policy->shipping_policy_file_url,
        ];

        return $this->successResponse($data, "Policies retrieved successfully");
    }
}

