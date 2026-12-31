<?php

namespace App\Services\MasterData;

use App\Models\Vendor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;

/** Data master vendor per sekolah. */
class VendorService
{
    public function query(array $filters): Builder
    {
        $q = Vendor::query();

        if ($s = $filters['search'] ?? null) {
            $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $s).'%';
            $q->where(fn (Builder $w) => $w
                ->where('name', 'like', $like)
                ->orWhere('code', 'like', $like)
                ->orWhere('contact_person', 'like', $like)
                ->orWhere('email', 'like', $like));
        }

        if (! empty($filters['status'])) {
            $q->where('status', $filters['status']);
        }

        if (! empty($filters['category'])) {
            $q->where('category', $filters['category']);
        }

        return match ($filters['sort'] ?? 'name') {
            'newest' => $q->latest('id'),
            'oldest' => $q->oldest('id'),
            default => $q->orderBy('name'),
        };
    }

    public function rules(?Vendor $vendor = null): array
    {
        return [
            'code' => [
                'required', 'max:30', 'regex:/^[A-Za-z0-9.\-]+$/',
                Rule::unique('vendors', 'code')->where('school_id', \App\Support\Tenant::id())->ignore($vendor?->id),
            ],
            'name' => ['required', 'max:120'],
            'npwp' => ['nullable', 'max:30', 'regex:/^[0-9.\-]+$/'],
            'category' => ['nullable', 'max:60'],
            'contact_person' => ['nullable', 'max:80'],
            'email' => ['nullable', 'email:rfc', 'max:150'],
            'phone' => ['nullable', 'max:30', 'regex:/^[0-9+\-\s]+$/'],
            'address' => ['nullable', 'max:500'],
            'bank_account' => ['nullable', 'max:60'],
            'status' => ['required', Rule::in(Vendor::STATUSES)],
        ];
    }

    public function save(Vendor $vendor, array $data): Vendor
    {
        $vendor->fill([
            'code' => strtoupper(trim((string) $data['code'])),
            'name' => trim((string) $data['name']),
            'npwp' => $data['npwp'] ?? null,
            'category' => $data['category'] ?? null,
            'contact_person' => $data['contact_person'] ?? null,
            'email' => ! empty($data['email']) ? strtolower(trim($data['email'])) : null,
            'phone' => $data['phone'] ?? null,
            'address' => $data['address'] ?? null,
            'bank_account' => $data['bank_account'] ?? null,
            'status' => $data['status'] ?? 'aktif',
        ]);
        $vendor->save();

        \App\Services\AuditLogger::record($vendor->wasRecentlyCreated ? 'vendor.created' : 'vendor.updated', $vendor);

        return $vendor;
    }

    /** Vendor hanya boleh dihapus bila belum dirujuk modul lain (fase berikutnya akan menambah relasi). */
    public function delete(Vendor $vendor): void
    {
        \App\Services\AuditLogger::record('vendor.deleted', null, ['vendor' => $vendor->name, 'code' => $vendor->code]);
        $vendor->delete();
    }
}
