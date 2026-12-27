<?php

namespace Database\Seeders;

use App\Models\Contact;
use App\Models\Category;
use App\Models\Tag;
use Illuminate\Database\Seeder;

/**
 * Contactの初期データ
 * 20件のお問い合わせにランダムなカテゴリと1, 2件のランダムなタグを紐づける。
 */
class ContactSeeder extends Seeder
{
    public function run(): void
    {
        $contacts = Contact::factory()->count(20)->create(fn () => [
            'category_id' => Category::inRandomOrder()->value('id'),
        ]);

        foreach ($contacts as $contact) {
            $tagIds = Tag::inRandomOrder()
                ->limit(fake()->numberBetween(1, 2))
                ->pluck('id');

            $contact->tags()->attach($tagIds);
        }


        //こっちでも可 (makeで仮で作ってからassiciateで問い合わせ、そこで保存)
        // $contacts = Contact::factory()->count(20)->make([
        //     'category_id' => null,
        // ]);

        // foreach ($contacts as $contact) {
        //     $category = Category::inRandomOrder()->firstOrFail();

        //     $contact->category()->associate($category);
        //     $contact->save();
        // }
    }
}
