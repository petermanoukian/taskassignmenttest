<?php
// app/Events/TaskAssignedEventForLoggedIn.php
namespace App\Events;

use App\Models\Task;
use App\Models\User;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Queue\SerializesModels;

class TaskAssignedEventForLoggedIn implements ShouldBroadcast
{
    use SerializesModels;

    public $task;
    public $message;
    public $loggedUserId;

        public function __construct(User $loggedUser, Task $task)
    {
        $this->task = $task;
        $this->message = "✅ Task '{$task->title}' assigned to {$task->userid}";
        $this->loggedUserId = $loggedUser->id;
    }

    public function broadcastOn()
    {
        return new PrivateChannel('App.Models.User.' . $this->loggedUserId);
    }

    public function broadcastAs()
    {
        return 'TaskSuccess';
    }
}
