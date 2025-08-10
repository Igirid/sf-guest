<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\ListingService;
use App\Services\DamageReportService;
use App\Http\Requests\DamageReportRequest;

class DamageReportController extends Controller
{
    public function __construct(private readonly DamageReportService $damageReportService, private ListingService $listingService) {}
    public function report(DamageReportRequest $damageReportRequest)
    {
        $data = $damageReportRequest->validated();
        $report = $this->damageReportService->reportDamage($data);
        return response()->json($report);
    }
    public function damages(Request $request)
    {
        $report = $this->damageReportService->fetchDamages(
            $this->listingService->getListing($request->query('listing_id')),
            $request->query('page', 1),
            $request->query('perPage', 20)
        );
        return response()->json($report);
    }
}
