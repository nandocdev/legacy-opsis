<div wire:poll.60s>
    @php
        $adherenceColor = $avgAdherence >= $adherenceTarget ? 'success' : ($avgAdherence >= ($adherenceTarget - 5) ? 'warning' : 'danger');
        $slaColor = $slaPct >= $slaTarget ? 'success' : ($slaPct >= ($slaTarget - 5) ? 'warning' : 'danger');
        $occupancyColor = $occupancy >= $occupancyTarget ? 'success' : ($occupancy >= ($occupancyTarget - 10) ? 'warning' : 'danger');
        $asaColor = $avgQueueTime <= $queueTimeTarget ? 'success' : ($avgQueueTime <= ($queueTimeTarget * 1.5) ? 'warning' : 'danger');
        $coverageColor = $deficit >= 0 ? 'success' : 'danger';
    @endphp

    <div class="grid grid-cols-2 gap-2.5 sm:gap-3 xl:grid-cols-6">
        <x-wfm.kpi
            :value="(string) $connectedCount"
            label="Agentes conectados"
            :comparison="$agentDelta !== 0 ? (($agentDelta > 0 ? '+' : '') . $agentDelta . ' vs inicio') : 'Sin cambio'"
            :trend="abs($agentDelta) > 0 ? abs($agentDelta) . '' : null"
            :trendDirection="$agentDelta > 0 ? 'up' : ($agentDelta < 0 ? 'down' : null)"
            icon="users"
            color="info"
        />

        <x-wfm.kpi
            :value="$slaPct . '%'"
            label="SLA"
            :target="$slaTarget . '%'"
            icon="phone"
            :color="$slaColor"
        />

        <x-wfm.kpi
            :value="$avgAdherence . '%'"
            label="Adherencia"
            :target="$adherenceTarget . '%'"
            icon="check-badge"
            :color="$adherenceColor"
        />

        <x-wfm.kpi
            :value="$occupancy . '%'"
            label="Occupancy"
            :target="$occupancyTarget . '%'"
            icon="bolt"
            :color="$occupancyColor"
        />

        <x-wfm.kpi
            :value="$avgQueueTime . 's'"
            label="ASA"
            :target="'< ' . $queueTimeTarget . 's'"
            icon="clock"
            :color="$asaColor"
        />

        <x-wfm.kpi
            :value="($deficit > 0 ? '+' : '') . $deficit"
            label="Cobertura"
            :comparison="$deficit >= 0 ? 'Sin déficit' : 'Déficit de personal'"
            icon="{{ $deficit >= 0 ? 'shield-check' : 'shield-exclamation' }}"
            :color="$coverageColor"
        />
    </div>
</div>
