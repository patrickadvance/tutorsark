<?php

namespace App\Support;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;
use App\Modules\School\AdmissionManagement\Permissions\AdmissionApplicationPermissions;
use App\Modules\School\AdmissionManagement\Permissions\AdmissionPermissions;
use App\Modules\School\AdmissionManagement\Permissions\AdmissionSchedulePermissions;
use App\Modules\School\AnnouncementManagement\Permissions\AnnouncementPermissions;
use App\Modules\School\AttendanceManagement\Permissions\AttendancePermissions;
use App\Modules\School\AttendanceManagement\Permissions\CalendarEventPermissions;
use App\Modules\School\AuthorizationManagement\Permissions\PermissionPermissions;
use App\Modules\School\AuthorizationManagement\Permissions\RolePermissions;
use App\Modules\School\ClassManagement\Permissions\AcademicClassPermissions;
use App\Modules\School\ClassManagement\Permissions\ClassArmPermissions;
use App\Modules\School\ClassManagement\Permissions\ClassRoomPermissions;
use App\Modules\School\ClassManagement\Permissions\DivisionPermissions;
use App\Modules\School\ClassManagement\Permissions\SchoolClassPermissions;
use App\Modules\School\DocumentManagement\Permissions\DocumentPermissions;
use App\Modules\School\DocumentManagement\Permissions\DocumentRequirementPermissions;
use App\Modules\School\FeesManagement\Permissions\FeeStructurePermissions;
use App\Modules\School\FeesManagement\Permissions\FeeTypePermissions;
use App\Modules\School\FinanceManagement\Permissions\BankAccountPermissions;
use App\Modules\School\FinanceManagement\Permissions\InvoiceItemPermissions;
use App\Modules\School\FinanceManagement\Permissions\InvoicePermissions;
use App\Modules\School\FinanceManagement\Permissions\InvoiceRefundPermissions;
use App\Modules\School\FinanceManagement\Permissions\PaymentPermissions;
use App\Modules\School\FormManagement\Permissions\FormFieldPermissions;
use App\Modules\School\FormManagement\Permissions\FormPermissions;
use App\Modules\School\FormManagement\Permissions\FormResponsePermissions;
use App\Modules\School\FormManagement\Permissions\FormSubmissionPermissions;
use App\Modules\School\HostelManagement\Permissions\HostelAllocationPermissions;
use App\Modules\School\HostelManagement\Permissions\HostelPermissions;
use App\Modules\School\HostelManagement\Permissions\HostelRoomPermissions;
use App\Modules\School\IdCardManagement\Permissions\IdCardPermissions;
use App\Modules\School\LibraryManagement\Permissions\BookCopyPermissions;
use App\Modules\School\LibraryManagement\Permissions\BookLoanPermissions;
use App\Modules\School\LibraryManagement\Permissions\BookPermissions;
use App\Modules\School\LibraryManagement\Permissions\BookReservationPermissions;
use App\Modules\School\LibraryManagement\Permissions\LibraryMemberPermissions;
use App\Modules\School\LibraryManagement\Permissions\LibraryPermissions;
use App\Modules\School\ResultManagement\Permissions\GradingScalePermissions;
use App\Modules\School\ResultManagement\Permissions\GradingSystemPermissions;
use App\Modules\School\ResultManagement\Permissions\ScorePermissions;
use App\Modules\School\ResultManagement\Permissions\ScoreTypePermissions;
use App\Modules\School\ResultManagement\Permissions\StudentResultPermissions;
use App\Modules\School\SessionManagement\Permissions\AcademicSessionPermissions;
use App\Modules\School\SessionManagement\Permissions\TermPermissions;
use App\Modules\School\StaffManagement\Permissions\DepartmentPermissions;
use App\Modules\School\StaffManagement\Permissions\StaffProfilePermissions;
use App\Modules\School\StudentManagement\Permissions\AcademicStudentPermissions;
use App\Modules\School\StudentManagement\Permissions\GuardianPermissions;
use App\Modules\School\StudentManagement\Permissions\StudentCommunicationPermissions;
use App\Modules\School\StudentManagement\Permissions\StudentProfilePermissions;
use App\Modules\School\SubjectManagement\Permissions\SubjectAllocationPermissions;
use App\Modules\School\SubjectManagement\Permissions\SubjectPermissions;
use App\Modules\School\SystemSettings\Enums\SchoolSettingsPermissions;
use App\Modules\School\SystemSettings\Permissions\AuditLogPermissions;
use App\Modules\School\SystemSettings\Permissions\CityWeatherPermissions;
use App\Modules\School\SystemSettings\Permissions\ConfigurationPermissions;
use App\Modules\School\TimetableManagement\Permissions\PeriodPermissions;
use App\Modules\School\TimetableManagement\Permissions\TimetableEntryPermissions;
use App\Modules\School\TimetableManagement\Permissions\TimetablePermissions;
use App\Modules\School\TransportManagement\Permissions\DriverProfilePermissions;
use App\Modules\School\TransportManagement\Permissions\TransportEnrollmentPermissions;
use App\Modules\School\TransportManagement\Permissions\TransportRoutePermissions;
use App\Modules\School\TransportManagement\Permissions\TransportSchedulePermissions;
use App\Modules\School\TransportManagement\Permissions\TransportTripPermissions;
use App\Modules\School\TransportManagement\Permissions\VehicleFuelLogPermissions;
use App\Modules\School\TransportManagement\Permissions\VehicleMaintenancePermissions;
use App\Modules\School\TransportManagement\Permissions\VehiclePermissions;
use App\Modules\School\UserManagement\Permissions\ProfilePermissions;
use App\Modules\School\UserManagement\Permissions\UserInvitationPermissions;
use App\Modules\School\UserManagement\Permissions\UserPermissions;
use App\Permissions\DeveloperAccessApplicationPermissions;
use App\Permissions\DomainPermissions;
use App\Permissions\ModulePermissions;
use App\Permissions\PlanPermissions;
use App\Permissions\ReviewPermissions;
use App\Permissions\SchoolPermissions;
use App\Permissions\SubscriptionInvoicePermissions;
use App\Permissions\SubscriptionPermissions;
use App\Permissions\SupportTicketPermissions;
use App\Permissions\TicketCategoryPermissions;
use App\Permissions\TicketReplyPermissions;

class PermissionRegistry
{
    /**
     * All registered module permission enum classes.
     *
     * @var array<class-string<ModelPermission>>
     */
    private static array $enumClasses = [
        // Authorization management (per-model)
        RolePermissions::class,
        PermissionPermissions::class,
        // School & system management
        SchoolPermissions::class,
        SchoolSettingsPermissions::class,
        ConfigurationPermissions::class,
        CityWeatherPermissions::class,
        ModulePermissions::class,
        DomainPermissions::class,
        ReviewPermissions::class,
        DeveloperAccessApplicationPermissions::class,
        // Central subscription management
        PlanPermissions::class,
        SubscriptionPermissions::class,
        SubscriptionInvoicePermissions::class,
        // Central support management
        SupportTicketPermissions::class,
        TicketCategoryPermissions::class,
        TicketReplyPermissions::class,
        // User & invitation management
        UserPermissions::class,
        UserInvitationPermissions::class,
        ProfilePermissions::class,
        // Class management
        AcademicClassPermissions::class,
        ClassArmPermissions::class,
        ClassRoomPermissions::class,
        DivisionPermissions::class,
        SchoolClassPermissions::class,
        // Session management
        AcademicSessionPermissions::class,
        TermPermissions::class,
        // Student management
        StudentProfilePermissions::class,
        AcademicStudentPermissions::class,
        GuardianPermissions::class,
        StudentCommunicationPermissions::class,
        // Staff management
        DepartmentPermissions::class,
        StaffProfilePermissions::class,
        // Transport management
        DriverProfilePermissions::class,
        VehiclePermissions::class,
        VehicleFuelLogPermissions::class,
        VehicleMaintenancePermissions::class,
        TransportRoutePermissions::class,
        TransportSchedulePermissions::class,
        TransportEnrollmentPermissions::class,
        TransportTripPermissions::class,
        InvoicePermissions::class,
        InvoiceItemPermissions::class,
        // Fees management
        FeeStructurePermissions::class,
        FeeTypePermissions::class,
        // Finance management
        BankAccountPermissions::class,
        InvoiceRefundPermissions::class,
        PaymentPermissions::class,
        // Attendance management
        AttendancePermissions::class,
        CalendarEventPermissions::class,
        // Admission management
        AdmissionPermissions::class,
        AdmissionApplicationPermissions::class,
        AdmissionSchedulePermissions::class,
        // Document management
        DocumentPermissions::class,
        DocumentRequirementPermissions::class,
        // Id card management
        IdCardPermissions::class,
        // Result management
        GradingSystemPermissions::class,
        GradingScalePermissions::class,
        ScorePermissions::class,
        ScoreTypePermissions::class,
        StudentResultPermissions::class,
        // Subject management
        SubjectPermissions::class,
        SubjectAllocationPermissions::class,

        // Timetable management
        TimetablePermissions::class,
        TimetableEntryPermissions::class,
        PeriodPermissions::class,
        // Form management (Universal)
        FormPermissions::class,
        FormFieldPermissions::class,
        FormSubmissionPermissions::class,
        FormResponsePermissions::class,
        // Announcement management
        AnnouncementPermissions::class,
        // Audit trail
        AuditLogPermissions::class,
        // Library management
        LibraryPermissions::class,
        BookPermissions::class,
        BookCopyPermissions::class,
        LibraryMemberPermissions::class,
        BookLoanPermissions::class,
        BookReservationPermissions::class,
        // Hostel management
        HostelPermissions::class,
        HostelRoomPermissions::class,
        HostelAllocationPermissions::class,
    ];

    /**
     * Return every permission case across all modules.
     *
     * @return ModelPermission[]
     */
    public static function cases(): array
    {
        return array_merge(...array_map(
            fn (string $class) => $class::cases(),
            self::$enumClasses
        ));
    }

    /**
     * Return all permission string values.
     *
     * @return string[]
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Return all permissions as [value => description].
     *
     * @return array<string, string>
     */
    public static function toArray(): array
    {
        return array_reduce(
            self::cases(),
            fn (array $carry, ModelPermission $case) => $carry + [$case->value => $case->description()],
            []
        );
    }

    /**
     * Return all permissions grouped by module label.
     * Permissions with no module (module() === null) are excluded.
     *
     * @return array<string, array<int, array{name: string, description: string}>>
     */
    public static function groupedByModule(): array
    {
        $grouped = [];

        foreach (self::cases() as $permission) {
            if ($permission->module() === null) {
                continue;
            }

            $grouped[$permission->module()->label()][] = [
                'name' => $permission->value,
                'description' => $permission->description(),
            ];
        }

        return $grouped;
    }

    /**
     * Return all permissions that do not belong to any module.
     *
     * @return ModelPermission[]
     */
    public static function modulelessCases(): array
    {
        return array_values(array_filter(
            self::cases(),
            fn (ModelPermission $p) => $p->module() === null
        ));
    }

    /**
     * Return all platform-only permissions (isPlatform() === true).
     *
     * @return ModelPermission[]
     */
    public static function platformCases(): array
    {
        return array_values(array_filter(
            self::cases(),
            fn (ModelPermission $p) => $p->isPlatform()
        ));
    }

    /**
     * Return all cases belonging to a specific module.
     *
     * @return ModelPermission[]
     */
    public static function casesForModule(ModuleEnum $module): array
    {
        return array_values(array_filter(
            self::cases(),
            fn (ModelPermission $p) => $p->module() === $module
        ));
    }

    /**
     * Return only the permissions that schools are allowed to assign to roles.
     * Platform-only permissions (is_platform = true) are excluded.
     *
     * @return ModelPermission[]
     */
    public static function schoolAssignableCases(): array
    {
        return array_values(array_filter(
            self::cases(),
            fn (ModelPermission $p) => ! $p->isPlatform()
        ));
    }

    /**
     * Return school-assignable permission string values.
     *
     * @return string[]
     */
    public static function schoolAssignableValues(): array
    {
        return array_column(self::schoolAssignableCases(), 'value');
    }

    /**
     * Return school-assignable permissions grouped by module label.
     * Permissions with no module (module() === null) are excluded.
     *
     * @return array<string, array<int, array{name: string, description: string}>>
     */
    public static function schoolAssignableGroupedByModule(): array
    {
        $grouped = [];

        foreach (self::schoolAssignableCases() as $permission) {
            if ($permission->module() === null) {
                continue;
            }

            $grouped[$permission->module()->label()][] = [
                'name' => $permission->value,
                'description' => $permission->description(),
            ];
        }

        return $grouped;
    }
}
