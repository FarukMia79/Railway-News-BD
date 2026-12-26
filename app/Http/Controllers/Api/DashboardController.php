<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Advertisement;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Message;
use App\Models\News;
use App\Models\Photo;
use App\Models\Poll;
use App\Models\Tag;
use App\Models\User;
use App\Models\Video;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * Everything the admin dashboard needs in one request.
     * Reporters only see statistics of their own news.
     */
    public function index(Request $request)
    {
        $user    = $request->user();
        $isAdmin = $user->role === 'admin';
        $isStaff = in_array($user->role, ['admin', 'editor']);

        $month = $request->query('month');
        if ($month && !preg_match('/^\d{4}-\d{2}$/', $month)) {
            $month = null;
        }

        $days = (int) $request->query('days', 14);
        if (!in_array($days, [7, 14, 30, 90, 365], true)) {
            $days = 14;
        }

        // base news query (scoped for reporters)
        $news = fn () => News::query()->when(!$isStaff, fn ($q) => $q->where('user_id', $user->id));

        // ---------- headline numbers ----------
        $totalNews = $news()->count();
        $published = $news()->where('status', 'published')->count();
        $thisMonth = $news()->where('created_at', '>=', now()->startOfMonth())->count();
        $lastMonth = $news()->whereBetween('created_at', [
            now()->subMonthNoOverflow()->startOfMonth(),
            now()->subMonthNoOverflow()->endOfMonth(),
        ])->count();

        $growth = $lastMonth > 0
            ? (int) round((($thisMonth - $lastMonth) / $lastMonth) * 100)
            : ($thisMonth > 0 ? 100 : 0);

        $stats = [
            'total_news'      => $totalNews,
            'published_news'  => $published,
            'draft_news'      => $totalNews - $published,
            'today_news'      => $news()->whereDate('created_at', today())->count(),
            'month_news'      => $thisMonth,
            'month_growth'    => $growth,
            'total_views'     => (int) $news()->sum('views'),
            'breaking_news'   => $news()->where('is_breaking', true)->where('status', 'published')->count(),
            'categories'      => Category::count(),
            'tags'            => Tag::count(),
            'photos'          => Photo::count(),
            'videos'          => Video::count(),
            'active_ads'      => Advertisement::where('status', 'active')->count(),
            'active_polls'    => Poll::where('status', 'active')->count(),
            'pending_comments' => $isStaff ? Comment::where('status', 'pending')->count() : null,
            'total_comments'  => $isStaff ? Comment::count() : null,
            'unread_messages' => $isStaff ? Message::where('is_read', false)->count() : null,
            'total_messages'  => $isStaff ? Message::count() : null,
            'total_users'     => $isAdmin ? User::count() : null,
            'active_users'    => $isAdmin ? User::where('status', 'active')->count() : null,
        ];

        // ---------- visitors & visits chart (by month, 12-month monthly, or N days) ----------
        $chart = [];
        $mode = 'daily';

        if ($month) {
            $monthStart = \Carbon\Carbon::createFromFormat('Y-m', $month)->startOfMonth();
            $monthEnd   = $monthStart->copy()->endOfMonth();
            $daysInMonth = $monthStart->daysInMonth;
            $days = $daysInMonth;

            $map = [];
            try {
                $rows = DB::table('site_visits')
                    ->whereBetween('visit_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
                    ->selectRaw('visit_date as d, COUNT(*) as visitors, COALESCE(SUM(hits), 0) as visits')
                    ->groupBy('d')
                    ->get();

                foreach ($rows as $r) {
                    $map[$r->d] = ['visitors' => (int) $r->visitors, 'visits' => (int) $r->visits];
                }
            } catch (\Throwable $e) {
                // Table not migrated yet
            }

            for ($i = 0; $i < $daysInMonth; $i++) {
                $key = $monthStart->copy()->addDays($i)->toDateString();
                $chart[] = [
                    'date'     => $key,
                    'visitors' => $map[$key]['visitors'] ?? 0,
                    'visits'   => $map[$key]['visits'] ?? 0,
                ];
            }
        } elseif ($days === 365) {
            $mode = 'monthly';
            $start = now()->subMonthsNoOverflow(11)->startOfMonth();
            $map = [];
            try {
                $rows = DB::table('site_visits')
                    ->where('visit_date', '>=', $start->toDateString())
                    ->selectRaw("DATE_FORMAT(visit_date, '%Y-%m') as m, COUNT(*) as visitors, COALESCE(SUM(hits), 0) as visits")
                    ->groupBy('m')
                    ->get();

                foreach ($rows as $r) {
                    $map[$r->m] = ['visitors' => (int) $r->visitors, 'visits' => (int) $r->visits];
                }
            } catch (\Throwable $e) {
                // Table not migrated yet
            }

            for ($i = 0; $i < 12; $i++) {
                $key = $start->copy()->addMonthsNoOverflow($i)->format('Y-m');
                $chart[] = [
                    'date'     => $key . '-01',
                    'visitors' => $map[$key]['visitors'] ?? 0,
                    'visits'   => $map[$key]['visits'] ?? 0,
                ];
            }
        } else {
            $start = now()->subDays($days - 1)->startOfDay();
            $map = [];
            try {
                $rows = DB::table('site_visits')
                    ->where('visit_date', '>=', $start->toDateString())
                    ->selectRaw('visit_date as d, COUNT(*) as visitors, COALESCE(SUM(hits), 0) as visits')
                    ->groupBy('d')
                    ->get();

                foreach ($rows as $r) {
                    $map[$r->d] = ['visitors' => (int) $r->visitors, 'visits' => (int) $r->visits];
                }
            } catch (\Throwable $e) {
                // Table not migrated yet
            }

            for ($i = 0; $i < $days; $i++) {
                $key = $start->copy()->addDays($i)->toDateString();
                $chart[] = [
                    'date'     => $key,
                    'visitors' => $map[$key]['visitors'] ?? 0,
                    'visits'   => $map[$key]['visits'] ?? 0,
                ];
            }
        }

        // ---------- news per category ----------
        $categories = DB::table('news')
            ->join('categories', 'categories.id', '=', 'news.category_id')
            ->when(!$isStaff, fn ($q) => $q->where('news.user_id', $user->id))
            ->select(
                'categories.id',
                'categories.name',
                DB::raw('COUNT(news.id) as total'),
                DB::raw('COALESCE(SUM(news.views), 0) as views')
            )
            ->groupBy('categories.id', 'categories.name')
            ->orderByDesc('total')
            ->limit(8)
            ->get()
            ->map(fn ($c) => [
                'id'    => $c->id,
                'name'  => $c->name,
                'total' => (int) $c->total,
                'views' => (int) $c->views,
            ]);

        // ---------- lists ----------
        $topNews = $news()->with('category:id,name')
            ->where('status', 'published')
            ->orderByDesc('views')
            ->limit(5)
            ->get()
            ->map(fn ($n) => $this->mapNews($n));

        $recentNews = $news()->with(['category:id,name', 'user:id,name,image'])
            ->latest()
            ->limit(6)
            ->get()
            ->map(fn ($n) => $this->mapNews($n));

        $recentComments = $isStaff
            ? Comment::with('news:id,title')->latest()->limit(5)->get()->map(fn ($c) => [
                'id'         => $c->id,
                'name'       => $c->name,
                'body'       => $c->body,
                'status'     => $c->status,
                'news_title' => $c->news->title ?? '—',
                'created_at' => $c->created_at->toIso8601String(),
            ])
            : [];

        $recentMessages = $isStaff
            ? Message::latest()->limit(5)->get()->map(fn ($m) => [
                'id'         => $m->id,
                'name'       => $m->name,
                'subject'    => $m->subject,
                'is_read'    => $m->is_read,
                'created_at' => $m->created_at->toIso8601String(),
            ])
            : [];

        $activities = ActivityLog::with('user:id,name,image')
            ->when(!$isStaff, fn ($q) => $q->where('user_id', $user->id))
            ->latest()
            ->limit(8)
            ->get()
            ->map(fn ($a) => [
                'id'            => $a->id,
                'action'        => $a->action,
                'subject_type'  => $a->subject_type,
                'subject_title' => $a->subject_title,
                'user_name'     => $a->user->name ?? 'সিস্টেম',
                'user_image'    => $this->avatar($a->user),
                'created_at'    => $a->created_at->toIso8601String(),
            ]);

        $topReporters = $isStaff
            ? User::withCount('news as news_count')
                ->withSum('news as views_sum', 'views')
                ->orderByDesc('news_count')
                ->limit(5)
                ->get()
                ->map(fn ($u) => [
                    'id'         => $u->id,
                    'name'       => $u->name,
                    'role'       => $u->role,
                    'image'      => $this->avatar($u),
                    'news_count' => (int) $u->news_count,
                    'views'      => (int) ($u->views_sum ?? 0),
                ])
            : [];

        return response()->json([
            'role'            => $user->role,
            'days'            => $days,
            'mode'            => $mode,
            'month'           => $month,
            'stats'           => $stats,
            'chart'           => $chart,
            'categories'      => $categories,
            'top_news'        => $topNews,
            'recent_news'     => $recentNews,
            'recent_comments' => $recentComments,
            'recent_messages' => $recentMessages,
            'activities'      => $activities,
            'top_reporters'   => $topReporters,
            'generated_at'    => now()->toIso8601String(),
        ]);
    }

    /**
     * Small payload polled by the top-bar notification bell.
     */
    public function notifications(Request $request)
    {
        $user = $request->user();

        if (!in_array($user->role, ['admin', 'editor'], true)) {
            return response()->json(['pending_comments' => 0, 'unread_messages' => 0, 'items' => []]);
        }

        $comments = Comment::with('news:id,title')
            ->where('is_read', false)
            ->latest()
            ->limit(4)
            ->get()
            ->map(fn ($c) => [
                'type'       => 'comment',
                'id'         => $c->id,
                'title'      => $c->name . ' মন্তব্য করেছেন',
                'text'       => $c->body,
                'created_at' => $c->created_at,
            ]);

        $messages = Message::where('is_read', false)
            ->latest()
            ->limit(4)
            ->get()
            ->map(fn ($m) => [
                'type'       => 'message',
                'id'         => $m->id,
                'title'      => $m->name . ' বার্তা পাঠিয়েছেন',
                'text'       => $m->subject,
                'created_at' => $m->created_at,
            ]);

        $items = $comments->concat($messages)
            ->sortByDesc('created_at')
            ->take(6)
            ->values()
            ->map(function ($i) {
                $i['created_at'] = $i['created_at']->toIso8601String();
                return $i;
            });

        return response()->json([
            'pending_comments' => Comment::where('is_read', false)->count(),
            'unread_messages'  => Message::where('is_read', false)->count(),
            'items'            => $items,
        ]);
    }

    private function mapNews(News $n): array
    {
        return [
            'id'            => $n->id,
            'title'         => $n->title,
            'image'         => $n->image ? url($n->image) : null,
            'category'      => $n->category->name ?? '—',
            'status'        => $n->status,
            'views'         => (int) $n->views,
            'is_breaking'   => (bool) $n->is_breaking,
            'reporter_name' => $n->relationLoaded('user') ? ($n->user->name ?? '—') : null,
            'reporter_image' => $n->relationLoaded('user') ? $this->avatar($n->user) : null,
            'created_at'    => $n->created_at->toIso8601String(),
        ];
    }

    private function avatar(?User $user): string
    {
        if ($user && $user->image) {
            return url($user->image);
        }
        return 'https://ui-avatars.com/api/?background=003557&color=fff&name=' . urlencode($user->name ?? 'System');
    }
}
