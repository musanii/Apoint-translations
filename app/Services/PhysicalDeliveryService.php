<?php

namespace App\Services;

use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PhysicalDeliveryService
{
    public function __construct(
        private readonly NotificationService $notifications,
        private readonly OrderStatusService $statuses,
    ) {}

    public function dispatch(Order $order, string $courier, string $tracking, ?string $notes, User $admin): Order
    {
        return DB::transaction(function () use ($order, $courier, $tracking, $notes, $admin): Order {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($locked->delivery_method !== 'physical' || $locked->status !== Order::STATUS_IN_PROGRESS || $locked->delivery_status !== 'pending') {
                throw ValidationException::withMessages(['delivery' => 'Only physical orders in progress and awaiting dispatch can be dispatched.']);
            }

            $locked->update([
                'delivery_status' => 'dispatched',
                'courier_name' => $courier,
                'tracking_number' => $tracking,
                'dispatched_at' => now(),
                'delivery_notes' => $notes,
            ]);

            $this->notify($locked, 'Your order has been dispatched', 'Order '.$locked->reference.' has been dispatched via '.$courier.'. Tracking reference: '.$tracking.'.', false);

            return $locked->refresh();
        });
    }

    public function markDelivered(Order $order, ?string $notes, User $admin): Order
    {
        return DB::transaction(function () use ($order, $notes, $admin): Order {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($locked->delivery_method !== 'physical' || $locked->status !== Order::STATUS_IN_PROGRESS || $locked->delivery_status !== 'dispatched') {
                throw ValidationException::withMessages(['delivery' => 'Only dispatched physical orders can be marked delivered.']);
            }

            $locked->update([
                'delivery_status' => 'delivered',
                'delivered_at' => now(),
                'delivery_notes' => $notes ?: $locked->delivery_notes,
            ]);

            $this->statuses->complete($locked);
            $this->notify($locked, 'Your order has been delivered', 'Order '.$locked->reference.' has been marked as delivered.', true);

            return $locked->refresh();
        });
    }

    private function notify(Order $order, string $title, string $message, bool $email): void
    {
        $customer = User::query()->find($order->user_id);

        if ($customer instanceof User) {
            $this->notifications->user(
                $customer,
                $title,
                $message,
                route('orders.show', $order),
                'order',
                $email,
            );
        }
    }
}
