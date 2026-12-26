<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\FollowupStatus;
use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use App\Models\Followup;
use App\Services\FollowupService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FollowupApiController extends Controller
{
    public function __construct(private readonly FollowupService $followups)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $tab = $request->input('tab', 'today');
        $query = Followup::visibleTo($request->user())->with(['enquiry:id,enquiry_number,buyer_name,buyer_mobile,property_id', 'enquiry.property:id,property_code,title', 'employee:id,name', 'type:id,name']);

        match ($tab) {
            'today' => $query->dueToday()->orderBy('scheduled_at'),
            'overdue' => $query->overdue()->orderBy('scheduled_at'),
            'upcoming' => $query->pending()->where('scheduled_at', '>', now(business_tz())->endOfDay()->utc())->orderBy('scheduled_at'),
            'completed' => $query->where('status', FollowupStatus::COMPLETED->value)->latest('completed_at'),
            default => $query->latest('scheduled_at'),
        };

        return ApiResponse::success($query->paginate(ApiResponse::perPage()));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'enquiry_id' => ['required', 'exists:enquiries,id'],
            'scheduled_at' => ['required', 'date'],
            'followup_type_id' => ['nullable', 'exists:followup_types,id'],
            'description' => ['nullable', 'string', 'max:2000'],
            'expected_action' => ['nullable', 'string', 'max:300'],
            'priority' => ['nullable', 'in:LOW,MEDIUM,HIGH,URGENT'],
        ]);
        $enquiry = Enquiry::findOrFail($data['enquiry_id']);
        abort_unless($enquiry->isVisibleTo($request->user()), 403);

        return ApiResponse::created($this->followups->create($enquiry, $request->user(), $data), 'Follow-up scheduled.');
    }

    public function complete(Request $request, Followup $followup): JsonResponse
    {
        $data = $request->validate([
            'completion_remarks' => ['required', 'string', 'max:2000'],
            'next_scheduled_at' => ['nullable', 'date'],
            'next_description' => ['nullable', 'string', 'max:1000'],
        ]);
        $next = ! empty($data['next_scheduled_at']) ? ['scheduled_at' => $data['next_scheduled_at'], 'description' => $data['next_description'] ?? null] : null;

        return ApiResponse::success($this->followups->complete($followup, $request->user(), $data['completion_remarks'], $next), 'Follow-up completed.');
    }

    public function reschedule(Request $request, Followup $followup): JsonResponse
    {
        $data = $request->validate(['scheduled_at' => ['required', 'date'], 'reason' => ['nullable', 'string', 'max:1000']]);

        return ApiResponse::success($this->followups->reschedule($followup, $request->user(), $data['scheduled_at'], $data['reason'] ?? null), 'Follow-up rescheduled.');
    }

    public function cancel(Request $request, Followup $followup): JsonResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);

        return ApiResponse::success($this->followups->cancel($followup, $request->user(), $data['reason']), 'Follow-up cancelled.');
    }
}
