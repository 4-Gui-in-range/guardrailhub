<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_audit_log_cannot_be_updated(): void
    {
        $auditLog = AuditLog::factory()->create();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Audit logs are append-only.');

        $auditLog->update(['event' => 'tampered']);
    }

    public function test_audit_log_cannot_be_deleted(): void
    {
        $auditLog = AuditLog::factory()->create();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Audit logs are append-only.');

        $auditLog->delete();
    }

    public function test_action_request_cannot_be_deleted_while_audit_logs_exist(): void
    {
        $auditLog = AuditLog::factory()->create();

        $this->expectException(QueryException::class);

        $auditLog->actionRequest->delete();
    }
}
