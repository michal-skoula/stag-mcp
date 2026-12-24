<?php

namespace App\Services\Demo;

use App\Models\User;
use Illuminate\Support\Str;

/**
 * The account anonymous visitors of the website chat borrow. Nobody can sign
 * in to it: the password is random and thrown away.
 */
class DemoAccount
{
    public const string EMAIL = 'visitor@demo.invalid';

    public function visitor(): User
    {
        $user = User::where('email', self::EMAIL)->first();

        if ($user !== null) {
            return $user;
        }

        $user = User::createOrFirst(['email' => self::EMAIL], ['name' => 'Jana Ukázková', 'password' => Str::random(64)]);
        $user->forceFill(['is_demo' => true])->save();

        return $user;
    }
}
