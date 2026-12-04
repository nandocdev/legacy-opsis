<div class="grid grid-cols-2 gap-2.5 sm:gap-3 lg:grid-cols-3 xl:grid-cols-6">
    @foreach($heroKpis as $kpi)
        @php
            $color = match ($kpi['status'] ?? 'neutral') {
                'danger' => 'danger',
                'warning' => 'warning',
                'success' => 'success',
                default => 'default',
            };
            $delta = $kpi['delta'] ?? null;
            $trendDir = str_contains((string) $delta, '+') ? 'up' : (str_contains((string) $delta, '-') ? 'down' : null);
        @endphp
        <x-wfm.kpi
            :value="$kpi['value']"
            :label="$kpi['label']"
            :comparison="'vs ayer'"
            :trend="$delta"
            :trendDirection="$trendDir"
            :icon="$kpi['icon'] ?? null"
            :color="$color"
        />
    @endforeach
</div>
