<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\CmsPage;
use App\Models\ContactMessage;
use App\Models\DealClosure;
use App\Models\Faq;
use App\Models\Location;
use App\Models\MasterOption;
use App\Models\Property;
use App\Models\PropertyAmenity;
use App\Models\PropertyCategory;
use App\Models\PropertyFavorite;
use App\Models\PropertyLocation;
use App\Models\PropertyType;
use App\Models\Testimonial;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicController extends Controller
{
    public function home(): View
    {
        $visible = Property::publiclyVisible();

        return view('public.home', [
            'categories' => PropertyCategory::active()->ordered()->withCount(['properties as listed_count' => fn ($q) => $q->publiclyVisible()])->get(),
            'stats' => [
                'listings' => (clone $visible)->count(),
                'cities' => PropertyLocation::whereIn('property_id', (clone $visible)->select('id'))->distinct()->count('city_name'),
                'deals' => DealClosure::count(),
            ],
            'listingTypes' => MasterOption::optionsFor('listing_type'),
            'popularLocations' => Location::ofType(Location::CITY)->active()->where('is_popular', true)->orderBy('name')->limit(8)->get(),
            'featured' => Property::publiclyVisible()->where('is_featured', true)->with(['category', 'type', 'location.city', 'location.state', 'images'])->latest('published_at')->limit(6)->get(),
            'latest' => Property::publiclyVisible()->with(['category', 'type', 'location.city', 'location.state', 'images'])->latest('published_at')->limit(8)->get(),
            'testimonials' => Testimonial::active()->ordered()->limit(6)->get(),
        ]);
    }

    public function about(): View
    {
        return view('public.about');
    }

    public function properties(Request $request): View
    {
        $query = Property::publiclyVisible()->with(['category', 'type', 'location.city', 'location.district', 'location.state', 'images']);

        $query->when($request->filled('q'), fn ($q) => $q->where(fn ($sub) => $sub
            ->where('title', 'like', '%'.$request->input('q').'%')
            ->orWhere('property_code', 'like', '%'.$request->input('q').'%')
            ->orWhereHas('location', fn ($l) => $l->where('city_name', 'like', '%'.$request->input('q').'%')->orWhere('locality_name', 'like', '%'.$request->input('q').'%'))))
            ->when($request->filled('category_id'), fn ($q) => $q->where('category_id', $request->integer('category_id')))
            ->when($request->filled('type_id'), fn ($q) => $q->where('type_id', $request->integer('type_id')))
            ->when($request->filled('listing_type'), fn ($q) => $q->where('listing_type', $request->input('listing_type')))
            ->when($request->filled('state_id'), fn ($q) => $q->whereHas('location', fn ($l) => $l->where('state_id', $request->integer('state_id'))))
            ->when($request->filled('district_id'), fn ($q) => $q->whereHas('location', fn ($l) => $l->where('district_id', $request->integer('district_id'))))
            ->when($request->filled('city'), fn ($q) => $q->whereHas('location', fn ($l) => $l->where('city_name', 'like', '%'.$request->input('city').'%')->orWhereHas('city', fn ($c) => $c->where('name', 'like', '%'.$request->input('city').'%'))))
            ->when($request->filled('min_price'), fn ($q) => $q->where('expected_price', '>=', (float) $request->input('min_price')))
            ->when($request->filled('max_price'), fn ($q) => $q->where('expected_price', '<=', (float) $request->input('max_price')))
            ->when($request->filled('min_area'), fn ($q) => $q->where('land_area_sqft', '>=', (float) $request->input('min_area')))
            ->when($request->filled('max_area'), fn ($q) => $q->where('land_area_sqft', '<=', (float) $request->input('max_area')))
            ->when($request->filled('facing'), fn ($q) => $q->where('facing', $request->input('facing')))
            ->when($request->filled('bedrooms'), fn ($q) => $q->where('bedrooms', '>=', $request->integer('bedrooms')))
            ->when($request->filled('furnishing_status'), fn ($q) => $q->where('furnishing_status', $request->input('furnishing_status')))
            ->when($request->boolean('dtcp'), fn ($q) => $q->where('dtcp_approval', 'YES'))
            ->when($request->boolean('cmda'), fn ($q) => $q->where('cmda_approval', 'YES'))
            ->when($request->boolean('rera'), fn ($q) => $q->where('rera_approval', 'YES'));

        match ($request->input('sort')) {
            'price_asc' => $query->orderBy('expected_price'),
            'price_desc' => $query->orderByDesc('expected_price'),
            default => $query->latest('published_at'),
        };

        $favoriteIds = auth()->check()
            ? PropertyFavorite::where('user_id', auth()->id())->pluck('property_id')->all()
            : [];

        return view('public.properties.index', [
            'properties' => $query->paginate(12)->withQueryString(),
            'categories' => PropertyCategory::active()->ordered()->get(),
            'types' => PropertyType::active()->ordered()->get(),
            'states' => Location::ofType(Location::STATE)->active()->orderBy('name')->get(),
            'listingTypes' => MasterOption::optionsFor('listing_type'),
            'facings' => MasterOption::optionsFor('facing'),
            'furnishings' => MasterOption::optionsFor('furnishing'),
            'amenities' => PropertyAmenity::active()->ordered()->get(),
            'favoriteIds' => $favoriteIds,
        ]);
    }

    /** Public property detail — NEVER loads or exposes seller personal info or private documents. */
    public function propertyShow(string $slug): View
    {
        $property = Property::publiclyVisible()
            ->where('slug', $slug)
            ->with(['category', 'type', 'location.state', 'location.district', 'location.city', 'location.locality', 'amenities', 'images', 'videos'])
            ->firstOrFail();

        $property->increment('views_count');

        $similar = Property::publiclyVisible()
            ->where('id', '!=', $property->id)
            ->where('category_id', $property->category_id)
            ->with(['images', 'location.city', 'location.state'])
            ->latest('published_at')
            ->limit(4)
            ->get();

        $isFavorite = auth()->check() && PropertyFavorite::where('user_id', auth()->id())->where('property_id', $property->id)->exists();

        return view('public.properties.show', [
            'property' => $property,
            'similar' => $similar,
            'isFavorite' => $isFavorite,
            'contactTimes' => MasterOption::optionsFor('contact_time'),
        ]);
    }

    public function contactShow(): View
    {
        return view('public.contact');
    }

    public function contactSubmit(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'mobile' => ['required', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:191'],
            'subject' => ['required', 'string', 'max:200'],
            'message' => ['required', 'string', 'max:3000'],
        ]);
        $data['ip_address'] = $request->ip();
        ContactMessage::create($data);

        return back()->with('success', 'Thank you! Your message has been received. Our team will contact you shortly.');
    }

    public function faq(): View
    {
        return view('public.faq', ['faqs' => Faq::active()->ordered()->get()]);
    }

    public function page(string $slug): View
    {
        $page = CmsPage::where('slug', $slug)->where('is_active', true)->firstOrFail();

        return view('public.page', compact('page'));
    }
}
