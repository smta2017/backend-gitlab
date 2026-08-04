<!DOCTYPE html>
<html class="no-js" dir="rtl">
<head>
  <meta charset="utf-8">
  <title>ADAA</title>
  <meta name="description" content="">
  <meta name="viewport" content="width=device-width,initial-scale=1">

  <link rel="shortcut icon" href="{{ asset("report/favicon.ico") }}">
  <meta name="theme-color" content="#ff5859">
  @if($assessment_type == 1)  <style>
    @font-face {
      font-family: Frutiger;
      src: url({{ asset("report/fonts/FrutigerLTArabic-65Bold.otf") }}) format('opentype');
      font-weight: 400;
      font-style: normal;
    }
    @font-face {
      font-family: ITC-handel;
      font-display: fallback;
      src: url({{ asset("report/fonts/ITCHandelGothicArabic-Md.otf") }}) format('opentype');
      font-weight: 700;
      font-style: normal;
    } body {
      font-family:Frutiger,sans-serif;
      font-size:16px;
      line-height:1.6;
      font-weight:500;
      color:#000;
        margin: 0;
        }
        .logo-wrapper img{
        max-width: 250px;
        padding-right: 5px;
      }

    a {
      display: inline-block;
    }
    header h1 {
      margin: 0;
      display: inline-block;
      width: 49%;
      text-align: right;
    }
    .section-heading{
      position:relative;
      height:100%;
      background-image:url({{ asset("report/images/arrow.jpg") }});
      background-repeat:no-repeat;
      background-position: 50% 100%;
      background-size: 420px 400px;
      min-height: 28cm;

          padding:0;
        }
        .section-heading header{
          padding: 0;
    }
    .title{
      font-family:ITC-handel,sans-serif;
      font-size:40px;
      color:#00665e;
      width: 100%;
      text-align:center;
      line-height: 1.3;
      font-weight:500;
      display:block
    }
    .title-up{
      padding-top:7cm;
    }
    .subtitle{
      font-size:21px;
      color:#5aaba2;
      text-align:center;
      line-height:1.6;
      margin:0;
      font-weight:900;
    }
    .subtitle-cover{
      font-size:20px;
      color:#5aaba2;
      text-align:center;
      line-height:1.6;
      margin:0;
      font-weight:900;
    }
    .entity-name {
      font-size: 24px;
    }
    .entity-cover {
      font-size: 24px;
    }
    .main-title{
      width:100%;
      margin:3.5cm auto 0.4cm;
      font-family:ITC-handel,sans-serif;
      font-weight:700
    }
    .entity-logo {
      width: 50%;
      display: inline-block;
      text-align: left;
    }
    .entity-logo img {
      max-width: 200px;
        }
        section {
          page-break-before: always;
        }
      .section-content__header {
        font-family: ITC-handel, sans-serif;
        font-size: 24px;
        color: #00665e;
        font-weight: 400;
        margin-top: 0;
        padding-right: 65px;
        position: relative;
        padding-top: 11px;
      }
      .section-content__header span
      {
        padding-left:20px
      }
      .section-content__header::before {
        content: '';
        display: inline-block;
        background: url({{ asset("report/images/header-arrow.png") }}) no-repeat;
        background-size: contain;
        width: 40px;
        height: 40px;
        position: absolute;
        bottom: -3px;
        right: 0;
        padding-right:7px;
      }

        .section-content__wrapper {
          margin: 0.7cm;
        }
        .section-content__p {
          font-size: 21px;
        }
        .section-result__section-title
        {
          font-size:16px;font-weight:700;color:#5aaba2
        }
      </style>
  @else
    <style>
      @font-face {
        font-family: Frutiger;
        src: url({{ asset("report/fonts/FrutigerLTArabic-55Roman.otf") }}) format('opentype');
        font-weight: 400;
        font-style: normal;
      }
      @font-face {
        font-family: ITC-handel;
        font-display: fallback;
        src: url({{ asset("report/fonts/ITCHandelGothicArabic-Md.otf") }}) format('opentype');
        font-weight: 700;
        font-style: normal;
      } body {
        font-family:Frutiger,sans-serif;
        font-size:16px;
        line-height:1.6;
        font-weight:400;
        color:#414042;
        margin: 0;
      }
      .logo-wrapper img{
        max-width: 250px;
        padding-right: 5px;
      }
      a {
        display: inline-block;
      }
      header h1 {
        margin: 0;
        display: inline-block;
        width: 49%;
        text-align: right;
      }
      .section-heading{
        position:relative;
        height:100%;
        background-image:url({{ asset("report/images/arrow.jpg") }});
        background-repeat:no-repeat;
        background-position: 50% 100%;
        background-size: 420px 400px;
        min-height: 28cm;

        padding:0;
      }
      .section-heading header{
        padding: 0;
      }
        .title{
          font-family:ITC-handel,sans-serif;
          font-size:40px;
          color:#00665e;
          width: 100%;
          text-align:center;
          line-height: 1.3;
          font-weight:500;
          display:block
      }
      .title-up{
        padding-top:7cm;
      }
      .subtitle{
        font-size:18px;
        color:#5aaba2;
        text-align:center;
        line-height:2;
        margin:0;
        font-weight:700;
      } 
      .subtitle-cover{
        font-size:20px;
        color:#5aaba2;
        text-align:center;
        line-height:1.6;
        margin:0;
        font-weight:900;
      }
      .entity-name {
        font-size: 24px;
      }
      .entity-cover {
        font-size: 24px;
      }
      .main-title{
        width:100%;
        margin:3.5cm auto 0.4cm;
        font-family:ITC-handel,sans-serif;
        font-weight:700
      }
      .entity-logo {
        width: 50%;
        display: inline-block;
        text-align: left;
      }
      .entity-logo img {
        max-width: 200px;
      }
      section {
        page-break-before: always;
      }
      .section-content__header {
        font-family: ITC-handel, sans-serif;
        font-size: 24px;
        color: #00665e;
        font-weight: 400;
        margin-top: 0;
        padding-right: 65px;
        position: relative;
        padding-top: 11px;
      }
      .section-content__header span
      {
        padding-left:20px
      }
      .section-content__header::before {
        content: '';
        display: inline-block;
        background: url({{ asset("report/images/header-arrow.png") }}) no-repeat;
        background-size: contain;
        width: 40px;
        height: 40px;
        position: absolute;
        bottom: -3px;
        right: 0;
        padding-right:7px;
      }

      .section-content__wrapper {
        margin: 0.7cm;
      }
      .section-content__p {
        font-size: 21px;
      }
      .section-result__section-title
        {
          font-size:16px;font-weight:700;color:#5aaba2
        }
    </style>
  @endif
  </head>
  <body>
    <section class="section-heading cover">
      <div class="wrapper">
        <header>
          <h1>
            <a style="cursor: default;" href="#">
              <div class="logo-wrapper align-start">
                <img src="{{ asset("report/images/logo-ar.png") }}">
              </div>
            </a>
          </h1>
          @if ($logo)
            <div class="entity-logo">
              <img src="{{ $logo }}" alt="entity" onerror="this.style.display='none'">
            </div>
          @endif
        </header>
          <br><br><br>
        <h2 class="title main-title">تقييم ممارسات إدارة الأداء</h2>
        <h3 class="subtitle-cover entity-cover">@if($assessment_type == 1) تقييم @endif{{ $entity->name }}</h3>
        <h3 class="subtitle-cover entity-cover">@if($assessment_type == 2) التقييم الذاتي @endif</h4>
        <h3 class="subtitle-cover entity-cover">{{ $submissionDate }}</h4>
      </div>
    </section>
    <section>
      <div class="wrapper">
        <header>
          <h2 class="section-content__header">تنويه</h2>
        </header>
        <div class="section-content__wrapper">
          <!-- For Self Assessment -->
          @if($assessment_type == 2)
          <p class="section-content__p">
              تم إعداد هذا التقرير بواسطة المركز الوطني لقياس أداء الأجهزة العامة (أداء). حيث تم بناء هذا التقرير
              استنادًا على التقييم الذاتي الذي قام به الجهاز. وبما أن التقييم الذاتي الذي قام به الجهاز هو المصدر
              الرئيسي الذي بني عليه تقرير تقييم ممارسات إدارة الأداء للجهاز. عليه فإن الجهاز هو المسؤول تمامًا أمام مركز"أداء"
              عن أي خلل أو أخطاء وجدت في نتائج المخرجات من خلال منح المركز معلومات غير موثقة أو غير صحيحة
              أدت إلى عدم صحة المخرج
          </p>
          @elseif($assessment_type == 1)
          <!-- For Deep Dive -->
          <p class="section-content__p">تم إعداد هذا التقرير بواسطة المركز الوطني لقياس أداء الأجهزة العامة (أداء). حيث تم بناء هذا التقرير
            استناداً على الوثائق والمستندات التي قدمها الجهاز لفريق التقييم لدعم إجابات الاستبيان. وبما أن الوثائق
            التي تم استلامها لغرض إعداد هذا التقرير هي المصدر الرئيسي الذي بني عليه تقرير تقييم مرحلة
            النضج، فإن الجهاز هو المسؤول تماماً أمام المركز عن أي خلل أو أخطاء وجدت في نتائج المخرجات من جراء
            تقديم الجهاز للمركز معلومات غير موثوقة أو غير صحيحة. كما ننوه على أنه لن يتم الأخذ بأي معلومات تم
            استلامها ولم تتضمن وثائق ومستندات داعمة لإجابات الاستبيان. </p>
            @endif
        </div>
      </div>
    </section>
</body>
</html>
