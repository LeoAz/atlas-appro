<?php

use App\Models\Exploitation\RemovalVoucher;
use App\Models\Exploitation\Provider;
use App\Models\Exploitation\Vehicle;
use App\Models\Exploitation\Product;
use Livewire\Volt\Component;
use Livewire\WithPagination;
use Flux\Flux;
use Illuminate\Support\Str;

new class extends Component {
    use WithPagination;

    /* Formulaire */
    public bool $showModal = false;
    public ?int $editingId = null;
    public string $date = '';
    public string $number = '';
    public string $provenance = '';
    public ?int $provider_id = null;
    public array $selected_vehicles = [];
    public array $selected_products = [];
    public float $volume = 0;
    public string $observation = '';

    /* Filtres */
    public string $search = '';
    public ?array $dateRange = [];

    /* Suppression */
    public bool $showConfirmDeleteModal = false;
    public ?int $deletingId = null;

    public function mount()
    {
        $this->date = now()->format('Y-m-d');
    }

    private function vouchers()
    {
        return RemovalVoucher::with(['provider', 'vehicles', 'products'])
            ->when($this->search, fn($q) => $q
                ->where('number', 'like', "%{$this->search}%")
                ->orWhere('provenance', 'like', "%{$this->search}%")
                ->orWhereHas('provider', fn($p) => $p->where('name', 'like', "%{$this->search}%"))
            )
            ->when($this->dateRange && isset($this->dateRange['start'], $this->dateRange['end']),
                fn($q) => $q->whereBetween('date', [$this->dateRange['start'], $this->dateRange['end']])
            )
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate(15);
    }

    public function openCreateModal()
    {
        $this->reset(['editingId', 'number', 'provenance', 'provider_id', 'selected_vehicles', 'selected_products', 'volume', 'observation']);
        $this->date = now()->format('Y-m-d');

        $this->showModal = true;
    }

    public function edit(int $id)
    {
        $voucher = RemovalVoucher::with(['vehicles', 'products'])->findOrFail($id);
        $this->editingId = $id;
        $this->date = $voucher->date ? $voucher->date->format('Y-m-d') : now()->format('Y-m-d');
        $this->number = $voucher->number ?? '';
        $this->provenance = $voucher->provenance;
        $this->provider_id = $voucher->provider_id;
        $this->selected_vehicles = $voucher->vehicles->pluck('id')->toArray();
        $this->selected_products = $voucher->products->pluck('id')->toArray();
        $this->volume = $voucher->volume;
        $this->observation = $voucher->observation ?? '';

        $this->showModal = true;
    }

    public function save()
    {
        $this->validate([
            'date' => 'required|date',
            'number' => 'nullable|string|unique:removal_vouchers,number,' . $this->editingId,
            'provenance' => 'required|string',
            'provider_id' => 'required|exists:providers,id',
            'selected_vehicles' => 'required|array|min:1',
            'selected_products' => 'required|array|min:1',
            'volume' => 'required|numeric|min:0',
        ], [
            'selected_vehicles.required' => 'Veuillez sélectionner au moins un véhicule.',
            'selected_products.required' => 'Veuillez sélectionner au moins un produit.',
        ]);

        try {
            \DB::transaction(function () {
                $number = $this->number;

                // Si le numéro n'est pas saisi, on l'incrémente
                if (empty($number)) {
                    $latest = RemovalVoucher::whereNotNull('number')
                        ->orderByRaw('CAST(number AS UNSIGNED) DESC')
                        ->first();
                    $nextId = $latest ? ((int)$latest->number) + 1 : 1;
                    $number = str_pad($nextId, 5, '0', STR_PAD_LEFT);
                }

                $data = [
                    'date' => $this->date,
                    'number' => $number,
                    'provenance' => $this->provenance,
                    'provider_id' => $this->provider_id,
                    'volume' => $this->volume,
                    'observation' => $this->observation,
                ];

                if ($this->editingId) {
                    $voucher = RemovalVoucher::findOrFail($this->editingId);
                    $voucher->update($data);
                } else {
                    $data['uuid'] = (string) Str::uuid();
                    $voucher = RemovalVoucher::create($data);
                }

                $voucher->vehicles()->sync($this->selected_vehicles);
                $voucher->products()->sync($this->selected_products);
            });

            $this->showModal = false;
            Flux::toast($this->editingId ? 'Bon d\'enlèvement mis à jour' : 'Bon d\'enlèvement créé', variant: 'success');
            $this->resetPage();
        } catch (\Exception $e) {
            \Log::error('Erreur création bon enlevement: ' . $e->getMessage(), [
                'exception' => $e,
                'data' => [
                    'date' => $this->date,
                    'number' => $this->number,
                    'provider_id' => $this->provider_id,
                    'selected_vehicles' => $this->selected_vehicles,
                    'selected_products' => $this->selected_products,
                ]
            ]);
            Flux::toast('Erreur: ' . $e->getMessage(), variant: 'danger');
        }
    }

    public function confirmDelete(int $id)
    {
        $this->deletingId = $id;
        $this->showConfirmDeleteModal = true;
    }

    public function delete()
    {
        RemovalVoucher::findOrFail($this->deletingId)->delete();
        $this->showConfirmDeleteModal = false;
        Flux::toast('Bon d\'enlèvement supprimé', variant: 'success');
    }

    public function with(): array
    {
        return [
            'vouchers' => $this->vouchers(),
            'providers' => Provider::pluck('name', 'id'),
            'vehicles' => Vehicle::orderBy('registration_number')->get(),
            'products' => Product::pluck('name', 'id'),
        ];
    }
};
?>

<div>
    @section('secondary-menu')
        @include('components.layouts.app.menu.appro')
    @endsection

    @section('breadcrumbs')
        <x-ui.breadcrumbs :items="[
            ['label' => 'Approvisionnement', 'url' => ''],
            ['label' => 'Bons d\'enlèvement', 'url' => ''],
        ]"/>
    @endsection

    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Bons d'enlèvement</h1>
            <p class="text-sm text-gray-600">Gérez les bons d'enlèvement pour les fournisseurs.</p>
        </div>
        <flux:button wire:click="openCreateModal" variant="primary" icon="plus">Nouveau bon</flux:button>
    </div>

    <x-ui.card>
        <div class="flex items-center gap-4 mb-4">
            <flux:input wire:model.live.debounce.300ms="search" placeholder="Rechercher (N°, Provenance, Fournisseur)..." class="flex-1" icon="magnifying-glass" />
            {{-- Ici on pourrait ajouter un filtre par date si nécessaire --}}
        </div>

        <flux:table>
            <flux:table.columns>
                <flux:table.column>Date</flux:table.column>
                <flux:table.column>N° Bon</flux:table.column>
                <flux:table.column>Provenance</flux:table.column>
                <flux:table.column>Fournisseur</flux:table.column>
                <flux:table.column>Véhicules</flux:table.column>
                <flux:table.column>Produits</flux:table.column>
                <flux:table.column>Volume</flux:table.column>
                <flux:table.column align="end">Actions</flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @forelse ($vouchers as $voucher)
                    <flux:table.row :key="$voucher->id">
                        <flux:table.cell>{{ $voucher->date ? $voucher->date->format('d/m/Y') : 'N/A' }}</flux:table.cell>
                        <flux:table.cell class="font-bold">{{ $voucher->number }}</flux:table.cell>
                        <flux:table.cell>{{ $voucher->provenance }}</flux:table.cell>
                        <flux:table.cell>{{ $voucher->provider?->name ?? 'N/A' }}</flux:table.cell>
                        <flux:table.cell>
                            @foreach($voucher->vehicles as $vehicle)
                                <div class="text-xs">{{ $vehicle->registration_number }} ({{ $vehicle->brand }})</div>
                            @endforeach
                        </flux:table.cell>
                        <flux:table.cell>
                            @foreach($voucher->products as $product)
                                <flux:badge size="sm">{{ $product->name }}</flux:badge>
                            @endforeach
                        </flux:table.cell>
                        <flux:table.cell>{{ number_format((float)$voucher->volume, 0, ',', ' ') }} L</flux:table.cell>
                        <flux:table.cell align="end">
                            <div class="flex justify-end gap-2">
                                <flux:button variant="ghost" icon="printer" title="Imprimer" href="{{ route('appro.removal-vouchers.print', $voucher->uuid) }}" target="_blank" />
                                <flux:button variant="ghost" icon="pencil-square" wire:click="edit({{ $voucher->id }})" />
                                <flux:button variant="ghost" icon="trash" wire:click="confirmDelete({{ $voucher->id }})" color="red" />
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="8" class="text-center py-8 text-gray-500">
                            Aucun bon d'enlèvement trouvé.
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>

        <div class="mt-4">
            {{ $vouchers->links() }}
        </div>
    </x-ui.card>

    {{-- Modale Création/Edition --}}
    <flux:modal wire:model="showModal" class="md:w-[600px]">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">{{ $editingId ? 'Modifier le bon' : 'Nouveau bon d\'enlèvement' }}</flux:heading>
                <flux:subheading>Veuillez remplir les informations du bon.</flux:subheading>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <flux:date-picker wire:model="date" label="Date" />
                <flux:input wire:model="number" label="Numéro du bon" placeholder="00101" />
            </div>

            <div class="grid grid-cols-2 gap-4">
                <flux:input wire:model="provenance" label="Provenance" placeholder="MAL" />
                <flux:select wire:model="provider_id" variant="listbox" label="Fournisseur" placeholder="Choisir un fournisseur...">
                    @foreach($providers as $id => $name)
                        <flux:select.option :value="$id">{{ $name }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>

            <flux:select wire:model="selected_vehicles" variant="listbox" multiple searchable label="Véhicules liés" placeholder="Choisir les véhicules...">
                @foreach($vehicles as $vehicle)
                    <flux:select.option :value="$vehicle->id">{{ $vehicle->registration_number }} ({{ $vehicle->brand ?? 'N/A' }})</flux:select.option>
                @endforeach
            </flux:select>

            <flux:select wire:model="selected_products" variant="listbox" multiple label="Produits à prendre" placeholder="Choisir les produits...">
                @foreach($products as $id => $name)
                    <flux:select.option :value="$id">{{ $name }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:input wire:model="volume" type="number" label="Volume total" placeholder="45000" suffix="Litres" />

            <flux:textarea wire:model="observation" label="Observation" placeholder="Notes éventuelles..." />

            <div class="flex justify-end gap-3">
                <flux:button wire:click="$set('showModal', false)" variant="ghost">Annuler</flux:button>
                <flux:button wire:click="save" variant="primary">Enregistrer</flux:button>
            </div>
        </div>
    </flux:modal>

    {{-- Modale Confirmation Suppression --}}
    <flux:modal wire:model="showConfirmDeleteModal" variant="danger">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">Confirmer la suppression</flux:heading>
                <flux:subheading>Êtes-vous sûr de vouloir supprimer ce bon ? Cette action est irréversible.</flux:subheading>
            </div>

            <div class="flex justify-end gap-3">
                <flux:button wire:click="$set('showConfirmDeleteModal', false)" variant="ghost">Annuler</flux:button>
                <flux:button wire:click="delete" variant="danger">Supprimer</flux:button>
            </div>
        </div>
    </flux:modal>
</div>
