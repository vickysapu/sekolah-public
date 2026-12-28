<?php

namespace App\Services\Ai;

use App\Models\AiAssistantLog;
use App\Models\ClassroomEnrollment;
use App\Models\FeatureFlag;
use App\Models\LearningMaterial;
use App\Models\LibraryBook;
use App\Models\SchoolMember;
use App\Support\Tenant;
use Illuminate\Validation\ValidationException;

class AiAssistantService
{
    public const DISCLAIMER = 'Asisten belajar hanya mencari di materi sekolah yang diizinkan, dapat keliru, dan tidak menggantikan guru.';

    public function ask(SchoolMember $member, string $rawPrompt): AiAssistantLog
    {
        if (! FeatureFlag::isEnabled('ai_assistant', Tenant::id())) {
            throw ValidationException::withMessages(['prompt' => 'Asisten belajar belum diaktifkan untuk sekolah ini.']);
        }

        $sanitized = mb_substr(trim(strip_tags($rawPrompt)), 0, 500);
        if ($sanitized === '') {
            throw ValidationException::withMessages(['prompt' => 'Tulis pertanyaan terlebih dahulu.']);
        }

        $sources = $this->retrieveAuthorizedSources($member, $sanitized);

        // Belum ada penyedia LLM: hanya pencarian lokal, tidak ada data yang dikirim keluar.
        $response = $sources
            ? 'Penjelasan otomatis belum tersedia. Materi berikut cocok dengan pertanyaan Anda.'
            : 'Belum ada materi terbit yang cocok. Coba kata kunci lain atau tanyakan kepada guru.';

        return AiAssistantLog::create([
            'member_id' => $member->id,
            'prompt_sanitized' => $sanitized,
            'retrieved_sources' => $sources,
            'response_text' => $response,
            'provider_status' => 'local_retrieval_only',
        ]);
    }

    protected function retrieveAuthorizedSources(SchoolMember $member, string $query): array
    {
        $keywords = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($query), -1, PREG_SPLIT_NO_EMPTY);
        $keywords = array_slice(array_values(array_unique(array_filter($keywords, fn ($w) => mb_strlen($w) >= 3))), 0, 8);
        if (! $keywords) {
            return [];
        }

        $matches = fn (array $columns) => function ($q) use ($columns, $keywords) {
            foreach ($keywords as $word) {
                foreach ($columns as $column) {
                    $q->orWhere($column, 'like', "%{$word}%"); // kata hanya huruf/angka
                }
            }
        };

        $materials = LearningMaterial::where('status', 'published')->where($matches(['title', 'topic']));

        if ($member->role === 'student') {
            $classIds = ClassroomEnrollment::where('student_member_id', $member->id)
                ->where('status', 'active')->pluck('classroom_id')->all();

            $materials->where(fn ($q) => $q->whereNull('publish_at')->orWhere('publish_at', '<=', now()))
                ->whereHas('classSubject', fn ($cs) => $cs->whereIn('classroom_id', $classIds ?: [-1]));
        } elseif ($member->role === 'teacher') {
            $materials->whereHas('classSubject', fn ($cs) => $cs->where('teacher_member_id', $member->id));
        }

        $books = LibraryBook::where('status', 'published')->where($matches(['title', 'category']));

        return $materials->orderByDesc('id')->limit(5)->get(['id', 'title'])
            ->map(fn ($m) => ['type' => 'Materi', 'id' => $m->id, 'title' => $m->title])
            ->toBase()
            ->concat($books->orderByDesc('id')->limit(5)->get(['id', 'title'])
                ->map(fn ($b) => ['type' => 'Buku', 'id' => $b->id, 'title' => $b->title])->toBase())
            ->take(5)->values()->all();
    }
}
