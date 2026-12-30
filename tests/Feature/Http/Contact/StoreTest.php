<?php

namespace Tests\Feature\Http\Contact;

use App\Enums\GenderStatus;
use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_store_contact_and_redirect_to_thanks_page(): void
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

        $response = $this->post(route('contacts.store'), $data);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('contacts.thanks'));

        $this->assertDatabaseHas('contacts', [
            'category_id' => $category->id,
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'gender' => GenderStatus::Male,
            'email' => $data['email'],
            'tel' => $data['tel'],
            'address' => $data['address'],
            'building' => $data['building'],
            'detail' => $data['detail'],
        ]);

        $contact = Contact::where('email', $data['email'])->firstOrFail();

        foreach ($tags as $tag) {
            $this->assertDatabaseHas('contact_tag', [
                'contact_id' => $contact->id,
                'tag_id' => $tag->id,
            ]);
        }
    }

    public function test_can_store_contact_without_tags(): void
    {
        $category = Category::factory()->create();

        $data = [
            'category_id' => $category->id,
            'first_name' => 'テスト名',
            'last_name' => 'テスト姓',
            'gender' => 1,
            'email' => 'test@example.com',
            'tel' => '00000000000',
            'address' => 'テストアドレス',
            'building' => 'テスト建物',
            'detail' => 'テストお問い合わせ内容',
        ];

        $response = $this->post(route('contacts.store'), $data);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('contacts.thanks'));

        $this->assertDatabaseHas('contacts', [
            'category_id' => $category->id,
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'gender' => GenderStatus::Male,
            'email' => $data['email'],
            'tel' => $data['tel'],
            'address' => $data['address'],
            'building' => $data['building'],
            'detail' => $data['detail'],
        ]);

        $this->assertDatabaseCount('contact_tag', 0);
    }

    public function test_cannot_store_contact_with_invalid_input(): void
    {
        $category = Category::factory()->create();
        $tags = Tag::factory()->count(2)->create();

        $data = [
            'category_id' => $category->id,
            'first_name' => '',
            'last_name' => 'テスト姓',
            'gender' => 1,
            'email' => 'test@example.com',
            'tel' => '00000000000',
            'address' => 'テストアドレス',
            'building' => 'テスト建物',
            'tag_ids' => $tags->pluck('id')->all(),
            'detail' => 'テストお問い合わせ内容',
        ];

        $response = $this->post(route('contacts.store'), $data);

        $response->assertSessionHasErrors('first_name');

        $this->assertDatabaseCount('contacts', 0);
        $this->assertDatabaseCount('contact_tag', 0);
    }
}
