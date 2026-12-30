<?php

namespace Tests\Feature\Http\Contact;

use App\Models\Category;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConfirmTest extends TestCase
{
    use RefreshDatabase;

    public function test_confirmation_page_displays_submitted_values(): void
    {
        $category = Category::factory()->create();
        $tags = Tag::factory()->count(2)->create();

        $data = [
            'category_id' => $category->id,
            'first_name' => 'テスト名',
            'last_name' => 'テスト姓',
            'gender' => 1,
            'email' => 'test@example.com',
            'tel' => '00000000000',
            'address' => 'テストアドレス',
            'building' => 'テスト建物',
            'tag_ids' => $tags->pluck('id')->all(),
            'detail' => 'テストお問い合わせ内容',
        ];

        $response = $this->post(route('contacts.confirm'), $data);

        $response->assertOk();
        $response->assertViewIs('contact.confirm');

        $response->assertSeeText('テスト姓 テスト名');
        $response->assertSeeText('男性');
        $response->assertSeeText('test@example.com');
        $response->assertSeeText('00000000000');
        $response->assertSeeText('テストアドレス');
        $response->assertSeeText('テスト建物');
        $response->assertSeeText($category->content);
        $response->assertSeeText('テストお問い合わせ内容');

        foreach ($tags as $tag) {
            $response->assertSeeText($tag->name);
        }
    }

    public function test_confirmation_form_displays_action_buttons(): void
    {
        $category = Category::factory()->create();
        $tags = Tag::factory()->count(2)->create();

        $data = [
            'category_id' => $category->id,
            'first_name' => 'テスト名',
            'last_name' => 'テスト姓',
            'gender' => 1,
            'email' => 'test@example.com',
            'tel' => '00000000000',
            'address' => 'テストアドレス',
            'building' => 'テスト建物',
            'tag_ids' => $tags->pluck('id')->all(),
            'detail' => 'テストお問い合わせ内容',
        ];

        $response = $this->post(route('contacts.confirm'), $data);

        $response->assertOk();
        $response->assertViewIs('contact.confirm');

        $response->assertSeeText('送信');
        $response->assertSee(
            'action="'.route('contacts.store', [], false).'"',
            false,
        );

        $response->assertSeeText('修正');
        $response->assertSee('onclick="history.back()"', false);
    }

    public function test_confirmation_does_not_save_contact(): void
    {
        $category = Category::factory()->create();
        $tags = Tag::factory()->count(2)->create();

        $data = [
            'category_id' => $category->id,
            'first_name' => 'テスト名',
            'last_name' => 'テスト姓',
            'gender' => 1,
            'email' => 'test@example.com',
            'tel' => '00000000000',
            'address' => 'テストアドレス',
            'building' => 'テスト建物',
            'tag_ids' => $tags->pluck('id')->all(),
            'detail' => 'テストお問い合わせ内容',
        ];

        $response = $this->post(route('contacts.confirm'), $data);

        $response->assertOk();
        $response->assertViewIs('contact.confirm');

        $this->assertDatabaseCount('contacts', 0);
        $this->assertDatabaseCount('contact_tag', 0);
    }
}
