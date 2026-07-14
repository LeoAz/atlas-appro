<?php

namespace Tests\Feature\Livewire\Sale;

use App\Models\Exploitation\Client;
use App\Models\Sale\Sale;
use App\Models\Administration\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Volt\Volt;
use Tests\TestCase;

class LoadingSalesTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_can_validate_client_id_as_integer()
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $client = Client::factory()->create();

        Volt::test('sale.loading-sales')
            ->set('form.sale_date', now()->toDateString())
            ->set('form.client_id', $client->id)
            ->call('confirmSave')
            ->assertHasNoErrors(['form.client_id']);
    }

    /** @test */
    public function it_fails_validation_if_client_id_is_missing()
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        Volt::test('sale.loading-sales')
            ->set('form.sale_date', now()->toDateString())
            ->set('form.client_id', '')
            ->call('save')
            ->assertHasErrors(['form.client_id']);
    }

    /** @test */
    public function it_fails_validation_on_confirm_save_if_client_id_is_missing()
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        Volt::test('sale.loading-sales')
            ->set('form.sale_date', now()->toDateString())
            ->set('form.client_id', null)
            ->call('confirmSave')
            ->assertHasErrors(['form.client_id']);
    }
}
