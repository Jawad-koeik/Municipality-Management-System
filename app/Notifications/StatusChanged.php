<?php

namespace App\Notifications;

use App\Notifications\Channels\SmsChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/**
 * Sent automatically by HasStatusHistory::transitionTo() to the record's owner.
 * Channels: database (in-app), mail (MAIL_MAILER=log in the MVP) and mock SMS.
 *
 * Not queued on purpose: the Docker setup has no queue worker yet.
 */
class StatusChanged extends Notification
{
    use Queueable;

    public function __construct(
        public Model $subject,
        public ?string $from,
        public string $to,
        public ?string $note = null,
    ) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database', 'mail', SmsChannel::class];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Status update: :item', ['item' => $this->itemLabel()]))
            ->line($this->summary())
            ->when($this->note, fn (MailMessage $mail) => $mail->line($this->note))
            ->action(__('Open dashboard'), route('dashboard'));
    }

    public function toSms(object $notifiable): string
    {
        return $this->summary();
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'subject_type' => $this->subject->getMorphClass(),
            'subject_id' => $this->subject->getKey(),
            'from' => $this->from,
            'to' => $this->to,
            'note' => $this->note,
            'message' => $this->summary(),
        ];
    }

    private function itemLabel(): string
    {
        return __(Str::headline(class_basename($this->subject))).' #'.$this->subject->getKey();
    }

    private function summary(): string
    {
        return __(':item is now :status.', [
            'item' => $this->itemLabel(),
            'status' => __(Str::headline($this->to)),
        ]);
    }
}
