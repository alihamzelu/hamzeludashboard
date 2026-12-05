<head>
    <title>پاسخ به پرسش‌ها | مدیریت پروژه</title>
</head>
<x-dashboard-layout>
    <div class="mb-6">
        <h1 class="text-xl sm:text-2xl font-bold text-slate-900">پاسخ به پرسش‌ها</h1>
        <p class="text-slate-500 text-sm mt-1">پرسش‌هایی که اعضا از پروژه‌های شما (به‌عنوان مالک یا مدیر) پرسیده‌اند.</p>
    </div>

    @php
        $tabs = [
            'all' => ['همه', $counts->sum()],
            'open' => ['در انتظار پاسخ', $counts['open'] ?? 0],
            'answered' => ['پاسخ داده شده', $counts['answered'] ?? 0],
            'closed' => ['بسته شده', $counts['closed'] ?? 0],
        ];
        $queryWithout = fn (array $extra) => array_filter(
            array_merge(['project' => $projectId ?: null, 'search' => $search ?: null], $extra)
        );
    @endphp

    <div class="mb-4 flex flex-wrap gap-2">
        @foreach($tabs as $key => [$label, $total])
            <a href="{{ route('questions.manage', $queryWithout(['status' => $key === 'all' ? null : $key])) }}"
               class="px-3.5 py-2 rounded-xl text-sm border transition {{ ($status ?? 'all') === $key ? 'bg-blue-600 border-blue-600 text-white' : 'bg-white border-slate-200 text-slate-600 hover:border-blue-200' }}">
                {{ $label }}
                <span class="mr-1 text-xs opacity-80">{{ $total }}</span>
            </a>
        @endforeach
    </div>

    <form method="GET" action="{{ route('questions.manage') }}" class="mb-5 flex flex-col sm:flex-row gap-2">
        @if($status)
            <input type="hidden" name="status" value="{{ $status }}">
        @endif

        <select name="project" onchange="this.form.submit()"
                class="sm:w-56 px-3 py-2.5 border border-slate-200 rounded-xl text-sm bg-white focus:outline-none focus:ring-2 focus:ring-blue-600">
            <option value="">همه پروژه‌ها</option>
            @foreach($projects as $project)
                <option value="{{ $project->id }}" @selected($projectId === $project->id)>{{ $project->name }}</option>
            @endforeach
        </select>

        <input type="search" name="search" value="{{ $search }}" placeholder="جستجو در عنوان، متن یا نام پرسشگر..."
               class="flex-1 px-3 py-2.5 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-600">

        <button type="submit" class="px-4 py-2.5 bg-slate-900 text-white text-sm rounded-xl hover:bg-slate-800 transition">
            جستجو
        </button>
    </form>

    <div class="space-y-3">
        @forelse($questions as $question)
            <a href="{{ route('questions.show', ['question' => $question, 'from' => 'manage']) }}"
               class="block bg-white border rounded-2xl p-4 sm:p-5 card-lift {{ $question->status === 'open' ? 'border-amber-200' : 'border-slate-200' }}">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h2 class="font-semibold text-slate-900 truncate">{{ $question->subject }}</h2>
                        <p class="mt-1 text-sm text-slate-500 line-clamp-2">{{ $question->body }}</p>
                    </div>
                    @include('questions.partials.status-badge', ['status' => $question->status])
                </div>

                <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-400">
                    <span>پرسشگر: <span class="text-slate-600">{{ $question->user->name }}</span></span>
                    <span>پروژه: <span class="text-slate-600">{{ $question->project->name }}</span></span>
                    <span>{{ $question->replies_count }} پاسخ</span>
                    <span>آخرین فعالیت: {{ verta($question->last_activity_at)->format('Y/m/d H:i') }}</span>
                </div>
            </a>
        @empty
            <div class="bg-white border border-dashed border-slate-200 rounded-2xl p-10 text-center">
                <p class="text-slate-600 font-medium">پرسشی پیدا نشد.</p>
                <p class="mt-1 text-sm text-slate-400">وقتی اعضای پروژه‌هایتان پرسشی ثبت کنند اینجا نمایش داده می‌شود.</p>
            </div>
        @endforelse
    </div>

    <div class="mt-6">
        {{ $questions->links() }}
    </div>
</x-dashboard-layout>
