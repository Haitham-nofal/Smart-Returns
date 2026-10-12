<?php


namespace App\Services;

use App\Models\ReturnItem;
use App\Models\ReturnRequest;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;

class OverviewService
{
    public function getOverview(int $sellerId, ?string $datefrom, ?string $dateto): array
    {

        $datefrom = $datefrom ?? now()->subDays(30)->toDateString();
        $dateto = $dateto ?? now()->toDateString();

        $query = ReturnRequest::where('seller_id', $sellerId)
            ->whereBetween('created_at', [$datefrom, $dateto]);


        $totalOrders = (clone $query)->distinct('order_id')->count('order_id');

        // 1. Return Summary
        $summary = (clone $query)
            ->selectRaw("
                COUNT(*) as total_returns,
                COUNT(CASE WHEN status IN ('approved', 'refunded', 'received') THEN 1 END) as approved_returns,
                COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_returns,
                COUNT(CASE WHEN status = 'rejected' THEN 1 END) as rejected_returns
            ")->first();

        $totalReturns = (int) ($summary->total_returns ?? 0);
        $approvedReturns = (int) ($summary->approved_returns ?? 0);


        $returnRate = $totalOrders > 0
            ? round(($totalReturns / $totalOrders) * 100, 2)
            : 0;

        // 2. Return Reasons
        $reasons = (clone $query)
            ->select("reason_code as reason", DB::raw('COUNT(*) as count'))
            ->groupBy("reason_code")
            ->get()
            ->map(function ($item) use ($totalReturns) {
                $item->count = (int) $item->count;
                $item->percentage = $totalReturns > 0
                    ? round(($item->count / $totalReturns) * 100, 2)
                    : 0;
                return $item;
            });

        // 3. Top Products Returns مع Trend متصل لكل الأيام
        $topProduct = ReturnItem::query()
            ->join('return_requests', 'return_items.return_id', '=', 'return_requests.id')
            ->where('return_requests.seller_id', $sellerId)
            ->whereBetween('return_requests.created_at', [$datefrom, $dateto])
            ->select(
                'return_items.product_id',
                'return_items.product_name',
                'return_items.product_image_url as product_image',
                DB::raw('SUM(return_items.quantity) as total_quantity_returned'),
                DB::raw('COUNT(return_items.id) as number_of_returns')
            )
            ->groupBy('return_items.product_id', 'return_items.product_image_url', 'return_items.product_name')
            ->orderByDesc('number_of_returns')
            ->limit(5)
            ->get()
            ->values()
            ->map(function ($item, $index) use ($sellerId, $datefrom, $dateto, $totalOrders) {
                $numberOfReturns = (int) $item->number_of_returns;

                $item->rank = $index + 1;
                $item->total_quantity_returned = (int) $item->total_quantity_returned;
                $item->number_of_returns = $numberOfReturns;


                $item->return_rate = $totalOrders > 0 ? round(($numberOfReturns / $totalOrders) * 100, 2) : 0;

                // جلب بيانات المنتج اليومية في الفترة المحددة
                $rawTrend = ReturnItem::query()
                    ->join('return_requests', 'return_items.return_id', '=', 'return_requests.id')
                    ->where('return_requests.seller_id', $sellerId)
                    ->where('return_items.product_id', $item->product_id)
                    ->whereBetween('return_requests.created_at', [$datefrom, $dateto])
                    ->select(
                        DB::raw('DATE(return_requests.created_at) as date'),
                        DB::raw('COUNT(return_items.id) as total')
                    )
                    ->groupBy('date')
                    ->pluck('total', 'date')
                    ->toArray();


                $period = CarbonPeriod::create($datefrom, $dateto);
                $trendValues = [];
                foreach ($period as $date) {
                    $dateStr = $date->toDateString();
                    $trendValues[] = isset($rawTrend[$dateStr]) ? (int) $rawTrend[$dateStr] : 0;
                }

                $item->trend = $trendValues;

                return $item;
            });

        // 4. Performance Chart (ملء الفترات الزمنية بـ 0 لضمان دقة الـ Curve)
        $rawChartData = (clone $query)
            ->select(
                DB::raw('DATE(created_at) as date'),
                DB::raw('COUNT(*) as total')
            )
            ->groupBy('date')
            ->pluck('total', 'date')
            ->toArray();

        $chartPeriod = CarbonPeriod::create($datefrom, $dateto);
        $performanceChart = [];
        foreach ($chartPeriod as $date) {
            $dateStr = $date->toDateString();
            $performanceChart[] = [
                'date'  => $dateStr,
                'total' => isset($rawChartData[$dateStr]) ? (int) $rawChartData[$dateStr] : 0
            ];
        }

        // مقارنة الفترة السابقة للـ Percentage Change
        $start = Carbon::parse($datefrom);
        $end = Carbon::parse($dateto);
        $daysDiff = $start->diffInDays($end);

        $prevStart = (clone $start)->subDays($daysDiff + 1)->toDateString();
        $prevEnd = (clone $start)->subDay()->toDateString();

        $previousTotal = ReturnRequest::where('seller_id', $sellerId)
            ->whereBetween('created_at', [$prevStart, $prevEnd])
            ->count();

        $diff = $totalReturns - $previousTotal;
        $percentageChange = $previousTotal > 0
            ? round(($diff / $previousTotal) * 100, 2)
            : ($totalReturns > 0 ? 100.0 : 0.0);


        $trendStatus = 'flat';
        if ($totalReturns > $previousTotal) {
            $trendStatus = 'up';
        } elseif ($totalReturns < $previousTotal) {
            $trendStatus = 'down';
        } else {
            $trendStatus = $totalReturns > 0 ? 'up' : 'neutral';
        }

        $performance = [
            'time_period' => [
                'from' => $datefrom,
                'to'   => $dateto,
            ],
            'chart_data' => $performanceChart,
            'comparison' => [
                'previous_period_total' => (int) $previousTotal,
                'percentage_change'     => (float) $percentageChange,
                'trend'                 => $trendStatus
            ]
        ];

        return [
            'summary' => [
                'total_returns'    => $totalReturns,
                'return_rate'      => (float) $returnRate,
                'approved_returns' => $approvedReturns,
                'rejected_returns' => (int) ($summary->rejected_returns ?? 0),
                'pending_returns'  => (int) ($summary->pending_returns ?? 0),
            ],
            'performance'  => $performance,
            'reasons'      => $reasons,
            'top_products' => $topProduct,
        ];
    }
}
