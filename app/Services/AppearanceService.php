<?php

namespace App\Services;

class AppearanceService
{
    public const string COOKIE_NAME = 'estoque_appearance';

    public const string THEME_LIGHT = 'light';

    public const string THEME_DARK = 'dark';

    public const string DEFAULT_THEME = self::THEME_LIGHT;

    public const int COOKIE_LIFETIME_MINUTES = 525600;

    /**
     * Return all supported visual themes.
     *
     * @return list<string>
     */
    public function availableThemes(): array
    {
        return [
            self::THEME_LIGHT,
            self::THEME_DARK,
        ];
    }

    /**
     * Check whether a given theme identifier is supported.
     */
    public function isValidTheme(?string $theme): bool
    {
        if ($theme === null) {
            return false;
        }

        return in_array($theme, $this->availableThemes(), true);
    }

    /**
     * Resolve a stored theme value, falling back to the default theme when invalid or absent.
     */
    public function resolveTheme(?string $theme): string
    {
        if ($this->isValidTheme($theme)) {
            /** @var string $theme */
            return $theme;
        }

        return self::DEFAULT_THEME;
    }

    /**
     * Build the normalized payload required to persist the user's theme preference.
     *
     * @return array{theme: string, cookie_name: string, cookie_minutes: int}
     */
    public function preparePreferencePayload(string $theme): array
    {
        return [
            'theme' => $this->resolveTheme($theme),
            'cookie_name' => self::COOKIE_NAME,
            'cookie_minutes' => self::COOKIE_LIFETIME_MINUTES,
        ];
    }
}
