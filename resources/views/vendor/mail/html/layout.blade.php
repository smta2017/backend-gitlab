<html>
<head>
    <title>Adaa</title>
    <meta charset="UTF-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
</head>
<body style="margin:5%">
<!-- Save for Web Slices (Untitled-2) -->
<table style="margin: 0 auto; border-spacing: 0; width:660px;">
     {{ $header ?? '' }}

    <!-- Email Body -->
    <tr>
        <td colspan="5">
            <div style="margin:40px 75px 20px;text-align:center;line-height:2;direction:rtl">
                {{ Illuminate\Mail\Markdown::parse($slot) }}
                {!! $subcopy ?? '' !!}
            </div>
        </td>
    </tr>


    {{ $footer ?? '' }}
    </table>
</body>
</html>
