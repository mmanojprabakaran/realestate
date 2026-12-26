<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EnquiryStatus;
use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use App\Models\EnquirySource;
use App\Models\EnquiryStatusMaster;
use App\Models\FollowupType;
use App\Models\LostReason;
use App\Models\MasterOption;
use App\Models\Property;
use App\Models\User;
use App\Services\EnquiryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EnquiryController extends Controller
{
    public function __construct(private readonly EnquiryService $enquiries)
    {
    }

    public function index(Request $request): View
    {
        $query = Enquiry::visibleTo($request->user())
            ->with(['property:id,property_code,title', 'assignee:id,name', 'source:id,name'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->when($request->filled('priority'), fn ($q) => $q->where('priority', $request->input('priority')))
            ->when($request->filled('assigned_to'), fn ($q) => $q->where('assigned_to', $request->integer('assigned_to')))
            ->when($request->boolean('unassigned'), fn ($q) => $q->whereNull('assigned_to'))
            ->when($request->boolean('no_followup'), fn ($q) => $q->whereNull('next_followup_at')->whereNotIn('status', ['WON', 'LOST']))
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($sub) => $sub
                ->where('enquiry_number', 'like', '%'.$request->input('q').'%')
                ->orWhere('buyer_name', 'like', '%'.$request->input('q').'%')
                ->orWhere('buyer_mobile', 'like', '%'.$request->input('q').'%')));

        return view('admin.enquiries.index', [
            'enquiries' => $query->latest('id')->paginate(20)->withQueryString(),
            'statuses' => EnquiryStatusMaster::active()->ordered()->get(),
            'priorities' => MasterOption::optionsFor('priority'),
            'employees' => User::staff()->active()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function show(Request $request, Enquiry $enquiry): View
    {
        abort_unless($enquiry->isVisibleTo($request->user()), 403);
        $enquiry->load([
            'property.location', 'buyer.buyerProfile', 'assignee', 'source',
            'assignments.employee', 'assignments.assigner',
            'activities.creator', 'followups.employee', 'followups.type',
            'siteVisits.employee', 'siteVisits.property', 'closures.lostReason', 'closures.closer',
        ]);

        return view('admin.enquiries.show', [
            'enquiry' => $enquiry,
            'statuses' => EnquiryStatusMaster::active()->ordered()->get(),
            'employees' => User::staff()->active()->orderBy('name')->get(['id', 'name']),
            'followupTypes' => FollowupType::active()->ordered()->get(),
            'lostReasons' => LostReason::active()->ordered()->get(),
            'paymentStatuses' => MasterOption::optionsFor('payment_status'),
        ]);
    }

    public function assign(Request $request, Enquiry $enquiry): RedirectResponse
    {
        $data = $request->validate(['employee_id' => ['required', 'exists:users,id'], 'remarks' => ['nullable', 'string', 'max:1000']]);
        $this->enquiries->assign($enquiry, User::findOrFail($data['employee_id']), $request->user(), $data['remarks'] ?? null);

        return back()->with('success', 'Enquiry assigned.');
    }

    public function updateStatus(Request $request, Enquiry $enquiry): RedirectResponse
    {
        abort_unless($enquiry->isVisibleTo($request->user()), 403);
        $data = $request->validate(['status' => ['required', 'string'], 'remarks' => ['nullable', 'string', 'max:1000']]);
        $this->enquiries->updateStatus($enquiry, $request->user(), EnquiryStatus::from($data['status']), $data['remarks'] ?? null);

        return back()->with('success', 'Enquiry status updated.');
    }

    public function addActivity(Request $request, Enquiry $enquiry): RedirectResponse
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
        $this->enquiries->addActivity($enquiry, $request->user(), $data);

        return back()->with('success', 'CRM activity recorded.');
    }

    public function markWon(Request $request, Enquiry $enquiry): RedirectResponse
    {
        abort_unless($enquiry->isVisibleTo($request->user()), 403);
        $data = $request->validate([
            'final_price' => ['required', 'numeric', 'min:0'],
            'booking_amount' => ['nullable', 'numeric', 'min:0'],
            'booking_date' => ['nullable', 'date'],
            'closure_date' => ['required', 'date'],
            'payment_status' => ['required', 'in:PENDING,PARTIAL,PAID'],
            'commission_amount' => ['nullable', 'numeric', 'min:0'],
            'negotiation_details' => ['nullable', 'string', 'max:2000'],
            'remarks' => ['nullable', 'string', 'max:2000'],
        ]);
        $this->enquiries->markWon($enquiry, $request->user(), $data);

        return back()->with('success', "Enquiry {$enquiry->enquiry_number} marked WON and deal recorded.");
    }

    public function markLost(Request $request, Enquiry $enquiry): RedirectResponse
    {
        abort_unless($enquiry->isVisibleTo($request->user()), 403);
        $data = $request->validate([
            'lost_reason_id' => ['required', 'exists:lost_reasons,id'],
            'competitor_details' => ['nullable', 'string', 'max:1000'],
            'customer_feedback' => ['nullable', 'string', 'max:2000'],
            'final_discussion' => ['required', 'string', 'max:2000'],
            'closure_date' => ['required', 'date'],
        ]);
        $this->enquiries->markLost($enquiry, $request->user(), $data);

        return back()->with('success', "Enquiry {$enquiry->enquiry_number} marked LOST.");
    }

    public function reopen(Request $request, Enquiry $enquiry): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);
        $this->enquiries->reopen($enquiry, $request->user(), $data['reason']);

        return back()->with('success', "Enquiry {$enquiry->enquiry_number} reopened.");
    }
}
