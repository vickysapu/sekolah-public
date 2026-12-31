<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\School;
use App\Models\SchoolMember;
use App\Models\WebhookEvent;
use App\Support\Tenant;
use Illuminate\Http\Request;

class SchoolApiController extends Controller
{
    public function classrooms(Request $request)
    {
        $perPage = min(max((int) $request->query('per_page', 20), 1), 100);
        $rows = Classroom::orderByDesc('year_name')->orderBy('name')
            ->paginate($perPage, ['id', 'year_name', 'name', 'grade']);

        return response()->json($rows);
    }

    public function students(Request $request)
    {
        $perPage = min(max((int) $request->query('per_page', 20), 1), 100);
        $rows = SchoolMember::where('school_id', Tenant::id())
            ->where('role', 'student')
            ->where('status', 'active')
            ->with('user:id,name')
            ->paginate($perPage, ['id', 'user_id', 'nis', 'nisn', 'status']);

        return response()->json($rows);
    }

    public function webhook(string $provider, Request $request)
    {
        $secret = config('services.webhooks.secret');
        abort_unless($secret, 503, 'Webhook secret belum dikonfigurasi.');

        $timestamp = $request->header('X-Webhook-Timestamp');
        $signature = $request->header('X-Webhook-Signature');
        $schoolId = (int) $request->header('X-School-Id');

        if (! $timestamp || ! $signature || ! $schoolId) {
            return response()->json(['error' => 'Header webhook tidak lengkap.'], 400);
        }

        if (abs(now()->timestamp - (int) $timestamp) > 300) {
            return response()->json(['error' => 'Timestamp webhook kedaluwarsa (replay protection).'], 401);
        }

        $expected = hash_hmac('sha256', $timestamp.'.'.$request->getContent(), $secret);
        if (! hash_equals($expected, $signature)) {
            return response()->json(['error' => 'Signature webhook tidak valid.'], 401);
        }

        $school = School::where('status', 'active')->findOrFail($schoolId);
        abort_unless(in_array('api.webhooks', \App\Support\Permissions::forSchool($school->id), true), 403);

        $data = $request->validate([
            'event_id' => ['required', 'string', 'max:120'],
            'event_type' => ['required', 'string', 'max:80'],
            'payload' => ['required', 'array'],
        ]);

        return Tenant::run($school->id, function () use ($provider, $data) {
            $existing = WebhookEvent::where('provider', $provider)
                ->where('event_id', $data['event_id'])
                ->first();

            if ($existing) {
                return response()->json(['status' => 'duplicate', 'event_id' => $existing->event_id]);
            }

            $event = WebhookEvent::create([
                'provider' => $provider,
                'event_id' => $data['event_id'],
                'event_type' => $data['event_type'],
                'payload' => $data['payload'],
                'status' => 'processed',
                'received_at' => now(),
            ]);

            return response()->json(['status' => 'processed', 'id' => $event->id], 201);
        });
    }
}
