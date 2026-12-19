@if (session('ok'))
    <div role="status" class="no-print mb-4 rounded-xl bg-emerald-100 px-4 py-3 text-sm font-bold text-emerald-900 dark:bg-emerald-950 dark:text-emerald-200">{{ session('ok') }}</div>
@endif
@if ($errors->any())
    <div role="alert" class="no-print mb-4 rounded-xl bg-rose-100 px-4 py-3 text-sm text-rose-900 dark:bg-rose-950 dark:text-rose-200">
        @foreach ($errors->all() as $error) <p>{{ $error }}</p> @endforeach
    </div>
@endif
