<?php

namespace Tests\Feature;

use App\Livewire\Companies\Form as CompanyForm;
use App\Livewire\Contacts\Form as ContactForm;
use App\Livewire\Leads\Index as LeadsIndex;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Contact;
use App\Models\CustomField;
use App\Models\Deal;
use App\Models\Lead;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\CreatesTenant;
use Tests\TestCase;

class CrmCoreTest extends TestCase
{
    use CreatesTenant, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = $this->makeTenant();
        $this->user = $this->makeUser($this->tenant, 'owner', 'owner@test.test');
        app(TenantContext::class)->set($this->tenant);
        $this->actingAs($this->user);
    }

    public function test_a_contact_can_be_created_from_the_form(): void
    {
        Livewire::test(ContactForm::class)
            ->set('first_name', 'أحمد')
            ->set('last_name', 'محمود')
            ->set('email', 'ahmed@example.test')
            ->set('phone', '01001234567')
            ->set('owner_id', $this->user->id)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('contacts', [
            'tenant_id' => $this->tenant->id,
            'first_name' => 'أحمد',
            'email' => 'ahmed@example.test',
        ]);
    }

    public function test_duplicate_contacts_are_flagged_before_saving(): void
    {
        Contact::create([
            'tenant_id' => $this->tenant->id,
            'first_name' => 'سارة',
            'last_name' => 'عبد الله',
            'email' => 'sara@example.test',
            'owner_id' => $this->user->id,
        ]);

        $component = Livewire::test(ContactForm::class)
            ->set('first_name', 'سارة')
            ->set('last_name', 'عبد الله')
            ->set('email', 'sara@example.test')
            ->set('owner_id', $this->user->id)
            ->call('save');

        $component->assertSet('duplicates', fn ($duplicates) => count($duplicates) === 1);
        $this->assertSame(1, Contact::count());

        $component->set('duplicateAck', true)->call('save');
        $this->assertSame(2, Contact::count());
    }

    public function test_company_form_requires_a_name(): void
    {
        Livewire::test(CompanyForm::class)
            ->set('name', '')
            ->set('owner_id', $this->user->id)
            ->call('save')
            ->assertHasErrors(['name' => 'required']);
    }

    public function test_a_company_can_be_created_with_custom_fields(): void
    {
        CustomField::create([
            'tenant_id' => $this->tenant->id,
            'entity' => 'company',
            'key' => 'branches',
            'label_ar' => 'عدد الفروع',
            'label_en' => 'Branches',
            'type' => 'number',
        ]);

        Livewire::test(CompanyForm::class)
            ->set('name', 'شركة النور')
            ->set('owner_id', $this->user->id)
            ->set('custom.branches', '12')
            ->call('save')
            ->assertHasNoErrors();

        $company = Company::where('name', 'شركة النور')->first();
        $this->assertNotNull($company);
        $this->assertDatabaseHas('custom_field_values', [
            'entity_type' => 'company',
            'entity_id' => $company->id,
            'value' => '12',
        ]);
    }

    public function test_creating_a_record_writes_an_audit_entry_with_field_diff(): void
    {
        $company = Company::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'شركة التدقيق',
            'owner_id' => $this->user->id,
        ]);

        $company->update(['name' => 'شركة التدقيق المحدودة']);

        $audits = AuditLog::where('auditable_type', 'company')->where('auditable_id', $company->id)->get();

        $this->assertTrue($audits->contains('event', 'created'));
        $updated = $audits->firstWhere('event', 'updated');
        $this->assertNotNull($updated);
        $this->assertSame('شركة التدقيق', $updated->old_values['name']);
        $this->assertSame('شركة التدقيق المحدودة', $updated->new_values['name']);
        $this->assertSame($this->user->id, $updated->user_id);
    }

    public function test_a_lead_can_be_converted_into_company_contact_and_deal(): void
    {
        $lead = Lead::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'خالد منصور',
            'company_name' => 'شركة المستقبل',
            'email' => 'khaled@example.test',
            'phone' => '01112223334',
            'status' => 'qualified',
            'value' => 150000,
            'owner_id' => $this->user->id,
        ]);

        Livewire::test(LeadsIndex::class)->call('convert', $lead->id);

        $lead->refresh();
        $this->assertSame('converted', $lead->status);
        $this->assertNotNull($lead->converted_deal_id);

        $deal = Deal::find($lead->converted_deal_id);
        $this->assertSame('شركة المستقبل', $deal->title);
        $this->assertEquals(150000, $deal->value);
        $this->assertSame('open', $deal->status);
        $this->assertDatabaseHas('companies', ['name' => 'شركة المستقبل']);
        $this->assertDatabaseHas('contacts', ['email' => 'khaled@example.test']);
    }

    public function test_contact_index_search_filters_results(): void
    {
        Contact::create(['tenant_id' => $this->tenant->id, 'first_name' => 'منى', 'email' => 'mona@example.test', 'owner_id' => $this->user->id]);
        Contact::create(['tenant_id' => $this->tenant->id, 'first_name' => 'كريم', 'email' => 'karim@example.test', 'owner_id' => $this->user->id]);

        Livewire::test(\App\Livewire\Contacts\Index::class)
            ->set('search', 'mona')
            ->assertSee('منى')
            ->assertDontSee('كريم');
    }
}
