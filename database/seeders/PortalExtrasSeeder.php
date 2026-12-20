<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\Advertisement;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Message;
use App\Models\News;
use App\Models\Photo;
use App\Models\Poll;
use App\Models\User;
use App\Models\Video;
use Illuminate\Database\Seeder;

class PortalExtrasSeeder extends Seeder
{
    public function run(): void
    {
        mt_srand(77);

        $this->comments();
        $this->messages();
        $this->activities();
        $this->ads();
        $this->polls();
        $this->videos();
        $this->photos();
    }

    private function photos(): void
    {
        if (Photo::count() > 0) {
            return;
        }

        $adminId = User::where('role', 'admin')->value('id');
        $items   = News::whereNotNull('image')->where('status', 'published')->latest()->limit(6)->get(['title', 'image']);
        if (!$adminId || $items->isEmpty()) {
            return;
        }

        $dir = public_path('uploads/photos/');
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        foreach ($items as $n) {
            // own copy, so deleting a photo never removes the news image
            $name = 'gallery_' . basename($n->image);
            if (is_file(public_path($n->image)) && !is_file($dir . $name)) {
                copy(public_path($n->image), $dir . $name);
            }

            Photo::create([
                'user_id' => $adminId,
                'image'   => 'uploads/photos/' . $name,
                'caption' => $n->title,
                'album'   => 'রেলওয়ে সংগ্রহ',
                'date'    => now()->toDateString(),
                'status'  => 'active',
            ]);
        }
    }

    private function comments(): void
    {
        if (Comment::count() > 0) {
            return;
        }

        $names  = ['রাকিব হাসান', 'ফারহানা ইয়াসমিন', 'মাহমুদুল হক', 'সাদিয়া রহমান', 'আরিফ চৌধুরী', 'তাসনিম আক্তার', 'জাহিদ হোসেন', 'মেহেরুন নেছা'];
        $bodies = [
            'খবরটি পড়ে খুব ভালো লাগলো। এমন উদ্যোগ আরও প্রয়োজন।',
            'তথ্যের জন্য ধন্যবাদ। আশা করি বাস্তবায়নও দ্রুত হবে।',
            'বিষয়টি নিয়ে আরও বিস্তারিত প্রতিবেদন চাই।',
            'সময়োপযোগী সিদ্ধান্ত। সংশ্লিষ্টদের ধন্যবাদ।',
            'আমার এলাকাতেও এমন সুবিধা চালু হলে ভালো হতো।',
            'শুধু ঘোষণা নয়, কাজটি যেন সঠিকভাবে শেষ হয়।',
            'দারুণ খবর! শেয়ার করলাম বন্ধুদের সঙ্গে।',
            'কিনে নিন সস্তায় ফলো করুন এই লিংকে এখনই (স্প্যাম)',
        ];

        $newsIds = News::where('status', 'published')->pluck('id')->all();
        shuffle($newsIds);

        foreach (array_slice($newsIds, 0, 22) as $newsId) {
            for ($k = 0, $n = mt_rand(1, 3); $k < $n; $k++) {
                $r = mt_rand(1, 100);
                $bodyIndex = mt_rand(0, count($bodies) - 1);
                $status = $r <= 55 ? 'approved' : ($r <= 85 ? 'pending' : 'spam');
                if ($bodyIndex === 7) {
                    $status = 'spam';
                }

                $created = now()->subDays(mt_rand(0, 20))->subMinutes(mt_rand(0, 1300));

                $comment = Comment::create([
                    'news_id'    => $newsId,
                    'name'       => $names[mt_rand(0, count($names) - 1)],
                    'email'      => 'reader' . mt_rand(10, 99) . '@example.com',
                    'body'       => $bodies[$bodyIndex],
                    'status'     => $status,
                    'ip_address' => '192.168.1.' . mt_rand(2, 250),
                ]);
                $comment->forceFill(['created_at' => $created, 'updated_at' => $created])->saveQuietly();
            }
        }
    }

    private function messages(): void
    {
        if (Message::count() > 0) {
            return;
        }

        $items = [
            ['রাকিব আহমেদ', 'rakib@example.com', 'বিজ্ঞাপন বিষয়ক প্রস্তাবনা', 'আপনাদের নিউজ পোর্টালে আমাদের কোম্পানির বিজ্ঞাপন দিতে চাই। রেট ও পজিশন সম্পর্কে বিস্তারিত জানালে উপকৃত হব।'],
            ['সাবরিনা ইসলাম', 'sabrina@example.com', 'প্রেস বিজ্ঞপ্তি প্রকাশ প্রসঙ্গে', 'আমাদের সংগঠনের একটি প্রেস বিজ্ঞপ্তি পাঠিয়েছি। অনুগ্রহ করে প্রকাশের ব্যবস্থা করবেন।'],
            ['মোস্তাফিজ রহমান', 'mostafiz@example.com', 'খবরে ভুল তথ্য সংশোধন', 'গতকালের একটি প্রতিবেদনে স্থানের নাম ভুল ছাপা হয়েছে। অনুগ্রহ করে সংশোধন করুন।'],
            ['তাহমিনা খাতুন', 'tahmina@example.com', 'সাংবাদিক হিসেবে কাজের সুযোগ', 'আমি সদ্য স্নাতক শেষ করেছি এবং আপনাদের সঙ্গে কাজ করতে আগ্রহী। সিভি সংযুক্ত করলাম।'],
            ['ইমরান হোসেন', 'imran@example.com', 'ওয়েবসাইট লোড হতে সময় নিচ্ছে', 'মোবাইল থেকে সাইটে ঢুকলে পেজ লোড হতে অনেক সময় লাগছে। বিষয়টি দেখার অনুরোধ রইল।'],
            ['নাজমা পারভীন', 'nazma@example.com', 'ধন্যবাদ ও অভিনন্দন', 'আপনাদের নিয়মিত পাঠক আমি। নিরপেক্ষ সংবাদ পরিবেশনের জন্য ধন্যবাদ।'],
            ['শাহরিয়ার কবির', 'shahriar@example.com', 'ফটো গ্যালারির জন্য ছবি পাঠাতে চাই', 'আমার তোলা কিছু প্রাকৃতিক দৃশ্যের ছবি আছে। কীভাবে পাঠাব জানালে ভালো হয়।'],
            ['লায়লা বেগম', 'laila@example.com', 'বিজ্ঞাপনের বিল সংক্রান্ত', 'গত মাসের বিজ্ঞাপনের বিলের কপি আবার পাঠানোর অনুরোধ করছি।'],
            ['আশরাফুল আলম', 'ashraful@example.com', 'নিউজলেটার সাবস্ক্রিপশন', 'প্রতিদিনের গুরুত্বপূর্ণ খবর ইমেইলে পেতে চাই। কীভাবে সাবস্ক্রাইব করব?'],
            ['সোনিয়া আক্তার', 'sonia@example.com', 'মতামত কলামে লেখা জমা', 'শিক্ষা নিয়ে একটি মতামত লেখা পাঠাতে চাই। লেখার নির্দেশিকা জানাবেন কি?'],
        ];

        foreach ($items as $idx => [$name, $email, $subject, $body]) {
            $created = now()->subHours(($idx * 13) + mt_rand(1, 9));

            $message = Message::create([
                'name'       => $name,
                'email'      => $email,
                'phone'      => '০১৭' . mt_rand(10000000, 99999999),
                'subject'    => $subject,
                'body'       => $body,
                'is_read'    => $idx >= 4,
                'ip_address' => '10.0.0.' . mt_rand(2, 250),
            ]);
            $message->forceFill(['created_at' => $created, 'updated_at' => $created])->saveQuietly();
        }
    }

    private function activities(): void
    {
        if (ActivityLog::count() > 0) {
            return;
        }

        $userIds = User::pluck('id')->all();
        $news    = News::latest()->limit(8)->get(['id', 'title']);

        if (!$userIds || $news->isEmpty()) {
            return;
        }

        $actions = ['news.created', 'news.updated', 'news.created', 'comment.approved', 'auth.login', 'news.created', 'news.updated', 'comment.spam'];

        foreach ($actions as $k => $action) {
            $n = $news[$k % $news->count()];
            $isNews = str_starts_with($action, 'news.');

            $log = ActivityLog::create([
                'user_id'       => $userIds[$k % count($userIds)],
                'action'        => $action,
                'subject_type'  => $isNews ? 'news' : (str_starts_with($action, 'comment') ? 'comment' : null),
                'subject_id'    => $isNews ? $n->id : null,
                'subject_title' => $isNews ? $n->title : null,
            ]);

            $time = now()->subMinutes(($k + 1) * mt_rand(20, 90));
            $log->forceFill(['created_at' => $time, 'updated_at' => $time])->saveQuietly();
        }
    }

    private function ads(): void
    {
        if (Advertisement::count() > 0) {
            return;
        }

        $adminId = User::where('role', 'admin')->value('id');
        if (!$adminId) {
            return;
        }

        $ads = [
            ['ডিজিটাল মার্কেটপ্লেস লিমিটেড', 'header', 'active'],
            ['সিটি ব্যাংক ভিশন', 'sidebar', 'active'],
            ['স্মার্ট ফোন হাউজ', 'content_top', 'active'],
            ['ফ্যাশন ওয়ার্ল্ড', 'content_bottom', 'inactive'],
        ];

        foreach ($ads as [$client, $placement, $status]) {
            Advertisement::create([
                'user_id'     => $adminId,
                'client_name' => $client,
                'target_url'  => 'https://example.com',
                'start_date'  => now()->subDays(10)->toDateString(),
                'end_date'    => now()->addDays(20)->toDateString(),
                'placement'   => $placement,
                'status'      => $status,
            ]);
        }
    }

    private function polls(): void
    {
        if (Poll::count() > 0) {
            return;
        }

        $adminId = User::where('role', 'admin')->value('id');

        Poll::create([
            'user_id'    => $adminId,
            'question'   => 'আপনি সবচেয়ে বেশি কোন ধরনের রেলের খবর পড়তে চান?',
            'options'    => ['ট্রেনের সময়সূচি', 'টিকেট ও ভাড়া', 'উন্নয়ন প্রকল্প', 'নিরাপত্তা ও দুর্ঘটনা', 'স্টেশনের সেবা'],
            'start_date' => now()->subDays(3)->toDateString(),
            'end_date'   => now()->addDays(10)->toDateString(),
            'status'     => 'active',
        ]);

        Poll::create([
            'user_id'    => $adminId,
            'question'   => 'আমাদের নতুন ওয়েবসাইট ডিজাইন আপনার কেমন লেগেছে?',
            'options'    => ['চমৎকার', 'ভালো', 'মোটামুটি', 'আরও উন্নতি দরকার'],
            'start_date' => now()->subDays(1)->toDateString(),
            'end_date'   => now()->addDays(14)->toDateString(),
            'status'     => 'inactive',
        ]);
    }

    private function videos(): void
    {
        if (Video::count() > 0) {
            return;
        }

        $adminId = User::where('role', 'admin')->value('id');
        $catIds  = Category::pluck('id')->all();
        if (!$adminId || !$catIds) {
            return;
        }

        $titles = [
            'সপ্তাহের সেরা রেলওয়ে খবর: এক নজরে',
            'ট্রেনে নিরাপদে ভ্রমণের সহজ উপায়',
            'অনলাইনে টিকেট কাটার নিয়ম',
            'স্টেশনের সেবা ও সুযোগ-সুবিধা',
        ];

        foreach ($titles as $k => $title) {
            Video::create([
                'user_id'     => $adminId,
                'category_id' => $catIds[$k % count($catIds)],
                'title'       => $title,
                'video_url'   => 'https://www.youtube.com/watch?v=AwNPc9JZ1Ng',
                'video_id'    => 'AwNPc9JZ1Ng',
                'status'      => $k === 3 ? 'draft' : 'published',
            ]);
        }
    }
}
