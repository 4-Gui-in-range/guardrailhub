<?php

namespace Database\Factories;

use App\Enums\ActorType;
use App\Models\ActionRequest;
use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AuditLog>
 */
class AuditLogFactory extends Factory
{
    public function definition(): array
    {
        return [
            'action_request_id' => ActionRequest::factory(),
            'actor_type' => ActorType::System,
            'actor_id' => null,
            'event' => 'created',
            'snapshot_json' => ['status' => 'PENDING_APPROVAL'],
            'ip_address' => '127.0.0.1',
        ];
    }
}
