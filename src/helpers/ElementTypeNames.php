<?php

declare(strict_types=1);

namespace anvildev\trails\helpers;

/**
 * Maps an element type to every class name that audit logs can store for it.
 *
 * Craft 6 renamed the core element classes (for example `craft\elements\Entry`
 * is now `CraftCms\Cms\Entry\Elements\Entry`) and keeps the old names as
 * aliases. Logs written on Craft 5 store the old name, and logs written on
 * Craft 6 store the new one. The stored rows stay as they are, because the
 * name is part of each row's hash. A query for one element must match both.
 */
final class ElementTypeNames
{
    /**
     * The core element types that Craft 6 renamed in its `elements` table.
     * Mirrors the yii2-adapter's own legacy/modern element type map.
     */
    private const RENAMED = [
        'craft\\elements\\Address' => 'CraftCms\\Cms\\Address\\Elements\\Address',
        'craft\\elements\\Asset' => 'CraftCms\\Cms\\Asset\\Elements\\Asset',
        'craft\\elements\\Entry' => 'CraftCms\\Cms\\Entry\\Elements\\Entry',
        'craft\\elements\\User' => 'CraftCms\\Cms\\User\\Elements\\User',
    ];

    /**
     * Returns the given type and every other name for the same class.
     *
     * @return non-empty-list<string>
     */
    public static function equivalents(string $type): array
    {
        $type = ltrim($type, '\\');
        $names = [$type];

        $modern = self::RENAMED[$type] ?? null;
        if ($modern !== null) {
            $names[] = $modern;
        }

        $legacy = array_search($type, self::RENAMED, true);
        if ($legacy !== false) {
            $names[] = $legacy;
        }

        return array_values(array_unique($names));
    }
}
