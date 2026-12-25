<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Arr;

/**
 * Reads starter-content.json at the project root: the single place for the
 * template's default branding, SEO and welcome-page copy.
 *
 * Values saved in Admin > Settings override the defaults for the general
 * and seo groups.
 */
class StarterContent
{
    /** @var array<string, mixed>|null */
    private static ?array $content = null;

    /**
     * @return array<string, mixed>
     */
    public static function all(): array
    {
        if (self::$content === null) {
            $path = base_path('starter-content.json');
            $decoded = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;
            self::$content = is_array($decoded) ? $decoded : [];
        }

        return self::$content;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return Arr::get(self::all(), $key, $default);
    }

    /**
     * Default values for a settings group, keyed like the settings table.
     *
     * @return array<string, mixed>
     */
    public static function settingsDefaults(string $group): array
    {
        return match ($group) {
            'general' => [
                'app_name' => self::get('app.name', config('app.name')),
                'app_email' => self::get('app.email', ''),
                'app_phone' => self::get('app.phone', ''),
                'app_address' => self::get('app.address', ''),
            ],
            'seo' => [
                'meta_title' => self::get('seo.meta_title', ''),
                'meta_description' => self::get('seo.meta_description', ''),
                'meta_keywords' => self::get('seo.meta_keywords', ''),
            ],
            default => [],
        };
    }

    /**
     * A settings group with starter defaults filled in for empty values.
     *
     * @return array<string, mixed>
     */
    public static function settingsGroup(string $group): array
    {
        $saved = Setting::getGroup($group)->toArray();
        $defaults = self::settingsDefaults($group);

        foreach ($defaults as $key => $value) {
            if (! filled($saved[$key] ?? null)) {
                $saved[$key] = $value;
            }
        }

        return $saved;
    }

    /**
     * The application name: the saved setting, else starter-content.json.
     */
    public static function appName(): string
    {
        return (string) (Setting::getValue('app_name') ?: self::get('app.name', config('app.name')));
    }
}
