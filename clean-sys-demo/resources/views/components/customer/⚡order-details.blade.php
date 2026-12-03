<?php

use App\Models\Order;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public string $orderId;

    #[Computed]
    public function order(): ?Order
    {
        return Order::query()
            ->with('status')
            ->where('user_id', Auth::id())
            ->find($this->orderId);
    }
};
?>

<div class="space-y-4 rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
    @if ($this->order)
        <div class="flex items-start justify-between gap-3">
            <div>
                <flux:heading size="lg">{{ $this->order->title }}</flux:heading>
                <flux:text class="text-xs">
                    Luotu {{ $this->order->created_at?->format('d.m.Y H:i') }}
                </flux:text>
            </div>

            <flux:badge color="zinc">
                {{ $this->order->status?->name ?? '—' }}
            </flux:badge>
        </div>

        <div class="space-y-1">
            <flux:text class="text-xs font-medium uppercase tracking-wide text-zinc-500">
                Asiakkaan kuvaus
            </flux:text>
            <p class="whitespace-pre-line text-sm text-zinc-800 dark:text-zinc-200">
                {{ $this->order->customer_description }}
            </p>
        </div>

        @if ($this->order->manager_description)
            <div class="space-y-1 rounded-lg bg-zinc-50 p-3 dark:bg-zinc-800/60">
                <flux:text class="text-xs font-medium uppercase tracking-wide text-zinc-500">
                    Esimiehen / ylläpidon kommentti
                </flux:text>
                <p class="whitespace-pre-line text-sm text-zinc-800 dark:text-zinc-200">
                    {{ $this->order->manager_description }}
                </p>
            </div>
        @endif

        <div class="border-t border-zinc-200 pt-3 dark:border-zinc-700">
            <flux:text class="text-sm font-medium">
                Hinta:
                @if ($this->order->price !== null)
                    {{ number_format((float) $this->order->price, 2, ',', ' ') }} €
                @else
                    Odottaa tarjousta
                @endif
            </flux:text>
        </div>
    @else
        <flux:text>Tilausta ei löytynyt.</flux:text>
    @endif
</div>