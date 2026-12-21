<?php

namespace Splicewire\Beam\Accounts\Tests\Fixtures;

use Laravel\Passkeys\Contracts\PasskeyUser;
use Laravel\Passkeys\PasskeyAuthenticatable;
use Laravel\Sanctum\HasApiTokens;

/** The suite's fixture user, able to hold passkeys and personal access tokens as a host's user model does. */
class PasskeyCeremonyUser extends User implements PasskeyUser
{
    use HasApiTokens;
    use PasskeyAuthenticatable;

    protected $table = 'users';

    /** Relations key on `user_id`, as on a host's `User`, not on this subclass's class name. */
    public function getForeignKey(): string
    {
        return 'user_id';
    }
}
