<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class MessageController extends Controller
{
    public function __construct(protected AuditLogger $audit)
    {
    }

    public function index(): View
    {
        return view('admin.messages', [
            'messages' => ContactMessage::latest()->paginate(15),
            'unreadCount' => ContactMessage::where('read', false)->count(),
        ]);
    }

    public function show(ContactMessage $message): View
    {
        if (!$message->read) {
            $message->update(['read' => true]);
        }

        return view('admin.message-show', ['message' => $message]);
    }

    public function destroy(ContactMessage $message): RedirectResponse
    {
        $message->delete();
        $this->audit->log('message_deleted', 'ContactMessage', $message->id);

        return back()->with('success', 'Message supprimé.');
    }
}
