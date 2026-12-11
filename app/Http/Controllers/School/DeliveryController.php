<?php

namespace App\Http\Controllers\School;

use App\Domain\Notification\Models\NotificationDelivery;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** E-mails and SMS sent by the school, with their delivery status. */
class DeliveryController extends Controller
{
    public function index(Request $request)
    {
        $deliveries = NotificationDelivery::query()
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->channel, fn ($q, $c) => $q->where('channel', $c))
            ->latest('id')->paginate(40)->withQueryString();
        $counts = NotificationDelivery::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        return view('school.deliveries', compact('deliveries', 'counts'));
    }
}
