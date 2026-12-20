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

final readonly class UpdateCatalogueTaxonomyCommand
{
    public function __construct(
        private CatalogueTaxonomyRepositoryInterface $repository,
        private VerifyPlatformPermissionQuery $verifyPlatformPermission,
    ) {
    }

    public function updateCatalogueTaxonomy(User $administrator, string $type, string $taxonomyId, array $changes, string $reason): array
    {
        if (! $this->verifyPlatformPermission->verifyPlatformPermission($administrator, PlatformPermission::CatalogueManage)) {
            throw new PlatformPermissionRequiredException(PlatformPermission::CatalogueManage->value);
        }
        if ($changes === [] || mb_strlen(trim($reason)) < AuditConstants::MINIMUM_REASON_LENGTH) {
            throw ValidationException::withMessages(['reason' => ValidationErrorMessage::PROVIDE_A_CHANGE_AND_REASON_FOR_THIS_CATALOGUE_UPDATE]);
        }
        return $this->repository->updateTaxonomy($administrator, $type, $taxonomyId, $changes, $reason);
    }
}
