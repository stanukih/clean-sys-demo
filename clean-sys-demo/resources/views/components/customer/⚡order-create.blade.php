<?php

use App\Models\Order;
use App\Models\OrderStatus;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Validate;
use Livewire\Component;

new class extends Component
{
    #[Validate('required|string|min:3|max:255')]
    public string $title = '';

    #[Validate('required|string|min:5|max:5000')]
    public string $customer_description = '';

    public function save(): void
    {
        $validated = $this->validate();

        $createdStatusId = OrderStatus::query()
            ->where('name', 'created')
            ->value('id');

        if (! $createdStatusId) {
            $this->addError('title', 'Tila "created" puuttuu tietokannasta. Aja OrderStatusSeeder.');
            return;
        }

        $order = Order::create([
            'user_id' => Auth::id(),
            'title' => $validated['title'],
            'customer_description' => $validated['customer_description'],
            'status_id' => $createdStatusId,
        ]);

        $this->reset(['title', 'customer_description']);

        $this->dispatch('order-created', orderId: $order->id);
    }

    public function cancel(): void
    {
        $this->dispatch('close-customer-panel');
    }
};
?>

<div class="space-y-4 rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
    <div class="flex items-center justify-between">
        <flux:heading size="lg">Uusi tilaus</flux:heading>
        <flux:button size="xs" variant="ghost" wire:click="cancel">Sulje</flux:button>
    </div>

    <form wire:submit="save" class="space-y-4">
        <flux:field>
            <flux:label>Otsikko</flux:label>
            <flux:input wire:model="title" placeholder="Esim. Muuttosiivous 55 m²" />
            <flux:error name="title" />
        </flux:field>

        <flux:field>
            <flux:label>Kuvaus</flux:label>
            <flux:textarea
                wire:model="customer_description"
                rows="5"
                placeholder="Kuvaile tila, toivottu ajankohta ja erityistoiveet..."
            />
            <flux:error name="customer_description" />
        </flux:field>

        <div class="flex items-center justify-end gap-2">
            <flux:button type="button" variant="ghost" wire:click="cancel">
                Peruuta
            </flux:button>

            <flux:button type="submit" variant="primary">
                Tallenna tilaus
            </flux:button>
        </div>
    </form>
</div>