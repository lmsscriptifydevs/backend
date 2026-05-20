<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\SubCategory;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function category(Request $request)
    {

    
        $category = Category::create([
            'name' => $request->name,
            'description' => $request->description
        ]);
        
        if ($request->file('image')) {
            $image = rand(1000, 9999) . $request->file('image')->getClientOriginalName();
            $request->file('image')->move(public_path('uploads/category'), $image);
            $category->image = $image;
            $category->update();
        }

        return redirect('list-category');
    }

    public function listCategory()
    {
        $data = Category::with('subCategory')->get();
        return view('admin.pages.category.list', get_defined_vars());
    }
    public function viewCategory($id)
    {
        $data = Category::FindOrFail($id);
        return view('admin.pages.category.view', get_defined_vars());
    }


    public function editCategory($id)
    {
        $category= Category::FindOrFail($id);
       
        return view('admin.pages.category.edit', get_defined_vars());
    }


    public function updateCategory(Request $request)
    {
        $category = Category::find($request->id);

        $category->update([
            'name' => $request->name,
            'description' => $request->description,

        ]);
        
        if ($request->file('image')) {
            $image = rand(1000, 9999) . $request->file('image')->getClientOriginalName();
            $request->file('image')->move(public_path('uploads/category'), $image);
            $category->image = $image;
            $category->update();
        }

        return redirect('list-category');
    }
  public function deleteCategory($id)
    {
       
        Category::where('id', $id)->delete();
        return response()->json(['status' => true, 'message' => "Category have been successfully deleted."]);
    }
//Sub Category 


public function subCategory(Request $request)
{
    
    $subcategory = SubCategory::create([

        'category_id' => $request->category_id,
        'name' => $request->name,
        'description' => $request->description

    ]);
    
    if ($request->file('image')) {
        $image = rand(1000, 9999) . $request->file('image')->getClientOriginalName();
        $request->file('image')->move(public_path('uploads/category/subcategory'), $image);
        $subcategory->image = $image;
        $subcategory->update();
    }

    return redirect('sub-list-category');
}

public function listSubCategory()
{
    $categories = Category::all(); 
    $data = SubCategory::with('category')->get();
    return view('admin.pages.subcategory.list', get_defined_vars());
}

public function editSubCategory($id)
{
    $subcategory= SubCategory::FindOrFail($id);
   
    return view('admin.pages.subcategory.edit', compact('subcategory'));
}


public function updateSubCategory(Request $request)
{
    $subcategory = SubCategory::find($request->id);

    $subcategory->update([
       
        'category_id' => $request->category_id,
        'name' => $request->name,
        'description' => $request->description

    ]);
    
    if ($request->file('image')) {
        $image = rand(1000, 9999) . $request->file('image')->getClientOriginalName();
        $request->file('image')->move(public_path('uploads/category/subcategory'), $image);
        $subcategory->image = $image;
        $subcategory->update();
    }

    return redirect('sub-list-category');
}
public function deleteSubCategory($id)
{
   
    SubCategory::where('id', $id)->delete();
    return response()->json(['status' => true, 'message' => "Sub Category have been successfully deleted."]);
}
  


}
