<table width="100%">
    <thead>
    <tr>
        <th><b>{{ $entity_name }}</b></th>
    </tr>
    <tr>
        <th width="300px" ><b>Item</b></th>
        <th width="10%"><b>Self-Score</b></th>
        @if($assessment_type == 1)
            <th width=""><b>AS Score</b></th>
            <th width=""><b>AS Analysis Comment</b></th>
            <th width=""><b>AS Improvement Plan</b></th>
            <th width=""><b>EA Score</b></th>
            <th width=""><b>EA Analysis Comment</b></th>
            <th width=""><b>MA Score</b></th>
            <th width=""><b>MA Analysis Comment</b></th>
            <th width=""><b>MA Improvement Plan</b></th>
        @endif
    </tr>
    </thead>
    <tbody>
    @foreach($ratings as $row)
        <tr>
            @foreach($row as $column)
                <td style="word-wrap: break-word">{{{ $column }}}</td>
            @endforeach
        </tr>
    @endforeach
        <tr>
            <td><b>Total</b></td>
            <td>{{ $ratings_sum['self'] }}</td>
            @if($assessment_type == 1)
                <th width="">{{ $ratings_sum['assessor'] }}</th>
                <th width="">-</th>
                <th width="">-</th>
                <th width="">{{ $ratings_sum['advisor'] }}</th>
                <th width="">-</th>
                <th width="">{{ $ratings_sum['maturity'] }}</th>
                <th width="">-</th>
                <th width="">-</th>
            @endif
        </tr>
    </tbody>
</table>
