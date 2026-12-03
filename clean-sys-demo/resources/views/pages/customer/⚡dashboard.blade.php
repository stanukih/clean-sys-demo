<?php

use App\Models\Order;
use App\Models\OrderStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Asiakkaan ohjauspaneeli')] class extends Component
{
    use WithPagination;

    public ?string $selectedOrderId = null;

    public bool $isCreating = false;

    #[Computed]
    public function orders(): LengthAwarePaginator
    {
        return Order::query()
            ->with('status')
            ->where('user_id', Auth::id())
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
            ->with('status')
            ->where('user_id', Auth::id())
            ->find($this->selectedOrderId);
    }

    public function openCreateForm(): void
    {
        $this->selectedOrderId = null;
        $this->isCreating = true;
    }

    public function selectOrder(string $orderId): void
    {
        $exists = Order::query()
            ->where('user_id', Auth::id())
            ->whereKey($orderId)
            ->exists();

        if (! $exists) {
            return;
        }

        $this->isCreating = false;
        $this->selectedOrderId = $orderId;
    }

    #[On('close-customer-panel')]
    public function closePanel(): void
    {
        $this->isCreating = false;
        $this->selectedOrderId = null;
    }

    #[On('order-created')]
    public function handleOrderCreated(string $orderId): void
    {
        $this->resetPage();
        unset($this->orders);

        $this->isCreating = false;
        $this->selectedOrderId = $orderId;
        unset($this->selectedOrder);
    }

    public function cancelOrder(string $orderId): void
    {
        $order = Order::query()
            ->with('status')
            ->where('user_id', Auth::id())
            ->find($orderId);

        if (! $order) {
            return;
        }

        $currentStatus = $order->status?->name;

        if (in_array($currentStatus, ['accepted', 'cancelled'], true)) {
            return;
        }

        $cancelledStatusId = OrderStatus::query()
            ->where('name', 'cancelled')
            ->value('id');

        if (! $cancelledStatusId) {
            return;
        }

        $order->update(['status_id' => $cancelledStatusId]);

        unset($this->orders, $this->selectedOrder);
    }

    public function acceptOrder(string $orderId): void
    {
        $order = Order::query()
            ->with('status')
            ->where('user_id', Auth::id())
            ->find($orderId);

        if (! $order) {
            return;
        }

        $currentStatus = $order->status?->name;

        if ($currentStatus !== 'proposed') {
            return;
        }

        $acceptedStatusId = OrderStatus::query()
            ->where('name', 'accepted')
            ->value('id');

        if (! $acceptedStatusId) {
            return;
        }

        $order->update(['status_id' => $acceptedStatusId]);

        unset($this->orders, $this->selectedOrder);
    }
};
?>

<div class="space-y-6 p-6">
    <div class="flex items-center justify-between gap-4 border-b border-zinc-200 pb-4 dark:border-zinc-700">
        <div>
            <flux:heading size="xl">Omat tilaukset</flux:heading>
            <flux:text>Katsele siivoustilausten tilaa tai luo uusi tilaus.</flux:text>
        </div>

        <flux:button variant="primary" wire:click="openCreateForm">
            Luo tilaus
        </flux:button>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        <div class="space-y-4 {{ ($isCreating || $this->selectedOrder) ? 'lg:col-span-7' : 'lg:col-span-12' }}">
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>Otsikko</flux:table.column>
                    <flux:table.column>Tila</flux:table.column>
                    <flux:table.column>Hinta</flux:table.column>
                    <flux:table.column>Luotu</flux:table.column>
                    <flux:table.column>Toiminnot</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @forelse ($this->orders as $order)
                        @php
                            $statusName = $order->status?->name;
                            $canCancel = ! in_array($statusName, ['accepted', 'cancelled'], true);
                            $canAccept = $statusName === 'proposed';
                        @endphp

                        <flux:table.row
                            :key="$order->id"
                            class="transition hover:bg-zinc-50 dark:hover:bg-zinc-800/50 {{ $selectedOrderId === $order->id ? 'bg-zinc-100 dark:bg-zinc-800' : '' }}"
                        >
                            <flux:table.cell
                                wire:click="selectOrder('{{ $order->id }}')"
                                class="cursor-pointer font-medium"
                            >
                                {{ $order->title }}
                            </flux:table.cell>

                            <flux:table.cell
                                wire:click="selectOrder('{{ $order->id }}')"
                                class="cursor-pointer"
                            >
                                <flux:badge size="sm" color="zinc">
                                    {{ $statusName ?? '—' }}
                                </flux:badge>
                            </flux:table.cell>

                            <flux:table.cell
                                wire:click="selectOrder('{{ $order->id }}')"
                                class="cursor-pointer"
                            >
                                {{ $order->price !== null ? number_format((float) $order->price, 2, ',', ' ') . ' €' : '—' }}
                            </flux:table.cell>

                            <flux:table.cell
                                wire:click="selectOrder('{{ $order->id }}')"
                                class="cursor-pointer"
                            >
                                {{ $order->created_at?->format('d.m.Y') }}
                            </flux:table.cell>

                            <flux:table.cell>
                                <div class="flex items-center gap-2">
                                    @if ($canAccept)
                                        <flux:button
                                            size="xs"
                                            variant="primary"
                                            wire:click.stop="acceptOrder('{{ $order->id }}')"
                                        >
                                            Hyväksy
                                        </flux:button>
                                    @endif

                                    @if ($canCancel)
                                        <flux:button
                                            size="xs"
                                            variant="danger"
                                            wire:click.stop="cancelOrder('{{ $order->id }}')"
                                        >
                                            Peruuta
                                        </flux:button>
                                    @endif

                                    @if (! $canAccept && ! $canCancel)
                                        <span class="text-xs text-zinc-400">—</span>
                                    @endif
                                </div>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="5" class="py-8 text-center text-zinc-500">
                                Sinulla ei ole vielä tilauksia.
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>

            @if ($this->orders->hasPages())
                <flux:pagination :paginator="$this->orders" />
            @endif
        </div>

        @if ($isCreating)
            <div class="lg:col-span-5">
                <livewire:customer.order-create wire:key="customer-order-create" />
            </div>
        @elseif ($this->selectedOrder)
            <div class="lg:col-span-5">
                <livewire:customer.order-details
                    :order-id="$this->selectedOrder->id"
                    :key="'customer-order-details-' . $this->selectedOrder->id"
                />
            </div>
        @endif
    </div>
</div>