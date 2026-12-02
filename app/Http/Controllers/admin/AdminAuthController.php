<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class AdminAuthController extends Controller
{
    public function Authenticate(Request $request){

        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required',
        ]); 

        if($validator->fails()){
            return response()->json([
                'success' => false,
                'message' => 'Validation Error.',
                'data' => [
                    'error' => $validator->errors()
                ]
            ], 400);
        }

        if(Auth::attempt(['email' => $request->email, 'password' => $request->password])){
            $userId = auth('sanctum')->user()->id;
            $user = User::find($userId);

            if($user->role != 'admin'){
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthenticated.',
                    'data' => []
                ], 401);
            }

            $token = $user->createToken('token')->plainTextToken;

            return response()->json([
                'success' => true,
                'message' => 'User Authenticated Successfully.',
                'data' => [
                    'user' => $user,
                    'token' => $token
                ]
            ], 200);

        } else {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
                'data' => []
            ], 401);
        }
    }

    public function Register(Request $request){
        $validator = Validator::make($request->all(), [
            'name' => 'required|min:3|max:255',
            'email' => 'required|email|unique:users',
            'password' => 'required|min:6',
        ]); 

        if($validator->fails()){
            return response()->json([
                'success' => false,
                'message' => 'Validation Error.',
                'data' => [
                    'error' => $validator->errors()
                ]
            ], 400);
        }

        $user = new User();
        $user->name = $request->name;
        $user->email = $request->email;
        $user->password = Hash::make($request->password);
        $user->role = 'user';
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'User Created Successfully.',
            'data' => []
        ], 200);
    }
}