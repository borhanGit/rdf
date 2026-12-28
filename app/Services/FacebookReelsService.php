<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FacebookReelsService
{
    private const GRAPH_VERSION = 'v21.0';

    public function isEnabled(): bool
    {
        return (bool) filter_var(Setting::get('enable_fb_reels', false), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Return cached Facebook Reels / Videos for the storefront.
     * Fails gracefully (returns []) on invalid tokens or network errors.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getReels(): array
    {
        if (! $this->isEnabled()) {
            return [];
        }

        $pageId = trim((string) Setting::get('fb_page_id', ''));
        $token = trim((string) Setting::get('fb_page_access_token', ''));
        $limit = max(1, min(24, (int) Setting::get('fb_reels_limit', 6)));

        if ($pageId === '' || $token === '') {
            return [];
        }

        return Cache::remember(
            $this->cacheKey($pageId, $limit),
            now()->addHours(6),
            fn () => $this->fetchFromGraphApi($pageId, $token, $limit)
        );
    }

    /**
     * Clear the cached reels so the next request (or sync) pulls fresh data.
     */
    public function clearCache(): void
    {
        $pageId = trim((string) Setting::get('fb_page_id', ''));
        $limit = max(1, min(24, (int) Setting::get('fb_reels_limit', 6)));

        if ($pageId !== '') {
            Cache::forget($this->cacheKey($pageId, $limit));
        }

        Cache::forget('homepage_v2');
    }

    /**
     * Force-refresh reels from Facebook Graph API and return the fresh list.
     *
     * @return array<int, array<string, mixed>>
     */
    public function syncNow(): array
    {
        $this->clearCache();

        return $this->getReels();
    }

    private function cacheKey(string $pageId, int $limit): string
    {
        return 'fb_reels_'.md5($pageId.'_'.$limit);
    }

    /**
     * Fetch reels from Graph API `/{page-id}/video_reels`, falling back to
     * `/{page-id}/videos` if no reels are returned.
     *
     * @return array<int, array<string, mixed>>
     */
    private function fetchFromGraphApi(string $pageId, string $token, int $limit): array
    {
        try {
            $reels = $this->requestEndpoint($pageId, 'video_reels', $token, $limit);

            if ($reels === []) {
                $reels = $this->requestEndpoint($pageId, 'videos', $token, $limit);
            }

            return $reels;
        } catch (\Throwable $e) {
            Log::warning('FacebookReelsService: Failed to fetch reels.', [
                'message' => $e->getMessage(),
            ]);

            return [];
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function requestEndpoint(string $pageId, string $edge, string $token, int $limit): array
    {
        $response = Http::timeout(8)
            ->acceptJson()
            ->get("https://graph.facebook.com/".self::GRAPH_VERSION."/{$pageId}/{$edge}", [
                'fields' => 'id,description,title,permalink_url,picture,thumbnails{uri,is_preferred},length',
                'limit' => $limit,
                'access_token' => $token,
            ]);

        if (! $response->successful()) {
            Log::warning("FacebookReelsService: Graph API {$edge} returned HTTP {$response->status()}", [
                'body' => $response->json(),
            ]);

            return [];
        }

        $items = $response->json('data', []);
        if (! is_array($items)) {
            return [];
        }

        $formatted = [];
        foreach ($items as $item) {
            $id = (string) ($item['id'] ?? '');
            $permalink = trim((string) ($item['permalink_url'] ?? ''));

            if ($permalink !== '' && ! str_starts_with($permalink, 'http')) {
                $permalink = 'https://www.facebook.com'.(str_starts_with($permalink, '/') ? '' : '/').$permalink;
            } elseif ($permalink === '' && $id !== '') {
                $permalink = "https://www.facebook.com/reel/{$id}";
            }

            $thumbnail = $this->resolveThumbnail($item);
            if ($id === '' || $permalink === '' || $thumbnail === '') {
                continue;
            }

            $formatted[] = [
                'id' => $id,
                'description' => trim((string) ($item['description'] ?? $item['title'] ?? '')),
                'thumbnail' => $thumbnail,
                'permalink_url' => $permalink,
                'embed_url' => 'https://www.facebook.com/plugins/video.php?href='.urlencode($permalink).'&show_text=false&autoplay=true',
            ];
        }

        return $formatted;
    }

    private function resolveThumbnail(array $item): string
    {
        $thumbs = $item['thumbnails']['data'] ?? [];
        if (is_array($thumbs)) {
            foreach ($thumbs as $thumb) {
                if (! empty($thumb['is_preferred']) && ! empty($thumb['uri'])) {
                    return (string) $thumb['uri'];
                }
            }
            if (! empty($thumbs[0]['uri'])) {
                return (string) $thumbs[0]['uri'];
            }
        }

        return (string) ($item['picture'] ?? '');
    }
}
