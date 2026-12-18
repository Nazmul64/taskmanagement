<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Subscription\Models\SubscriptionPlan;
use App\Modules\Subscription\Services\SubscriptionEngineService;
use App\Modules\Task\Models\Task;
use App\Modules\Task\Models\TaskCategory;
use App\Modules\Task\Models\TaskSubmission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CustomerWebFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_customer_website_flow_from_registration_to_screenshot_submission(): void
    {
        Storage::fake('public');

        $plan = SubscriptionPlan::create([
            'name' => 'Starter Web Pack',
            'slug' => 'starter-web-pack',
            'description' => 'Complete 5 tasks per day.',
            'price_bdt' => 500,
            'duration_value' => 30,
            'duration_unit' => 'days',
            'daily_task_limit' => 5,
            'min_withdrawal_eligibility' => 200,
            'status' => 'active',
            'display_order' => 1,
        ]);

        $category = TaskCategory::create([
            'name' => 'Social Media',
            'slug' => 'social-media',
            'is_active' => true,
            'display_order' => 1,
        ]);

        $task = Task::create([
            'task_category_id' => $category->id,
            'title' => 'Like Facebook Page & Upload Screenshot',
            'description' => 'Visit the page, click Like, and upload a screenshot.',
            'instructions' => '1. Open page 2. Click Like 3. Upload screenshot',
            'reference_url' => 'https://example.com',
            'reward_amount' => 25,
            'required_evidence_type' => 'screenshot',
            'required_stay_seconds' => 0,
            'allow_multiple_evidence' => false,
            'max_evidence_size_kb' => 5120,
            'verification_method' => 'manual_review',
            'status' => 'active',
        ]);

        // 1. Landing page renders packages
        $this->get('/')
            ->assertOk()
            ->assertSee('Starter Web Pack');

        // 2. Customer registers and is redirected to subscription packages
        $this->post('/register', [
            'name' => 'Web Customer',
            'email' => 'webcustomer@example.com',
            'phone' => '01711112222',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertRedirect(route('customer.subscriptions.index'));

        $user = User::where('email', 'webcustomer@example.com')->firstOrFail();

        // 3. Customer purchases subscription with payment proof
        $this->actingAs($user)
            ->post('/subscriptions/purchase', [
                'subscription_plan_id' => $plan->id,
                'payment_method' => 'bkash',
                'sender_number' => '01711112222',
                'transaction_id' => 'TRXWEB12345',
                'payment_proof' => UploadedFile::fake()->image('payment.jpg'),
            ])
            ->assertRedirect(route('customer.subscriptions.history'));

        // 4. Admin verifies payment so subscription becomes active
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@test.com',
            'phone' => '01800000000',
            'password' => 'password',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $payment = $user->subscriptions()->firstOrFail()->payments()->firstOrFail();
        app(SubscriptionEngineService::class)->verifyPayment($payment, $admin, 'Verified');

        // 5. Customer views dashboard, tasks, and task detail
        $this->actingAs($user)->get('/dashboard')->assertOk()->assertSee('Starter Web Pack');
        $this->actingAs($user)->get('/tasks')->assertOk()->assertSee($task->title);
        $this->actingAs($user)->get("/tasks/{$task->id}")->assertOk()->assertSee('Submit Task Proof');

        // 6. Customer uploads screenshot proof -> goes to pending Admin review
        $this->actingAs($user)
            ->post("/tasks/{$task->id}/submit", [
                'evidences' => [UploadedFile::fake()->image('proof.png')],
                'user_notes' => 'Liked from my account',
            ])
            ->assertRedirect(route('customer.submissions.index'));

        $submission = TaskSubmission::where('user_id', $user->id)->where('task_id', $task->id)->firstOrFail();
        $this->assertSame('pending', $submission->status);
        $this->assertCount(1, $submission->evidences);

        // 7. Customer views submissions, wallet, and notifications
        $this->actingAs($user)->get('/submissions')->assertOk()->assertSee($submission->submission_code);
        $this->actingAs($user)->get('/wallet')->assertOk()->assertSee('My Wallet');
        $this->actingAs($user)->get('/notifications')->assertOk()->assertSee('Notifications');
    }
}
