<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\EnquiryStatus;
use App\Enums\PropertyStatus;
use App\Enums\PublicationStatus;
use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use App\Models\Followup;
use App\Models\Property;
use App\Models\SiteVisit;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportApiController extends Controller
{
    public function dashboard(Request $request): JsonResponse
    {
        $user = $request->user();
        $enq = Enquiry::visibleTo($user);

        return ApiResponse::success([
            'new_enquiries' => (clone $enq)->where('status', EnquiryStatus::NEW->value)->count(),
            'assigned_enquiries' => (clone $enq)->whereNotNull('assigned_to')->whereNotIn('status', ['WON', 'LOST'])->count(),
            'won_enquiries' => (clone $enq)->where('status', EnquiryStatus::WON->value)->count(),
            'lost_enquiries' => (clone $enq)->where('status', EnquiryStatus::LOST->value)->count(),
            'pending_approvals' => Property::where('status', PropertyStatus::PENDING_APPROVAL->value)->count(),
            'published_properties' => Property::where('publication_status', PublicationStatus::PUBLISHED->value)->count(),
            'todays_followups' => Followup::visibleTo($user)->dueToday()->count(),
            'overdue_followups' => Followup::visibleTo($user)->overdue()->count(),
            'todays_site_visits' => SiteVisit::visibleTo($user)->where('status', 'SCHEDULED')
                ->whereBetween('scheduled_at', [now(business_tz())->startOfDay()->utc(), now(business_tz())->endOfDay()->utc()])->count(),
            'unread_notifications' => $user->appNotifications()->unread()->count(),
        ]);
    }

    public function employees(): JsonResponse
    {
        $employees = User::staff()->active()->with(['employeeProfile', 'roles:id,name,slug'])->orderBy('name')->get(['id', 'name', 'mobile', 'email']);

        return ApiResponse::success($employees);
    }

    public function employeePerformance(): JsonResponse
    {
        $rows = User::staff()->active()->orderBy('name')->get(['id', 'name'])->map(function ($u) {
            $assigned = Enquiry::where('assigned_to', $u->id)->count();
            $won = Enquiry::where('assigned_to', $u->id)->where('status', 'WON')->count();
            $lost = Enquiry::where('assigned_to', $u->id)->where('status', 'LOST')->count();

            return ['id' => $u->id, 'name' => $u->name, 'assigned' => $assigned, 'won' => $won, 'lost' => $lost, 'conversion_rate' => $assigned > 0 ? round(($won / $assigned) * 100, 1) : 0];
        });

        return ApiResponse::success($rows);
    }
}
