<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\PhysicalDeliveryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PhysicalDeliveryController extends Controller
{
    public function dispatch(Request $request, Order $order, PhysicalDeliveryService $delivery): RedirectResponse
    {
        $data = $request->validate([
            'courier_name' => ['required', 'string', 'max:120'],
            'tracking_number' => ['required', 'string', 'max:120'],
            'delivery_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $delivery->dispatch(
            $order,
            $data['courier_name'],
            $data['tracking_number'],
            $data['delivery_notes'] ?? null,
            $request->user(),
        );

        return back()->with('success', 'Physical order dispatched. The customer has been notified.');
    }

    public function delivered(Request $request, Order $order, PhysicalDeliveryService $delivery): RedirectResponse
    {
        $data = $request->validate([
            'delivery_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $delivery->markDelivered($order, $data['delivery_notes'] ?? null, $request->user());

        return back()->with('success', 'Delivery recorded and order completed.');
    }
}
