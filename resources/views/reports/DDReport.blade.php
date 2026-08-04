
<!DOCTYPE html>
<html class="no-js" dir="rtl">
<head>
    <meta charset="utf-8">
    <title>ADAA Entity Coordinator Report</title>
    <meta name="description" content="">
    <meta name="viewport" content="width=device-width,initial-scale=1">

    <link rel="shortcut icon" href="{{ asset("report/favicon.ico") }}">
    <meta name="theme-color" content="#ff5859">

    @if($assessment_type == 1)
        <link rel="stylesheet" href="{{ asset("report/styles/main.css") }}">
    @elseif($assessment_type == 2)
        <link rel="stylesheet" href="{{ asset("report/styles/ss_main.css") }}">
    @endif
</head>
<body>
<!--[if lt IE 10]><p class="browsehappy">You are using an <strong>outdated</strong> browser. Please <a href="http://browsehappy.com/" upgrade your browser to improve your experience.</p>-->
<section class="section-heading">
    <div class="wrapper">
        <h1 class="title title-up">الفصل الأول:<span class="title">المقدمة</span></h1>
    </div>
</section>
<section>
    <div class="wrapper">
        <header>
            <h2 class="section-content__header">1.1. مقدمة عن التقييم</h2>
        </header>
        <div class="section-content__wrapper">
            @if($assessment_type == 1)
            <p>التقييم التفصيلي لنضج الأجهزة العامة هي خدمة يقدمها مركز أداء سعياً لتمكين الأجهزة العامة لتحديد نقاط القوة وفرص التحسين في إدارة وقياس الأداء، وتحديد الإجراءات اللازمة للانتقال من مستوى النضج الحالي إلى مستوى أعلى</p>
            <p>الأهداف المرجوة:</p>
            <ul>
                <li>	تمكين الأجهزة العامة عن طريق تزويدها بتقرير خاص موجه للجهاز يوضح مستوى نضج الجهاز،
بالإضافة إلى تحديد الإجراءات اللازمة لرفعه إلى مستوى أعلى وفق أفضل الممارسات العالمية. <br><br></li>
                <li>	تحديد فرص التحسين المشتركة لدى الأجهزة العامة ليقوم مركز أداء بتطوير خدمات وأدوات لبناء
قدرات الأجهزة العامة بما يتناسب مع احتياجاتها وبما يقع ضمن اختصاصات ومهام المركز
التنظيمية.</li>
            </ul>

            @elseif($assessment_type == 2)
                <p>التقييم الذاتي لنضج الأجهزة العامة هي خدمة يقدمها مركز أداء سعياً لتمكين الأجهزة العامة لتحديد نقاط
                    القوة وفرص التحسين في إدارة وقياس الأداء، وتحديد الإجراءات اللازمة للانتقال من مستوى النضج الحالي
                    إلى مستوى أعلى.</p>
                <p>الأهداف المرجوة:</p>
                <ul>
                    <li>	تمكين الأجهزة العامة عن طريق تزويدها بتقرير خاص موجه للجهاز يوضح مستوى نضج الجهاز،
                        بالإضافة إلى تحديد الإجراءات اللازمة لرفعه إلى مستوى أعلى وفق أفضل الممارسات العالمية.<br><br></li>
                    <li>	تحديد فرص التحسين المشتركة لدى الأجهزة العامة ليقوم مركز أداء بتطوير خدمات وأدوات لبناء
                        قدرات الأجهزة العامة بما يتناسب مع احتياجاتها.</li>
                </ul>
            @endif
        </div>
    </div>
</section>
<section>
    <div class="wrapper">
        <header>
            <h2 class="section-content__header">1.2. مجالات و أقسام التقييم</h2>
        </header>
        <div class="section-content__wrapper">
            <p class="level-tables-description">
                @if(count($pillars) == 1)
                تم تقييم الجهاز في  مجال واحد رئيسي لقياس مستوى نضجه وتسليط الضوء على قدراته الفعلية، وذلك لتمكينه من الوصول إلى مستويات نضج أعلى، وتم تقييم  عدة أقسام في كل مجال تتناول النقاط الرئيسية والتفصيلية للتقييم، حيث يحتوي كل قسم على سؤال أو أكثر تمت الإجابة عليه استنادًا على المعايير الموضوعة لكل مستوى، ويلخص الشكل التالي جميع المجالات والأقسام التي تم تقييمها.
                @elseif(count($pillars) == 2)
                تم تقييم الجهاز في  مجالين اتنين رئيسين لقياس مستوى نضجه وتسليط الضوء على قدراته الفعلية، وذلك لتمكينه من الوصول إلى مستويات نضج أعلى، وتم تقييم  عدة أقسام في كل مجال تتناول النقاط الرئيسية والتفصيلية للتقييم، حيث يحتوي كل قسم على سؤال أو أكثر تمت الإجابة عليه استنادًا على المعايير الموضوعة لكل مستوى، ويلخص الشكل التالي جميع المجالات والأقسام التي تم تقييمها.
                @else
                تم تقييم الجهاز في {{ __("report.nums." . count($pillars)) }} مجالات رئيسية لقياس مستوى نضجه وتسليط الضوء على قدراته الفعلية، وذلك لتمكينه من الوصول إلى مستويات نضج أعلى، وتم تقييم  عدة أقسام في كل مجال تتناول النقاط الرئيسية والتفصيلية للتقييم، حيث يحتوي كل قسم على سؤال أو أكثر تمت الإجابة عليه استنادًا على المعايير الموضوعة لكل مستوى، ويلخص الشكل التالي جميع المجالات والأقسام التي تم تقييمها.
                @endif

            </p>
            <div class="level-tables-wrapper">

                @foreach ($pillars as $pillar_key => $pillar)
                <div class="level-table__wrapper">
                    <div class="timeline__wrapper"><img src="{{ asset("report/images/timeline".($pillar_key+1).(count($pillars)).".png") }}" alt="@removeNum($pillar->name)">
                    </div>
                    <p class="level-table__title">@removeNum($pillar->name)</p>
                    <ul>
                        @foreach ($pillar->sections as $section_key => $section)
                        <li>@removeNum($section->name)</li>
                        @endforeach
                    </ul>
                </div>
                @endforeach

            </div>
        </div>
    </div>
</section>
<section>
    <div class="wrapper">
        <header>
            <h2 class="section-content__header">1.3. مستويات النضج الخمسة</h2>
        </header>
        <div class="section-content__wrapper">
            <div class="levels-description__wrapper">
                <p>شمل هذا التقييم خمسة مستويات:</p>
                <table class="levels-description__table">
                    <tr>
                        <td class="level-name">المستوى الأول</td>
                        <td>
                        <p class="level-description">المستوى الأول (أقل من %30)</p>
                        <p class="level-details">لا يقوم الجهاز باستخدام أو تطبيق المعايير والعمليات، فهي غير متعارف أو متفق عليها داخل الجهاز.</p>
                        </td>
                    </tr>
                </table>
                <table class="levels-description__table">
                    <tr>
                        <td>
                            <p class="level-description">المستوى الثاني (%30 إلى أقل من %50)</p>
                            <p class="level-details">يقوم الجهاز بتطبيق المعايير والعمليات اللازمة من خلال استخدام أساليب غير منظمة مما يتسبب في عدم تطبيق تلك المعايير والعمليات بصورة مستمرة أو دورية.</p>
                        </td>
                        <td class="level-name">المستوى الثاني</td>
                    </tr>
                </table>
                <table class="levels-description__table">
                    <tr>
                        <td class="level-name">المستوى الثالث</td>
                        <td>
                        <p class="level-description">المستوى الثالث (%50 إلى أقل من %70)</p>
                        <p class="level-details">يقوم الجهاز بتطبيق المعايير والعمليات اللازمة من خلال استخدام أساليب شبه منظمة، ولكنها لا تتضمن عمليات ونماذج محددة، بالإضافة إلى عدم تكاملها مع الأقسام ذات الصلة وأصحاب المصلحة.</p>
                        </td>
                    </tr>
                </table>
                <table class="levels-description__table">
                    <tr>
                        <td>
                        <p class="level-description">المستوى الرابع (%70 إلى أقل من %90)</p>
                        <p class="level-details">يقوم الجهاز بتطبيق المعايير والعمليات اللازمة من خلال استخدام أساليب منظمة تتضمن عمليات ونماذج محددة، بالإضافة إلى تكاملها مع الأقسام ذات الصلة وأصحاب العلاقة ولكن لا يوجد التزام بتطبيق أفضل الممارسات العالمية.</p>
                        </td>
                        <td class="level-name">المستوى الرابع</td>
                    </tr>
                </table>
                <table class="levels-description__table">
                    <tr>
                        <td class="level-name">المستوى الخامس</td>
                        <td>
                            <p class="level-description">المستوى الخامس (%90 أو أكثر)</p>
                            <p class="level-details">يقوم الجهاز بتطبيق المعايير والعمليات باحترافية من خلال استخدام أفضل الممارسات العالمية بالإضافة إلى الحرص على وجود ومتابعة عملية التحسين المستمر (الاستدامة).</p>
                        </td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</section>
<!-- <section class="section-heading">
    <div class="wrapper">
        <h1 class="title title-up">الفصل الرابع<span class="title">المقدمة</span></h1>
    </div>
</section> -->
<section>
      <div class="wrapper">
        <header>
          <h2 class="section-content__header">1.4. خطوات تقييم مستوى النضج واحتساب النتيجة</h2>
        </header>
        <div class="section-content__wrapper">
          <div class="graph-train">
            <ul style="padding : 0px;" class="graph-train__wrapper graph-train--{{ count($pillars) }}">
              <li class="graph-train__item"><span>1</span>
                <p>يتم ‏تقييم ‏مستوى ‏النضج ‏في {{ __("report.femalenums." . count($pillars)) }} ‏مجالات، ‏هي: ‏@removeNum($pillar_names).</p>
              </li>
              <li class="graph-train__item"><span>2</span>
                <p>كل ‏مجال ‏مقسم ‏إلى ‏عدة ‏أقسام، ‏وكل ‏قسم ‏يحتوي ‏على ‏سؤال ‏أو ‏عدة ‏أسئلة.</p>
              </li>
              <li class="graph-train__item"><span>3</span>
                <p>نتيجة ‏تقييم ‏مستوى ‏النضج ‏الخاص ‏بكل قسم ‏يتم ‏حسابها ‏عن ‏طريق ‏حساب ‏متوسط ‏نتائج ‏كل ‏الأسئلة ‏المتعلقة ‏بالقسم.</p>
              </li>
              <li class="graph-train__item"><span>4</span>
                <p>نتيجة ‏تقييم ‏مستوى ‏النضج ‏الخاص ‏بكل ‏مجال ‏يتم ‏حسابها ‏عن ‏طريق ‏حساب ‏متوسط ‏نتائج ‏كل ‏ الأقسام ‏المتعلقة ‏بالمجال.</p>
              </li>
              <li class="graph-train__item"><span>5</span>
                <p>نتيجة ‏تقييم ‏مستوى ‏النضج ‏العام ‏يتم ‏حسابها ‏عن ‏طريق ‏حساب ‏متوسط ‏نتائج ‏كل ‏المجالات.</p>
              </li>
            </ul>
          </div>
        </div>
      </div>
    </section>

    @if($assessment_type == 1)
    <section>
        <div class="wrapper">
            <header>
                <h2 class="section-content__header">1.5. وقائع ‏إجراءات ‏التقييم</h2>
            </header>
            <div class="section-content__wrapper">
                <div class="table-details__wrapper">
                    <table>
                        <tr>
                        <td class="header">التواريخ ‏‏الرئيسية</td>
                    </tr>
                    </table>
                <table>
                    <tr>
                        <td colspan="3"> اللقاء ‏‏التعريفي</td>
                        <td colspan="1">{{ $induction_meeting_date }}</td>
                    </tr>
                    <tr>
                        <td colspan="3"> استلام ‏‏التقييم ‏‏الذاتي ‏‏والملفات ‏‏الداعمة</td>
                        <td colspan="1">{{ $self_assessment_date }}</td>
                    </tr>
                    <!-- <tr>
                        <td colspan="3"> الاجتماع ‏‏التوضيحي</td>
                        <td colspan="1">-</td>
                    </tr> -->
                    <!-- <tr>
                        <td colspan="3"> استلام ‏‏الملفات ‏‏الداعمة ‏‏الإضافية</td>
                        <td colspan="1">-</td>
                    </tr> -->
                    <tr>
                        <td colspan="3"> إصدار ‏‏التقرير</td>
                        <td colspan="1">{{ $submissionDate }}</td>
                    </tr>
                </table>
              </div>
            </div>
        </div>
    </section>
    @endif

    <section class="section-heading">
        <div class="wrapper">
            <h1 class="title title-up">الفصل الثاني:<span class="title">النتيجة العامة للتقييم</span></h1>
        </div>
    </section>
<section>
    <div class="wrapper">

        <header>
            <h2 class="section-content__header">2.1. مستوى النضج العام</h2>
        </header>

        <div class="section-content__wrapper">
            <div class="results__wrapper">
                <div class="results__level">
                    <p>حقق الجهاز المستوى<span>{{ __("report.levels." . $ratings_sum) }}</span> في تقييم نضج الأجهزة العامة في إدارة وقياس الأداء.</p>
                    <div class="results__graph">
                        <div class="graph-wrapper">
                            <!-- <canvas class="bar-chart" dir="rtl" width="600" height="300" data-list='[{"label":" مستوى النضج العام","value": {{ $ratings_sum*20 }} }]' data-title=" مستوى النضج العام" style="width:600px;height:300px"></canvas> -->
                            <div class="bar-chart-high single-chart" data-attr="single-graph" data-list='[{"label":" مستوى النضج العام","value": {{ $ratings_sum_without_round*20 }} }]' data-title=" مستوى النضج العام"></div>
                        </div>
                    </div>
                </div>
                <p>وبالنظر إلى المجالات ال{{ __("report.femalenums." . count($pillars)) }} التي تم تقييمها، نجد أن الجهاز حقق:<p>
                <ul class="results__level-list">
                    @foreach ($full_ratings as $pillar)
                    <li>المستوى<span>{{ __("report.levels." . $pillar['score'] ) }}</span>في مجال @removeNum($pillar['name']).</li>
                    @endforeach
                </ul>
                <div class="results__graph">
                    <div class="graph-wrapper">
                        <div class="bar-chart-high" dir="rtl" data-attr="single-graph"  data-xlabel="المجال" data-title="نتائج تقييم المجالات" data-list='{{ $pillars_chart }}'></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<section class="section-heading">
    <div class="wrapper">
        <h1 class="title title-up">الفصل الثالث:<span class="title">النتيجة التفصيلية للتقييم</span></h1>
    </div>
</section>
@foreach ($pillars as $pillar_key => $pillar)
<section>
    <div class="wrapper">
        <header>
            <h2 class="section-content__header">3.{{ $pillar_key+1 }}. نتائج تقييم @removeNum($pillar->name)</h2>
        </header>
        <div class="section-content__wrapper">
            @if(count($pillars[$pillar_key]->sections) == 1)
            <p>يتكون هذا المجال من  قسم واحد كما هو موضح أدناه:</p>
            @elseif(count($pillars[$pillar_key]->sections) == 2)
            <p>يتكون هذا المجال من  قسمين اثنين كما هو موضح أدناه:</p>
            @else
            <p>يتكون هذا المجال من {{ __("report.nums." . count($pillars[$pillar_key]->sections)) }} أقسام كما هو موضح أدناه:</p>
            @endif

            <table class="results__table">
                <tr>
                <td>القسم</td>
                <td style="text-align: center">الوصف</td>
                </tr>
                @foreach ($pillar->sections as $section_key => $section)
                <tr>
                    <td>@removeNum($section->name)</td>
                    <td>{!! nl2br($section->description) !!}</td>
                </tr>
                @endforeach
            </table>
        </div>
    </div>
</section>
<section class="results__wrapper padded">
    <div class="wrapper">
        <!-- <header>
            <h2 class="section-content__header">3.{{ $pillar_key+1 }}. نتائج تقييم @removeNum($pillar->name)</h2>
        </header> -->
        <div class="section-content__wrapper">
            <p>حقق الجهاز المستوى<span>{{ __("report.levels." . $full_ratings[$pillar->id]['score'] ) }}</span>في مجال  @removeNum($pillar->name)، وبالنظر إلى أقسام المجال، فقد حقق الجهاز:</p>
            <ul>
                @foreach($full_ratings[$pillar->id]['sections'] as $section)
                <li>المستوى<span>{{ __("report.levels." . $section['score'] ) }}</span>في  @removeNum($section['name']).</li>
                @endforeach
            </ul>
            <div class="radar-wrapper">
                <div class="radar-chart-high" style="width:800px" dir="rtl" data-title=" نتائج تقييم مجال @removeNum($pillar->name)" data-list='@json($full_ratings[$pillar->id]['sections_chart'])'></div>
            </div>
            <div class="results__list-wrapper">
                <ul class="results__list list">
                    <li>المستوى الأول (أقل من %30)</li>
                    <li>المستوى الثاني (%30 إلى أقل من %50)</li>
                    <li>المستوى الثالث (%50 إلى أقل من %70)</li>
                    <li>المستوى الرابع (%70 إلى أقل من %90)</li>
                    <li>المستوى الخامس (%90 أو أكثر)</li>
                </ul>
            </div>
        </div>
    </div>
</section>
@foreach ($pillar->sections as $section_key => $section)
<section class="section-result__container">
    <div class="wrapper">
        <header>
            <div class="section-result__header section-result--{{ $pillar_key+1 }} pillars--{{ count($pillars) }}">
                <p>@removeNum($pillar->name)</p>
            </div>
        </header>
        <div class="section-result__wrapper">
            <h3 class="section-result__section-title">3.{{ $pillar_key+1 }}.{{ $section_key+1 }} . قسم @removeNum($section->name)</h3>
            <p>
                حقق الجهاز المستوى <span>{{ __("report.levels." . $full_ratings[$pillar->id]['sections'][$section->id]['score'] ) }}</span> في قسم  @removeNum($section->name)


                @if ( $full_ratings[$pillar->id]['sections'][$section->id]['hasCurrent'] && ((in_array($full_ratings[$pillar->id]['sections'][$section->id]['score'], [1,5]) ) || ( in_array($full_ratings[$pillar->id]['sections'][$section->id]['score'], [2,3,4]) )) )
                    ، وبالنظر إلى نتائج تقييم الجهاز، فإن الجهاز يمتلك المقومات التالية:
                @else
                    @if($full_ratings[$pillar->id]['sections'][$section->id]['score'] == 5)
                        وبالنظر ‏إلى ‏نتائج ‏تقييم ‏الجهاز، ‏فقد ‏اتضح ‏أنه يمتلك جميع المقومات الخاصة ‏ب@removeNum($section->name).
                    @else
                        وبالنظر ‏إلى ‏نتائج ‏تقييم ‏الجهاز، ‏فقد ‏اتضح ‏أنه ‏لا ‏يوجد ‏لدى ‏الجهاز ‏ممارسات ‏كافية ‏خاصة ‏ب@removeNum($section->name).
                    @endif
                @endif
            </p>
            @if($assessment_type == 1)
                @if ($full_ratings[$pillar->id]['sections'][$section->id]['analysis_comment'])
                    <ul>
                        @foreach ($full_ratings[$pillar->id]['sections'][$section->id]['analysis_comment'] as $comment)
                            @if($comment != "")
                                <li>{{ $comment }}</li>
                            @endif
                        @endforeach
                    </ul>
                @endif
            @else
                @if ($full_ratings[$pillar->id]['sections'][$section->id]['hasCurrent'])
                    <ul>
                        @foreach ($full_ratings[$pillar->id]['sections'][$section->id]['questions'] as $question)
                            @if($question['current'] != "")
                                @foreach ($question['current_array'] as $current)
                                    @if($current != "")
                                        <li>{!!html_entity_decode($current)!!}</li>
                                    @endif
                                @endforeach
                            @endif
                        @endforeach
                        </ul>
                @endif
            <p>
                @if($assessment_type == 2)
                وبالتالي حقق الجهاز المستوى الأول في قسم @removeNum($section->name)،
                @endif

                @if ($full_ratings[$pillar->id]['sections'][$section->id]['hasFuture'] && $full_ratings[$pillar->id]['sections'][$section->id]['score'] != 5 )
                ويوصى بالعمل على التوصيات التالية للوصول لمستوى نضج أعلى:
                @else
                ويعتبر ذلك مستوى النضج الأعلى حسب معايير هذا التقييم.
                @endif
            </p>

                @if ($full_ratings[$pillar->id]['sections'][$section->id]['hasFuture'] && $full_ratings[$pillar->id]['sections'][$section->id]['score'] != 5)
                <ul>
                        @foreach ($full_ratings[$pillar->id]['sections'][$section->id]['questions'] as $question)
                            @if($question['future'] != "")
                                @foreach ($question['future_array'] as $future)
                                    @if($future != "")
                                        <li> {!!html_entity_decode($future)!!}</li>
                                    @endif
                                @endforeach
                            @endif
                        @endforeach
                    </ul>
                @endif

            @endif

        </div>
        <!-- @if($assessment_type == 1) -->
         <div class="section-result__wrapper">
             <div class="results__graph">
                 <div class="graph-wrapper">
                     <div class="bar-chart-high equal-level" data-attr="single-graph" dir="rtl" data-xlabel="المعيار"  data-ylabel="نتيجة السؤال"  data-equal="true" data-title="نتائج تقييم قسم @removeNum($section->name)" data-list="{{ json_encode($full_ratings[$pillar->id]['sections'][$section->id]['questions_chart']) }}"></div>
                 </div>
             </div>
         </div>
        <!--   @endif -->
       </div>
   </section>
   @endforeach
   @endforeach

   @if($assessment_type == 1)
   <section class="section-heading">
           <div class="wrapper">
               <h1 class="title title-up">الفصل الرابع:<span class="title">مجالات التحسين</span></h1>
           </div>
       </section>
   <section>
       <div class="wrapper">
           <header>
             <h2 class="section-content__header">4.1. مجالات التحسين</h2>
           </header>
           <div class="section-content__wrapper">
             <p>النتيجة العامة لتقييم الجهاز توضح أن أعلى مستويات النضج في مجال @removeNum($max_pillar['all']) وأدناها في مجال @removeNum($min_pillar['all'])، وفيما يلي مجالات التحسين المقترحة لتمكين الجهاز من الانتقال إلى مستوى نضج أعلى.</p>
             <div class="results__graph">
               <div class="graph-wrapper">
                 <div class="bar-chart-high"  data-attr="single-graph" dir="rtl" data-xlabel="المجال" data-title="نتائج تقييم المجالات" data-list="{{$pillars_chart}}"></div>
               </div>
             </div>
               @foreach ($pillars as $pillar_key => $pillar)
                   @if($full_ratings[$pillar->id]['has_improvement_plans'])
             <section class="improvement">
                    <h3 class="improvement__header">4.1.{{ $pillar_key+1 }} @removeNum($pillar['name'])</h3>
               <p>فيما يلي مجالات التحسين المقترحة في @removeNum($pillar['name']):</p>
               <ul class="improvement__items">
                   @foreach ($pillar['sections'] as $section)
                       @if($full_ratings[$pillar->id]['sections'][$section->id]['has_improvement_plans'])
                       <li class="improvement__item">
                           <p class="improvement__title">قسم @removeNum($section['name'])</p>
                           <ul class="improvement__content-wrapper">
                               @foreach($full_ratings[$pillar->id]['sections'][$section->id]['improvement_plans'] as $plan)
                               @if($plan != "")<li>{!! $plan !!}</li>@endif
                               @endforeach
                           </ul>
                       </li>
                       @endif
                   @endforeach
               </ul>
             </section>
                   @endif
             @endforeach
           </div>
       </div>
   </section>
   @endif
   <section>
       <div class="wrapper">
       <header>
           <h2 class="section-content__header">معلومات التواصل</h2>
       </header>
       <div class="section-content__wrapper">
           <p>في حال رغبتكم بأي دعم أو وجود أي استفسارات يمكنكم التواصل مع المركز الوطني لقياس أداء الأجهزة العامة عبر :</p>
           <ul class="contact__list">
               <li class="tel">
                   <a href="tel:00966920001156">+966 920001156</a>
               </li>
               <li class="mail">
                   <a href="mailto:ma@adaa.gov.sa">ma@adaa.gov.sa</a>
               </li>

           </ul>
       </div>
       </div>
   </section>
   <section>
       <div class="end-wrapper"><span class="title">انتهى التقرير</span></div>
   </section>
   @if($assessment_type == 1)
       <script src="{{ asset("report/scripts/main.js") }}"></script>
   @elseif($assessment_type == 2)
       <script src="{{ asset("report/scripts/ss_main.js") }}"></script>
   @endif
   </body>
   </html>
