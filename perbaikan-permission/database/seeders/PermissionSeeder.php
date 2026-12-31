<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Daftar awal SEMUA permission. Tidak memberikan apa pun ke role maupun sekolah. */
class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        // nama | grup | label | route (tanpa awalan "school.")
        $rows = <<<'T'
accounts.view|Akun|Melihat|accounts.index
accounts.manage|Akun|Mengelola|accounts.store accounts.status accounts.resend
accounts.import|Akun|Mengimpor|accounts.import accounts.import.template accounts.import.store
audit.view|Log audit|Melihat|audit.index
school.settings|Pengaturan sekolah|Mengubah|settings.edit settings.update
members.edit|Profil anggota|Mengubah|members.edit members.update
guardians.manage|Wali murid|Mengelola|guardians.index guardians.store guardians.verify guardians.revoke
roles.manage|Role|Mengelola|roles.index roles.store roles.update roles.destroy
masterdata.manage|Data master|Mengelola|master.index master.store master.import master.export master.generate master.classname master.classroom
academic.view|Akademik|Melihat|academic.index academic.classrooms.index academic.assignments.index academic.events.index academic.enrollments.index academic.subjects.index
academic.manage|Akademik|Mengelola|academic.terms.store academic.terms.activate academic.terms.close academic.classrooms.store academic.subjects.store academic.assign academic.events.store academic.events.destroy academic.enroll academic.transfer
library.view|Perpustakaan|Membaca|library.index library.show library.file library.bookmark.store library.bookmark.destroy library.progress
library.manage|Perpustakaan|Mengelola|library.store library.update
materials.view|Materi|Melihat|learning.index learning.materials.file
materials.manage|Materi|Mengelola|learning.materials.store
assignments.view|Tugas|Melihat dan mengunduh|learning.assignments.index learning.submissions.file
assignments.manage|Tugas|Membuat dan menilai|learning.assignments.store learning.submissions.grade
assignments.submit|Tugas|Mengumpulkan|learning.assignments.submit
exams.view|Ujian|Melihat|exams.index
exams.manage|Ujian|Membuat dan menilai|exams.questions.store exams.store exams.essay.grade question-bank.index
exams.take|Ujian|Mengerjakan|exams.start exams.autosave exams.submit
attendance.manage|Kehadiran|Mengisi|grades.attendance.store attendance.index attendance.bulk
grades.view|Nilai|Melihat|grades.index
grades.manage|Nilai|Mengisi|grades.components.store grades.store grades.publish grades.bulk grades.publish-all
grades.correct|Nilai|Mengoreksi|grades.correct
reports.view|Raport|Mengunduh|grades.report.pdf reports.index
reports.manage|Raport|Membuat|grades.report.generate reports.bulk templates.store templates.update templates.destroy templates.image templates.generate
parent.portal|Portal orang tua|Membuka|parent.index parent.report.pdf
notifications.view|Notifikasi|Menerima|notifications.index notifications.read notifications.preferences
announcements.manage|Pengumuman|Mengirim|announcements.store
support.view|Bantuan|Mengirim tiket|support.index support.tickets.store support.tickets.comment
support.manage|Bantuan|Menangani tiket|support.tickets.status
kb.manage|Basis pengetahuan|Menulis|support.kb.store
analytics.view|Analitik|Melihat|analytics.index analytics.export
assistant.use|Asisten belajar|Memakai|assistant.index assistant.ask assistant.feedback
progress.view|Progres belajar|Melihat|progress.index
data.request|Data pribadi|Mengajukan|requests.index requests.store
data.handle|Data pribadi|Menangani|requests.update
appeals.view|Keberatan nilai|Melihat|appeals.index
appeals.create|Keberatan nilai|Mengajukan|appeals.store
appeals.handle|Keberatan nilai|Memutuskan|appeals.decide
api.classrooms|API|Membaca kelas|
api.students|API|Membaca murid|
api.webhooks|API|Menerima webhook|
T;
        foreach (explode("\n", trim($rows)) as $line) {
            [$name, $group, $label, $list] = explode('|', trim($line));
            $routes = array_map(fn ($r) => "school.$r", array_filter(explode(' ', $list)));

            // bila Administrator mengganti nama permission, pakai baris yang sudah memegang route-nya
            $id = DB::table('permissions')->where('name', $name)->value('id')
                ?? DB::table('permission_routes')->where('route_name', $routes[0] ?? '')->value('permission_id')
                ?? DB::table('permissions')->insertGetId(['name' => $name, 'created_at' => now(), 'updated_at' => now()]);

            // hanya mengisi yang belum diatur, supaya perubahan Administrator tidak tertimpa
            DB::table('permissions')->where('id', $id)->whereNull('label')
                ->update(['label' => $label, 'group' => $group, 'is_locked' => $name === 'roles.manage']);
            foreach ($routes as $route) {
                DB::table('permission_routes')->insertOrIgnore(['permission_id' => $id, 'route_name' => $route]);
            }
        }
    }
}
