<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Comment;
use Illuminate\Http\Request;

/**
 * Comment moderation (admin + editor).
 */
class CommentController extends Controller
{
    public function index(Request $request)
    {
        $query = Comment::with('news:id,title')->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('news_id')) {
            $query->where('news_id', $request->news_id);
        }

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('body', 'like', "%{$s}%")
                  ->orWhere('email', 'like', "%{$s}%");
            });
        }

        $result = $this->paginated($query->paginate(10), fn ($c) => [
            'id'         => $c->id,
            'news_id'    => $c->news_id,
            'news_title' => $c->news->title ?? 'মুছে ফেলা খবর',
            'name'       => $c->name,
            'email'      => $c->email,
            'body'       => $c->body,
            'status'     => $c->status,
            'is_read'    => (bool) $c->is_read,
            'ip_address' => $c->ip_address,
            'created_at' => $c->created_at->toIso8601String(),
        ]);

        $result['stats'] = [
            'total'    => Comment::count(),
            'pending'  => Comment::where('status', 'pending')->count(),
            'approved' => Comment::where('status', 'approved')->count(),
            'spam'     => Comment::where('status', 'spam')->count(),
            'today'    => Comment::whereDate('created_at', today())->count(),
        ];

        return response()->json($result);
    }

    public function show(string $id)
    {
        $c = Comment::with('news:id,title')->findOrFail($id);
        if (!$c->is_read) {
            $c->update(['is_read' => true]);
        }

        return response()->json([
            'data' => [
                'id'         => $c->id,
                'news_id'    => $c->news_id,
                'news_title' => $c->news->title ?? 'মুছে ফেলা খবর',
                'name'       => $c->name,
                'email'      => $c->email,
                'body'       => $c->body,
                'status'     => $c->status,
                'is_read'    => true,
                'ip_address' => $c->ip_address,
                'created_at' => $c->created_at->toIso8601String(),
            ],
        ]);
    }

    public function updateStatus(Request $request, string $id)
    {
        $data = $request->validate(['status' => 'required|in:pending,approved,spam']);

        $comment = Comment::findOrFail($id);
        $comment->update(['status' => $data['status'], 'is_read' => true]);

        ActivityLog::record('comment.' . $data['status'], 'comment', $comment->id, mb_substr($comment->body, 0, 80));

        return response()->json(['message' => 'Comment updated', 'status' => $comment->status]);
    }

    public function destroy(string $id)
    {
        $comment = Comment::findOrFail($id);
        ActivityLog::record('comment.deleted', 'comment', $comment->id, mb_substr($comment->body, 0, 80));
        $comment->delete();

        return response()->json(['message' => 'Comment deleted']);
    }

    /**
     * Bulk approve / spam / delete.
     */
    public function bulk(Request $request)
    {
        $data = $request->validate([
            'ids'    => 'required|array|min:1',
            'ids.*'  => 'integer',
            'action' => 'required|in:approve,spam,delete',
        ]);

        $query = Comment::whereIn('id', $data['ids']);

        match ($data['action']) {
            'approve' => $query->update(['status' => 'approved']),
            'spam'    => $query->update(['status' => 'spam']),
            'delete'  => $query->delete(),
        };

        ActivityLog::record('comment.bulk_' . $data['action'], 'comment', null, count($data['ids']) . 'টি মন্তব্য');

        return response()->json(['message' => 'Done']);
    }
}
