<!DOCTYPE html>
<html class="no-js" dir="rtl">
  <head>
    <meta charset="utf-8">
    <title>ADAA Executive Summary Report</title>
    <meta name="description" content="">
    <meta name="viewport" content="width=device-width,initial-scale=1">

    <link rel="shortcut icon" href="{{asset("report/executive/favicon.ico")}}">
    <meta name="theme-color" content="#ff5859">
    <link rel="stylesheet" href="{{asset("report/executive/styles/main.css")}}">
  </head>
  <body>
    <!--[if lt IE 10]><p class="browsehappy">You are using an <strong>outdated</strong> browser. Please <a href="http://browsehappy.com/" upgrade your browser to improve your experience.</p>-->
    <script src="{{asset("report/executive/scripts/main.js")}}"></script>
    <div class="container">
      <div class="section-heading cover">
        <div class="wrapper">
          <h2 class="title main-title">تقييم نضج الأجهزة العامة في إدارة وقياس الأداء</h2>
          <h3 class="subtitle">الملخص التنفيذي لتقييم {{ $entity->name }}</h3>
          <h4 class="subtitle">{{$submissionDate}}</h4>
        </div>
      </div>
      <div class="gauge-level clearfix">
        <div class="gauge-level__graph pull-start"><img src="{{asset("report/executive/images/chart.png")}}" alt="gauge">
          <div class="gauge-level__pointer-wrapper"><img class="gauge-level__pointer" src="{{asset("report/executive/images/pointer.png")}}" alt="gauge" data-degree="{{$ratings_sum}}"></div>
        </div>
        <div class="gauge-level__content pull-end">
          <p class="gauge-level__description">حقق الجهاز<span>المستوى {{ __("report.levels." . $ratings_sum ) }}</span>في تقييم نضج الأجهزة العامة</p>
          <ul class="gauge-level__results">
            <li>المستوى الأول: (أقل من %30)</li>
            <li>المستوى الثاني: (%30 إلى أقل من %50)</li>
            <li>المستوى الثالث: (%50 إلى أقل من %70)</li>
            <li>المستوى الرابع: (%70 إلى أقل من %90)</li>
            <li>المستوى الخامس: (%90 أو أكثر)</li>
          </ul>
        </div>
      </div>
      <div class="graph-wrapper">
        <div class="bar-chart-high" style="width:590px" data-attr="single-graph" dir="rtl" data-list="{{ $pillars_chart }}" data-chartx="المجال" data-charty="المستوى" data-title="رسم بياني: نتائج التقييم في كل مجال"></div>
      </div>
      <div class="graph__description">
        <p>وبالنظر إلى المجالات ال{{ __("report.femalenums." . count($pillars)) }} التي تم تقييمها، نجد أن الجهاز حقق:</p>
        <ul>
        @foreach ($full_ratings as $pillar)
            <li>المستوى <span>{{ __("report.levels." . $pillar['score'] ) }} </span>في  @removeNum($pillar['name']).</li>
        @endforeach
        </ul>
      </div>
      <section class="results">
        <ul>
          @foreach ($pillars as $pillar_key => $pillar)
            <li class="results__wrapper clearfix">
              <div class="results__info pull-start">
                <h1 class="results__title"><img src="{{asset("report/executive/images/".$pillar_key.".png")}}"><span>نتائج تقييم @removeNum($pillar->name)</span></h1>
                <div class="results__content">
                  <p class="results__description">حقق الجهاز<span class="bold">المستوى {{ __("report.levels." . $full_ratings[$pillar->id]['score'] ) }}</span>في مجال @removeNum($pillar->name)، وبالنظر إلى مواضيع المجال، فقد حقق الجهاز:</p>
                  <ul class="results__list">
                  @foreach ($pillar->sections as $section)
                  <li> المستوى {{ __("report.levels." . $full_ratings[$pillar->id]['sections'][$section->id]['score'] ) }} في
                    <span class="level">@removeNum($section->name)</span>
                  </li>
                    @endforeach
                  </ul>
                </div>
              </div>
              <div style="width: 3%" class="pull-start">&nbsp;</div>
              <div class="results__graph pull-start">
                <div class="radar-chart-high" data-title="رسم بياني: مستوى النضج العام" data-list='@json($full_ratings[$pillar->id]['sections_chart'])'></div>
              </div>
            </li>
          @endforeach
        </ul>
      </section>
    </div>
  </body>
</html>
