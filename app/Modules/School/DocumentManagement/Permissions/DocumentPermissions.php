<?php

namespace App\Modules\School\DocumentManagement\Permissions;

use App\Enums\Contracts\ModulePermission;
use App\Enums\ModuleEnum;

enum DocumentPermissions: string implements ModulePermission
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

    public function module(): ModuleEnum
    {
        return ModuleEnum::DOCUMENT_MANAGEMENT;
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
