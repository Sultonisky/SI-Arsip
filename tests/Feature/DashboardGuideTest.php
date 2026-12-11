<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardGuideTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_open_the_usage_guide(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('guide'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard/Guide/Index'));
    }

    public function test_faq_url_redirects_to_the_usage_guide(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('faq'))
            ->assertRedirect(route('guide'));
    }

    public function test_usage_guide_requires_authentication(): void
    {
        $this->get(route('guide'))
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_user_downloads_the_usage_guide_as_a_pdf(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->get(route('guide.download'));

        $response->assertDownload('panduan-penggunaan-siarsip.pdf')
            ->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
        $this->assertStringContainsString('/Subtype /Image', $response->getContent());
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'action' => 'guide.download',
            'method' => 'GET',
        ]);
    }

    public function test_pdf_download_requires_authentication(): void
    {
        $this->get(route('guide.download'))
            ->assertRedirect(route('login'));
    }

    public function test_faq_compatibility_url_requires_authentication(): void
    {
        $this->get(route('faq'))
            ->assertRedirect(route('login'));
    }
}
