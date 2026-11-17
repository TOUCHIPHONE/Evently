<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
  Schema::create('registrations',function(Blueprint $t){$t->id();$t->foreignId('event_id')->constrained()->restrictOnDelete();
   $t->foreignId('user_id')->constrained()->restrictOnDelete();$t->string('ticket_hash',64)->unique();
   $t->text('ticket_secret_encrypted');$t->enum('status',['confirmed','cancelled'])->default('confirmed');
   $t->timestamp('cancelled_at')->nullable();$t->timestamps();$t->unique(['event_id','user_id']);});
  Schema::create('attendances',function(Blueprint $t){$t->id();$t->foreignId('registration_id')->constrained()->restrictOnDelete();
   $t->foreignId('event_session_id')->constrained()->restrictOnDelete();$t->foreignId('checked_in_by')->constrained('users')->restrictOnDelete();
   $t->timestamp('checked_in_at');$t->timestamps();$t->unique(['registration_id','event_session_id']);});
  Schema::create('certificates',function(Blueprint $t){$t->id();$t->foreignId('registration_id')->unique()->constrained()->restrictOnDelete();
   $t->string('number')->unique();$t->string('verification_code',64)->unique();$t->timestamp('issued_at');
   $t->timestamp('revoked_at')->nullable();$t->timestamps();});
  Schema::create('notifications',function(Blueprint $t){$t->id();$t->foreignId('user_id')->constrained()->cascadeOnDelete();
   $t->string('title');$t->text('body');$t->timestamp('read_at')->nullable();$t->timestamps();$t->index(['user_id','read_at']);});
  Schema::create('site_settings',function(Blueprint $t){$t->string('key')->primary();$t->text('value')->nullable();});
  Schema::create('audit_logs',function(Blueprint $t){$t->id();$t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
   $t->string('action');$t->string('subject_type')->nullable();$t->unsignedBigInteger('subject_id')->nullable();
   $t->json('metadata')->nullable();$t->timestamp('created_at')->useCurrent();});
 }
 public function down():void {foreach(['audit_logs','site_settings','notifications','certificates','attendances','registrations'] as $table) Schema::dropIfExists($table);}
};
