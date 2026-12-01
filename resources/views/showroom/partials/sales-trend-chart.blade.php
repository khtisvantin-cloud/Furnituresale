@php
    $points = $salesTrend ?? [];
    $maxRaw = 0.0;
    foreach ($points as $pt) {
        $maxRaw = max($maxRaw, (float) ($pt['sales'] ?? 0), (float) ($pt['collected'] ?? 0));
    }
    $yMax = $maxRaw > 0 ? (float) (ceil($maxRaw / 100) * 100) : 500.0;
    if ($yMax < 100) {
        $yMax = 100.0;
    }

    $chartLeft = 46;
    $chartRight = 626;
    $chartTop = 18;
    $chartBottom = 188;
    $chartWidth = $chartRight - $chartLeft;
    $chartHeight = $chartBottom - $chartTop;
    $count = max(1, count($points));
    $stepX = $count > 1 ? $chartWidth / ($count - 1) : $chartWidth;

    $salesCoords = [];
    $collectedCoords = [];
    foreach ($points as $idx => $pt) {
        $x = round($chartLeft + ($idx * $stepX), 2);
        $salesRatio = min(1.0, max(0.0, ((float) $pt['sales']) / $yMax));
        $collectedRatio = min(1.0, max(0.0, ((float) $pt['collected']) / $yMax));

        $salesY = round($chartBottom - ($salesRatio * $chartHeight), 2);
        $collectedY = round($chartBottom - ($collectedRatio * $chartHeight), 2);

        $salesCoords[] = ['x' => $x, 'y' => $salesY, 'val' => (float) $pt['sales'], 'day' => $pt['day'], 'date' => $pt['date']];
        $collectedCoords[] = ['x' => $x, 'y' => $collectedY, 'val' => (float) $pt['collected'], 'day' => $pt['day'], 'date' => $pt['date']];
    }

    $buildSmoothArea = static function (array $coords, float $bottom): array {
        if ($coords === []) {
            return ['line' => '', 'area' => ''];
        }
        $line = 'M '.$coords[0]['x'].' '.$coords[0]['y'];
        $total = count($coords);
        for ($i = 0; $i < $total - 1; $i++) {
            $curr = $coords[$i];
            $next = $coords[$i + 1];
            $midX = round(($curr['x'] + $next['x']) / 2, 2);
            $line .= " C {$midX} {$curr['y']}, {$midX} {$next['y']}, {$next['x']} {$next['y']}";
        }
        $firstX = $coords[0]['x'];
        $lastX = $coords[$total - 1]['x'];
        $area = "{$line} L {$lastX} {$bottom} L {$firstX} {$bottom} Z";

        return ['line' => $line, 'area' => $area];
    };

    $salesPaths = $buildSmoothArea($salesCoords, $chartBottom);
    $collectedPaths = $buildSmoothArea($collectedCoords, $chartBottom);
    $yTicks = [1.0, 0.8, 0.6, 0.4, 0.2, 0.0];
@endphp

<section class="card border-0 h-100">
    <div class="card-body p-4 d-flex flex-column justify-content-between">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h2 class="h6 mb-0 fw-bold" style="font-size: 16px;">{{ __('dashboard.sales_trend') }}</h2>
            <span class="small text-secondary fw-medium">{{ now()->format('F Y') }}</span>
        </div>

        <div class="w-100">
            <svg viewBox="0 0 650 222" class="w-100 h-auto" role="img" aria-label="{{ __('dashboard.chart_aria_label') }}">
                <defs>
                    <linearGradient id="forestWaveGrad" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="#174432" stop-opacity="0.95"/>
                        <stop offset="100%" stop-color="#285943" stop-opacity="0.55"/>
                    </linearGradient>
                    <linearGradient id="amberWaveGrad" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="#df9326" stop-opacity="0.72"/>
                        <stop offset="100%" stop-color="#df9326" stop-opacity="0.16"/>
                    </linearGradient>
                    <linearGradient id="amberBarGrad" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="#e39222"/>
                        <stop offset="100%" stop-color="#bd6e10"/>
                    </linearGradient>
                </defs>

                @foreach ($yTicks as $tick)
                    @php
                        $gy = round($chartBottom - ($tick * $chartHeight), 2);
                        $labelVal = (int) round($tick * $yMax);
                    @endphp
                    <line x1="{{ $chartLeft }}" y1="{{ $gy }}" x2="{{ $chartRight }}" y2="{{ $gy }}"
                          stroke="#ebe5d9" stroke-width="1" stroke-dasharray="{{ $tick === 0.0 ? '0' : '3 3' }}"/>
                    <text x="{{ $chartLeft - 10 }}" y="{{ $gy + 4 }}"
                          text-anchor="end" fill="#6d756e" font-size="11" font-family="Inter, sans-serif">
                        {{ $labelVal }}
                    </text>
                @endforeach

                @if ($salesPaths['area'] !== '')
                    <path d="{{ $salesPaths['area'] }}" fill="url(#forestWaveGrad)"/>
                    <path d="{{ $salesPaths['line'] }}" fill="none" stroke="#143c2c" stroke-width="2"/>
                @endif

                @if ($collectedPaths['area'] !== '')
                    <path d="{{ $collectedPaths['area'] }}" fill="url(#amberWaveGrad)"/>
                    <path d="{{ $collectedPaths['line'] }}" fill="none" stroke="#d8861c" stroke-width="2"/>
                @endif

                @foreach ($collectedCoords as $idx => $bar)
                    @php
                        $barHeight = max(3, round($chartBottom - $bar['y'], 2));
                        $barY = round($chartBottom - $barHeight, 2);
                        $salesAmount = number_format($salesCoords[$idx]['val'] ?? 0, 2);
                        $paidAmount = number_format($bar['val'], 2);
                        $dayLabel = __('dashboard.days.'.$bar['day']);
                    @endphp
                    <g>
                        <title>{{ $dayLabel }} ({{ $bar['date'] }}): {{ __('dashboard.sales_short') }} ${{ $salesAmount }} · {{ __('dashboard.collected_short') }} ${{ $paidAmount }}</title>
                        <rect x="{{ $bar['x'] - 8 }}" y="{{ $barY }}" width="16" height="{{ $barHeight }}" rx="4"
                              fill="url(#amberBarGrad)" opacity="{{ $bar['val'] > 0 ? '0.95' : '0.28' }}"/>
                        <text x="{{ $bar['x'] }}" y="{{ $chartBottom + 22 }}"
                              text-anchor="middle" fill="#4f5952" font-size="11.5" font-weight="500" font-family="Inter, 'Kantumruy Pro', sans-serif">
                            {{ $dayLabel }}
                        </text>
                    </g>
                @endforeach
            </svg>
        </div>
    </div>
</section>
