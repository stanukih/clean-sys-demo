<?php

use App\Models\Order;
use App\Models\OrderStatus;
use App\Models\Task;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Esimiehen ohjauspaneeli')] class extends Component
{
    use WithPagination;

    public string $statusFilter = '';

    public string $customerFilter = '';

    public string $dateFrom = '';

    public string $dateTo = '';

    public ?string $selectedOrderId = null;

    #[Validate('nullable|numeric|min:0|max:999999.99')]
    public string $price = '';

    #[Validate('nullable|string|max:5000')]
    public string $managerDescription = '';

    #[Validate('required|uuid|exists:order_statuses,id')]
    public string $statusId = '';

    public string $assigneeId = '';

    public string $taskDescription = '';

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedCustomerFilter(): void
    {
        $this->resetPage();
    }

    public function updatedDateFrom(): void
    {
        $this->resetPage();
    }

    public function updatedDateTo(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['statusFilter', 'customerFilter', 'dateFrom', 'dateTo']);
        $this->resetPage();
    }

    #[Computed]
    public function statuses(): Collection
    {
        return OrderStatus::query()
            ->where('name', '!=', 'cancelled')
            ->orderBy('name')
            ->get();
    }

    #[Computed]
    public function availableStatusesForSelectedOrder(): Collection
    {
        $currentStatusName = $this->selectedOrder?->status?->name;

        return $this->statuses->reject(function (OrderStatus $status) use ($currentStatusName): bool {
            return $status->name === 'completed' && $currentStatusName !== 'accepted';
        })->values();
    }

    #[Computed]
    public function customers(): Collection
    {
        return User::query()
            ->whereHas('orders', function (Builder $query): void {
                $query->whereHas('status', fn (Builder $q) => $q->where('name', '!=', 'cancelled'));
            })
            ->orderBy('name')
            ->get();
    }

    #[Computed]
    public function assignees(): Collection
    {
        return User::query()
            ->whereHas('role', fn (Builder $query): Builder => $query->where('type', 'assignee'))
            ->orderBy('name')
            ->get();
    }

    #[Computed]
    public function orders(): LengthAwarePaginator
    {
        return Order::query()
            ->with(['user', 'status'])
            ->whereHas('status', fn (Builder $query): Builder => $query->where('name', '!=', 'cancelled'))
            ->when(
                $this->statusFilter !== '',
                fn (Builder $query): Builder => $query->where('status_id', $this->statusFilter)
            )
            ->when(
                $this->customerFilter !== '',
                fn (Builder $query): Builder => $query->where('user_id', $this->customerFilter)
            )
            ->when(
                $this->dateFrom !== '',
                fn (Builder $query): Builder => $query->whereDate('created_at', '>=', $this->dateFrom)
            )
            ->when(
                $this->dateTo !== '',
                fn (Builder $query): Builder => $query->whereDate('created_at', '<=', $this->dateTo)
            )
            ->latest()
            ->paginate(1000);
    }

    #[Computed]
    public function selectedOrder(): ?Order
    {
        if (! $this->selectedOrderId) {
            return null;
        }

        return Order::query()
            ->with(['user', 'status'])
            ->whereHas('status', fn (Builder $query): Builder => $query->where('name', '!=', 'cancelled'))
            ->find($this->selectedOrderId);
    }

    #[Computed]
    public function selectedOrderTasks(): Collection
    {
        if (! $this->selectedOrder) {
            return new Collection();
        }

        return Task::query()
            ->with('assignee')
            ->where('order_id', $this->selectedOrder->id)
            ->latest()
            ->get();
    }

    public function selectOrder(string $orderId): void
    {
        $order = Order::query()
            ->whereHas('status', fn (Builder $query): Builder => $query->where('name', '!=', 'cancelled'))
            ->find($orderId);

        if (! $order) {
            return;
        }

        $this->selectedOrderId = $order->id;
        $this->price = $order->price !== null ? (string) $order->price : '';
        $this->managerDescription = (string) ($order->manager_description ?? '');
        $this->statusId = (string) $order->status_id;
        $this->reset(['assigneeId', 'taskDescription']);
        $this->resetValidation();

        unset($this->selectedOrder, $this->availableStatusesForSelectedOrder, $this->selectedOrderTasks);
    }

    public function closeOrderPanel(): void
    {
        $this->selectedOrderId = null;
        $this->reset(['price', 'managerDescription', 'statusId', 'assigneeId', 'taskDescription']);
        $this->resetValidation();
        unset($this->selectedOrder, $this->availableStatusesForSelectedOrder, $this->selectedOrderTasks);
    }

    public function saveProposal(): void
    {
        if (! $this->selectedOrderId) {
            return;
        }

        $this->validate();

        $order = Order::query()
            ->with('status')
            ->whereHas('status', fn (Builder $query): Builder => $query->where('name', '!=', 'cancelled'))
            ->find($this->selectedOrderId);

        if (! $order) {
            return;
        }

        $targetStatus = OrderStatus::query()->find($this->statusId);

        if (! $targetStatus || $targetStatus->name === 'cancelled') {
            return;
        }

        if ($targetStatus->name === 'completed' && $order->status?->name !== 'accepted') {
            $this->addError('statusId', 'Tila "completed" voidaan asettaa vain hyväksytylle (accepted) tilaukselle.');

            return;
        }

        $order->update([
            'price' => $this->price !== '' ? (float) $this->price : null,
            'manager_description' => $this->managerDescription !== '' ? $this->managerDescription : null,
            'status_id' => $targetStatus->id,
        ]);

        unset($this->orders, $this->selectedOrder, $this->availableStatusesForSelectedOrder, $this->selectedOrderTasks);

        if (! $this->selectedOrder) {
            $this->closeOrderPanel();
        }

        session()->flash('status', 'Tila tallennettu.');
    }

    public function createTask(): void
    {
        $order = $this->selectedOrder;

        if (! $order || $order->status?->name !== 'accepted') {
            $this->addError('taskDescription', 'Työtehtäviä voi luoda vain tilauksille, joiden tila on "accepted".');

            return;
        }

        $validated = $this->validate([
            'assigneeId' => ['required', 'uuid', 'exists:users,id'],
            'taskDescription' => ['required', 'string', 'min:3', 'max:3000'],
        ]);

        $isAssignee = User::query()
            ->whereKey($validated['assigneeId'])
            ->whereHas('role', fn (Builder $query): Builder => $query->where('type', 'assignee'))
            ->exists();

        if (! $isAssignee) {
            $this->addError('assigneeId', 'Valitulla käyttäjällä ei ole suorittajan (assignee) roolia.');

            return;
        }

        Task::create([
            'order_id' => $order->id,
            'assignee_id' => $validated['assigneeId'],
            'description' => $validated['taskDescription'],
            'is_completed' => false,
        ]);

        $this->reset(['assigneeId', 'taskDescription']);
        unset($this->selectedOrderTasks);

        session()->flash('status', 'Työtehtävä luotu suorittajalle.');
    }
};
?>

<div class="space-y-6 p-6">
    <div class="flex items-center justify-between gap-4 border-b border-zinc-200 pb-4 dark:border-zinc-700">
        <div>
            <flux:heading size="xl">Esimiehen tilaukset</flux:heading>
            <flux:text>Suodata tilauksia, muokkaa hintaa, kommenttia, tilaa ja työtehtäviä.</flux:text>
        </div>

        <flux:button variant="ghost" wire:click="resetFilters">
            Tyhjennä suodattimet
        </flux:button>
    </div>

    @if (session('status'))
        <div class="rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-2.5 text-sm text-emerald-800 dark:border-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-200">
            {{ session('status') }}
        </div>
    @endif

    <div class="grid grid-cols-1 gap-4 rounded-xl border border-zinc-200 bg-white p-4 sm:grid-cols-2 lg:grid-cols-4 dark:border-zinc-700 dark:bg-zinc-900">
        <flux:field>
            <flux:label>Tila</flux:label>
            <flux:select wire:model.live="statusFilter">
                <flux:select.option value="">Kaikki (paitsi peruutettu)</flux:select.option>
                @foreach ($this->statuses as $status)
                    <flux:select.option :value="$status->id">{{ $status->name }}</flux:select.option>
                @endforeach
            </flux:select>
        </flux:field>

        <flux:field>
            <flux:label>Asiakas</flux:label>
            <flux:select wire:model.live="customerFilter">
                <flux:select.option value="">Kaikki asiakkaat</flux:select.option>
                @foreach ($this->customers as $customer)
                    <flux:select.option :value="$customer->id">{{ $customer->name }}</flux:select.option>
                @endforeach
            </flux:select>
        </flux:field>

        <flux:field>
            <flux:label>Luotu alkaen</flux:label>
            <flux:input type="date" wire:model.live="dateFrom" />
        </flux:field>

        <flux:field>
            <flux:label>Luotu päättyen</flux:label>
            <flux:input type="date" wire:model.live="dateTo" />
        </flux:field>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        <div class="space-y-4 {{ $this->selectedOrder ? 'lg:col-span-7' : 'lg:col-span-12' }}">
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>Otsikko</flux:table.column>
                    <flux:table.column>Asiakas</flux:table.column>
                    <flux:table.column>Tila</flux:table.column>
                    <flux:table.column>Hinta</flux:table.column>
                    <flux:table.column>Luotu</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @forelse ($this->orders as $order)
                        <flux:table.row
                            :key="$order->id"
                            wire:click="selectOrder('{{ $order->id }}')"
                            class="cursor-pointer transition hover:bg-zinc-50 dark:hover:bg-zinc-800/50 {{ $selectedOrderId === $order->id ? 'bg-zinc-100 dark:bg-zinc-800' : '' }}"
                        >
                            <flux:table.cell class="font-medium">
                                {{ $order->title }}
                            </flux:table.cell>

                            <flux:table.cell>
                                {{ $order->user?->name ?? '—' }}
                            </flux:table.cell>

                            <flux:table.cell>
                                <flux:badge size="sm" color="zinc">
                                    {{ $order->status?->name ?? '—' }}
                                </flux:badge>
                            </flux:table.cell>

                            <flux:table.cell>
                                {{ $order->price !== null ? number_format((float) $order->price, 2, ',', ' ') . ' €' : '—' }}
                            </flux:table.cell>

                            <flux:table.cell>
                                {{ $order->created_at?->format('d.m.Y') }}
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="5" class="py-8 text-center text-zinc-500">
                                Hakuehtoja vastaavia tilauksia ei löytynyt.
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>

            @if ($this->orders->hasPages())
                <flux:pagination :paginator="$this->orders" />
            @endif
        </div>

        @if ($this->selectedOrder)
            <div class="space-y-6 lg:col-span-5">
                <div class="space-y-4 rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <flux:heading size="lg">{{ $this->selectedOrder->title }}</flux:heading>
                            <flux:text class="text-xs">
                                Asiakas: {{ $this->selectedOrder->user?->name ?? '—' }} · {{ $this->selectedOrder->created_at?->format('d.m.Y H:i') }}
                            </flux:text>
                        </div>

                        <flux:button size="xs" variant="ghost" wire:click="closeOrderPanel">
                            Sulje
                        </flux:button>
                    </div>

                    <div class="space-y-1 rounded-lg bg-zinc-50 p-3 dark:bg-zinc-800/60">
                        <flux:text class="text-xs font-medium uppercase tracking-wide text-zinc-500">
                            Asiakkaan kuvaus
                        </flux:text>
                        <p class="whitespace-pre-line text-sm text-zinc-800 dark:text-zinc-200">
                            {{ $this->selectedOrder->customer_description }}
                        </p>
                    </div>

                    <form wire:submit="saveProposal" class="space-y-4">
                        <flux:field>
                            <flux:label>Tila</flux:label>
                            <flux:select wire:model="statusId">
                                @foreach ($this->availableStatusesForSelectedOrder as $status)
                                    <flux:select.option :value="$status->id">{{ $status->name }}</flux:select.option>
                                @endforeach
                            </flux:select>
                            <flux:error name="statusId" />
                        </flux:field>

                        <flux:field>
                            <flux:label>Hinta (€)</flux:label>
                            <flux:input type="number" step="0.01" min="0" wire:model="price" placeholder="149.00" />
                            <flux:error name="price" />
                        </flux:field>

                        <flux:field>
                            <flux:label>Esimiehen kommentti / tarjous</flux:label>
                            <flux:textarea
                                wire:model="managerDescription"
                                rows="4"
                                placeholder="Kirjoita tarjouksen ehdot, aikataulu tai lisätiedot..."
                            />
                            <flux:error name="managerDescription" />
                        </flux:field>

                        <div class="flex items-center justify-end gap-2">
                            <flux:button type="button" variant="ghost" wire:click="closeOrderPanel">
                                Peruuta
                            </flux:button>

                            <flux:button type="submit" variant="primary">
                                Tallenna
                            </flux:button>
                        </div>
                    </form>
                </div>

                @if ($this->selectedOrder->status?->name === 'accepted')
                    <div class="space-y-4 rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
                        <flux:heading size="lg">Työtehtävät suorittajille</flux:heading>

                        <form wire:submit="createTask" class="space-y-4">
                            <flux:field>
                                <flux:label>Suorittaja</flux:label>
                                <flux:select wire:model="assigneeId">
                                    <flux:select.option value="">Valitse suorittaja</flux:select.option>
                                    @foreach ($this->assignees as $assignee)
                                        <flux:select.option :value="$assignee->id">{{ $assignee->name }}</flux:select.option>
                                    @endforeach
                                </flux:select>
                                <flux:error name="assigneeId" />
                            </flux:field>

                            <flux:field>
                                <flux:label>Tehtävän kuvaus</flux:label>
                                <flux:textarea
                                    wire:model="taskDescription"
                                    rows="3"
                                    placeholder="Kuvaa siivoustehtävä ja aikataulu suorittajalle..."
                                />
                                <flux:error name="taskDescription" />
                            </flux:field>

                            <div class="flex justify-end">
                                <flux:button type="submit" variant="primary">
                                    Luo työtehtävä
                                </flux:button>
                            </div>
                        </form>

                        @if ($this->selectedOrderTasks->isNotEmpty())
                            <div class="space-y-2 border-t border-zinc-200 pt-4 dark:border-zinc-700">
                                <flux:text class="text-xs font-medium uppercase tracking-wide text-zinc-500">
                                    Luodut tehtävät
                                </flux:text>

                                @foreach ($this->selectedOrderTasks as $task)
                                    <div
                                        wire:key="order-task-{{ $task->id }}"
                                        class="rounded-lg border border-zinc-200 p-3 text-sm dark:border-zinc-700"
                                    >
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="font-medium">{{ $task->assignee?->name ?? '—' }}</span>
                                            <flux:badge size="sm" :color="$task->is_completed ? 'emerald' : 'zinc'">
                                                {{ $task->is_completed ? 'Valmis' : 'Avoin' }}
                                            </flux:badge>
                                        </div>
                                        <p class="mt-1 whitespace-pre-line text-zinc-700 dark:text-zinc-300">
                                            {{ $task->description }}
                                        </p>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endif
            </div>
        @endif
    </div>
</div>