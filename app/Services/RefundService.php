<?php

namespace App\Services;

use App\Models\Refund;
use App\Repositories\Contracts\RefundRepositoryInterface;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RefundService
{
    public function __construct(
        protected RefundRepositoryInterface $refundRepository
    ) {}

    /**
     * Get paginated refunds and tab counts (sellerId is optional, null returns all).
     */
    public function listRefunds(?int $sellerId = null, array $filters = [], int $perPage = 15): array
    {
        $refunds   = $this->refundRepository->getPaginatedForSeller($sellerId, $filters, $perPage);
        $rawCounts = $this->refundRepository->getStatusCounts($sellerId);
        $counts    = $this->calculateSummaryMetrics($rawCounts);

        return [
            'refunds' => $refunds,
            'counts'  => $counts,
        ];
    }

    /**
     * Calculate domain metrics, percentages, and growth comparisons.
     */
    protected function calculateSummaryMetrics(array $raw): array
    {
        $total     = (int) (is_array($raw['all'] ?? null) ? ($raw['all']['value'] ?? 0) : ($raw['all'] ?? 0));
        $completed = (int) (is_array($raw['completed'] ?? null) ? ($raw['completed']['value'] ?? 0) : ($raw['completed'] ?? 0));
        $pending   = (int) (is_array($raw['pending'] ?? null) ? ($raw['pending']['value'] ?? 0) : ($raw['pending'] ?? 0));
        $failed    = (int) (is_array($raw['failed'] ?? null) ? ($raw['failed']['value'] ?? 0) : ($raw['failed'] ?? 0));

        // Business Logic: Percentage of total
        $completedPct = $total > 0 ? round(($completed / $total) * 100, 1) : 0.0;
        $pendingPct   = $total > 0 ? round(($pending / $total) * 100, 1) : 0.0;
        $rejectedPct  = $total > 0 ? round(($failed / $total) * 100, 1) : 0.0;

        $prevCount    = (int) ($raw['prev_30d_count'] ?? 0);
        $currentCount = (int) ($raw['current_30d_count'] ?? 0);
        $prevAmount   = (float) ($raw['prev_30d_amount'] ?? 0);
        $currAmount   = (float) ($raw['current_30d_amount'] ?? 0);

        // Business Logic: 30 days comparisons
        $totalGrowth = $prevCount > 0
            ? round((($currentCount - $prevCount) / $prevCount) * 100, 1)
            : 0.0;

        $amountGrowth = $prevAmount > 0
            ? round((($currAmount - $prevAmount) / $prevAmount) * 100, 1)
            : 0.0;

        $totalGrowthSign  = $totalGrowth > 0 ? "+{$totalGrowth}%" : ($totalGrowth < 0 ? "{$totalGrowth}%" : "0%");
        $amountGrowthSign = $amountGrowth > 0 ? "+{$amountGrowth}%" : ($amountGrowth < 0 ? "{$amountGrowth}%" : "0%");

        $totalAmount = (float) ($raw['total_refunded_amount'] ?? 0);

        return array_merge($raw, [
            'total_refund' => [
                'value'      => $total,
                'percentage' => $totalGrowthSign,
            ],
            'refunded_amount' => [
                'value'      => $totalAmount,
                'percentage' => $amountGrowthSign,
            ],
            'completed' => [
                'value'      => $completed,
                'percentage' => "{$completedPct}%",
            ],
            'pending' => [
                'value'      => $pending,
                'percentage' => "{$pendingPct}%",
            ],
            'rejected' => [
                'value'      => $failed,
                'percentage' => "{$rejectedPct}%",
            ],
            'completed_percentage' => $completedPct,
            'pending_percentage'   => $pendingPct,
            'rejected_percentage'  => $rejectedPct,
            'total_count_growth'   => $totalGrowth,
            'total_amount_growth'  => $amountGrowth,
        ]);
    }

    /**
     * Get single refund details.
     */
    public function getRefund(int $id, ?int $sellerId = null): Refund
    {
        $refund = $this->refundRepository->findById($id, $sellerId);

        if (!$refund) {
            throw new ModelNotFoundException("Refund #{$id} not found.");
        }

        return $refund;
    }

    /**
     * Export refunds to CSV using streaming (sellerId is optional, null exports all).
     */
    public function exportRefundsToCsv(?int $sellerId = null, array $filters = []): StreamedResponse
    {
        $fileName = 'refunds_export_' . now()->format('Y-m-d_His') . '.csv';

        return response()->streamDownload(function () use ($sellerId, $filters) {
            $handle = fopen('php://output', 'w');

            // UTF-8 BOM for Microsoft Excel
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));

            // CSV Header Row
            fputcsv($handle, [
                'Order ID',
                'Order Date',
                'Customer',
                'Refund Reason',
                'Refund Amount',
                'Status',
                'Payment Method',
                'Refund Date',
            ]);

            // Stream query in chunks of 500
            $this->refundRepository->getExportQuery($sellerId, $filters)
                ->chunk(500, function ($refunds) use ($handle) {
                    foreach ($refunds as $refund) {
                        $return = $refund->returnRequest;

                        $orderDate = $return?->order_date 
                            ? $return->order_date->format('Y-m-d') 
                            : 'N/A';

                        $refundDate = $refund->refunded_at 
                            ? $refund->refunded_at->format('Y-m-d') 
                            : $refund->created_at->format('Y-m-d');

                        $customerName = $return?->customer?->name 
                            ?? ($return?->buyer_id ? 'Customer #' . $return->buyer_id : 'N/A');

                        $reason = $refund->reason 
                            ?? ($return?->reason_text ?: ($return?->reason_code ? ucwords(str_replace('_', ' ', $return->reason_code)) : 'Standard Return'));

                        fputcsv($handle, [
                            '#ORD' . $refund->order_id,
                            $orderDate,
                            $customerName,
                            $reason,
                            $refund->refund_amount,
                            ucfirst($refund->status === 'failed' ? 'Rejected' : $refund->status),
                            $refund->method,
                            $refundDate,
                        ]);
                    }
                });

            fclose($handle);
        }, $fileName, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ]);
    }
}
