<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Administration;

use App\Controllers\Controller;
use App\Services\Administration\Commands\CreateCatalogueTaxonomyCommand;
use App\Services\Administration\Commands\UpdateCatalogueTaxonomyCommand;
use App\Validators\CreateCatalogueTaxonomyRequest;
use App\Validators\UpdateCatalogueTaxonomyRequest;
use Illuminate\Http\JsonResponse;

final class CatalogueTaxonomyController extends Controller
{
    public function store(CreateCatalogueTaxonomyRequest $request, CreateCatalogueTaxonomyCommand $command): JsonResponse
    {
        $data = $request->validated();
        $record = $command->createCatalogueTaxonomy(
            $request->authenticatedUser(), $data['type'], $data['name'], $data['parentId'] ?? null, $data['reason'],
        );
        return response()->json(['data' => $record], 201);
    }

    public function update(string $type, string $taxonomyId, UpdateCatalogueTaxonomyRequest $request, UpdateCatalogueTaxonomyCommand $command): JsonResponse
    {
        $data = $request->validated();
        $changes = array_intersect_key($data, array_flip(['name', 'isActive']));
        return response()->json(['data' => $command->updateCatalogueTaxonomy(
            $request->authenticatedUser(), $type, $taxonomyId, $changes, $data['reason'],
        )]);
    }
}
