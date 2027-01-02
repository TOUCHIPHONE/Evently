<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
  Schema::create('universities',function(Blueprint $t){$t->id();$t->string('name',180)->unique();$t->timestamps();});
  Schema::create('colleges',function(Blueprint $t){$t->id();$t->foreignId('university_id')->constrained()->restrictOnDelete();$t->string('name',180);$t->unique(['university_id','name']);$t->timestamps();});
  Schema::create('academic_departments',function(Blueprint $t){$t->id();$t->foreignId('college_id')->constrained()->restrictOnDelete();$t->string('name',180);$t->unique(['college_id','name']);$t->timestamps();});
  Schema::create('trainers',function(Blueprint $t){$t->id();$t->string('name',180);$t->string('specialty',300)->nullable();$t->text('bio')->nullable();$t->boolean('is_active')->default(true);$t->timestamps();});
  Schema::create('academic_profiles',function(Blueprint $t){$t->id();$t->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();$t->foreignId('academic_department_id')->constrained()->restrictOnDelete();$t->string('student_number',64);$t->unsignedTinyInteger('study_year');$t->unique(['academic_department_id','student_number']);$t->timestamps();});
  Schema::table('events',function(Blueprint $t){$t->foreignId('trainer_id')->nullable()->constrained()->restrictOnDelete();$t->foreignId('academic_department_id')->nullable()->constrained()->restrictOnDelete();});
 }
 public function down():void {
  Schema::table('events',function(Blueprint $t){$t->dropConstrainedForeignId('trainer_id');$t->dropConstrainedForeignId('academic_department_id');});
  Schema::dropIfExists('academic_profiles');Schema::dropIfExists('trainers');Schema::dropIfExists('academic_departments');Schema::dropIfExists('colleges');Schema::dropIfExists('universities');
 }
};
