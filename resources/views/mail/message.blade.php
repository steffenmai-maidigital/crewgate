{{-- Gestaltete E-Mail (siehe App\Support\MailHtml). Tabellen und Stile an den Elementen,
     weil Outlook wenig anderes versteht; das Dunkle übernehmen Programme, die es können.

     Designed e-mail (see App\Support\MailHtml). Tables and styles on the elements because
     Outlook understands little else; programs that can do so take over the dark version. --}}
@php
    $font = "font-family:'Segoe UI',system-ui,-apple-system,Roboto,Helvetica,Arial,sans-serif;";
    $small = $font . 'font-size:13px;line-height:20px;color:#566275;';
@endphp
<!doctype html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <meta name="supported-color-schemes" content="light dark">
    <title>{{ $headline }}</title>
    <style>
        a.link { color: #23438c; }
        @media (max-width: 480px) { .pad { padding-left: 18px !important; padding-right: 18px !important; } .cell { display: block !important; width: auto !important; } .cell.value { padding-top: 0 !important; } .cell.name { border-bottom: 0 !important; padding-bottom: 0 !important; } }
        @media (prefers-color-scheme: dark) {
            .page { background: #11161d !important; } .card { background: #1a212b !important; border-color: #2d3744 !important; }
            .ink { color: #e7ecf3 !important; } .muted { color: #9fadbe !important; } .rule { border-color: #2d3744 !important; } a.link { color: #9db8f8 !important; }
        }
    </style>
</head>
<body class="page" style="margin:0;padding:0;background:#f3f5f8;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" class="page" style="background:#f3f5f8;"><tr><td align="center" style="padding:20px 10px;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" class="card" style="max-width:600px;background:#ffffff;border:1px solid #dde2ea;">
    <tr><td class="pad" style="padding:12px 28px;background:{{ $color }};{{ $font }}font-size:15px;line-height:22px;font-weight:600;color:{{ $ink }};">{{ $company }}</td></tr>
    <tr><td class="pad" style="padding:24px 28px 0;">
        <h1 class="ink" style="margin:0;{{ $font }}font-size:21px;line-height:28px;font-weight:600;color:#16202c;">{{ $headline }}</h1>
        @if($subline)<p class="muted" style="margin:2px 0 0;{{ $small }}">{{ $subline }}</p>@endif
    </td></tr>
    @foreach($parts as $n => $blocks)
        <tr><td class="pad" lang="{{ $n === 0 ? 'de' : 'en' }}" style="padding:16px 28px 20px;">
            @if($n > 0)<p class="muted rule" style="margin:0 0 14px;padding-top:16px;border-top:1px dashed #8390a2;{{ $small }}font-weight:600;">English</p>@endif
            @foreach($blocks as [$kind, $content])
                @switch($kind)
                    @case('button')
                        <table role="presentation" cellpadding="0" cellspacing="0" style="margin:4px 0 20px;"><tr><td style="background:{{ $color }};border-radius:7px;">
                            <a href="{{ $content }}" style="display:inline-block;padding:12px 22px;{{ $font }}font-size:15px;line-height:20px;font-weight:600;color:{{ $ink }};text-decoration:none;">{{ $n === 0 ? 'CrewGate-Portal öffnen' : 'Open the CrewGate portal' }}</a>
                        </td></tr></table>
                        @break
                    @case('label')
                        <p class="ink" style="margin:0 0 4px;{{ $font }}font-size:15px;line-height:23px;font-weight:600;color:#16202c;">{{ $content }}</p>
                        @break
                    @case('table')
                        <table width="100%" cellpadding="0" cellspacing="0" class="rule" style="margin:0 0 18px;border-top:1px solid #dde2ea;border-collapse:collapse;">
                            @foreach($content as [$name, $value])
                                <tr>
                                    <td class="cell name muted rule" valign="top" style="width:42%;padding:6px 12px 6px 0;border-bottom:1px solid #dde2ea;{{ $small }}">{{ $name }}</td>
                                    <td class="cell value ink rule" valign="top" style="padding:6px 0;border-bottom:1px solid #dde2ea;{{ $font }}font-size:14px;line-height:20px;color:#16202c;">{{ $value }}</td>
                                </tr>
                            @endforeach
                        </table>
                        @break
                    @case('list')
                        <ul class="ink" style="margin:0 0 16px;padding:0 0 0 20px;{{ $font }}font-size:15px;line-height:23px;color:#16202c;">
                            @foreach($content as $item)<li style="margin:0 0 5px;">{{ $item }}</li>@endforeach
                        </ul>
                        @break
                    @case('quiet')
                        <p class="muted" style="margin:0 0 12px;{{ $small }}">{{ $content }}</p>
                        @break
                    @default
                        <p class="ink" style="margin:0 0 14px;{{ $font }}font-size:15px;line-height:23px;color:#16202c;">{{ $content }}</p>
                @endswitch
            @endforeach
        </td></tr>
    @endforeach
</table>
</td></tr></table>
</body>
</html>
