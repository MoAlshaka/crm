<?php

namespace Tests\Feature;

use App\Livewire\Settings\WhatsApp as WhatsAppSettings;
use App\Models\Channel;
use App\Models\ChannelCredential;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Livewire\Livewire;
use Tests\Concerns\CreatesTenant;
use Tests\TestCase;

class WhatsAppSettingsTest extends TestCase
{
    use CreatesTenant, RefreshDatabase;

    protected Tenant $tenant;

    protected User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = $this->makeTenant();
        $this->owner = $this->makeUser($this->tenant, 'owner', 'wa-settings@test.test');
        app(TenantContext::class)->set($this->tenant);
    }

    public function test_saving_the_channel_generates_a_verify_token_and_encrypts_the_access_token(): void
    {
        Livewire::actingAs($this->owner)
            ->test(WhatsAppSettings::class)
            ->set('display_phone', '+201000000000')
            ->set('phone_number_id', '111222333')
            ->set('access_token', 'EAAG-secret-token')
            ->set('status', 'connected')
            ->set('countryCode', 'EG')
            ->call('save')
            ->assertHasNoErrors();

        $channel = Channel::query()->first();

        $this->assertNotNull($channel);
        $this->assertSame('111222333', $channel->phone_number_id);
        $this->assertSame('connected', $channel->status->value);
        $this->assertSame(40, strlen(str_replace('wa_', '', $channel->verify_token)));

        $credential = ChannelCredential::query()->where('channel_id', $channel->id)->first();
        $this->assertNotNull($credential);
        $this->assertSame('EAAG-secret-token', Crypt::decryptString($credential->encrypted_access_token));
        $this->assertStringNotContainsString('EAAG-secret-token', $credential->encrypted_access_token);
    }

    public function test_the_behaviour_toggles_are_stored_on_the_tenant(): void
    {
        Livewire::actingAs($this->owner)
            ->test(WhatsAppSettings::class)
            ->set('autoCreateContact', false)
            ->set('autoCreateLead', true)
            ->set('allowNegativeStock', true)
            ->set('countryCode', 'SA')
            ->call('save')
            ->assertHasNoErrors();

        $settings = $this->tenant->fresh()->settings;

        $this->assertFalse($settings['whatsapp']['auto_create_contact']);
        $this->assertTrue($settings['whatsapp']['auto_create_lead']);
        $this->assertSame('SA', $settings['whatsapp']['country_code']);
        $this->assertTrue($settings['inventory']['allow_negative_stock']);
    }

    public function test_a_user_without_the_permission_cannot_open_the_page(): void
    {
        $sales = $this->makeUser($this->tenant, 'sales', 'sales-wa@test.test');

        $this->actingAsTenant($sales)->get('/ar/settings/whatsapp')->assertForbidden();
    }
}
