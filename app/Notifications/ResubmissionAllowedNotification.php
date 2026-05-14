<?php

namespace App\Notifications;

use App\Models\EProvider;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResubmissionAllowedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    protected $provider;
    protected $deadline;

    /**
     * Create a new notification instance.
     */
    public function __construct(EProvider $provider, $deadline = null)
    {
        $this->provider = $provider;
        $this->deadline = $deadline;
    }

    /**
     * Get the notification's delivery channels.
     */
    public function via($notifiable)
    {
        return ['mail', 'database'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail($notifiable)
    {
        $message = (new MailMessage)
            ->subject('Resubmission Allowed - ' . $this->provider->name)
            ->greeting('Hello ' . $notifiable->name . '!')
            ->line('Good news! You have been allowed to resubmit your provider application.')
            ->line('Provider Name: ' . $this->provider->name)
            ->line('Current Attempts: ' . $this->provider->resubmission_count . '/3');

        if ($this->deadline) {
            $message->line('Deadline: ' . $this->deadline->format('M d, Y h:i A'));
        }

        $message->action('Resubmit Application', url('/provider/resubmit/' . $this->provider->id))
            ->line('Please review the rejection reasons and update your application accordingly.')
            ->line('Thank you for your patience!');

        return $message;
    }

    /**
     * Get the array representation of the notification.
     */
    public function toArray($notifiable)
    {
        return [
            'provider_id' => $this->provider->id,
            'provider_name' => $this->provider->name,
            'message' => 'You have been allowed to resubmit your provider application.',
            'deadline' => $this->deadline ? $this->deadline->toDateTimeString() : null,
            'attempts' => $this->provider->resubmission_count,
        ];
    }
}
