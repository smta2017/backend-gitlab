<table width="100%">
    <thead>
    <tr>
        <th>Year</th>
        <th>Section</th>
        <th>Type</th>
        <th>Number of Attendees</th>
        <th>Number of hours</th>
    </tr>
    </thead>
    <tbody>
    @foreach($trainings as $training)
        <tr>
            <td>{{ $training->year }}</td>
            <td>{{ $training->section }}</td>
            <td>{{ $training->type }}</td>
            <td>{{ $training->number_of_attendees }}</td>
            <td>{{ $training->number_of_hours }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
