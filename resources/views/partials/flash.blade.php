@if ($errors->any())
    <div class="alert alert--error" role="alert">
        <span class="alert__icon" aria-hidden="true">
            <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round">
                <circle cx="10" cy="10" r="8"/><path d="M10 6.5v5M10 14h.01"/>
            </svg>
        </span>
        <div class="alert__body">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    </div>
@endif

@if (session('status'))
    <div class="alert alert--success" role="status">
        <span class="alert__icon" aria-hidden="true">
            <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="10" cy="10" r="8"/><path d="M6.5 10.2l2.4 2.4 4.6-5"/>
            </svg>
        </span>
        <div class="alert__body">{{ session('status') }}</div>
    </div>
@endif
