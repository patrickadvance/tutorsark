<?php

namespace App\Support\RolePermissions\School;

use App\Contracts\RolePermissionSet;
use App\Modules\School\AnnouncementManagement\Permissions\AnnouncementPermissions;
use App\Modules\School\FinanceManagement\Permissions\BankAccountPermissions;
use App\Modules\School\FinanceManagement\Permissions\FeeStructurePermissions;
use App\Modules\School\FinanceManagement\Permissions\FeeTypePermissions;
use App\Modules\School\FinanceManagement\Permissions\InvoiceItemPermissions;
use App\Modules\School\FinanceManagement\Permissions\InvoicePermissions;
use App\Modules\School\FinanceManagement\Permissions\InvoiceRefundPermissions;
use App\Modules\School\FinanceManagement\Permissions\PaymentPermissions;
use App\Modules\School\StudentManagement\Permissions\AcademicStudentPermissions;
use App\Modules\School\StudentManagement\Permissions\GuardianPermissions;
use App\Modules\School\StudentManagement\Permissions\StudentProfilePermissions;
use App\Modules\School\UserManagement\Permissions\ProfilePermissions;

class BursarPermissions implements RolePermissionSet
{
    public function permissions(): array
    {
        return [
            BankAccountPermissions::VIEW_BANK_ACCOUNTS,
            BankAccountPermissions::CREATE_BANK_ACCOUNTS,
            BankAccountPermissions::EDIT_BANK_ACCOUNTS,
            BankAccountPermissions::DEACTIVATE_BANK_ACCOUNTS,
            InvoicePermissions::VIEW_INVOICES,
            InvoicePermissions::CREATE_INVOICES,
            InvoicePermissions::EDIT_INVOICES,
            InvoicePermissions::CANCEL_INVOICES,
            InvoiceItemPermissions::VIEW_INVOICE_ITEMS,
            InvoiceItemPermissions::DISCOUNT_INVOICE_ITEM,
            InvoiceItemPermissions::WAIVE_INVOICE_ITEM,
            PaymentPermissions::VIEW_PAYMENTS,
            PaymentPermissions::CREATE_PAYMENTS,
            PaymentPermissions::EDIT_PAYMENTS,
            PaymentPermissions::DELETE_PAYMENTS,
            InvoiceRefundPermissions::VIEW_INVOICE_REFUNDS,
            InvoiceRefundPermissions::CREATE_INVOICE_REFUNDS,
            InvoiceRefundPermissions::APPROVE_INVOICE_REFUNDS,
            InvoiceRefundPermissions::REJECT_INVOICE_REFUNDS,
            InvoiceRefundPermissions::PROCESS_INVOICE_REFUNDS,
            InvoiceRefundPermissions::DELETE_INVOICE_REFUNDS,
            FeeStructurePermissions::VIEW_FEE_STRUCTURES,
            FeeStructurePermissions::CREATE_FEE_STRUCTURES,
            FeeStructurePermissions::EDIT_FEE_STRUCTURES,
            FeeStructurePermissions::DELETE_FEE_STRUCTURES,
            FeeStructurePermissions::RESTORE_FEE_STRUCTURES,
            FeeStructurePermissions::MANAGE_FEE_STRUCTURE,
            FeeTypePermissions::VIEW_FEE_TYPES,
            FeeTypePermissions::CREATE_FEE_TYPES,
            FeeTypePermissions::EDIT_FEE_TYPES,
            FeeTypePermissions::DELETE_FEE_TYPES,
            FeeTypePermissions::RESTORE_FEE_TYPES,
            StudentProfilePermissions::VIEW_STUDENT_PROFILES,
            AcademicStudentPermissions::VIEW_ACADEMIC_STUDENTS,
            GuardianPermissions::VIEW_GUARDIANS,
            AnnouncementPermissions::VIEW_ANNOUNCEMENTS,
            ProfilePermissions::VIEW_PROFILES,
            ProfilePermissions::EDIT_PROFILES,
        ];
    }
}
