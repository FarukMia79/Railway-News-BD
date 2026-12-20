<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Message;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

/**
 * Contact-form inbox (admin + editor).
 */
class MessageController extends Controller
{
    public function index(Request $request)
    {
        $query = Message::latest();

        if ($request->status === 'unread') {
            $query->where('is_read', false);
        } elseif ($request->status === 'read') {
            $query->where('is_read', true);
        }

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('email', 'like', "%{$s}%")
                  ->orWhere('subject', 'like', "%{$s}%");
            });
        }

        $result = $this->paginated($query->paginate(10), fn ($m) => $this->map($m, false));

        $result['stats'] = [
            'total'  => Message::count(),
            'unread' => Message::where('is_read', false)->count(),
        ];

        return response()->json($result);
    }

    /**
     * Opening a message marks it as read.
     */
    public function show(string $id)
    {
        $message = Message::findOrFail($id);

        if (!$message->is_read) {
            $message->update(['is_read' => true]);
        }

        return response()->json(['data' => $this->map($message, true)]);
    }

    public function markRead(Request $request, string $id)
    {
        $data = $request->validate(['is_read' => 'required|boolean']);

        $message = Message::findOrFail($id);
        $message->update(['is_read' => $data['is_read']]);

        return response()->json(['message' => 'Updated', 'is_read' => $message->is_read]);
    }

    public function reply(Request $request, string $id)
    {
        $data = $request->validate(['body' => 'required|string|max:5000']);

        $message = Message::findOrFail($id);

        try {
            Mail::raw($data['body'], function ($mail) use ($message) {
                $mail->to($message->email, $message->name)
                     ->subject('Re: ' . $message->subject);
            });
        } catch (\Throwable $e) {
            report($e);
            return response()->json(['message' => 'ইমেইল পাঠানো যায়নি। .env এ MAIL সেটিংস ঠিক আছে কিনা দেখুন।'], 500);
        }

        $message->update(['replied_at' => now(), 'is_read' => true]);

        ActivityLog::record('message.replied', 'message', $message->id, $message->subject);

        return response()->json(['message' => 'Reply sent', 'replied_at' => $message->replied_at->toIso8601String()]);
    }

    public function destroy(string $id)
    {
        Message::findOrFail($id)->delete();

        return response()->json(['message' => 'Message deleted']);
    }

    private function map(Message $m, bool $full): array
    {
        return [
            'id'         => $m->id,
            'name'       => $m->name,
            'email'      => $m->email,
            'phone'      => $m->phone,
            'subject'    => $m->subject,
            'body'       => $full ? $m->body : mb_substr($m->body, 0, 140),
            'is_read'    => $m->is_read,
            'replied_at' => $m->replied_at?->toIso8601String(),
            'ip_address' => $m->ip_address,
            'created_at' => $m->created_at->toIso8601String(),
        ];
    }
}
