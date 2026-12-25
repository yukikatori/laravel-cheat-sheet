<?php

namespace Tests\Unit\Models;

use App\Enums\GenderStatus;
use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactTest extends TestCase
{
    use RefreshDatabase;

    public function test_contact_relation_returns_assigned_category(): void
    {
        $category = Category::factory()->create();

        $contact = Contact::factory()->create([
            'category_id' => $category->id,
        ]);

        $target = $contact->category;

        $this->assertTrue($target->is($category));
    }

    public function test_contact_does_not_return_unrelated_category(): void
    {
        $category = Category::factory()->create();
        $otherCategory = Category::factory()->create();

        $contact = Contact::factory()->create([
            'category_id' => $category->id,
        ]);

        $target = $contact->category;

        $this->assertTrue($target->is($category));
        $this->assertFalse($target->is($otherCategory));
    }

    public function test_contact_relation_returns_assigned_tags(): void
    {
        $tag1 = Tag::factory()->create();
        $tag2 = Tag::factory()->create();
        $contact = Contact::factory()->create();

        $contact->tags()->attach([$tag1->id, $tag2->id]);

        $target = $contact->tags;

        $this->assertCount(2, $target);
        $this->assertTrue($target->contains($tag1));
        $this->assertTrue($target->contains($tag2));
    }

    public function test_contact_does_not_return_unrelated_tags(): void
    {
        $tag1 = Tag::factory()->create();
        $tag2 = Tag::factory()->create();
        $tag3 = Tag::factory()->create();
        $contact = Contact::factory()->create();

        $contact->tags()->attach([$tag1->id, $tag2->id]);

        $target = $contact->tags;

        $this->assertCount(2, $target);
        $this->assertTrue($target->contains($tag1));
        $this->assertTrue($target->contains($tag2));
        $this->assertFalse($target->contains($tag3));
    }

    public function test_gender_cast_converts_to_enum(): void
    {
        $contact = Contact::factory()->create([
            'gender' => GenderStatus::Male,
        ]);

        $contact->refresh();

        $this->assertInstanceOf(GenderStatus::class, $contact->gender);
        $this->assertSame(GenderStatus::Male, $contact->gender);
    }
}
