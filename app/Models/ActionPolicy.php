<?php

namespace App\Models;

use Database\Factories\ActionPolicyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['action_type', 'max_auto_approve_amount', 'requires_human', 'sla_minutes'])]
class ActionPolicy extends Model
{
    /** @use HasFactory<ActionPolicyFactory> */
    use HasFactory;

    protected $table = 'policies';

    protected function casts(): array
    {
        return [
            'max_auto_approve_amount' => 'decimal:2',
            'requires_human' => 'boolean',
            'sla_minutes' => 'integer',
        ];
    }
}
