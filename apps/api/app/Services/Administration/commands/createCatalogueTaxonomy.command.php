<?php

declare(strict_types=1);

namespace App\Services\Administration\Commands;

use App\Errors\ValidationErrorMessage;
use App\Constants\AuditConstants;
use App\Enums\PlatformPermission;
use App\Errors\PlatformPermissionRequiredException;
use App\Interfaces\CatalogueTaxonomyRepositoryInterface;
use App\Models\User;
use App\Services\Administration\Queries\VerifyPlatformPermissionQuery;
use Illuminate\Validation\ValidationException;

final readonly class CreateCatalogueTaxonomyCommand
{
    public function __construct(
        private CatalogueTaxonomyRepositoryInterface $repository,
        private VerifyPlatformPermissionQuery $verifyPlatformPermission,
    ) {
    }

    public function createCatalogueTaxonomy(User $administrator, string $type, string $name, ?string $parentId, string $reason): array
    {
        if (! $this->verifyPlatformPermission->verifyPlatformPermission($administrator, PlatformPermission::CatalogueManage)) {
            throw new PlatformPermissionRequiredException(PlatformPermission::CatalogueManage->value);
        }
        if (mb_strlen(trim($reason)) < AuditConstants::MINIMUM_REASON_LENGTH) {
            throw ValidationException::withMessages(['reason' => ValidationErrorMessage::PROVIDE_A_REASON_FOR_THIS_CATALOGUE_CHANGE]);
        }
        return $this->repository->createTaxonomy($administrator, $type, $name, $parentId, $reason);
    }

}
