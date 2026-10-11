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
        ->groupBy("reason_code") ->get()->map(function ($item) use ($total_returns) {
        $item->percentage = $total_returns > 0
            ? round(($item->count / $total_returns) * 100, 2) . '%'
            : '0%';
        return $item;
    });;


        //topProduct_returns

      // topProduct_returns (ديناميكي بالكامل من جدول return_items مباشرة)
        $top_product = ReturnItem::query()
            ->join('return_requests', 'return_items.return_id', '=', 'return_requests.id')
            ->where('return_requests.seller_id', $sellerId)
            ->when($datefrom && $dateto, function ($q) use ($datefrom, $dateto) {
                $q->whereBetween('return_requests.created_at', [$datefrom, $dateto]);
            })
            ->select(
                'return_items.product_id',
                // DB::raw('CONCAT("Product #", return_items.product_id) as product_name'), // توليد اسم المنتج ديناميكياً
                'return_items.product_name',
                'return_items.product_image_url',
                DB::raw('SUM(return_items.quantity) as total_quantity_returned'),
                DB::raw('COUNT(return_items.id) as number_of_returns')
            )
            ->groupBy('return_items.product_id', 'return_items.product_image_url','return_items.product_name')
            ->orderByDesc('number_of_returns')
            ->limit(5)
            ->get()
            ->map(function ($item) use ($total_returns, $sellerId, $datefrom, $dateto) {

                // 1. نسبة إرجاع المنتج ديناميكياً
                $item->return_rate = $total_returns > 0
                    ? round(($item->number_of_returns / $total_returns) * 100, 2) . '%'
                    : '0%';

                // 2. الـ Trend اليومي للمنتج ديناميكياً من الداتا بيز
                $trendData = ReturnItem::query()
                    ->join('return_requests', 'return_items.return_id', '=', 'return_requests.id')
                    ->where('return_requests.seller_id', $sellerId)
                    ->where('return_items.product_id', $item->product_id)
                    ->when($datefrom && $dateto, function ($q) use ($datefrom, $dateto) {
                        $q->whereBetween('return_requests.created_at', [$datefrom, $dateto]);
                    })
                    ->select(
                        DB::raw('DATE(return_requests.created_at) as date'),
                        DB::raw('COUNT(return_items.id) as daily_returns')
                    )
                    ->groupBy('date')
                    ->orderBy('date', 'ASC')
                    ->pluck('daily_returns')
                    ->toArray();

                $item->trend = !empty($trendData) ? $trendData : [$item->number_of_returns];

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

    $currentTotal = $total_returns;
        $previousTotal = 0;

        if ($datefrom && $dateto) {
            $start = \Carbon\Carbon::parse($datefrom);
            $end = \Carbon\Carbon::parse($dateto);
            $daysDiff = $start->diffInDays($end);


            $prevStart = (clone $start)->subDays($daysDiff + 1)->toDateString();
            $prevEnd = (clone $start)->subDay()->toDateString();


            $previousTotal = ReturnRequest::where('seller_id', $sellerId)
                ->whereBetween('created_at', [$prevStart, $prevEnd])
                ->count();
        } else {

            $previousTotal = ReturnRequest::where('seller_id', $sellerId)
                ->where('created_at', '<', now()->subDays(30))
                ->count();
        }


        $diff = $currentTotal - $previousTotal;
        $percentageChange = $previousTotal > 0
            ? round(($diff / $previousTotal) * 100, 2)
            : ($currentTotal > 0 ? 100 : 0);

        $performance = [
            'chart_data' => $performanceChart,
            'comparison' => [
                'previous_period_total' => $previousTotal,
                'percentage_change' => ($percentageChange >= 0 ? '+' : '') . $percentageChange . '%',
                'trend' => $currentTotal >= $previousTotal ? 'up' : 'down'
            ]
        ];


return [
    'summary' => [
        'total_returns'    => (int) $total_returns,
        'return_rate'     => $return_rate . "%",
        'approved_returns' => (int) $approvedReturns,
        'rejected_returns' => (int) ($summary->rejected_returns ?? 0),
        'pending_returns'  => (int) ($summary->pending_returns ?? 0),
    ],
    'performance'  => $performance,
    'reasons'      => $reasons,
    'top_products' => $top_product,
];


    }


}

