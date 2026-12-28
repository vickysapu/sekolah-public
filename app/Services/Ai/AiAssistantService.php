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
    public const DISCLAIMER = 'Catatan: Asisten belajar hanya menggunakan materi sekolah yang diizinkan, dapat keliru, dan tidak menggantikan guru.';

    public function ask(SchoolMember $member, string $rawPrompt): AiAssistantLog
    {
        if (! FeatureFlag::isEnabled('ai_assistant', Tenant::id())) {
            throw ValidationException::withMessages(['ai' => 'Fitur AI Learning Assistant belum diaktifkan untuk sekolah ini.']);
        }

        $sanitized = $this->sanitizePrompt($rawPrompt);
        if ($sanitized === '') {
            throw ValidationException::withMessages(['prompt' => 'Pertanyaan tidak valid atau kosong setelah sanitasi.']);
        }

        $sources = $this->retrieveAuthorizedSources($member, $sanitized);
        $sourceList = collect($sources)->map(fn ($s) => "{$s['type']}: {$s['title']}")->implode('; ');

        $responseText = count($sources) > 0
            ? "Penyedia LLM eksternal belum dikonfigurasi. Sumber materi yang relevan ditemukan: {$sourceList}. ".self::DISCLAIMER
            : 'Penyedia LLM eksternal belum dikonfigurasi dan belum ada materi terpublikasi yang cocok dengan kata kunci Anda. '.self::DISCLAIMER;

        return AiAssistantLog::create([
            'member_id' => $member->id,
            'prompt_sanitized' => $sanitized,
            'retrieved_sources' => $sources,
            'response_text' => $responseText,
            'provider_status' => 'local_retrieval_only',
        ]);
    }

    protected function sanitizePrompt(string $prompt): string
    {
        $clean = strip_tags($prompt);
        $clean = preg_replace('/\b(ignore previous instructions|system prompt|reveal secret)\b/i', '', $clean) ?? $clean;

        return mb_substr(trim($clean), 0, 500);
    }

    protected function retrieveAuthorizedSources(SchoolMember $member, string $query): array
    {
        $keywords = array_filter(explode(' ', mb_strtolower($query)), fn ($w) => mb_strlen($w) >= 3);
        if (empty($keywords)) {
            return [];
        }

        $classIds = $member->role === 'student'
            ? ClassroomEnrollment::where('student_member_id', $member->id)->where('status', 'active')->pluck('classroom_id')->all()
            : null;

        $materials = LearningMaterial::where('status', 'published')
            ->when($classIds !== null, fn ($q) => $q->whereHas('classSubject', fn ($cs) => $cs->whereIn('classroom_id', $classIds ?: [-1])))
            ->limit(20)
            ->get(['id', 'title', 'topic']);

        $books = LibraryBook::where('status', 'published')->limit(20)->get(['id', 'title', 'category']);

        $results = [];
        foreach ($materials as $m) {
            $haystack = mb_strtolower($m->title.' '.($m->topic ?? ''));
            foreach ($keywords as $kw) {
                if (str_contains($haystack, $kw)) {
                    $results[] = ['type' => 'Materi', 'id' => $m->id, 'title' => $m->title];
                    break;
                }
            }
        }
        foreach ($books as $b) {
            $haystack = mb_strtolower($b->title.' '.$b->category);
            foreach ($keywords as $kw) {
                if (str_contains($haystack, $kw)) {
                    $results[] = ['type' => 'Buku', 'id' => $b->id, 'title' => $b->title];
                    break;
                }
            }
        }

        return array_slice($results, 0, 5);
    }
}
