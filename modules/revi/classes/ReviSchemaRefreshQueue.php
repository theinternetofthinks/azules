<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

/** Bounded, best-effort refresh targets, shared by storefront and cron for one shop. */
class ReviSchemaRefreshQueue
{
    const LIMIT = 100;

    private $file;

    public function __construct($shopId)
    {
        $this->file = _PS_MODULE_DIR_ . 'revi/cache/schema_refresh_' . (int) $shopId . '.json';
    }

    public function add(array $target)
    {
        $this->edit(function (array $pending) use ($target) {
            $key = $target['product'] . '_' . $target['scope'] . '_' . $target['key'];
            if (isset($pending[$key])) {
                return $pending;
            }

            // Refresh organization data before browsing-driven product misses.
            $item = array($key => $target);
            return array_slice($target['product'] === 0 ? $item + $pending : $pending + $item, 0, self::LIMIT, true);
        });
    }

    public function first($limit)
    {
        $file = @fopen($this->file, 'rb');
        if (!$file) {
            return array();
        }

        $pending = @flock($file, LOCK_SH | LOCK_NB) ? $this->read($file) : array();
        fclose($file);
        return array_slice($pending, 0, $limit, true);
    }

    public function remove(array $keys)
    {
        if ($keys) {
            $this->edit(function (array $pending) use ($keys) {
                return array_diff_key($pending, array_flip($keys));
            });
        }
    }

    private function edit(callable $change)
    {
        $file = @fopen($this->file, 'c+b');
        if (!$file) {
            return;
        }

        // Never wait behind a concurrent request and never hold this lock during HTTP.
        if (@flock($file, LOCK_EX | LOCK_NB)) {
            $pending = $this->read($file);
            $updated = $change($pending);
            if ($updated !== $pending) {
                $json = json_encode($updated);
                if ($json !== false && rewind($file) && @fwrite($file, $json) === strlen($json)) {
                    @ftruncate($file, strlen($json));
                }
            }
        }
        fclose($file);
    }

    private function read($file)
    {
        $pending = json_decode(stream_get_contents($file), true);
        return is_array($pending) ? $pending : array();
    }
}
