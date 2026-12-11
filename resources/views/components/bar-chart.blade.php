<figure class="chart">
    @if (count($series) > 1)
        <figcaption class="chart-legend">
            @foreach ($series as $i => $serie)
                <span class="legend-item"><span class="legend-swatch series-{{ $i + 1 }}" aria-hidden="true"></span>{{ $serie['name'] }}</span>
            @endforeach
        </figcaption>
    @endif
    <svg viewBox="0 0 {{ $width }} {{ $height }}" role="img" aria-label="{{ $title ?: 'Graphique' }}" class="chart-svg" preserveAspectRatio="xMidYMid meet">
        @foreach ($ticks as $tick)
            <line x1="{{ App\View\Components\BarChart::PAD_LEFT }}" x2="{{ $width }}" y1="{{ $tick['y'] }}" y2="{{ $tick['y'] }}" class="chart-grid"></line>
            <text x="{{ App\View\Components\BarChart::PAD_LEFT - 8 }}" y="{{ $tick['y'] + 4 }}" class="chart-tick" text-anchor="end">{{ $tick['label'] }}</text>
        @endforeach
        @foreach ($columns as $column)
            <g class="chart-column" tabindex="0">
                <title>{{ $column['tip'] }}</title>
                <rect x="{{ $column['x'] }}" y="0" width="{{ $column['w'] }}" height="{{ $baseline }}" class="chart-hit"></rect>
                @foreach ($column['bars'] as $bar)
                    <path d="{{ $bar['path'] }}" class="chart-bar {{ $bar['class'] }}"></path>
                @endforeach
                <text x="{{ $column['cx'] }}" y="{{ $height - 8 }}" class="chart-tick" text-anchor="middle">{{ $column['label'] }}</text>
            </g>
        @endforeach
        <line x1="{{ App\View\Components\BarChart::PAD_LEFT }}" x2="{{ $width }}" y1="{{ $baseline }}" y2="{{ $baseline }}" class="chart-axis"></line>
    </svg>
</figure>
