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
    /** Nobody can register an address here, see RegisterRequest. */
    public const string DOMAIN = 'demo.invalid';

    public const string EMAIL = 'visitor@'.self::DOMAIN;

    /**
     * Created as a demo account in one write, so there is never a moment when
     * it is anything else, and only ever a demo account is returned.
     */
    public function visitor(): User
    {
        return User::where('email', self::EMAIL)->where('is_demo', true)->first()
            ?? User::unguarded(fn () => User::createOrFirst(
                ['email' => self::EMAIL, 'is_demo' => true],
                ['name' => 'Jana Ukázková', 'password' => Str::random(64)],
            ));
    }
}
