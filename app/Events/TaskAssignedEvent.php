<?php

// app/Events/TaskAssignedEvent.php
namespace App\Events;

use App\Models\Task;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Auth;


class TaskAssignedEvent implements ShouldBroadcast
{
    use SerializesModels;

    public $task;

    public function __construct(Task $task)
    {
        $this->task = $task;
    }

    public function broadcastOn()
    {
        //return new PrivateChannel('App.Models.User.' . $this->task->userid);
        return new PrivateChannel('App.Models.User.' . Auth::id());
    }

    public function broadcastAs()
    {
        return 'TaskAssignedNotification';
    }
}
