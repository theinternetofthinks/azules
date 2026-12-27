<?php
/**
 * Revi.io — Theme compatibility probe.
 * Heuristic detection of whether the active theme invokes a given hook.
 * Scans the theme's .tpl (and .php) files for {hook h='xxx'} / Hook::exec('xxx') patterns.
 *
 * Returns:
 *   true  → the hook is almost certainly rendered by the theme
 *   false → the theme does NOT invoke the hook (likely falsy render)
 *   null  → could not determine (theme unreadable, or hook is action-type / backend-only)
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class ReviThemeCompatibilityProbe
{
    const CACHE_TTL = 86400; // 24h
    const CACHE_KEY_PREFIX = 'REVI_THEME_HOOKS_';

    /**
     * Probe a single hook. Uses the theme-level cache so repeated calls within 24h are free.
     *
     * @param string $hookName
     * @return bool|null
     */
    public function probe($hookName)
    {
        $cache = $this->loadCache();
        if (is_array($cache) && array_key_exists($hookName, $cache)) {
            return $cache[$hookName];
        }

        // Cache miss: rebuild the full map in one pass (avoids walking the theme N times).
        $map = $this->scanAll();
        $this->saveCache($map);
        return array_key_exists($hookName, $map) ? $map[$hookName] : null;
    }

    /**
     * Force re-scan (used by "Re-analizar theme" action).
     *
     * @param bool $deep When true, scan every file inside the theme directory.
     *                   When false (default), restrict to common template subdirs
     *                   to keep the scan fast even in bloated themes.
     * @return array<string, bool|null>
     */
    public function rebuildCache($deep = false)
    {
        $map = $this->scanAll((bool) $deep);
        $this->saveCache($map);
        return $map;
    }

    /**
     * Return the full current cache, or null if none.
     *
     * @return array<string, bool|null>|null
     */
    public function getCachedMap()
    {
        return $this->loadCache();
    }

    /* =============================================================== */

    private function loadCache()
    {
        $raw = (string) Configuration::get($this->cacheKey());
        if ($raw === '') {
            return null;
        }
        $data = json_decode($raw, true);
        if (!is_array($data) || empty($data['ts']) || empty($data['map']) || !is_array($data['map'])) {
            return null;
        }
        if ((time() - (int) $data['ts']) > self::CACHE_TTL) {
            return null;
        }
        return $data['map'];
    }

    private function saveCache(array $map)
    {
        Configuration::updateValue($this->cacheKey(), json_encode([
            'ts' => time(),
            'theme' => $this->themeName(),
            'map' => $map,
        ]));
    }

    private function cacheKey()
    {
        return self::CACHE_KEY_PREFIX . strtoupper(preg_replace('/[^a-z0-9]+/i', '_', $this->themeName()));
    }

    private function themeName()
    {
        if (defined('_THEME_NAME_')) {
            return (string) _THEME_NAME_;
        }
        if (isset(Context::getContext()->shop) && Context::getContext()->shop->theme_name) {
            return (string) Context::getContext()->shop->theme_name;
        }
        return 'unknown';
    }

    private function themeDir()
    {
        $name = $this->themeName();
        if ($name === 'unknown') {
            return null;
        }
        $candidates = [
            _PS_ALL_THEMES_DIR_ . $name,
            _PS_THEME_DIR_,
        ];
        foreach ($candidates as $dir) {
            if (is_string($dir) && is_dir($dir)) {
                return rtrim($dir, DIRECTORY_SEPARATOR);
            }
        }
        return null;
    }

    /**
     * Walk the theme directory and build a map hookName => true.
     * Every hook starts as false; when a pattern hits, it flips to true.
     *
     * @param bool $deep Whether to walk the whole theme (true) or just the
     *                   common template subdirs (false, default).
     * @return array<string, bool>
     */
    private function scanAll($deep = false)
    {
        $dir = $this->themeDir();
        if ($dir === null) {
            return [];
        }

        $hooksSeen = [];
        $roots = $deep ? [$dir] : $this->fastScanRoots($dir);

        foreach ($roots as $root) {
            if (!is_dir($root)) {
                continue;
            }
            $this->scanDirectory($root, $hooksSeen);
        }

        return $hooksSeen;
    }

    /**
     * Subdirectories of the theme that cover 99 % of the legitimate `{hook h=...}`
     * usage. Skipping `_dev/`, `assets/js`, `node_modules`, `.git`, etc. drops the
     * scan from multi-second to sub-100ms on typical themes.
     *
     * @return string[]
     */
    private function fastScanRoots($themeDir)
    {
        $subdirs = [
            'templates',
            'modules',
            'layouts',
            'partials',
            '_partials',
            'components',
            'overrides',
            'assets/templates',
        ];

        $roots = [];
        foreach ($subdirs as $sd) {
            $roots[] = $themeDir . DIRECTORY_SEPARATOR . $sd;
        }
        return $roots;
    }

    private function scanDirectory($root, array &$hooksSeen)
    {
        try {
            $iter = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
                RecursiveIteratorIterator::LEAVES_ONLY
            );
        } catch (Exception $e) {
            return;
        }

        foreach ($iter as $file) {
            $path = $file->getPathname();
            if (!preg_match('/\.(tpl|php|twig|html)$/i', $path)) {
                continue;
            }
            // Skip large vendor/cache files just in case.
            if ($file->getSize() > 2 * 1024 * 1024) {
                continue;
            }
            $content = @file_get_contents($path);
            if ($content === false) {
                continue;
            }

            // {hook h='xxx'} / {hook h="xxx"} / {hook h=xxx ...}
            if (preg_match_all('/\{hook\s+h=[\'"]?([A-Za-z_][A-Za-z0-9_]*)[\'"]?/i', $content, $m1)) {
                foreach ($m1[1] as $name) {
                    $hooksSeen[$name] = true;
                }
            }
            // Hook::exec('xxx')
            if (preg_match_all('/Hook::exec\(\s*[\'"]([A-Za-z_][A-Za-z0-9_]*)[\'"]/i', $content, $m2)) {
                foreach ($m2[1] as $name) {
                    $hooksSeen[$name] = true;
                }
            }
        }
    }
}
