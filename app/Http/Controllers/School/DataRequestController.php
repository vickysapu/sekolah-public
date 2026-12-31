<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\DataRequest;
use App\Services\AuditLogger;
use App\Support\Permissions;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class DataRequestController extends Controller
{
    public function index(Request $request)
    {
        $canHandle = Permissions::route($request->attributes->get('membership'), 'school.requests.update');

        return Inertia::render('School/Requests/Index', [
            'canHandle' => $canHandle,
            'items' => DataRequest::with('user:id,name')
                ->when(! $canHandle, fn ($q) => $q->where('user_id', $request->user()->id))
                ->latest('id')->limit(100)->get()
                ->map(fn ($r) => $r->only('id', 'type', 'detail', 'status', 'response') + ['name' => $r->user->name]),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(DataRequest::TYPES)],
            'detail' => ['required', 'string', 'max:2000'],
        ]);

        $item = DataRequest::create($data + ['user_id' => $request->user()->id, 'status' => 'open']);
        AuditLogger::record('privacy.request_created', $item, ['type' => $item->type]);

        return back()->with('status', 'Permintaan dikirim.');
    }

    public function update(int $id, Request $request)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['in_progress', 'done', 'rejected'])],
            'response' => ['required', 'string', 'max:2000'],
        ]);

        $item = DataRequest::whereIn('status', ['open', 'in_progress'])->findOrFail($id);
        // Hanya mencatat keputusan. Penghapusan/ekspor data dilakukan manual sesuai kebijakan sekolah.
        $item->update($data + ['handled_by' => $request->user()->id]);
        AuditLogger::record('privacy.request_updated', $item, ['status' => $item->status]);

        return back()->with('status', 'Permintaan diperbarui.');
    }
}
