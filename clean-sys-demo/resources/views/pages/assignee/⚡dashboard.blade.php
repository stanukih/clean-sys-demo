<?php

use App\Models\Task;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Suorittajan ohjauspaneeli')] class extends Component
{
    use WithPagination;

    public string $statusFilter = 'open';

    public ?string $selectedTaskId = null;

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function tasks(): LengthAwarePaginator
    {
        return Task::query()
            ->with(['order.user', 'order.status'])
            ->where('assignee_id', Auth::id())
            ->when(
                $this->statusFilter === 'open',
                fn (Builder $query): Builder => $query->where('is_completed', false)
            )
            ->when(
                $this->statusFilter === 'completed',
                fn (Builder $query): Builder => $query->where('is_completed', true)
            )
            ->latest()
            ->paginate(1000);
    }

    #[Computed]
    public function selectedTask(): ?Task
    {
        if (! $this->selectedTaskId) {
            return null;
        }

        return Task::query()
            ->with(['order.user', 'order.status'])
            ->where('assignee_id', Auth::id())
            ->find($this->selectedTaskId);
    }

    public function selectTask(string $taskId): void
    {
        $exists = Task::query()
            ->where('assignee_id', Auth::id())
            ->whereKey($taskId)
            ->exists();

        if (! $exists) {
            return;
        }

        $this->selectedTaskId = $taskId;
        unset($this->selectedTask);
    }

    public function closeTaskPanel(): void
    {
        $this->selectedTaskId = null;
        unset($this->selectedTask);
    }

    public function toggleCompleted(string $taskId): void
    {
        $task = Task::query()
            ->where('assignee_id', Auth::id())
            ->find($taskId);

        if (! $task) {
            return;
        }

        $task->update([
            'is_completed' => ! $task->is_completed,
        ]);

        unset($this->tasks, $this->selectedTask);

        if (! $this->selectedTask) {
            $this->closeTaskPanel();
        }
    }
};
?>

<div class="space-y-6 p-6">
    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-zinc-200 pb-4 dark:border-zinc-700">
        <div>
            <flux:heading size="xl">Omat työtehtävät</flux:heading>
            <flux:text>Katsele sinulle osoitettuja siivoustehtäviä ja merkitse ne valmiiksi.</flux:text>
        </div>

        <div class="w-56">
            <flux:select wire:model.live="statusFilter">
                <flux:select.option value="open">Avoimet tehtävät</flux:select.option>
                <flux:select.option value="completed">Valmiit tehtävät</flux:select.option>
                <flux:select.option value="all">Kaikki tehtävät</flux:select.option>
            </flux:select>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        <div class="space-y-4 {{ $this->selectedTask ? 'lg:col-span-7' : 'lg:col-span-12' }}">
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>Tilaus</flux:table.column>
                    <flux:table.column>Tehtävä</flux:table.column>
                    <flux:table.column>Asiakas</flux:table.column>
                    <flux:table.column>Tila</flux:table.column>
                    <flux:table.column>Luotu</flux:table.column>
                    <flux:table.column>Toiminnot</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @forelse ($this->tasks as $task)
                        <flux:table.row
                            :key="$task->id"
                            class="transition hover:bg-zinc-50 dark:hover:bg-zinc-800/50 {{ $selectedTaskId === $task->id ? 'bg-zinc-100 dark:bg-zinc-800' : '' }}"
                        >
                            <flux:table.cell
                                wire:click="selectTask('{{ $task->id }}')"
                                class="cursor-pointer font-medium"
                            >
                                {{ $task->order?->title ?? '—' }}
                            </flux:table.cell>

                            <flux:table.cell
                                wire:click="selectTask('{{ $task->id }}')"
                                class="max-w-xs cursor-pointer truncate"
                            >
                                {{ $task->description }}
                            </flux:table.cell>

                            <flux:table.cell
                                wire:click="selectTask('{{ $task->id }}')"
                                class="cursor-pointer"
                            >
                                {{ $task->order?->user?->name ?? '—' }}
                            </flux:table.cell>

                            <flux:table.cell
                                wire:click="selectTask('{{ $task->id }}')"
                                class="cursor-pointer"
                            >
                                <flux:badge size="sm" :color="$task->is_completed ? 'emerald' : 'zinc'">
                                    {{ $task->is_completed ? 'Valmis' : 'Avoin' }}
                                </flux:badge>
                            </flux:table.cell>

                            <flux:table.cell
                                wire:click="selectTask('{{ $task->id }}')"
                                class="cursor-pointer"
                            >
                                {{ $task->created_at?->format('d.m.Y') }}
                            </flux:table.cell>

                            <flux:table.cell>
                                @if (! $task->is_completed)
                                    <flux:button
                                        size="xs"
                                        variant="primary"
                                        wire:click.stop="toggleCompleted('{{ $task->id }}')"
                                    >
                                        Merkitse valmiiksi
                                    </flux:button>
                                @else
                                    <flux:button
                                        size="xs"
                                        variant="ghost"
                                        wire:click.stop="toggleCompleted('{{ $task->id }}')"
                                    >
                                        Palauta avoimeksi
                                    </flux:button>
                                @endif
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="6" class="py-8 text-center text-zinc-500">
                                Ei näytettäviä työtehtäviä.
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>

            @if ($this->tasks->hasPages())
                <flux:pagination :paginator="$this->tasks" />
            @endif
        </div>

        @if ($this->selectedTask)
            <div class="lg:col-span-5">
                <div class="space-y-4 rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <flux:heading size="lg">{{ $this->selectedTask->order?->title ?? 'Työtehtävä' }}</flux:heading>
                            <flux:text class="text-xs">
                                Asiakas: {{ $this->selectedTask->order?->user?->name ?? '—' }} · {{ $this->selectedTask->created_at?->format('d.m.Y H:i') }}
                            </flux:text>
                        </div>

                        <flux:button size="xs" variant="ghost" wire:click="closeTaskPanel">
                            Sulje
                        </flux:button>
                    </div>

                    <div class="flex items-center gap-2">
                        <flux:badge :color="$this->selectedTask->is_completed ? 'emerald' : 'zinc'">
                            {{ $this->selectedTask->is_completed ? 'Valmis' : 'Avoin' }}
                        </flux:badge>

                        @if ($this->selectedTask->order?->status)
                            <flux:badge color="zinc">
                                Tilaus: {{ $this->selectedTask->order->status->name }}
                            </flux:badge>
                        @endif
                    </div>

                    <div class="space-y-1 rounded-lg bg-zinc-50 p-3 dark:bg-zinc-800/60">
                        <flux:text class="text-xs font-medium uppercase tracking-wide text-zinc-500">
                            Työtehtävän ohjeet
                        </flux:text>
                        <p class="whitespace-pre-line text-sm text-zinc-800 dark:text-zinc-200">
                            {{ $this->selectedTask->description }}
                        </p>
                    </div>

                    @if ($this->selectedTask->order?->customer_description)
                        <div class="space-y-1">
                            <flux:text class="text-xs font-medium uppercase tracking-wide text-zinc-500">
                                Asiakkaan kuvaus tilauksesta
                            </flux:text>
                            <p class="whitespace-pre-line text-sm text-zinc-700 dark:text-zinc-300">
                                {{ $this->selectedTask->order->customer_description }}
                            </p>
                        </div>
                    @endif

                    @if ($this->selectedTask->order?->manager_description)
                        <div class="space-y-1">
                            <flux:text class="text-xs font-medium uppercase tracking-wide text-zinc-500">
                                Esimiehen lisätiedot
                            </flux:text>
                            <p class="whitespace-pre-line text-sm text-zinc-700 dark:text-zinc-300">
                                {{ $this->selectedTask->order->manager_description }}
                            </p>
                        </div>
                    @endif

                    <div class="flex justify-end border-t border-zinc-200 pt-3 dark:border-zinc-700">
                        <flux:button
                            :variant="$this->selectedTask->is_completed ? 'ghost' : 'primary'"
                            wire:click="toggleCompleted('{{ $this->selectedTask->id }}')"
                        >
                            {{ $this->selectedTask->is_completed ? 'Palauta avoimeksi' : 'Merkitse valmiiksi' }}
                        </flux:button>
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>