<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $data = [
            [
                'name' => 'Coding',
                'slug' => 'coding',
            ],
            [
                'name' => 'DevOps',
                'slug' => 'devops',
            ],
            [
                'name' => 'Databases',
                'slug' => 'databases',
            ],
            [
                'name' => 'MySQL',
                'slug' => 'mysql',
            ],
            [
                'name' => 'Programming Languages',
                'slug' => 'programming-languages',
            ],
            [
                'name' => 'Frameworks',
                'slug' => 'frameworks',
            ],
            [
                'name' => 'Web Development',
                'slug' => 'web-development',
            ],
            [
                'name' => 'Cloud Computing',
                'slug' => 'cloud-computing',
            ],
            [
                'name' => 'Cybersecurity',
                'slug' => 'cybersecurity',
            ],
            [
                'name' => 'PHP',
                'slug' => 'php',
            ],
            [
                'name' => 'React',
                'slug' => 'react',
            ],
            [
                'name' => 'Next',
                'slug' => 'next',
            ],
            [
                'name' => 'AWS',
                'slug' => 'aws',
            ],
        ];

        foreach ($data as $item) {
            Category::updateOrCreate(
                ['slug' => $item['slug']],
                ['name' => $item['name']],
            );
        }
    }
}
