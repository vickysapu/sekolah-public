<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class AiAssistantLog extends Model
{
    use BelongsToSchool;

    protected $fillable = ['member_id', 'prompt_sanitized', 'retrieved_sources', 'response_text', 'provider_status', 'helpful'];

    protected $casts = [
        'retrieved_sources' => 'array',
        'helpful' => 'boolean',
    ];
}
