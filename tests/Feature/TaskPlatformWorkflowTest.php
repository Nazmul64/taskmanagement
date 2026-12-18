<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Audit\Models\AdminActivityLog;
use App\Modules\Subscription\Models\SubscriptionPlan;
use App\Modules\Subscription\Services\SubscriptionEngineService;
use App\Modules\Subscription\Services\SubscriptionPlanService;
use App\Modules\Task\Models\Task;
use App\Modules\Task\Models\TaskAllocation;
use App\Modules\Task\Models\TaskCategory;
use App\Modules\Task\Models\TaskSubmission;
use App\Modules\Task\Services\TaskVerificationService;
use App\Modules\Wallet\Models\WalletTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class TaskPlatformWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_login_with_configured_credentials(): void
    {
        $this->seed();

        $response = $this->post('/admin/login', [
            'email' => 'admin@gmail.com',
            'password' => 'admin@gmail.com',
        ]);

        $response->assertRedirect('/admin/dashboard');
        $this->assertAuthenticated();
    }

    public function test_expired_or_missing_subscription_cannot_submit_tasks(): void
    {
        $this->seed();
        $user = User::factory()->create(['role' => 'user', 'phone' => '01800000001']);
        $task = Task::where('required_evidence_type', 'screenshot')->firstOrFail();

        Storage::fake('public');

        $response = $this->actingAs($user, 'sanctum')->postJson("/api/tasks/{$task->id}/submit", [
            'evidence' => UploadedFile::fake()->image('proof.png'),
        ]);

        $response->assertStatus(422)
            ->assertJsonFragment(['message' => 'Active subscription required. Expired or suspended subscriptions cannot claim tasks.']);
    }

    public function test_screenshot_submission_admin_approval_credits_wallet_once_only(): void
    {
        $this->seed();
        Storage::fake('public');

        $admin = User::where('email', 'admin@gmail.com')->firstOrFail();
        $user = User::where('email', 'user@gmail.com')->firstOrFail();
        $task = Task::where('required_evidence_type', 'screenshot')->firstOrFail();

        $response = $this->actingAs($user, 'sanctum')->postJson("/api/tasks/{$task->id}/submit", [
            'evidences' => [UploadedFile::fake()->image('youtube_sub.png')],
            'user_notes' => 'Subscribed and turned on bell',
        ]);

        $response->assertStatus(201);
        $submission = TaskSubmission::latest('id')->firstOrFail();
        $this->assertEquals('pending', $submission->status);
        $this->assertFalse($submission->reward_credited);
        $this->assertCount(1, $submission->evidences);

        // Admin approves
        $verifier = app(TaskVerificationService::class);
        $verifier->approve($submission, $admin);

        $user->refresh();
        $this->assertEquals((float) $task->reward_amount, (float) $user->wallet_balance);
        $this->assertEquals(1, WalletTransaction::where('user_id', $user->id)->count());
        $this->assertTrue(AdminActivityLog::where('action', 'approve_submission')->exists());

        // Attempting to approve again MUST fail (no duplicate credit)
        $this->expectException(RuntimeException::class);
        $verifier->approve($submission->fresh(), $admin);
    }

    public function test_website_visit_timer_task_enforces_server_side_duration_and_auto_credits(): void
    {
        $this->seed();

        $user = User::where('email', 'user@gmail.com')->firstOrFail();
        $timerTask = Task::where('verification_method', 'auto_timer')->firstOrFail();

        // Start task session
        $startRes = $this->actingAs($user, 'sanctum')->postJson("/api/tasks/{$timerTask->id}/start");
        $startRes->assertStatus(200);
        $token = $startRes->json('allocation.visit_token');

        // Immediate submit before 15s must fail
        $earlyRes = $this->actingAs($user, 'sanctum')->postJson("/api/tasks/{$timerTask->id}/submit", [
            'visit_token' => $token,
        ]);
        $earlyRes->assertStatus(422);

        // Simulate 20 seconds elapsed on server allocation
        TaskAllocation::where('visit_token', $token)->update([
            'started_at' => now()->subSeconds(20),
        ]);

        $okRes = $this->actingAs($user, 'sanctum')->postJson("/api/tasks/{$timerTask->id}/submit", [
            'visit_token' => $token,
        ]);
        $okRes->assertStatus(201);

        $user->refresh();
        $this->assertEquals((float) $timerTask->reward_amount, (float) $user->wallet_balance);
    }

    public function test_plan_with_transactions_is_soft_deleted(): void
    {
        $this->seed();

        $planService = app(SubscriptionPlanService::class);
        $starter = SubscriptionPlan::where('name', 'Starter')->firstOrFail();

        $mode = $planService->delete($starter);

        $this->assertEquals('soft_deleted', $mode);
        $this->assertSoftDeleted('subscription_plans', ['id' => $starter->id]);
    }
}
