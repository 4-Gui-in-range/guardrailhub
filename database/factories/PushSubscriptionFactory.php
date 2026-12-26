<?php

namespace Database\Factories;

use App\Models\PushSubscription;
use App\Models\User;
use App\Support\VapidKeys;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PushSubscription>
 */
class PushSubscriptionFactory extends Factory
{
    public function definition(): array
    {
        $endpoint = 'https://example.com/push/'.fake()->unique()->uuid();
        $keys = VapidKeys::generate();

        return [
            'user_id' => User::factory()->approver(),
            'endpoint' => $endpoint,
            'endpoint_hash' => PushSubscription::hashEndpoint($endpoint),
            'public_key' => $keys['public_key'],
            'auth_token' => VapidKeys::base64UrlEncode(random_bytes(16)),
            'content_encoding' => 'aes128gcm',
        ];
    }
}
