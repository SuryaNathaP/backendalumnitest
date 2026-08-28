<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ImageHelper
{
    /**
     * Fallback placeholder image URL.
     */
    public const DEFAULT_FALLBACK = 'https://images.unsplash.com/photo-1579546929518-9e396f3cc809?w=800&auto=format&fit=crop&q=80';

    /**
     * Resolve any image URL, converting page viewer links (like ImgBB, Google Drive, etc.)
     * to direct direct image URLs.
     */
    public static function resolve(?string $url): string
    {
        if (empty($url)) {
            return self::DEFAULT_FALLBACK;
        }

        $url = trim($url);

        // 1. Check if already a direct ImgBB file (i.ibb.co or i.ibb.co.com)
        if (preg_match('/^https?:\/\/i\.ibb\.co(\.com)?\//i', $url)) {
            return $url;
        }

        // 2. ImgBB Page URL (e.g., https://ibb.co/238QSMxg or https://ibb.co.com/238QSMxg)
        if (preg_match('/^https?:\/\/(?:www\.)?ibb\.co(?:\.com)?\/([a-zA-Z0-9_\-]+)/i', $url, $matches)) {
            $code = $matches[1];
            return self::resolveImgBb($url, $code);
        }

        // 3. Google Drive View Link -> Direct Thumbnail / Image Link
        if (preg_match('/drive\.google\.com\/file\/d\/([a-zA-Z0-9_\-]+)/i', $url, $matches)) {
            return 'https://lh3.googleusercontent.com/d/' . $matches[1];
        }

        // 4. Dropbox Share Link -> Direct Raw Link
        if (str_contains($url, 'dropbox.com') && !str_contains($url, 'raw=1')) {
            if (str_contains($url, '?')) {
                return preg_replace('/[?&]dl=[01]/', '', $url) . (str_contains($url, '?') ? '&' : '?') . 'raw=1';
            }
            return $url . '?raw=1';
        }

        // 5. Postimg.cc page link (postimg.cc/XXXXX) -> direct i.postimg.cc
        if (preg_match('/^https?:\/\/(?:www\.)?postimg\.cc\/([a-zA-Z0-9]+)/i', $url)) {
            return self::resolveGenericOgImage($url);
        }

        return $url;
    }

    /**
     * Resolve ImgBB HTML page to direct image URL with caching.
     */
    protected static function resolveImgBb(string $originalUrl, string $code): string
    {
        $cacheKey = 'imgbb_resolved_' . md5($originalUrl);

        return Cache::remember($cacheKey, now()->addDays(30), function () use ($originalUrl, $code) {
            try {
                // Method A: Query ImgBB oEmbed endpoint
                $oembedUrl = "https://ibb.co/{$code}/oembed.json";
                $oembedResponse = Http::timeout(4)
                    ->withHeaders(['User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)'])
                    ->get($oembedUrl);

                if ($oembedResponse->successful()) {
                    $json = $oembedResponse->json();
                    if (!empty($json['url'])) {
                        return $json['url'];
                    }
                }

                // Method B: Fetch HTML and extract og:image or <link rel="image_src">
                $htmlResponse = Http::timeout(5)
                    ->withHeaders(['User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)'])
                    ->get($originalUrl);

                if ($htmlResponse->successful()) {
                    $html = $htmlResponse->body();

                    // Search for og:image
                    if (preg_match('/<meta\s+property=["\']og:image["\']\s+content=["\']([^"\']+)["\']/i', $html, $matches)) {
                        return $matches[1];
                    }

                    // Search for link rel="image_src"
                    if (preg_match('/<link\s+rel=["\']image_src["\']\s+href=["\']([^"\']+)["\']/i', $html, $matches)) {
                        return $matches[1];
                    }

                    // Search for image-viewer container img
                    if (preg_match('/id=["\']image-viewer-container["\'][^>]*>\s*<img[^>]+src=["\']([^"\']+)["\']/i', $html, $matches)) {
                        return $matches[1];
                    }
                }
            } catch (\Throwable $e) {
                Log::warning("Failed to resolve ImgBB URL {$originalUrl}: " . $e->getMessage());
            }

            return $originalUrl;
        });
    }

    /**
     * Generic OG Image resolver for other image sharing sites.
     */
    protected static function resolveGenericOgImage(string $url): string
    {
        $cacheKey = 'og_img_resolved_' . md5($url);

        return Cache::remember($cacheKey, now()->addDays(30), function () use ($url) {
            try {
                $response = Http::timeout(4)
                    ->withHeaders(['User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)'])
                    ->get($url);

                if ($response->successful()) {
                    $html = $response->body();
                    if (preg_match('/<meta\s+property=["\']og:image["\']\s+content=["\']([^"\']+)["\']/i', $html, $matches)) {
                        return $matches[1];
                    }
                }
            } catch (\Throwable $e) {
                Log::warning("Failed to resolve generic OG image for {$url}: " . $e->getMessage());
            }

            return $url;
        });
    }
}
