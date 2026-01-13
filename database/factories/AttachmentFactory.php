<?php

namespace Database\Factories;

use App\Models\Attachment;
use App\Models\Hotel;
use App\Models\MenuItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class AttachmentFactory extends Factory
{
    protected $model = Attachment::class;

    public function definition(): array
    {
        $fileName = $this->faker->word . '.' . $this->faker->fileExtension;

        return [
            'file_name' => $fileName,
            'file_type' => $this->faker->mimeType,
            'file_size' => $this->faker->numberBetween(1024, 5000000),
            'file_path' => 'attachments/' . $fileName,
            // Owner fields (hotel_id, item_id, user_id, attachment_type) should be set by the seeder
        ];
    }
}
