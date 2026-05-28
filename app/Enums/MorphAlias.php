<?php

namespace App\Enums;

// Core
use App\Models\Auth\Passport\AuthCode;
use App\Models\Auth\Passport\Client;
use App\Models\Auth\Passport\DeviceCode;
use App\Models\Auth\Passport\RefreshToken;
use App\Models\Auth\Passport\Token;
use App\Models\Auth\Socialite\SocialAccount;
use App\Models\BankAccount;
use App\Models\Configuration;
use App\Models\DatabaseNotification;
use App\Models\DeveloperAccessApplication;
use App\Models\Document;
use App\Models\DocumentRequirement;
use App\Models\Domain;
use App\Models\InvoicePayment;
use App\Models\Module;
use App\Models\Permission;
use App\Models\Plan;
use App\Models\PlanPrice;
use App\Models\Profile;
use App\Models\Review;
use App\Models\Role;
use App\Models\School;
use App\Models\ScopedRole;
use App\Models\StatusChange;
use App\Models\Subscription;
use App\Models\SubscriptionInvoice;
use App\Models\SupportTicket;
use App\Models\TicketCategory;
use App\Models\TicketReply;
use App\Models\User;
use App\Models\UserPortal;

// Admission Management
use App\Modules\School\AdmissionManagement\Models\Admission;
use App\Modules\School\AdmissionManagement\Models\AdmissionApplication;
use App\Modules\School\AdmissionManagement\Models\AdmissionSchedule;

// Announcement Management
use App\Modules\School\AnnouncementManagement\Models\Announcement;

// Attendance Management
use App\Modules\School\AttendanceManagement\Models\Attendance;
use App\Modules\School\AttendanceManagement\Models\CalendarEvent;

// Class Management
use App\Modules\School\ClassManagement\Models\AcademicClass;
use App\Modules\School\ClassManagement\Models\ClassArm;
use App\Modules\School\ClassManagement\Models\ClassRoom;
use App\Modules\School\ClassManagement\Models\Division;
use App\Modules\School\ClassManagement\Models\DivisionHead;
use App\Modules\School\ClassManagement\Models\SchoolClass;

// Fees Management
use App\Modules\School\FeesManagement\Models\FeeStructure;
use App\Modules\School\FeesManagement\Models\FeeType;

// Payment Management
use App\Modules\School\PaymentManagement\Models\Invoice;
use App\Modules\School\PaymentManagement\Models\InvoiceItem;
use App\Modules\School\PaymentManagement\Models\InvoiceRefund;

// ID Card Management
use App\Modules\School\IdCardManagement\Models\IdCard;

// Transport Management
use App\Modules\School\TransportManagement\Models\TransportEnrollment;
use App\Modules\School\TransportManagement\Models\TransportTrip;

// Payment Management
use App\Modules\School\PaymentManagement\Models\Payment;

// Result Management
use App\Modules\School\ResultManagement\Models\GradingScale;
use App\Modules\School\ResultManagement\Models\GradingSystem;
use App\Modules\School\ResultManagement\Models\Score;
use App\Modules\School\ResultManagement\Models\ScoreType;
use App\Modules\School\ResultManagement\Models\StudentResult;
use App\Modules\School\ResultManagement\Models\StudentTrait;
use App\Modules\School\ResultManagement\Models\StudentTraitRating;
use App\Modules\School\ResultManagement\Models\SubjectResult;

// Session Management
use App\Modules\School\SessionManagement\Models\AcademicSession;
use App\Modules\School\SessionManagement\Models\Term;

// Staff Management
use App\Modules\School\StaffManagement\Models\Department;
use App\Modules\School\StaffManagement\Models\StaffProfile;

// Student Management
use App\Modules\School\StudentManagement\Models\AcademicStudent;
use App\Modules\School\StudentManagement\Models\Guardian;
use App\Modules\School\StudentManagement\Models\StudentCommunication;
use App\Modules\School\StudentManagement\Models\StudentProfile;

// Subject Management
use App\Modules\School\SubjectManagement\Models\Subject;
use App\Modules\School\SubjectManagement\Models\SubjectAllocation;
use App\Modules\School\SubjectManagement\Models\Textbook;

// System Settings
use App\Modules\School\SystemSettings\Models\CityWeather;

// Timetable Management
use App\Modules\School\TimetableManagement\Models\Period;
use App\Modules\School\TimetableManagement\Models\Timetable;
use App\Modules\School\TimetableManagement\Models\TimetableEntry;

// User Management
use App\Modules\School\UserManagement\Models\UserInvitation;

// Form Management
use App\Modules\Universal\FormManagement\Models\Form;
use App\Modules\Universal\FormManagement\Models\FormField;
use App\Modules\Universal\FormManagement\Models\FormResponse;
use App\Modules\Universal\FormManagement\Models\FormSubmission;
use App\Modules\Universal\FormManagement\Models\InputType;

enum MorphAlias: string
{
    // ── Core ──────────────────────────────────────────────────────────────────
    case AuthCode                   = 'auth_code';
    case PassportClient             = 'passport_client';
    case DeviceCode                 = 'device_code';
    case RefreshToken               = 'refresh_token';
    case PassportToken              = 'passport_token';
    case SocialAccount              = 'social_account';
    case BankAccount                = 'bank_account';
    case Configuration              = 'configuration';
    case DatabaseNotification       = 'database_notification';
    case DeveloperAccessApplication = 'developer_access_application';
    case Document                   = 'document';
    case DocumentRequirement        = 'document_requirement';
    case Domain                     = 'domain';
    case InvoicePayment             = 'invoice_payment';
    case Module                     = 'module';
    case Permission                 = 'permission';
    case Plan                       = 'plan';
    case PlanPrice                  = 'plan_price';
    case Profile                    = 'profile';
    case Review                     = 'review';
    case Role                       = 'role';
    case School                     = 'school';
    case ScopedRole                 = 'scoped_role';
    case StatusChange               = 'status_change';
    case Subscription               = 'subscription';
    case SubscriptionInvoice        = 'subscription_invoice';
    case SupportTicket              = 'support_ticket';
    case TicketCategory             = 'ticket_category';
    case TicketReply                = 'ticket_reply';
    case User                       = 'user';
    case UserPortal                 = 'user_portal';

    // ── Admission Management ──────────────────────────────────────────────────
    case Admission                  = 'admission';
    case AdmissionApplication       = 'admission_application';
    case AdmissionSchedule          = 'admission_schedule';

    // ── Announcement Management ───────────────────────────────────────────────
    case Announcement               = 'announcement';

    // ── Attendance Management ─────────────────────────────────────────────────
    case Attendance                 = 'attendance';
    case CalendarEvent              = 'calendar_event';

    // ── Class Management ──────────────────────────────────────────────────────
    case AcademicClass              = 'academic_class';
    case ClassArm                   = 'class_arm';
    case ClassRoom                  = 'class_room';
    case Division                   = 'division';
    case DivisionHead               = 'division_head';
    case SchoolClass                = 'school_class';

    // ── Fees Management ───────────────────────────────────────────────────────
    case FeeStructure               = 'fee_structure';
    case FeeType                    = 'fee_type';

    // ── ID Card Management ────────────────────────────────────────────────────
    case IdCard                     = 'id_card';

    // ── Payment Management ────────────────────────────────────────────────────
    case Invoice                    = 'invoice';
    case InvoiceItem                = 'invoice_item';
    case InvoiceRefund              = 'invoice_refund';
    case Payment                    = 'payment';

    // ── Result Management ─────────────────────────────────────────────────────
    case GradingScale               = 'grading_scale';
    case GradingSystem              = 'grading_system';
    case Score                      = 'score';
    case ScoreType                  = 'score_type';
    case StudentResult              = 'student_result';
    case StudentTrait               = 'student_trait';
    case StudentTraitRating         = 'student_trait_rating';
    case SubjectResult              = 'subject_result';

    // ── Session Management ────────────────────────────────────────────────────
    case AcademicSession            = 'academic_session';
    case Term                       = 'term';

    // ── Staff Management ──────────────────────────────────────────────────────
    case Department                 = 'department';
    case StaffProfile               = 'staff_profile';

    // ── Student Management ────────────────────────────────────────────────────
    case AcademicStudent            = 'academic_student';
    case Guardian                   = 'guardian';
    case StudentCommunication       = 'student_communication';
    case StudentProfile             = 'student_profile';

    // ── Subject Management ────────────────────────────────────────────────────
    case Subject                    = 'subject';
    case SubjectAllocation          = 'subject_allocation';
    case Textbook                   = 'textbook';

    // ── System Settings ───────────────────────────────────────────────────────
    case CityWeather                = 'city_weather';

    // ── Transport Management ─────────────────────────────────────────────────
    case TransportEnrollment        = 'transport_enrollment';    case TransportTrip              = 'transport_trip';
    // ── Timetable Management ──────────────────────────────────────────────────
    case Period                     = 'period';
    case Timetable                  = 'timetable';
    case TimetableEntry             = 'timetable_entry';

    // ── User Management ───────────────────────────────────────────────────────
    case UserInvitation             = 'user_invitation';

    // ── Form Management ───────────────────────────────────────────────────────
    case Form                       = 'form';
    case FormField                  = 'form_field';
    case FormResponse               = 'form_response';
    case FormSubmission             = 'form_submission';
    case InputType                  = 'input_type';

    // ─────────────────────────────────────────────────────────────────────────

    /** Fully-qualified class name that corresponds to this alias. */
    public function modelClass(): string
    {
        return match ($this) {
            // Core
            self::AuthCode                   => AuthCode::class,
            self::PassportClient             => Client::class,
            self::DeviceCode                 => DeviceCode::class,
            self::RefreshToken               => RefreshToken::class,
            self::PassportToken              => Token::class,
            self::SocialAccount              => SocialAccount::class,
            self::BankAccount                => BankAccount::class,
            self::Configuration              => Configuration::class,
            self::DatabaseNotification       => DatabaseNotification::class,
            self::DeveloperAccessApplication => DeveloperAccessApplication::class,
            self::Document                   => Document::class,
            self::DocumentRequirement        => DocumentRequirement::class,
            self::Domain                     => Domain::class,
            self::InvoicePayment             => InvoicePayment::class,
            self::Module                     => Module::class,
            self::Permission                 => Permission::class,
            self::Plan                       => Plan::class,
            self::PlanPrice                  => PlanPrice::class,
            self::Profile                    => Profile::class,
            self::Review                     => Review::class,
            self::Role                       => Role::class,
            self::School                     => School::class,
            self::ScopedRole                 => ScopedRole::class,
            self::StatusChange               => StatusChange::class,
            self::Subscription               => Subscription::class,
            self::SubscriptionInvoice        => SubscriptionInvoice::class,
            self::SupportTicket              => SupportTicket::class,
            self::TicketCategory             => TicketCategory::class,
            self::TicketReply                => TicketReply::class,
            self::User                       => User::class,
            self::UserPortal                 => UserPortal::class,
            // Admission Management
            self::Admission                  => Admission::class,
            self::AdmissionApplication       => AdmissionApplication::class,
            self::AdmissionSchedule          => AdmissionSchedule::class,
            // Announcement Management
            self::Announcement               => Announcement::class,
            // Attendance Management
            self::Attendance                 => Attendance::class,
            self::CalendarEvent              => CalendarEvent::class,
            // Class Management
            self::AcademicClass              => AcademicClass::class,
            self::ClassArm                   => ClassArm::class,
            self::ClassRoom                  => ClassRoom::class,
            self::Division                   => Division::class,
            self::DivisionHead               => DivisionHead::class,
            self::SchoolClass                => SchoolClass::class,
            // Fees Management
            self::FeeStructure               => FeeStructure::class,
            self::FeeType                    => FeeType::class,
            // ID Card Management
            self::IdCard                     => IdCard::class,
            // Payment Management
            self::Invoice                    => Invoice::class,
            self::InvoiceItem                => InvoiceItem::class,
            self::InvoiceRefund              => InvoiceRefund::class,
            self::Payment                    => Payment::class,
            // Result Management
            self::GradingScale               => GradingScale::class,
            self::GradingSystem              => GradingSystem::class,
            self::Score                      => Score::class,
            self::ScoreType                  => ScoreType::class,
            self::StudentResult              => StudentResult::class,
            self::StudentTrait               => StudentTrait::class,
            self::StudentTraitRating         => StudentTraitRating::class,
            self::SubjectResult              => SubjectResult::class,
            // Session Management
            self::AcademicSession            => AcademicSession::class,
            self::Term                       => Term::class,
            // Staff Management
            self::Department                 => Department::class,
            self::StaffProfile               => StaffProfile::class,
            // Student Management
            self::AcademicStudent            => AcademicStudent::class,
            self::Guardian                   => Guardian::class,
            self::StudentCommunication       => StudentCommunication::class,
            self::StudentProfile             => StudentProfile::class,
            // Subject Management
            self::Subject                    => Subject::class,
            self::SubjectAllocation          => SubjectAllocation::class,
            self::Textbook                   => Textbook::class,
            // System Settings
            self::CityWeather                => CityWeather::class,
            // Transport Management
            self::TransportEnrollment        => TransportEnrollment::class,
            self::TransportTrip              => TransportTrip::class,
            // Timetable Management
            self::Period                     => Period::class,
            self::Timetable                  => Timetable::class,
            self::TimetableEntry             => TimetableEntry::class,
            // User Management
            self::UserInvitation             => UserInvitation::class,
            // Form Management
            self::Form                       => Form::class,
            self::FormField                  => FormField::class,
            self::FormResponse               => FormResponse::class,
            self::FormSubmission             => FormSubmission::class,
            self::InputType                  => InputType::class,
        };
    }

    /**
     * Build the array expected by Relation::morphMap().
     * Use this in AppServiceProvider instead of maintaining the map manually.
     */
    public static function toMap(): array
    {
        $map = [];
        foreach (self::cases() as $case) {
            $map[$case->value] = $case->modelClass();
        }
        return $map;
    }
}
