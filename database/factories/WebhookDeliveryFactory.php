<?php

namespace Database\Factories;

use App\Models\ActionRequest;
use App\Models\WebhookDelivery;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WebhookDelivery>
 */
class WebhookDeliveryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'action_request_id' => ActionRequest::factory(),
            'http_status' => 500,
            'attempts' => 3,
            'response_body' => 'unavailable',
            'delivered_at' => null,
            'last_error' => 'HTTP 500',
        ];
    }
}
