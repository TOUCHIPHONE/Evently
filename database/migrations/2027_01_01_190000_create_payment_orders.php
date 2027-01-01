<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
  Schema::table('events',function(Blueprint $t){$t->unsignedBigInteger('price_iqd')->default(0);});
  Schema::create('payment_orders',function(Blueprint $t){
   $t->id();$t->foreignId('user_id')->constrained()->restrictOnDelete();$t->foreignId('event_id')->constrained()->restrictOnDelete();
   $t->foreignId('registration_id')->nullable()->constrained()->restrictOnDelete();
   $t->unsignedBigInteger('amount_iqd');$t->string('status',20)->default('pending');
   $t->string('receipt_reference',120)->nullable()->unique();
   $t->foreignId('verified_by')->nullable()->constrained('users')->restrictOnDelete();
   $t->timestamp('verified_at')->nullable();$t->timestamps();$t->unique(['user_id','event_id']);$t->index(['status','created_at']);
  });
 }
 public function down():void {Schema::dropIfExists('payment_orders');Schema::table('events',fn(Blueprint $t)=>$t->dropColumn('price_iqd'));}
};
