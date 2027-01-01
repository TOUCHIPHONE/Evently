<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('event_quizzes', function(Blueprint $table) {
   $table->id();
   $table->foreignId('event_id')->constrained()->cascadeOnDelete();
   $table->string('title',180);
   $table->unsignedSmallInteger('duration_minutes');
   $table->unsignedTinyInteger('pass_percent');
   $table->json('questions');
   $table->timestamps();
  });
  Schema::create('quiz_attempts', function(Blueprint $table) {
   $table->id();
   $table->foreignId('event_quiz_id')->constrained()->cascadeOnDelete();
   $table->foreignId('registration_id')->constrained()->cascadeOnDelete();
   $table->timestamp('deadline_at');
   $table->timestamp('submitted_at')->nullable();
   $table->unsignedTinyInteger('score')->nullable();
   $table->boolean('passed')->default(false);
   $table->unique(['event_quiz_id','registration_id']);
   $table->timestamps();
  });
 }
 public function down(): void {
  Schema::dropIfExists('quiz_attempts');
  Schema::dropIfExists('event_quizzes');
 }
};
