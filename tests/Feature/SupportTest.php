<?php

use App\Models\KbArticle;
use App\Models\School;
use App\Models\SupportTicket;
use App\Models\User;

it('tiket bantuan terisolasi per pembuat dan sekolah, serta artikel internal hanya untuk admin', function () {
    $schoolA = School::factory()->active()->create();
    $schoolB = School::factory()->active()->create();

    $adminA = User::factory()->create();
    $schoolA->members()->create(['user_id' => $adminA->id, 'role' => 'admin']);

    $s1 = User::factory()->create();
    $schoolA->members()->create(['user_id' => $s1->id, 'role' => 'student', 'nis' => '70001']);

    $s2 = User::factory()->create();
    $schoolA->members()->create(['user_id' => $s2->id, 'role' => 'student', 'nis' => '70002']);

    $adminB = User::factory()->create();
    $schoolB->members()->create(['user_id' => $adminB->id, 'role' => 'admin']);

    $this->actingAs($s1)->post(route('school.support.tickets.store'), [
        'category' => 'login', 'priority' => 'high', 'subject' => 'Lupa PIN', 'description' => 'Mohon bantuan.',
    ])->assertSessionHasNoErrors();

    $ticket = SupportTicket::withoutGlobalScopes()->first();

    // Siswa lain tidak bisa mengomentari tiket s1
    $this->flushSession();
    $this->actingAs($s2)->post(route('school.support.tickets.comment', $ticket->id), ['body' => 'Intip'])->assertForbidden();

    // Admin sekolah B tidak bisa melihat/mengubah tiket sekolah A
    $this->flushSession();
    $this->actingAs($adminB)->patch(route('school.support.tickets.status', $ticket->id), ['status' => 'resolved'])->assertNotFound();

    // Admin sekolah A merespons & menyelesaikan tiket -> SLA tercatat
    $this->flushSession();
    $this->actingAs($adminA)->post(route('school.support.tickets.comment', $ticket->id), ['body' => 'Sedang dicek'])->assertSessionHasNoErrors();
    $this->actingAs($adminA)->patch(route('school.support.tickets.status', $ticket->id), ['status' => 'resolved'])->assertSessionHasNoErrors();

    expect($ticket->fresh()->first_responded_at)->not->toBeNull()
        ->and($ticket->fresh()->resolved_at)->not->toBeNull();

    // KB internal hanya terlihat admin
    $this->actingAs($adminA)->post(route('school.support.kb.store'), [
        'visibility' => 'internal', 'category' => 'SOP', 'title' => 'SOP Admin', 'body' => 'Khusus admin',
    ])->assertSessionHasNoErrors();

    $this->flushSession();
    $this->actingAs($s1)->get(route('school.support.index'))
        ->assertOk()
        ->assertInertia(fn ($p) => $p->has('articles', 0));
});
