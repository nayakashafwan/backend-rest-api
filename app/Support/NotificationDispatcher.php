<?php

namespace App\Support;

use App\Models\Request as LeaveRequest;
use App\Models\User;
use Illuminate\Support\Facades\Log;

class NotificationDispatcher
{
    public function notifyRequestStatusChanged(LeaveRequest $leaveRequest, string $event): void
    {
        $recipients = $this->resolveRecipients($leaveRequest, $event);

        foreach ($recipients as $user) {
            if (! $user) {
                continue;
            }

            $user->notify(new \App\Notifications\RequestStatusChanged($leaveRequest, $event));

            $this->sendPushIfConfigured($user, $leaveRequest, $event);
        }
    }

    private function resolveRecipients(LeaveRequest $leaveRequest, string $event): array
    {
        $requesterUser = $leaveRequest->employee?->user;
        $approverUser = $leaveRequest->currentApprover?->user;

        return match ($event) {
            'submitted' => [$approverUser],
            'approved_next_stage' => [$approverUser],
            'approved_final' => [$requesterUser],
            'rejected' => [$requesterUser],
            'cancelled' => [$requesterUser],
            default => [],
        };
    }

    /**
     * FCM belum dikonfigurasi (belum ada SDK/kredensial Firebase di project ini).
     * Method ini sengaja tidak melempar error supaya proses approval tidak pernah gagal
     * gara-gara notifikasi push gagal terkirim — notifikasi bersifat best-effort.
     */
    private function sendPushIfConfigured(User $user, LeaveRequest $leaveRequest, string $event): void
    {
        if (! config('services.fcm.enabled', false)) {
            Log::info("FCM belum dikonfigurasi, push notification dilewati untuk user {$user->id} (event: {$event}).");
            return;
        }

        // TODO: implementasi pengiriman FCM sungguhan setelah SDK & kredensial tersedia.
    }
}