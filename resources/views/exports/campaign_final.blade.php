<table width="100%">
    <thead>
    <tr>
        <th></th>
        @foreach($allpillars as $pillar)
        <th>{{ $pillar }}</th>
        @endforeach
    </tr>
    </thead>
    <tbody>
    @foreach($data as $entity)
        <tr>
            <td>{{ $entity['entity'] }}</td>
            @foreach($entity['pillars'] as $pillar)
            <td>{{ $pillar['score'] }}</td>
            @endforeach
        </tr>
    @endforeach
    </tbody>
</table>
