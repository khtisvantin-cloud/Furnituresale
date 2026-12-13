@php
    $points = $salesTrend ?? [];
    $maxRaw = 0.0;
    $total7dSales = 0.0;
    $total7dCollected = 0.0;

    foreach ($points as $pt) {
        $sVal = max(0.0, (float) ($pt['sales'] ?? 0));
        $cVal = max(0.0, (float) ($pt['collected'] ?? 0));
        $maxRaw = max($maxRaw, $sVal, $cVal);
        $total7dSales += $sVal;
        $total7dCollected += $cVal;
    }

    // Choose a clean human-friendly Y-axis step (5 segments) so ticks are round numbers ($0, $500, $1,000...)
    $niceSteps = [20, 50, 100, 150, 200, 250, 500, 1000, 1500, 2000, 2500, 5000, 10000, 20000, 50000];
    $rawStep = $maxRaw > 0 ? ($maxRaw / 4.6) : 100.0;
    $chosenStep = 100.0;
    foreach ($niceSteps as $candidate) {
        if ($candidate >= $rawStep) {
            $chosenStep = (float) $candidate;
            break;
        }
        $chosenStep = (float) ceil($rawStep / 1000) * 1000.0;
    }
    $yMax = max(100.0, $chosenStep * 5.0);

    $chartLeft = 56;
    $chartRight = 636;
    $chartTop = 18;
    $chartBottom = 192;
    $chartWidth = $chartRight - $chartLeft;
    $chartHeight = $chartBottom - $chartTop;
    $count = max(1, count($points));
    $stepX = $count > 1 ? $chartWidth / ($count - 1) : $chartWidth;

    $salesCoords = [];
    $collectedCoords = [];
    foreach ($points as $idx => $pt) {
        $x = round($chartLeft + ($idx * $stepX), 2);
        $sVal = max(0.0, (float) ($pt['sales'] ?? 0));
        $cVal = max(0.0, (float) ($pt['collected'] ?? 0));

        $salesRatio = min(1.0, max(0.0, $sVal / $yMax));
        $collectedRatio = min(1.0, max(0.0, $cVal / $yMax));

        $salesY = round($chartBottom - ($salesRatio * $chartHeight), 2);
        $collectedY = round($chartBottom - ($collectedRatio * $chartHeight), 2);
        $dayLabel = __('dashboard.days.'.$pt['day']);

        $salesCoords[] = [
            'x' => $x,
            'y' => $salesY,
            'val' => $sVal,
            'day' => $pt['day'],
            'day_label' => $dayLabel,
            'date' => $pt['date'],
        ];
        $collectedCoords[] = [
            'x' => $x,
            'y' => $collectedY,
            'val' => $cVal,
            'day' => $pt['day'],
            'day_label' => $dayLabel,
            'date' => $pt['date'],
        ];
    }

    /**
     * Fritsch-Carlson monotone cubic spline so curves stay silky-smooth and never dip below $0 baseline.
     */
    $buildMonotoneArea = static function (array $coords, float $bottom): array {
        $n = count($coords);
        if ($n === 0) {
            return ['line' => '', 'area' => ''];
        }
        if ($n === 1) {
            $pt = $coords[0];
            $line = "M {$pt['x']} {$pt['y']}";

            return ['line' => $line, 'area' => "{$line} L {$pt['x']} {$bottom} Z"];
        }

        $dx = [];
        $dy = [];
        $slopes = [];
        for ($i = 0; $i < $n - 1; $i++) {
            $dx[$i] = max(0.001, $coords[$i + 1]['x'] - $coords[$i]['x']);
            $dy[$i] = $coords[$i + 1]['y'] - $coords[$i]['y'];
            $slopes[$i] = $dy[$i] / $dx[$i];
        }

        $tangents = [];
        $tangents[0] = $slopes[0];
        $tangents[$n - 1] = $slopes[$n - 2];
        for ($i = 1; $i < $n - 1; $i++) {
            if ($slopes[$i - 1] * $slopes[$i] <= 0.0) {
                $tangents[$i] = 0.0;
            } else {
                $tangents[$i] = ($slopes[$i - 1] + $slopes[$i]) / 2.0;
            }
        }

        for ($i = 0; $i < $n - 1; $i++) {
            if (abs($slopes[$i]) < 1e-6) {
                $tangents[$i] = 0.0;
                $tangents[$i + 1] = 0.0;
            } else {
                $alpha = $tangents[$i] / $slopes[$i];
                $beta = $tangents[$i + 1] / $slopes[$i];
                $hypot = hypot($alpha, $beta);
                if ($hypot > 3.0) {
                    $tau = 3.0 / $hypot;
                    $tangents[$i] = $tau * $alpha * $slopes[$i];
                    $tangents[$i + 1] = $tau * $beta * $slopes[$i];
                }
            }
        }

        $line = 'M '.$coords[0]['x'].' '.$coords[0]['y'];
        for ($i = 0; $i < $n - 1; $i++) {
            $p0 = $coords[$i];
            $p1 = $coords[$i + 1];
            $h = $dx[$i];
            $cp1x = round($p0['x'] + ($h / 3.0), 2);
            $cp1y = round(min($bottom, $p0['y'] + ($tangents[$i] * $h / 3.0)), 2);
            $cp2x = round($p1['x'] - ($h / 3.0), 2);
            $cp2y = round(min($bottom, $p1['y'] - ($tangents[$i + 1] * $h / 3.0)), 2);
            $line .= " C {$cp1x} {$cp1y}, {$cp2x} {$cp2y}, {$p1['x']} {$p1['y']}";
        }

        $firstX = $coords[0]['x'];
        $lastX = $coords[$n - 1]['x'];
        $area = "{$line} L {$lastX} {$bottom} L {$firstX} {$bottom} Z";

        return ['line' => $line, 'area' => $area];
    };

    $salesPaths = $buildMonotoneArea($salesCoords, $chartBottom);
    $collectedPaths = $buildMonotoneArea($collectedCoords, $chartBottom);
    $yTicks = [1.0, 0.8, 0.6, 0.4, 0.2, 0.0];

    $formatYAxisDollar = static function (float $val): string {
        if ($val >= 10000) {
            return '$'.rtrim(rtrim(number_format($val / 1000, 1), '0'), '.').'k';
        }

        return '$'.number_format((int) round($val));
    };
@endphp

<style>
    .sales-trend-card {
        background: #ffffff !important;
        border: 1px solid #EAE6DF !important;
        border-radius: 16px !important;
        box-shadow: 0 4px 20px rgb(20 58 40 / 5%) !important;
    }

    .trend-date-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #F6F3EC;
        color: #5C5952;
        border: 1px solid #EAE4D7;
        border-radius: 999px;
        padding: 4px 12px;
        font-size: 12px;
        font-weight: 600;
    }

    .trend-kpi-pill {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 5px 12px;
        border-radius: 10px;
        background: #FAF8F4;
        border: 1px solid #ECE6DA;
        font-size: 12px;
        color: #525D56;
        font-variant-numeric: tabular-nums;
    }

    .trend-kpi-dot {
        width: 9px;
        height: 9px;
        border-radius: 999px;
        flex-shrink: 0;
    }

    .trend-kpi-pill strong {
        color: #17221b;
        font-weight: 700;
        font-size: 13px;
    }

    .trend-svg-wrap {
        position: relative;
        width: 100%;
    }

    .trend-floating-tooltip {
        position: absolute;
        top: 8px;
        left: 0;
        transform: translate(-50%, 0);
        background: rgb(20 34 27 / 96%);
        color: #ffffff;
        padding: 9px 13px;
        border-radius: 11px;
        border: 1px solid rgb(233 214 171 / 24%);
        box-shadow: 0 10px 26px rgb(0 0 0 / 20%);
        font-size: 12px;
        line-height: 1.45;
        pointer-events: none;
        opacity: 0;
        visibility: hidden;
        transition: opacity .14s ease, visibility .14s ease;
        z-index: 15;
        white-space: nowrap;
        font-variant-numeric: tabular-nums;
    }

    .trend-floating-tooltip.is-visible {
        opacity: 1;
        visibility: visible;
    }

    .trend-node-dot {
        transition: r .15s ease, stroke-width .15s ease;
    }

    .trend-day-group.is-hovered .trend-node-dot {
        r: 6;
        stroke-width: 3;
    }

    .trend-day-group.is-hovered .trend-x-label {
        fill: #143A28;
        font-weight: 700;
    }
</style>

<section class="card sales-trend-card border-0 h-100" id="salesTrendCard">
    <div class="card-body p-4 d-flex flex-column justify-content-between gap-3">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
            <div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <h2 class="h6 mb-0 fw-bold" style="font-size: 16px; color: #17221b;">{{ __('dashboard.sales_trend') }}</h2>
                    <span class="trend-date-pill">
                        <i class="fa-regular fa-calendar" aria-hidden="true"></i>
                        <span>{{ now()->locale(app()->getLocale())->translatedFormat('F Y') }}</span>
                    </span>
                </div>
            </div>

            <div class="d-flex align-items-center flex-wrap gap-2">
                <span class="trend-kpi-pill">
                    <span class="trend-kpi-dot" style="background: #1E4433;" aria-hidden="true"></span>
                    <span>{{ __('dashboard.trend_7day_sales') }}:</span>
                    <strong>${{ number_format($total7dSales, 2) }}</strong>
                </span>
                <span class="trend-kpi-pill">
                    <span class="trend-kpi-dot" style="background: #D99B43;" aria-hidden="true"></span>
                    <span>{{ __('dashboard.trend_7day_collected') }}:</span>
                    <strong>${{ number_format($total7dCollected, 2) }}</strong>
                </span>
            </div>
        </div>

        <div class="trend-svg-wrap my-auto">
            <div id="salesTrendTooltip" class="trend-floating-tooltip" role="status" aria-live="polite"></div>

            <svg viewBox="0 0 656 232" class="w-100 h-auto" role="img" aria-label="{{ __('dashboard.chart_aria_label') }}">
                <defs>
                    <linearGradient id="cleanSalesAreaGrad" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="#1E4433" stop-opacity="0.20"/>
                        <stop offset="88%" stop-color="#1E4433" stop-opacity="0.02"/>
                        <stop offset="100%" stop-color="#1E4433" stop-opacity="0.0"/>
                    </linearGradient>
                    <linearGradient id="cleanCollectedAreaGrad" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="#D99B43" stop-opacity="0.16"/>
                        <stop offset="90%" stop-color="#D99B43" stop-opacity="0.01"/>
                        <stop offset="100%" stop-color="#D99B43" stop-opacity="0.0"/>
                    </linearGradient>
                </defs>

                @foreach ($yTicks as $tick)
                    @php
                        $gy = round($chartBottom - ($tick * $chartHeight), 2);
                        $labelVal = $tick * $yMax;
                    @endphp
                    <line x1="{{ $chartLeft }}" y1="{{ $gy }}" x2="{{ $chartRight }}" y2="{{ $gy }}"
                          stroke="{{ $tick === 0.0 ? '#DED7C8' : '#EFEAE0' }}"
                          stroke-width="1"
                          stroke-dasharray="{{ $tick === 0.0 ? '0' : '4 4' }}"/>
                    <text x="{{ $chartLeft - 10 }}" y="{{ $gy + 4 }}"
                          text-anchor="end"
                          fill="#767E78"
                          font-size="11"
                          font-weight="500"
                          font-family="'Plus Jakarta Sans', 'Noto Sans Khmer', sans-serif">
                        {{ $formatYAxisDollar($labelVal) }}
                    </text>
                @endforeach

                {{-- Vertical hover guide line --}}
                <line id="trendGuideLine"
                      x1="{{ $chartLeft }}"
                      y1="{{ $chartTop }}"
                      x2="{{ $chartLeft }}"
                      y2="{{ $chartBottom }}"
                      stroke="#C9B793"
                      stroke-width="1.3"
                      stroke-dasharray="3 3"
                      opacity="0"/>

                {{-- Collected smooth area & line --}}
                @if ($collectedPaths['area'] !== '')
                    <path d="{{ $collectedPaths['area'] }}" fill="url(#cleanCollectedAreaGrad)"/>
                    <path d="{{ $collectedPaths['line'] }}"
                          fill="none"
                          stroke="#D99B43"
                          stroke-width="2.4"
                          stroke-linecap="round"
                          stroke-linejoin="round"/>
                @endif

                {{-- Sales smooth area & line --}}
                @if ($salesPaths['area'] !== '')
                    <path d="{{ $salesPaths['area'] }}" fill="url(#cleanSalesAreaGrad)"/>
                    <path d="{{ $salesPaths['line'] }}"
                          fill="none"
                          stroke="#1E4433"
                          stroke-width="2.7"
                          stroke-linecap="round"
                          stroke-linejoin="round"/>
                @endif

                {{-- Data point dots, X-axis labels & interactive hover hitboxes --}}
                @foreach ($salesCoords as $idx => $sPt)
                    @php
                        $cPt = $collectedCoords[$idx];
                        $zoneHalf = $count > 1 ? round($stepX / 2, 2) : 40;
                        $zoneX = max($chartLeft - 14, round($sPt['x'] - $zoneHalf, 2));
                        $zoneRight = min($chartRight + 14, round($sPt['x'] + $zoneHalf, 2));
                        $zoneW = max(24, round($zoneRight - $zoneX, 2));
                    @endphp
                    <g class="trend-day-group"
                       data-x="{{ $sPt['x'] }}"
                       data-day="{{ $sPt['day_label'] }}"
                       data-date="{{ $sPt['date'] }}"
                       data-sales="${{ number_format($sPt['val'], 2) }}"
                       data-collected="${{ number_format($cPt['val'], 2) }}"
                       data-sales-label="{{ __('dashboard.sales_short') }}"
                       data-collected-label="{{ __('dashboard.collected_short') }}">
                        <circle class="trend-node-dot"
                                cx="{{ $cPt['x'] }}"
                                cy="{{ $cPt['y'] }}"
                                r="4"
                                fill="#FFFFFF"
                                stroke="#D99B43"
                                stroke-width="2.3"/>
                        <circle class="trend-node-dot"
                                cx="{{ $sPt['x'] }}"
                                cy="{{ $sPt['y'] }}"
                                r="4.2"
                                fill="#FFFFFF"
                                stroke="#1E4433"
                                stroke-width="2.5"/>
                        <text class="trend-x-label"
                              x="{{ $sPt['x'] }}"
                              y="{{ $chartBottom + 23 }}"
                              text-anchor="middle"
                              fill="#545E57"
                              font-size="11.5"
                              font-weight="600"
                              font-family="'Plus Jakarta Sans', 'Noto Sans Khmer', sans-serif">
                            {{ $sPt['day_label'] }}
                        </text>
                        <rect x="{{ $zoneX }}"
                              y="{{ $chartTop - 6 }}"
                              width="{{ $zoneW }}"
                              height="{{ $chartHeight + 34 }}"
                              fill="transparent"
                              style="cursor: pointer;"/>
                    </g>
                @endforeach
            </svg>
        </div>
    </div>
</section>

<script>
(() => {
    const card = document.getElementById('salesTrendCard');
    if (!card || card.dataset.bound === '1') return;
    card.dataset.bound = '1';

    const tooltip = card.querySelector('#salesTrendTooltip');
    const guideLine = card.querySelector('#trendGuideLine');
    const svg = card.querySelector('svg');
    const groups = Array.from(card.querySelectorAll('.trend-day-group'));

    if (!tooltip || !guideLine || !svg || groups.length === 0) return;

    const escapeText = (val) => String(val ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;');

    groups.forEach((group) => {
        group.addEventListener('mouseenter', () => {
            groups.forEach((g) => g.classList.remove('is-hovered'));
            group.classList.add('is-hovered');

            const svgX = Number(group.dataset.x || 0);
            guideLine.setAttribute('x1', String(svgX));
            guideLine.setAttribute('x2', String(svgX));
            guideLine.setAttribute('opacity', '1');

            tooltip.innerHTML = `
                <div style="font-weight:700;color:#E9D6AB;margin-bottom:3px;">${escapeText(group.dataset.day)} · ${escapeText(group.dataset.date)}</div>
                <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;">
                    <span style="display:inline-flex;align-items:center;gap:5px;"><span style="width:7px;height:7px;border-radius:99px;background:#44B883;display:inline-block;"></span>${escapeText(group.dataset.salesLabel)}</span>
                    <strong>${escapeText(group.dataset.sales)}</strong>
                </div>
                <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;">
                    <span style="display:inline-flex;align-items:center;gap:5px;"><span style="width:7px;height:7px;border-radius:99px;background:#E8AD55;display:inline-block;"></span>${escapeText(group.dataset.collectedLabel)}</span>
                    <strong>${escapeText(group.dataset.collected)}</strong>
                </div>
            `;

            const pctLeft = Math.min(84, Math.max(16, (svgX / 656) * 100));
            tooltip.style.left = pctLeft + '%';
            tooltip.classList.add('is-visible');
        });
    });

    svg.addEventListener('mouseleave', () => {
        groups.forEach((g) => g.classList.remove('is-hovered'));
        guideLine.setAttribute('opacity', '0');
        tooltip.classList.remove('is-visible');
    });
})();
</script>
