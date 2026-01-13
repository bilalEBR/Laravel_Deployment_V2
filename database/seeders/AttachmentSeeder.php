<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Attachment;
use App\Models\User;
use App\Models\Hotel;
use App\Models\MenuItem;
use App\Models\Promotion;
use Illuminate\Support\Facades\Schema;

class AttachmentSeeder extends Seeder
{
    public function run(): void
    {
        Schema::disableForeignKeyConstraints();
        Attachment::truncate();
        Schema::enableForeignKeyConstraints();

        // ✅ Create 20 SAFE attachments (always owned)
        for ($i = 0; $i < 20; $i++) {
            $ownerType = collect(['hotel', 'user', 'item','promotion'])->random();

            Attachment::factory()->create([
                'hotel_id' => $ownerType === 'hotel' ? Hotel::inRandomOrder()->value('hotel_id') : null,
                'user_id'  => $ownerType === 'user'  ? User::inRandomOrder()->value('user_id')  : null,
                'item_id'  => $ownerType === 'item'  ? MenuItem::inRandomOrder()->value('item_id') : null,
                'promotion_id' => $ownerType === 'promotion'  ? Promotion::inRandomOrder()->value('promotion_id') : null,
                'attachment_type' => $ownerType . '_photo',
            ]);
        }

        // ✅ Guarantee every user has an avatar
        User::all()->each(function (User $user) {
            Attachment::factory()->create([
                'hotel_id' => null,
                'item_id'  => null,
                'user_id'  => $user->user_id,
                'promotion_id' => null,
                'attachment_type' => 'user_avatar',
            ]);
        });

        $this->command->info('✅ Attachments seeded with 100% valid ownership.');
    }
}
