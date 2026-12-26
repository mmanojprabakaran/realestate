<?php

namespace App\Http\Controllers\Admin;

use App\Enums\FollowupStatus;
use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use App\Models\Followup;
use App\Models\FollowupType;
use App\Services\FollowupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FollowupController extends Controller
{
    public function __construct(private readonly FollowupService $followups)
    {
    }

    public function index(Request $request): View
    {
        $tab = $request->input('tab', 'today');
        $query = Followup::visibleTo($request->user())->with(['enquiry.property:id,property_code,title', 'employee:id,name', 'type:id,name']);

        match ($tab) {
            'today' => $query->dueToday()->orderBy('scheduled_at'),
            'overdue' => $query->overdue()->orderBy('scheduled_at'),
            'upcoming' => $query->pending()->where('scheduled_at', '>', now(business_tz())->endOfDay()->utc())->orderBy('scheduled_at'),
            'completed' => $query->where('status', FollowupStatus::COMPLETED->value)->latest('completed_at'),
            default => $query->latest('scheduled_at'),
        };

        $base = Followup::visibleTo($request->user());
        $counts = [
            'today' => (clone $base)->dueToday()->count(),
            'overdue' => (clone $base)->overdue()->count(),
            'upcoming' => (clone $base)->pending()->where('scheduled_at', '>', now(business_tz())->endOfDay()->utc())->count(),
            'completed' => (clone $base)->where('status', FollowupStatus::COMPLETED->value)->count(),
        ];

        return view('admin.followups.index', [
            'tab' => $tab,
            'counts' => $counts,
            'followups' => $query->paginate(20)->withQueryString(),
            'types' => FollowupType::active()->ordered()->get(),
        ]);
    }

    public function store(Request $request, Enquiry $enquiry): RedirectResponse
    {
        abort_unless($enquiry->isVisibleTo($request->user()), 403);
        $data = $request->validate([
            'scheduled_at' => ['required', 'date'],
            'followup_type_id' => ['nullable', 'exists:followup_types,id'],
            'description' => ['nullable', 'string', 'max:2000'],
            'expected_action' => ['nullable', 'string', 'max:300'],
            'priority' => ['nullable', 'in:LOW,MEDIUM,HIGH,URGENT'],
        ]);
        $this->followups->create($enquiry, $request->user(), $data);

        return back()->with('success', 'Follow-up scheduled.');
    }

    public function complete(Request $request, Followup $followup): RedirectResponse
    {
        $data = $request->validate([
            'completion_remarks' => ['required', 'string', 'max:2000'],
            'next_scheduled_at' => ['nullable', 'date'],
            'next_description' => ['nullable', 'string', 'max:1000'],
        ]);
        $next = ! empty($data['next_scheduled_at'])
            ? ['scheduled_at' => $data['next_scheduled_at'], 'description' => $data['next_description'] ?? null]
            : null;
        $this->followups->complete($followup, $request->user(), $data['completion_remarks'], $next);

        return back()->with('success', 'Follow-up completed.');
    }

    public function reschedule(Request $request, Followup $followup): RedirectResponse
    {
        $data = $request->validate(['scheduled_at' => ['required', 'date'], 'reason' => ['nullable', 'string', 'max:1000']]);
        $this->followups->reschedule($followup, $request->user(), $data['scheduled_at'], $data['reason'] ?? null);

        return back()->with('success', 'Follow-up rescheduled (previous record preserved).');
    }

    public function cancel(Request $request, Followup $followup): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);
        $this->followups->cancel($followup, $request->user(), $data['reason']);

        return back()->with('success', 'Follow-up cancelled.');
    }
}
