<?php

namespace App\Listeners;

use App\Events\ReservationCancelled;
use App\Events\ReservationCreated;
use App\Events\UserCreated;
use App\Events\UserDeleted;
use App\Services\Webhook\WebhookDispatcher;
use App\Services\Webhook\WebhookPayload;
use App\Support\WebhookEvent;

/** Met en file les webhooks des evenements du site. Decouvert automatiquement par Laravel : ne pas le declarer a la main. */
class SendWebhooks
{
    public function __construct(private WebhookDispatcher $webhooks) {}

    public function handleReservationCreated(ReservationCreated $event): void
    {
        $this->webhooks->dispatch(WebhookEvent::RESERVATION_CREATED, WebhookPayload::reservation($event->reservation));
    }

    public function handleReservationCancelled(ReservationCancelled $event): void
    {
        $this->webhooks->dispatch(WebhookEvent::RESERVATION_CANCELLED, WebhookPayload::reservation($event->reservation) + ['cancelled_by' => $event->cancelledBy]);
    }

    public function handleUserCreated(UserCreated $event): void
    {
        $this->webhooks->dispatch(WebhookEvent::USER_CREATED, ['user' => WebhookPayload::user($event->user)]);
    }

    public function handleUserDeleted(UserDeleted $event): void
    {
        $this->webhooks->dispatch(WebhookEvent::USER_DELETED, ['user' => WebhookPayload::user($event->user), 'deleted_by' => $event->deletedBy]);
    }
}
