<?php

namespace App\Repositories\Eloquent;

use App\Models\Refund;
use App\Repositories\Contracts\RefundRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class RefundRepository implements RefundRepositoryInterface
{
    /**
     * Get paginated refunds matching all UI filters.
     */
    public function getPaginatedForSeller(?int $sellerId = null, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $perPage = max(1, min($perPage, 100));

        return $this->buildFilteredQuery($sellerId, $filters)
            ->latest('id')
            ->paginate($perPage);
    }

    /**
     * Get query builder for exporting refunds matching the provided filters.
     */
    public function getExportQuery(?int $sellerId = null, array $filters = []): Builder
    {
        return $this->buildFilteredQuery($sellerId, $filters)->latest('id');
    }

    /**
     * Shared query builder for both listing and exporting.
     * When $sellerId is null, returns all refunds across the system.
     */
    protected function buildFilteredQuery(?int $sellerId, array $filters): Builder
    {
        $query = Refund::query()
            ->with([
                'returnRequest:id,seller_id,order_id,order_date,buyer_id,rma_no,reason_code,reason_text,created_at',
                'returnRequest.customer:id,name,email,phone,avatar_url',
            ]);

        // Filter by seller only if specified (returns all data if null)
        if ($sellerId !== null) {
            $query->where('seller_id', $sellerId);
        }

        // Filter by Status Tab (supports 'rejected' alias for 'failed')
        if (!empty($filters['status']) && $filters['status'] !== 'all') {
            $status = $filters['status'] === 'rejected' ? Refund::STATUS_FAILED : $filters['status'];
            $query->where('status', $status);
        }

        // Filter by Refund Reason
        if (!empty($filters['reason']) && $filters['reason'] !== 'all') {
            $query->where('reason', $filters['reason']);
        }

        // Filter by Date Range
        if (!empty($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }
        if (!empty($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        // Search
        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            $cleanOrderId = preg_replace('/^#?ORD[-_]?/i', '', $search);

            $query->where(function ($q) use ($search, $cleanOrderId) {
                // Search by Order ID (supports formatted '#ORD...' or raw digits)
                if ($cleanOrderId !== '' && is_numeric($cleanOrderId)) {
                    $q->where('order_id', $cleanOrderId)
                      ->orWhere('id', (int) $cleanOrderId);
                } elseif (is_numeric($search)) {
                    $q->where('order_id', $search)
                      ->orWhere('id', (int) $search);
                } else {
                    $q->where('order_id', 'like', "%{$cleanOrderId}%");
                }

                // Search by Customer Name
                $q->orWhereHas('returnRequest.customer', function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%");
                });

                // Search by RMA Number or return reason
                $q->orWhereHas('returnRequest', function ($sub) use ($search) {
                    $sub->where('rma_no', 'like', "%{$search}%")
                        ->orWhere('reason_code', 'like', "%{$search}%")
                        ->orWhere('reason_text', 'like', "%{$search}%");
                });

                // Search by Refund Reason
                $q->orWhere('reason', 'like', "%{$search}%");
            });
        }

        // Filter by payment method
        if (!empty($filters['method'])) {
            $query->where('method', $filters['method']);
        }

        return $query;
    }

    /**
     * Get KPI Summary & Status Counts across all data or specific seller.
     */
    public function getStatusCounts(?int $sellerId = null): array
    {
        $query = Refund::query();

        if ($sellerId !== null) {
            $query->where('seller_id', $sellerId);
        }

        $sub30 = now()->subDays(30);
        $sub60 = now()->subDays(60);

        $counts = $query
            ->selectRaw("
                COUNT(*) as all_count,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_count,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_count,
                SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed_count,
                SUM(CASE WHEN status = 'escalated' THEN 1 ELSE 0 END) as escalated_count,
                COALESCE(SUM(CASE WHEN status = 'completed' THEN refund_amount ELSE 0 END), 0) as total_refunded_amount,
                SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END) as current_30d_count,
                SUM(CASE WHEN created_at >= ? AND created_at < ? THEN 1 ELSE 0 END) as prev_30d_count,
                COALESCE(SUM(CASE WHEN status = 'completed' AND created_at >= ? THEN refund_amount ELSE 0 END), 0) as current_30d_amount,
                COALESCE(SUM(CASE WHEN status = 'completed' AND created_at >= ? AND created_at < ? THEN refund_amount ELSE 0 END), 0) as prev_30d_amount
            ", [
                $sub30,
                $sub60, $sub30,
                $sub30,
                $sub60, $sub30,
            ])
            ->first();

        $total     = (int) ($counts->all_count ?? 0);
        $completed = (int) ($counts->completed_count ?? 0);
        $pending   = (int) ($counts->pending_count ?? 0);
        $failed    = (int) ($counts->failed_count ?? 0);
        $amount    = (float) ($counts->total_refunded_amount ?? 0);

        return [
            'all'                   => $total,
            'completed'             => $completed,
            'pending'               => $pending,
            'rejected'              => $failed,
            'failed'                => $failed,
            'escalated'             => (int) ($counts->escalated_count ?? 0),
            'total_refunded_amount' => $amount,
            'current_30d_count'     => (int) ($counts->current_30d_count ?? 0),
            'prev_30d_count'        => (int) ($counts->prev_30d_count ?? 0),
            'current_30d_amount'    => (float) ($counts->current_30d_amount ?? 0),
            'prev_30d_amount'       => (float) ($counts->prev_30d_amount ?? 0),
        ];
    }

    /**
     * Find a refund by ID (sellerId is optional).
     */
    public function findById(int $id, ?int $sellerId = null): ?Refund
    {
        $query = Refund::query()
            ->where('id', $id)
            ->with(['returnRequest.items', 'returnRequest.customer', 'statusEvents']);

        if ($sellerId !== null) {
            $query->where('seller_id', $sellerId);
        }

        return $query->first();
    }

    /**
     * Find a refund by idempotency key.
     */
    public function findByIdempotencyKey(string $key): ?Refund
    {
        return Refund::where('idempotency_key', $key)->first();
    }

    /**
     * Create a new refund record.
     */
    public function create(array $attributes): Refund
    {
        return Refund::create($attributes);
    }

    /**
     * Update an existing refund record.
     */
    public function update(Refund $refund, array $attributes): bool
    {
        return $refund->update($attributes);
    }
}
