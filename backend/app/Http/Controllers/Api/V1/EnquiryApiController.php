<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\EnquiryStatus;
use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use App\Models\Property;
use App\Models\User;
use App\Services\EnquiryService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EnquiryApiController extends Controller
{
    public function __construct(private readonly EnquiryService $enquiries)
    {
    }

    public function buyerSubmit(Request $request): JsonResponse
    {
        $data = $request->validate([
            'property_id' => ['required', 'exists:properties,id'],
            'enquiry_type' => ['required', 'in:PURCHASE,RENT,LEASE'],
            'budget' => ['nullable', 'numeric', 'min:0'],
            'interested_area' => ['nullable', 'string', 'max:200'],
            'message' => ['nullable', 'string', 'max:2000'],
            'preferred_contact_time' => ['nullable', 'string', 'max:50'],
            'preferred_contact_date' => ['nullable', 'date'],
        ]);
        $property = Property::publiclyVisible()->findOrFail($data['property_id']);
        $enquiry = $this->enquiries->submit($request->user(), $property, $data);

        return ApiResponse::created([
            'id' => $enquiry->id, 'enquiry_number' => $enquiry->enquiry_number, 'status' => $enquiry->status->value,
        ], 'Enquiry submitted.');
    }

    /** Buyers see only their own enquiry status — no internal CRM remarks or seller info. */
    public function buyerIndex(Request $request): JsonResponse
    {
        $items = Enquiry::where('buyer_id', $request->user()->id)
            ->with('property:id,property_code,title,slug,expected_price')
            ->latest('id')
            ->paginate(ApiResponse::perPage(), ['id', 'enquiry_number', 'property_id', 'enquiry_type', 'budget', 'status', 'created_at']);

        return ApiResponse::success($items);
    }

    public function adminIndex(Request $request): JsonResponse
    {
        $items = Enquiry::visibleTo($request->user())
            ->with(['property:id,property_code,title,expected_price', 'assignee:id,name', 'source:id,name'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->when($request->filled('priority'), fn ($q) => $q->where('priority', $request->input('priority')))
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($s) => $s->where('enquiry_number', 'like', '%'.$request->input('q').'%')->orWhere('buyer_name', 'like', '%'.$request->input('q').'%')->orWhere('buyer_mobile', 'like', '%'.$request->input('q').'%')))
            ->latest('id')->paginate(ApiResponse::perPage());

        return ApiResponse::success($items);
    }

    public function adminShow(Request $request, Enquiry $enquiry): JsonResponse
    {
        abort_unless($enquiry->isVisibleTo($request->user()), 403);
        $enquiry->load([
            'property.location', 'property.images', 'buyer:id,name,mobile,email', 'assignee:id,name',
            'activities.creator:id,name', 'followups.employee:id,name', 'siteVisits.employee:id,name', 'closures.lostReason',
        ]);

        return ApiResponse::success($enquiry);
    }

    public function assign(Request $request, Enquiry $enquiry): JsonResponse
    {
        $data = $request->validate(['employee_id' => ['required', 'exists:users,id'], 'remarks' => ['nullable', 'string', 'max:1000']]);
        $updated = $this->enquiries->assign($enquiry, User::findOrFail($data['employee_id']), $request->user(), $data['remarks'] ?? null);

        return ApiResponse::success($updated, 'Enquiry assigned.');
    }

    public function updateStatus(Request $request, Enquiry $enquiry): JsonResponse
    {
        abort_unless($enquiry->isVisibleTo($request->user()), 403);
        $data = $request->validate(['status' => ['required', 'string'], 'remarks' => ['nullable', 'string', 'max:1000']]);
        $updated = $this->enquiries->updateStatus($enquiry, $request->user(), EnquiryStatus::from($data['status']), $data['remarks'] ?? null);

        return ApiResponse::success($updated, 'Status updated.');
    }

    public function addActivity(Request $request, Enquiry $enquiry): JsonResponse
    {
        abort_unless($enquiry->isVisibleTo($request->user()), 403);
        $data = $request->validate([
            'activity_type' => ['required', 'in:CALL,WHATSAPP,SMS,EMAIL,MEETING,SITE_VISIT,OTHER'],
            'activity_at' => ['nullable', 'date'],
            'contact_person' => ['nullable', 'string', 'max:150'],
            'call_outcome' => ['nullable', 'string', 'max:30'],
            'customer_feedback' => ['nullable', 'string', 'max:3000'],
            'customer_requirements' => ['nullable', 'string', 'max:3000'],
            'discussed_budget' => ['nullable', 'numeric', 'min:0'],
            'internal_remarks' => ['nullable', 'string', 'max:3000'],
            'next_followup_at' => ['nullable', 'date'],
            'next_followup_notes' => ['nullable', 'string', 'max:1000'],
        ]);
        $activity = $this->enquiries->addActivity($enquiry, $request->user(), $data);

        return ApiResponse::created($activity, 'Activity saved.');
    }

    public function timeline(Request $request, Enquiry $enquiry): JsonResponse
    {
        abort_unless($enquiry->isVisibleTo($request->user()), 403);

        return ApiResponse::success($enquiry->activities()->with('creator:id,name')->get());
    }

    public function markWon(Request $request, Enquiry $enquiry): JsonResponse
    {
        abort_unless($enquiry->isVisibleTo($request->user()), 403);
        $data = $request->validate([
            'final_price' => ['required', 'numeric', 'min:0'],
            'booking_amount' => ['nullable', 'numeric', 'min:0'],
            'closure_date' => ['nullable', 'date'],
            'payment_status' => ['nullable', 'in:PENDING,PARTIAL,PAID'],
            'commission_amount' => ['nullable', 'numeric', 'min:0'],
            'remarks' => ['nullable', 'string', 'max:2000'],
        ]);

        return ApiResponse::success($this->enquiries->markWon($enquiry, $request->user(), $data), 'Enquiry marked WON.');
    }

    public function markLost(Request $request, Enquiry $enquiry): JsonResponse
    {
        abort_unless($enquiry->isVisibleTo($request->user()), 403);
        $data = $request->validate([
            'lost_reason_id' => ['required', 'exists:lost_reasons,id'],
            'final_discussion' => ['required', 'string', 'max:2000'],
            'customer_feedback' => ['nullable', 'string', 'max:2000'],
            'competitor_details' => ['nullable', 'string', 'max:1000'],
        ]);

        return ApiResponse::success($this->enquiries->markLost($enquiry, $request->user(), $data), 'Enquiry marked LOST.');
    }
}
