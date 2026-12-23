<?php

declare(strict_types=1);

namespace Totem\SamSkeleton\Tests;

use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Database\Eloquent\Model;
use Totem\SamSkeleton\Tests\Auth\FixtureUser as AuthFixtureUser;
use Totem\SamSkeleton\Tests\Filterable\FixtureUser as FilterableFixtureUser;
use Totem\SamSkeleton\Tests\Resource\Fixtures\FixtureModel;

uses(TestCase::class);

it('keeps the global mass assignment guard state when constructing fixtures', function (): void {
    $originalUnguarded = Model::isUnguarded();
    $fixtureClasses = [
        AuthFixtureUser::class,
        FilterableFixtureUser::class,
        FixtureModel::class,
    ];

    try {
        foreach ([false, true] as $unguarded) {
            Model::unguard($unguarded);

            foreach ($fixtureClasses as $fixtureClass) {
                $model = new $fixtureClass(['custom_attribute' => 'value']);

                expect(Model::isUnguarded())->toBe($unguarded)
                    ->and($model->getAttribute('custom_attribute'))->toBe('value');
            }
        }

        Model::reguard();

        $protectedModel = new class () extends Model {};

        expect(fn () => $protectedModel->fill(['unfillable' => 'value']))
            ->toThrow(MassAssignmentException::class);
    } finally {
        Model::unguard($originalUnguarded);
    }
});
