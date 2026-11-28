@php use App\Http\Controllers\VerifyController; @endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ __('Prescription verification') }}</title>
    <link href="https://fonts.bunny.net/css?family=figtree:400,600|hind-siliguri:400,600&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css'])
</head>
<body class="font-sans bg-gray-100 text-gray-900 antialiased">
<div class="max-w-lg mx-auto p-4">
    @if ($rx)
        <div class="bg-white rounded-lg shadow p-5">
            <div class="flex items-center gap-3 text-emerald-700">
                <span class="text-3xl">✔</span>
                <div>
                    <div class="text-lg font-semibold">{{ __('Genuine prescription') }}</div>
                    <div class="text-sm text-gray-600">{{ __('Issued by Digital Rx and finalised by the doctor.') }}</div>
                </div>
            </div>
            <dl class="mt-4 grid grid-cols-3 gap-y-2 text-sm">
                <dt class="text-gray-500">{{ __('Rx no') }}</dt><dd class="col-span-2 font-mono">{{ $rx->rx_number }}</dd>
                <dt class="text-gray-500">{{ __('Date') }}</dt><dd class="col-span-2">{{ $rx->visit_date->format('d M Y') }}</dd>
                <dt class="text-gray-500">{{ __('Doctor') }}</dt><dd class="col-span-2">{{ $rx->doctor?->doctorProfile?->name_en ?? $rx->doctor?->name }}
                    @if ($rx->doctor?->doctorProfile)<div class="text-gray-500">{{ __('BMDC Reg. No') }}: {{ $rx->doctor->doctorProfile->bmdc_no }}</div>@endif</dd>
                <dt class="text-gray-500">{{ __('Patient') }}</dt><dd class="col-span-2">{{ VerifyController::maskName($rx->patient->name) }} · {{ $rx->patient->ageLabel(app()->getLocale()) }} · {{ $rx->patient->sexLabel(app()->getLocale()) }}</dd>
            </dl>
            <div class="mt-4 text-sm">
                <div class="font-semibold mb-1">{{ __('Medicines') }}</div>
                <ol class="list-decimal ms-5 space-y-1">
                    @foreach ($rx->medicines as $m)
                        <li>{{ $m->label }} <span class="text-gray-600">— {{ collect([$m->dose, $m->duration])->filter()->implode(' · ') }}</span></li>
                    @endforeach
                </ol>
            </div>
        </div>
    @else
        <div class="bg-white rounded-lg shadow p-5 flex items-center gap-3 text-red-700">
            <span class="text-3xl">✖</span>
            <div>
                <div class="text-lg font-semibold">{{ $draft ? __('Not a final prescription') : __('Prescription not found') }}</div>
                <div class="text-sm text-gray-600">{{ __('Do not dispense medicines from this paper. Contact the chamber.') }}</div>
            </div>
        </div>
    @endif
</div>
</body>
</html>
