@php
    use App\Support\Fmt;
    $p = $rx->patient;
    $pdf = $mode === 'pdf';
    $a5 = $size === 'A5';
    $doctorName = $profile?->displayName($lang) ?? $rx->doctor?->name;
    $logo = $showLogo && $profile ? ($pdf ? $profile->logoFile() : $profile->logo_url) : null;
    $signature = $profile ? ($pdf ? $profile->signatureFile() : $profile->signature_url) : null;
    $vitals = $rx->vitals->sortBy(fn ($v) => $v->vital?->sort_order)
        ->mapWithKeys(fn ($v) => [$v->vital?->name($lang) => Fmt::num($v->value, $lang) . ($v->vital?->unit ? ' ' . $v->vital->unit : '')])
        ->all();
    if ($rx->bmi()) {
        $vitals['BMI'] = Fmt::num($rx->bmi(), $lang);
    }
    // The clinic on the prescription, else the doctor's own chamber details
    $place = $rx->clinic;
@endphp
<!DOCTYPE html>
<html lang="{{ $lang }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $rx->rx_number }} - {{ $p->name }}</title>
    @unless ($pdf)
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=hind-siliguri:400,500,600,700&display=swap" rel="stylesheet">
        @vite('resources/js/print.js')
    @endunless
    <style>
        @page { size: {{ $size }}; margin: {{ $a5 ? '7mm 8mm' : '10mm 12mm' }}; }
        * { box-sizing: border-box; }
        body {
            margin: 0; color: #111;
            font-family: {!! $pdf ? 'freeserif' : "'Hind Siliguri', 'Nirmala UI', 'Vrinda', 'Noto Sans Bengali', Arial, sans-serif" !!};
            font-size: {{ $a5 ? '9.5pt' : '11pt' }}; line-height: 1.35;
        }
        table { border-collapse: collapse; width: 100%; }
        td { vertical-align: top; padding: 0; }
        .sheet { background: #fff; position: relative; }
        .doctor-name { font-size: {{ $a5 ? '14pt' : '18pt' }}; font-weight: bold; color: #0B4A3B; }
        .muted { color: #444; }
        .small { font-size: {{ $a5 ? '8pt' : '9pt' }}; }
        .header td { padding-bottom: 4px; }
        .rule { border-top: 2px solid #0B4A3B; margin: 4px 0 0; height: 0; }
        .patient-bar td { padding: 5px 6px; border-bottom: 1px solid #999; white-space: nowrap; }
        .patient-bar .label { color: #555; }
        .left-col { width: 34%; border-right: 1px solid #bbb; padding: 8px 10px 8px 0; }
        .right-col { padding: 8px 0 8px 12px; }
        .section-title { font-weight: bold; text-decoration: underline; margin-top: 8px; margin-bottom: 2px; }
        .section-title:first-child { margin-top: 0; }
        .allergy { color: #b91c1c; font-weight: bold; }
        .rx-symbol { font-family: {!! $pdf ? 'freeserif' : "'Times New Roman', serif" !!}; font-size: {{ $a5 ? '20pt' : '26pt' }}; font-weight: bold; color: #0B4A3B; line-height: 1; }
        .med { margin: 0 0 {{ $a5 ? '5px' : '8px' }}; }
        .med-name { font-weight: bold; }
        .med-generic { font-size: {{ $a5 ? '7.5pt' : '8.5pt' }}; color: #555; font-weight: normal; }
        .med-dose { padding-left: 18px; }
        ul.plain { margin: 0; padding-left: 16px; }
        .footer td { vertical-align: bottom; padding-top: 10px; }
        .signature img { max-height: {{ $a5 ? '32px' : '45px' }}; }
        .sign-line { border-top: 1px solid #333; padding-top: 2px; display: inline-block; min-width: 150px; text-align: center; }
        .qr img { width: {{ $a5 ? '62px' : '80px' }}; height: {{ $a5 ? '62px' : '80px' }}; }
        .watermark { position: absolute; top: 40%; left: 0; right: 0; text-align: center; font-size: 80pt; color: rgba(220, 38, 38, .12); transform: rotate(-25deg); font-weight: bold; pointer-events: none; }
        .toolbar { font-family: Arial, sans-serif; background: #0B4A3B; color: #fff; padding: 10px; display: flex; gap: 8px; flex-wrap: wrap; align-items: center; justify-content: center; }
        .toolbar a, .toolbar button { background: #fff; color: #111; border: 0; border-radius: 4px; padding: 6px 12px; font-size: 13px; text-decoration: none; cursor: pointer; }
        .toolbar a.active { background: #1F7A5F; color: #fff; }
        .toolbar .note { flex-basis: 100%; text-align: center; font-size: 12px; color: #fde68a; }
        @media screen {
            body { background: #e5e7eb; }
            .sheet { width: {{ $a5 ? '148mm' : '210mm' }}; min-height: {{ $a5 ? '210mm' : '297mm' }}; margin: 16px auto; padding: {{ $a5 ? '7mm 8mm' : '10mm 12mm' }}; box-shadow: 0 2px 10px rgba(0,0,0,.15); }
        }
        @media print { .toolbar { display: none; } }
    </style>
</head>
<body>
@unless ($pdf)
    <div class="toolbar">
        <button type="button" onclick="window.print()">🖨 {{ __('Print') }}</button>
        <a href="{{ route('prescriptions.print', [$rx, 'size' => 'A4']) }}" class="{{ $size === 'A4' ? 'active' : '' }}">A4</a>
        <a href="{{ route('prescriptions.print', [$rx, 'size' => 'A5']) }}" class="{{ $size === 'A5' ? 'active' : '' }}">A5</a>
        <a href="{{ route('prescriptions.pdf', [$rx, 'size' => $size]) }}">PDF</a>
        <a href="{{ route('prescriptions.show', $rx) }}">← {{ __('Back') }}</a>
        @if (session('pdf_fallback'))
            <div class="note">{{ __('PDF engine not installed: in the print dialog choose "Save as PDF".') }}</div>
        @endif
    </div>
@endunless

<div class="sheet">
    @if ($rx->isDraft())
        <div class="watermark">{{ __('DRAFT') }}</div>
    @endif

    {{-- Doctor header --}}
    <table class="header">
        <tr>
            @if ($logo)
                <td style="width: {{ $a5 ? '50px' : '70px' }};"><img src="{{ $logo }}" alt="" style="max-width: {{ $a5 ? '45px' : '62px' }}; max-height: {{ $a5 ? '45px' : '62px' }};"></td>
            @endif
            <td style="width: 55%;">
                <div class="doctor-name">{{ $doctorName }}</div>
                @if ($profile)
                    <div>{{ $profile->degrees }}</div>
                    @if ($profile->specialty)<div class="muted">{{ $profile->specialty }}</div>@endif
                    <div class="small">{{ __('BMDC Reg. No') }}: {{ $profile->bmdc_no }}</div>
                @endif
            </td>
            <td style="text-align: right;">
                @if ($place)
                    <div style="font-weight: bold;">{{ $place->hospital?->name ?? $place->name }}</div>
                    @if ($place->hospital)<div>{{ $place->name }}</div>@endif
                    @if ($place->address || $place->hospital?->address)<div class="small">{{ collect([$place->address, $place->hospital?->address])->filter()->implode(', ') }}</div>@endif
                    @if ($place->phone ?: $place->hospital?->phone)<div class="small">{{ __('Phone') }}: {{ $place->phone ?: $place->hospital?->phone }}</div>@endif
                    @if ($profile?->visiting_hours)<div class="small">{{ $profile->visiting_hours }}</div>@endif
                @elseif ($profile)
                    <div style="font-weight: bold;">{{ $profile->chamber_name ?: $clinic }}</div>
                    @if ($profile->chamber_address)<div class="small">{!! nl2br(e($profile->chamber_address)) !!}</div>@endif
                    @if ($profile->chamber_phone)<div class="small">{{ __('Phone') }}: {{ $profile->chamber_phone }}</div>@endif
                    @if ($profile->visiting_hours)<div class="small">{{ $profile->visiting_hours }}</div>@endif
                @else
                    <div style="font-weight: bold;">{{ $clinic }}</div>
                @endif
            </td>
        </tr>
    </table>
    <div class="rule"></div>

    {{-- Patient bar --}}
    <table class="patient-bar">
        <tr>
            <td style="width: 38%; white-space: normal;"><span class="label">{{ __('Patient name') }}:</span> <b>{{ $p->name }}</b></td>
            <td><span class="label">{{ __('Age') }}:</span> {{ $p->ageLabel($lang) }}</td>
            <td><span class="label">{{ __('Sex') }}:</span> {{ $p->sexLabel($lang) }}</td>
            <td><span class="label">{{ __('ID') }}:</span> {{ $p->patient_code }}</td>
            <td style="text-align: right;"><span class="label">{{ __('Date') }}:</span> {{ Fmt::date($rx->visit_date, $lang) }}</td>
        </tr>
    </table>

    {{-- Body --}}
    <table style="margin-top: 2px;">
        <tr>
            <td class="left-col">
                @if ($p->allergies->isNotEmpty())
                    <div class="section-title allergy">{{ __('Allergies') }}</div>
                    <div class="allergy">{{ $p->allergy_list }}</div>
                @endif
                @if ($rx->complaints)
                    <div class="section-title">{{ __('Chief complaints') }}</div>
                    <div>{!! nl2br(e($rx->complaints)) !!}</div>
                @endif
                @if ($vitals)
                    <div class="section-title">{{ __('On examination') }}</div>
                    @foreach ($vitals as $label => $value)
                        <div>{{ $label }}: {{ $value }}</div>
                    @endforeach
                @endif
                @if ($rx->diagnosisText($lang))
                    <div class="section-title">{{ __('Diagnosis') }}</div>
                    <div>{!! nl2br(e($rx->diagnosisText($lang))) !!}</div>
                @endif
                @if ($rx->tests->isNotEmpty())
                    <div class="section-title">{{ __('Investigations') }}</div>
                    <ul class="plain">
                        @foreach ($rx->tests as $t)<li>{{ $t->name }}</li>@endforeach
                    </ul>
                @endif
            </td>
            <td class="right-col">
                <div class="rx-symbol">℞</div>
                <div style="margin-top: 6px;">
                    @foreach ($rx->medicines as $i => $m)
                        <div class="med">
                            <div class="med-name">{{ Fmt::num($i + 1, $lang) }}. {{ $m->label }}
                                @if ($m->generic_name)<span class="med-generic">({{ $m->generic_name }})</span>@endif
                            </div>
                            <div class="med-dose">
                                {{ collect([$m->dose, $m->timing, $m->instruction])->filter()->implode(' — ') }}
                                @if ($m->duration) &nbsp;—&nbsp; <b>{{ $m->duration }}</b>@endif
                            </div>
                            @if ($m->remarks)<div class="med-generic" style="font-style: italic;">{{ $m->remarks }}</div>@endif
                        </div>
                    @endforeach
                </div>

                @if ($rx->advices->isNotEmpty())
                    <div class="section-title" style="margin-top: 12px;">{{ __('Advice') }}</div>
                    <ul class="plain">
                        @foreach ($rx->advices as $a)<li>{{ $a->text }}</li>@endforeach
                    </ul>
                @endif

                @if ($rx->followUps->isNotEmpty())
                    <div style="margin-top: 10px;"><b>{{ $rx->followUps->count() > 1 ? __('Next visits') : __('Next visit') }}:</b>
                        @foreach ($rx->followUps as $f)
                            <div>{{ Fmt::date($f->visit_date, $lang) }}@if ($f->note) — {{ $f->note }}@endif</div>
                        @endforeach
                    </div>
                @endif
            </td>
        </tr>
    </table>

    {{-- Footer: QR + signature --}}
    <table class="footer" style="margin-top: {{ $a5 ? '10px' : '24px' }};">
        <tr>
            <td style="width: 50%;" class="qr">
                @if ($qrEnabled)
                    <table style="width: auto;"><tr>
                        <td>
                            @if ($qr)
                                <img src="{{ $qr }}" alt="QR">
                            @elseif (! $pdf)
                                <div data-qr="{{ $rx->verifyUrl() }}" data-qr-class=""></div>
                            @endif
                        </td>
                        <td style="padding-left: 6px; vertical-align: middle;" class="small">
                            <div>{{ __('Scan to verify') }}</div>
                            <div class="muted">{{ $rx->rx_number }}</div>
                            @if (! $qr && $pdf)<div class="muted" style="font-size: 7pt;">{{ $rx->verifyUrl() }}</div>@endif
                        </td>
                    </tr></table>
                @else
                    <div class="small muted">{{ $rx->rx_number }}</div>
                @endif
            </td>
            <td style="text-align: right;" class="signature">
                @if ($signature)<div><img src="{{ $signature }}" alt=""></div>@endif
                <div class="sign-line">{{ $doctorName }}</div>
            </td>
        </tr>
    </table>
</div>
</body>
</html>
