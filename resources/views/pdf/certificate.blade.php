<!DOCTYPE html>
<html lang="en">
{{-- Drawn the same way on the page: resources/js/Components/Student/Awards/CertificateSheet.vue --}}
<head>
    <meta charset="utf-8">
    <title>Certificate {{ $sheet['number'] }}</title>
    <style>
        @page { margin: 0; }
        body { margin: 0; font-family: 'Times-Roman', serif; color: #14213d; }
        .page { position: absolute; top: 0; left: 0; width: 297mm; height: 210mm; background: #fffdf8; }
        .edge { position: absolute; top: 8mm; left: 8mm; width: 279.6mm; height: 192.6mm; border: 0.7mm solid #14213d; }
        .line { position: absolute; top: 10.5mm; left: 10.5mm; width: 275.4mm; height: 188.4mm; border: 0.3mm solid #b98a2f; }
        .row { position: absolute; left: 25mm; width: 247mm; text-align: center; }
        .small { font-family: Helvetica, sans-serif; font-size: 11pt; color: #55607a; }
        .foot { position: absolute; top: 163mm; width: 70mm; text-align: center; }
        .foot .value { font-size: 14pt; height: 7mm; }
        .foot .name { border-top: 0.3mm solid #14213d; padding-top: 2mm; font-family: Helvetica, sans-serif; font-size: 9pt; color: #55607a; }
    </style>
</head>
<body>
    <div class="page"></div>
    <div class="edge"></div>
    <div class="line"></div>

    <div class="row" style="top: 19mm;"><img src="{{ public_path('images/certificate-logo.jpg') }}" style="height: 24mm;" alt=""></div>
    <div class="row" style="top: 46mm; font-size: 14pt; letter-spacing: 1.5pt;">SAINT PAUL INSTITUTE</div>
    <div class="row" style="top: 57mm; font-size: 38pt;">Certificate of Completion</div>
    <div class="row small" style="top: 80mm;">This is to certify that</div>
    <div class="row" style="top: 88mm; font-size: {{ mb_strlen((string) $sheet['student']['en']) > 34 ? 24 : 32 }}pt; font-style: italic;">{{ $sheet['student']['en'] }}</div>
    <div style="position: absolute; top: 104.5mm; left: 88mm; width: 121mm; border-top: 0.4mm solid #b98a2f;"></div>
    <div class="row small" style="top: 109mm;">has met all requirements of the course</div>
    <div class="row" style="top: 118mm; font-size: {{ mb_strlen((string) $sheet['course']['en']) > 60 ? 15 : 21 }}pt; font-weight: bold;">{{ $sheet['course']['en'] }}</div>
    <div class="row small" style="top: 134mm;">Grade {{ $sheet['grade'] }}@if ($sheet['score'] !== null) &nbsp;&middot;&nbsp; {{ $sheet['score'] }}%@endif @if ($sheet['code']) &nbsp;&middot;&nbsp; Student ID {{ $sheet['code'] }}@endif</div>

    <div class="foot" style="left: 25mm;"><div class="value">{{ $sheet['day'] }}</div><div class="name">Date of issue</div></div>
    <div class="foot" style="left: 202mm;"><div class="value">{{ $sheet['teacher'] }}</div><div class="name">Course teacher</div></div>

    @if ($qr)
        {{-- Runs of dark cells as plain boxes, so the code stays sharp in print. --}}
        <div style="position: absolute; top: 149mm; left: 135.3mm; width: 26.4mm; height: 26.4mm;">
            @foreach ($qr as $y => $cells)
                @php $x = 0; @endphp
                @while ($x < 33)
                    @php $from = $x; while ($x < 33 && $cells[$x]) { $x++; } @endphp
                    @if ($x > $from)<div style="position: absolute; top: {{ $y * 0.8 }}mm; left: {{ $from * 0.8 }}mm; width: {{ ($x - $from) * 0.8 }}mm; height: 0.82mm; background: #14213d;"></div>@endif
                    @php if ($x === $from) { $x++; } @endphp
                @endwhile
            @endforeach
        </div>
    @endif
    <div class="row" style="top: 178.5mm; font-family: Helvetica, sans-serif; font-size: 10pt;">{{ $sheet['number'] }}</div>
    <div class="row small" style="top: 184mm; font-size: 8.5pt;">Check it at {{ preg_replace('#^https?://#', '', $sheet['url']) }}</div>
</body>
</html>
