<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Stores;

use App\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Broadcast;

final class ConversationBroadcastController extends Controller
{
    public function authorize(Request $request): mixed
    {
        $request->validate(['socket_id' => ['required', 'string', 'max:100'],
            'channel_name' => ['required', 'string', 'max:100', 'regex:/^private-conversations\\.[0-9a-f-]{36}$/']]);

        return Broadcast::auth($request);
    }
}
