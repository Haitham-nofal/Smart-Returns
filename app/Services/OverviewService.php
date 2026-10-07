<?php
namespace App\Services;

use App\Models\ReturnItem;
use App\Models\ReturnRequest;
use Illuminate\Support\Facades\DB;

class OverviewService
{
    public function getOverview(int $sellerId,?string $datefrom, ?string $dateto) : array

    {
        $query=ReturnRequest::where('seller_id', $sellerId);

        if($datefrom && $dateto){
            $query->whereBetween('created_at', [$datefrom, $dateto]);
        }

        //return_summary
        $summary=(clone $query)
        ->selectRaw("
        COUNT(*) as total_returns,
        COUNT(CASE WHEN status IN ('approved', 'refunded', 'received') THEN 1 END) as approved_returns,
        COUNT(CASE WHEN status ='pending' THEN 1 END) as pending_returns,
        COUNT(CASE WHEN status ='rejected' THEN 1 END) as rejected_returns
        ")->first();

        //return_rate
        $approvedReturns=$summary->approved_returns;
        $total_returns=$summary->total_returns;


        //handel division by 0
        $return_rate=
        $total_returns>0?
        round($approvedReturns/$total_returns*100, 2) :0;


        //return_reasons

        $reasons=(clone $query)
        ->select("reason_code as reason",DB::raw('COUNT(*) as count'))
        ->groupBy("reason_code") ->get();


        //topProduct_returns

        $top_product= ReturnItem::query()
        ->join('return_requests', 'return_items.return_id', '=', 'return_requests.id')
        ->where('return_requests.seller_id', $sellerId)
        ->when($datefrom && $dateto, function ($q) use ($datefrom, $dateto) {
        $q->whereBetween('return_requests.created_at', [$datefrom, $dateto]);
    })->select(
        'return_items.product_id',
        'return_items.product_image_url',
        DB::raw('SUM(return_items.quantity) as total_quantity_returned'),
        DB::raw('COUNT(return_items.id) as number_of_returns')
    )
    ->groupBy('return_items.product_id', 'return_items.product_image_url')
    ->orderByDesc('number_of_returns')
    ->limit(5)
    ->get()
->map(function ($item) {
        if ($item->product_image_url) {
            // إذا كان المسار لا يبدأ بـ http (مسار نسبي)، قم بتحويله لرابط كامل
            if (!str_starts_with($item->product_image_url, 'http')) {
                $item->product_image_url = asset('storage/' . ltrim($item->product_image_url, '/'));
            }
        }
        return $item;
    });


    //performanceChart

    $performanceChart = (clone $query)
    ->select(
        DB::raw('DATE(created_at) as date'),
        DB::raw('COUNT(*) as total')
    )
    ->groupBy('date')
    ->orderBy('date', 'ASC')
    ->get();



return [
    'summary' => [
        'total_returns'    => (int) $total_returns,
        'return_rate'     => $return_rate . '%',
        'approved_returns' => (int) $approvedReturns,
        'rejected_returns' => (int) ($summary->rejected_returns ?? 0),
        'pending_returns'  => (int) ($summary->pending_returns ?? 0),
    ],
    'performance'  => $performanceChart,
    'reasons'      => $reasons,
    'top_products' => $top_product,
];


    }


}

