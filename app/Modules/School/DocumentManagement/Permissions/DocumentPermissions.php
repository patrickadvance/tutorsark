<?php

namespace App\Modules\School\DocumentManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum DocumentPermissions: string implements ModelPermission
{
    case VIEW_DOCUMENTS = 'documents.view';
    case UPLOAD_DOCUMENTS = 'documents.upload';
    case DELETE_DOCUMENTS = 'documents.delete';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_DOCUMENTS => 'View uploaded documents and files',
            self::UPLOAD_DOCUMENTS => 'Upload documents for any entity',
            self::DELETE_DOCUMENTS => 'Delete uploaded documents',
        };
    }

    public function module(): ?ModuleEnum
    {
        return match ($this) {
            self::VIEW_DOCUMENTS,
            self::UPLOAD_DOCUMENTS,
            self::DELETE_DOCUMENTS => ModuleEnum::DOCUMENT_MANAGEMENT,
        };
    }

    public function isDefault(): bool
    {
        return match ($this) {
            default => false,
        };
    }

    public function isPlatform(): bool
    {
        return match ($this) {
            default => false,
        };
    }
}
