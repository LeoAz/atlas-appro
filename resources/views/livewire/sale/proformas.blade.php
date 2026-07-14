<?php

use App\Enums\SaleType;
use App\Enums\SaleStatus;
use App\Livewire\Forms\Sale\ProformaForm;
use App\Models\Sale\Sale;
use App\Models\Exploitation\Client;
use App\Models\Exploitation\Product;
use App\Models\Administration\Organisation;
use Carbon\Carbon;
use Livewire\Volt\Component;
use Livewire\WithPagination;
use Flux\Flux;

new class extends Component {
    use WithPagination;

    public ProformaForm $form;

    public ?Sale $editing = null;
    public bool $showModal = false;
    public bool $showConfirmModal = false;
    public bool $showDeleteModal = false;
    public bool $showBulkDeleteModal = false;

    // Details modal state
    public bool $showDetailsModal = false;
    public ?Sale $detailSale = null;
    public array $detailItems = [];

    // Organisation and customer info for details modal
    public array $org = [];
    public array $customer = [];
    public ?string $qrUrl = null;

    public int $deletingId = 0;
    public array $selected = [];
    public bool $selectAll = false;

    public string $search = '';
    public string $sortField = 'sale_date';
    public string $sortDirection = 'desc';

    public ?int $filterClient = null;
    public array $confirmData = [];

    public function mount(): void
    {
        $this->form->setSale(null);
    }

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function updatedFilterClient()
    {
        $this->resetPage();
    }

    public function updatedSelected()
    {
        $this->selectAll = count($this->selected) === $this->filteredQuery()->count();
    }

    public function updatedSelectAll(bool $v)
    {
        $this->selected = $v ? $this->filteredQuery()->pluck('id')->toArray() : [];
    }

    public function sortBy(string $f)
    {
        $this->sortDirection = $this->sortField === $f && $this->sortDirection === 'asc' ? 'desc' : 'asc';
        $this->sortField = $f;
    }

    public function openModal(?int $id = null): void
    {
        $this->resetErrorBag();
        if ($id) {
            $this->editing = Sale::findOrFail($id);
            $this->form->setSale($this->editing);
        } else {
            $this->editing = null;
            $this->form->setSale(null);
            $this->form->addItem(); // Ajouter une ligne vide par défaut pour une nouvelle proforma
        }

        $this->showModal = true;
    }

    public function openDetailsModal(int $id): void
    {
        $sale = Sale::with(['client', 'items.product'])->findOrFail($id);
        $this->detailSale = $sale;

        $organisation = Organisation::first();
        $this->org = [
            'name' => $organisation?->name ?? config('app.name', 'Société'),
            'address' => $organisation?->address,
            'tel' => $organisation?->tel,
            'email' => $organisation?->email,
            'logo' => $organisation?->logo
                ? 'storage/' . $organisation->logo
                : 'img/logo-color.png',
        ];

        $client = $sale->client;
        $this->customer = [
            'name' => $client?->name,
            'address' => $client?->address,
            'contact' => $client?->contact,
        ];

        $this->detailItems = $sale->items->map(function ($i) {
            return [
                'product' => optional($i->product)->name ?? 'Produit inconnu',
                'quantity' => (float)$i->quantity,
                'unit_price' => (float)$i->unit_price,
                'total' => (float)$i->total_price,
            ];
        })->toArray();

        // Prepare QR code URL : Code / Produit / Client / quantité / Montant total
        $qrData = sprintf(
            '%s / %s / %s / %s / %s',
            $sale->code,
            $sale->items->first()?->product?->name ?? 'N/A',
            $sale->client?->name ?? 'N/A',
            number_format($sale->items->sum('quantity'), 0, '', ' '),
            number_format($sale->sale_total, 0, ',', ' ')
        );
        $this->qrUrl = 'https://quickchart.io/qr?size=150x150&text=' . urlencode($qrData);

        $this->showDetailsModal = true;
    }

    public function printProforma(string $uuid): void
    {
        $url = route('sale.proformas.print', ['sale' => $uuid]);
        $this->dispatch('open-url', url: $url);
    }

    public function addItem()
    {
        $this->form->addItem();
        $this->dispatch('item-added');
    }

    public function removeItem(int $i)
    {
        $this->form->removeItem($i);
        $this->recomputeTotal();
    }

    public function updatedForm($value, $key): void
    {
        if (str_starts_with($key, 'items.')) {
            $parts = explode('.', $key);
            // $key peut être "items.0.product_id" ou "items.0.quantity" etc.
            if (count($parts) >= 2) {
                $index = $parts[1];
                $field = $parts[2] ?? null;

                if ($field === 'product_id' && $value) {
                    $product = Product::find($value);
                    if ($product) {
                        $this->form->items[$index]['unit_price'] = (float)$product->unit_price;
                    }
                }

                $qty = (float)($this->form->items[$index]['quantity'] ?? 0);
                $pu = (float)($this->form->items[$index]['unit_price'] ?? 0);
                $this->form->items[$index]['total_price'] = $qty * $pu;

                $this->recomputeTotal();
            }
        }
    }

    private function recomputeTotal(): void
    {
        $this->form->sale_total = collect($this->form->items)
            ->reject(fn($i) => isset($i['_delete']))
            ->sum(function($i) {
                return (float)($i['quantity'] ?? 0) * (float)($i['unit_price'] ?? 0);
            });
    }

    public function confirmSave()
    {
        $this->form->validate();

        $items = collect($this->form->items)->reject(fn($i) => isset($i['_delete']));
        if ($items->isEmpty()) {
            Flux::toast('Veuillez ajouter au moins un produit.', 'danger');
            return;
        }

        $this->confirmData = [
            'Type' => SaleType::PROFORMA->label(),
            'Date' => $this->form->sale_date,
            'Client' => Client::find($this->form->client_id)?->name ?? '-',
            'Produits' => $items->count(),
            'Total' => number_format($this->form->sale_total, 0, '', ' ') . ' FCFA',
        ];
        $this->showConfirmModal = true;
    }

    public function save()
    {
        try {
            if ($this->editing) {
                $this->form->update();
                Flux::toast('Facture proforma modifiée', 'success');
            } else {
                $this->form->store();
                Flux::toast('Facture proforma créée', 'success');
            }
            $this->reset(['showModal', 'showConfirmModal', 'selected', 'selectAll']);
        } catch (\Exception $e) {
            Flux::toast($e->getMessage(), 'danger');
        }
    }

    public function confirmDelete(int $id)
    {
        $this->deletingId = $id;
        $this->showDeleteModal = true;
    }

    public function delete()
    {
        try {
            $sale = Sale::findOrFail($this->deletingId);
            $sale->items()->delete();
            $sale->delete();
            Flux::toast('Facture proforma supprimée', 'success');
            $this->reset(['showDeleteModal', 'selected', 'selectAll']);
        } catch (\Exception $e) {
            Flux::toast('Erreur suppression', 'danger');
        }
    }

    public function confirmBulkDelete()
    {
        $this->showBulkDeleteModal = true;
    }

    public function bulkDelete()
    {
        try {
            foreach (Sale::whereIn('id', $this->selected)->get() as $sale) {
                $sale->items()->delete();
                $sale->delete();
            }
            Flux::toast(count($this->selected) . ' proformas supprimées', 'success');
            $this->reset(['showBulkDeleteModal', 'selected', 'selectAll']);
        } catch (\Exception $e) {
            Flux::toast('Erreur suppression groupée', 'danger');
        }
    }

    public function filteredQuery()
    {
        return Sale::query()
            ->where('type', SaleType::PROFORMA->value)
            ->when($this->search, function ($q) {
                $q->where('code', 'like', '%' . $this->search . '%')
                  ->orWhereHas('client', fn($cq) => $cq->where('name', 'like', '%' . $this->search . '%'));
            })
            ->when($this->filterClient, fn($q) => $q->where('client_id', $this->filterClient));
    }

    public function with(): array
    {
        return [
            'sales' => $this->filteredQuery()
                ->with(['client', 'items.product'])
                ->orderBy($this->sortField, $this->sortDirection)
                ->paginate(10),
            'clients' => Client::pluck('name', 'id'),
            'products' => Product::all(),
            'totalProformas' => Sale::where('type', SaleType::PROFORMA->value)->count(),
        ];
    }
}; ?>

<div>
    <div x-data="{
        openUrl(url) {
            const link = document.createElement('a');
            link.href = url;
            link.target = '_blank';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }
    }" @open-url.window="openUrl($event.detail.url)">
    @section('secondary-menu')
        @include('components.layouts.app.menu.sale')
    @endsection
    @section('breadcrumbs')
        <x-ui.breadcrumbs :items="[
            ['label' => 'Ventes', 'url' => ''],
            ['label' => 'Factures Proforma', 'url' => ''],
        ]"/>
    @endsection

    @if($totalProformas === 0 && !$search && !$filterClient)
        <x-ui.empty-state
            title="Aucune facture proforma"
            description="Créez votre première facture proforma pour une estimation client.">
            <flux:button wire:click="openModal()" icon="plus" variant="primary">
                Nouvelle proforma
            </flux:button>
        </x-ui.empty-state>
    @else
        <x-ui.card>
            <x-slot name="header">
                <div>
                    <div class="text-sm text-gray-700 font-bold font-mono uppercase">
                        Factures Proforma
                    </div>
                    <p class="text-sm text-zinc-700">Gestion des estimations clients</p>
                </div>
                <flux:button wire:click="openModal()" icon="plus" variant="primary">Nouvelle proforma</flux:button>
            </x-slot>

            <div class="flex flex-wrap items-center gap-4 mb-4">
                <flux:input
                    wire:model.live.debounce.300ms="search"
                    placeholder="Rechercher..."
                    icon="magnifying-glass"
                    class="max-w-xs"
                />

                <flux:dropdown>
                    <flux:button icon="funnel">
                        {{ $filterClient ? ($clients[$filterClient] ?? 'Client') : 'Tous les clients' }}
                    </flux:button>
                    <flux:menu>
                        <flux:menu.item wire:click="$set('filterClient', null)">Tous les clients</flux:menu.item>
                        <flux:menu.separator/>
                        @foreach($clients as $id => $name)
                            <flux:menu.item wire:click="$set('filterClient', {{ $id }})">{{ $name }}</flux:menu.item>
                        @endforeach
                    </flux:menu>
                </flux:dropdown>
            </div>

            <flux:table>
                <flux:table.columns>
                    <flux:table.column class="w-10">
                        <flux:checkbox wire:model.live="selectAll" />
                    </flux:table.column>
                    <flux:table.column sortable :sorted="$sortField === 'code'" :direction="$sortDirection" wire:click="sortBy('code')">Code</flux:table.column>
                    <flux:table.column sortable :sorted="$sortField === 'sale_date'" :direction="$sortDirection" wire:click="sortBy('sale_date')">Date</flux:table.column>
                    <flux:table.column>Client</flux:table.column>
                    <flux:table.column sortable :sorted="$sortField === 'sale_total'" :direction="$sortDirection" wire:click="sortBy('sale_total')">Total</flux:table.column>
                    <flux:table.column class="w-20"></flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @foreach($sales as $sale)
                        <flux:table.row :key="$sale->id">
                            <flux:table.cell>
                                <flux:checkbox wire:model.live="selected" value="{{ $sale->id }}" />
                            </flux:table.cell>
                            <flux:table.cell class="font-bold">{{ $sale->code }}</flux:table.cell>
                            <flux:table.cell>{{ $sale->sale_date?->format('d/m/Y') }}</flux:table.cell>
                            <flux:table.cell>{{ $sale->client?->name ?? '-' }}</flux:table.cell>
                            <flux:table.cell class="font-mono">{{ number_format($sale->sale_total, 0, '', ' ') }}</flux:table.cell>
                            <flux:table.cell>
                                <flux:dropdown>
                                    <flux:button variant="ghost" icon="ellipsis-horizontal" size="sm" />
                                    <flux:menu>
                                        <flux:menu.item icon="eye" wire:click="openDetailsModal({{ $sale->id }})">Détails</flux:menu.item>
                                        <flux:menu.item icon="pencil-square" wire:click="openModal({{ $sale->id }})">Modifier</flux:menu.item>
                                        <flux:menu.item icon="printer" wire:click="printProforma('{{ $sale->uuid }}')">Imprimer</flux:menu.item>
                                        <flux:menu.separator />
                                        <flux:menu.item icon="trash" variant="danger" wire:click="confirmDelete({{ $sale->id }})">Supprimer</flux:menu.item>
                                    </flux:menu>
                                </flux:dropdown>
                            </flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
            <div class="mt-4">
                {{ $sales->links() }}
            </div>
        </x-ui.card>
    @endif

    {{-- Modal de création/édition --}}
    <flux:modal wire:model="showModal" class="min-w-[40rem] lg:min-w-[60rem]" variant="sidebar">
        <form wire:submit.prevent="confirmSave" class="space-y-6">
            <div>
                <flux:heading size="lg">{{ $editing ? 'Modifier proforma' : 'Nouvelle proforma' }}</flux:heading>
                <flux:subheading>Veuillez remplir les informations de l'estimation.</flux:subheading>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6" x-data="{}" @item-added.window="$nextTick(() => {
                const rows = $el.closest('form')?.querySelectorAll('tbody tr');
                if (rows && rows.length > 0) {
                    const lastRow = rows[rows.length - 1];
                    const select = lastRow.querySelector('select');
                    if (select) select.focus();
                }
            })">
                <flux:date-picker wire:model.live="form.sale_date" label="Date *" required />
                <flux:select wire:model.live="form.client_id" label="Client *" required variant="listbox" searchable>
                    <x-slot name="placeholder">-- Choisir un client --</x-slot>
                    @foreach($clients as $id => $name)
                        <flux:select.option value="{{ $id }}">{{ $name }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>

            <flux:card>
                <x-slot name="header">
                    <div class="flex justify-between items-center w-full">
                        <flux:heading size="sm">Produits / Services</flux:heading>
                        <flux:button size="sm" variant="ghost" wire:click="addItem" icon="plus">Ajouter une ligne</flux:button>
                    </div>
                </x-slot>

                <div class="overflow-x-auto min-h-[200px]">
                    <table class="min-w-full divide-y divide-zinc-200">
                        <thead>
                            <tr class="font-mono uppercase text-xs text-left">
                                <th class="px-2 py-2">Produit</th>
                                <th class="px-2 py-2 w-32">Quantité</th>
                                <th class="px-2 py-2 w-40">Prix Unitaire</th>
                                <th class="px-2 py-2 w-40">Total</th>
                                <th class="px-2 py-2 w-10"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-100">
                            @foreach($form->items as $idx => $item)
                                @if(!isset($item['_delete']))
                                    <tr wire:key="item-{{ $idx }}">
                                        <td class="px-2 py-2">
                                            <flux:select wire:model.live="form.items.{{ $idx }}.product_id" size="sm" required searchable>
                                                <x-slot name="placeholder">Choisir produit</x-slot>
                                                @foreach($products as $product)
                                                    <flux:select.option value="{{ (string) $product->id }}">{{ $product->name }}</flux:select.option>
                                                @endforeach
                                            </flux:select>
                                        </td>
                                        <td class="px-2 py-2">
                                            <div class="flex items-center gap-2">
                                                <flux:input wire:model.live.debounce.300ms="form.items.{{ $idx }}.quantity" type="number" step="any" size="sm" class="flex-1" />
                                            </div>
                                        </td>
                                        <td class="px-2 py-2">
                                            <flux:input wire:model.live.debounce.300ms="form.items.{{ $idx }}.unit_price" type="number" step="any" size="sm" />
                                        </td>
                                        <td class="px-2 py-2">
                                            <div class="text-sm font-mono mt-2">
                                                {{ number_format((float)($item['total_price'] ?? 0), 0, '', ' ') }}
                                            </div>
                                        </td>
                                        <td class="px-2 py-2">
                                            <flux:button size="xs" variant="danger" icon="trash" wire:click="removeItem({{ $idx }})" />
                                        </td>
                                    </tr>
                                @endif
                            @endforeach
                        </tbody>
                        <tfoot>
                            @if(!empty(array_filter($form->items, fn($i) => !isset($i['_delete']))))
                                <tr>
                                    <td colspan="5" class="px-2 py-4">
                                        <flux:button size="sm" variant="ghost" wire:click="addItem" icon="plus" class="w-full justify-start">
                                            Ajouter un autre produit
                                        </flux:button>
                                    </td>
                                </tr>
                            @endif
                        </tfoot>
                    </table>
                </div>
                @if(empty(array_filter($form->items, fn($i) => !isset($i['_delete']))))
                    <div class="text-center py-4 text-zinc-500 text-sm italic">Aucun produit ajouté</div>
                    <div class="flex justify-center pb-4">
                        <flux:button size="sm" variant="outline" wire:click="addItem" icon="plus">
                            Ajouter un produit
                        </flux:button>
                    </div>
                @endif
            </flux:card>

            <div class="flex justify-between items-center bg-zinc-50 p-4 rounded-lg">
                <div class="text-sm font-bold uppercase">Total Global</div>
                <div class="text-xl font-bold font-mono">{{ number_format($form->sale_total, 0, '', ' ') }} FCFA</div>
            </div>

            <div class="flex justify-end gap-2">
                <flux:button variant="ghost" wire:click="$set('showModal', false)">Annuler</flux:button>
                <flux:button type="submit" variant="primary">Enregistrer</flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- Modal Confirmation --}}
    <flux:modal wire:model="showConfirmModal" class="max-w-md">
        <div class="space-y-4">
            <flux:heading size="lg">Confirmer l'enregistrement</flux:heading>
            <div class="space-y-2">
                @foreach($confirmData as $label => $val)
                    <div class="flex justify-between border-b border-zinc-100 pb-1">
                        <span class="text-sm text-zinc-500">{{ $label }}</span>
                        <span class="text-sm font-medium">{{ $val }}</span>
                    </div>
                @endforeach
            </div>
            <div class="flex gap-2 justify-end">
                <flux:button variant="ghost" wire:click="$set('showConfirmModal', false)">Retour</flux:button>
                <flux:button variant="primary" wire:click="save">Confirmer et enregistrer</flux:button>
            </div>
        </div>
    </flux:modal>

    {{-- Modal Détails --}}
    <flux:modal wire:model="showDetailsModal" class="min-w-[40rem] lg:min-w-[50rem]">
        @if($detailSale)
            <div class="space-y-6">
                <div class="flex justify-between items-start">
                    <div class="flex items-center gap-4">
                        <img src="{{ asset($org['logo']) }}" class="h-16 w-auto" alt="Logo">
                        <div>
                            <flux:heading size="xl">{{ $detailSale->code }}</flux:heading>
                            <flux:subheading>Facture Proforma - Date: {{ $detailSale->sale_date?->format('d/m/Y') }}</flux:subheading>
                        </div>
                    </div>
                    <img src="{{ $qrUrl }}" class="h-24 w-24" alt="QR">
                </div>

                <div class="grid grid-cols-2 gap-8 border-y border-zinc-100 py-4">
                    <div>
                        <div class="text-xs font-bold text-zinc-400 uppercase mb-2">De:</div>
                        <div class="text-sm font-bold">{{ $org['name'] }}</div>
                        <div class="text-sm text-zinc-600">{{ $org['address'] }}</div>
                        <div class="text-sm text-zinc-600">Tél: {{ $org['tel'] }}</div>
                    </div>
                    <div>
                        <div class="text-xs font-bold text-zinc-400 uppercase mb-2">À:</div>
                        <div class="text-sm font-bold">{{ $customer['name'] }}</div>
                        <div class="text-sm text-zinc-600">{{ $customer['address'] }}</div>
                        <div class="text-sm text-zinc-600">Contact: {{ $customer['contact'] }}</div>
                    </div>
                </div>

                <table class="w-full text-left">
                    <thead>
                        <tr class="text-xs font-bold text-zinc-500 uppercase border-b border-zinc-200">
                            <th class="py-2">Description</th>
                            <th class="py-2 text-right">Quantité</th>
                            <th class="py-2 text-right">PU</th>
                            <th class="py-2 text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100">
                        @foreach($detailItems as $it)
                            <tr class="text-sm">
                                <td class="py-2 font-medium">{{ $it['product'] }}</td>
                                <td class="py-2 text-right">{{ number_format($it['quantity'], 0, '', ' ') }}</td>
                                <td class="py-2 text-right">{{ number_format($it['unit_price'], 0, '', ' ') }}</td>
                                <td class="py-2 text-right font-mono">{{ number_format($it['total'], 0, '', ' ') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="border-t-2 border-zinc-200 font-bold">
                            <td colspan="3" class="py-3 text-right">MONTANT TOTAL</td>
                            <td class="py-3 text-right font-mono text-lg text-primary-600">{{ number_format($detailSale->sale_total, 0, '', ' ') }} FCFA</td>
                        </tr>
                    </tfoot>
                </table>

                <div class="flex justify-end gap-2">
                    <flux:button variant="ghost" wire:click="$set('showDetailsModal', false)">Fermer</flux:button>
                    <flux:button variant="primary" icon="printer" wire:click="printProforma('{{ $detailSale->uuid }}')">Imprimer</flux:button>
                </div>
            </div>
        @endif
    </flux:modal>

    {{-- Modals de suppression --}}
    <flux:modal wire:model="showDeleteModal" class="max-w-md">
        <div class="space-y-4">
            <flux:heading size="lg">Confirmer la suppression</flux:heading>
            <p class="text-sm text-zinc-600">Êtes-vous sûr de vouloir supprimer cette facture proforma ? Cette action est irréversible.</p>
            <div class="flex gap-2 justify-end">
                <flux:button variant="ghost" wire:click="$set('showDeleteModal', false)">Annuler</flux:button>
                <flux:button variant="danger" wire:click="delete">Supprimer définitivement</flux:button>
            </div>
        </div>
    </flux:modal>

    <flux:modal wire:model="showBulkDeleteModal" class="max-w-md">
        <div class="space-y-4">
            <flux:heading size="lg">Suppression groupée</flux:heading>
            <p class="text-sm text-zinc-600">Voulez-vous supprimer les {{ count($selected) }} proformas sélectionnées ?</p>
            <div class="flex gap-2 justify-end">
                <flux:button variant="ghost" wire:click="$set('showBulkDeleteModal', false)">Annuler</flux:button>
                <flux:button variant="danger" wire:click="bulkDelete">Tout supprimer</flux:button>
            </div>
        </div>
    </flux:modal>
    </div>
</div>
