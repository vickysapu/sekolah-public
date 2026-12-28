<?php

namespace Tests\Feature;

use App\Models\AiAssistantLog;
use App\Models\School;
use App\Models\User;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** PERHATIAN: RefreshDatabase mengosongkan database. Pakai database khusus test. */
class AsistenProgresTest extends TestCase
{
    use RefreshDatabase;

    private function member(School $school, string $role)
    {
        return $school->members()->create(['user_id' => User::factory()->create()->id, 'role' => $role]);
    }

    public function test_orang_tua_tidak_dapat_membuka_asisten_dan_progres(): void
    {
        $parent = $this->member(School::factory()->active()->create(), 'parent');

        $this->actingAs($parent->user)->get('/sekolah/asisten')->assertForbidden();
        $this->actingAs($parent->user)->get('/sekolah/progres')->assertForbidden();
    }

    public function test_admin_sekolah_lain_tidak_dapat_membuka_progres_murid(): void
    {
        $student = $this->member(School::factory()->active()->create(), 'student');
        $admin = $this->member(School::factory()->active()->create(), 'admin');

        $this->actingAs($admin->user)->get('/sekolah/progres?student_id='.$student->id)->assertNotFound();
    }

    public function test_umpan_balik_hanya_untuk_riwayat_sendiri(): void
    {
        $school = School::factory()->active()->create();
        $owner = $this->member($school, 'student');
        $other = $this->member($school, 'student');

        $log = Tenant::run($school->id, fn () => AiAssistantLog::create([
            'member_id' => $owner->id, 'prompt_sanitized' => 'pecahan',
            'retrieved_sources' => [], 'response_text' => '-',
        ]));

        $this->actingAs($other->user)->post("/sekolah/asisten/{$log->id}/umpan-balik", ['helpful' => true])->assertNotFound();
    }
}
