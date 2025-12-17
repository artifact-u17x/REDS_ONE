<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ConfirmGardenEmail extends Notification
{
    use Queueable;

    private $url;
    private $isSave;

    /**
     * Create a new notification instance.
     */
    public function __construct($url, $isSave)
    {
        $this->url = $url;
        $this->isSave = $isSave;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        if($this->isSave) {
            return (new MailMessage)
                ->subject('Garden Advice Register Confirmation')
                ->line('To register your Garden Advice map with this email address, click on the following button.')
                ->action('Confirm Email', $this->url);
        }
        else {
            return (new MailMessage)
                ->subject('Garden Advice Retrieve Confirmation')
                ->line('To retrieve the Garden Advice map associated with this email address, click on the following button.')
                ->action('Confirm Email', $this->url);
        }
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            //
        ];
    }
}
