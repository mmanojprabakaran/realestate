<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use App\Models\SiteVisit;
use App\Services\SiteVisitService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SiteVisitController extends Controller
{
    public function __construct(private readonly SiteVisitService $visits)
    {
    }

    public function index(Request $request): View
    {
        $visits = SiteVisit::visibleTo($request->user())
            ->with(['enquiry:id,enquiry_number,buyer_name,buyer_mobile', 'property:id,property_code,title', 'employee:id,name'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->orderBy('scheduled_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.site-visits.index', compact('visits'));
    }

    public function store(Request $request, Enquiry $enquiry): RedirectResponse
    {
        abort_unless($enquiry->isVisibleTo($request->user()), 403);
        $data = $request->validate([
            'scheduled_at' => ['required', 'date'],
            'meeting_location' => ['nullable', 'string', 'max:300'],
            'employee_remarks' => ['nullable', 'string', 'max:2000'],
        ]);
        $this->visits->schedule($enquiry, $request->user(), $data);

        return back()->with('success', 'Site visit scheduled.');
    }

    public function complete(Request $request, SiteVisit $siteVisit): RedirectResponse
    {
        $data = $request->validate([
            'customer_feedback' => ['nullable', 'string', 'max:2000'],
            'employee_remarks' => ['required', 'string', 'max:2000'],
            'next_action' => ['nullable', 'string', 'max:300'],
        ]);
        $this->visits->complete($siteVisit, $request->user(), $data);

        return back()->with('success', 'Site visit marked completed.');
    }

    public function cancel(Request $request, SiteVisit $siteVisit): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);
        $this->visits->cancel($siteVisit, $request->user(), $data['reason']);

        return back()->with('success', 'Site visit cancelled.');
    }
}
