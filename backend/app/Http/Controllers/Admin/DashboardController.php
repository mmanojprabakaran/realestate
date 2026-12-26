<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EnquiryStatus;
use App\Enums\PropertyStatus;
use App\Enums\PublicationStatus;
use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\Enquiry;
use App\Models\Followup;
use App\Models\Property;
use App\Models\PropertyCategory;
use App\Models\SiteVisit;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $range = $request->input('range', 'this_month');
        [$from, $to] = $this->dateRange($range, $request->input('from'), $request->input('to'));

        $propQuery = Property::query()->when($from, fn ($q) => $q->whereBetween('created_at', [$from, $to]));
        $enqQuery = Enquiry::visibleTo($request->user())->when($from, fn ($q) => $q->whereBetween('created_at', [$from, $to]));

        $stats = [
            'properties_total' => (clone $propQuery)->count(),
            'properties_pending' => Property::where('status', PropertyStatus::PENDING_APPROVAL->value)->count(),
            'properties_approved' => (clone $propQuery)->where('status', PropertyStatus::APPROVED->value)->count(),
            'properties_published' => Property::where('publication_status', PublicationStatus::PUBLISHED->value)->count(),
            'properties_rejected' => (clone $propQuery)->where('status', PropertyStatus::REJECTED->value)->count(),
            'properties_sold' => (clone $propQuery)->where('availability_status', 'SOLD')->count(),
            'enquiries_total' => (clone $enqQuery)->count(),
            'enquiries_new' => (clone $enqQuery)->where('status', EnquiryStatus::NEW->value)->count(),
            'enquiries_assigned' => (clone $enqQuery)->whereNotNull('assigned_to')->count(),
            'enquiries_won' => (clone $enqQuery)->where('status', EnquiryStatus::WON->value)->count(),
            'enquiries_lost' => (clone $enqQuery)->where('status', EnquiryStatus::LOST->value)->count(),
            'enquiries_no_followup' => Enquiry::visibleTo($request->user())->whereNull('next_followup_at')->whereNotIn('status', ['WON', 'LOST'])->count(),
            'followups_today' => Followup::visibleTo($request->user())->dueToday()->count(),
            'followups_overdue' => Followup::visibleTo($request->user())->overdue()->count(),
            'site_visits_scheduled' => SiteVisit::visibleTo($request->user())->where('status', 'SCHEDULED')->count(),
            'contact_messages' => ContactMessage::where('status', 'NEW')->count(),
        ];

        $monthlyEnquiries = Enquiry::selectRaw('DATE_FORMAT(created_at, "%Y-%m") as ym, COUNT(*) as total')
            ->where('created_at', '>=', now()->subMonths(6)->startOfMonth())
            ->groupBy('ym')->orderBy('ym')->pluck('total', 'ym');

        $categoryProps = PropertyCategory::ordered()->get()->mapWithKeys(fn ($c) => [$c->name => Property::where('category_id', $c->id)->count()]);

        return view('admin.dashboard', [
            'range' => $range,
            'stats' => $stats,
            'monthlyEnquiries' => $monthlyEnquiries,
            'categoryProps' => $categoryProps,
            'recentEnquiries' => Enquiry::visibleTo($request->user())->with('property:id,property_code,title')->latest('id')->limit(6)->get(),
            'pendingProperties' => Property::where('status', PropertyStatus::PENDING_APPROVAL->value)->with('seller:id,name')->latest('id')->limit(6)->get(),
        ]);
    }

    /** @return array{0: ?\Illuminate\Support\Carbon, 1: ?\Illuminate\Support\Carbon} */
    private function dateRange(string $range, ?string $customFrom, ?string $customTo): array
    {
        $now = now(business_tz());

        return match ($range) {
            'today' => [$now->copy()->startOfDay()->utc(), $now->copy()->endOfDay()->utc()],
            'yesterday' => [$now->copy()->subDay()->startOfDay()->utc(), $now->copy()->subDay()->endOfDay()->utc()],
            'this_week' => [$now->copy()->startOfWeek()->utc(), $now->copy()->endOfWeek()->utc()],
            'this_month' => [$now->copy()->startOfMonth()->utc(), $now->copy()->endOfMonth()->utc()],
            'last_month' => [$now->copy()->subMonth()->startOfMonth()->utc(), $now->copy()->subMonth()->endOfMonth()->utc()],
            'custom' => [$customFrom ? to_utc($customFrom.' 00:00:00') : null, $customTo ? to_utc($customTo.' 23:59:59') : null],
            default => [null, null],
        };
    }
}
