<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Messages\BroadcastMessage;
use App\Models\Task;
use Illuminate\Broadcasting\PrivateChannel;



class TaskAssignedNotification extends Notification 
{
    use Queueable;

    /**
     * The task instance.
     *
     * @var \App\Models\Task
     */
    public $task;

    /**
     * Create a new notification instance.
     *
     * @param  \App\Models\Task  $task
     * @return void
     */
    public function __construct(Task $task)
    {
        $this->task = $task;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function via($notifiable)
    {
        return [ 'broadcast' , 'mail'];
    }



    /**
     * Get the broadcastable representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return BroadcastMessage
     */
    public function toBroadcast($notifiable)
    {
        return new BroadcastMessage([
            'message' => $this->task->user->name . ' You have a new task assigned: ' . $this->task->title,
            'task_id' => $this->task->id,
            'task_title' => $this->task->title,
        ]);
    }

    /**
     * Get the broadcast event name.
     */

    public function broadcastAs(): string
    {
        return 'TaskAssignedNotification';
    }
     
    public function broadcastOn()
    {
        return new PrivateChannel('App.Models.User.' . $this->task->userid);
    }


    /**
     * Get the array representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function toArray($notifiable)
    {
        return [
            'message' => $this->task->user->name . ' You have a new task assigned: ' . $this->task->title,
            'task_id' => $this->task->id,
        ];
    }

    /**
     * Get the mail representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return \Illuminate\Notifications\Messages\MailMessage
     */

    public function toMail($notifiable)
    {
        return (new MailMessage)
                    ->line($this->task->user->name . ' You have been assigned a new task: ' . $this->task->title)
                    ->action('View Task', url('/tasks/' . $this->task->id))
                    ->line('Thank you for using our application!');
    }

}
