<?php

namespace App\Enums;

/**
 * Prebuilt backgrounds for the Candidate Platform Viewer.
 * CSS lives in resources/css/app.css (".theme-*" classes).
 * Text always sits on a scrim panel so it stays readable on any background.
 */
enum BackgroundTheme: string
{
    case Coral = 'coral';
    case MinimalLight = 'minimal-light';
    case InkDark = 'ink-dark';
    case BlueGradient = 'blue-gradient';
    case Mesh = 'mesh';
    case Geometric = 'geometric';
    case SchoolColors = 'school-colors';
    case Custom = 'custom';

    public function label(): string
    {
        return match ($this) {
            self::Coral => 'Campus coral',
            self::MinimalLight => 'Minimal light',
            self::InkDark => 'Deep blue',
            self::BlueGradient => 'Blue gradient',
            self::Mesh => 'Gradient mesh',
            self::Geometric => 'Geometric pattern',
            self::SchoolColors => 'School colors',
            self::Custom => 'Custom image',
        };
    }

    public function cssClass(): string
    {
        return 'theme-'.$this->value;
    }

    /** Scrim behind text: "light" panel or "dark" panel. */
    public function scrim(): string
    {
        return match ($this) {
            self::Coral, self::MinimalLight, self::Geometric, self::Mesh => 'light',
            self::InkDark, self::BlueGradient, self::Custom => 'dark',
            self::SchoolColors => self::isDarkColor(config('voting.school_colors.primary')) ? 'dark' : 'light',
        };
    }

    /** Themes that need no upload. */
    public static function prebuilt(): array
    {
        return array_values(array_filter(self::cases(), fn (self $t) => $t !== self::Custom));
    }

    /**
     * Relative luminance check (WCAG formula) used for automatic contrast.
     */
    public static function isDarkColor(?string $hex): bool
    {
        $hex = ltrim((string) $hex, '#');
        if (strlen($hex) !== 6 || ! ctype_xdigit($hex)) {
            return true;
        }

        $channels = array_map(function (string $pair) {
            $c = hexdec($pair) / 255;

            return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        }, str_split($hex, 2));

        $luminance = 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];

        return $luminance < 0.4;
    }
}
