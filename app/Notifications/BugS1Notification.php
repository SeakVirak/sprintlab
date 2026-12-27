<?php

namespace App\Notifications;

use App\Models\BugReport;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BugS1Notification extends Notification
{
    use Queueable;

    public function __construct(
        public BugReport $bug,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('S1 Bug Report — '.$this->bug->project->key)
            ->line('An S1 bug has been reported on project '.$this->bug->project->name.' ('.$this->bug->project->key.').')
            ->line('Title: '.$this->bug->title)
            ->line('Where found: '.$this->bug->where_found->label())
            ->line('It has been added to the project\'s active sprint.')
            ->action('View Bug Report', url('/projects/'.$this->bug->project_id.'/bug-reports/'.$this->bug->id));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'bug_report_id' => $this->bug->id,
            'project_id' => $this->bug->project_id,
            'severity' => $this->bug->severity->value,
            'title' => $this->bug->title,
            'type' => 'bug_s1',
        ];
    }
}
