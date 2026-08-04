<!DOCTYPE html>
<html>
  <head>
    <meta charset="utf-8" />
    <script>
      var first = false;
      function substitutePdfVariables() {
        function getParameterByName(name) {
          var match = RegExp('[?&]' + name + '=([^&]*)').exec(window.location.search);
          return match && decodeURIComponent(match[1].replace(/\+/g, ' '));
        }

        function substitute(name) {
          var value = getParameterByName(name);
          var elements = document.getElementsByClassName(name);
          if (value == 1) {
            /* This is to skip the first page which is the cover on our case */
            first = true;
            var pageElements = document.getElementsByClassName('page');
            pageElements[0].className += ' first';
          }
          if (!first) {
            for (var i = 0; elements && i < elements.length; i++) {
              elements[i].textContent = value - 1; /* To exclude cover page*/
            }
          }
        }

        ['page', 'topage'].forEach(function(param) {
          substitute(param);
        });
      }
    </script>
    <style>
      @font-face {
        font-family: frutiger;
        src : url("{{asset("report/executive/fonts/FrutigerLTArabic-65Bold.otf")}}") format('opentype');
        font-weight: 600;
        font-style: normal;
      }

      .wrapper {
        color: #000;
        font-family: frutiger, sans-serif;
        font-weight: 600;
        text-align: center;
        padding-bottom: 20px;
      }

      .page::after {
        content: '/';
      }

      .first::after {
        color: #fff;
      }
    </style>
  </head>
  <body onload="substitutePdfVariables()">
    <p class="wrapper"><span class="page"></span><span class="topage"></span></p>
  </body>
</html>
