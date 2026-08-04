<table>
    <thead>
    <tr>
        <th colspan="4">{{ $entity_name }}</th>
    </tr>
    <tr>
        <th>Item</th>
        <th>Self-Score</th>
        <th>Assessor-Score</th>
        <th>Master Assessor Score</th>
    </tr>
    </thead>
    <tbody>
    @foreach($pillars as $key => $sections)
        <tr>
            <td>{{ $key }}</td>
        </tr>
        @foreach($sections as $sectionName => $questions)
            <tr>
                <td>{{ $sectionName }}</td>
            </tr>
            @foreach($questions as $questionName => $questionVariants)
                @php
                    $selfScore = 0;
                    $assessorScore = 0;
                    $masterAssessorScore = 0;
                    foreach($questionVariants as $variant) :
                        if($variant['rate_type'] == 1) :
                            $selfScore = $variant['rating_score'] * $variant['question_weight'];
                        endif;
                        if($variant['rate_type'] == 2) :
                            $assessorScore = $variant['rating_score'] * $variant['question_weight'];
                        endif;
                        if($variant['rate_type'] == 4) :
                            $masterAssessorScore = $variant['rating_score'] * $variant['question_weight'];
                        endif;
                    endforeach;
                @endphp
                <tr>
                    <td>{{ $questionName }}</td>
                    <td>{{ $selfScore }}</td>
                    <td>{{ $assessorScore }}</td>
                    <td>{{ $masterAssessorScore }}</td>
                </tr>
            @endforeach
        @endforeach
    @endforeach
        <tr>
            <td>Total</td>
            <td>{{ $selfAssessmentFinalScore }}</td>
            <td>{{ $assessorFinalScore }}</td>
            <td>{{ $masterAssessorFinalScore }}</td>
        </tr>
    </tbody>
</table>
