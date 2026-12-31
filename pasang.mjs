// Jalankan dari folder utama proyek: node pasang.mjs
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const src = path.join(path.dirname(fileURLToPath(import.meta.url)), 'tahap1');
const backup = 'backup-permission';
if (!fs.existsSync('artisan')) throw new Error('Jalankan dari folder utama proyek.');

const simpan = (f) => {
    const b = path.join(backup, f);
    if (fs.existsSync(f) && !fs.existsSync(b)) { fs.mkdirSync(path.dirname(b), { recursive: true }); fs.copyFileSync(f, b); }
};
const walk = (d) => fs.readdirSync(d, { withFileTypes: true }).flatMap((e) => (e.isDirectory() ? walk(path.join(d, e.name)) : [path.join(d, e.name)]));

for (const f of walk(src)) {
    const to = path.relative(src, f);
    simpan(to);
    fs.mkdirSync(path.dirname(to), { recursive: true });
    fs.copyFileSync(f, to);
}

function edit(file, pairs) {
    const raw = fs.readFileSync(file, 'utf8');
    let s = raw.replace(/\r\n/g, '\n');
    for (const [from, to, marker] of pairs) {
        if (marker && s.includes(marker)) continue;
        const next = s.replace(from, to);
        if (next === s && marker) console.log('PERIKSA MANUAL:', file, String(from));
        s = next;
    }
    const out = raw.includes('\r\n') ? s.replace(/\n/g, '\r\n') : s;
    if (out !== raw) { simpan(file); fs.writeFileSync(file, out); console.log('diubah:', file); }
}

// route: nama permission dihapus, dibaca dari database
for (const f of walk('routes')) edit(f, [[/'permission:[a-z._,]+'/g, "'permission'"], [/'school\.role:admin,teacher,student'/g, "'permission'"]]);

edit('routes/web.php', [
    [/require __DIR__\s*\.\s*'\/permissions\.php';\n/, ''],
    [/require __DIR__\s*\.\s*'\/auth\.php';/, "require __DIR__.'/admin_permissions.php';\nrequire __DIR__.'/auth.php';", 'admin_permissions.php'],
    [/require __DIR__\s*\.\s*'\/auth\.php';/, "require __DIR__.'/layanan.php';\nrequire __DIR__.'/auth.php';", 'layanan.php'],
]);

// cek di controller: berdasarkan route, bukan nama permission
const map = {
    'exams.manage': 'exams.store', 'library.manage': 'library.store', 'materials.manage': 'learning.materials.store',
    'grades.manage': 'grades.store', 'grades.correct': 'grades.correct', 'announcements.manage': 'announcements.store',
    'support.manage': 'support.tickets.status', 'data.handle': 'requests.update',
};
for (const f of walk('app/Http/Controllers')) edit(f, [[/Permissions::allows\((\$member|\$request->attributes->get\('membership'\)), '([a-z_.]+)'\)/g,
    (m, who, p) => (map[p] ? `Permissions::route(${who}, 'school.${map[p]}')` : m)]]);

edit('app/Providers/AuthServiceProvider.php', [[/\s*foreach \(Permissions::all\(\)[\s\S]*?\n        }\n/, '\n']]);
edit('app/Http/Middleware/HandleInertiaRequests.php', [[
    "'permissions' => Permissions::forMember($member),",
    "'permissions' => Permissions::forMember($member),\n                        'routes' => Permissions::routesFor($member),", 'routesFor']]);

edit('resources/js/Layouts/AuthenticatedLayout.vue', [
    ["const allowed = nav.value?.permissions ?? [];", "const allowed = nav.value?.routes ?? [];", 'nav.value?.routes'],
    ["allowed.includes(i.permission)", "allowed.includes(i.name)", 'allowed.includes(i.name)'],
    ["item('Hak akses', 'school.permissions.index', 'permissions.manage', 'permissions'),",
     "item('Role', 'school.roles.index', null, 'permissions'),\n            item('Data master', 'school.master.index', null, 'accounts'),", 'school.roles.index'],
    ["item('Verifikasi sekolah', 'admin.schools.index', null, 'school')",
     "item('Verifikasi sekolah', 'admin.schools.index', null, 'school'),\n            item('Permission', 'admin.permissions.index', null, 'permissions')", 'admin.permissions.index'],
]);
edit('resources/js/Pages/Dashboard.vue', [["nav.value.permissions.includes(s.perm)", "(nav.value.routes ?? []).includes(s.to)", 'includes(s.to)']]);

// file lama berisi role/permission hardcode
for (const f of ['config/permissions.php', 'routes/permissions.php', 'app/Http/Controllers/School/PermissionController.php',
    'resources/js/Pages/School/Permissions/Index.vue', 'app/Console/Commands/SyncPermissions.php']) {
    if (fs.existsSync(f)) { simpan(f); fs.rmSync(f); console.log('dihapus:', f); }
}
console.log('Selesai. Cadangan file ada di', backup);
