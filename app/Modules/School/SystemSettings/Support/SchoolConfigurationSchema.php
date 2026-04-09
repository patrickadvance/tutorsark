<?php

namespace App\Modules\School\SystemSettings\Support;

use App\Enums\InputTypeEnum;
use App\Support\Configuration\ConfigurationField;
use App\Support\Configuration\ConfigurationSection;

class SchoolConfigurationSchema
{
    // ── Configuration keys — must mirror keys in config/school.php ────────────

    public const CONFIG_KEYS = [
        // General
        'school.default_theme',
        'school.max_students_per_class',
        'school.multiple_academic_sessions',
        // Notifications
        'school.enable_notifications',
        'school.notification_channels',
        // Social Media
        'school.social_media_links.facebook',
        'school.social_media_links.twitter',
        'school.social_media_links.instagram',
        'school.social_media_links.linkedin',
        'school.social_media_links.youtube',
        // Attendance
        'school.attendance.working_days',
        'school.attendance.student_start_time',
        'school.attendance.student_late_threshold_mins',
        'school.attendance.staff_start_time',
        'school.attendance.staff_late_threshold_mins',
    ];

    // ── Section definitions ───────────────────────────────────────────────────

    /** @return ConfigurationSection[] */
    public static function sections(): array
    {
        return [
            static::generalSection(),
            static::notificationsSection(),
            static::socialMediaSection(),
            static::attendanceSection(),
        ];
    }

    // ── Public API ────────────────────────────────────────────────────────────

    /** Flat validation rules array for the FormRequest. */
    public static function validationRules(): array
    {
        $rules = [];
        foreach (static::sections() as $section) {
            $rules = array_merge($rules, $section->getValidationRules());
        }
        return $rules;
    }

    /** All configuration keys (for the polymorphic configs table). */
    public static function configurationKeys(): array
    {
        return static::CONFIG_KEYS;
    }

    /**
     * Default values sourced directly from config/school.php.
     *
     * @return array<string, mixed>
     */
    public static function configurationDefaults(): array
    {
        return [
            'school.default_theme'                => config('school.default_theme'),
            'school.max_students_per_class'       => config('school.max_students_per_class'),
            'school.multiple_academic_sessions'   => config('school.multiple_academic_sessions'),
            'school.enable_notifications'         => config('school.enable_notifications'),
            'school.notification_channels'        => config('school.notification_channels'),
            'school.social_media_links.facebook'  => config('school.social_media_links.facebook'),
            'school.social_media_links.twitter'   => config('school.social_media_links.twitter'),
            'school.social_media_links.instagram' => config('school.social_media_links.instagram'),
            'school.social_media_links.linkedin'  => config('school.social_media_links.linkedin'),
            'school.social_media_links.youtube'   => config('school.social_media_links.youtube'),
            // Attendance
            'school.attendance.working_days'                => config('school.attendance.working_days'),
            'school.attendance.student_start_time'          => config('school.attendance.student_start_time'),
            'school.attendance.student_late_threshold_mins' => config('school.attendance.student_late_threshold_mins'),
            'school.attendance.staff_start_time'            => config('school.attendance.staff_start_time'),
            'school.attendance.staff_late_threshold_mins'   => config('school.attendance.staff_late_threshold_mins'),
        ];
    }

    /** Serialised schema array for the Inertia prop. */
    public static function toArray(): array
    {
        return array_map(fn (ConfigurationSection $s) => $s->toArray(), static::sections());
    }

    // ── Section builders ──────────────────────────────────────────────────────

    private static function generalSection(): ConfigurationSection
    {
        return ConfigurationSection::make('general', 'General')
            ->description('Basic school settings.')
            ->icon('Settings')
            ->fields([
                ConfigurationField::make('school.default_theme')
                    ->label('Default Theme')
                    ->type(InputTypeEnum::SELECT)
                    ->default(config('school.default_theme'))
                    ->options(static::themeOptions())
                    ->rules(['string', 'in:light,dark,system'])
                    ->order(1),

                ConfigurationField::make('school.max_students_per_class')
                    ->label('Max Students per Class')
                    ->type(InputTypeEnum::NUMBER)
                    ->default(config('school.max_students_per_class'))
                    ->placeholder('e.g. 30')
                    ->rules(['integer', 'min:1', 'max:30'])
                    ->order(2),

                ConfigurationField::make('school.multiple_academic_sessions')
                    ->label('Allow Multiple Academic Sessions per Year')
                    ->description('When enabled, multiple sessions can run in the same year using batch letters (A, B, C…).')
                    ->type(InputTypeEnum::CHECKBOX)
                    ->default(config('school.multiple_academic_sessions'))
                    ->rules(['boolean'])
                    ->order(3),
            ]);
    }

    private static function notificationsSection(): ConfigurationSection
    {
        return ConfigurationSection::make('notifications', 'Notifications')
            ->description('Control how and when the school sends notifications.')
            ->icon('Bell')
            ->fields([
                ConfigurationField::make('school.enable_notifications')
                    ->label('Enable Notifications')
                    ->type(InputTypeEnum::CHECKBOX)
                    ->default(config('school.enable_notifications'))
                    ->rules(['boolean'])
                    ->order(1),

                ConfigurationField::make('school.notification_channels')
                    ->label('Notification Channels')
                    ->description('Select which channels to use for sending notifications.')
                    ->type(InputTypeEnum::CHECKBOX)
                    ->default(config('school.notification_channels'))
                    ->rules(['array'])
                    ->itemRules(['string', 'in:email,sms,push'])
                    ->order(2)
                    ->options([
                        'email' => 'Email',
                        'sms' => 'SMS',
                        'push' => 'Push Notifications',
                    ]),
            ]);
    }

    private static function socialMediaSection(): ConfigurationSection
    {
        return ConfigurationSection::make('social_media', 'Social Media')
            ->description('Link your school\'s social media profiles.')
            ->icon('Globe')
            ->fields([
                ConfigurationField::make('school.social_media_links.facebook')
                    ->label('Facebook')
                    ->type(InputTypeEnum::URL)
                    ->default(config('school.social_media_links.facebook'))
                    ->placeholder('https://facebook.com/yourschool')
                    ->rules(['nullable', 'url', 'max:300'])
                    ->order(1),

                ConfigurationField::make('school.social_media_links.twitter')
                    ->label('Twitter / X')
                    ->type(InputTypeEnum::URL)
                    ->default(config('school.social_media_links.twitter'))
                    ->placeholder('https://twitter.com/yourschool')
                    ->rules(['nullable', 'url', 'max:300'])
                    ->order(2),

                ConfigurationField::make('school.social_media_links.instagram')
                    ->label('Instagram')
                    ->type(InputTypeEnum::URL)
                    ->default(config('school.social_media_links.instagram'))
                    ->placeholder('https://instagram.com/yourschool')
                    ->rules(['nullable', 'url', 'max:300'])
                    ->order(3),

                ConfigurationField::make('school.social_media_links.linkedin')
                    ->label('LinkedIn')
                    ->type(InputTypeEnum::URL)
                    ->default(config('school.social_media_links.linkedin'))
                    ->placeholder('https://linkedin.com/company/yourschool')
                    ->rules(['nullable', 'url', 'max:300'])
                    ->order(4),

                ConfigurationField::make('school.social_media_links.youtube')
                    ->label('YouTube')
                    ->type(InputTypeEnum::URL)
                    ->default(config('school.social_media_links.youtube'))
                    ->placeholder('https://youtube.com/@yourschool')
                    ->rules(['nullable', 'url', 'max:300'])
                    ->order(5),
            ]);
    }

    private static function attendanceSection(): ConfigurationSection
    {
        return ConfigurationSection::make('attendance', 'Attendance')
            ->description('Configure working days, school hours, and late detection.')
            ->icon('CalendarCheck')
            ->fields([
                ConfigurationField::make('school.attendance.working_days')
                    ->label('Working Days')
                    ->description('Days of the week when school is in session.')
                    ->type(InputTypeEnum::CHECKBOX)
                    ->default(config('school.attendance.working_days'))
                    ->rules(['array'])
                    ->itemRules(['integer', 'min:1', 'max:7'])
                    ->order(1)
                    ->options([
                        '1' => 'Monday',
                        '2' => 'Tuesday',
                        '3' => 'Wednesday',
                        '4' => 'Thursday',
                        '5' => 'Friday',
                        '6' => 'Saturday',
                        '7' => 'Sunday',
                    ]),

                ConfigurationField::make('school.attendance.student_start_time')
                    ->label('Student Resumption Time')
                    ->description('The time students are expected to arrive (HH:MM).')
                    ->type(InputTypeEnum::TIME)
                    ->default(config('school.attendance.student_start_time'))
                    ->rules(['nullable', 'date_format:H:i'])
                    ->order(2),

                ConfigurationField::make('school.attendance.student_late_threshold_mins')
                    ->label('Student Late Threshold (minutes)')
                    ->description('Grace period after student resumption time before check-in is flagged as Late.')
                    ->type(InputTypeEnum::NUMBER)
                    ->default(config('school.attendance.student_late_threshold_mins'))
                    ->placeholder('e.g. 15')
                    ->rules(['nullable', 'integer', 'min:0', 'max:120'])
                    ->order(3),

                ConfigurationField::make('school.attendance.staff_start_time')
                    ->label('Staff Resumption Time')
                    ->description('The time staff are expected to arrive (HH:MM).')
                    ->type(InputTypeEnum::TIME)
                    ->default(config('school.attendance.staff_start_time'))
                    ->rules(['nullable', 'date_format:H:i'])
                    ->order(4),

                ConfigurationField::make('school.attendance.staff_late_threshold_mins')
                    ->label('Staff Late Threshold (minutes)')
                    ->description('Grace period after staff resumption time before check-in is flagged as Late.')
                    ->type(InputTypeEnum::NUMBER)
                    ->default(config('school.attendance.staff_late_threshold_mins'))
                    ->placeholder('e.g. 15')
                    ->rules(['nullable', 'integer', 'min:0', 'max:120'])
                    ->order(5),
            ]);
    }

    // ── Option lists ──────────────────────────────────────────────────────────

    public static function themeOptions(): array
    {
        return [
            'light'  => 'Light',
            'dark'   => 'Dark',
            'system' => 'System Default',
        ];
    }
}
