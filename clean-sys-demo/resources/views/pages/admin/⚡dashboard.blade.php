<?php

use App\Models\Role;
use App\Models\User;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Ylläpitäjän ohjauspaneeli')] class extends Component
{
    public $roles = [];

    /** @var array<string, string> */
    public array $selectedRoles = [];

    public function mount(): void
    {
        $this->roles = Role::where('type', '!=', 'admin')->get();
        $this->syncSelectedRoles();
    }

    public function syncSelectedRoles(): void
    {
        $this->selectedRoles = User::with('role')
            ->get()
            ->mapWithKeys(fn (User $user): array => [
                (string) $user->id => $user->role_id ? (string) $user->role_id : '',
            ])
            ->all();
    }

    #[Computed]
    public function users()
    {
        return User::with('role')->get();
    }

    public function saveRole(string $userId): void
    {
        $user = User::with('role')->findOrFail($userId);

        if ($user->role?->type === 'admin') {
            $this->syncSelectedRoles();
            return;
        }

        $roleId = $this->selectedRoles[$userId] ?? '';

        if ($roleId === '') {
            $user->forceFill(['role_id' => null])->save();
            $user->unsetRelation('role');
            return;
        }

        $role = Role::where('type', '!=', 'admin')->find($roleId);

        if (! $role) {
            $this->syncSelectedRoles();
            return;
        }

        $user->forceFill(['role_id' => $role->id])->save();
        $user->setRelation('role', $role);
    }
};
?>

<div>
    <flux:table>
        <flux:table.columns>
            <flux:table.column>Id</flux:table.column>
            <flux:table.column>Nimi</flux:table.column>
            <flux:table.column>Sähköposti</flux:table.column>
            <flux:table.column>Rooli</flux:table.column>
        </flux:table.columns>

        <flux:table.rows>
            @foreach ($this->users as $user)
                @php
                    $isAdmin = $user->role?->type === 'admin';
                @endphp

                <flux:table.row :key="$user->id">
                    <flux:table.cell>{{ $user->id }}</flux:table.cell>
                    <flux:table.cell>{{ $user->name }}</flux:table.cell>
                    <flux:table.cell>{{ $user->email }}</flux:table.cell>

                    <flux:table.cell>
                        @if (! $isAdmin)
                            <flux:select wire:change="saveRole('{{ $user->id }}')" wire:model="selectedRoles.{{ $user->id }}">
                                <flux:select.option value="" >customer</flux:select.option>
                                @foreach ($roles as $role)
                                    <flux:select.option :value="$role->id">{{ $role->type }}</flux:select.option>
                                @endforeach
                            </flux:select>
                        @else
                            {{ $user->role->type }}
                        @endif
                    </flux:table.cell>
                </flux:table.row>
            @endforeach
        </flux:table.rows>
    </flux:table>
</div>