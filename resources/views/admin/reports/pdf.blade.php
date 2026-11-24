<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <title>{{ $baslik }}</title>
    <style>
        @page { margin: 26px 28px 34px 28px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 9px; color: #1f2d3d; }
        table { width: 100%; border-collapse: collapse; }
        .ust td { border: 0; vertical-align: middle; padding: 0; }
        .baslik { font-size: 18px; font-weight: bold; color: #142D4E; }
        .alt { color: #6b7686; font-size: 9px; }
        .ozet { margin-top: 12px; }
        .ozet td { border: 1px solid #dde3ea; padding: 7px 10px; text-align: center; }
        .ozet .sayi { font-size: 15px; font-weight: bold; color: #142D4E; }
        h2 { font-size: 12px; color: #142D4E; border-bottom: 2px solid #B89555; padding-bottom: 3px; margin: 18px 0 6px 0; }
        .liste th { background: #142D4E; color: #ffffff; text-align: left; padding: 5px; font-size: 8.5px; }
        .liste td { border-bottom: 1px solid #dde3ea; padding: 5px; vertical-align: top; }
        .liste tr { page-break-inside: avoid; }
        .bos { color: #6b7686; font-style: italic; padding: 4px 0; }
        .son { margin-top: 22px; border-top: 1px solid #dde3ea; padding-top: 6px; }
    </style>
</head>
<body>
@php
    $bicim = function ($h) {
        if (is_int($h) || is_float($h)) {
            return number_format($h, floor($h) == $h ? 0 : 2, ',', '.');
        }

        return $h;
    };
@endphp

<table class="ust">
    <tr>
        <td style="width: 150px;">
            @if($logo)
                <img src="{{ $logo }}" style="height: 48px;" alt="UTSO">
            @endif
        </td>
        <td>
            <div class="baslik">{{ $baslik }}</div>
            <div class="alt">{{ $alt }}</div>
        </td>
        <td style="text-align: right;" class="alt">{{ $tarih }}</td>
    </tr>
</table>

@if(! empty($ozet))
    <table class="ozet">
        <tr>
            @foreach($ozet as $o)
                <td>
                    <div class="sayi">{{ $bicim($o[1]) }}</div>
                    <div class="alt">{{ $o[0] }}</div>
                </td>
            @endforeach
        </tr>
    </table>
@endif

@foreach($bolumler as $b)
    <h2>{{ $b['baslik'] }}</h2>
    @if(count($b['satirlar']) === 0)
        <div class="bos">Bu bölümde kayıt yok.</div>
    @else
        <table class="liste">
            <thead>
                <tr>
                    @foreach($b['kolonlar'] as $k)
                        <th>{{ $k }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach($b['satirlar'] as $s)
                    <tr>
                        @foreach($s as $h)
                            <td>{{ $bicim($h) }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
@endforeach

<div class="alt son">
    Uşak Ticaret ve Sanayi Odası · Proje Yönetim Sistemi · {{ $tarih }} · {{ $olusturan }}
</div>
</body>
</html>
