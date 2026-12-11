<?php

namespace App\View\Components;

use App\Support\Format;
use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * Histogramme SVG rendu côté serveur (aucun script, compatible CSP) :
 * une ou deux séries, axe à zéro, quadrillage discret, info-bulle au survol de chaque colonne.
 *
 * <x-bar-chart :labels="['Jan', 'Fév']" :series="[['name' => 'CA', 'values' => [10, 20]]]" />
 */
class BarChart extends Component
{
    public const PAD_LEFT = 64;

    public const PAD_BOTTOM = 28;

    public const PAD_TOP = 12;

    /** @var list<array{y: float, label: string}> */
    public array $ticks = [];

    /** @var list<array{x: float, w: float, label: string, tip: string, bars: list<array{path: string, class: string}>}> */
    public array $columns = [];

    public float $baseline;

    /**
     * @param  list<string>  $labels
     * @param  list<array{name: string, values: list<float|int>}>  $series
     */
    public function __construct(public array $labels, public array $series, public int $height = 240, public string $title = '', public int $width = 720)
    {
        $max = max(1, ...array_map(fn ($s) => max([0, ...array_map('floatval', $s['values'])]), $series));
        $step = $this->niceStep($max / 4);
        $top = $step * ceil($max / $step);
        $plotHeight = $height - self::PAD_TOP - self::PAD_BOTTOM;
        $this->baseline = $height - self::PAD_BOTTOM;
        $y = fn (float $v) => $this->baseline - ($v / $top) * $plotHeight;

        for ($v = 0; $v <= $top + 0.001; $v += $step) {
            $this->ticks[] = ['y' => round($y($v), 1), 'label' => $this->short($v)];
        }

        $count = max(1, count($labels));
        $slot = ($this->width - self::PAD_LEFT) / $count;
        $groupWidth = min(56, $slot * 0.7);
        $barWidth = ($groupWidth - 2 * (count($series) - 1)) / max(1, count($series));

        // Colonnes étroites : libellé abrégé (« Janv. 26 » → « Janv. »), un sur deux au-delà de 16 colonnes ; le libellé complet reste dans l'info-bulle.
        $axisLabel = fn (int $i, string $label) => ($count > 16 && $i % 2) ? '' : ($slot < 60 ? explode(' ', $label)[0] : $label);

        foreach ($labels as $i => $label) {
            $x0 = self::PAD_LEFT + $i * $slot + ($slot - $groupWidth) / 2;
            $bars = [];
            $tip = [$label];
            foreach ($series as $s => $serie) {
                $value = (float) ($serie['values'][$i] ?? 0);
                $tip[] = $serie['name'].' : '.Format::money($value);
                if ($value <= 0) {
                    continue;
                }
                $bx = $x0 + $s * ($barWidth + 2);
                $bars[] = ['path' => $this->bar($bx, $y($value), $barWidth), 'class' => 'series-'.($s + 1)];
            }
            $this->columns[] = ['x' => round(self::PAD_LEFT + $i * $slot, 1), 'w' => round($slot, 1), 'cx' => round(self::PAD_LEFT + ($i + 0.5) * $slot, 1),
                'label' => $axisLabel($i, $label), 'tip' => implode("\n", $tip), 'bars' => $bars];
        }
    }

    /** Barre à coins supérieurs arrondis (4 px), ancrée sur l'axe. */
    private function bar(float $x, float $top, float $w): string
    {
        $h = $this->baseline - $top;
        $r = min(4, $w / 2, $h);
        $f = fn ($n) => round($n, 1);

        return 'M'.$f($x).','.$f($this->baseline).' V'.$f($top + $r).' Q'.$f($x).','.$f($top).' '.$f($x + $r).','.$f($top)
            .' H'.$f($x + $w - $r).' Q'.$f($x + $w).','.$f($top).' '.$f($x + $w).','.$f($top + $r).' V'.$f($this->baseline).' Z';
    }

    private function niceStep(float $raw): float
    {
        $raw = max($raw, 1);
        $magnitude = 10 ** floor(log10($raw));
        foreach ([1, 2, 2.5, 5, 10] as $m) {
            if ($m * $magnitude >= $raw) {
                return $m * $magnitude;
            }
        }

        return 10 * $magnitude;
    }

    private function short(float $v): string
    {
        return match (true) {
            $v >= 1_000_000_000 => Format::number($v / 1_000_000_000, $v % 1_000_000_000 ? 1 : 0).' Md',
            $v >= 1_000_000 => Format::number($v / 1_000_000, fmod($v, 1_000_000) ? 1 : 0).' M',
            $v >= 1_000 => Format::number($v / 1_000, fmod($v, 1_000) ? 1 : 0).' k',
            default => Format::number($v),
        };
    }

    public function render(): View
    {
        return view('components.bar-chart');
    }
}
