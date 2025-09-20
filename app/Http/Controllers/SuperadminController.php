<?php

namespace App\Http\Controllers;
use Illuminate\Routing\Controller;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class SuperadminController extends Controller
{
    
	protected function ensureSuperadmin(Request $request)
	{
		if (!$request->user() || $request->user()->level !== 'admin') {
			abort(403, 'Forbidden. Superadmin only.');
		}
	}

	public function __construct()
	{
		$this->middleware(function ($request, $next) {
			$this->ensureSuperadmin($request);
			return $next($request);
		});
	}

	public function view(Request $request)
	{
		$perPage = $request->get('per_page', 20);
		$sortField = $request->get('sort_field', 'id');
		$sortDirection = $request->get('sort_direction', 'desc');
		$allowedFields = ['id', 'name', 'email', 'status'];
		$allowedDirections = ['asc', 'desc'];
		$search = $request->get('search');

		$statusFilter = $request->get('status');
		if (!in_array($sortField, $allowedFields)) 
		{
			$sortField = 'id';
		}
		if (!in_array($sortDirection, $allowedDirections)) 
		{
			$sortDirection = 'desc';
		}
		$query = User::query();

		if ($search) {
			$query->where(function ($q) use ($search) {
				$q->where('name', 'like', "%{$search}%")
				->orWhere('email', 'like', "%{$search}%");
			});
		}
		if ($statusFilter) {
			$query->where('status', $statusFilter);
		}
		$query->where('level', 'user');
		
		$users = $query->withCount('tasks')->orderBy($sortField, $sortDirection)->paginate($perPage);
		return response()->json($users);
	}




	
	public function toggleStatus(Request $request, $id)
	{
			$user = User::findOrFail($id);
			if ($user->status === 'active') 
			{
				$user->status = 'inactive';
			} else 
			{
				$user->status = 'active';
			}

			// Save the updated user model
			$user->save();

			// Return a successful JSON response
			return response()->json([
				'message' => 'User status updated successfully',
				'updatedUser' => $user,
			], 200);
	}
	
	
	





}
