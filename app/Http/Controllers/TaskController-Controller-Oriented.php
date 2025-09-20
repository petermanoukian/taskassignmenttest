<?php

namespace App\Http\Controllers;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use App\Models\Task;
use App\Models\User;
use App\Models\Status;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\Events\TaskAssignedEvent;
use App\Events\TaskAssignedEventForLoggedIn;
use App\Notifications\TaskAssignedNotification; 
use Carbon\Carbon;

class TaskController extends Controller
{
    protected function ensureSuperadmin(Request $request)
	{
		if (!$request->user() || $request->user()->level !== 'admin') {
			abort(403, 'Forbidden. Superadmin only.');
		}
	}


    public function view(Request $request, $userid = '')
    {
        $this->ensureSuperadmin($request);
        
        $queryUserid = $request->query('userid');
        $paramUserid = $userid;
        $effectiveUserid = $queryUserid ?? $paramUserid;
        
        
        $status = $request->query('status');
        $dueDate = $request->query('due_date');
        $perPage = $request->get('per_page', 20);
        $sortField = $request->get('sort_field', 'id');
        $sortDirection = $request->get('sort_direction', 'desc');
        $allowedFields = ['id', 'name', 'userid', 'due_date', 'status'];
        $allowedDirections = ['asc', 'desc'];

        $search = $request->get('search');

        if (!in_array($sortField, $allowedFields)) {
            $sortField = 'id';
        }

        if (!in_array($sortDirection, $allowedDirections)) {
            $sortDirection = 'desc';
        }

        $query = Task::with('user');

        if (!empty($effectiveUserid)) {
            $query->where('userid', $effectiveUserid);
          
        }

         if ($dueDate) {
            $query->where('due_date', $dueDate);
        }

        if ($status) {
            $query->where('status', $status);
        }

        if ($search) {
            $query->where('title', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%");
        }
        
        //$tasks = $query->orderBy($sortField, $sortDirection)->paginate($perPage);

        $tasks = $query->with(['user' => function ($query) {
            $query->withCount('tasks');
        }])->orderBy($sortField, $sortDirection)->paginate($perPage);
        $users = User::select('id', 'name')->where('level', 'user')->orderBy('name')->get();
        $statuses = Status::select('name')->orderBy('name')->get();

        $taskId = $request->query('taskid');
        $assignedUserId = $request->query('assigned_user_id');

        $notificationMessage = null;
         $task = null;
         $assignedUser = null;
        if ($taskId && $assignedUserId) {
            
            $task = Task::find($taskId);
            $assignedUser = User::find($assignedUserId);

            if ($task && $assignedUser) {
                // Task assigned notification to assigned user
                $assignedUser->notify(new TaskAssignedNotification($task));

                // Broadcast success to logged-in user
                if (Auth::check()) {
                    broadcast(new \App\Events\TaskAssignedEventForLoggedIn(Auth::user(), $task));
                }

                $notificationMessage = "✅ Task '{$task->title}' assigned to {$assignedUser->name}";
            }
        }
        if ($taskId && $assignedUserId) {
        return response()->json([
            'tasks' => $tasks,
            'users' => $users,
            'userid' => $effectiveUserid,
            'statuses' => $statuses, 
            'notification' => "✅ Task '{$task->title}' assigned to {$assignedUser->name}",
        ]);
        } else {
        return response()->json([
            'tasks' => $tasks,
            'users' => $users,
            'userid' => $effectiveUserid,
            'statuses' => $statuses, 
            'notification' => 'Add task to user',
        ]);
    }
    }


    public function create(Request $request, $userid = '')
	{
		$this->ensureSuperadmin($request);
        $queryUserid = $request->query('userid');
        $paramUserid = $userid;
        $effectiveUserid = $queryUserid ?? $paramUserid;
		$users = User::select('id', 'name')->where('level', 'user')->
        where('status', 'active')->orderBy('name')->get();
        $statuses = Status::select('name')->orderBy('name')->get();

		return response()->json([
            'users' => $users,
            'userid' => $effectiveUserid,
            'statuses' => $statuses, 
		]);
	}


    public function edit(Request $request, $id)
    {
        $this->ensureSuperadmin($request);
        $row = Task::findOrFail($id);

        // Get the ID of the user currently assigned to the task
        $currentAssignedUserId = $row->userid;

        $users = User::select('id', 'name')
            ->where('level', 'user')
            ->where(function ($query) use ($currentAssignedUserId) {
                $query->where('status', 'active')
                    ->orWhere('id', $currentAssignedUserId);
            })
            ->orderBy('name')
            ->get();

        $statuses = Status::select('name')->orderBy('name')->get();

        return response()->json([
            'task' => $row,
            'users' => $users,
            'statuses' => $statuses,
        ]);
    }


    public function check(Request $request)
	{
		$validator = Validator::make($request->all(), [
			'title' => 'required',
		]);

		if ($validator->fails()) {
			return response()->json(['errors' => $validator->errors()], 422);
		}
		$exists = Task::where('title', $request->title)->where('userid', $request->userid)->exists();
		return response()->json(['exists' => $exists]);
	}

	public function checkedit(Request $request)
	{
		$request->validate([
			'title' => 'required',
			'id' => 'required|integer',
		]);
		$title = $request->title;
		$Id = $request->id;
		$exists = Task::where('title', $title)
			->where('id', '!=', $Id)
			->where('userid', $request->userid)
			->exists();
		return response()->json(['exists' => $exists]);
	}


    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'due_date' => 'nullable|date',
            'userid' => 'required|exists:users,id',
            'status' => 'required|string',
        ]);

        // If 'due_date' is not present in the request, set it to today's date
        if (empty($validatedData['due_date'])) {
            $validatedData['due_date'] = Carbon::today()->toDateString();
        }

        $task = Task::create($validatedData);

        $assignedUser = User::find($validatedData['userid']);
        
        /*
        // Check if the user exists and then notify them
        if ($assignedUser) {
            //event(new TaskAssignedEvent($task));
            $assignedUser->notify(new TaskAssignedNotification($task));
        }
        if (Auth::check()) {
            broadcast(new \App\Events\TaskAssignedEventForLoggedIn(Auth::user(), $task));
        }
         */

        return response()->json([
            'message' => 'Task created successfully',
            'task' => $task,
            'taskid' => $task->id,
            'user_id' => $assignedUser->id, // User to whom the task is assigned
            'taskuser' => $assignedUser, // The user assigned
            

        ], 201);
    }


    public function update(Request $request, $id)
    {
        $validatedData = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'due_date' => 'nullable|date',
            'userid' => 'required|exists:users,id',
            'status' => 'required|string',
        ]);

        $task = Task::findOrFail($id);
        
        // Store the original userid from the database
        $oldUserId = $task->userid;

        // Get the new userid from the validated request data
        $newUserId = $validatedData['userid']; 

        if (empty($validatedData['due_date'])) {
            $validatedData['due_date'] = Carbon::today()->toDateString();
        }

        $task->update($validatedData);

        // Now compare the old userid with the new userid from the request
        if ($oldUserId != $newUserId) { // Use '!=' for value comparison
            $assignedUser = User::find($newUserId);
            
            return response()->json([
                'message' => 'Task updated and reassigned successfully',
                'task' => $task,
                'taskid' => $task->id,
                'user_id' => $assignedUser->id,
                'taskuser' => $assignedUser,
            ], 200);
        }

        // If the userid has not changed, return the default response
        return response()->json([
            'message' => 'Task updated successfully',
            'task' => $task,
        ], 200);
    }


    public function destroy(Request $request,$id)
	{
		$row = Task::findOrFail($id);

		$row->delete();
		return response()->json(['message' => 'Deleted successfully']);
	}

	public function destroyMany(Request $request)
	{
		$validated = $request->validate([
			'ids' => 'required|array|min:1',
			'ids.*' => 'integer|distinct|exists:tasks,id',
		]);

		$rowsToDelete = Task::whereIn('id', $validated['ids'])->get();
		foreach ($rowsToDelete as $row) 
		{
			$row->delete();
		}

		return response()->json([
			'message' => count($rowsToDelete) . ' records deleted successfully.',
			'deleted_ids' => $rowsToDelete->pluck('id'),
		]);
	}


}
