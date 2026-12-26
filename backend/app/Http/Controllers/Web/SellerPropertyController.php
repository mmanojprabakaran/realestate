<?php

namespace App\Http\Controllers\Web;

use App\Enums\PropertyStatus;
use App\Enums\PublicationStatus;
use App\Http\Controllers\Concerns\HandlesPropertyForm;
use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Services\PropertyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SellerPropertyController extends Controller
{
    use HandlesPropertyForm;

    public function __construct(private readonly PropertyService $properties)
    {
    }

    public function dashboard(Request $request): View
    {
        $uid = $request->user()->id;
        $base = Property::where('seller_id', $uid);
        $stats = [
            'total' => (clone $base)->count(),
            'draft' => (clone $base)->where('status', PropertyStatus::DRAFT->value)->count(),
            'pending' => (clone $base)->where('status', PropertyStatus::PENDING_APPROVAL->value)->count(),
            'approved' => (clone $base)->where('status', PropertyStatus::APPROVED->value)->count(),
            'published' => (clone $base)->where('publication_status', PublicationStatus::PUBLISHED->value)->count(),
            'rejected' => (clone $base)->where('status', PropertyStatus::REJECTED->value)->count(),
            'sold' => (clone $base)->where('availability_status', 'SOLD')->count(),
        ];
        $recent = Property::where('seller_id', $uid)->with(['category', 'type', 'location', 'images'])->latest('id')->limit(6)->get();

        return view('seller.dashboard', ['user' => $request->user(), 'stats' => $stats, 'recent' => $recent]);
    }

    public function index(Request $request): View
    {
        $properties = Property::where('seller_id', $request->user()->id)
            ->with(['category', 'type', 'location', 'images'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        return view('seller.properties.index', compact('properties'));
    }

    public function create(): View
    {
        return view('seller.properties.form', $this->propertyFormData(new Property()));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->withBooleanDefaults($request->validate($this->propertyRules($request)));
        $submit = $request->input('submit_action') === 'submit';
        $property = $this->properties->create($request->user(), $data, $submit);
        $this->storePropertyUploads($request, $property, $this->properties);

        return redirect()->route('seller.properties.index')
            ->with('success', $submit ? "Property {$property->property_code} submitted for admin approval." : "Property {$property->property_code} saved as draft.");
    }

    public function edit(Request $request, Property $property): View
    {
        abort_unless($property->seller_id === $request->user()->id, 403);
        $property->load(['location', 'contact', 'amenities', 'images', 'documents']);

        return view('seller.properties.form', $this->propertyFormData($property));
    }

    public function update(Request $request, Property $property): RedirectResponse
    {
        abort_unless($property->seller_id === $request->user()->id, 403);
        $data = $this->withBooleanDefaults($request->validate($this->propertyRules($request)));
        $submit = $request->input('submit_action') === 'submit';
        $this->properties->update($property, $request->user(), $data, $submit);
        $this->storePropertyUploads($request, $property, $this->properties);

        return redirect()->route('seller.properties.index')
            ->with('success', $submit ? "Property {$property->property_code} resubmitted for admin approval." : "Property {$property->property_code} updated.");
    }

    public function requestStatus(Request $request, Property $property): RedirectResponse
    {
        abort_unless($property->seller_id === $request->user()->id, 403);
        $data = $request->validate([
            'request_type' => ['required', 'in:MARK_SOLD,MARK_RENTED,MARK_UNAVAILABLE,UPDATE'],
            'message' => ['nullable', 'string', 'max:1000'],
        ]);
        $property->requests()->create([
            'requested_by' => $request->user()->id,
            'request_type' => $data['request_type'],
            'message' => $data['message'] ?? null,
        ]);

        return back()->with('success', 'Your request has been sent to the admin team for confirmation.');
    }
}
