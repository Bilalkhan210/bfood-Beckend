<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;

class MainController extends Controller
{
    public function getCategories(){
        $category = Category::orderBy('name', 'ASC')->get();
        return response()->json([
            'status' => true,
            'message' => '',
            'data' => [
                'category' => $category
            ]
        ]);
    }

    public function getFeatureProduct(){
        $products = Product::orderBy('name', 'ASC')
            ->where(['is_featured' => 'yes', 'status' => 'active'])
            ->get();
            
        return response()->json([
            'status' => true,
            'message' => '',
            'data' => [
                'products' => $products  // Fixed: 'category' ki jagah ab 'products' key bhej rahe hain
            ]
        ]);
    }

    public function getProductsByCategory($categoryId) {
    $products = Product::where('category_id', $categoryId)
        ->where('status', 'active')
        ->orderBy('name', 'ASC')
        ->get();

    return response()->json([
        'status' => true,
        'message' => '',
        'data' => [
            'products' => $products
        ]
    ]);
}
}