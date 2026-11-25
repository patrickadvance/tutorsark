<?php

namespace App\Actions\Documents;

use App\Enums\DocumentCategory;
use App\Enums\DocumentVisibility;
use App\Models\Document;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class UploadDocument
{
    public function handle(
        Model $owner,
        UploadedFile $file,
        array $attributes = [],
        ?int $uploadedBy = null,
    ): Document {
        $extension = $file->getClientOriginalExtension();
        $originalName = $file->getClientOriginalName();
        $safeName = Str::slug(pathinfo($originalName, PATHINFO_FILENAME)) ?: 'document';
        $filename = $safeName.'_'.Str::random(10).'.'.$extension;

        $folder = $attributes['folder'] ?? 'documents/'.class_basename($owner).'/'.$owner->getKey();
        $path = $file->storeAs($folder, $filename, ['disk' => 'local']);
        $checksum = hash_file('sha256', $file->getRealPath());

        $category = $attributes['category'] ?? DocumentCategory::GENERAL->value;

        return $owner->documents()->create([
            'name' => $attributes['name'] ?? pathinfo($originalName, PATHINFO_FILENAME),
            'original_name' => $originalName,
            'path' => $path,
            'disk' => 'local',
            'mime_type' => $file->getMimeType() ?? $file->getClientMimeType(),
            'extension' => strtolower($extension),
            'size' => $file->getSize(),
            'checksum' => $checksum,
            'category' => $category,
            'visibility' => $attributes['visibility'] ?? DocumentVisibility::PRIVATE->value,
            'description' => $attributes['description'] ?? null,
            'sort_order' => $attributes['sort_order'] ?? 0,
            'is_active' => true,
            'expires_at' => $attributes['expires_at'] ?? null,
            'uploaded_by' => $uploadedBy,
        ]);
    }
}
