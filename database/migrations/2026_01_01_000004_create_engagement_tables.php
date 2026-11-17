<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
 public function up(): void {
  Schema::create('favorites', function (Blueprint $t) { $t->id(); $t->foreignId('user_id')->constrained()->cascadeOnDelete(); $t->foreignId('event_id')->constrained()->cascadeOnDelete(); $t->timestamps(); $t->unique(['user_id','event_id']); });
  Schema::create('waitlists', function (Blueprint $t) { $t->id(); $t->foreignId('user_id')->constrained()->cascadeOnDelete(); $t->foreignId('event_id')->constrained()->cascadeOnDelete(); $t->enum('status',['waiting','notified','cancelled'])->default('waiting'); $t->timestamp('notified_at')->nullable(); $t->timestamps(); $t->unique(['user_id','event_id']); $t->index(['event_id','status']); });
  Schema::create('event_ratings', function (Blueprint $t) { $t->id(); $t->foreignId('user_id')->constrained()->cascadeOnDelete(); $t->foreignId('event_id')->constrained()->cascadeOnDelete(); $t->unsignedTinyInteger('rating'); $t->text('comment')->nullable(); $t->timestamps(); $t->unique(['user_id','event_id']); });
  Schema::create('event_reminders', function (Blueprint $t) { $t->id(); $t->foreignId('user_id')->constrained()->cascadeOnDelete(); $t->foreignId('event_id')->constrained()->cascadeOnDelete(); $t->timestamp('send_at'); $t->timestamp('sent_at')->nullable(); $t->timestamps(); $t->unique(['user_id','event_id']); });
 }
 public function down(): void { Schema::dropIfExists('event_reminders'); Schema::dropIfExists('event_ratings'); Schema::dropIfExists('waitlists'); Schema::dropIfExists('favorites'); }
};
