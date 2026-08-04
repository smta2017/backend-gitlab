<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <script>
        function substitutePdfVariables() {

            function getParameterByName(name) {
                var match = RegExp('[?&]' + name + '=([^&]*)').exec(window.location.search);
                return match && decodeURIComponent(match[1].replace(/\+/g, ' '));
            }

            function substitute(name) {
                var value = getParameterByName(name);
                var elements = document.getElementsByClassName(name);

                for (var i = 0; elements && i < elements.length; i++) {
                    elements[i].textContent = value;
                }
            }

            ['frompage', 'topage', 'page', 'webpage', 'section', 'subsection', 'subsubsection']
                .forEach(function(param) {
                    substitute(param);
                });
        }
    </script>
    <style>
      @font-face {
        font-family: etelka;
        src: url({{ asset("report/fonts/EtelkaLightPro.otf") }}) format('opentype');
        font-weight: 600;
        font-style: normal;
      }

      div {
        color: #636363;
        font-family: etelka, sans-serif;
        font-weight: 600;
        text-align: left;
        padding-bottom: 30px;
      }

      span {
        display: inline-block;
        margin-bottom: 10px;
        width: 10%;
        text-align: center;
        position: relative;
        top: -12px;
      }

      div::before {
        content: '';
        display: inline-block;
        height: 30px;
        border-top: solid 1px #ababab;
        border-bottom: solid 1px #ababab;
        margin-top: 40px;
        width: 80%;
        margin-right: 5%;
        margin-left: 5%;
      }
    </style>
</head>
<body onload="substitutePdfVariables()">
    <div><span class="page">3</span>
</body>
</html>
