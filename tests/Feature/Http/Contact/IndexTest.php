<?php

namespace Tests\Feature\Http\Contact;

use App\Models\Category;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_contact_form_displays_input_items(): void
    {
        $response = $this->get(route('contacts.index'));

        $response->assertOk();
        $response->assertViewIs('contact.index');

        $response->assertSeeText('お名前');
        $response->assertSeeText('性別');
        $response->assertSeeText('メールアドレス');
        $response->assertSeeText('電話番号');
        $response->assertSeeText('住所');
        $response->assertSeeText('建物名');
        $response->assertSeeText('お問い合わせの種類');
        $response->assertSeeText('タグ');
        $response->assertSeeText('お問い合わせ内容');
    }

    public function test_contact_form_displays_categories_and_tags(): void
    {
        $category1 = Category::factory()->create();
        $category2 = Category::factory()->create();

        $tag1 = Tag::factory()->create();
        $tag2 = Tag::factory()->create();

        $response = $this->get(route('contacts.index'));

        $response->assertOk();
        $response->assertViewIs('contact.index');

        $response->assertSeeText($category1->content);
        $response->assertSeeText($category2->content);
        $response->assertSeeText($tag1->name);
        $response->assertSeeText($tag2->name);
    }
}
