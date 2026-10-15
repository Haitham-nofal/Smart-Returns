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

    

public function updateDocument(Request $request, string $type)
{
    $validated = $request->validate([
        'file' => ['required', 'file', 'mimes:pdf', 'max:10240'],
    ]);

    $user = Auth::user();
    $sellerId = $user?->seller_id ?? $user?->getKey();

    $policy = ReturnPolicy::where('seller_id', $sellerId)
        ->orderByDesc('version')
        ->first();

    if (! $policy) {
        return $this->errorResponse('No Policies Yet!');
    }

    $documents = [
        'return-policy' => 'return_policy_file_url',
        'return-period' => 'return_period_file_url',
        'conditions' => 'conditions_file_url',
        'refund-policy' => 'refund_policy_file_url',
        'exchange-policy' => 'exchange_policy_file_url',
        'shipping-policy' => 'shipping_policy_file_url',
    ];

    if (! isset($documents[$type])) {
        return $this->errorResponse('Invalid policy document type.');
    }

    $column = $documents[$type];
    $existingUrl = $policy->$column;

    if ($existingUrl) {
        $path = parse_url($existingUrl, PHP_URL_PATH);

        if (! $path || ! str_starts_with($path, '/storage/')) {
            return $this->errorResponse('Invalid existing document URL.');
        }

        $fileName = substr($path, strlen('/storage/'));

        if (
            str_contains($fileName, '..') ||
            str_contains($fileName, '\\')
        ) {
            return $this->errorResponse('Invalid document path.');
        }
    } else {
        $fileName = "policies/{$type}-seller-{$sellerId}-v{$policy->version}.pdf";
    }

    $file = $validated['file'];

    $saved = Storage::disk('public')->put(
        $fileName,
        file_get_contents($file->getRealPath())
    );

    if (! $saved) {
        return $this->errorResponse('Failed to upload the PDF.');
    }

    if (! $existingUrl) {
        $policy->$column = asset("storage/{$fileName}");
        $policy->save();
    }

    return $this->successResponse([
        'type' => $type,
        'file_url' => $policy->$column,
        'file_name' => basename($fileName),
    ], 'Policy PDF replaced successfully.');
}


}


