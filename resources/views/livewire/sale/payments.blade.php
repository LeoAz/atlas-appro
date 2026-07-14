<?php

use App\Models\Sale\Sale;
use App\Models\Sale\Payment;
use App\Models\Exploitation\Client;
use Illuminate\Support\Str;
use Livewire\Volt\Component;
use Livewire\WithPagination;
use Illuminate\Support\Facades\DB;

new class extends Component {
    use WithPagination;

    public bool $showModal = false;
    public bool $showDeleteModal = false;

    // Form fields
    public ?int $client_id = null;
    public $amount = 0;
    public $payment_date;
    public $payment_method = 'Espèces';
    public $reference;
    public $notes;

    public ?int $editingId = null;
    public ?int $deletingId = null;

    // Filters
    public $search = '';
    public ?int $filterClient = null;
    public string $sortField = 'payment_date';
    public string $sortDirection = 'desc';

    public function mount()
    {
        $this->payment_date = now()->format('Y-m-d');
    }

    public function updatedSearch() { $this->resetPage(); }
    public function updatedFilterClient() { $this->resetPage(); }

    public function sortBy($field)
    {
        $this->sortDirection = $this->sortField === $field
            ? ($this->sortDirection === 'asc' ? 'desc' : 'asc')
            : 'asc';
        $this->sortField = $field;
    }

    public function create()
    {
        $this->resetForm();
        $this->showModal = true;
    }

    public function edit(Payment $payment)
    {
        $this->editingId = $payment->id;
        $this->client_id = $payment->client_id;
        $this->amount = $payment->amount;
        $this->payment_date = $payment->payment_date->format('Y-m-d');
        $this->payment_method = $payment->payment_method;
        $this->reference = $payment->reference;
        $this->notes = $payment->notes;
        $this->showModal = true;
    }

    public function save()
    {
        $this->validate([
            'client_id' => 'required|exists:clients,id',
            'amount' => 'required|numeric|min:1',
            'payment_date' => 'required',
            'payment_method' => 'nullable|string',
        ]);

        DB::transaction(function () {
            if ($this->editingId) {
                $payment = Payment::find($this->editingId);
                $oldAmount = $payment->amount;

                // Restituer l'ancien montant au solde (diminuer car c'était un paiement reçu)
                $payment->client->updateBalance(-$oldAmount);

                $payment->update([
                    'client_id' => $this->client_id,
                    'amount' => $this->amount,
                    'payment_date' => $this->payment_date,
                    'payment_method' => $this->payment_method,
                    'reference' => $this->reference,
                    'notes' => $this->notes,
                ]);

                // Ajouter le nouveau montant au solde (le diminuer car c'est un paiement reçu)
                $payment->client->updateBalance(-$this->amount);
            } else {
                $client = Client::findOrFail($this->client_id);
                $client->addPayment(
                    amount: $this->amount,
                    date: $this->payment_date,
                    method: $this->payment_method,
                    reference: $this->reference,
                    notes: $this->notes
                );
            }
        });

        $this->showModal = false;
        $this->resetForm();
        $this->dispatch('notify', 'Règlement enregistré avec succès.');
    }

    public function confirmDelete($id)
    {
        $this->deletingId = $id;
        $this->showDeleteModal = true;
    }

    public function delete()
    {
        DB::transaction(function () {
            $payment = Payment::find($this->deletingId);
            if ($payment) {
                // Retirer le montant du solde client (le rajouter car on supprime une diminution)
                $payment->client->updateBalance($payment->amount);
                $payment->delete();
            }
        });

        $this->showDeleteModal = false;
        $this->deletingId = null;
        $this->dispatch('notify', 'Règlement supprimé.');
    }

    private function resetForm()
    {
        $this->editingId = null;
        $this->client_id = null;
        $this->amount = 0;
        $this->payment_date = now()->format('Y-m-d');
        $this->payment_method = 'Espèces';
        $this->reference = null;
        $this->notes = null;
    }

    public function with(): array
    {
        $query = Payment::query()
            ->with(['client', 'sale.client'])
            ->when($this->search, function ($q) {
                $q->where('reference', 'like', '%' . $this->search . '%')
                  ->orWhereHas('client', function ($cq) {
                      $cq->where('name', 'like', '%' . $this->search . '%');
                  });
            })
            ->when($this->filterClient, function ($q) {
                $q->where('client_id', $this->filterClient);
            })
            ->orderBy($this->sortField, $this->sortDirection);

        return [
            'payments' => $query->paginate(20),
            'clients' => Client::orderBy('name')->get(),
        ];
    }
}; ?>

<div>
    @section('secondary-menu')
        @include('components.layouts.app.menu.sale')
    @endsection

    @section('breadcrumbs')
        <x-ui.breadcrumbs :items="[
            ['label' => 'Vente', 'url' => ''],
            ['label' => 'Règlements', 'url' => ''],
        ]"/>
    @endsection

    <div class="flex flex-col gap-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Suivi des règlements</h1>
                <p class="text-sm text-gray-500">Gérez les paiements reçus de vos clients</p>
            </div>
            <flux:button wire:click="create" variant="primary" icon="plus">Nouveau règlement</flux:button>
        </div>

        <x-ui.card>
            <div class="flex flex-wrap items-center gap-3 mb-4">
                <flux:input wire:model.live="search" placeholder="Rechercher par vente ou réf..." icon="magnifying-glass" class="max-w-xs" />

                <flux:select wire:model.live="filterClient" class="max-w-md" searchable variant="listbox">
                    <x-slot name="placeholder">Filtrer par client</x-slot>
                    <flux:select.option value="">Tous les clients</flux:select.option>
                    @foreach($clients as $client)
                        <flux:select.option value="{{ $client->id }}">{{ $client->name }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>

            <flux:table :paginate="$payments">
                <flux:table.columns>
                    <flux:table.column sortable :sorted="$sortField === 'payment_date'" :direction="$sortDirection" wire:click="sortBy('payment_date')">Date</flux:table.column>
                    <flux:table.column>Client</flux:table.column>
                    <flux:table.column>Méthode</flux:table.column>
                    <flux:table.column>Référence</flux:table.column>
                    <flux:table.column sortable :sorted="$sortField === 'amount'" :direction="$sortDirection" wire:click="sortBy('amount')">Montant</flux:table.column>
                    <flux:table.column></flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @foreach($payments as $payment)
                        <flux:table.row :key="$payment->id">
                            <flux:table.cell>{{ $payment->payment_date->format('d/m/Y H:i') }}</flux:table.cell>
                            <flux:table.cell>{{ $payment->client?->name ?? $payment->sale?->client?->name ?? 'N/A' }}</flux:table.cell>
                            <flux:table.cell>{{ $payment->payment_method }}</flux:table.cell>
                            <flux:table.cell>{{ $payment->reference }}</flux:table.cell>
                            <flux:table.cell class="font-mono font-bold">{{ number_format($payment->amount, 0, '', ' ') }} FCFA</flux:table.cell>
                            <flux:table.cell>
                                <div class="flex items-center justify-end gap-2">
                                    <flux:button wire:click="edit({{ $payment->id }})" icon="pencil-square" variant="ghost" size="sm" />
                                    <flux:button wire:click="confirmDelete({{ $payment->id }})" icon="trash" variant="ghost" color="danger" size="sm" />
                                </div>
                            </flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        </x-ui.card>
    </div>

    <!-- Modal Form -->
    <flux:modal wire:model="showModal" class="md:w-1/2">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">{{ $editingId ? 'Modifier le règlement' : 'Nouveau règlement' }}</flux:heading>
                <flux:subheading>Saisissez les informations du paiement</flux:subheading>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <flux:select wire:model="client_id" label="Client concerné" required searchable variant="listbox">
                    <x-slot name="placeholder">Choisir un client</x-slot>
                    @foreach($clients as $client)
                        <flux:select.option value="{{ $client->id }}">
                            {{ $client->name }} (Solde: {{ number_format($client->balance, 0, '', ' ') }} FCFA)
                        </flux:select.option>
                    @endforeach
                </flux:select>

                <flux:input wire:model="amount" label="Montant du règlement" type="number" required icon="banknotes" />

                <flux:date-picker wire:model="payment_date" label="Date du règlement" required />

                <flux:select wire:model="payment_method" label="Méthode de paiement">
                    <option value="Espèces">Espèces</option>
                    <option value="Chèque">Chèque</option>
                    <option value="Virement">Virement</option>
                    <option value="Mobile Money">Mobile Money</option>
                    <option value="Autre">Autre</option>
                </flux:select>

                <flux:input wire:model="reference" label="Référence / N° de transaction" placeholder="Ex: CHQ 123456" />

                <div class="md:col-span-2">
                    <flux:textarea wire:model="notes" label="Notes / Observations" rows="2" />
                </div>
            </div>

            <div class="flex justify-end gap-2">
                <flux:button wire:click="$set('showModal', false)" variant="ghost">Annuler</flux:button>
                <flux:button wire:click="save" variant="primary">Enregistrer</flux:button>
            </div>
        </div>
    </flux:modal>

    <!-- Delete Confirmation Modal -->
    <flux:modal wire:model="showDeleteModal" class="max-w-md">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">Supprimer le règlement ?</flux:heading>
                <flux:subheading>Cette action est irréversible et mettra à jour le solde de la vente.</flux:subheading>
            </div>

            <div class="flex justify-end gap-2">
                <flux:button wire:click="$set('showDeleteModal', false)" variant="ghost">Annuler</flux:button>
                <flux:button wire:click="delete" variant="danger">Supprimer</flux:button>
            </div>
        </div>
    </flux:modal>
</div>
