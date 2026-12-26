<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Concerns\HandlesPropertyForm;
use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\Property;
use App\Models\PropertyFavorite;
use App\Models\PropertyImage;
use App\Models\User;
use App\Services\AuthService;
use App\Services\PropertyService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PropertyApiController extends Controller
{
    use HandlesPropertyForm;

    public function __construct(
        private readonly PropertyService $properties,
        private readonly AuthService $auth,
    ) {
    }

    /** Lookups the admin mobile app needs to add a property with seller details. */
    public function adminFormOptions(Request $request): JsonResponse
    {
        $tamilNadu = Location::ofType(Location::STATE)->where('name', 'Tamil Nadu')->value('id');
        $coimbatore = Location::ofType(Location::DISTRICT)->where('name', 'Coimbatore')->value('id');

        return ApiResponse::success([
            'sellers' => User::sellers()->active()->orderBy('name')->limit(1000)->get(['id', 'name', 'mobile', 'email']),
            'photo_sections' => PropertyImage::SECTIONS,
            'can_publish' => $request->user()->can('properties.approve') && $request->user()->can('properties.publish'),
            'default_state_id' => $tamilNadu,
            'default_district_id' => $coimbatore,
        ]);
    }

    /** Staff create a listing for an existing or newly registered seller. */
    public function adminStore(Request $request): JsonResponse
    {
        $data = $this->withBooleanDefaults($request->validate($this->propertyRules($request) + [
            'seller_mode' => ['required', 'in:existing,new'],
            'seller_id' => ['required_if:seller_mode,existing', 'nullable', Rule::exists('users', 'id')->where('user_type', 'SELLER')],
            'seller_name' => ['required_if:seller_mode,new', 'nullable', 'string', 'max:150'],
            'seller_mobile' => ['required_if:seller_mode,new', 'nullable', 'regex:/^[6-9]\d{9}$/', Rule::unique('users', 'mobile')],
            'seller_email' => ['nullable', 'email', 'max:191', Rule::unique('users', 'email')],
            'seller_city' => ['required_if:seller_mode,new', 'nullable', 'string', 'max:100'],
            'seller_pincode' => ['nullable', 'digits:6'],
            'seller_address' => ['nullable', 'string', 'max:500'],
            'submit_action' => ['nullable', 'in:draft,submit,publish'],
        ]));

        $action = $request->input('submit_action', 'submit');
        if ($action === 'publish' && ! ($request->user()->can('properties.approve') && $request->user()->can('properties.publish'))) {
            $action = 'submit';
        }
        $data['is_featured'] = $request->boolean('is_featured') && $request->user()->can('properties.publish');

        $property = DB::transaction(function () use ($request, $data, $action) {
            if ($data['seller_mode'] === 'existing') {
                $seller = User::sellers()->findOrFail($data['seller_id']);
            } else {
                $seller = $this->auth->createSellerByStaff([
                    'name' => $data['seller_name'],
                    'mobile' => $data['seller_mobile'],
                    'email' => $data['seller_email'] ?? null,
                    'city' => $data['seller_city'],
                    'pincode' => $data['seller_pincode'] ?? '',
                    'address' => $data['seller_address'] ?? null,
                    'state_id' => $data['state_id'] ?? null,
                ], $request->user());
            }
            $data['seller_id'] = $seller->id;

            return $this->properties->create($request->user(), $data, $action !== 'draft');
        });
        $this->storePropertyUploads($request, $property, $this->properties);

        if ($action === 'publish') {
            $this->properties->applyAdminAction($property, $request->user(), 'APPROVE_PUBLISH', 'Listed by staff on behalf of the seller');
        }

        $property = $property->fresh();

        return ApiResponse::created([
            'id' => $property->id,
            'property_code' => $property->property_code,
            'status' => $property->status,
            'publication_status' => $property->publication_status,
        ], "Property {$property->property_code} saved.");
    }

    /** Public listing & search — only approved & published properties, never exposing seller personal details. */
    public function publicIndex(Request $request): JsonResponse
    {
        $items = Property::publiclyVisible()
            ->with(['category:id,name', 'type:id,name', 'location.city:id,name', 'location.state:id,name', 'images:id,property_id,kind,path'])
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($s) => $s->where('title', 'like', '%'.$request->input('q').'%')->orWhere('property_code', 'like', '%'.$request->input('q').'%')))
            ->when($request->filled('category_id'), fn ($q) => $q->where('category_id', $request->integer('category_id')))
            ->when($request->filled('type_id'), fn ($q) => $q->where('type_id', $request->integer('type_id')))
            ->when($request->filled('listing_type'), fn ($q) => $q->where('listing_type', $request->input('listing_type')))
            ->when($request->filled('min_price'), fn ($q) => $q->where('expected_price', '>=', (float) $request->input('min_price')))
            ->when($request->filled('max_price'), fn ($q) => $q->where('expected_price', '<=', (float) $request->input('max_price')))
            ->latest('published_at')
            ->paginate(ApiResponse::perPage());

        $items->getCollection()->transform(fn (Property $p) => $this->publicPayload($p));

        return ApiResponse::success($items);
    }

    public function publicShow(int $id): JsonResponse
    {
        $property = Property::publiclyVisible()
            ->with(['category:id,name', 'type:id,name', 'location.state', 'location.district', 'location.city', 'amenities:id,name', 'images', 'videos'])
            ->findOrFail($id);

        return ApiResponse::success($this->publicPayload($property, true));
    }

    public function sellerIndex(Request $request): JsonResponse
    {
        $items = Property::where('seller_id', $request->user()->id)
            ->with(['category:id,name', 'type:id,name', 'location', 'images'])
            ->latest('id')->paginate(ApiResponse::perPage());

        return ApiResponse::success($items);
    }

    public function sellerStore(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'category_id' => ['required', 'exists:property_categories,id'],
            'type_id' => ['required', 'exists:property_types,id'],
            'listing_type' => ['required', 'string', 'max:20'],
            'expected_price' => ['required', 'numeric', 'min:0'],
            'city_name' => ['required', 'string', 'max:120'],
            'contact_person' => ['required', 'string', 'max:150'],
            'contact_mobile' => ['required', 'string', 'max:20'],
            'submit' => ['nullable', 'boolean'],
        ]);
        $property = $this->properties->create($request->user(), $request->all(), $request->boolean('submit', true));

        return ApiResponse::created($property, 'Property saved.');
    }

    public function uploadImage(Request $request, Property $property): JsonResponse
    {
        abort_unless($request->user()->isStaff() || $property->seller_id === $request->user()->id, 403);
        $request->validate([
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'kind' => ['nullable', 'in:MAIN,GALLERY,FLOOR_PLAN,SITE_PLAN'],
            'section' => ['nullable', 'in:'.implode(',', array_keys(\App\Models\PropertyImage::SECTIONS))],
        ]);
        $img = $this->properties->storeImage($property, $request->file('image'), $request->input('kind', 'GALLERY'), $request->user(), $request->input('section'));

        return ApiResponse::created(['id' => $img->id, 'url' => $img->url(), 'section' => $img->section], 'Image uploaded.');
    }

    public function uploadDocument(Request $request, Property $property): JsonResponse
    {
        abort_unless($request->user()->isStaff() || $property->seller_id === $request->user()->id, 403);
        $request->validate(['document' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'], 'document_type' => ['required', 'in:PATTA,EC,APPROVAL,OWNERSHIP,OTHER']]);
        $doc = $this->properties->storeDocument($property, $request->file('document'), $request->input('document_type'), $request->user());

        return ApiResponse::created(['id' => $doc->id, 'document_type' => $doc->document_type, 'original_name' => $doc->original_name], 'Document uploaded.');
    }

    public function buyerFavorites(Request $request): JsonResponse
    {
        $items = PropertyFavorite::where('user_id', $request->user()->id)
            ->with(['property' => fn ($q) => $q->publiclyVisible()->with(['category:id,name', 'type:id,name', 'location', 'images'])])
            ->latest('id')->paginate(ApiResponse::perPage());

        return ApiResponse::success($items);
    }

    public function toggleFavorite(Request $request, Property $property): JsonResponse
    {
        $fav = PropertyFavorite::where('user_id', $request->user()->id)->where('property_id', $property->id)->first();
        if ($fav) {
            $fav->delete();

            return ApiResponse::success(['saved' => false], 'Removed from saved properties.');
        }
        PropertyFavorite::create(['user_id' => $request->user()->id, 'property_id' => $property->id]);

        return ApiResponse::success(['saved' => true], 'Property saved.');
    }

    /** Admin property list (web & mobile). */
    public function adminIndex(Request $request): JsonResponse
    {
        $items = Property::with(['seller:id,name,mobile', 'category:id,name', 'type:id,name', 'location', 'images'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->when($request->filled('publication_status'), fn ($q) => $q->where('publication_status', $request->input('publication_status')))
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($s) => $s->where('title', 'like', '%'.$request->input('q').'%')->orWhere('property_code', 'like', '%'.$request->input('q').'%')))
            ->latest('id')->paginate(ApiResponse::perPage());

        return ApiResponse::success($items);
    }

    /** Admin property detail including private seller contact & documents. */
    public function adminShow(Property $property): JsonResponse
    {
        $property->load(['seller:id,name,mobile,email', 'category', 'type', 'location.state', 'location.district', 'location.city', 'contact', 'amenities', 'images', 'documents', 'approvals.actor:id,name']);

        return ApiResponse::success($property);
    }

    public function adminAction(Request $request, Property $property): JsonResponse
    {
        $data = $request->validate([
            'action' => ['required', 'in:APPROVE,APPROVE_PUBLISH,APPROVE_SCHEDULE,PUBLISH,UNPUBLISH,REJECT,REQUEST_CHANGES,SUSPEND,ARCHIVE,MARK_SOLD,MARK_RENTED,MARK_UNAVAILABLE'],
            'remarks' => ['nullable', 'string', 'max:2000'],
            'publish_at' => ['nullable', 'date'],
        ]);
        if (in_array($data['action'], ['REJECT', 'REQUEST_CHANGES'], true) && empty(trim((string) ($data['remarks'] ?? '')))) {
            return ApiResponse::error('Remarks are required for this action.', 422);
        }
        $updated = $this->properties->applyAdminAction($property, $request->user(), $data['action'], $data['remarks'] ?? null, $data['publish_at'] ?? null);

        return ApiResponse::success($updated, "Property {$data['action']} successful.");
    }

    private function publicPayload(Property $p, bool $full = false): array
    {
        $data = [
            'id' => $p->id,
            'property_code' => $p->property_code,
            'title' => $p->title,
            'slug' => $p->slug,
            'category' => $p->category?->name,
            'type' => $p->type?->name,
            'listing_type' => $p->listing_type,
            'location' => $p->displayLocation(),
            'land_area' => $p->land_area,
            'land_area_unit' => $p->land_area_unit,
            'facing' => $p->facing,
            'expected_price' => $p->expected_price,
            'price_type' => $p->price_type,
            'is_negotiable' => $p->is_negotiable,
            'main_image' => $p->mainImageUrl(),
        ];
        if ($full) {
            $data += [
                'description' => $p->description,
                'road_width' => $p->road_width,
                'road_width_unit' => $p->road_width_unit,
                'dtcp_approval' => $p->dtcp_approval,
                'cmda_approval' => $p->cmda_approval,
                'rera_approval' => $p->rera_approval,
                'bedrooms' => $p->bedrooms,
                'bathrooms' => $p->bathrooms,
                'parking' => $p->parking,
                'furnishing_status' => $p->furnishing_status,
                'amenities' => $p->amenities->pluck('name'),
                'images' => $p->images->map(fn ($i) => ['id' => $i->id, 'kind' => $i->kind, 'section' => $i->section, 'url' => $i->url()]),
                'latitude' => $p->location?->latitude,
                'longitude' => $p->location?->longitude,
            ];
        }

        return $data;
    }
}
