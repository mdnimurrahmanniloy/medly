<?php

namespace App\Services;

use Illuminate\Support\Collection;

// Turns a list of readings into the numbers needed to draw a line chart as an SVG.
// It only works out positions. The page draws them.
class ChartBuilder
{
    public const WIDTH = 720;
    public const HEIGHT = 300;
    private const LEFT = 56;
    private const RIGHT = 24;
    private const TOP = 20;
    private const BOTTOM = 40;

    // $points: items of ['time' => Carbon, 'value' => float, 'status' => 'normal|high|low'], oldest first.
    // $min and $max: the normal range, or null when there is none.
    public static function line(Collection $points, ?float $min, ?float $max): array
    {
        $plotWidth = self::WIDTH - self::LEFT - self::RIGHT;
        $plotHeight = self::HEIGHT - self::TOP - self::BOTTOM;

        // The vertical scale covers the readings and the normal range, with a little room.
        $values = $points->pluck('value')->all();
        if ($min !== null) {
            $values[] = $min;
        }
        if ($max !== null) {
            $values[] = $max;
        }

        $low = min($values);
        $high = max($values);
        if ($low === $high) {
            $low -= 1;
            $high += 1;
        }
        $room = ($high - $low) * 0.1;
        $low -= $room;
        $high += $room;

        $y = fn (float $value) => self::TOP + (1 - ($value - $low) / ($high - $low)) * $plotHeight;

        $first = $points->first()['time']->timestamp;
        $last = $points->last()['time']->timestamp;
        $span = max(1, $last - $first);

        $x = function (int $timestamp) use ($points, $first, $span, $plotWidth) {
            if ($points->count() === 1) {
                return self::LEFT + $plotWidth / 2;
            }

            return self::LEFT + ($timestamp - $first) / $span * $plotWidth;
        };

        $colors = ['normal' => '#16a34a', 'high' => '#dc2626', 'low' => '#0284c7'];

        $dots = $points->map(fn ($point) => [
            'x' => round($x($point['time']->timestamp), 1),
            'y' => round($y($point['value']), 1),
            'status' => $point['status'],
            'color' => $colors[$point['status']] ?? $colors['normal'],
            'label' => $point['time']->format('d M Y, H:i') . ': ' . $point['value'],
        ])->values()->all();

        // The shaded "normal" band.
        $band = null;
        if ($min !== null && $max !== null) {
            $band = [
                'x' => self::LEFT,
                'y' => round($y($max), 1),
                'width' => $plotWidth,
                'height' => round($y($min) - $y($max), 1),
            ];
        }

        // Five labels on the vertical axis.
        $yTicks = [];
        for ($i = 0; $i < 5; $i++) {
            $value = $low + ($high - $low) * $i / 4;
            $yTicks[] = ['y' => round($y($value), 1), 'label' => (string) round($value, 1)];
        }

        // Dates under the horizontal axis: first, middle, last.
        $xTicks = [['x' => $dots[0]['x'], 'label' => $points->first()['time']->format('d M')]];
        if ($points->count() > 2) {
            $middle = $points->get((int) floor($points->count() / 2));
            $xTicks[] = ['x' => round($x($middle['time']->timestamp), 1), 'label' => $middle['time']->format('d M')];
        }
        if ($points->count() > 1) {
            $xTicks[] = ['x' => end($dots)['x'], 'label' => $points->last()['time']->format('d M')];
        }

        return [
            'width' => self::WIDTH,
            'height' => self::HEIGHT,
            'left' => self::LEFT,
            'right' => self::WIDTH - self::RIGHT,
            'bottom' => self::HEIGHT - self::BOTTOM,
            'points' => $dots,
            'polyline' => implode(' ', array_map(fn ($dot) => $dot['x'] . ',' . $dot['y'], $dots)),
            'band' => $band,
            'yTicks' => $yTicks,
            'xTicks' => $xTicks,
        ];
    }
}
