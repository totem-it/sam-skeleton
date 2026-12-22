<?php

declare(strict_types=1);

namespace Totem\SamSkeleton\Tests\Auth;

use Illuminate\Foundation\Auth\User;

class FixtureUser extends User
{
    protected $guarded = [];

    /**
     * @param array<string, mixed> $attributes
     */
    public function __construct(array $attributes = [])
    {
        parent::__construct([...$attributes,
            'password' => 'aaa',
            'firstname' => 'John',
            'lastname' => 'Doe',
        ]);
    }
}
