<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DealClosure;
use App\Models\Enquiry;
use App\Models\Followup;
use App\Models\Property;
use App\Models\PropertyCategory;
use App\Models\SiteVisit;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** All 17 management reports with date/status/employee/category filters and CSV/Excel export. */
class ReportController extends Controller
{
    public const REPORTS = [
        'property-listing' => 'Property Listing Report',
        'pending-approval' => 'Pending Approval Report',
        'seller-wise-property' => 'Seller-wise Property Report',
        'buyer-registration' => 'Buyer Registration Report',
        'daily-enquiry' => 'Daily Enquiry Report',
        'monthly-enquiry' => 'Monthly Enquiry Report',
        'enquiry-status' => 'Enquiry Status Report',
        'employee-assignment' => 'Employee Assignment Report',
        'employee-performance' => 'Employee Performance Report',
        'followup' => 'Follow-up Report',
        'overdue-followup' => 'Overdue Follow-up Report',
        'site-visit' => 'Site Visit Report',
        'won-enquiry' => 'Won Enquiry Report',
        'lost-enquiry' => 'Lost Enquiry Report',
        'location-property' => 'Location-wise Property Report',
        'category-property' => 'Category-wise Property Report',
        'revenue-brokerage' => 'Revenue & Brokerage Report',
    ];

    public function index(Request $request, string $report = 'property-listing'): View|StreamedResponse
    {
        abort_unless(isset(self::REPORTS[$report]), 404);
        [$columns, $rows] = $this->build($report, $request);

        if ($request->input('export') === 'csv') {
            $filename = "{$report}-".now()->format('Ymd-His').'.csv';

            return response()->streamDownload(function () use ($columns, $rows) {
                $out = fopen('php://output', 'w');
                fputcsv($out, $columns);
                foreach ($rows as $row) {
                    fputcsv($out, $row);
                }
                fclose($out);
            }, $filename, ['Content-Type' => 'text/csv']);
        }

        return view('admin.reports.index', [
            'report' => $report,
            'reports' => self::REPORTS,
            'columns' => $columns,
            'rows' => $rows,
            'employees' => User::staff()->orderBy('name')->get(['id', 'name']),
            'categories' => PropertyCategory::active()->ordered()->get(),
        ]);
    }

    /** @return array{0: list<string>, 1: list<list<scalar|null>>} */
    private function build(string $report, Request $r): array
    {
        $from = $r->filled('from') ? to_utc($r->input('from').' 00:00:00') : null;
        $to = $r->filled('to') ? to_utc($r->input('to').' 23:59:59') : null;

        return match ($report) {
            'property-listing', 'pending-approval' => [
                ['Code', 'Title', 'Category', 'Type', 'Price', 'Status', 'Publication', 'Created'],
                Property::with(['category:id,name', 'type:id,name'])
                    ->when($report === 'pending-approval', fn ($q) => $q->where('status', 'PENDING_APPROVAL'))
                    ->when($r->filled('category_id'), fn ($q) => $q->where('category_id', $r->integer('category_id')))
                    ->when($from, fn ($q) => $q->where('created_at', '>=', $from))
                    ->when($to, fn ($q) => $q->where('created_at', '<=', $to))
                    ->latest('id')->limit(500)->get()
                    ->map(fn ($p) => [$p->property_code, $p->title, $p->category?->name, $p->type?->name, $p->expected_price, $p->status->value, $p->publication_status->value, local_time($p->created_at)])->all(),
            ],
            'seller-wise-property' => [
                ['Seller', 'Mobile', 'Total Properties', 'Published', 'Pending'],
                User::sellers()->withCount([
                    'roles as total_properties' => fn ($q) => $q->from('properties')->whereColumn('properties.seller_id', 'users.id'),
                ])->get()->map(fn ($u) => [
                    $u->name, $u->mobile,
                    Property::where('seller_id', $u->id)->count(),
                    Property::where('seller_id', $u->id)->where('publication_status', 'PUBLISHED')->count(),
                    Property::where('seller_id', $u->id)->where('status', 'PENDING_APPROVAL')->count(),
                ])->all(),
            ],
            'buyer-registration' => [
                ['Name', 'Mobile', 'Email', 'Status', 'Registered'],
                User::buyers()->when($from, fn ($q) => $q->where('created_at', '>=', $from))->when($to, fn ($q) => $q->where('created_at', '<=', $to))
                    ->latest('id')->limit(500)->get()->map(fn ($u) => [$u->name, $u->mobile, $u->email, $u->status->value, local_time($u->created_at)])->all(),
            ],
            'daily-enquiry', 'monthly-enquiry' => [
                [$report === 'daily-enquiry' ? 'Date' : 'Month', 'Total Enquiries', 'Won', 'Lost'],
                Enquiry::query()
                    ->selectRaw(($report === 'daily-enquiry' ? 'DATE(created_at)' : 'DATE_FORMAT(created_at, "%Y-%m")').' as period, COUNT(*) as total, SUM(status = "WON") as won, SUM(status = "LOST") as lost')
                    ->when($from, fn ($q) => $q->where('created_at', '>=', $from))->when($to, fn ($q) => $q->where('created_at', '<=', $to))
                    ->groupBy('period')->orderByDesc('period')->limit(90)->get()
                    ->map(fn ($x) => [$x->period, (int) $x->total, (int) $x->won, (int) $x->lost])->all(),
            ],
            'enquiry-status' => [
                ['Status', 'Count'],
                Enquiry::selectRaw('status, COUNT(*) as total')->groupBy('status')->get()->map(fn ($x) => [$x->status->value ?? $x->status, (int) $x->total])->all(),
            ],
            'employee-assignment', 'employee-performance' => [
                ['Employee', 'Assigned', 'Contacted', 'Won', 'Lost', 'Conversion %'],
                User::staff()->orderBy('name')->get()->map(function ($u) {
                    $total = Enquiry::where('assigned_to', $u->id)->count();
                    $won = Enquiry::where('assigned_to', $u->id)->where('status', 'WON')->count();
                    $lost = Enquiry::where('assigned_to', $u->id)->where('status', 'LOST')->count();
                    $contacted = Enquiry::where('assigned_to', $u->id)->whereNotNull('last_contacted_at')->count();

                    return [$u->name, $total, $contacted, $won, $lost, $total > 0 ? round(($won / $total) * 100, 1).'%' : '0%'];
                })->all(),
            ],
            'followup', 'overdue-followup' => [
                ['Enquiry', 'Buyer', 'Employee', 'Scheduled', 'Status'],
                Followup::with(['enquiry:id,enquiry_number,buyer_name', 'employee:id,name'])
                    ->when($report === 'overdue-followup', fn ($q) => $q->overdue())
                    ->when($r->filled('employee_id'), fn ($q) => $q->where('employee_id', $r->integer('employee_id')))
                    ->latest('scheduled_at')->limit(500)->get()
                    ->map(fn ($f) => [$f->enquiry?->enquiry_number, $f->enquiry?->buyer_name, $f->employee?->name, local_time($f->scheduled_at), $f->status->value])->all(),
            ],
            'site-visit' => [
                ['Code', 'Enquiry', 'Property', 'Employee', 'Scheduled', 'Status'],
                SiteVisit::with(['enquiry:id,enquiry_number', 'property:id,property_code', 'employee:id,name'])
                    ->latest('scheduled_at')->limit(500)->get()
                    ->map(fn ($v) => [$v->visit_code, $v->enquiry?->enquiry_number, $v->property?->property_code, $v->employee?->name, local_time($v->scheduled_at), $v->status->value])->all(),
            ],
            'won-enquiry', 'lost-enquiry', 'revenue-brokerage' => [
                ['Enquiry', 'Property', 'Buyer', 'Outcome', 'Final Price', 'Commission', 'Closure Date'],
                DealClosure::with(['enquiry:id,enquiry_number', 'property:id,property_code', 'buyer:id,name'])
                    ->where('is_active', true)
                    ->when($report === 'won-enquiry' || $report === 'revenue-brokerage', fn ($q) => $q->where('outcome', 'WON'))
                    ->when($report === 'lost-enquiry', fn ($q) => $q->where('outcome', 'LOST'))
                    ->latest('closure_date')->limit(500)->get()
                    ->map(fn ($d) => [$d->enquiry?->enquiry_number, $d->property?->property_code, $d->buyer?->name, $d->outcome, $d->final_price, $d->commission_amount, $d->closure_date?->toDateString()])->all(),
            ],
            'location-property' => [
                ['City', 'Properties'],
                Property::join('property_locations', 'properties.id', '=', 'property_locations.property_id')
                    ->selectRaw('COALESCE(property_locations.city_name, "Unspecified") as city, COUNT(*) as total')
                    ->groupBy('city')->orderByDesc('total')->get()->map(fn ($x) => [$x->city, (int) $x->total])->all(),
            ],
            'category-property' => [
                ['Category', 'Total', 'Published'],
                PropertyCategory::ordered()->get()->map(fn ($c) => [
                    $c->name,
                    Property::where('category_id', $c->id)->count(),
                    Property::where('category_id', $c->id)->where('publication_status', 'PUBLISHED')->count(),
                ])->all(),
            ],
        };
    }
}
