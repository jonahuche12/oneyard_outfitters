@if ($canAssign)
    {{-- Assign staff --}}
    <div
        id="store-assign-modal"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 p-4"
        role="dialog"
        aria-modal="true"
        aria-labelledby="store-assign-title"
        data-current-coordinator="{{ $coordinator?->user->name }}"
        @if ($reopen === 'assign') data-reopen="1" @endif
    >
        <div class="max-h-[90vh] w-full max-w-md overflow-y-auto rounded-2xl bg-white shadow-xl">
            <div class="flex items-center gap-3 border-b border-indigo-100 bg-gradient-to-r from-indigo-50 via-white to-blue-50 px-5 py-4 sm:px-6">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-100 text-indigo-700 ring-1 ring-indigo-200">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                        <circle cx="9" cy="7" r="4"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 8v6m3-3h-6"/>
                    </svg>
                </span>
                <h2 id="store-assign-title" class="min-w-0 text-base font-bold text-slate-900 sm:text-lg" data-store-modal-title>Assign staff</h2>
            </div>

            <form method="POST" action="{{ route('stores.staff.assign', $store) }}" class="space-y-4 px-5 py-5 sm:px-6">
                @csrf
                <input type="hidden" name="_staff_modal" value="assign">

                @if ($reopen === 'assign' && $errors->any())
                    <div class="rounded-lg border border-red-200 bg-red-50 px-3 py-2.5 text-xs text-red-800 sm:text-sm">
                        @foreach ($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                @endif

                @if ($assignableUsers->isEmpty())
                    <p class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2.5 text-xs text-amber-800 sm:text-sm">
                        No active staff are free to assign. Everyone active already belongs to a store.
                    </p>
                @endif

                <div>
                    <label for="store-assign-user" class="block text-sm font-semibold text-slate-800">Person</label>
                    <select
                        id="store-assign-user"
                        name="user_id"
                        required
                        class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                    >
                        <option value="">Choose a person</option>
                        @foreach ($assignableUsers as $candidate)
                            <option value="{{ $candidate->id }}" @selected((string) old('user_id') === (string) $candidate->id)>
                                {{ $candidate->name }} ({{ $candidate->email }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="store-assign-role" class="block text-sm font-semibold text-slate-800">Role</label>
                    <select
                        id="store-assign-role"
                        name="role"
                        required
                        class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                    >
                        <option value="assistant" @selected(old('role', 'assistant') === 'assistant')>Assistant</option>
                        <option value="coordinator" @selected(old('role') === 'coordinator')>Coordinator</option>
                    </select>
                </div>

                <p id="store-assign-replace-hint" class="hidden rounded-lg border border-amber-200 border-l-4 border-l-amber-400 bg-amber-50 px-3 py-2.5 text-xs leading-relaxed text-amber-900 sm:text-sm">
                    This ends {{ $coordinator?->user->name }}'s assignment as coordinator.
                    They will have no store until they are assigned again.
                </p>

                <div class="flex flex-col-reverse gap-2 border-t border-slate-100 pt-4 sm:flex-row sm:items-center sm:justify-end sm:gap-3">
                    <button type="button" class="oy-btn oy-btn-secondary w-full justify-center sm:w-auto" data-store-modal-close>Cancel</button>
                    <button type="submit" class="oy-btn oy-btn-primary w-full justify-center sm:w-auto" @disabled($assignableUsers->isEmpty())>Assign</button>
                </div>
            </form>
        </div>
    </div>
@endif

{{-- Move or change role --}}
<div
    id="store-move-modal"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 p-4"
    role="dialog"
    aria-modal="true"
    aria-labelledby="store-move-title"
    @if ($reopen === 'move') data-reopen="1" @endif
>
    <div class="max-h-[90vh] w-full max-w-md overflow-y-auto rounded-2xl bg-white shadow-xl">
        <div class="flex items-start gap-3 border-b border-blue-100 bg-gradient-to-r from-blue-50 via-white to-indigo-50 px-5 py-4 sm:px-6">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-100 text-blue-700 ring-1 ring-blue-200">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M7 7h10m0 0-3-3m3 3-3 3M17 17H7m0 0 3 3m-3-3 3-3"/>
                </svg>
            </span>
            <div class="min-w-0">
                <h2 id="store-move-title" class="text-base font-bold text-slate-900 sm:text-lg" data-store-modal-title>Move or change role</h2>
                <p class="mt-1 text-xs leading-relaxed text-slate-600 sm:text-sm">
                    For <span class="font-semibold text-slate-900" data-store-person>{{ $reopen === 'move' ? $reopenAssignment?->user->name : '' }}</span>.
                    Choose the same store and a different role to change their role.
                </p>
            </div>
        </div>

        <form
            method="POST"
            action="{{ $reopen === 'move' && $reopenAssignment ? route('stores.staff.move', [$store, $reopenAssignment]) : '' }}"
            class="space-y-4 px-5 py-5 sm:px-6"
        >
            @csrf
            <input type="hidden" name="_staff_modal" value="move">
            <input type="hidden" name="_staff_assignment" value="{{ $reopen === 'move' ? old('_staff_assignment') : '' }}">

            @if ($reopen === 'move' && $errors->any())
                <div class="rounded-lg border border-red-200 bg-red-50 px-3 py-2.5 text-xs text-red-800 sm:text-sm">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <div>
                <label for="store-move-store" class="block text-sm font-semibold text-slate-800">Store</label>
                <select
                    id="store-move-store"
                    name="to_store_id"
                    required
                    class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                >
                    <option value="">Choose a store</option>
                    @foreach ($destinationStores as $destination)
                        <option value="{{ $destination->id }}" @selected((string) old('to_store_id') === (string) $destination->id)>
                            {{ $destination->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="store-move-role" class="block text-sm font-semibold text-slate-800">Role</label>
                <select
                    id="store-move-role"
                    name="role"
                    required
                    class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                >
                    <option value="assistant" @selected(old('role', 'assistant') === 'assistant')>Assistant</option>
                    <option value="coordinator" @selected(old('role') === 'coordinator')>Coordinator</option>
                </select>
            </div>

            <p id="store-move-coordinator-hint" class="hidden rounded-lg border border-amber-200 border-l-4 border-l-amber-400 bg-amber-50 px-3 py-2.5 text-xs leading-relaxed text-amber-900 sm:text-sm">
                Making someone coordinator ends the current coordinator's assignment at that store.
            </p>

            <div class="flex flex-col-reverse gap-2 border-t border-slate-100 pt-4 sm:flex-row sm:items-center sm:justify-end sm:gap-3">
                <button type="button" class="oy-btn oy-btn-secondary w-full justify-center sm:w-auto" data-store-modal-close>Cancel</button>
                <button type="submit" class="oy-btn oy-btn-primary w-full justify-center sm:w-auto">Save</button>
            </div>
        </form>
    </div>
</div>

{{-- End assignment --}}
<div
    id="store-end-modal"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 p-4"
    role="dialog"
    aria-modal="true"
    aria-labelledby="store-end-title"
    @if ($reopen === 'end') data-reopen="1" @endif
>
    <div class="max-h-[90vh] w-full max-w-md overflow-y-auto rounded-2xl bg-white shadow-xl">
        <div class="flex items-start gap-3 border-b border-rose-100 bg-gradient-to-r from-rose-50 via-white to-amber-50 px-5 py-4 sm:px-6">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-rose-100 text-rose-700 ring-1 ring-rose-200">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 6h12M9 6l3-3M9 6l3 3M15 18H3m12 0-3-3m3 3-3 3"/>
                </svg>
            </span>
            <div class="min-w-0">
                <h2 id="store-end-title" class="text-base font-bold text-slate-900 sm:text-lg" data-store-modal-title>End assignment</h2>
                <p class="mt-1 text-xs leading-relaxed text-slate-600 sm:text-sm">
                    This removes <span class="font-semibold text-slate-900" data-store-person>{{ $reopen === 'end' ? $reopenAssignment?->user->name : '' }}</span>
                    from the store. The history is kept.
                </p>
            </div>
        </div>

        <form
            method="POST"
            action="{{ $reopen === 'end' && $reopenAssignment ? route('stores.staff.end', [$store, $reopenAssignment]) : '' }}"
            class="space-y-4 px-5 py-5 sm:px-6"
        >
            @csrf
            <input type="hidden" name="_staff_modal" value="end">
            <input type="hidden" name="_staff_assignment" value="{{ $reopen === 'end' ? old('_staff_assignment') : '' }}">

            @if ($reopen === 'end' && $errors->any())
                <div class="rounded-lg border border-red-200 bg-red-50 px-3 py-2.5 text-xs text-red-800 sm:text-sm">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <div>
                <label for="store-end-reason" class="block text-sm font-semibold text-slate-800">Reason</label>
                <textarea
                    id="store-end-reason"
                    name="reason"
                    rows="3"
                    maxlength="500"
                    required
                    class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm focus:border-rose-500 focus:outline-none focus:ring-1 focus:ring-rose-500"
                >{{ old('reason') }}</textarea>
                <p class="mt-1.5 text-xs text-slate-500">At least 10 characters.</p>
            </div>

            <div class="flex flex-col-reverse gap-2 border-t border-slate-100 pt-4 sm:flex-row sm:items-center sm:justify-end sm:gap-3">
                <button type="button" class="oy-btn oy-btn-secondary w-full justify-center sm:w-auto" data-store-modal-close>Cancel</button>
                <button type="submit" class="oy-btn oy-btn-primary w-full justify-center sm:w-auto" data-store-end-submit disabled>End assignment</button>
            </div>
        </form>
    </div>
</div>