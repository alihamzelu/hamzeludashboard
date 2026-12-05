<head>
    <title>پرسش و پاسخ | مدیریت پروژه</title>
</head>
<x-dashboard-layout>
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900">پرسش و پاسخ</h1>
            <p class="text-slate-500 text-sm mt-1">پرسش‌های شما از مالک و مدیران پروژه‌ها؛ فقط خودتان آن‌ها را می‌بینید.</p>
        </div>

        @if($canAsk)
            <a href="{{ route('questions.create') }}"
               class="inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-blue-600 text-white text-sm font-medium rounded-xl hover:bg-blue-700 transition">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                </svg>
                پرسش جدید
            </a>
        @endif
    </div>

    @if(session('success'))
        <div class="mb-4 rounded-xl border border-emerald-100 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
            {{ session('success') }}
        </div>
    @endif

    {{-- Status filter --}}
    @php
        $tabs = [
            'all' => ['همه', $counts->sum()],
            'open' => ['در انتظار پاسخ', $counts['open'] ?? 0],
            'answered' => ['پاسخ داده شده', $counts['answered'] ?? 0],
            'closed' => ['بسته شده', $counts['closed'] ?? 0],
        ];
    @endphp
    <div class="mb-5 flex flex-wrap gap-2">
        @foreach($tabs as $key => [$label, $total])
            <a href="{{ route('questions.index', $key === 'all' ? [] : ['status' => $key]) }}"
               class="px-3.5 py-2 rounded-xl text-sm border transition {{ ($status ?? 'all') === $key ? 'bg-blue-600 border-blue-600 text-white' : 'bg-white border-slate-200 text-slate-600 hover:border-blue-200' }}">
                {{ $label }}
                <span class="mr-1 text-xs opacity-80">{{ $total }}</span>
            </a>
        @endforeach
    </div>

    <div class="space-y-3">
        @forelse($questions as $question)
            <a href="{{ route('questions.show', $question) }}"
               class="block bg-white border border-slate-200 rounded-2xl p-4 sm:p-5 card-lift">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h2 class="font-semibold text-slate-900 truncate">{{ $question->subject }}</h2>
                        <p class="mt-1 text-sm text-slate-500 line-clamp-2">{{ $question->body }}</p>
                    </div>
                    @include('questions.partials.status-badge', ['status' => $question->status])
                </div>

                <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-400">
                    <span>پروژه: <span class="text-slate-600">{{ $question->project->name }}</span></span>
                    <span>{{ $question->replies_count }} پاسخ</span>
                    <span>آخرین فعالیت: {{ verta($question->last_activity_at)->format('Y/m/d H:i') }}</span>
                </div>
            </a>
        @empty
            <div class="bg-white border border-dashed border-slate-200 rounded-2xl p-10 text-center">
                <p class="text-slate-600 font-medium">هنوز پرسشی ثبت نکرده‌اید.</p>
                <p class="mt-1 text-sm text-slate-400">
                    @if($canAsk)
                        هر سؤالی درباره پروژه‌هایتان دارید از مالک یا مدیران همان پروژه بپرسید.
                    @else
                        برای پرسیدن سؤال باید عضو یک پروژه باشید.
                    @endif
                </p>
            </div>
        @endforelse
    </div>

    <div class="mt-6">
        {{ $questions->links() }}
    </div>
</x-dashboard-layout>
