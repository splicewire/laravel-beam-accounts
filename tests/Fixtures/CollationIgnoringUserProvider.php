<?php

namespace Splicewire\Beam\Accounts\Tests\Fixtures;

use Illuminate\Auth\EloquentUserProvider;

/**
 * Stands in for a database collation that gives U+200B (zero width space) no weight, as a Unicode collation does. The
 * suite's SQLite database compares bytes, so without it no two spellings of one address can reach one account.
 * Fortify advisory PKSA-z1cq-bhzt-f8td is a login throttle keyed by the typed username under such a collation.
 */
class CollationIgnoringUserProvider extends EloquentUserProvider
{
    public function retrieveByCredentials(array $credentials)
    {
        return parent::retrieveByCredentials(array_map(
            fn (mixed $value): mixed => is_string($value) ? str_replace("\u{200B}", '', $value) : $value,
            $credentials,
        ));
    }
}
