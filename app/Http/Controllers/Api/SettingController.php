<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Setting;
use Illuminate\Http\Request;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

/**
 * Admin-only: manage site identity, contact, social, SEO and theme colors.
 */
class SettingController extends Controller
{
    private const FILE_KEYS = ['logo', 'favicon', 'seo_og_image'];

    public function index()
    {
        return response()->json(['data' => Setting::adminData()]);
    }

    public function update(Request $request)
    {
        $hex = 'sometimes|regex:/^#[0-9a-fA-F]{6}$/';

        $request->validate([
            'site_name'            => 'sometimes|required|string|max:120',
            'site_tagline'         => 'sometimes|nullable|string|max:200',
            'editor_name'          => 'sometimes|nullable|string|max:120',
            'footer_text'          => 'sometimes|nullable|string|max:300',
            'contact_email'        => 'sometimes|nullable|email|max:150',
            'contact_phone'        => 'sometimes|nullable|string|max:50',
            'contact_address'      => 'sometimes|nullable|string|max:300',
            'facebook_url'         => 'sometimes|nullable|url|max:300',
            'youtube_url'          => 'sometimes|nullable|url|max:300',
            'whatsapp_url'         => 'sometimes|nullable|string|max:300',
            'twitter_url'          => 'sometimes|nullable|url|max:300',
            'instagram_url'        => 'sometimes|nullable|url|max:300',
            'social_links'         => 'sometimes|nullable|string|max:5000',
            'seo_meta_title'       => 'sometimes|nullable|string|max:120',
            'seo_meta_description' => 'sometimes|nullable|string|max:320',
            'seo_meta_keywords'    => 'sometimes|nullable|string|max:300',
            'seo_og_title'         => 'sometimes|nullable|string|max:120',
            'seo_ga_id'            => ['sometimes', 'nullable', 'string', 'max:40', 'regex:/^[A-Za-z0-9\-_]*$/'],
            'seo_gtm_id'           => ['sometimes', 'nullable', 'string', 'max:40', 'regex:/^[A-Za-z0-9\-_]*$/'],
            'seo_gsc_code'         => 'sometimes|nullable|string|max:500',
            'seo_bing_code'        => 'sometimes|nullable|string|max:500',
            'seo_fb_pixel_id'      => ['sometimes', 'nullable', 'string', 'max:40', 'regex:/^[0-9]*$/'],
            'seo_adsense_id'       => ['sometimes', 'nullable', 'string', 'max:40', 'regex:/^[A-Za-z0-9\-_]*$/'],
            'seo_custom_head'      => 'sometimes|nullable|string|max:5000',
            'theme_preset'         => 'sometimes|nullable|string|max:30',
            'theme_primary'        => $hex,
            'theme_secondary'      => $hex,
            'theme_accent'         => $hex,
            'theme_highlight'      => $hex,
            'theme_footer'         => $hex,
            'logo'                 => 'nullable|image|max:2048',
            'favicon'              => 'nullable|file|mimes:png,jpg,jpeg,ico,webp|max:512',
            'seo_og_image'         => 'nullable|image|max:2048',
        ], [
            'theme_primary.regex'   => 'প্রাইমারি কালার সঠিক HEX কোড হতে হবে (যেমন #b30e0e)',
            'theme_secondary.regex' => 'সেকেন্ডারি কালার সঠিক HEX কোড হতে হবে',
            'theme_accent.regex'    => 'অ্যাকসেন্ট কালার সঠিক HEX কোড হতে হবে',
            'theme_highlight.regex' => 'হাইলাইট কালার সঠিক HEX কোড হতে হবে',
            'theme_footer.regex'    => 'ফুটার কালার সঠিক HEX কোড হতে হবে',
        ]);

        $current = Setting::values();

        $data = collect($request->only(array_keys(Setting::DEFAULTS)))
            ->except(self::FILE_KEYS)
            ->except(['maintenance_mode', 'show_site_name_with_logo'])
            ->all();

        if ($request->has('maintenance_mode')) {
            $data['maintenance_mode'] = $request->boolean('maintenance_mode') ? '1' : '0';
        }

        if ($request->has('show_site_name_with_logo')) {
            $data['show_site_name_with_logo'] = $request->boolean('show_site_name_with_logo') ? '1' : '0';
        }

        if (array_key_exists('social_links', $data)) {
            $decoded = json_decode((string) $data['social_links'], true);
            $clean = [];
            $flat = ['facebook_url' => '', 'youtube_url' => '', 'whatsapp_url' => '', 'twitter_url' => '', 'instagram_url' => ''];
            if (is_array($decoded)) {
                foreach ($decoded as $item) {
                    $platform = preg_replace('/[^a-z0-9_]/', '', strtolower((string) ($item['platform'] ?? 'website'))) ?: 'website';
                    $url = trim((string) ($item['url'] ?? ''));
                    $enabled = !isset($item['enabled']) || (bool) $item['enabled'];
                    if ($url === '') {
                        continue;
                    }
                    $clean[] = ['platform' => $platform, 'url' => $url, 'enabled' => $enabled];
                    $legacyKey = $platform . '_url';
                    if ($enabled && array_key_exists($legacyKey, $flat) && $flat[$legacyKey] === '') {
                        $flat[$legacyKey] = $url;
                    }
                }
            }
            $data['social_links'] = json_encode($clean, JSON_UNESCAPED_UNICODE);
            foreach ($flat as $k => $v) {
                $data[$k] = $v;
            }
        }

        // Google Search Console & Bing: accept the full <meta> tag or just the code
        foreach (['seo_gsc_code', 'seo_bing_code'] as $metaKey) {
            if (array_key_exists($metaKey, $data)) {
                $code = (string) $data[$metaKey];
                if (preg_match('/content\s*=\s*["\']([^"\']+)["\']/i', $code, $m)) {
                    $code = $m[1];
                }
                $data[$metaKey] = preg_replace('/[^A-Za-z0-9_\-]/', '', $code);
            }
        }

        // image uploads / removals
        $images = [
            'logo'         => ['dir' => 'logo',    'width' => 600,  'remove' => 'remove_logo'],
            'favicon'      => ['dir' => 'favicon', 'width' => 128,  'remove' => 'remove_favicon'],
            'seo_og_image' => ['dir' => 'seo',     'width' => 1200, 'remove' => 'remove_og_image'],
        ];

        foreach ($images as $key => $opt) {
            if ($request->hasFile($key)) {
                $data[$key] = $this->storeImage($request->file($key), $opt['dir'], $current[$key], $opt['width']);
            } elseif ($request->boolean($opt['remove'])) {
                $this->deleteImage($current[$key]);
                $data[$key] = '';
            }
        }

        Setting::setMany($data);

        ActivityLog::record('settings.updated', 'settings', null, 'সাইট সেটিংস');

        return response()->json([
            'message' => 'Settings saved successfully',
            'data'    => Setting::adminData(),
        ]);
    }

    public function resetTheme()
    {
        Setting::resetTheme();
        ActivityLog::record('theme.reset', 'settings', null, 'থিম কালার রিসেট');

        return response()->json([
            'message' => 'Theme reset to default',
            'data'    => Setting::adminData(),
        ]);
    }

    // -------------------------------------------------------------

    private function storeImage($file, string $dir, ?string $old, int $maxWidth): string
    {
        $folder = public_path("uploads/{$dir}/");
        if (!is_dir($folder)) {
            mkdir($folder, 0777, true);
        }

        $ext  = strtolower($file->getClientOriginalExtension());
        $name = time() . '_' . uniqid() . '.' . $ext;

        if ($ext === 'ico') {
            // GD cannot decode .ico files, store as-is
            $file->move($folder, $name);
        } else {
            $image = (new ImageManager(new Driver()))->read($file);
            $image->scaleDown(width: $maxWidth);
            $image->save($folder . $name);
        }

        $this->deleteImage($old);

        return "uploads/{$dir}/{$name}";
    }

    private function deleteImage(?string $path): void
    {
        if (!$path || $path === 'uploads/logo/logo.png') {
            return;
        }
        $full = public_path($path);
        if (str_starts_with($path, 'uploads/') && is_file($full)) {
            @unlink($full);
        }
    }
}
