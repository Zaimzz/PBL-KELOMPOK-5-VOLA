<?php

namespace App\Notifications;

use App\Models\NewsArticle;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewsTakenDown extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [60, 300];

    public function __construct(public NewsArticle $article)
    {
        $this->onConnection(config('queue.default'));
        $this->afterCommit();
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
        return (new MailMessage)
            ->subject('Berita Anda ditakedown oleh admin: '.$this->article->title)
            ->greeting('Halo, '.$notifiable->name.'!')
            ->line('Admin VOLA telah melakukan takedown pada berita "'.$this->article->title.'".')
            ->line('Berita ini sudah dihentikan penayangannya dan tidak lagi masuk rotasi berita di landing page.')
            ->action('Lihat berita Anda', route('eo.news.index'))
            ->line('Jika memerlukan penjelasan lebih lanjut, silakan hubungi admin VOLA.');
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
        ];
    }
}
