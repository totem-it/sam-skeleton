<?php

declare(strict_types=1);

namespace Totem\SamSkeleton\Tests\Resource\Fixtures;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property bool $is_published
 */
class FixtureModel extends Model
{
    protected $guarded = [];

    /**
     * @param array<string, mixed> $attributes
     */
    public function __construct(array $attributes = [])
    {
        parent::__construct([...$attributes,
            'id' => 5,
            'is_published' => true,
        ]);
    }
}
