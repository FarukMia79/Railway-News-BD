<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Division;
use App\Models\SubCategory;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class PortalBaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->users();
        $this->categories();
        $this->divisions();
        $this->tags();
    }

    private function users(): void
    {
        $users = [
            ['Faruk Ahmed',            'faruk@gmail.com',          'admin',    'faruk1234'],
            ['রফিকুল ইসলাম',           'editor@railwaynewsbd.test',  'editor',   'password123'],
            ['রহিম উদ্দিন',             'rahim@railwaynewsbd.test',   'reporter', 'password123'],
            ['সুমি আক্তার',             'sumi@railwaynewsbd.test',    'reporter', 'password123'],
            ['তানভীর হাসান',            'tanvir@railwaynewsbd.test',  'reporter', 'password123'],
            ['নুসরাত জাহান',            'nusrat@railwaynewsbd.test',  'reporter', 'password123'],
        ];

        foreach ($users as [$name, $email, $role, $password]) {
            // firstOrCreate: never overwrite an existing user / changed password
            User::firstOrCreate(
                ['email' => $email],
                [
                    'name'     => $name,
                    'role'     => $role,
                    'status'   => 'active',
                    'password' => Hash::make($password),
                ]
            );
        }
    }

    private function categories(): void
    {
        // name => [slug, [sub-category name => slug]]
        $data = [
            'রেলওয়ে খবর'         => ['railway-news',   ['সর্বশেষ' => 'latest', 'বিশেষ প্রতিবেদন' => 'special-report']],
            'ট্রেনের সময়সূচি'    => ['train-schedule', ['আন্তঃনগর' => 'intercity', 'লোকাল ও কমিউটার' => 'commuter']],
            'টিকেট ও ভাড়া'       => ['tickets-fare',   ['অনলাইন টিকেট' => 'online-ticket', 'ভাড়া ও ছাড়' => 'fare-discount']],
            'স্টেশন'              => ['stations',       ['রেলস্টেশন' => 'railway-station', 'সুযোগ-সুবিধা' => 'facilities']],
            'নিরাপত্তা'           => ['safety',         ['দুর্ঘটনা' => 'accident', 'সচেতনতা' => 'awareness']],
            'উন্নয়ন প্রকল্প'     => ['projects',       ['নতুন রেললাইন' => 'new-line', 'সেতু ও অবকাঠামো' => 'bridge-infrastructure']],
            'ঈদ যাত্রা'           => ['festival-travel', ['ঈদ স্পেশাল' => 'eid-special', 'যাত্রী ভোগান্তি' => 'passenger-trouble']],
            'রেল প্রযুক্তি'       => ['rail-technology', ['লোকোমোটিভ ও কোচ' => 'loco-coach', 'ডিজিটাল সেবা' => 'digital-service']],
            'আন্তর্জাতিক রেল'     => ['international-rail', ['ভারত ও প্রতিবেশী' => 'neighbours', 'বিশ্ব রেল' => 'world-rail']],
            'ভ্রমণ'               => ['travel',         ['ট্রেনে ভ্রমণ' => 'train-travel', 'দর্শনীয় স্থান' => 'destinations']],
        ];

        foreach ($data as $name => [$slug, $subs]) {
            $category = Category::firstOrCreate(
                ['name' => $name],
                ['slug' => $slug, 'description' => $name . ' বিভাগের সব খবর', 'status' => 'active']
            );

            foreach ($subs as $subName => $subSlug) {
                SubCategory::firstOrCreate(
                    ['category_id' => $category->id, 'name' => $subName],
                    ['slug' => $subSlug, 'status' => 'active']
                );
            }
        }
    }

    private function divisions(): void
    {
        $divisions = [
            'ঢাকা'      => 'dhaka',
            'চট্টগ্রাম'  => 'chattogram',
            'রাজশাহী'   => 'rajshahi',
            'খুলনা'      => 'khulna',
            'বরিশাল'    => 'barishal',
            'সিলেট'     => 'sylhet',
            'রংপুর'      => 'rangpur',
            'ময়মনসিংহ' => 'mymensingh',
        ];

        foreach ($divisions as $name => $slug) {
            Division::firstOrCreate(
                ['name' => $name],
                ['slug' => $slug, 'description' => $name . ' বিভাগের সংবাদ', 'status' => 'active']
            );
        }
    }

    private function tags(): void
    {
        $tags = [
            'সর্বশেষ' => 'latest', 'বিশেষ প্রতিবেদন' => 'special-report', 'ট্রেনের সময়সূচি' => 'train-schedule',
            'অনলাইন টিকেট' => 'online-ticket', 'ঈদ স্পেশাল' => 'eid-special', 'স্টেশন' => 'station',
            'নিরাপত্তা' => 'safety', 'ভাড়া' => 'fare', 'নতুন রেললাইন' => 'new-line',
            'ঢাকা-চট্টগ্রাম' => 'dhaka-chattogram', 'যাত্রী সেবা' => 'passenger-service', 'আপডেট নোটিশ' => 'update-notice',
        ];

        foreach ($tags as $name => $slug) {
            Tag::firstOrCreate(['name' => $name], ['slug' => $slug]);
        }
    }
}
