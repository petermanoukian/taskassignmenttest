<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use App\Models\User;
use App\Services\TaskService;
use App\Notifications\TaskAssignedNotification; 
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class TaskController extends Controller
{
    protected $taskService;

    public function __construct(TaskService $taskService)
    {
        $this->taskService = $taskService;
    }

    protected function ensureSuperadmin(Request $request)
    {
        if (!$request->user() || $request->user()->level !== 'admin') {
            abort(403, 'Forbidden. Superadmin only.');
        }
    }

    public function view(Request $request, $userid = '')
    {
        $this->ensureSuperadmin($request);
        
        $tasks = $this->taskService->getTasks($request, $userid);
        $data = $this->taskService->getUsersAndStatuses();
        
        $taskId = $request->query('taskid');
        $assignedUserId = $request->query('assigned_user_id');

        if ($taskId && $assignedUserId) {
             $task = $this->taskService->getTaskById($taskId);
             $assignedUser = User::find($assignedUserId);

             if ($task && $assignedUser) {
                // Task assigned notification to assigned user
                $assignedUser->notify(new TaskAssignedNotification($task));
                // Broadcast success to logged-in user
                if (Auth::check()) {
                    broadcast(new \App\Events\TaskAssignedEventForLoggedIn(Auth::user(), $task));
                }
             }

             return response()->json([
                'tasks' => $tasks,
                'users' => $data['users'],
                'userid' => $userid,
                'statuses' => $data['statuses'], 
                'notification' => "✅ Task '{$task->title}' assigned to {$assignedUser->name}",
            ]);
        }
        
        return response()->json([
            'tasks' => $tasks,
            'users' => $data['users'],
            'userid' => $userid,
            'statuses' => $data['statuses'], 
            'notification' => 'Add task to user',
        ]);
    }

    public function create(Request $request, $userid = '')
    {
        $this->ensureSuperadmin($request);
        $data = $this->taskService->getUsersAndStatuses();

        return response()->json([
            'users' => $data['users'],
            'userid' => $userid,
            'statuses' => $data['statuses'], 
        ]);
    }

    public function edit(Request $request, $id)
    {
        $this->ensureSuperadmin($request);
        $task = $this->taskService->getTaskById($id);
        $data = $this->taskService->getUsersAndStatuses($task->userid);
        
        return response()->json([
            'task' => $task,
            'users' => $data['users'],
            'statuses' => $data['statuses'],
        ]);
    }

    public function check(Request $request)
    {
        $validator = Validator::make($request->all(), ['title' => 'required']);
        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }
        $exists = $this->taskService->taskTitleExists($request->title, $request->userid);
        return response()->json(['exists' => $exists]);
    }

    public function checkedit(Request $request)
    {
        $request->validate([
            'title' => 'required',
            'id' => 'required|integer',
        ]);
        $exists = $this->taskService->taskTitleExists($request->title, $request->userid, $request->id);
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
        
        $task = $this->taskService->createTask($validatedData);
        $assignedUser = User::find($validatedData['userid']);
        
        return response()->json([
            'message' => 'Task created successfully',
            'task' => $task,
            'taskid' => $task->id,
            'user_id' => $assignedUser->id,
            'taskuser' => $assignedUser,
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

        $task = $this->taskService->updateTask($id, $validatedData);
        $assignedUser = User::find($validatedData['userid']);
        
        return response()->json([
            'message' => 'Task updated successfully',
            'task' => $task,
            'taskid' => $task->id,
            'user_id' => $assignedUser->id,
            'taskuser' => $assignedUser,
        ], 200);
    }

    public function destroy(Request $request, $id)
    {
        $this->taskService->deleteTask($id);
        return response()->json(['message' => 'Deleted successfully']);
    }

    public function destroyMany(Request $request)
    {
        $validated = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer|distinct|exists:tasks,id',
        ]);

        $rowsToDelete = $this->taskService->deleteManyTasks($validated['ids']);
        
        return response()->json([
            'message' => count($rowsToDelete) . ' records deleted successfully.',
            'deleted_ids' => $rowsToDelete->pluck('id'),
        ]);
    }
}