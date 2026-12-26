<?php

namespace App\Http\Controllers\Web;

use App\Enums\EnquiryStatus;
use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use App\Models\Property;
use App\Models\PropertyFavorite;
use App\Services\EnquiryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BuyerPortalController extends Controller
{
    public function __construct(private readonly EnquiryService $enquiries)
    {
    }

    public function dashboard(Request $request): View
    {
        $uid = $request->user()->id;
        $base = Enquiry::where('buyer_id', $uid);
        $stats = [
            'total' => (clone $base)->count(),
            'pending' => (clone $base)->whereIn('status', [EnquiryStatus::NEW->value, EnquiryStatus::PENDING_REVIEW->value, EnquiryStatus::ASSIGNED->value])->count(),
            'contacted' => (clone $base)->whereIn('status', [EnquiryStatus::CONTACTED->value, EnquiryStatus::INTERESTED->value, EnquiryStatus::FOLLOW_UP->value])->count(),
            'site_visits' => (clone $base)->whereIn('status', [EnquiryStatus::SITE_VISIT_SCHEDULED->value, EnquiryStatus::SITE_VISIT_COMPLETED->value])->count(),
            'negotiation' => (clone $base)->where('status', EnquiryStatus::NEGOTIATION->value)->count(),
            'won' => (clone $base)->where('status', EnquiryStatus::WON->value)->count(),
            'lost' => (clone $base)->where('status', EnquiryStatus::LOST->value)->count(),
            'saved' => PropertyFavorite::where('user_id', $uid)->count(),
        ];
        $recent = Enquiry::where('buyer_id', $uid)->with('property:id,property_code,title,slug')->latest('id')->limit(6)->get();

        return view('buyer.dashboard', ['user' => $request->user(), 'stats' => $stats, 'recent' => $recent]);
    }

    public function submitEnquiry(Request $request, Property $property): RedirectResponse
    {
        $data = $request->validate([
            'enquiry_type' => ['required', 'in:PURCHASE,RENT,LEASE'],
            'budget' => ['nullable', 'numeric', 'min:0'],
            'interested_area' => ['nullable', 'string', 'max:200'],
            'message' => ['nullable', 'string', 'max:2000'],
            'preferred_contact_time' => ['nullable', 'string', 'max:50'],
            'preferred_contact_date' => ['nullable', 'date'],
        ]);

        $enquiry = $this->enquiries->submit($request->user(), $property, $data);

        return redirect()->route('buyer.enquiries.index')
            ->with('success', "Enquiry {$enquiry->enquiry_number} submitted! Our sales team will contact you shortly.");
    }

    /** Buyers see only their enquiry status — NEVER internal CRM remarks or seller contact details. */
    public function enquiries(Request $request): View
    {
        $enquiries = Enquiry::where('buyer_id', $request->user()->id)
            ->with('property:id,property_code,title,slug,expected_price')
            ->latest('id')
            ->paginate(12);

        return view('buyer.enquiries', compact('enquiries'));
    }

    public function favorites(Request $request): View
    {
        $favorites = PropertyFavorite::where('user_id', $request->user()->id)
            ->with(['property' => fn ($q) => $q->publiclyVisible()->with(['images', 'location.city', 'location.state', 'type'])])
            ->latest('id')
            ->paginate(12);

        return view('buyer.favorites', compact('favorites'));
    }

    public function toggleFavorite(Request $request, Property $property): RedirectResponse
    {
        $existing = PropertyFavorite::where('user_id', $request->user()->id)->where('property_id', $property->id)->first();
        if ($existing) {
            $existing->delete();

            return back()->with('success', 'Removed from saved properties.');
        }
        PropertyFavorite::create(['user_id' => $request->user()->id, 'property_id' => $property->id]);

        return back()->with('success', 'Property saved to favourites.');
    }
}
