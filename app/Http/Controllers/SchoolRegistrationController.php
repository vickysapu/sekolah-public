<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegisterSchoolRequest;
use App\Services\Schools\SchoolRegistrationService;
use Inertia\Inertia;

class SchoolRegistrationController extends Controller
{
    public function create()
    {
        return Inertia::render('SchoolRegistration');
    }

    public function store(RegisterSchoolRequest $request, SchoolRegistrationService $service)
    {
        $service->register(
            $request->safe()->except('documents'),
            $request->file('documents', [])
        );

        return redirect()->route('school.register.done');
    }

    public function done()
    {
        return Inertia::render('SchoolRegistrationDone');
    }
}