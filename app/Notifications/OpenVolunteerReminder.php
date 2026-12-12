<?php

namespace App\Notifications;

use App\Models\NewsArticle;
use Carbon\CarbonImmutable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OpenVolunteerReminder extends Notification
{
    public function __construct(public NewsArticle $article, public ?CarbonImmutable $testDate = null) {}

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
        $mail = (new MailMessage)
            ->subject(($this->testDate === null ? '' : '[Uji Coba] ').'Besok open volunteer: '.$this->article->title)
            ->greeting('Halo, '.$notifiable->name.'!');

        if ($this->testDate !== null) {
            $mail->line('Ini email uji coba dengan tanggal simulasi '.$this->testDate->locale('id')->translatedFormat('d F Y').'.');
        }

        return $mail
            ->line('Kamu menyatakan tertarik pada berita '.$this->article->title.'.')
            ->line('Open volunteer dibuka besok, '.$this->article->open_volunteer_date->locale('id')->translatedFormat('d F Y').'.')
            ->line('Hari acara: '.$this->article->activity_date->locale('id')->translatedFormat('d F Y').'.')
            ->action('Baca informasi open volunteer', route('home', ['berita' => $this->article->id]).'#berita')
            ->line('Siapkan dirimu dan cek informasi pendaftaran dari penyelenggara.');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'news_article_id' => $this->article->id,
            'open_volunteer_date' => $this->article->open_volunteer_date->toDateString(),
        ];
    }
}
