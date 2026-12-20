<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\ContactResource;
use App\Models\Contact;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ContactController
{
    public function index(Request $request): AnonymousResourceCollection
    {
        abort_unless($request->user()?->can('contacts.view'), 403);

        $query = Contact::query()->with('company');

        if ($search = trim((string) $request->query('search'))) {
            $query->where(function ($builder) use ($search) {
                $builder->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('whatsapp', 'like', "%{$search}%");
            });
        }

        return ContactResource::collection($query->latest('id')->paginate(min((int) $request->integer('per_page', 25) ?: 25, 100)));
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()?->can('contacts.create'), 403);

        $tenantId = app(TenantContext::class)->id();

        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:120'],
            'last_name' => ['nullable', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:40'],
            'whatsapp' => ['nullable', 'string', 'max:40'],
            'mobile' => ['nullable', 'string', 'max:40'],
            'company_id' => ['nullable', 'integer'],
            'source' => ['nullable', 'string', 'max:40'],
            'notes' => ['nullable', 'string'],
        ]);

        $contact = Contact::query()->create($data + [
            'tenant_id' => $tenantId,
            'status' => 'active',
            'source' => $data['source'] ?? 'api',
            'created_by' => $request->user()?->id,
        ]);

        return (new ContactResource($contact))->response()->setStatusCode(201);
    }
}
