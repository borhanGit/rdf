<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HelpSupportTest extends TestCase
{
    use RefreshDatabase;

    public function test_help_page_renders_with_default_faqs(): void
    {
        $this->get(route('pages.help-support'))
            ->assertOk()
            ->assertSee('Help & Support')
            ->assertSee('How long does delivery take?')
            ->assertSee('What is your return and refund policy?');
    }

    public function test_help_page_shows_saved_faqs_instead_of_defaults(): void
    {
        $user = User::factory()->create(['is_admin' => true]);

        $this->actingAs($user)->post(route('admin.settings.help-faq.update'), [
            'help_faqs' => [
                ['q' => 'Do you deliver on Friday?', 'a' => 'Yes, we deliver every day including Friday.'],
                ['q' => 'Can I pay with bKash?', 'a' => 'bKash payment is coming soon.'],
            ],
        ])->assertRedirect()->assertSessionHas('success');

        $stored = json_decode(Setting::get('help_faqs'), true);
        $this->assertSame('Do you deliver on Friday?', $stored[0]['q']);

        $this->get(route('pages.help-support'))
            ->assertOk()
            ->assertSee('Do you deliver on Friday?')
            ->assertSee('Can I pay with bKash?')
            ->assertDontSee('How long does delivery take?');
    }

    public function test_help_faq_validation_requires_question_and_answer(): void
    {
        $user = User::factory()->create(['is_admin' => true]);

        $this->actingAs($user)->post(route('admin.settings.help-faq.update'), [
            'help_faqs' => [
                ['q' => '', 'a' => ''],
            ],
        ])->assertSessionHasErrors(['help_faqs.0.q', 'help_faqs.0.a']);
    }

    public function test_footer_links_to_help_page(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee(route('pages.help-support'), false);
    }
}
