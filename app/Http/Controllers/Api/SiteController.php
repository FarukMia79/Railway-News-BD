<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Advertisement;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Division;
use App\Models\Message;
use App\Models\News;
use App\Models\Photo;
use App\Models\Setting;
use App\Models\Video;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Public (no login) endpoints used by the website and the login page.
 */
class SiteController extends Controller
{
    /**
     * Site settings (name, logo, theme colors, contact, social ...) + navigation + breaking news.
     */
    public function site()
    {
        $menu = Category::with(['subCategories' => function ($q) {
                $q->where('status', 'active')->select('id', 'category_id', 'name', 'slug');
            }])
            ->where('status', 'active')
            ->orderBy('id')
            ->get(['id', 'name', 'slug']);

        $divisions = Division::where('status', 'active')
            ->orderBy('id')
            ->get(['id', 'name', 'slug']);

        $breaking = News::where('status', 'published')
            ->where('is_breaking', true)
            ->latest()
            ->limit(10)
            ->get(['id', 'title', 'slug']);

        return response()->json([
            'settings'  => Setting::publicData(),
            'menu'      => $menu,
            'divisions' => $divisions,
            'breaking'  => $breaking,
            'ads'       => $this->ads(),
        ]);
    }

    // =====================================================================
    //  Home page
    // =====================================================================

    public function home()
    {
        $slider = $this->published()->where('is_slider', true)->latest()->limit(5)->get();
        if ($slider->isEmpty()) {
            $slider = $this->published()->latest()->limit(5)->get();
        }

        $latest  = $this->published()->latest()->limit(20)->get();
        $popular = $this->published()->orderByDesc('views')->limit(10)->get();

        $featured = $this->published()->where('is_breaking', true)->latest()->first() ?? $latest->first();

        // one block per category that has news
        $sections = [];
        $categories = Category::where('status', 'active')->orderBy('id')->get(['id', 'name', 'slug']);
        foreach ($categories as $c) {
            $items = $this->published()->where('category_id', $c->id)->latest()->orderByDesc('id')->limit(9)->get();
            if ($items->isEmpty()) {
                continue;
            }
            $sections[] = [
                'id'    => $c->id,
                'name'  => $c->name,
                'slug'  => $c->slug ?: (string) $c->id,
                'items' => $items->map(fn ($n, $i) => $this->card($n, $i === 0))->values(),
            ];
            if (count($sections) >= 12) {
                break;
            }
        }

        $photos = Photo::where('status', 'active')->latest()->limit(8)->get()->map(fn ($p) => [
            'id'        => $p->id,
            'image'     => url($p->image),
            'caption'   => $p->caption,
        ]);

        $videos = Video::where('status', 'published')->latest()->limit(6)->get(['id', 'title', 'video_id', 'video_url']);

        return response()->json([
            'slider'   => $slider->map(fn ($n) => $this->card($n))->values(),
            'latest'   => $latest->map(fn ($n) => $this->card($n))->values(),
            'popular'  => $popular->map(fn ($n) => $this->card($n))->values(),
            'featured' => $featured ? $this->card($featured, true) : null,
            'sections' => $sections,
            'photos'   => $photos,
            'videos'   => $videos,
            'ads'      => $this->ads(),
        ]);
    }

    /**
     * Latest / popular tabs + ads for the right column of inner pages.
     */
    public function sidebar()
    {
        return response()->json([
            'latest'  => $this->published()->latest()->limit(8)->get()->map(fn ($n) => $this->card($n))->values(),
            'popular' => $this->published()->orderByDesc('views')->limit(8)->get()->map(fn ($n) => $this->card($n))->values(),
            'ads'     => $this->ads(),
        ]);
    }

    // =====================================================================
    //  Category page + search + old news by date
    // =====================================================================

    public function listing(Request $request)
    {
        $request->validate([
            'category' => 'nullable|string|max:150',
            'division' => 'nullable|string|max:150',
            'q'        => 'nullable|string|max:100',
            'date'     => 'nullable|date',
        ]);

        $query    = $this->published();
        $category = null;
        $division = null;

        if ($request->filled('category')) {
            $slug = $request->category;
            $c = Category::where('slug', $slug)
                ->orWhere('id', is_numeric($slug) ? (int) $slug : 0)
                ->first();

            if (!$c) {
                return response()->json(['message' => 'Category not found'], 404);
            }
            $category = ['id' => $c->id, 'name' => $c->name, 'slug' => $c->slug ?: (string) $c->id];
            $query->where('category_id', $c->id);
        }

        if ($request->filled('division')) {
            $slug = $request->division;
            $d = Division::where('slug', $slug)
                ->orWhere('id', is_numeric($slug) ? (int) $slug : 0)
                ->first();

            if (!$d) {
                return response()->json(['message' => 'Division not found'], 404);
            }
            $division = ['id' => $d->id, 'name' => $d->name, 'slug' => $d->slug ?: (string) $d->id];
            $query->where('division_id', $d->id);
        }

        if ($request->filled('q')) {
            $term = $request->q;
            $query->where(function ($q) use ($term) {
                $q->where('title', 'like', "%{$term}%")
                  ->orWhere('content', 'like', "%{$term}%");
            });
        }

        if ($request->filled('date')) {
            $query->whereDate('created_at', $request->date);
        }

        $result = $this->paginated($query->latest()->paginate(12), fn ($n) => $this->card($n, true));
        $result['category'] = $category;
        $result['division'] = $division;

        return response()->json($result);
    }

    // =====================================================================
    //  News details
    // =====================================================================

    public function show(Request $request, string $slug)
    {
        $news = $this->published()
            ->with(['user:id,name,image', 'tags:id,name,slug'])
            ->where(function ($q) use ($slug) {
                $q->where('slug', $slug)->orWhere('id', is_numeric($slug) ? (int) $slug : 0);
            })
            ->first();

        if (!$news) {
            return response()->json(['message' => 'News not found'], 404);
        }

        // count one view per visitor per 30 minutes
        if (Cache::add("news_view:{$news->id}:{$request->ip()}", 1, now()->addMinutes(30))) {
            News::where('id', $news->id)->increment('views');
            $news->views++;
        }

        $related = $this->published()
            ->where('category_id', $news->category_id)
            ->where('id', '!=', $news->id)
            ->latest()
            ->limit(6)
            ->get()
            ->map(fn ($n) => $this->card($n))
            ->values();

        $comments = $news->allow_comment
            ? Comment::where('news_id', $news->id)->where('status', 'approved')->latest()->limit(50)->get()
                ->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'body' => $c->body, 'created_at' => $c->created_at->toIso8601String()])
            : [];

        return response()->json([
            'data' => array_merge($this->card($news), [
                'content'       => $this->cleanHtml($news->content),
                'updated_at'    => $news->updated_at->toIso8601String(),
                'allow_comment' => (bool) $news->allow_comment,
                'reporter'      => [
                    'name'  => $news->user->name ?? '',
                    'image' => ($news->user && $news->user->image) ? url($news->user->image) : null,
                ],
                'tags'          => $news->tags->map(fn ($t) => ['id' => $t->id, 'name' => $t->name])->values(),
            ]),
            'related'  => $related,
            'comments' => $comments,
        ]);
    }

    /**
     * Count one page view of a published news (kept for API clients).
     */
    public function trackView(string $id)
    {
        News::where('id', $id)->where('status', 'published')->increment('views');

        return response()->noContent();
    }

    // =====================================================================
    //  Forms
    // =====================================================================

    /**
     * Contact form -> admin inbox.
     */
    public function contact(Request $request)
    {
        $data = $request->validate([
            'name'    => 'required|string|max:100',
            'email'   => 'required|email|max:150',
            'phone'   => 'nullable|string|max:30',
            'subject' => 'required|string|max:150',
            'body'    => 'required|string|max:3000',
        ]);

        $data['ip_address'] = $request->ip();
        Message::create($data);

        return response()->json(['message' => 'আপনার বার্তা পাঠানো হয়েছে। ধন্যবাদ!'], 201);
    }

    /**
     * Reader comment -> goes to moderation (pending).
     */
    public function comment(Request $request)
    {
        $data = $request->validate([
            'news_id' => 'required|integer|exists:news,id',
            'name'    => 'required|string|max:100',
            'email'   => 'nullable|email|max:150',
            'body'    => 'required|string|max:1000',
        ]);

        $news = News::findOrFail($data['news_id']);

        if ($news->status !== 'published' || !$news->allow_comment) {
            return response()->json(['message' => 'এই খবরে মন্তব্য করা যাবে না।'], 403);
        }

        $data['status']     = 'pending';
        $data['ip_address'] = $request->ip();
        Comment::create($data);

        return response()->json(['message' => 'আপনার মন্তব্য অনুমোদনের জন্য জমা হয়েছে।'], 201);
    }

    // =====================================================================
    //  helpers
    // =====================================================================

    private function published()
    {
        return News::with('category:id,name,slug')->where('status', 'published');
    }

    private function card(News $n, bool $excerpt = false): array
    {
        $card = [
            'id'         => $n->id,
            'title'      => $n->title,
            'slug'       => $n->slug ?: (string) $n->id,
            'image'      => $n->image ? url($n->image) : null,
            'category'   => $n->category
                ? ['name' => $n->category->name, 'slug' => $n->category->slug ?: (string) $n->category->id]
                : null,
            'views'      => (int) $n->views,
            'created_at' => $n->created_at->toIso8601String(),
        ];

        if ($excerpt) {
            $text = $n->meta_description ?: $n->content;
            $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $text))));
            $card['excerpt'] = Str::limit($text, 230);
        }

        return $card;
    }

    /** Active ads (inside their date range, with an image) grouped by placement. */
    private function ads(): array
    {
        $today = today()->toDateString();

        $rows = Advertisement::where('status', 'active')
            ->whereNotNull('image')
            ->where(function ($q) use ($today) {
                $q->whereNull('start_date')->orWhere('start_date', '<=', $today);
            })
            ->where(function ($q) use ($today) {
                $q->whereNull('end_date')->orWhere('end_date', '>=', $today);
            })
            ->latest()
            ->get();

        $out = ['header' => [], 'sidebar' => [], 'content_top' => [], 'content_bottom' => []];
        foreach ($rows as $ad) {
            if (!isset($out[$ad->placement])) {
                continue;
            }
            $out[$ad->placement][] = [
                'id'    => $ad->id,
                'name'  => $ad->client_name,
                'url'   => $ad->target_url,
                'image' => url($ad->image),
            ];
        }

        return $out;
    }

    /**
     * Strip scripts, event handlers and javascript: links from admin written HTML.
     */
    private function cleanHtml(?string $html): string
    {
        if (!$html || trim($html) === '') {
            return '';
        }

        $prev = libxml_use_internal_errors(true);
        $dom  = new \DOMDocument('1.0', 'UTF-8');
        $dom->loadHTML('<?xml encoding="utf-8"?><div>' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        foreach (['script', 'style', 'iframe', 'object', 'embed', 'form', 'link', 'meta', 'base'] as $tag) {
            foreach (iterator_to_array($dom->getElementsByTagName($tag)) as $node) {
                $node->parentNode?->removeChild($node);
            }
        }

        foreach ((new \DOMXPath($dom))->query('//*') as $el) {
            foreach (iterator_to_array($el->attributes) as $attr) {
                $name = strtolower($attr->name);
                $val  = strtolower(trim($attr->value));

                if (str_starts_with($name, 'on') || $name === 'style') {
                    $el->removeAttribute($attr->name);
                } elseif (in_array($name, ['href', 'src', 'xlink:href'], true)
                    && preg_match('/^(javascript|vbscript|data):/i', $val)
                    && !str_starts_with($val, 'data:image/')) {
                    $el->removeAttribute($attr->name);
                }
            }
        }

        $root = $dom->getElementsByTagName('div')->item(0);
        if (!$root) {
            return '';
        }

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $dom->saveHTML($child);
        }

        return $out;
    }
}
