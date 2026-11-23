@extends('reporting::reports.layout')

@section('content')
<table>
    <thead>
        <tr>
            <th>Entidad</th>
            <th>Actividad</th>
            <th>Minutos</th>
            <th>Productiva</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($rows as $row)
            <tr>
                <td>{{ $row->entityName }}</td>
                <td>{{ $row->activityName }}</td>
                <td>{{ $row->totalMinutes }}</td>
                <td>{{ $row->isProductive ? 'Sí' : 'No' }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
@endsection
