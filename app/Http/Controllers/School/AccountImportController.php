<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Services\Accounts\AccountImportService;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AccountImportController extends Controller
{
    public function create()
    {
        return Inertia::render('School/Accounts/Import', ['maxRows' => AccountImportService::MAX_ROWS]);
    }

    public function template()
    {
        $csv = "name,email,role,nis\nBu Ani,ani@contoh.id,teacher,\nDina,dina@contoh.id,student,1001\nIbu Dina,ibu.dina@contoh.id,parent,\n";

        return response()->streamDownload(function () use ($csv) {
            echo $csv;
        }, 'template-akun.csv', ['Content-Type' => 'text/csv']);
    }

    public function store(Request $request, AccountImportService $service)
    {
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:1024']]);

        $school = School::findOrFail(Tenant::id());
        $rows = $service->parse($request->file('file'));
        $errors = $service->validate($school, $rows, $request->attributes->get('membership'));

        if ($errors) {
            return back()->with('import', ['created' => 0, 'errors' => array_slice($errors, 0, 50)]);
        }

        $result = $service->import($school, $rows);

        return back()->with('import', $result)->with('status', $result['created'].' akun dibuat.');
    }
}
