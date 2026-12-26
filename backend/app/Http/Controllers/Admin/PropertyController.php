<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\HandlesPropertyForm;
use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\PropertyCategory;
use App\Models\PropertyDocument;
use App\Models\PropertyImage;
use App\Models\PropertyRequest;
use App\Models\User;
use App\Services\AuthService;
use App\Services\PropertyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PropertyController extends Controller
{
    use HandlesPropertyForm;

    public function __construct(
        private readonly PropertyService $properties,
        private readonly AuthService $auth,
    ) {
    }

    public function create(Request $request): View
    {
        $property = new Property();
        if ($request->filled('seller_id')) {
            $property->seller_id = $request->integer('seller_id');
        }

        return view('admin.properties.form', $this->adminFormData($property));
    }

    /** Staff-entered listings: the seller is picked or created here and the listing can be published straight away. */
    public function store(Request $request): RedirectResponse
    {
        $data = $this->withBooleanDefaults($request->validate($this->propertyRules($request) + $this->sellerRules()));
        $action = $this->resolveSubmitAction($request);

        $data['is_featured'] = $request->boolean('is_featured') && $request->user()->can('properties.publish');

        $property = DB::transaction(function () use ($request, $data, $action) {
            $data['seller_id'] = $this->resolveSeller($request, $data)->id;

            return $this->properties->create($request->user(), $data, $action === 'submit');
        });
        $this->storePropertyUploads($request, $property, $this->properties);

        if ($action === 'publish') {
            $this->properties->applyAdminAction($property, $request->user(), 'APPROVE_PUBLISH', 'Listed by staff on behalf of the seller');
        }

        $message = match ($action) {
            'publish' => "Property {$property->property_code} created and published on the website.",
            'submit' => "Property {$property->property_code} created and sent for approval.",
            default => "Property {$property->property_code} saved as draft.",
        };

        return redirect()->route('admin.properties.show', $property)->with('success', $message);
    }

    public function edit(Property $property): View
    {
        $property->load(['location', 'contact', 'amenities', 'images', 'documents', 'seller']);

        return view('admin.properties.form', $this->adminFormData($property));
    }

    public function update(Request $request, Property $property): RedirectResponse
    {
        $data = $this->withBooleanDefaults($request->validate($this->propertyRules($request) + $this->sellerRules()));
        $action = $this->resolveSubmitAction($request);

        if ($request->user()->can('properties.publish')) {
            $data['is_featured'] = $request->boolean('is_featured');
        }

        DB::transaction(function () use ($request, $data, $action, $property) {
            $seller = $this->resolveSeller($request, $data);
            if ($seller->id !== $property->seller_id) {
                $property->update(['seller_id' => $seller->id]);
            }
            $this->properties->update($property, $request->user(), $data, $action === 'submit');
        });
        $this->storePropertyUploads($request, $property, $this->properties);

        if ($action === 'publish' && ! $property->fresh()->isPubliclyVisible()) {
            $this->properties->applyAdminAction($property->fresh(), $request->user(), 'APPROVE_PUBLISH', 'Updated and published by staff');
        }

        return redirect()->route('admin.properties.show', $property)->with('success', "Property {$property->property_code} updated.");
    }

    public function destroyImage(PropertyImage $image): RedirectResponse
    {
        Storage::disk($image->disk)->delete($image->path);
        $image->delete();

        return back()->with('success', 'Image removed.');
    }

    private function adminFormData(Property $property): array
    {
        return $this->propertyFormData($property) + [
            'sellers' => User::sellers()->active()->orderBy('name')->limit(1000)->get(['id', 'name', 'mobile', 'email']),
        ];
    }

    private function sellerRules(): array
    {
        return [
            'seller_mode' => ['required', 'in:existing,new'],
            'seller_id' => ['required_if:seller_mode,existing', 'nullable', Rule::exists('users', 'id')->where('user_type', 'SELLER')],
            'seller_name' => ['required_if:seller_mode,new', 'nullable', 'string', 'max:150'],
            'seller_mobile' => ['required_if:seller_mode,new', 'nullable', 'regex:/^[6-9]\d{9}$/', Rule::unique('users', 'mobile')],
            'seller_email' => ['nullable', 'email', 'max:191', Rule::unique('users', 'email')],
            'seller_city' => ['required_if:seller_mode,new', 'nullable', 'string', 'max:100'],
            'seller_pincode' => ['nullable', 'digits:6'],
            'seller_address' => ['nullable', 'string', 'max:500'],
        ];
    }

    private function resolveSeller(Request $request, array $data): User
    {
        if ($data['seller_mode'] === 'existing') {
            return User::sellers()->findOrFail($data['seller_id']);
        }

        return $this->auth->createSellerByStaff([
            'name' => $data['seller_name'],
            'mobile' => $data['seller_mobile'],
            'email' => $data['seller_email'] ?? null,
            'city' => $data['seller_city'],
            'pincode' => $data['seller_pincode'] ?? '',
            'address' => $data['seller_address'] ?? null,
            'state_id' => $data['state_id'] ?? null,
        ], $request->user());
    }

    /** "publish" needs both approve and publish rights; anyone else falls back to sending it for approval. */
    private function resolveSubmitAction(Request $request): string
    {
        $action = $request->input('submit_action', 'draft');
        if ($action === 'publish' && ! ($request->user()->can('properties.approve') && $request->user()->can('properties.publish'))) {
            return 'submit';
        }

        return in_array($action, ['draft', 'submit', 'publish'], true) ? $action : 'draft';
    }

    public function index(Request $request): View
    {
        $query = Property::with(['seller:id,name,mobile', 'category:id,name', 'type:id,name', 'location.city', 'location.state', 'images'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->when($request->filled('publication_status'), fn ($q) => $q->where('publication_status', $request->input('publication_status')))
            ->when($request->filled('availability_status'), fn ($q) => $q->where('availability_status', $request->input('availability_status')))
            ->when($request->filled('category_id'), fn ($q) => $q->where('category_id', $request->integer('category_id')))
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($sub) => $sub
                ->where('title', 'like', '%'.$request->input('q').'%')
                ->orWhere('property_code', 'like', '%'.$request->input('q').'%')));

        return view('admin.properties.index', [
            'properties' => $query->latest('id')->paginate(20)->withQueryString(),
            'categories' => PropertyCategory::active()->ordered()->get(),
        ]);
    }

    public function show(Property $property): View
    {
        $property->load([
            'seller.sellerProfile', 'category', 'type', 'location.state', 'location.district', 'location.city',
            'contact', 'amenities', 'images', 'videos', 'documents.verifier', 'approvals.actor', 'requests.requester',
        ]);

        return view('admin.properties.show', compact('property'));
    }

    public function action(Request $request, Property $property): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', 'in:APPROVE,APPROVE_PUBLISH,APPROVE_SCHEDULE,PUBLISH,UNPUBLISH,REJECT,REQUEST_CHANGES,SUSPEND,ARCHIVE,MARK_SOLD,MARK_RENTED,MARK_UNAVAILABLE'],
            'remarks' => ['nullable', 'string', 'max:2000'],
            'publish_at' => ['nullable', 'date'],
        ]);
        if (in_array($data['action'], ['REJECT', 'REQUEST_CHANGES'], true) && empty(trim((string) ($data['remarks'] ?? '')))) {
            return back()->with('error', 'Remarks / reason is mandatory for this action.');
        }

        $this->properties->applyAdminAction($property, $request->user(), $data['action'], $data['remarks'] ?? null, $data['publish_at'] ?? null);

        return back()->with('success', "Action {$data['action']} applied to {$property->property_code}.");
    }

    public function toggleFeatured(Property $property): RedirectResponse
    {
        $property->update(['is_featured' => ! $property->is_featured]);

        return back()->with('success', $property->is_featured ? 'Marked as featured.' : 'Removed from featured.');
    }

    public function verifyDocument(Request $request, PropertyDocument $document): RedirectResponse
    {
        $data = $request->validate([
            'verification_status' => ['required', 'in:VERIFIED,REJECTED,QUESTIONABLE'],
            'verification_remarks' => ['nullable', 'string', 'max:1000'],
        ]);
        $document->update([
            'verification_status' => $data['verification_status'],
            'verification_remarks' => $data['verification_remarks'] ?? null,
            'verified_by' => $request->user()->id,
            'verified_at' => now(),
        ]);

        return back()->with('success', 'Document verification updated.');
    }

    /** Securely streams private property documents to authorised staff only. */
    public function downloadDocument(PropertyDocument $document): StreamedResponse
    {
        abort_unless(Storage::disk($document->disk)->exists($document->path), 404);

        return Storage::disk($document->disk)->download($document->path, $document->original_name);
    }

    public function handleRequest(Request $request, PropertyRequest $propertyRequest): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:APPROVED,REJECTED'],
            'admin_remarks' => ['nullable', 'string', 'max:1000'],
        ]);
        $propertyRequest->update([
            'status' => $data['status'],
            'admin_remarks' => $data['admin_remarks'] ?? null,
            'handled_by' => $request->user()->id,
            'handled_at' => now(),
        ]);
        if ($data['status'] === 'APPROVED' && in_array($propertyRequest->request_type, ['MARK_SOLD', 'MARK_RENTED', 'MARK_UNAVAILABLE'], true)) {
            $this->properties->applyAdminAction($propertyRequest->property, $request->user(), $propertyRequest->request_type, $data['admin_remarks'] ?? 'Confirmed seller request');
        }

        return back()->with('success', 'Seller request updated.');
    }
}
