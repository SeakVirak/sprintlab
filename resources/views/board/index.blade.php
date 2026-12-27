@extends('layouts.app')

@section('title', "{{ $project->key }} — Board — SprintLab")

@section('content')
    <div class="page-header mb-5 flex flex-wrap items-start justify-between gap-4">
        <div>
            <span class="badge badge-slate mono inline-block rounded-full bg-slate-200 px-2.5 py-0.5 font-mono text-xs font-semibold text-slate-700">
                {{ $project->key }}
            </span>
            <h1 class="page-title text-2xl font-bold text-slate-900">Board</h1>
        </div>
        <div class="actions flex flex-wrap items-center gap-2">
            <a href="{{ route('projects.backlog', $project) }}" class="btn btn-outline inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                Back to backlog
            </a>
        </div>
    </div>

    @include('projects._nav', ['project' => $project])

    @if (session('status'))
        <div class="alert-success mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800" role="status">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="alert-error mb-4 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800" role="alert">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <div class="card rounded-xl border border-slate-200 bg-white p-5 shadow-sm mb-6">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
            <div>
                <h2 class="mb-1 text-base font-bold text-slate-900">Kanban board</h2>
                <p class="muted text-sm text-slate-500">Drag cards between columns, or use the status dropdown on each card.</p>
            </div>
        </div>

        <div class="board flex flex-wrap gap-3 overflow-x-auto pb-4" id="board">
            @foreach ($columns as $status => $items)
                @php
                    $wipLimit = $wipLimits[$status] ?? null;
                    $overLimit = $wipLimit !== null && $items->count() > $wipLimit;
                    $labels = [
                        'todo' => 'To do',
                        'in_progress' => 'In progress',
                        'review' => 'Review',
                        'done' => 'Done',
                    ];
                @endphp
                <div class="board-column flex flex-col gap-2 min-w-[240px] rounded-lg border p-2 {{ $overLimit ? 'border-amber-400 bg-amber-50' : 'border-slate-200 bg-white' }} shadow-sm"
                     data-column="{{ $status }}"
                     data-wip-limit="{{ $wipLimit ?? '' }}">
                    <div class="board-column-header flex items-center gap-2 mb-2 px-1">
                        <span class="font-semibold text-sm text-slate-700">{{ $labels[$status] }}</span>
                        <span class="ml-auto flex items-center gap-1 text-xs">
                            <span class="font-medium text-slate-600">{{ $items->count() }}</span>
                            @if ($wipLimit !== null)
                                <span class="px-1.5 py-0.5 rounded text-xs font-bold {{ $overLimit ? 'bg-red-100 text-red-800 border border-red-200' : 'bg-slate-100 text-slate-600 border border-slate-200' }}">{{ $wipLimit }}</span>
                            @endif
                        </span>
                    </div>

                    <div class="board-items flex flex-col gap-2 min-h-[200px]"
                         id="column-{{ $status }}"
                         data-column="{{ $status }}"
                         ondrop="drop(event)"
                         ondragover="allowDrop(event)"
                         ondragenter="dragEnter(event)"
                         ondragleave="dragLeave(event)">
                        @if ($items->isEmpty())
                            <div class="board-empty py-4 text-center text-sm text-slate-400">Empty</div>
                        @endif

                        @foreach ($items as $item)
                            @php
                                $age = $item->ageInWorkingDays();
                                $isBlocked = $item->isBlocked();
                            @endphp
                            <div id="item-{{ $item->id }}"
                                 class="board-card rounded-lg border p-3 shadow-sm cursor-grab active:cursor-grabbing {{ $isBlocked ? 'border-red-300 bg-red-50' : 'border-slate-300 bg-white' }}"
                                 draggable="true"
                                 ondragstart="dragStart(event)"
                                 ondragend="dragEnd(event)"
                                 data-item-id="{{ $item->id }}"
                                 data-item-status="{{ $item->status->value }}"
                                 data-item-project="{{ $project->id }}">
                                <div class="flex items-start justify-between mb-1">
                                    <span class="font-mono text-xs font-bold text-slate-500">{{ $item->key }}</span>
                                    @if ($isBlocked)
                                        <span class="badge inline-block rounded-full bg-red-100 px-2 py-0.5 text-xs font-semibold text-red-800" title="{{ $item->blocked_reason }} — blocked by {{ $item->blockedBy->name ?? 'unknown' }} for {{ $item->daysBlocked() }} day{{ $item->daysBlocked() !== 1 ? 's' : '' }}">
                                            Blocked
                                        </span>
                                    @endif
                                </div>

                                <div class="mb-1.5 text-sm font-medium text-slate-900 truncate max-w-[200px]">{{ $item->title }}</div>

                                <div class="flex items-center gap-1.5 mb-1.5 text-xs">
                                    @if ($item->assignee)
                                        <span class="badge inline-block rounded-full bg-indigo-100 px-2 py-0.5 text-xs font-semibold text-indigo-800">
                                            {{ $item->assignee->name }}
                                        </span>
                                    @endif
                                    <span class="badge inline-block rounded-full
                                        {{ $item->priority === App\Enums\ItemPriority::Critical ? 'bg-red-100 text-red-800' : '' }}
                                        {{ $item->priority === App\Enums\ItemPriority::High ? 'bg-orange-100 text-orange-800' : '' }}
                                        {{ $item->priority === App\Enums\ItemPriority::Medium ? 'bg-amber-100 text-amber-800' : '' }}
                                        {{ $item->priority === App\Enums\ItemPriority::Low ? 'bg-green-100 text-green-800' : '' }}
                                        px-2 py-0.5 text-xs font-semibold">
                                        {{ $item->priority->label() }}
                                    </span>
                                    <span class="text-slate-400">·</span>
                                    <span class="text-slate-500">Age: {{ $age }} working day{{ $age !== 1 ? 's' : '' }}</span>
                                </div>

                                <form method="POST" action="{{ route('projects.backlog.move', [$project, $item]) }}" class="status-form" data-item-id="{{ $item->id }}">
                                    @csrf
                                    @method('PATCH')
                                    <select name="status" class="status-dropdown w-full rounded-lg border border-slate-300 bg-white px-2 py-1 text-xs focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500" data-item-id="{{ $item->id }}">
                                        @foreach (App\Enums\ItemStatus::cases() as $option)
                                            <option value="{{ $option->value }}" @selected($item->status === $option)>{{ $option->label() }}</option>
                                        @endforeach
                                    </select>
                                </form>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Block form modal -->
    <div id="block-modal" class="fixed inset-0 z-50 hidden" aria-hidden="true">
        <div class="fixed inset-0 bg-black bg-opacity-50 transition-opacity" onclick="closeBlockModal()"></div>
        <div class="fixed inset-0 z-10 overflow-y-auto">
            <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
                <div class="relative transform overflow-hidden rounded-lg bg-white px-4 pb-4 pt-5 text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-md">
                    <h3 class="mb-3 text-lg font-bold text-slate-900">Block card</h3>
                    <form id="block-form" method="POST" class="space-y-3">
                        @csrf
                        @method('PATCH')

                        <div class="field">
                            <label for="block-reason" class="mb-1.5 block text-sm font-medium text-slate-700">Reason</label>
                            <textarea id="block-reason" name="reason" rows="2" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500"></textarea>
                        </div>

                        <div class="field">
                            <label for="block-owner" class="mb-1.5 block text-sm font-medium text-slate-700">Blocked by (owner)</label>
                            <select id="block-owner" name="owner_id" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                @foreach ($project->members as $member)
                                    <option value="{{ $member->id }}">{{ $member->name }} ({{ $member->role->label() }})</option>
                                @endforeach
                            </select>
                        </div>
                    </form>
                    <div class="mt-4 sm:flex sm:flex-row-reverse">
                        <button type="button" onclick="closeBlockModal()" class="btn btn-outline inline-flex w-full justify-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 sm:ml-3 sm:w-auto">
                            Cancel
                        </button>
                        <button type="button" onclick="confirmBlock()" class="btn w-full justify-center rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700 sm:ml-3 sm:w-auto">
                            Block
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function allowDrop(ev) {
            ev.preventDefault();
            var col = ev.currentTarget.closest('[data-column]');
            if (col) col.classList.add('border-indigo-500', 'bg-indigo-50');
        }

        function dragEnter(ev) {
            ev.preventDefault();
            var col = ev.currentTarget.closest('[data-column]');
            if (col) col.classList.add('border-indigo-500', 'bg-indigo-50');
        }

        function dragLeave(ev) {
            var col = ev.currentTarget.closest('[data-column]');
            if (col) col.classList.remove('border-indigo-500', 'bg-indigo-50');
        }

        function dragEnd(ev) {
            document.querySelectorAll('[data-column]').forEach(function (col) {
                col.classList.remove('border-indigo-500', 'bg-indigo-50');
            });
        }

        function dragStart(ev) {
            ev.dataTransfer.setData('item', ev.target.dataset.itemId);
            ev.dataTransfer.setData('status', ev.target.dataset.itemStatus);
            ev.target.classList.add('opacity-50');
            ev.dataTransfer.effectAllowed = 'move';
        }

        function drop(ev) {
            ev.preventDefault();
            var col = ev.currentTarget.closest('[data-column]');
            if (! col) return;

            var itemId = ev.dataTransfer.getData('item');
            var oldStatus = ev.dataTransfer.getData('status');
            var newStatus = col.dataset.column;

            col.classList.remove('border-indigo-500', 'bg-indigo-50');

            if (oldStatus === newStatus) {
                document.getElementById('item-' + itemId).classList.remove('opacity-50');
                return;
            }

            var form = document.createElement('form');
            form.method = 'POST';
            form.action = '{{ route('projects.backlog.move', ['__project__', '__item__']) }}'
                .replace('__project__', '{{ $project->id }}')
                .replace('__item__', itemId);

            var csrf = document.createElement('input');
            csrf.type = 'hidden';
            csrf.name = '_token';
            csrf.value = '{{ csrf_token() }}';
            form.appendChild(csrf);

            var method = document.createElement('input');
            method.type = 'hidden';
            method.name = '_method';
            method.value = 'PATCH';
            form.appendChild(method);

            var status = document.createElement('input');
            status.type = 'hidden';
            status.name = 'status';
            status.value = newStatus;
            form.appendChild(status);

            document.body.appendChild(form);
            form.submit();
        }

        document.querySelectorAll('.status-dropdown').forEach(function (select) {
            select.addEventListener('change', function () {
                var itemId = this.dataset.itemId;
                var newStatus = this.value;
                var card = document.getElementById('item-' + itemId);
                var oldStatus = card ? card.dataset.itemStatus : null;

                if (oldStatus === newStatus) return;

                var form = this.closest('form');
                var formData = new FormData(form);

                fetch(form.action, {
                    method: 'PATCH',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: formData,
                }).then(function (response) {
                    if (response.ok) {
                        card.dataset.itemStatus = newStatus;
                    } else {
                        this.value = oldStatus;
                        alert('Move not allowed.');
                    }
                }.bind(this));
            });
        });

        var blockedItemId = null;

        function openBlockModal(itemId) {
            blockedItemId = itemId;
            document.getElementById('block-modal').classList.remove('hidden');
            document.getElementById('block-modal').setAttribute('aria-hidden', 'false');
            document.getElementById('block-reason-input').value = '';
            document.getElementById('block-owner-input').value = '';
        }

        function closeBlockModal() {
            blockedItemId = null;
            document.getElementById('block-modal').classList.add('hidden');
            document.getElementById('block-modal').setAttribute('aria-hidden', 'true');
        }

        function confirmBlock() {
            if (! blockedItemId) return;
            var reasonInput = document.getElementById('block-reason-input');
            var ownerInput = document.getElementById('block-owner-input');

            if (! reasonInput.value || ! ownerInput.value) {
                alert('Please enter a reason and select an owner.');
                return;
            }

            var form = document.getElementById('block-form');
            form.action = '{{ route('projects.backlog.block', ['__project__', '__item__']) }}'
                .replace('__project__', '{{ $project->id }}')
                .replace('__item__', blockedItemId);
            form.submit();
        }

        document.querySelectorAll('[data-item-id]').forEach(function (card) {
            card.addEventListener('contextmenu', function (ev) {
                ev.preventDefault();
                openBlockModal(ev.currentTarget.dataset.itemId);
            });
        });
    </script>
@endsection
