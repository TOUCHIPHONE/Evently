<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
  Schema::table('events',function(Blueprint $table){
   $table->string('organization_name',180)->nullable();
   $table->string('organization_department',180)->nullable();
   $table->string('organization_email',190)->nullable();
   $table->string('organization_logo')->nullable();
   $table->string('trainer_name',180)->nullable();
   $table->string('trainer_specialty',300)->nullable();
   $table->string('trainer_photo')->nullable();
  });
 }
 public function down():void {
  Schema::table('events',fn(Blueprint $table)=>$table->dropColumn(['organization_name','organization_department','organization_email','organization_logo','trainer_name','trainer_specialty','trainer_photo']));
 }
};
