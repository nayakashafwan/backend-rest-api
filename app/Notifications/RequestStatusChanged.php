<?php

namespace App\Notifications;

use App\Models\Request as LeaveRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class RequestStatusChanged extends Notification
{
    use Queueable;

    public function __construct(
        public LeaveRequest $leaveRequest,
        public string $event,
    ) {
    }

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toDatabase($notifiable): array
    {
        return [
            'request_id' => $this->leaveRequest->id,
            'type' => $this->leaveRequest->type,
            'event' => $this->event,
            'status' => $this->leaveRequest->status,
            'message' => $this->buildMessage(),
        ];
    }

    private function buildMessage(): string
    {
        return match ($this->event) {
            'submitted' => 'Ada pengajuan baru menunggu persetujuan Anda.',
            'approved_next_stage' => 'Pengajuan telah disetujui tahap sebelumnya, menunggu persetujuan Anda.',
            'approved_final' => 'Pengajuan Anda telah disetujui.',
            'rejected' => 'Pengajuan Anda ditolak.',
            'cancelled' => 'Pengajuan telah dibatalkan.',
            default => 'Status pengajuan Anda berubah.',
        };
    }
}