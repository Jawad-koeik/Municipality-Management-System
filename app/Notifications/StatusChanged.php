<?php

namespace App\Notifications;

use App\Notifications\Channels\SmsChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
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

    /**
     * The sentence for a saved notification, in the language of the person reading it.
     * The saved 'message' stays in the language of whoever made the change, so it is only
     * used for notifications that are not about a status.
     *
     * @param  array<string, mixed>  $data
     */
    public static function textFor(array $data): string
    {
        $model = Relation::getMorphedModel($data['subject_type'] ?? '');

        if ($model === null || ! isset($data['subject_id'], $data['to'])) {
            return $data['message'] ?? '';
        }

        return self::sentence($model, $data['subject_id'], $data['to']);
    }

    private static function label(string $model, int|string $id): string
    {
        return __(Str::headline(class_basename($model))).' #'.$id;
    }

    private static function sentence(string $model, int|string $id, string $status): string
    {
        return __(':item is now :status.', [
            'item' => self::label($model, $id),
            'status' => __(Str::headline($status)),
        ]);
    }

    private function itemLabel(): string
    {
        return self::label($this->subject::class, $this->subject->getKey());
    }

    private function summary(): string
    {
        return self::sentence($this->subject::class, $this->subject->getKey(), $this->to);
    }
}
