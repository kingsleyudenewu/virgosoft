<?php

namespace App\Actions\Order;

use App\DTOs\ProfileDTO;
use App\Models\User;

class GetProfileAction
{
    public function execute(User $user): ProfileDTO
    {
        $assets = $user->assets()->get();

        return ProfileDTO::fromUser($user, $assets);
    }
}
