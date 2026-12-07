<?php

namespace App\Http\Controllers;

use App\Http\Requests\Owner\OwnerAnalyticsRequest;
use App\Repositories\OwnerProductRequestRepository;
use App\Services\OwnerAnalyticsService;
use App\Services\OwnerAttentionService;
use App\Services\SystemHealthService;
use Illuminate\Contracts\View\View;

class SystemOwnerDashboardController extends Controller
{
    public function __construct(
        private OwnerAnalyticsService $analyticsService,
        private OwnerProductRequestRepository $productRequestRepository,
        private OwnerAttentionService $attentionService,
        private SystemHealthService $systemHealthService,
    ) {}

    public function __invoke(OwnerAnalyticsRequest $request): View
    {
        $filters = $request->filters();
        $analytics = $this->analyticsService->dashboard($filters);

        return view('owner.dashboard', [
            'analytics' => $analytics,
            'filters' => $filters,
            'requestStatistics' => $this->productRequestRepository->statistics(),
            'attentionItems' => $this->attentionService->items(),
            'healthStatus' => $this->systemHealthService->lastKnownStatus(),
        ]);
    }
}
