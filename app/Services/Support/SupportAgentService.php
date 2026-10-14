<?php

namespace App\Services\Support;

use App\Models\SupportAgent;
use Illuminate\Database\Eloquent\Collection;

class SupportAgentService
{
    /**
     * Get active support agents.
     */
    public function getActiveAgents(): Collection
    {
        return SupportAgent::query()
            ->where('status', 'active')
            ->orderBy('name')
            ->get([
                'id',
                'name',
                'email',
                'avatar_url',
            ]);
    }
}