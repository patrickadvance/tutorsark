<?php

namespace App\Enums;

enum FileType: string
{
    // Documents
    case PDF  = 'application/pdf';
    case DOC  = 'application/msword';
    case DOCX = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
    case XLS  = 'application/vnd.ms-excel';
    case XLSX = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
    case PPT  = 'application/vnd.ms-powerpoint';
    case PPTX = 'application/vnd.openxmlformats-officedocument.presentationml.presentation';
    case TXT  = 'text/plain';

    // Images
    case JPEG = 'image/jpeg';
    case PNG  = 'image/png';
    case GIF  = 'image/gif';
    case WEBP = 'image/webp';
    case SVG  = 'image/svg+xml';
    case BMP  = 'image/bmp';
    case TIFF = 'image/tiff';

    // Archives
    case ZIP = 'application/zip';
    case RAR = 'application/vnd.rar';

    // Wildcards (for the HTML accept attribute)
    case ANY_IMAGE    = 'image/*';
    case ANY_VIDEO    = 'video/*';
    case ANY_AUDIO    = 'audio/*';
    case ANY_DOCUMENT = 'application/*';

    public function label(): string
    {
        return match ($this) {
            self::PDF  => 'PDF (.pdf)',
            self::DOC  => 'Word (.doc)',
            self::DOCX => 'Word (.docx)',
            self::XLS  => 'Excel (.xls)',
            self::XLSX => 'Excel (.xlsx)',
            self::PPT  => 'PowerPoint (.ppt)',
            self::PPTX => 'PowerPoint (.pptx)',
            self::TXT  => 'Plain Text (.txt)',
            self::JPEG => 'JPEG Image (.jpg/.jpeg)',
            self::PNG  => 'PNG Image (.png)',
            self::GIF  => 'GIF Image (.gif)',
            self::WEBP => 'WebP Image (.webp)',
            self::SVG  => 'SVG Image (.svg)',
            self::BMP  => 'BMP Image (.bmp)',
            self::TIFF => 'TIFF Image (.tiff)',
            self::ZIP  => 'ZIP Archive (.zip)',
            self::RAR  => 'RAR Archive (.rar)',
            self::ANY_IMAGE    => 'Any Image (image/*)',
            self::ANY_VIDEO    => 'Any Video (video/*)',
            self::ANY_AUDIO    => 'Any Audio (audio/*)',
            self::ANY_DOCUMENT => 'Any Document (application/*)',
        };
    }

    public function group(): string
    {
        return match ($this) {
            self::PDF, self::DOC, self::DOCX, self::XLS, self::XLSX,
            self::PPT, self::PPTX, self::TXT => 'Documents',
            self::JPEG, self::PNG, self::GIF, self::WEBP,
            self::SVG, self::BMP, self::TIFF => 'Images',
            self::ZIP, self::RAR             => 'Archives',
            self::ANY_IMAGE, self::ANY_VIDEO,
            self::ANY_AUDIO, self::ANY_DOCUMENT => 'Wildcards',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function options(): array
    {
        return collect(self::cases())->map(fn ($c) => [
            'value' => $c->value,
            'label' => $c->label(),
            'group' => $c->group(),
        ])->all();
    }

    public static function groupedOptions(): array
    {
        return collect(self::cases())
            ->groupBy(fn ($c) => $c->group())
            ->map(fn ($items, $group) => [
                'group'   => $group,
                'options' => $items->map(fn ($c) => [
                    'value' => $c->value,
                    'label' => $c->label(),
                ])->values()->all(),
            ])
            ->values()
            ->all();
    }
}
