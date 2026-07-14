<?php

declare(strict_types=1);

namespace App\Livewire\Forms\Appro;

use App\Enums\LoadingStatus;
use App\Enums\VehicleStatus;
use App\Models\Appro\Loading;
use App\Models\Appro\Removal;
use App\Models\Operation\Compartement;
use App\Models\Exploitation\Vehicle;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Validate;
use Livewire\Form;
use Flux\Flux;
use Illuminate\Support\Facades\DB;

class LoadingForm extends Form
{
    public ?Loading $loading = null;

    #[Validate('required|date')]
    public ?string $date_loading = null;

    #[Validate('required|string|max:255')]
    public string $destination = '';

    #[Validate('required|numeric|min:0')]
    public float $quantity = 0;

    #[Validate('required|exists:vehicles,id')]
    public ?int $vehicle_id = null;

    #[Validate('required|exists:deposits,id')]
    public ?int $deposit_id = null;

    #[Validate('required|exists:products,id')]
    public ?int $product_id = null;

    #[Validate('required|exists:providers,id')]
    public ?int $provider_id = null;

    public function setLoading(?Loading $loading): void
    {
        $this->loading = $loading;

        if ($loading) {
            $this->fill([
                'date_loading' => $loading->date_loading->format('Y-m-d'),
                'destination' => $loading->destination,
                'quantity' => $loading->quantity,
                'vehicle_id' => $loading->vehicle_id,
                'deposit_id' => $loading->deposit_id,
                'product_id' => $loading->product_id,
                'provider_id' => $loading->provider_id,
            ]);
        } else {
            $this->reset();
            $this->date_loading = now()->format('Y-m-d');
        }
    }

    public function updated(string $property): void
    {
        if ($property === 'deposit_id') {
            $this->product_id = null;
        }
    }

    /**
     * Renvoie true si la quantité est valide.
     * Sinon lance une ValidationException avec le message formaté.
     */
    public function assertQuantityValid(): void
    {
        $available = Compartement::where('deposit_id', $this->deposit_id)
            ->where('product_id', $this->product_id)
            ->value('quantity') ?? 0;

        $delta = $this->quantity;

        if ($this->loading) {
            $delta = $delta - $this->loading->quantity;
        }

        if ($delta > $available) {
            Flux::toast(
                'Quantité saisie supérieure au stock disponible. Stock actuel : ' .
                number_format($available, 0, '', ' ') . ' L',
                variant: 'error'
            );
            throw new ValidationException(
                validator: Validator::make([], [])
            );
        }
    }

    public function store(): Loading
    {
        $validated = $this->validate();
        $this->assertQuantityValid();

        $loading = DB::transaction(function () use ($validated) {
            // Lock or create the compartment row to ensure consistent stock update
            $compartment = Compartement::query()
                ->where('deposit_id', $validated['deposit_id'])
                ->where('product_id', $validated['product_id'])
                ->lockForUpdate()
                ->first();

            if (!$compartment) {
                $compartment = Compartement::create([
                    'deposit_id' => $validated['deposit_id'],
                    'product_id' => $validated['product_id'],
                    'quantity' => 0,
                ]);
            }

            // Re-check availability inside the transaction to avoid race conditions
            $available = $compartment->quantity;
            $delta = $validated['quantity'];
            if ($this->loading) {
                $delta = $delta - $this->loading->quantity;
            }
            if ($delta > $available) {
                throw new ValidationException(validator: Validator::make([], []));
            }

            $loading = Loading::create([
                ...$validated,
                'status' => LoadingStatus::UNBILLED,
                'is_closed' => false,
            ]);

            Removal::create([
                'date_removal' => $validated['date_loading'],
                'loading_id' => $loading->id,
            ]);

            Vehicle::where('id', $validated['vehicle_id'])
                ->update(['status' => VehicleStatus::ON_TRIP]);

            // Decrement stock
            $compartment->decrement('quantity', $validated['quantity']);

            return $loading;
        });

        Flux::toast('Chargement créé avec succès', variant: 'success');

        return $loading;
    }

    public function update(): Loading
    {
        $validated = $this->validate();
        $this->assertQuantityValid();

        $updatedLoading = DB::transaction(function () use ($validated) {
            $old = $this->loading->quantity;
            $new = $validated['quantity'];

            // Lock or create the compartment row to ensure consistent stock update
            $compartment = Compartement::query()
                ->where('deposit_id', $validated['deposit_id'])
                ->where('product_id', $validated['product_id'])
                ->lockForUpdate()
                ->first();

            if (!$compartment) {
                $compartment = Compartement::create([
                    'deposit_id' => $validated['deposit_id'],
                    'product_id' => $validated['product_id'],
                    'quantity' => 0,
                ]);
            }

            // Re-check availability inside the transaction based on delta
            $available = $compartment->quantity;
            $delta = $new - $old; // additional needed compared to existing loading
            if ($delta > 0 && $delta > $available) {
                throw new ValidationException(validator: Validator::make([], []));
            }

            // Restore old then deduct new
            $compartment->increment('quantity', $old);
            $compartment->decrement('quantity', $new);

            $this->loading->update($validated);

            return $this->loading->fresh();
        });

        Flux::toast('Chargement mis à jour', variant: 'success');

        return $updatedLoading;
    }
}
