<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
  Schema::table('event_quizzes',function(Blueprint $table){
   $table->boolean('required_for_certificate')->default(false);
  });
 }
 public function down():void {
  Schema::table('event_quizzes',function(Blueprint $table){
   $table->dropColumn('required_for_certificate');
  });
 }
};
