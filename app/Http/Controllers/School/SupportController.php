<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\KbArticle;
use App\Models\SupportTicket;
use App\Models\SupportTicketComment;
use App\Services\AuditLogger;
use App\Support\Permissions;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class SupportController extends Controller
{
    public function index(Request $request)
    {
        $member = $request->attributes->get('membership');
        $user = $request->user();
        $canManage = Permissions::route($member, 'school.support.tickets.status');
        $q = trim((string) $request->query('q', ''));

        $tickets = SupportTicket::with(['creator:id,name', 'comments.user:id,name'])
            ->when(! $canManage, fn ($query) => $query->where('created_by_user_id', $user->id))
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            ->map(fn ($t) => [
                'id' => $t->id,
                'category' => $t->category,
                'priority' => $t->priority,
                'status' => $t->status,
                'subject' => $t->subject,
                'description' => $t->description,
                'creator_name' => $t->creator?->name,
                'created_at' => $t->created_at->toDateTimeString(),
                'comments' => $t->comments->map(fn ($c) => [
                    'id' => $c->id,
                    'author' => $c->user?->name,
                    'body' => $c->body,
                ])->values(),
            ]);

        $articles = KbArticle::where('is_published', true)
            ->where(function ($query) use ($canManage) {
                $query->where('visibility', 'public')
                    ->orWhere(fn ($sub) => $sub->where('school_id', Tenant::id())->where('visibility', 'school'));
                if ($canManage) {
                    $query->orWhere(fn ($sub) => $sub->where('school_id', Tenant::id())->where('visibility', 'internal'));
                }
            })
            ->when($q !== '', function ($query) use ($q) {
                $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $q).'%';
                $query->where(fn ($sub) => $sub->where('title', 'like', $like)->orWhere('body', 'like', $like));
            })
            ->orderByDesc('id')
            ->limit(50)
            ->get(['id', 'visibility', 'category', 'title', 'body']);

        $metrics = null;
        if ($canManage) {
            $all = SupportTicket::get(['status', 'created_at', 'first_responded_at', 'resolved_at']);
            $firstResp = $all->whereNotNull('first_responded_at')->map(fn ($t) => $t->created_at->diffInMinutes($t->first_responded_at));
            $resolved = $all->whereNotNull('resolved_at')->map(fn ($t) => $t->created_at->diffInMinutes($t->resolved_at));

            $metrics = [
                'total' => $all->count(),
                'open_count' => $all->whereIn('status', ['open', 'in_progress'])->count(),
                'avg_first_response_minutes' => $firstResp->count() ? round($firstResp->avg(), 1) : null,
                'avg_resolution_minutes' => $resolved->count() ? round($resolved->avg(), 1) : null,
            ];
        }

        return Inertia::render('School/Support/Index', [
            'canManage' => $canManage,
            'tickets' => $tickets,
            'articles' => $articles,
            'metrics' => $metrics,
            'filters' => ['q' => $q],
        ]);
    }

    public function storeTicket(Request $request)
    {
        $data = $request->validate([
            'category' => ['required', Rule::in(SupportTicket::CATEGORIES)],
            'priority' => ['required', Rule::in(SupportTicket::PRIORITIES)],
            'subject' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string', 'max:5000'],
            'device_info' => ['nullable', 'string', 'max:255'],
            'attachment' => ['nullable', 'file', 'mimes:png,jpg,jpeg,pdf,txt', 'max:5120'],
        ]);

        $path = $request->file('attachment')
            ? Storage::disk('local')->putFile('support/'.Tenant::id(), $request->file('attachment'))
            : null;

        $ticket = SupportTicket::create([
            'created_by_user_id' => $request->user()->id,
            'category' => $data['category'],
            'priority' => $data['priority'],
            'status' => 'open',
            'subject' => $data['subject'],
            'description' => $data['description'],
            'device_info' => $data['device_info'] ?? null,
            'attachment_path' => $path,
        ]);

        AuditLogger::record('support.ticket_created', $ticket, ['priority' => $ticket->priority]);

        return back()->with('status', 'Tiket bantuan berhasil dikirim.');
    }

    public function comment(int $id, Request $request)
    {
        $member = $request->attributes->get('membership');
        $canManage = Permissions::route($member, 'school.support.tickets.status');
        $ticket = SupportTicket::findOrFail($id);

        abort_unless($canManage || $ticket->created_by_user_id === $request->user()->id, 403);

        $data = $request->validate(['body' => ['required', 'string', 'max:3000']]);

        SupportTicketComment::create([
            'ticket_id' => $ticket->id,
            'user_id' => $request->user()->id,
            'body' => $data['body'],
        ]);

        if ($canManage && $ticket->first_responded_at === null) {
            $ticket->first_responded_at = now();
            $ticket->save();
        }

        return back()->with('status', 'Komentar ditambahkan.');
    }

    public function updateStatus(int $id, Request $request)
    {
        $ticket = SupportTicket::findOrFail($id);
        $data = $request->validate([
            'status' => ['required', Rule::in(SupportTicket::STATUSES)],
        ]);

        $previous = $ticket->status;
        $ticket->status = $data['status'];
        if ($data['status'] === 'resolved' && $ticket->resolved_at === null) {
            $ticket->resolved_at = now();
        }
        $ticket->save();

        AuditLogger::record('support.ticket_status_updated', $ticket, ['from' => $previous, 'to' => $ticket->status]);

        return back()->with('status', 'Status tiket diperbarui.');
    }

    public function storeArticle(Request $request)
    {
        $data = $request->validate([
            'visibility' => ['required', Rule::in(KbArticle::VISIBILITIES)],
            'category' => ['required', 'string', 'max:80'],
            'title' => ['required', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:10000'],
        ]);

        KbArticle::create([
            'school_id' => Tenant::id(),
            'visibility' => $data['visibility'],
            'category' => $data['category'],
            'title' => $data['title'],
            'body' => $data['body'],
            'is_published' => true,
            'created_by' => $request->user()->id,
        ]);

        return back()->with('status', 'Artikel panduan ditambahkan.');
    }
}
