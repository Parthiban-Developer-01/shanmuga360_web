<?php

namespace Database\Seeders;

use Carbon\Carbon;
use App\Models\Category;
use Illuminate\Database\Seeder;
use App\Models\Category_translation;

class ConsultCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // Add Video Call Category
        $videocall_id = Category::insertGetId([
            'status' => 1,
            'is_core' => 1,
            'type_id' => 15,
            'position' => 1,
            'parent_id' => 1,  // Consultant category ID
            'is_visible' => 1,
            'show_wishlist' => 1,
            'display_mode' => 1,
            'slug' => 'videocall',
            'can_add_products' => 1,
            'updated_at' => Carbon::now(),
            'created_at' => Carbon::now(),
        ]);

        Category_translation::create([
            'language_id' => 1,
            'meta_keywords' => '',
            'name' => 'Video Call',
            'meta_description' => '',
            'meta_title' => 'Video Call',
            'category_id' => $videocall_id
        ]);

        // Add Voice Call Category
        $voicecall_id = Category::insertGetId([
            'status' => 1,
            'is_core' => 1,
            'type_id' => 15,
            'position' => 1,
            'parent_id' => 1,  // Consultant category ID
            'is_visible' => 1,
            'display_mode' => 1,
            'slug' => 'voicecall',
            'can_add_products' => 1,
            'updated_at' => Carbon::now(),
            'created_at' => Carbon::now(),
        ]);

        Category_translation::create([
            'language_id' => 1,
            'trans-slug' => '',
            'meta_keywords' => '',
            'name' => 'Voice Call',
            'meta_description' => '',
            'meta_title' => 'Voice Call',
            'category_id' => $voicecall_id
        ]);

        // Add Chat Category
        $chat_id = Category::insertGetId([
            'status' => 1,
            'is_core' => 1,
            'type_id' => 15,
            'position' => 1,
            'parent_id' => 1,  // Consultant category ID
            'is_visible' => 1,
            'display_mode' => 1,
            'slug' => 'chat',
            'can_add_products' => 1,
            'updated_at' => Carbon::now(),
            'created_at' => Carbon::now(),
        ]);

        Category_translation::create([
            'language_id' => 1,
            'trans-slug' => '',
            'meta_keywords' => '',
            'name' => 'Chat',
            'meta_description' => '',
            'meta_title' => 'Chat',
            'category_id' => $chat_id
        ]);
    }
}
