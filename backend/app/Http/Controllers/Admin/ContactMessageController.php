<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContactMessageController extends Controller
{
    public function index(): View
    {
        return view('admin.contacts.index', ['messages' => ContactMessage::latest('id')->paginate(20)]);
    }

    public function update(Request $request, ContactMessage $contactMessage): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', 'in:NEW,READ,RESPONDED,CLOSED'], 'admin_notes' => ['nullable', 'string', 'max:2000']]);
        $contactMessage->update($data + ['handled_by' => $request->user()->id]);

        return back()->with('success', 'Contact message updated.');
    }
}
