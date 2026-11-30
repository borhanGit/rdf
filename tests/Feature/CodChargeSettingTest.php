<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CodChargeSettingTest extends TestCase
{
    use RefreshDatabase;

    public function test_cod_charges_persist_through_settings_form(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->post(route('admin.settings.payments.update'), [
                'site_name' => 'My Store',
                'currency' => 'USD',
                'payment_methods' => ['cod'],
                'cod_charge_inside' => 80,
                'cod_charge_outside' => 120,
            ]);

        $this->assertSame('80', Setting::get('cod_charge_inside'));
        $this->assertSame('120', Setting::get('cod_charge_outside'));
        $this->assertSame('cod', Setting::get('payment_methods'));
    }
}
