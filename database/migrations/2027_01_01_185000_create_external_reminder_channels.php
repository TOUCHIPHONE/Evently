<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
  Schema::create('notification_channels',function(Blueprint $t){
   $t->id();$t->foreignId('user_id')->constrained()->cascadeOnDelete();$t->string('channel',20);
   $t->text('destination')->nullable();$t->string('link_hash',64)->nullable()->unique();$t->timestamp('link_expires_at')->nullable();$t->timestamp('enabled_at')->nullable();$t->timestamps();$t->unique(['user_id','channel']);
  });
  Schema::create('external_reminder_deliveries',function(Blueprint $t){
   $t->id();$t->foreignId('registration_id')->constrained()->cascadeOnDelete();$t->string('channel',20);$t->timestamp('event_start');$t->string('status',20)->default('claimed');$t->timestamps();$t->unique(['registration_id','channel','event_start'],'external_reminder_once');
  });
 }
 public function down():void {Schema::dropIfExists('external_reminder_deliveries');Schema::dropIfExists('notification_channels');}
};
