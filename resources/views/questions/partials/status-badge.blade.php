@php
    $styles = [
        'open' => 'bg-amber-50 text-amber-700 border-amber-100',
        'answered' => 'bg-emerald-50 text-emerald-700 border-emerald-100',
        'closed' => 'bg-slate-100 text-slate-500 border-slate-200',
    ];
    $labels = [
        'open' => 'در انتظار پاسخ',
        'answered' => 'پاسخ داده شده',
        'closed' => 'بسته شده',
    ];
@endphp
<span class="inline-flex items-center px-2.5 py-1 rounded-full border text-xs font-medium whitespace-nowrap {{ $styles[$status] ?? $styles['open'] }}">
    {{ $labels[$status] ?? $labels['open'] }}
</span>
