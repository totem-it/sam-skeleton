<?php

declare(strict_types=1);

namespace Totem\SamSkeleton\Bundles\Resource;

use Illuminate\Http\Request;

trait AdditionalResourceData
{
    /**
     * @return array{apiVersion: string}
     */
    public function with(Request $request): array
    {
        return [
            'apiVersion' => config('app.api'),
        ];
    }
}
