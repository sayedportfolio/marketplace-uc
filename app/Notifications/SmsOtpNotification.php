<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * SmsOtpNotification
 * 
 * Sends OTP verification code via SMS for customer registration flow.
 * 
 * Task: 3.2 - Create SmsOtpNotification class
 */
class SmsOtpNotification extends Notification
{
    use Queueable;

    /**
     * The OTP code for SMS verification.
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
        return ['sms'];
    }

    /**
     * Get the SMS representation of the notification.
     *
     * @param mixed $notifiable
     * @return string
     */
    public function toSms($notifiable)
    {
        return "Your HandyKea verification code is: {$this->otp}. Valid for 10 minutes.";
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
            'type' => 'phone_verification',
        ];
    }
}
