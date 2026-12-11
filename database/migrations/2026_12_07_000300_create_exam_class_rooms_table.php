<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Exam plan by class: the rooms chosen for each class of a session. Its students are
 * only seated in these rooms (also when they enrol later).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_class_rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exam_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('exam_room_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['exam_session_id', 'class_id', 'exam_room_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_class_rooms');
    }
};
