<?php

namespace App\Support;

// Decides which part of the site a page belongs to, so each section
// can have its own colour and icon. Used only by the layouts and components.
class Section
{
    // route name pattern => [colour, icon]
    private const MAP = [
        'family.*' => ['rose', 'users'],
        'health.*' => ['rose', 'users'],
        'caregivers.*' => ['lilac', 'heart'],
        'timeline.*' => ['peri', 'timeline'],
        'visits.*' => ['sky', 'clipboard'],
        'appointments.*' => ['peach', 'calendar'],
        'tests.*' => ['aqua', 'flask'],
        'medications.*' => ['mint', 'pill'],
        'reminders.*' => ['lemon', 'alarm'],
        'adherence.*' => ['lilac', 'chart'],
        'vaccinations.*' => ['aqua', 'syringe'],
        'documents.*' => ['sky', 'file'],
        'measurements.*' => ['rose', 'activity'],
        'notifications.*' => ['peach', 'bell'],
        'sharing.*' => ['peri', 'share'],
        'share.*' => ['peri', 'share'],
        'export.*' => ['mint', 'download'],
        'audit.*' => ['lemon', 'clock'],
        'doctor.*' => ['aqua', 'shield'],
        'admin.*' => ['aqua', 'stethoscope'],
        'profile.*' => ['lilac', 'user'],
    ];

    private const HUES = ['peri', 'rose', 'sky', 'peach', 'mint', 'lemon', 'lilac', 'aqua'];

    public static function hue(): string
    {
        return self::find()[0];
    }

    public static function icon(): ?string
    {
        return self::find()[1];
    }

    // The colour of a menu link, from the route it opens.
    public static function hueFor(string $routeName): string
    {
        foreach (self::MAP as $pattern => $section) {
            if (str_starts_with($routeName, rtrim($pattern, '*'))) {
                return $section[0];
            }
        }

        return 'peri';
    }

    // Every person keeps the same colour everywhere on the site.
    public static function hueForName(string $name): string
    {
        return self::HUES[(crc32($name) & 0x7FFFFFFF) % count(self::HUES)];
    }

    private static function find(): array
    {
        foreach (self::MAP as $pattern => $section) {
            if (request()->routeIs($pattern)) {
                return $section;
            }
        }

        return ['peri', null];
    }
}
