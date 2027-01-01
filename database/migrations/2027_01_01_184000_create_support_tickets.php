<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
  Schema::create('support_tickets',function(Blueprint $t){
   $t->id();$t->foreignId('user_id')->constrained()->restrictOnDelete();
   $t->string('subject',180);$t->string('category',30);$t->string('priority',15)->default('normal');$t->string('status',25)->default('open');$t->timestamps();
   $t->index(['user_id','status']);$t->index(['status','updated_at']);
  });
  Schema::create('support_replies',function(Blueprint $t){
   $t->id();$t->foreignId('support_ticket_id')->constrained()->cascadeOnDelete();
   $t->foreignId('user_id')->constrained()->restrictOnDelete();
   $t->boolean('from_admin')->default(false);$t->text('body');$t->timestamps();
  });
 }
 public function down():void {Schema::dropIfExists('support_replies');Schema::dropIfExists('support_tickets');}
};
