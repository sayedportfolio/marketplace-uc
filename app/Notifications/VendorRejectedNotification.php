<?php
/*
 * File name: VendorRejectedNotification.php
 * Last modified: 2026.02.25 at 12:00:00
 * Author: Nexsy Tech - https://nexsy.tech
 * Copyright (c) 2026
 */

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class VendorRejectedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    protected string $reason;

    /**
     * Create a new notification instance.
     *
     * @param string $reason
     */
    public function __construct(string $reason)
    {
        $this->reason = $reason;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function via($notifiable)
    {
        return ['mail', 'database'];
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
            ->subject('Your Vendor Application Has Been Rejected')
            ->greeting('Application Update')
            ->line('Unfortunately, your vendor application has been rejected.')
            ->line('Reason: ' . $this->reason)
            ->line('If you believe this is an error or would like to reapply, please contact our support team.')
            ->action('Contact Support', url('/support'))
            ->line('Thank you for your interest in HandyKea Marketplace.');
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
            'title' => 'Application Rejected',
            'message' => 'Your vendor application has been rejected. Reason: ' . $this->reason,
            'type' => 'vendor_rejected',
            'reason' => $this->reason,
        ];
    }
}
