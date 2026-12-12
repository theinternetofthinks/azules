<?php
/**
 * Cliente mínimo de la API REST de WordPress con caché en disco.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class WpBlogClient
{
    /** @var string */
    private $baseUrl;
    /** @var int */
    private $ttl;
    /** @var string */
    private $cacheDir;

    public function __construct(string $baseUrl, int $ttl, string $cacheDir)
    {
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->ttl = max(0, $ttl);
        $this->cacheDir = rtrim($cacheDir, '/') . '/';
    }

    /**
     * @return array{posts: array, total_pages: int}
     */
    public function getPosts(int $page, int $perPage, string $categories = ''): array
    {
        $query = [
            'per_page' => $perPage,
            'page' => max(1, $page),
            '_embed' => 1,
            'status' => 'publish',
        ];
        if ($categories !== '') {
            $query['categories'] = $categories;
        }

        $res = $this->request('posts', $query);
        if ($res === null || !is_array($res['data'])) {
            return ['posts' => [], 'total_pages' => 0];
        }

        return [
            'posts' => array_map([$this, 'normalize'], $this->fillMedia($res['data'])),
            'total_pages' => (int) $res['total_pages'],
        ];
    }

    /**
     * Posts de las mismas categorías que $post (sin incluirlo). Si no hay suficientes,
     * completa con los más recientes.
     */
    public function getRelated(array $post, int $limit): array
    {
        if ($limit < 1) {
            return [];
        }

        $exclude = [(int) $post['id']];
        $related = [];

        if (!empty($post['category_ids'])) {
            $res = $this->request('posts', [
                'categories' => implode(',', $post['category_ids']),
                'exclude' => implode(',', $exclude),
                'per_page' => $limit,
                '_embed' => 1,
            ]);
            if (is_array($res['data'] ?? null)) {
                $related = $res['data'];
            }
        }

        if (count($related) < $limit) {
            foreach ($related as $r) {
                $exclude[] = (int) $r['id'];
            }
            $res = $this->request('posts', [
                'exclude' => implode(',', $exclude),
                'per_page' => $limit - count($related),
                '_embed' => 1,
            ]);
            if (is_array($res['data'] ?? null)) {
                $related = array_merge($related, $res['data']);
            }
        }

        return array_map([$this, 'normalize'], $this->fillMedia($related));
    }

    public function getBySlug(string $slug): ?array
    {
        $res = $this->request('posts', ['slug' => $slug, '_embed' => 1]);
        if ($res === null || empty($res['data'][0])) {
            return null;
        }

        return $this->normalize($this->fillMedia([$res['data'][0]])[0]);
    }

    /**
     * Si el servidor no devuelve _embedded (algunos plugins/cachés lo quitan),
     * pide las imágenes destacadas en una sola llamada a /media.
     */
    private function fillMedia(array $posts): array
    {
        $missing = [];
        foreach ($posts as $p) {
            if (!empty($p['featured_media']) && empty($p['_embedded']['wp:featuredmedia'][0]['source_url'])) {
                $missing[] = (int) $p['featured_media'];
            }
        }
        if (!$missing) {
            return $posts;
        }

        $res = $this->request('media', ['include' => implode(',', array_unique($missing)), 'per_page' => 100]);
        $byId = [];
        foreach ((array) ($res['data'] ?? []) as $m) {
            if (isset($m['id'])) {
                $byId[(int) $m['id']] = $m;
            }
        }
        foreach ($posts as &$p) {
            $id = (int) ($p['featured_media'] ?? 0);
            if ($id && isset($byId[$id]) && empty($p['_embedded']['wp:featuredmedia'][0]['source_url'])) {
                $p['_embedded']['wp:featuredmedia'] = [$byId[$id]];
            }
        }

        return $posts;
    }

    public function clearCache(): void
    {
        foreach (glob($this->cacheDir . '*.json') ?: [] as $file) {
            @unlink($file);
        }
    }

    private function normalize(array $p): array
    {
        $decode = static function ($s) {
            return trim(html_entity_decode(strip_tags((string) $s), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        };

        $excerpt = $decode(str_replace(['[&hellip;]', '[…]'], '', $p['excerpt']['rendered'] ?? ''));
        $excerpt = preg_replace('/\s+/u', ' ', $excerpt);

        $media = $p['_embedded']['wp:featuredmedia'][0] ?? null;
        $image = $imageFull = $imageAlt = '';
        $width = $height = 0;
        if (is_array($media) && !empty($media['source_url'])) {
            $imageFull = $media['source_url'];
            $sizes = $media['media_details']['sizes'] ?? [];
            // medium (300px) se ve borroso en las tarjetas: si no hay tamaños grandes, usamos el original
            $pick = $sizes['medium_large'] ?? $sizes['large'] ?? $sizes['full'] ?? null;
            $image = $pick['source_url'] ?? $imageFull;
            $width = (int) ($pick['width'] ?? $media['media_details']['width'] ?? 0);
            $height = (int) ($pick['height'] ?? $media['media_details']['height'] ?? 0);
            $imageAlt = (string) ($media['alt_text'] ?? '');
        }

        $categories = [];
        foreach ($p['_embedded']['wp:term'][0] ?? [] as $term) {
            if (($term['taxonomy'] ?? '') === 'category' && !empty($term['name'])) {
                $categories[] = $decode($term['name']);
            }
        }

        $title = $decode($p['title']['rendered'] ?? '');

        return [
            'id' => (int) ($p['id'] ?? 0),
            'slug' => (string) ($p['slug'] ?? ''),
            'title' => $title,
            'excerpt' => mb_strimwidth($excerpt, 0, 180, '…', 'UTF-8'),
            'meta_description' => mb_strimwidth($excerpt, 0, 160, '…', 'UTF-8'),
            'content' => WpContentCleaner::clean((string) ($p['content']['rendered'] ?? '')),
            'date' => (string) ($p['date'] ?? ''),
            'modified' => (string) ($p['modified'] ?? ''),
            'image' => $image,
            'image_full' => $imageFull,
            'image_alt' => $imageAlt !== '' ? $imageAlt : $title,
            'image_width' => $width,
            'image_height' => $height,
            'author' => isset($p['_embedded']['author'][0]['name']) ? $decode($p['_embedded']['author'][0]['name']) : '',
            'categories' => $categories,
            'categories_text' => implode(', ', $categories),
            'category_ids' => array_values(array_filter(array_map('intval', (array) ($p['categories'] ?? [])))),
            'wp_link' => (string) ($p['link'] ?? ''),
        ];
    }

    /**
     * @return array{data: mixed, total_pages: int}|null
     */
    private function request(string $endpoint, array $query): ?array
    {
        if ($this->baseUrl === '') {
            return null;
        }

        $qs = http_build_query($query);
        $cacheFile = $this->cacheDir . md5($this->baseUrl . '|' . $endpoint . '|' . $qs) . '.json';

        if ($this->ttl > 0 && is_file($cacheFile) && filemtime($cacheFile) + $this->ttl > time()) {
            $cached = json_decode((string) file_get_contents($cacheFile), true);
            if (is_array($cached)) {
                return $cached;
            }
        }

        // 1º /wp-json/..., 2º ?rest_route=... (por si los permalinks o el servidor bloquean /wp-json)
        $urls = [
            $this->baseUrl . '/wp-json/wp/v2/' . $endpoint . '?' . $qs,
            $this->baseUrl . '/?rest_route=/wp/v2/' . $endpoint . '&' . $qs,
        ];

        foreach ($urls as $url) {
            $result = $this->http($url);
            if ($result !== null) {
                if ($this->ttl > 0) {
                    if (!is_dir($this->cacheDir)) {
                        @mkdir($this->cacheDir, 0755, true);
                    }
                    @file_put_contents($cacheFile, json_encode($result), LOCK_EX);
                }

                return $result;
            }
        }

        // WordPress caído: servimos la última copia aunque esté caducada
        if (is_file($cacheFile)) {
            $cached = json_decode((string) file_get_contents($cacheFile), true);
            if (is_array($cached)) {
                return $cached;
            }
        }

        return null;
    }

    private function http(string $url): ?array
    {
        $totalPages = 1;
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 3,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_USERAGENT => 'PrestaShop-wpblogposts/1.0',
            CURLOPT_HTTPHEADER => ['Accept: application/json'],
            CURLOPT_HEADERFUNCTION => static function ($ch, $header) use (&$totalPages) {
                if (stripos($header, 'X-WP-TotalPages:') === 0) {
                    $totalPages = (int) trim(substr($header, 16));
                }

                return strlen($header);
            },
        ]);
        $body = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if ($body === false || $code !== 200) {
            return null;
        }
        $data = json_decode($body, true);
        if (!is_array($data)) {
            return null;
        }

        return ['data' => $data, 'total_pages' => $totalPages];
    }
}
