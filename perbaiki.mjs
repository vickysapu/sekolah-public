// Jalankan dari folder utama proyek: node perbaiki.mjs
import fs from 'node:fs';
import path from 'node:path';

const R = String.raw;
const backup = 'backup-perbaikan';

function edit(file, fn) {
    if (!fs.existsSync(file)) return console.log('GAGAL (file tidak ada):', file);
    const raw = fs.readFileSync(file, 'utf8');
    const lama = raw.replace(/\r\n/g, '\n');
    const baru = fn(lama);
    if (baru === lama) return console.log('LEWATI (sudah diubah / pola tidak cocok):', file);
    const salinan = path.join(backup, file);
    fs.mkdirSync(path.dirname(salinan), { recursive: true });
    if (!fs.existsSync(salinan)) fs.writeFileSync(salinan, raw);
    fs.writeFileSync(file, raw.includes('\r\n') ? baru.replace(/\n/g, '\r\n') : baru);
    console.log('OK:', file);
}
const ganti = (s, cari, isi, tanda) => (s.includes(tanda) ? s : s.replace(cari, () => isi));

// ---------- Tampilan ----------
edit('resources/css/app.css', (s) => s.includes('.panel {') ? s : s + `
@layer components {
    .panel { @apply rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6 dark:border-slate-800 dark:bg-slate-900; }
    .field { @apply w-full rounded-lg border-slate-300 text-sm focus:border-indigo-600 focus:ring-indigo-600 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100; }
    .btn { @apply inline-flex items-center justify-center rounded-lg bg-indigo-700 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-800 disabled:opacity-50; }
}
`);

function halaman(dir) {
    for (const e of fs.readdirSync(dir, { withFileTypes: true })) {
        const p = path.join(dir, e.name);
        if (e.isDirectory()) halaman(p);
        else if (p.endsWith('.vue') && /^const box = '/m.test(fs.readFileSync(p, 'utf8'))) {
            edit(p, (s) => s.replace(/^const (box|field|btn) = '.*';$/gm, (_, n) =>
                `const ${n} = '${n === 'box' ? 'panel' : n}';`));
        }
    }
}
halaman('resources/js/Pages/School');

// Menu guru/murid hilang di Beranda karena role kosong di luar rute sekolah
edit('app/Http/Middleware/HandleInertiaRequests.php', (s) => ganti(s,
    R`'role' => $request->attributes->get('membership')?->role,`,
    R`'role' => $request->attributes->get('membership')?->role
                        ?? $request->user()->memberships()->where('status', 'active')
                            ->when($request->session()->get('school_id'), fn ($q, $id) => $q->where('school_id', $id))
                            ->value('role'),`,
    "->value('role')"));

// ---------- Email ----------
edit('config/mail.php', (s) => s.replace("'timeout' => null,", "'timeout' => 15,"));

edit('app/Services/Accounts/AccountService.php', (s) => {
    s = ganti(s, /\$token = Password::broker\('invitations'\)->createToken\(\$invite\);\s*\$invite->notify\(new AccountInvitation\(\$token, \$school\)\);/,
        R`$this->inviteFailed = ! $this->sendInvitation($invite, $school);`, 'sendInvitation(');
    s = ganti(s, 'protected function generateUsername', R`public bool $inviteFailed = false;

    public function sendInvitation(User $user, School $school): bool
    {
        try {
            $token = Password::broker('invitations')->createToken($user);
            $user->notify(new AccountInvitation($token, $school));

            return true;
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
    }

    protected function generateUsername`, 'function sendInvitation');
    return s;
});

edit('app/Http/Controllers/School/AccountController.php', (s) => {
    s = ganti(s, "return back()->with('status', 'Akun dibuat.');",
        R`return back()->with('status', $service->inviteFailed
            ? 'Akun dibuat, tetapi email gagal terkirim. Gunakan tombol Kirim ulang undangan.'
            : 'Akun dibuat.');`, 'inviteFailed');
    s = ganti(s, 'public function status(', R`public function resend(int $id, AccountService $service)
    {
        $member = SchoolMember::where('school_id', Tenant::id())->with('user')->findOrFail($id);
        abort_unless($member->user->status === 'invited', 422);

        $ok = $service->sendInvitation($member->user, School::findOrFail(Tenant::id()));

        return back()->with('status', $ok ? 'Undangan dikirim ulang.' : 'Email masih gagal terkirim. Periksa pengaturan SMTP.');
    }

    public function status(`, 'function resend');
    return s;
});

edit('resources/js/Pages/School/Accounts/Index.vue', (s) => ganti(s, '</button></td>',
    `</button>
                                <button v-if="m.user_status === 'invited'" type="button" class="ms-2 text-xs font-semibold text-indigo-600 underline" @click="router.post(route('school.accounts.resend', m.id), {}, { preserveScroll: true })">Kirim ulang undangan</button></td>`,
    'school.accounts.resend'));

edit('app/Http/Controllers/Auth/PasswordResetLinkController.php', (s) => ganti(s,
    /\$status = Password::sendResetLink\(\s*\$request->only\('email'\)\s*\);/,
    R`try {
            $status = Password::sendResetLink($request->only('email'));
        } catch (\Throwable $e) {
            report($e);
            throw ValidationException::withMessages(['email' => 'Email belum bisa dikirim. Coba lagi dalam 1 menit.']);
        }`, 'catch (\\Throwable'));

// File impor akun berada di folder yang salah (namespace-nya School)
const asal = 'app/Http/Controllers/AccountImportController.php';
const tujuan = 'app/Http/Controllers/School/AccountImportController.php';
if (fs.existsSync(asal) && !fs.existsSync(tujuan)) {
    fs.renameSync(asal, tujuan);
    console.log('OK: dipindah ke', tujuan);
}