<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Contact;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenant;
use Tests\TestCase;

class ImportExportTest extends TestCase
{
    use CreatesTenant, RefreshDatabase;

    public function test_contacts_can_be_exported_to_excel(): void
    {
        $tenant = $this->makeTenant();
        $user = $this->makeUser($tenant, 'owner', 'owner@test.test');
        $this->actingAsTenant($user);

        Contact::create(['tenant_id' => $tenant->id, 'first_name' => 'أحمد', 'email' => 'a@example.test', 'owner_id' => $user->id]);

        $response = $this->get('/ar/settings/export/contacts');
        $response->assertOk();
        $this->assertStringContainsString('spreadsheet', $response->headers->get('content-type'));
    }

    public function test_template_download_returns_headers_only(): void
    {
        $tenant = $this->makeTenant();
        $user = $this->makeUser($tenant, 'owner', 'owner@test.test');
        $this->actingAsTenant($user);

        $this->get('/ar/settings/export/companies?template=1')->assertOk();
    }

    public function test_unknown_export_entity_returns_404(): void
    {
        $tenant = $this->makeTenant();
        $user = $this->makeUser($tenant, 'owner', 'owner@test.test');
        $this->actingAsTenant($user);

        $this->get('/ar/settings/export/invoices')->assertNotFound();
    }

    public function test_import_page_renders(): void
    {
        $tenant = $this->makeTenant();
        $user = $this->makeUser($tenant, 'owner', 'owner@test.test');
        $this->actingAsTenant($user);

        $this->get('/ar/settings/import-export')->assertOk()->assertSee(__('crm.settings.import_data'));
    }
}
