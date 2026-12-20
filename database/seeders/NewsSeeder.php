<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Division;
use App\Models\News;
use App\Models\SubCategory;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * 30 dummy railway news (3 per category) spread over the last ~5 weeks,
 * with random views, tags, reporters, breaking/slider flags and a few drafts.
 * All text is generic placeholder content - replace with real news from the admin panel.
 * A colourful placeholder image is generated for every news (needs PHP GD).
 */
class NewsSeeder extends Seeder
{
    /** category slug => gradient colours used for the generated placeholder images */
    private const COLORS = [
        'railway-news'      => ['#143478', '#3b82f6'],
        'train-schedule'    => ['#0f766e', '#2dd4bf'],
        'tickets-fare'      => ['#7f1d1d', '#ef4444'],
        'stations'          => ['#14532d', '#4ade80'],
        'safety'            => ['#9a3412', '#fb923c'],
        'projects'          => ['#1e3a8a', '#60a5fa'],
        'festival-travel'   => ['#831843', '#f472b6'],
        'rail-technology'   => ['#4c1d95', '#a78bfa'],
        'international-rail' => ['#064e3b', '#34d399'],
        'travel'            => ['#78350f', '#fbbf24'],
    ];

    public function run(): void
    {
        mt_srand(2026); // same dummy data on every machine

        $authors     = User::pluck('id')->all();
        $divisionIds = Division::pluck('id')->all();
        $tagIds      = Tag::pluck('id')->all();

        if (!$authors) {
            return;
        }

        $i = 0;

        foreach ($this->data() as $categoryName => $items) {
            $category = Category::where('name', $categoryName)->first();
            if (!$category) {
                continue;
            }

            $slugBase = $category->slug;
            $subIds   = SubCategory::where('category_id', $category->id)->pluck('id')->all();
            $bodies   = $this->bodies()[$categoryName] ?? [];

            foreach ($items as $idx => [$title, $slug, $lead, $flags]) {
                $i++;

                if (News::where('slug', $slug)->exists()) {
                    continue;
                }

                $isDraft = str_contains($flags, 'd');
                $content = '<p>' . $lead . '</p>';
                foreach ($bodies as $paragraph) {
                    $content .= '<p>' . $paragraph . '</p>';
                }

                // a few stories "today", the rest spread over the last 5 weeks
                $created = ($i % 8 === 0)
                    ? now()->subMinutes(mt_rand(15, 600))
                    : now()->subDays(mt_rand(1, 34))->subMinutes(mt_rand(0, 1380));

                $news = News::create([
                    'user_id'          => $authors[$i % count($authors)],
                    'category_id'      => $category->id,
                    'sub_category_id'  => $subIds ? $subIds[$idx % count($subIds)] : null,
                    'division_id'      => $divisionIds ? $divisionIds[mt_rand(0, count($divisionIds) - 1)] : null,
                    'title'            => $title,
                    'slug'             => $slug,
                    'content'          => $content,
                    'meta_description' => $lead,
                    'image'            => $this->makeImage($slug, self::COLORS[$slugBase] ?? ['#334155', '#94a3b8'], $i),
                    'status'           => $isDraft ? 'draft' : 'published',
                    'is_breaking'      => str_contains($flags, 'b'),
                    'is_slider'        => str_contains($flags, 's'),
                    'allow_comment'    => true,
                ]);

                $news->forceFill([
                    'views'      => $isDraft ? 0 : mt_rand(150, 12000),
                    'created_at' => $created,
                    'updated_at' => $created,
                ])->saveQuietly();

                if ($tagIds) {
                    shuffle($tagIds);
                    $news->tags()->sync(array_slice($tagIds, 0, mt_rand(2, 3)));
                }
            }
        }
    }

    /** Draw a soft gradient placeholder (480x250) - no external files needed. */
    private function makeImage(string $slug, array $colors, int $seed): ?string
    {
        if (!function_exists('imagecreatetruecolor')) {
            return null;
        }

        $dir = public_path('uploads/news/');
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        $file = "dummy_{$slug}.jpg";
        $path = $dir . $file;

        if (!file_exists($path)) {
            $w = 480;
            $h = 250;
            $im = imagecreatetruecolor($w, $h);

            [$r1, $g1, $b1] = sscanf($colors[0], '#%02x%02x%02x');
            [$r2, $g2, $b2] = sscanf($colors[1], '#%02x%02x%02x');

            for ($y = 0; $y < $h; $y++) {
                $t = $y / ($h - 1);
                $c = imagecolorallocate(
                    $im,
                    (int) ($r1 + ($r2 - $r1) * $t),
                    (int) ($g1 + ($g2 - $g1) * $t),
                    (int) ($b1 + ($b2 - $b1) * $t)
                );
                imageline($im, 0, $y, $w, $y, $c);
            }

            imagealphablending($im, true);

            // simple "rail track" lines at the bottom
            $rail = imagecolorallocatealpha($im, 255, 255, 255, 90);
            imagesetthickness($im, 3);
            imageline($im, 0, 190, $w, 160, $rail);
            imageline($im, 0, 230, $w, 190, $rail);
            for ($x = 20; $x < $w; $x += 40) {
                imageline($im, $x, 232 - (int) ($x * 0.07), $x + 14, 162 - (int) ($x * 0.0) + 8, $rail);
            }

            for ($k = 0; $k < 5; $k++) {
                $cx  = (int) (abs(sin($seed * 1.7 + $k * 2.3)) * $w);
                $cy  = (int) (abs(cos($seed * 2.9 + $k * 1.3)) * 140);
                $rad = 30 + (int) (abs(sin($seed + $k)) * 70);
                $col = imagecolorallocatealpha($im, 255, 255, 255, 114 + $k * 2);
                imagefilledellipse($im, $cx, $cy, $rad * 2, $rad * 2, $col);
            }

            imagejpeg($im, $path, 85);
            imagedestroy($im);
        }

        return 'uploads/news/' . $file;
    }

    /** flags: b = breaking, s = slider, d = draft */
    private function data(): array
    {
        return [
            'রেলওয়ে খবর' => [
                ['যাত্রীসেবা উন্নয়নে রেলওয়ের নতুন কর্মপরিকল্পনা ঘোষণা', 'railway-passenger-service-action-plan',
                    'যাত্রীসেবার মান বাড়াতে নতুন কর্মপরিকল্পনা হাতে নিয়েছে রেল কর্তৃপক্ষ। পরিকল্পনায় সময়ানুবর্তিতা, পরিচ্ছন্নতা ও তথ্যসেবা উন্নত করার বিষয়ে গুরুত্ব দেওয়া হয়েছে।', 'bs'],
                ['রেলের মাঠপর্যায়ের কর্মকর্তাদের নিয়ে মাসিক সমন্বয় সভা', 'railway-monthly-coordination-meeting',
                    'বিভিন্ন বিভাগের কর্মকর্তাদের নিয়ে মাসিক সমন্বয় সভা অনুষ্ঠিত হয়েছে। সভায় চলমান কাজের অগ্রগতি ও সামনের চ্যালেঞ্জ নিয়ে বিস্তারিত আলোচনা হয়।', 's'],
                ['রেলওয়েতে নতুন নিয়োগ কার্যক্রমের প্রস্তুতি শুরু', 'railway-new-recruitment-preparation',
                    'শূন্য পদ পূরণে নতুন নিয়োগ কার্যক্রমের প্রস্তুতি শুরু হয়েছে বলে জানিয়েছে সংশ্লিষ্ট সূত্র। আবেদনের সময়সীমা ও নিয়ম শিগগিরই জানানো হবে।', ''],
            ],
            'ট্রেনের সময়সূচি' => [
                ['শীতকালীন সময়সূচিতে কয়েকটি আন্তঃনগর ট্রেনের সময় পরিবর্তন', 'winter-schedule-intercity-time-change',
                    'শীতের কুয়াশা ও নিরাপত্তার কথা বিবেচনায় কয়েকটি আন্তঃনগর ট্রেনের সময়সূচিতে সাময়িক পরিবর্তন আনা হয়েছে। যাত্রীদের যাত্রার আগে হালনাগাদ সময়সূচি দেখে নিতে বলা হয়েছে।', 'b'],
                ['কমিউটার ট্রেনের চলাচল বাড়ানোর দাবি যাত্রীদের', 'commuter-train-frequency-demand',
                    'নিত্যযাত্রীরা কমিউটার ট্রেনের ট্রিপ বাড়ানোর দাবি জানিয়েছেন। তাঁদের মতে, অফিস সময়ে ট্রেনে প্রচণ্ড ভিড় হয় এবং বাড়তি ট্রিপ চালু হলে সমস্যা অনেকটা কমবে।', ''],
                ['যাত্রার আগে ট্রেনের লাইভ অবস্থান জানার সহজ উপায়', 'how-to-check-live-train-status',
                    'যাত্রার আগে মোবাইল ফোনেই ট্রেনের সম্ভাব্য সময় ও অবস্থান জানার কয়েকটি সহজ উপায় রয়েছে। এতে স্টেশনে অযথা অপেক্ষার সময় কমে আসে।', ''],
            ],
            'টিকেট ও ভাড়া' => [
                ['অনলাইনে ট্রেনের টিকেট কাটার ধাপে ধাপে নির্দেশিকা', 'online-train-ticket-step-by-step',
                    'ঘরে বসেই মোবাইল অ্যাপ বা ওয়েবসাইট থেকে ট্রেনের টিকেট কাটা যায়। নিবন্ধন, আসন বাছাই ও মূল্য পরিশোধের ধাপগুলো সংক্ষেপে জেনে নিন।', 's'],
                ['টিকেট কালোবাজারি রোধে নজরদারি জোরদারের নির্দেশ', 'ticket-black-marketing-monitoring',
                    'টিকেট কালোবাজারি ঠেকাতে স্টেশন ও কাউন্টারে নজরদারি বাড়ানোর নির্দেশ দিয়েছে কর্তৃপক্ষ। যাত্রীদের অনুমোদিত মাধ্যম ছাড়া টিকেট না কেনার পরামর্শ দেওয়া হয়েছে।', 'b'],
                ['শিক্ষার্থী ও বয়স্ক যাত্রীদের জন্য ভাড়া ছাড়ের নিয়ম', 'student-senior-fare-discount-rules',
                    'নির্দিষ্ট শ্রেণির যাত্রীদের জন্য ভাড়ায় বিশেষ ছাড়ের ব্যবস্থা রয়েছে। কীভাবে এই সুবিধা পাওয়া যাবে এবং কোন কাগজপত্র লাগবে তা এখানে জানানো হলো।', ''],
            ],
            'স্টেশন' => [
                ['রেলস্টেশনে যাত্রী ছাউনি ও বসার ব্যবস্থা সম্প্রসারণ', 'station-waiting-shed-expansion',
                    'যাত্রীদের ভোগান্তি কমাতে বেশ কয়েকটি স্টেশনে ছাউনি ও বসার জায়গা বাড়ানোর কাজ চলছে। প্রবীণ ও নারী যাত্রীদের জন্য আলাদা ব্যবস্থার কথাও ভাবা হচ্ছে।', ''],
                ['স্টেশন পরিচ্ছন্নতায় বিশেষ অভিযান শুরু', 'station-cleanliness-drive',
                    'স্টেশন ও প্ল্যাটফর্মের পরিচ্ছন্নতা নিশ্চিত করতে বিশেষ অভিযান শুরু হয়েছে। যাত্রীদেরও আবর্জনা নির্দিষ্ট স্থানে ফেলার অনুরোধ জানানো হয়েছে।', 'd'],
                ['স্টেশনে বিনামূল্যে ওয়াইফাই সেবা চালুর পরিকল্পনা', 'station-free-wifi-plan',
                    'গুরুত্বপূর্ণ স্টেশনগুলোতে যাত্রীদের জন্য বিনামূল্যে ওয়াইফাই সেবা চালুর পরিকল্পনা নিয়ে কাজ করছে কর্তৃপক্ষ। প্রাথমিকভাবে বড় স্টেশনে এটি চালু হতে পারে।', 's'],
            ],
            'নিরাপত্তা' => [
                ['লেভেল ক্রসিংয়ে নিরাপত্তা বাড়াতে সচেতনতা কর্মসূচি', 'level-crossing-safety-awareness',
                    'রেলক্রসিং পার হওয়ার সময় সতর্ক থাকার বিষয়ে সচেতনতা কর্মসূচি শুরু হয়েছে। স্থানীয় বাসিন্দা ও চালকদের নিয়ম মেনে চলার আহ্বান জানানো হয়েছে।', 'b'],
                ['রেললাইনের পাশে হাঁটা ও সেলফি তোলা থেকে বিরত থাকার আহ্বান', 'avoid-walking-selfie-on-tracks',
                    'রেললাইনের ওপর হাঁটা বা সেলফি তোলা অত্যন্ত ঝুঁকিপূর্ণ। কর্তৃপক্ষ সবাইকে নিরাপদ দূরত্বে থাকতে এবং ফুটওভারব্রিজ ব্যবহার করতে অনুরোধ করেছে।', ''],
                ['ট্রেনে যাত্রীদের নিজের জিনিসপত্র নিরাপদ রাখার পরামর্শ', 'passenger-luggage-safety-tips',
                    'দূরপাল্লার যাত্রায় মূল্যবান জিনিসপত্র নিরাপদে রাখার কিছু সহজ পরামর্শ রয়েছে। অচেনা কারও দেওয়া খাবার বা পানীয় না নেওয়ার ব্যাপারেও সতর্ক করা হয়েছে।', ''],
            ],
            'উন্নয়ন প্রকল্প' => [
                ['নতুন রেললাইন নির্মাণ প্রকল্পের অগ্রগতি পর্যালোচনা', 'new-rail-line-project-progress-review',
                    'চলমান নতুন রেললাইন প্রকল্পের কাজের অগ্রগতি পর্যালোচনা করা হয়েছে। নির্ধারিত সময়ে কাজ শেষ করতে ঠিকাদারদের তাগিদ দেওয়া হয়েছে।', 's'],
                ['ডাবল লাইন সম্প্রসারণে জমি অধিগ্রহণ প্রক্রিয়া এগিয়ে চলছে', 'double-line-land-acquisition-progress',
                    'ডাবল লাইন সম্প্রসারণ কাজের জন্য জমি অধিগ্রহণ প্রক্রিয়া ধাপে ধাপে এগিয়ে চলছে। ক্ষতিগ্রস্তদের ন্যায্য ক্ষতিপূরণ নিশ্চিত করার কথা জানিয়েছে কর্তৃপক্ষ।', ''],
                ['সেতু সংস্কারে সাময়িক ধীরগতিতে চলবে কয়েকটি ট্রেন', 'bridge-repair-temporary-slow-speed',
                    'সেতু সংস্কারের কাজের কারণে নির্দিষ্ট অংশে সাময়িকভাবে ট্রেনের গতি কমিয়ে চালানো হবে। এতে সময়সূচিতে সামান্য প্রভাব পড়তে পারে।', 'd'],
            ],
            'ঈদ যাত্রা' => [
                ['ঈদ যাত্রায় অগ্রিম টিকেট বিক্রির সময়সূচি ও নিয়ম', 'eid-advance-ticket-schedule-rules',
                    'ঈদের আগে ঘরমুখো মানুষের জন্য অগ্রিম টিকেট বিক্রির সময়সূচি ও নিয়ম জানিয়েছে কর্তৃপক্ষ। একজন যাত্রী কতটি টিকেট কিনতে পারবেন সে বিষয়েও নির্দেশনা রয়েছে।', 'b'],
                ['ঈদ স্পেশাল ট্রেন চালুর প্রস্তুতি সম্পন্ন', 'eid-special-train-preparation-complete',
                    'বাড়তি যাত্রীর চাপ সামলাতে ঈদ স্পেশাল ট্রেন চালুর প্রস্তুতি সম্পন্ন হয়েছে। বাড়তি কোচ সংযোজন ও স্টেশনে বাড়তি জনবল মোতায়েনের কথা জানানো হয়েছে।', 's'],
                ['ঈদের ভিড়ে নিরাপদে ট্রেনে ভ্রমণের ১০ পরামর্শ', 'eid-rush-safe-train-travel-tips',
                    'ঈদের ভিড়ে ট্রেনে ভ্রমণের সময় যাত্রীরা কীভাবে নিরাপদ ও স্বস্তিতে থাকতে পারেন, তার কিছু কার্যকর পরামর্শ এখানে তুলে ধরা হলো।', ''],
            ],
            'রেল প্রযুক্তি' => [
                ['ডিজিটাল সিগন্যালিং ব্যবস্থার পরিকল্পনা নিয়ে আলোচনা', 'digital-signalling-plan-discussion',
                    'আধুনিক ডিজিটাল সিগন্যালিং ব্যবস্থা চালুর পরিকল্পনা নিয়ে বিশেষজ্ঞদের সঙ্গে আলোচনা হয়েছে। এতে দুর্ঘটনার ঝুঁকি কমবে বলে আশা করা হচ্ছে।', ''],
                ['নতুন কোচ ও লোকোমোটিভ সংযোজনের প্রক্রিয়া চলছে', 'new-coach-locomotive-induction-process',
                    'বহরে নতুন কোচ ও লোকোমোটিভ যুক্ত করার প্রক্রিয়া চলছে। এতে যাত্রীসেবার মান বাড়বে এবং পুরোনো কোচের ওপর চাপ কমবে।', 'b'],
                ['মোবাইল অ্যাপে যাত্রীদের জন্য নতুন সুবিধা যুক্ত হওয়ার আভাস', 'mobile-app-new-features-passengers',
                    'যাত্রীদের সুবিধার্থে মোবাইল অ্যাপে নতুন কিছু ফিচার যুক্ত করার আভাস পাওয়া গেছে। এর মধ্যে রয়েছে সহজ টিকেট ফেরত ও ট্রেনের অবস্থান জানার সুবিধা।', 's'],
            ],
            'আন্তর্জাতিক রেল' => [
                ['প্রতিবেশী দেশের সঙ্গে আন্তঃদেশীয় ট্রেন সংযোগের আলোচনা', 'cross-border-train-connection-discussion',
                    'প্রতিবেশী দেশের সঙ্গে আন্তঃদেশীয় ট্রেন সংযোগ আরও সহজ করার বিষয়ে আলোচনা চলছে। বাণিজ্য ও ভ্রমণ সহজ হওয়ার সম্ভাবনার কথা বলছেন সংশ্লিষ্টরা।', ''],
                ['বিশ্বের দ্রুতগতির ট্রেন প্রযুক্তি: এক নজরে', 'world-high-speed-train-technology-overview',
                    'বিশ্বের বিভিন্ন দেশে দ্রুতগতির ট্রেন প্রযুক্তি কীভাবে কাজ করে এবং এর সুবিধা কী, তা সংক্ষেপে তুলে ধরা হয়েছে এই প্রতিবেদনে।', 's'],
                ['আঞ্চলিক রেল সহযোগিতায় নতুন সম্ভাবনা নিয়ে সেমিনার', 'regional-rail-cooperation-seminar',
                    'আঞ্চলিক রেল সহযোগিতা বাড়ানোর সম্ভাবনা নিয়ে আয়োজিত সেমিনারে বিশেষজ্ঞরা নিজেদের মতামত তুলে ধরেছেন।', ''],
            ],
            'ভ্রমণ' => [
                ['ট্রেনে চড়ে ঘুরে আসুন দেশের সবুজ গ্রামীণ জনপদ', 'train-trip-green-countryside',
                    'ট্রেনের জানালার পাশে বসে সবুজ মাঠ আর নদীর দৃশ্য দেখার অভিজ্ঞতাই আলাদা। ছুটিতে পরিবার নিয়ে ট্রেনভ্রমণের কয়েকটি আদর্শ গন্তব্য জেনে নিন।', 's'],
                ['প্রথমবার ট্রেনে ভ্রমণ করছেন? জেনে নিন প্রয়োজনীয় টিপস', 'first-time-train-travel-tips',
                    'প্রথমবার ট্রেনে ভ্রমণের আগে টিকেট, স্টেশনে পৌঁছানোর সময় এবং ব্যাগ গোছানোর বিষয়ে কিছু প্রয়োজনীয় পরামর্শ রইল।', ''],
                ['শীতের ছুটিতে ট্রেনে ভ্রমণের সেরা গন্তব্যগুলো', 'winter-holiday-train-destinations',
                    'শীতের ছুটিতে ট্রেনে চড়ে ঘুরে আসার মতো কিছু জনপ্রিয় গন্তব্য এবং সেখানে যাওয়ার সহজ পরিকল্পনা নিয়ে এই লেখা।', 'd'],
            ],
        ];
    }

    /** two filler paragraphs per category (dummy text) */
    private function bodies(): array
    {
        $generic = [
            'সংশ্লিষ্ট কর্মকর্তারা জানিয়েছেন, যাত্রীদের ভোগান্তি কমাতে ধাপে ধাপে বিভিন্ন পদক্ষেপ নেওয়া হচ্ছে। বিষয়টি নিয়মিত পর্যবেক্ষণ করা হচ্ছে এবং প্রয়োজনে নতুন সিদ্ধান্ত যুক্ত করা হবে।',
            'নিয়মিত যাত্রীরা উদ্যোগটিকে স্বাগত জানিয়েছেন। তাঁদের মতে, পরিকল্পনা অনুযায়ী কাজ এগোলে দীর্ঘদিনের সমস্যার স্থায়ী সমাধান সম্ভব। বিস্তারিত তথ্য পেতে রেলওয়ে নিউজ বিডির সঙ্গে থাকুন।',
        ];

        $map = [];
        foreach (['রেলওয়ে খবর', 'ট্রেনের সময়সূচি', 'টিকেট ও ভাড়া', 'স্টেশন', 'নিরাপত্তা', 'উন্নয়ন প্রকল্প', 'ঈদ যাত্রা', 'রেল প্রযুক্তি', 'আন্তর্জাতিক রেল', 'ভ্রমণ'] as $name) {
            $map[$name] = $generic;
        }
        return $map;
    }
}
