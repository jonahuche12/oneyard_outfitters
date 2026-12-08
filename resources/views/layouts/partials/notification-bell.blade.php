<div class="sm:relative" data-bell data-feed="{{ route('notifications.feed') }}">
    <button type="button" data-bell-toggle aria-expanded="false" aria-controls="notification-panel" aria-label="Notifications"
            class="relative inline-flex h-11 w-11 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-700 hover:bg-slate-50">
        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/></svg>
        <span data-bell-count class="absolute -right-1 -top-1 hidden min-w-5 rounded-full bg-rose-600 px-1.5 text-center text-[11px] font-bold leading-5 text-white"></span>
    </button>
    <div id="notification-panel" data-bell-panel class="absolute inset-x-3 top-full z-50 mt-2 hidden rounded-xl border border-slate-200 bg-white shadow-lg sm:inset-x-auto sm:right-0 sm:w-[22rem]" role="region" aria-label="Reminders">
        <div class="border-b border-slate-100 px-4 py-3 text-sm font-semibold text-slate-900">Reminders</div>
        <ul data-bell-list class="max-h-96 divide-y divide-slate-100 overflow-y-auto"></ul>
        <p data-bell-empty class="hidden px-4 py-6 text-center text-sm text-slate-500">You are all caught up.</p>
        <p data-bell-error class="hidden px-4 py-6 text-center text-sm text-rose-700" role="alert">Reminders could not be loaded. Try again in a moment.</p>
    </div>
</div>
