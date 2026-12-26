<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DealClosure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DealController extends Controller
{
    public function index(Request $request): View
    {
        $deals = DealClosure::with(['enquiry:id,enquiry_number', 'property:id,property_code,title', 'buyer:id,name,mobile', 'closer:id,name', 'lostReason:id,name'])
            ->where('is_active', true)
            ->when($request->filled('outcome'), fn ($q) => $q->where('outcome', $request->input('outcome')))
            ->latest('closure_date')
            ->paginate(20)
            ->withQueryString();

        return view('admin.deals.index', compact('deals'));
    }

    public function addPayment(Request $request, DealClosure $deal): RedirectResponse
    {
        $data = $request->validate([
            'payment_type' => ['required', 'in:BOOKING,INSTALMENT,FINAL,COMMISSION'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'payment_date' => ['required', 'date'],
            'payment_mode' => ['nullable', 'string', 'max:30'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);
        $deal->payments()->create($data + ['recorded_by' => $request->user()->id]);

        return back()->with('success', 'Payment recorded.');
    }
}
