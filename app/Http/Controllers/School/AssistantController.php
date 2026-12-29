<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\AiAssistantLog;
use App\Services\Ai\AiAssistantService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AssistantController extends Controller
{
    public function index(Request $request)
    {
        $member = $request->attributes->get('membership');

        return Inertia::render('School/Assistant/Index', [
            'disclaimer' => AiAssistantService::DISCLAIMER,
            'logs' => AiAssistantLog::where('member_id', $member->id)->latest('id')->limit(20)->get()
                ->map(fn ($l) => [
                    'id' => $l->id,
                    'prompt' => $l->prompt_sanitized,
                    'response' => $l->response_text,
                    'sources' => $l->retrieved_sources,
                    'helpful' => $l->helpful,
                ]),
        ]);
    }

    public function ask(Request $request, AiAssistantService $service)
    {
        $data = $request->validate(['prompt' => ['required', 'string', 'max:500']]);

        $service->ask($request->attributes->get('membership'), $data['prompt']);

        return back();
    }

    public function feedback(int $id, Request $request)
    {
        $log = AiAssistantLog::where('member_id', $request->attributes->get('membership')->id)->findOrFail($id);
        $data = $request->validate(['helpful' => ['required', 'boolean']]);

        $log->update(['helpful' => $data['helpful']]);

        return back()->with('status', 'Terima kasih atas umpan baliknya.');
    }
}