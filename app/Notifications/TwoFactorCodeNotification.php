<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TwoFactorCodeNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly string $code,
        public readonly int $expiresInMinutes = 10,
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Build the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $storeName = (string) config('app.name', 'FurnitureStore');
        $isKhmer = app()->getLocale() === 'km';
        $recipientName = (string) ($notifiable->name ?? 'Administrator');

        if ($isKhmer) {
            return (new MailMessage)
                ->subject("លេខកូដផ្ទៀងផ្ទាត់ពីរជំហាន (2FA) - {$storeName}")
                ->greeting("សួស្ដី {$recipientName},")
                ->line('មានការស្នើសុំចូលប្រើប្រាស់គណនីអ្នកគ្រប់គ្រងរបស់អ្នក។ សូមប្រើលេខកូដផ្ទៀងផ្ទាត់ ៦ ខ្ទង់ខាងក្រោម៖')
                ->line("**{$this->code}**")
                ->line("លេខកូដនេះនឹងផុតកំណត់ក្នុងរយៈពេល {$this->expiresInMinutes} នាទី។")
                ->line('ប្រសិនបើអ្នកមិនបានព្យាយាមចូលប្រើប្រាស់ទេ សូមប្ដូរពាក្យសម្ងាត់របស់អ្នកភ្លាមៗ។');
        }

        return (new MailMessage)
            ->subject("Your {$storeName} admin verification code")
            ->greeting("Hello {$recipientName},")
            ->line('Use the following 6-digit verification code to complete your administrator sign-in:')
            ->line("**{$this->code}**")
            ->line("This code expires in {$this->expiresInMinutes} minutes.")
            ->line('If you did not request this sign-in, please reset your password immediately.');
    }
}
