<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use App\Models\SiteVisit;
use App\Services\SiteVisitService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SiteVisitApiController extends Controller
{
    public function __construct(private readonly SiteVisitService $visits)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $items = SiteVisit::visibleTo($request->user())
            ->with(['enquiry:id,enquiry_number,buyer_name,buyer_mobile', 'property:id,property_code,title', 'employee:id,name'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->orderBy('scheduled_at')->paginate(ApiResponse::perPage());

        return ApiResponse::success($items);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'enquiry_id' => ['required', 'exists:enquiries,id'],
            'scheduled_at' => ['required', 'date'],
            'meeting_location' => ['nullable', 'string', 'max:300'],
            'employee_remarks' => ['nullable', 'string', 'max:2000'],
        ]);
        $enquiry = Enquiry::findOrFail($data['enquiry_id']);
        abort_unless($enquiry->isVisibleTo($request->user()), 403);

        return ApiResponse::created($this->visits->schedule($enquiry, $request->user(), $data), 'Site visit scheduled.');
    }

    public function complete(Request $request, SiteVisit $siteVisit): JsonResponse
    {
        $data = $request->validate(['customer_feedback' => ['nullable', 'string', 'max:2000'], 'employee_remarks' => ['required', 'string', 'max:2000'], 'next_action' => ['nullable', 'string', 'max:300']]);

        return ApiResponse::success($this->visits->complete($siteVisit, $request->user(), $data), 'Site visit completed.');
    }

    public function cancel(Request $request, SiteVisit $siteVisit): JsonResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);

        return ApiResponse::success($this->visits->cancel($siteVisit, $request->user(), $data['reason']), 'Site visit cancelled.');
    }
}
