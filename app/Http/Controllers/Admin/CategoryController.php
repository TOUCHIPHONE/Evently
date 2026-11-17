<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;use App\Models\Category;use Illuminate\Http\Request;use Illuminate\Support\Str;
class CategoryController extends Controller {
 public function index(){return view('admin.categories',['categories'=>Category::withCount('events')->get()]);}
 public function store(Request $r){$v=$r->validate(['name'=>'required|string|min:2|max:100']);Category::create(['name'=>$v['name'],'slug'=>'cat-'.Str::lower(Str::random(9))]);return back()->with('success','تم إنشاء التصنيف.');}
 public function update(Request $r,Category $category){$v=$r->validate(['name'=>'required|string|min:2|max:100']);$category->update($v);return back()->with('success','تم التعديل.');}
 public function destroy(Category $category){if($category->events()->exists())return back()->withErrors(['category'=>'لا يمكن حذف تصنيف يحتوي فعاليات.']);$category->delete();return back()->with('success','تم حذف التصنيف.');}
}
