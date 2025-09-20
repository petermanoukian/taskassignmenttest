<?php

namespace App\Services;

use App\Models\Task;
use App\Models\User;
use App\Models\Status;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class TaskService
{
    /**
     * Get tasks with pagination and optional filters.
     *
     * @param Request $request
     * @param string $userid
     * @return \Illuminate\Pagination\LengthAwarePaginator
     */
    public function getTasks(Request $request, $userid = '')
    {
        $queryUserid = $request->query('userid');
        $effectiveUserid = $queryUserid ?? $userid;
        $status = $request->query('status');
        $dueDate = $request->query('due_date');
        $perPage = $request->get('per_page', 20);
        $sortField = $request->get('sort_field', 'id');
        $sortDirection = $request->get('sort_direction', 'desc');
        $search = $request->get('search');
        
        $allowedFields = ['id', 'name', 'userid', 'due_date', 'status'];
        if (!in_array($sortField, $allowedFields)) {
            $sortField = 'id';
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

        return $query->with(['user' => function ($query) {
            $query->withCount('tasks');
        }])->orderBy($sortField, $sortDirection)->paginate($perPage);
    }
    
    /**
     * Get a single task by ID.
     *
     * @param int $id
     * @return Task
     */
    public function getTaskById($id)
    {
        return Task::findOrFail($id);
    }

    /**
     * Get all users and statuses.
     *
     * @param int|null $currentAssignedUserId
     * @return array
     */
    public function getUsersAndStatuses($currentAssignedUserId = null)
    {
        $usersQuery = User::select('id', 'name')
            ->where('level', 'user')
            ->orderBy('name');
        
        if ($currentAssignedUserId) {
            $usersQuery->where(function ($query) use ($currentAssignedUserId) {
                $query->where('status', 'active')
                      ->orWhere('id', $currentAssignedUserId);
            });
        } else {
            $usersQuery->where('status', 'active');
        }

        $statuses = Status::select('name')->orderBy('name')->get();
        $users = $usersQuery->get();

        return compact('users', 'statuses');
    }

    /**
     * Create a new task.
     *
     * @param array $data
     * @return Task
     */
    public function createTask(array $data)
    {
        if (empty($data['due_date'])) {
            $data['due_date'] = Carbon::today()->toDateString();
        }
        return Task::create($data);
    }

    /**
     * Update an existing task.
     *
     * @param int $id
     * @param array $data
     * @return Task
     */
    public function updateTask($id, array $data)
    {
        $task = Task::findOrFail($id);

        if (empty($data['due_date'])) {
            $data['due_date'] = Carbon::today()->toDateString();
        }
        
        $task->update($data);
        
        return $task;
    }

    /**
     * Delete a single task.
     *
     * @param int $id
     * @return void
     */
    public function deleteTask($id)
    {
        Task::findOrFail($id)->delete();
    }

    /**
     * Delete multiple tasks.
     *
     * @param array $ids
     * @return \Illuminate\Support\Collection
     */
    public function deleteManyTasks(array $ids)
    {
        $rowsToDelete = Task::whereIn('id', $ids)->get();
        foreach ($rowsToDelete as $row) {
            $row->delete();
        }
        return $rowsToDelete;
    }

    /**
     * Check if a task title already exists.
     *
     * @param string $title
     * @param int $userId
     * @param int|null $taskId
     * @return bool
     */
    public function taskTitleExists($title, $userId, $taskId = null)
    {
        $query = Task::where('title', $title)->where('userid', $userId);
        if ($taskId) {
            $query->where('id', '!=', $taskId);
        }
        return $query->exists();
    }
}