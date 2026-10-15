<?php

namespace App\Services;

use App\Models\ExchangeRequest;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Pagination\LengthAwarePaginator;

class ExchangeService
{
    /**
     * Retrieve a collection or paginated list of exchange requests.
     * Filtered optionally by tab status: 'all', 'completed', 'pending', 'rejected'.
     *
     * @param string|null $status Tab status
     * @param int|null $perPage Optional items per page
     * @return Collection<int, ExchangeRequest>|LengthAwarePaginator
     */
    public function listExchanges(?string $status = null, ?int $perPage = null): Collection|LengthAwarePaginator
    {
        $query = ExchangeRequest::query()
            ->with('customer')
            ->latest('id');

        if ($status && strtolower($status) !== 'all') {
            $query->where('status', strtolower($status));
        }

        return $perPage ? $query->paginate($perPage) : $query->get();
    }

    /**
     * Retrieve a single exchange request by ID with its customer relationship.
     *
     * @param int $id
     * @return ExchangeRequest
     *
     * @throws ModelNotFoundException
     */
    public function getExchange(int $id): ExchangeRequest
    {
        return ExchangeRequest::with('customer')->findOrFail($id);
    }
}
