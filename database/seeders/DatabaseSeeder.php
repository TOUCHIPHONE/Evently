<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use App\Models\Role;use App\Models\Category;
use Illuminate\Support\Str;
class DatabaseSeeder extends Seeder {
 public function run():void {
  foreach(['admin'=>'مدير النظام','organizer'=>'منظم','participant'=>'مشارك'] as $slug=>$name) Role::firstOrCreate(['slug'=>$slug],['name'=>$name]);
  foreach(['البرمجة','التصميم','تطوير الذات','الأعمال','التقنية'] as $name) Category::firstOrCreate(['slug'=>Str::slug($name) ?: 'cat-'.md5($name)],['name'=>$name]);
 }
}
