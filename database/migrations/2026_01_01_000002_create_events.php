<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('categories',function(Blueprint $t){$t->id();$t->string('name');$t->string('slug')->unique();$t->timestamps();});
  Schema::create('events',function(Blueprint $t){$t->id();$t->foreignId('category_id')->constrained()->restrictOnDelete();
   $t->foreignId('created_by')->constrained('users')->restrictOnDelete();$t->string('title');$t->string('slug')->unique();
   $t->enum('type',['event','workshop','course']);$t->string('excerpt',300)->nullable();$t->longText('description');
   $t->string('location');$t->string('cover_image')->nullable();$t->unsignedInteger('capacity');
   $t->unsignedTinyInteger('certificate_threshold')->default(100);
   $t->enum('status',['draft','published','cancelled','completed'])->default('draft');
   $t->dateTime('starts_at');$t->dateTime('ends_at');$t->dateTime('registration_ends_at');
   $t->dateTime('cancellation_ends_at')->nullable();$t->timestamps();$t->index(['status','starts_at']);});
  Schema::create('event_organizers',function(Blueprint $t){$t->id();$t->foreignId('event_id')->constrained()->cascadeOnDelete();
    $t->foreignId('user_id')->constrained()->restrictOnDelete();$t->unique(['event_id','user_id']);});
  Schema::create('event_sessions',function(Blueprint $t){$t->id();$t->foreignId('event_id')->constrained()->cascadeOnDelete();
    $t->string('title');$t->dateTime('starts_at');$t->dateTime('ends_at');$t->timestamps();});
 }
 public function down():void{Schema::dropIfExists('event_sessions');Schema::dropIfExists('event_organizers');Schema::dropIfExists('events');Schema::dropIfExists('categories');}
};
