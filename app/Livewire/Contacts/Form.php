<?php

namespace App\Livewire\Contacts;

use App\Models\Company;
use App\Models\Contact;
use App\Models\Team;
use App\Models\User;
use App\Services\CustomFieldService;
use App\Services\DuplicateDetector;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class Form extends Component
{
    public ?Contact $contact = null;

    public string $first_name = '';

    public ?string $last_name = null;

    public ?string $job_title = null;

    public ?int $company_id = null;

    public ?string $email = null;

    public ?string $phone = null;

    public ?string $mobile = null;

    public ?string $whatsapp = null;

    public ?string $linkedin = null;

    public ?string $address = null;

    public ?string $city = null;

    public ?string $country = null;

    public ?string $birthdate = null;

    public ?string $source = null;

    public string $status = 'active';

    public ?int $owner_id = null;

    public ?int $team_id = null;

    public bool $do_not_email = false;

    public ?string $notes = null;

    public array $custom = [];

    public array $duplicates = [];

    public bool $duplicateAck = false;

    public function mount(?Contact $contact = null): void
    {
        if ($contact && $contact->exists) {
            $this->contact = $contact;
            $this->fill($contact->only([
                'first_name', 'last_name', 'job_title', 'company_id', 'email', 'phone', 'mobile',
                'whatsapp', 'linkedin', 'address', 'city', 'country', 'source', 'status',
                'owner_id', 'team_id', 'do_not_email', 'notes',
            ]));
            $this->birthdate = $contact->birthdate?->format('Y-m-d');
            $this->custom = app(CustomFieldService::class)->values($contact, 'contact');
        } else {
            $this->owner_id = Auth::id();
        }
    }

    protected function rules(): array
    {
        return array_merge([
            'first_name' => ['required', 'string', 'max:120'],
            'last_name' => ['nullable', 'string', 'max:120'],
            'job_title' => ['nullable', 'string', 'max:120'],
            'company_id' => ['nullable', 'exists:companies,id'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:40'],
            'mobile' => ['nullable', 'string', 'max:40'],
            'whatsapp' => ['nullable', 'string', 'max:40'],
            'linkedin' => ['nullable', 'string', 'max:200'],
            'address' => ['nullable', 'string', 'max:200'],
            'city' => ['nullable', 'string', 'max:80'],
            'country' => ['nullable', 'string', 'max:80'],
            'birthdate' => ['nullable', 'date'],
            'source' => ['nullable', 'string', 'max:40'],
            'status' => ['required', 'in:active,inactive'],
            'owner_id' => ['required', 'exists:users,id'],
            'team_id' => ['nullable', 'exists:teams,id'],
            'do_not_email' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ], app(CustomFieldService::class)->rules('contact'));
    }

    public function save(DuplicateDetector $detector): void
    {
        $this->validate();

        if (! $this->duplicateAck) {
            $matches = $detector->contacts([
                'email' => $this->email,
                'phone' => $this->phone,
                'mobile' => $this->mobile,
                'whatsapp' => $this->whatsapp,
                'first_name' => $this->first_name,
                'last_name' => $this->last_name,
            ], $this->contact?->id);

            if ($matches->isNotEmpty()) {
                $this->duplicates = $matches->all();

                return;
            }
        }

        $data = [
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'job_title' => $this->job_title,
            'company_id' => $this->company_id,
            'email' => $this->email,
            'phone' => $this->phone,
            'mobile' => $this->mobile,
            'whatsapp' => $this->whatsapp,
            'linkedin' => $this->linkedin,
            'address' => $this->address,
            'city' => $this->city,
            'country' => $this->country,
            'birthdate' => $this->birthdate ?: null,
            'source' => $this->source,
            'status' => $this->status,
            'owner_id' => $this->owner_id,
            'team_id' => $this->team_id,
            'do_not_email' => $this->do_not_email,
            'notes' => $this->notes,
        ];

        if ($this->contact) {
            $this->contact->update($data);
            $contact = $this->contact;
        } else {
            $contact = Contact::create($data + [
                'tenant_id' => current_tenant()->id,
                'created_by' => Auth::id(),
            ]);
        }

        app(CustomFieldService::class)->save($contact, 'contact', $this->custom);

        session()->flash('status', __('crm.common.saved_success'));
        $this->redirectRoute('contacts.show', ['contact' => $contact->id]);
    }

    public function render()
    {
        return view('livewire.contacts.form', [
            'companies' => Company::query()->orderBy('name')->get(),
            'users' => User::query()->orderBy('name')->get(),
            'teams' => Team::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }
}
