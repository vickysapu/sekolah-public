<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('report_templates', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('school_id')->index();
            $t->string('name', 100);
            $t->string('image_path');
            $t->unsignedInteger('width');
            $t->unsignedInteger('height');
            $t->json('fields');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_templates');
    }
};
