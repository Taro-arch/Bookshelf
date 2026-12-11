<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class ReviewLikeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {

        // ユーザーID1のレビューへの「いいね」

        $user = User::find(1);
        $user->likedReviews()->syncWithoutDetaching([2, 4, 5]);

        // ユーザーID2のレビューへの「いいね」

        $user = User::find(2);
        $user->likedReviews()->syncWithoutDetaching([3]);

        // ユーザーID3のレビューへの「いいね」

        $user = User::find(3);
        $user->likedReviews()->syncWithoutDetaching([4, 7, 10]);

        // ユーザーID4のレビューへの「いいね」

        $user = User::find(4);
        $user->likedReviews()->syncWithoutDetaching([7, 8, 9]);

        // ユーザーID5のレビューへの「いいね」

        $user = User::find(5);
        $user->likedReviews()->syncWithoutDetaching([1, 4, 10, 11]);

    }
}
