<!doctype html>
<html lang="{{ app()->getLocale() }}">
    <head>
        <meta charset="utf-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Adaa</title>
    </head>
    <body>
        <h1>Adaa</h1>
        <input type="text" id="testInput" value="Test Input">



        <script>

            document.getElementById('testInput').addEventListener('input', function() {
                console.log('Input value changed to:', this.value);
            });

            
        </script>
    </body>
</html>
