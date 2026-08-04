<table width="100%">
    <thead>
    <tr>
        <th>Entity name</th>
        <th>Campaign name</th>
        @foreach($questions as $question)
        <th>{{ $question }}</th>
        @endforeach
        <th>مقترحات</th>
        <th>ملاحظات عامة</th>
        <th>تاريخ إضافة الاستبيان</th>
    </tr>
    </thead>
    <tbody>
    @if (count($data) > 0)
    @foreach($data as $entity)
        <tr>
            <td>{{ $entity['entityName'] }}</td>
            <td>{{ $entity['campaignName'] }}</td>
            @foreach($entity['questionAnswers'] as $answer)
            <td>{{ $answer }}</td>
            @endforeach
            <td>{{ $entity['suggestions'] }}</td>
            <td>{{ $entity['notes'] }}</td>
            <td>{{ $entity['createdDate'] }}</td>
        </tr>
    @endforeach
    @endif
    </tbody>
</table>
