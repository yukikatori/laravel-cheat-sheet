<?php

namespace Tests\Feature\Http\Contact;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ThanksTest extends TestCase
{
    use RefreshDatabase;

    public function test_thanks_page_displays_completion_message_and_home_link(): void
    {
        $response = $this->get(route('contacts.thanks'));

        $response->assertOk();
        $response->assertViewIs('contact.thanks');

        $response->assertSeeText('お問い合わせありがとうございました');

        $response->assertSeeText('HOME');
        $response->assertSee('href="/"', false);
    }
}
