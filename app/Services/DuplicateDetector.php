<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Contact;
use App\Models\Lead;
use Illuminate\Support\Collection;

class DuplicateDetector
{
    public function contacts(array $data, ?int $ignoreId = null): Collection
    {
        $email = $this->normalizeEmail($data['email'] ?? null);
        $phones = $this->phones($data);
        $firstName = trim((string) ($data['first_name'] ?? ''));
        $lastName = trim((string) ($data['last_name'] ?? ''));

        if (! $email && ! $phones && ! $firstName) {
            return collect();
        }

        return Contact::query()
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->where(function ($query) use ($email, $phones, $firstName, $lastName) {
                if ($email) {
                    $query->orWhereRaw('LOWER(email) = ?', [$email]);
                }

                foreach ($phones as $phone) {
                    $query->orWhere('phone', 'like', '%'.$phone.'%')
                        ->orWhere('mobile', 'like', '%'.$phone.'%')
                        ->orWhere('whatsapp', 'like', '%'.$phone.'%');
                }

                if ($firstName && $lastName) {
                    $query->orWhere(function ($name) use ($firstName, $lastName) {
                        $name->whereRaw('LOWER(first_name) = ?', [mb_strtolower($firstName)])
                            ->whereRaw('LOWER(last_name) = ?', [mb_strtolower($lastName)]);
                    });
                }
            })
            ->limit(5)
            ->get()
            ->map(fn (Contact $contact) => [
                'id' => $contact->id,
                'label' => $contact->fullName(),
                'reason' => $this->contactReason($contact, $email, $phones),
                'url' => route('contacts.show', $contact),
            ]);
    }

    public function companies(array $data, ?int $ignoreId = null): Collection
    {
        $name = trim((string) ($data['name'] ?? ''));
        $email = $this->normalizeEmail($data['email'] ?? null);
        $phone = $this->normalizePhone($data['phone'] ?? null);
        $taxNumber = trim((string) ($data['tax_number'] ?? ''));

        if ($name === '' && ! $email && ! $phone && ! $taxNumber) {
            return collect();
        }

        return Company::query()
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->where(function ($query) use ($name, $email, $phone, $taxNumber) {
                if ($name !== '') {
                    $query->orWhereRaw('LOWER(name) = ?', [mb_strtolower($name)]);
                }
                if ($email) {
                    $query->orWhereRaw('LOWER(email) = ?', [$email]);
                }
                if ($phone) {
                    $query->orWhere('phone', 'like', '%'.$phone.'%');
                }
                if ($taxNumber !== '') {
                    $query->orWhere('tax_number', $taxNumber);
                }
            })
            ->limit(5)
            ->get()
            ->map(fn (Company $company) => [
                'id' => $company->id,
                'label' => $company->name,
                'reason' => __('crm.duplicates.same_company'),
                'url' => route('companies.show', $company),
            ]);
    }

    public function leads(array $data, ?int $ignoreId = null): Collection
    {
        $email = $this->normalizeEmail($data['email'] ?? null);
        $phone = $this->normalizePhone($data['phone'] ?? null);
        $name = trim((string) ($data['name'] ?? ''));

        if (! $email && ! $phone && $name === '') {
            return collect();
        }

        return Lead::query()
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->where(function ($query) use ($email, $phone, $name) {
                if ($email) {
                    $query->orWhereRaw('LOWER(email) = ?', [$email]);
                }
                if ($phone) {
                    $query->orWhere('phone', 'like', '%'.$phone.'%');
                }
                if ($name !== '') {
                    $query->orWhereRaw('LOWER(name) = ?', [mb_strtolower($name)]);
                }
            })
            ->limit(5)
            ->get()
            ->map(fn (Lead $lead) => [
                'id' => $lead->id,
                'label' => $lead->name,
                'reason' => __('crm.duplicates.same_lead'),
                'url' => route('leads.show', $lead),
            ]);
    }

    protected function contactReason(Contact $contact, ?string $email, array $phones): string
    {
        if ($email && strtolower((string) $contact->email) === $email) {
            return __('crm.duplicates.same_email');
        }

        foreach ($phones as $phone) {
            foreach ([$contact->phone, $contact->mobile, $contact->whatsapp] as $value) {
                if ($value && str_contains((string) $value, $phone)) {
                    return __('crm.duplicates.same_phone');
                }
            }
        }

        return __('crm.duplicates.same_name');
    }

    protected function phones(array $data): array
    {
        return collect([$data['phone'] ?? null, $data['mobile'] ?? null, $data['whatsapp'] ?? null])
            ->map(fn ($value) => $this->normalizePhone($value))
            ->filter(fn ($value) => $value && strlen($value) >= 7)
            ->unique()
            ->values()
            ->all();
    }

    public function normalizePhone($value): ?string
    {
        if (! $value) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', (string) $value);

        return $digits !== '' ? $digits : null;
    }

    public function normalizeEmail($value): ?string
    {
        $value = trim((string) $value);

        return $value !== '' ? mb_strtolower($value) : null;
    }
}
