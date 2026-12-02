<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class MessageController extends Controller
{
    public function index(): View
    {
        return view('admin.messages', ['messages' => ContactMessage::latest('id')->paginate(15)]);
    }

    public function read(ContactMessage $message): RedirectResponse
    {
        $message->forceFill(['read_at' => now()])->save();

        return back();
    }

    public function destroy(ContactMessage $message): RedirectResponse
    {
        ActivityLog::record("hapus-pesan-{$message->id}", auth()->id());
        $message->delete();

        return back()->with('status', 'Pesan dihapus.');
    }
}
