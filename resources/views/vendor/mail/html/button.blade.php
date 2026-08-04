<!-- <div style="background-color:#3c746c;padding:5px; text-align: center; margin: 10px 175px; line-height: 1">
</div> -->

<table align="center" width="33.3%">
    <tr>
        <td>
            <div style="background-color:#3c746c;padding:10px;text-align:center;line-height:1;">
                <a href="{{ $url }}" style="display: inline-block;border-radius: 3px;" class="button button-{{ $color ?? 'blue' }}" target="_blank">{{ $slot }}</a>
            </div>
        </td>
    </tr>
</table>