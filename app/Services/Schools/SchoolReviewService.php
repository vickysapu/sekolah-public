<?php

namespace App\Services\Schools;

use App\Models\School;
use App\Models\SchoolMember;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SchoolReviewService
{
    /** aksi => status asal yang boleh, dan status tujuan */
    public const ACTIONS = [
        'review' => ['from' => ['submitted'], 'to' => 'under_review'],
        'approve' => ['from' => ['under_review'], 'to' => 'active'],
        'revise' => ['from' => ['under_review'], 'to' => 'revision_required'],
        'reject' => ['from' => ['submitted', 'under_review'], 'to' => 'rejected'],
        'suspend' => ['from' => ['active'], 'to' => 'suspended'],
        'reactivate' => ['from' => ['suspended'], 'to' => 'active'],
    ];

    public function availableActions(School $school): array
    {
        return collect(self::ACTIONS)
            ->filter(fn ($a) => in_array($school->status, $a['from'], true))
            ->keys()
            ->values()
            ->all();
    }

    public function transition(School $school, string $action, ?string $note, User $by): School
    {
        return DB::transaction(function () use ($school, $action, $note, $by) {
            // kunci baris agar dua klik/dua admin bersamaan tidak menimpa satu sama lain
            $school = School::whereKey($school->id)->lockForUpdate()->firstOrFail();
            $rule = self::ACTIONS[$action] ?? null;

            if (! $rule || ! in_array($school->status, $rule['from'], true)) {
                throw ValidationException::withMessages(['action' => 'Perubahan status tidak diizinkan dari status saat ini.']);
            }

            $from = $school->status;
            $school->status = $rule['to'];
            $profile = $school->profile ?? [];
            $profile['review'] = [
                'action' => $action,
                'note' => $note,
                'by' => $by->id,
                'at' => now()->toIso8601String(),
            ];
            $school->profile = $profile;
            $school->save();

            \App\Services\AuditLogger::record('school.'.$action, $school, ['from' => $from, 'to' => $rule['to']], $school->id);

            if ($action === 'approve') {
                $this->activatePendingMembers($school);
            }

            return $school;
        });
    }

    protected function activatePendingMembers(School $school): void
    {
        $members = SchoolMember::where('school_id', $school->id)->where('status', 'pending')->get();

        User::whereIn('id', $members->pluck('user_id'))->where('status', 'pending')->update(['status' => 'active']);
        SchoolMember::whereIn('id', $members->pluck('id'))->update(['status' => 'active']);
    }
}