<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Key/value site settings (identity, contact, social, SEO, theme colors, maintenance).
 * Values are cached forever and flushed on every write.
 */
class Setting extends Model
{
    protected $fillable = ['key', 'value', 'group'];

    public const CACHE_KEY = 'portal_settings';

    /** key => [default value, group] */
    public const DEFAULTS = [
        // identity
        'site_name'          => ['রেলওয়ে নিউজ বিডি', 'general'],
        'site_tagline'       => ['রেলওয়ের খবর, সবার আগে আপনার কাছে', 'general'],
        'editor_name'        => ['পাভেল', 'general'],
        'logo'               => [null, 'general'],
        'show_site_name_with_logo' => ['1', 'general'],
        'favicon'            => [null, 'general'],
        'footer_text'        => ['© ২০২৬ রেলওয়ে নিউজ বিডি। সর্বস্বত্ব সংরক্ষিত।', 'general'],
        'maintenance_mode'   => ['0', 'general'],

        // contact
        'contact_email'      => ['', 'contact'],
        'contact_phone'      => ['01778-840937', 'contact'],
        'contact_address'    => ['ঢাকা, বাংলাদেশ', 'contact'],

        // social
        'facebook_url'       => ['https://www.facebook.com/railwaynewsbd/', 'social'],
        'youtube_url'        => ['', 'social'],
        'whatsapp_url'       => ['', 'social'],
        'twitter_url'        => ['', 'social'],
        'instagram_url'      => ['', 'social'],
        'social_links'       => ['', 'social'],

        // seo
        'seo_meta_title'       => ['রেলওয়ে নিউজ বিডি | রেলের খবর, সবার আগে', 'seo'],
        'seo_meta_description' => ['রেলওয়ের সকল খবর, আপডেট ও গুরুত্বপূর্ণ তথ্য সবার আগে জানতে আমাদের সাথেই থাকুন। সত্য ও নির্ভরযোগ্য সংবাদ | Railway News & Updates.', 'seo'],
        'seo_meta_keywords'    => ['রেলওয়ে নিউজ বিডি, বাংলাদেশ রেলওয়ে, ট্রেনের সময়সূচি, রেলের খবর, টিকেট', 'seo'],
        'seo_og_title'         => ['', 'seo'],
        'seo_og_image'         => [null, 'seo'],
        'seo_ga_id'            => ['', 'seo'],
        'seo_gtm_id'           => ['', 'seo'],
        'seo_gsc_code'         => ['', 'seo'],
        'seo_bing_code'        => ['', 'seo'],
        'seo_fb_pixel_id'      => ['', 'seo'],
        'seo_adsense_id'       => ['', 'seo'],
        'seo_custom_head'      => ['', 'seo'],

        // theme (frontend colors)
        'theme_preset'       => ['railway', 'theme'],
        'theme_primary'      => ['#143478', 'theme'],
        'theme_secondary'    => ['#0d2557', 'theme'],
        'theme_accent'       => ['#d7262d', 'theme'],
        'theme_highlight'    => ['#1b8a3c', 'theme'],
        'theme_footer'       => ['#0b1f4d', 'theme'],
    ];

    public const THEME_KEYS = [
        'theme_preset', 'theme_primary', 'theme_secondary',
        'theme_accent', 'theme_highlight', 'theme_footer',
    ];

    /** All settings as key => value (stored value or default). */
    public static function values(): array
    {
        try {
            $stored = Cache::rememberForever(self::CACHE_KEY, function () {
                return static::query()->pluck('value', 'key')->all();
            });
        } catch (\Throwable $e) {
            // table / cache not migrated yet -> fall back to defaults
            $stored = [];
        }

        $out = [];
        foreach (self::DEFAULTS as $key => [$default]) {
            $out[$key] = (array_key_exists($key, $stored) && $stored[$key] !== null)
                ? $stored[$key]
                : $default;
        }
        return $out;
    }

    public static function get(string $key, $default = null)
    {
        return static::values()[$key] ?? $default;
    }

    public static function setMany(array $data): void
    {
        foreach ($data as $key => $value) {
            if (!isset(self::DEFAULTS[$key])) {
                continue;
            }
            static::updateOrCreate(
                ['key' => $key],
                ['value' => $value === null ? '' : (string) $value, 'group' => self::DEFAULTS[$key][1]]
            );
        }
        Cache::forget(self::CACHE_KEY);
    }

    public static function resetTheme(): void
    {
        $data = [];
        foreach (self::THEME_KEYS as $key) {
            $data[$key] = self::DEFAULTS[$key][0];
        }
        static::setMany($data);
    }

    public static function assetUrl(?string $path): ?string
    {
        return $path ? url($path) : null;
    }

    /** Safe, public-facing payload (used by the website + login page). */
    public static function publicData(): array
    {
        $s = static::values();

        return [
            'site_name'   => $s['site_name'],
            'tagline'     => $s['site_tagline'],
            'editor_name' => $s['editor_name'],
            'logo_url'    => static::assetUrl($s['logo']),
            'show_site_name_with_logo' => $s['show_site_name_with_logo'] === '1',
            'favicon_url' => static::assetUrl($s['favicon']),
            'footer_text' => $s['footer_text'],
            'maintenance_mode' => $s['maintenance_mode'] === '1',
            'contact' => [
                'email'   => $s['contact_email'],
                'phone'   => $s['contact_phone'],
                'address' => $s['contact_address'],
            ],
            'social' => static::publicSocial($s),
            'theme' => [
                'preset'    => $s['theme_preset'],
                'primary'   => $s['theme_primary'],
                'secondary' => $s['theme_secondary'],
                'accent'    => $s['theme_accent'],
                'highlight' => $s['theme_highlight'],
                'footer'    => $s['theme_footer'],
            ],
            'seo' => [
                'meta_title'       => $s['seo_meta_title'],
                'meta_description' => $s['seo_meta_description'],
                'meta_keywords'    => $s['seo_meta_keywords'],
                'og_title'         => $s['seo_og_title'] ?: $s['seo_meta_title'],
                'og_image_url'     => static::assetUrl($s['seo_og_image']),
                'ga_id'            => $s['seo_ga_id'],
                'gtm_id'           => $s['seo_gtm_id'],
                'gsc_code'         => $s['seo_gsc_code'],
                'bing_code'        => $s['seo_bing_code'],
                'fb_pixel_id'      => $s['seo_fb_pixel_id'],
                'adsense_id'       => $s['seo_adsense_id'],
                'custom_head'      => $s['seo_custom_head'],
            ],
        ];
    }

    /** Full payload for the admin settings screens (raw values + image urls). */
    public static function adminData(): array
    {
        $s = static::values();
        $s['logo_url']       = static::assetUrl($s['logo']);
        $s['favicon_url']    = static::assetUrl($s['favicon']);
        $s['seo_og_image_url'] = static::assetUrl($s['seo_og_image']);
        $s['show_site_name_with_logo'] = $s['show_site_name_with_logo'] === '1';
        $s['maintenance_mode'] = $s['maintenance_mode'] === '1';
        $s['social_links']     = static::resolveSocialLinks($s);
        return $s;
    }

    public static function resolveSocialLinks(array $s): array
    {
        if (!empty($s['social_links'])) {
            $decoded = json_decode($s['social_links'], true);
            if (is_array($decoded)) {
                return array_values(array_map(fn ($item) => [
                    'platform' => (string) ($item['platform'] ?? 'facebook'),
                    'url'      => (string) ($item['url'] ?? ''),
                    'enabled'  => array_key_exists('enabled', $item) ? (bool) $item['enabled'] : true,
                ], $decoded));
            }
        }

        $legacy = [
            'facebook'  => $s['facebook_url'] ?? '',
            'youtube'   => $s['youtube_url'] ?? '',
            'whatsapp'  => $s['whatsapp_url'] ?? '',
            'twitter'   => $s['twitter_url'] ?? '',
            'instagram' => $s['instagram_url'] ?? '',
        ];

        $out = [];
        foreach ($legacy as $platform => $url) {
            if (trim((string) $url) !== '') {
                $out[] = ['platform' => $platform, 'url' => (string) $url, 'enabled' => true];
            }
        }
        return $out;
    }

    public static function publicSocial(array $s): array
    {
        $meta = [
            'facebook'  => ['name' => 'Facebook',  'icon' => 'fa-brands fa-facebook-f', 'color' => '#4267B2'],
            'youtube'   => ['name' => 'YouTube',   'icon' => 'fa-brands fa-youtube',    'color' => '#FF0000'],
            'whatsapp'  => ['name' => 'WhatsApp',  'icon' => 'fa-brands fa-whatsapp',   'color' => '#25D366'],
            'twitter'   => ['name' => 'X',         'icon' => 'fa-brands fa-x-twitter',  'color' => '#14171A'],
            'instagram' => ['name' => 'Instagram', 'icon' => 'fa-brands fa-instagram',  'color' => '#C13584'],
            'tiktok'    => ['name' => 'TikTok',    'icon' => 'fa-brands fa-tiktok',     'color' => '#080808'],
            'linkedin'  => ['name' => 'LinkedIn',  'icon' => 'fa-brands fa-linkedin-in','color' => '#0A66C2'],
            'telegram'  => ['name' => 'Telegram',  'icon' => 'fa-brands fa-telegram',   'color' => '#26A5E4'],
            'website'   => ['name' => 'Website',   'icon' => 'fa-solid fa-globe',       'color' => '#475569'],
        ];

        $resolved = static::resolveSocialLinks($s);
        $links = [];
        $flat = ['facebook' => '', 'youtube' => '', 'whatsapp' => '', 'twitter' => '', 'instagram' => '', 'tiktok' => ''];

        foreach ($resolved as $item) {
            $url = trim($item['url']);
            if (!$item['enabled'] || $url === '') {
                continue;
            }
            $p = $item['platform'];
            $m = $meta[$p] ?? $meta['website'];
            $links[] = [
                'platform' => $p,
                'url'      => $url,
                'icon'     => $m['icon'],
                'color'    => $m['color'],
                'name'     => $m['name'],
            ];
            if (array_key_exists($p, $flat) && $flat[$p] === '') {
                $flat[$p] = $url;
            }
        }

        return array_merge($flat, ['links' => $links]);
    }
}
