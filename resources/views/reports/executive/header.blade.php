<!DOCTYPE html>
<html>
  <head>
    <style>
      .logo-wrapper img {
        width: 180px;
      }

      .entity-logo img {
        max-width: 180px;
      }

      a {
        display: inline-block;
      }

      header h1 {
        margin: 0;
        display: inline-block;
        width: 49%;
        text-align: right;
        float: right;
      }

      .entity-logo {
        width: 50%;
        display: inline-block;
        text-align: left;
        float: left;
      }
      .clearfix:after,
      .clearfix:before {
        content: '';
        clear: both;
        display: table;
      }

      body {
        padding-top: 40px;
        padding-bottom: 20px;
      }
    </style>
  </head>
  <body>
    <header class="clearfix">
      <h1>
        <a href="https://ma.adaa.gov.sa" target="_blank">
          <div class="logo-wrapper align-start"><img src="{{asset("report/executive/images/logo-ar.png")}}"/></div></a>
      </h1>
      <div class="entity-logo"><img src="{{ $logo }}" alt="entity" /></div>
    </header>
  </body>
</html>
