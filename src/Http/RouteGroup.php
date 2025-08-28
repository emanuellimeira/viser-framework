<?php

namespace Viser\Http;

class RouteGroup
{
    /**
     * Merge route group attributes.
     *
     * @param array $new
     * @param array $old
     * @return array
     */
    public static function merge(array $new, array $old): array
    {
        if (isset($new['domain'])) {
            unset($old['domain']);
        }

        $new = array_merge(static::formatAs($new, $old), [
            'namespace' => static::formatNamespace($new, $old),
            'prefix' => static::formatPrefix($new, $old),
            'where' => static::formatWhere($new, $old),
        ]);

        return array_merge_recursive(static::formatMiddleware($new, $old), $new);
    }

    /**
     * Format the namespace for the new group attributes.
     *
     * @param array $new
     * @param array $old
     * @return string|null
     */
    protected static function formatNamespace(array $new, array $old): ?string
    {
        if (isset($new['namespace'])) {
            return isset($old['namespace']) && !str_starts_with($new['namespace'], '\\')
                ? trim($old['namespace'], '\\').'\\'.trim($new['namespace'], '\\')
                : trim($new['namespace'], '\\');
        }

        return $old['namespace'] ?? null;
    }

    /**
     * Format the prefix for the new group attributes.
     *
     * @param array $new
     * @param array $old
     * @return string|null
     */
    protected static function formatPrefix(array $new, array $old): ?string
    {
        $oldPrefix = $old['prefix'] ?? null;
        $newPrefix = $new['prefix'] ?? null;

        if ($newPrefix !== null) {
            return trim($oldPrefix, '/').'/'.trim($newPrefix, '/');
        }

        return $oldPrefix;
    }

    /**
     * Format the "wheres" for the new group attributes.
     *
     * @param array $new
     * @param array $old
     * @return array
     */
    protected static function formatWhere(array $new, array $old): array
    {
        return array_merge(
            $old['where'] ?? [],
            $new['where'] ?? []
        );
    }

    /**
     * Format the "as" clause for the new group attributes.
     *
     * @param array $new
     * @param array $old
     * @return array
     */
    protected static function formatAs(array $new, array $old): array
    {
        if (isset($old['as'])) {
            $new['as'] = $old['as'].($new['as'] ?? '');
        }

        return $new;
    }

    /**
     * Format the middleware for the new group attributes.
     *
     * @param array $new
     * @param array $old
     * @return array
     */
    protected static function formatMiddleware(array $new, array $old): array
    {
        if (isset($new['middleware']) && isset($old['middleware'])) {
            if (is_string($new['middleware'])) {
                $new['middleware'] = [$new['middleware']];
            }

            if (is_string($old['middleware'])) {
                $old['middleware'] = [$old['middleware']];
            }

            $new['middleware'] = array_merge($old['middleware'], $new['middleware']);
        } elseif (isset($old['middleware'])) {
            $new['middleware'] = $old['middleware'];
        }

        return $new;
    }
}