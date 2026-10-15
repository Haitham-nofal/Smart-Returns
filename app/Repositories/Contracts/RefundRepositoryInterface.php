<?php

namespace App\Repositories\Contracts;

use App\Models\Refund;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

interface RefundRepositoryInterface
{
    /**
     * Get paginated refunds with optional filters (sellerId is optional for single-tenant / global view).
     *
     * @param int|null $sellerId
     * @param array $filters
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getPaginatedForSeller(?int $sellerId = null, array $filters = [], int $perPage = 15): LengthAwarePaginator;

    /**
     * Get counts for each status tab (all, pending, completed, failed, escalated).
     *
     * @param int|null $sellerId
     * @return array<string, int>
     */
    public function getStatusCounts(?int $sellerId = null): array;

    /**
     * Find a refund by ID (sellerId optional).
     *
     * @param int $id
     * @param int|null $sellerId
     * @return Refund|null
     */
    public function findById(int $id, ?int $sellerId = null): ?Refund;

    /**
     * Find a refund by idempotency key.
     *
     * @param string $key
     * @return Refund|null
     */
    public function findByIdempotencyKey(string $key): ?Refund;

    /**
     * Create a new refund record.
     *
     * @param array $attributes
     * @return Refund
     */
    public function create(array $attributes): Refund;

    /**
     * Update an existing refund record.
     *
     * @param Refund $refund
     * @param array $attributes
     * @return bool
     */
    public function update(Refund $refund, array $attributes): bool;

    /**
     * Get query builder for exporting refunds matching the provided filters.
     *
     * @param int|null $sellerId
     * @param array $filters
     * @return Builder
     */
    public function getExportQuery(?int $sellerId = null, array $filters = []): Builder;
}
