<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\EnquirySource;
use App\Models\EnquiryStatusMaster;
use App\Models\FollowupType;
use App\Models\Location;
use App\Models\LostReason;
use App\Models\MasterOption;
use App\Models\PropertyAmenity;
use App\Models\PropertyCategory;
use App\Models\SocialMediaLink;
use App\Services\SettingService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Read-only lookups for forms and filters on website, portals and mobile app. */
class MasterDataController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $data = [
            'categories' => PropertyCategory::active()->ordered()
                ->with(['types' => fn ($q) => $q->active()->ordered()->select('id', 'category_id', 'name', 'slug', 'has_land_details', 'has_building_details')])
                ->get(['id', 'name', 'slug', 'icon']),
            'amenities' => PropertyAmenity::active()->ordered()->get(['id', 'name', 'icon']),
            'options' => collect(array_keys(MasterOption::GROUPS))
                ->mapWithKeys(fn (string $group) => [$group => MasterOption::group($group)->active()->ordered()->get(['code', 'label', 'factor', 'color'])]),
            'states' => Location::ofType(Location::STATE)->active()->orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'code']),
        ];

        // CRM lookups are only meaningful to staff.
        if ($request->user('sanctum')?->isStaff()) {
            $data['enquiry_sources'] = EnquirySource::active()->ordered()->get(['id', 'name', 'code']);
            $data['enquiry_statuses'] = EnquiryStatusMaster::active()->ordered()->get(['code', 'label', 'color', 'is_terminal']);
            $data['followup_types'] = FollowupType::active()->ordered()->get(['id', 'name', 'code', 'icon']);
            $data['lost_reasons'] = LostReason::active()->ordered()->get(['id', 'name', 'code', 'requires_details']);
        }

        return ApiResponse::success($data);
    }

    public function locations(Request $request): JsonResponse
    {
        $request->validate([
            'parent_id' => ['nullable', 'integer'],
            'type' => ['nullable', Rule::in([Location::STATE, Location::DISTRICT, Location::CITY, Location::LOCALITY])],
            'search' => ['nullable', 'string', 'max:100'],
            'popular' => ['nullable', 'boolean'],
        ]);

        $locations = Location::active()
            ->when($request->filled('parent_id'), fn ($q) => $q->where('parent_id', $request->integer('parent_id')))
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->input('type')))
            ->when($request->filled('search'), fn ($q) => $q->where('name', 'like', '%'.$request->input('search').'%'))
            ->when($request->boolean('popular'), fn ($q) => $q->where('is_popular', true))
            ->orderBy('sort_order')->orderBy('name')
            ->limit(500)
            ->get(['id', 'parent_id', 'type', 'name', 'pincode']);

        return ApiResponse::success($locations);
    }

    public function publicSettings(SettingService $settings): JsonResponse
    {
        return ApiResponse::success([
            'settings' => $settings->publicSettings(),
            'social_links' => SocialMediaLink::active()->ordered()->get(['platform', 'url', 'icon']),
        ]);
    }
}
