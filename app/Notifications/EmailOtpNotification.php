<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * EmailOtpNotification
 * 
 * Sends OTP verification code via email for customer registration flow.
 * 
 * Task: 3.1 - Create EmailOtpNotification class
 */
class EmailOtpNotification extends Notification
{
    use Queueable;

    /**
     * The OTP code for email verification.
     *
     * @var string
     */
    public $otp;

    /**
     * Create a new notification instance.
     *
     * @param string $otp
     * @return void
     */
    public function __construct(string $otp)
    {
        $this->otp = $otp;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @param mixed $notifiable
     * @return array
     */
    public function via($notifiable)
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     *
     * @param mixed $notifiable
     * @return MailMessage
     */
    public function toMail($notifiable)
    {
        return (new MailMessage)
            ->subject('Verify Your Email - HandyKea')
            ->greeting('Welcome to HandyKea!')
            ->line('Thank you for signing up. To complete your registration, please verify your email address.')
            ->line('Your verification code is:')
            ->line('')
            ->line('**' . $this->otp . '**')
            ->line('')
            ->line('This code will expire in 10 minutes.')
            ->line('If you did not create this account, please ignore this email.')
            ->line('For security reasons, never share this code with anyone.');
    }

    /**
     * Get the array representation of the notification.
     *
     * @param mixed $notifiable
     * @return array
     */
    public function toArray($notifiable)
    {
        return [
            'otp' => $this->otp,
            'type' => 'email_verification',
        ];
    }
}
