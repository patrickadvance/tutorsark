<?php

namespace App\Modules\School\LibraryManagement\Enums;

enum BookGenre: string
{
    case ADVENTURE       = 'adventure';
    case ARTS            = 'arts';
    case BIOGRAPHY       = 'biography';
    case COOKING         = 'cooking';
    case DRAMA           = 'drama';
    case ECONOMICS       = 'economics';
    case EDUCATION       = 'education';
    case FANTASY         = 'fantasy';
    case GRAPHIC_NOVEL   = 'graphic-novel';
    case HEALTH          = 'health';
    case HISTORICAL      = 'historical';
    case HORROR          = 'horror';
    case LITERATURE      = 'literature';
    case MATHEMATICS     = 'mathematics';
    case MUSIC           = 'music';
    case MYSTERY         = 'mystery';
    case PHILOSOPHY      = 'philosophy';
    case POETRY          = 'poetry';
    case POLITICS        = 'politics';
    case REALISTIC       = 'realistic';
    case RELIGION        = 'religion';
    case ROMANCE         = 'romance';
    case SCIENCE         = 'science';
    case SCIENCE_FICTION = 'science-fiction';
    case SELF_HELP       = 'self-help';
    case SPORTS          = 'sports';
    case TECHNOLOGY      = 'technology';
    case THRILLER        = 'thriller';
    case TRAVEL          = 'travel';

    public function label(): string
    {
        return match ($this) {
            self::ADVENTURE       => 'Adventure',
            self::ARTS            => 'Arts',
            self::BIOGRAPHY       => 'Biography',
            self::COOKING         => 'Cooking',
            self::DRAMA           => 'Drama',
            self::ECONOMICS       => 'Economics',
            self::EDUCATION       => 'Education',
            self::FANTASY         => 'Fantasy',
            self::GRAPHIC_NOVEL   => 'Graphic Novel',
            self::HEALTH          => 'Health',
            self::HISTORICAL      => 'Historical',
            self::HORROR          => 'Horror',
            self::LITERATURE      => 'Literature',
            self::MATHEMATICS     => 'Mathematics',
            self::MUSIC           => 'Music',
            self::MYSTERY         => 'Mystery',
            self::PHILOSOPHY      => 'Philosophy',
            self::POETRY          => 'Poetry',
            self::POLITICS        => 'Politics',
            self::REALISTIC       => 'Realistic Fiction',
            self::RELIGION        => 'Religion',
            self::ROMANCE         => 'Romance',
            self::SCIENCE         => 'Science',
            self::SCIENCE_FICTION => 'Science Fiction',
            self::SELF_HELP       => 'Self-Help',
            self::SPORTS          => 'Sports',
            self::TECHNOLOGY      => 'Technology',
            self::THRILLER        => 'Thriller',
            self::TRAVEL          => 'Travel',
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
