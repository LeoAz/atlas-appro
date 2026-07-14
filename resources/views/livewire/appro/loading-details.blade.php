<?php

use App\Models\Appro\Loading;
use App\Models\Appro\LoadingCity;
use App\Models\Appro\LoadingExpense;
use Livewire\Volt\Component;
use Flux\Flux;

new class extends Component {
    public Loading $loading;
    public string $cityName = '';
    public string $cityDate = '';

    // Champs pour les charges
    public string $expenseDate = '';
    public string $expenseMotif = '';
    public string $expenseUnitPrice = '0';
    public string $expenseQuantity = '1';
    public string $expenseAmount = '0';

    public bool $showAddExpenseModal = false;
    public bool $showEditExpenseModal = false;
    public bool $showDeleteExpenseModal = false;
    public ?int $editingExpenseId = null;
    public ?int $deletingExpenseId = null;

    public function mount(string $uuid): void
    {
        $this->loading = Loading::with(['cities', 'vehicle', 'deposit', 'product', 'provider', 'expenses', 'items'])->where('uuid', $uuid)->firstOrFail();
        $this->cityDate = now()->format('Y-m-d');
        $this->expenseDate = now()->format('Y-m-d');
    }

    public function addCity(): void
    {
        $this->validate([
            'cityName' => 'required|string|max:255',
            'cityDate' => 'required|date',
        ]);

        $this->loading->cities()->create([
            'name' => $this->cityName,
            'date' => $this->cityDate,
        ]);

        $this->cityName = '';
        $this->cityDate = now()->format('Y-m-d');
        $this->loading->load('cities');

        Flux::toast('Position ajoutée avec succès', variant: 'success');
    }

    public function deleteCity(int $id): void
    {
        LoadingCity::where('loading_id', $this->loading->id)->findOrFail($id)->delete();
        $this->loading->load('cities');
        Flux::toast('Position supprimée', variant: 'info');
    }

    public function updatedExpenseUnitPrice(): void
    {
        $this->calculateAmount();
    }

    public function updatedExpenseQuantity(): void
    {
        $this->calculateAmount();
    }

    private function calculateAmount(): void
    {
        $price = is_numeric($this->expenseUnitPrice) ? (float) $this->expenseUnitPrice : 0;
        $quantity = is_numeric($this->expenseQuantity) ? (float) $this->expenseQuantity : 0;
        $this->expenseAmount = (string) ($price * $quantity);
    }

    public function addExpense(): void
    {
        $this->validate([
            'expenseDate' => 'required|date',
            'expenseMotif' => 'required|string|max:255',
            'expenseUnitPrice' => 'required|numeric|min:0',
            'expenseQuantity' => 'required|numeric|min:0',
            'expenseAmount' => 'required|numeric|min:0',
        ]);

        $this->loading->expenses()->create([
            'date' => $this->expenseDate,
            'motif' => $this->expenseMotif,
            'unit_price' => $this->expenseUnitPrice,
            'quantity' => $this->expenseQuantity,
            'amount' => $this->expenseAmount,
        ]);

        $this->reset(['expenseMotif', 'expenseUnitPrice', 'expenseQuantity', 'expenseAmount', 'showAddExpenseModal']);
        $this->expenseDate = now()->format('Y-m-d');
        $this->loading->load('expenses');

        Flux::toast('Charge ajoutée avec succès', variant: 'success');
    }

    public function deleteExpense(int $id): void
    {
        LoadingExpense::where('loading_id', $this->loading->id)->findOrFail($id)->delete();
        $this->loading->load('expenses');
        Flux::toast('Charge supprimée', variant: 'info');
    }

    public function editExpense(int $id): void
    {
        $expense = LoadingExpense::where('loading_id', $this->loading->id)->findOrFail($id);
        $this->editingExpenseId = $id;
        $this->expenseDate = $expense->date->format('Y-m-d');
        $this->expenseMotif = $expense->motif;
        $this->expenseUnitPrice = (string) $expense->unit_price;
        $this->expenseQuantity = (string) $expense->quantity;
        $this->expenseAmount = (string) $expense->amount;
        $this->showEditExpenseModal = true;
    }

    public function updateExpense(): void
    {
        $this->validate([
            'expenseDate' => 'required|date',
            'expenseMotif' => 'required|string|max:255',
            'expenseUnitPrice' => 'required|numeric|min:0',
            'expenseQuantity' => 'required|numeric|min:0',
            'expenseAmount' => 'required|numeric|min:0',
        ]);

        $expense = LoadingExpense::where('loading_id', $this->loading->id)->findOrFail($this->editingExpenseId);

        $expense->update([
            'date' => $this->expenseDate,
            'motif' => $this->expenseMotif,
            'unit_price' => $this->expenseUnitPrice,
            'quantity' => $this->expenseQuantity,
            'amount' => $this->expenseAmount,
        ]);

        $this->reset(['showEditExpenseModal', 'editingExpenseId', 'expenseMotif', 'expenseUnitPrice', 'expenseQuantity', 'expenseAmount']);
        $this->expenseDate = now()->format('Y-m-d');
        $this->loading->load('expenses');

        Flux::toast('Charge mise à jour avec succès', variant: 'success');
    }

    public function confirmDeleteExpense(int $id): void
    {
        $this->deletingExpenseId = $id;
        $this->showDeleteExpenseModal = true;
    }

    public function performDeleteExpense(): void
    {
        LoadingExpense::where('loading_id', $this->loading->id)->findOrFail($this->deletingExpenseId)->delete();
        $this->loading->load('expenses');
        $this->reset(['showDeleteExpenseModal', 'deletingExpenseId']);
        Flux::toast('Charge supprimée', variant: 'info');
    }

    public function with(): array
    {
        return [];
    }
}; ?>

@section('secondary-menu')
    @include('components.layouts.app.menu.appro')
@endsection

<div class="space-y-6">
    @section('breadcrumbs')
        <x-ui.breadcrumbs :items="[
            ['label' => 'Approvisionnement', 'url' => ''],
            ['label' => 'Chargements', 'url' => route('appro.loadings')],
            ['label' => 'Détails ' . ($loading->code ?? ''), 'url' => ''],
        ]"/>
    @endsection

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <!-- Informations du chargement -->
        <div class="md:col-span-1 space-y-6">
            <x-ui.card>
                <x-slot name="header">
                    <flux:heading size="lg">Informations</flux:heading>
                </x-slot>

                <div class="space-y-4">
                    <div class="flex justify-between">
                        <span class="text-gray-500">Code:</span>
                        <span class="font-mono font-bold">{{ $loading->code }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">Date:</span>
                        <span>{{ $loading->date_loading->format('d/m/Y') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">Véhicule:</span>
                        <span>{{ $loading->vehicle?->registration_number }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">Dépôt:</span>
                        <span>{{ $loading->deposit?->name }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">Produit:</span>
                        <span>{{ $loading->product?->name }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">Quantité:</span>
                        <span class="font-mono">{{ number_format($loading->quantity, 0, '', ' ') }} L</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">Statut:</span>
                        <flux:badge :variant="$loading->is_closed ? 'success' : 'warning'">
                            {{ $loading->is_closed ? 'Clôturé' : 'En cours' }}
                        </flux:badge>
                    </div>
                </div>
            </x-ui.card>

            <x-ui.card class="bg-gray-50">
                <x-slot name="header">
                    <flux:heading size="lg">Récapitulatif Financier</flux:heading>
                </x-slot>

                <div class="space-y-4">
                    <div class="flex justify-between">
                        <span class="text-gray-500">Total Vente:</span>
                        <span class="font-mono font-bold text-blue-600">{{ number_format($loading->total_sale, 0, '', ' ') }} FCFA</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">Total Charges:</span>
                        <span class="font-mono font-bold text-red-600">{{ number_format($loading->total_expenses, 0, '', ' ') }} FCFA</span>
                    </div>
                    <hr>
                    <div class="flex justify-between items-center">
                        <span class="text-gray-700 font-bold">Marge:</span>
                        <span class="font-mono font-bold text-xl {{ $loading->margin >= 0 ? 'text-green-600' : 'text-red-600' }}">
                            {{ number_format($loading->margin, 0, '', ' ') }} FCFA
                        </span>
                    </div>
                    <div class="flex justify-center mt-2">
                        @if($loading->margin >= 0)
                            <flux:badge variant="success" size="lg" icon="arrow-trending-up">Rentable</flux:badge>
                        @else
                            <flux:badge variant="danger" size="lg" icon="arrow-trending-down">Perte</flux:badge>
                        @endif
                    </div>
                </div>
            </x-ui.card>
        </div>

        <!-- Historique de positionnement (Villes) et Charges -->
        <div class="md:col-span-2 space-y-6">
            <x-ui.card>
                <x-slot name="header">
                    <div class="flex justify-between items-center w-full">
                        <flux:heading size="lg">Charges du chargement</flux:heading>
                        <flux:button wire:click="$set('showAddExpenseModal', true)" variant="primary" icon="plus" size="sm">Ajouter une charge</flux:button>
                    </div>
                </x-slot>

                @if($loading->expenses->isEmpty())
                    <p class="text-center text-gray-500 py-4">Aucune charge saisie pour le moment.</p>
                @else
                    <flux:table>
                        <flux:table.columns>
                            <flux:table.column>Date</flux:table.column>
                            <flux:table.column>Motif</flux:table.column>
                            <flux:table.column align="right">PU</flux:table.column>
                            <flux:table.column align="right">Qté</flux:table.column>
                            <flux:table.column align="right">Montant</flux:table.column>
                            <flux:table.column align="right">Actions</flux:table.column>
                        </flux:table.columns>
                        <flux:table.rows>
                            @foreach($loading->expenses->sortByDesc('date') as $expense)
                                <flux:table.row :key="$expense->id">
                                    <flux:table.cell>{{ $expense->date->format('d/m/Y') }}</flux:table.cell>
                                    <flux:table.cell class="font-bold">{{ $expense->motif }}</flux:table.cell>
                                    <flux:table.cell align="right" class="font-mono text-xs">{{ number_format($expense->unit_price, 0, '', ' ') }}</flux:table.cell>
                                    <flux:table.cell align="right" class="font-mono text-xs">{{ number_format($expense->quantity, 2, ',', ' ') }}</flux:table.cell>
                                    <flux:table.cell align="right" class="font-mono">{{ number_format($expense->amount, 0, '', ' ') }} FCFA</flux:table.cell>
                                    <flux:table.cell align="right">
                                        <div class="flex justify-end gap-2">
                                            <flux:button size="sm" variant="ghost" icon="pencil" wire:click="editExpense({{ $expense->id }})" />
                                            <flux:button size="sm" variant="ghost" icon="trash" wire:click="confirmDeleteExpense({{ $expense->id }})" />
                                        </div>
                                    </flux:table.cell>
                                </flux:table.row>
                            @endforeach
                        </flux:table.rows>
                    </flux:table>
                @endif
            </x-ui.card>

            <x-ui.card>
                <x-slot name="header">
                    <flux:heading size="lg">Historique de positionnement</flux:heading>
                </x-slot>

                <div class="mb-6">
                    <div class="flex items-end gap-4 bg-gray-50 p-4 rounded-lg">
                        <div class="flex-1">
                            <flux:input wire:model="cityName" label="Nom de la ville" placeholder="Ex: Bamako" required />
                        </div>
                        <div class="flex-1">
                            <flux:date-picker wire:model="cityDate" label="Date" required locale="fr-FR" />
                        </div>
                        <flux:button wire:click="addCity" variant="primary" icon="plus">Ajouter</flux:button>
                    </div>
                </div>

                @if($loading->cities->isEmpty())
                    <p class="text-center text-gray-500 py-4">Aucun historique de positionnement saisi pour le moment.</p>
                @else
                    <flux:table>
                        <flux:table.columns>
                            <flux:table.column>Date</flux:table.column>
                            <flux:table.column>Ville</flux:table.column>
                            <flux:table.column align="right">Actions</flux:table.column>
                        </flux:table.columns>
                        <flux:table.rows>
                            @foreach($loading->cities->sortByDesc('date') as $city)
                                <flux:table.row :key="$city->id">
                                    <flux:table.cell>{{ $city->date->format('d/m/Y') }}</flux:table.cell>
                                    <flux:table.cell class="font-bold">{{ $city->name }}</flux:table.cell>
                                    <flux:table.cell align="right">
                                        <flux:button size="sm" variant="ghost" icon="trash" wire:click="deleteCity({{ $city->id }})" />
                                    </flux:table.cell>
                                </flux:table.row>
                            @endforeach
                        </flux:table.rows>
                    </flux:table>
                @endif
            </x-ui.card>
        </div>
    </div>

    {{-- Modal d'ajout de charge --}}
    <flux:modal wire:model="showAddExpenseModal" class="w-full max-w-lg">
        <form wire:submit="addExpense" class="space-y-6">
            <div>
                <flux:heading size="lg">Ajouter une charge</flux:heading>
                <flux:separator class="my-3"/>
            </div>

            <div class="space-y-4">
                <flux:date-picker wire:model="expenseDate" label="Date" required locale="fr-FR" />

                <flux:select wire:model="expenseMotif" variant="listbox" label="Motif" placeholder="Choisir un motif..." required>
                    <flux:select.option value="autre charge">Autre charge</flux:select.option>
                    <flux:select.option value="Prix depot">Prix dépot</flux:select.option>
                    <flux:select.option value="droit douane">Droit douane</flux:select.option>
                    <flux:select.option value="Frais passage">Frais passage</flux:select.option>
                    <flux:select.option value="Frais transit">Frais transit</flux:select.option>
                    <flux:select.option value="transport">Transport</flux:select.option>
                </flux:select>

                <div class="grid grid-cols-2 gap-4">
                    <flux:input wire:model.live="expenseUnitPrice" type="number" label="Prix unitaire" placeholder="0" required />
                    <flux:input wire:model.live="expenseQuantity" type="number" step="0.01" label="Quantité" placeholder="1" required />
                </div>

                <flux:input wire:model="expenseAmount" type="number" label="Montant total" readonly />
            </div>

            <div class="flex justify-end space-x-3">
                <flux:button type="button" wire:click="$set('showAddExpenseModal', false)" variant="ghost">Annuler</flux:button>
                <flux:button type="submit" variant="primary">Ajouter</flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- Modal de modification de charge --}}
    <flux:modal wire:model="showEditExpenseModal" class="w-full max-w-lg">
        <form wire:submit="updateExpense" class="space-y-6">
            <div>
                <flux:heading size="lg">Modifier la charge</flux:heading>
                <flux:separator class="my-3"/>
            </div>

            <div class="space-y-4">
                <flux:date-picker wire:model="expenseDate" label="Date" required locale="fr-FR" />

                <flux:select wire:model="expenseMotif" variant="listbox" label="Motif" placeholder="Choisir un motif..." required>
                    <flux:select.option value="autre charge">Autre charge</flux:select.option>
                    <flux:select.option value="Prix depot">Prix dépot</flux:select.option>
                    <flux:select.option value="droit douane">Droit douane</flux:select.option>
                    <flux:select.option value="Frais passage">Frais passage</flux:select.option>
                    <flux:select.option value="Frais transit">Frais transit</flux:select.option>
                    <flux:select.option value="transport">Transport</flux:select.option>
                </flux:select>

                <div class="grid grid-cols-2 gap-4">
                    <flux:input wire:model.live="expenseUnitPrice" type="number" label="Prix unitaire" placeholder="0" required />
                    <flux:input wire:model.live="expenseQuantity" type="number" step="0.01" label="Quantité" placeholder="1" required />
                </div>

                <flux:input wire:model="expenseAmount" type="number" label="Montant total" readonly />
            </div>

            <div class="flex justify-end space-x-3">
                <flux:button type="button" wire:click="$set('showEditExpenseModal', false)" variant="ghost">Annuler</flux:button>
                <flux:button type="submit" variant="primary">Enregistrer les modifications</flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- Modal de confirmation de suppression de charge --}}
    <flux:modal wire:model="showDeleteExpenseModal" class="max-w-md">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">Confirmer la suppression</flux:heading>
                <flux:separator class="my-3"/>
            </div>

            <p class="text-zinc-500">
                Êtes-vous sûr de vouloir supprimer cette charge ? Cette action est irréversible.
            </p>

            <div class="flex justify-end space-x-3">
                <flux:button type="button" wire:click="$set('showDeleteExpenseModal', false)" variant="ghost">Annuler</flux:button>
                <flux:button type="button" wire:click="performDeleteExpense" variant="danger">Supprimer</flux:button>
            </div>
        </div>
    </flux:modal>
</div>
