<?php

namespace App\Modules\School\LibraryManagement\Enums;

enum BookCategory: string
{
    case TEXTBOOK        = 'textbook';
    case REFERENCE       = 'reference';
    case FICTION         = 'fiction';
    case NON_FICTION     = 'non-fiction';
    case BIOGRAPHY       = 'biography';
    case ACADEMIC        = 'academic';
    case CHILDRENS       = 'childrens';

    public function label(): string
    {
        return match ($this) {
            self::TEXTBOOK    => 'Textbook',
            self::REFERENCE   => 'Reference',
            self::FICTION     => 'Fiction',
            self::NON_FICTION => 'Non-Fiction',
            self::BIOGRAPHY   => 'Biography',
            self::ACADEMIC    => 'Academic / Journal',
            self::CHILDRENS   => "Children's Literature",
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function options(): array
    {
        return collect(self::cases())->map(fn (self $case) => [
            'value' => $case->value,
            'label' => $case->label(),
        ])->all();
    }
}
