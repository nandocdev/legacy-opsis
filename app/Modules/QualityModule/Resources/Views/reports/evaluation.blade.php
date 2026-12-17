@extends('reporting::reports.layout')

@section('content')
    <h1>Evaluación de Calidad</h1>

    <table>
        <tbody>
            <tr><th>Agente</th><td>{{ $evaluation->employee?->full_name }}</td></tr>
            <tr><th>Cola</th><td>{{ $evaluation->queue?->name }}</td></tr>
            <tr><th>Interacción</th><td>#{{ $evaluation->call_record_id ?? $evaluation->interaction_id ?? '—' }}</td></tr>
            <tr><th>Origen</th><td>{{ $result['origin']['source_label'] ?? 'ACD automático' }} ({{ $result['origin']['metadata_source'] ?? 'acd' }})</td></tr>
            @if(! empty($result['origin']['clip_checksum']))
            <tr><th>Clip OBS</th><td>{{ $result['origin']['source_file'] ?? '—' }} {{ $result['origin']['source_range'] ?? '' }} · {{ \Illuminate\Support\Str::limit($result['origin']['clip_checksum'], 16) }}</td></tr>
            @endif
            <tr><th>Fecha evaluación</th><td>{{ $evaluation->dteval?->format('d/m/Y') ?? '—' }}</td></tr>
            <tr><th>Estado</th><td>{{ $evaluation->status->label() }}</td></tr>
            <tr><th>Formulario</th><td>{{ $evaluation->formVersion?->form?->name }} v{{ $evaluation->formVersion?->version }}</td></tr>
            <tr><th>Score base</th><td>{{ $evaluation->score_base ?? '—' }}</td></tr>
            <tr><th>Score final</th><td>{{ $evaluation->score_final ?? $evaluation->score ?? '—' }}</td></tr>
            <tr><th>Clasificación</th><td>{{ $evaluation->classification ?? '—' }}</td></tr>
        </tbody>
    </table>

    @foreach($result['sections'] as $section)
        <h2>{{ $section['name'] }} @if($section['score'] !== null) — {{ $section['score'] }}% @endif</h2>
        <table>
            <thead>
                <tr>
                    <th>Criterio</th>
                    <th>Respuesta</th>
                    <th>Peso</th>
                    <th>Puntos</th>
                </tr>
            </thead>
            <tbody>
                @foreach($section['criteria'] as $criterion)
                    <tr>
                        <td>{{ $criterion['text'] }}</td>
                        <td>{{ $criterion['answer']?->label() ?? 'Sin responder' }}</td>
                        <td>{{ $criterion['weight'] }}</td>
                        <td>{{ $criterion['points'] ?? '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endforeach

    <h2>Hallazgos críticos</h2>
    <table>
        <thead><tr><th>Hallazgo</th><th>Impacto</th><th>Aplicado</th></tr></thead>
        <tbody>
            @forelse($evaluation->redFlags as $finding)
                <tr>
                    <td>{{ $finding->redFlagCriteria?->criterio_text }}</td>
                    <td>{{ $finding->impact_type->label() }}</td>
                    <td>{{ $finding->penalty_applied }}</td>
                </tr>
            @empty
                <tr><td colspan="3">Sin hallazgos críticos.</td></tr>
            @endforelse
        </tbody>
    </table>

    @if($evaluation->callobs)
        <h2>Observaciones</h2>
        <p>{{ $evaluation->callobs }}</p>
    @endif
@endsection
