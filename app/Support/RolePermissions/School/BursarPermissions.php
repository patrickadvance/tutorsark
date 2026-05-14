<?php

namespace App\Support\RolePermissions\School;

use App\Modules\School\FeesManagement\Permissions\BankAccountPermissions;
use App\Modules\School\FeesManagement\Permissions\FeeInvoicePermissions;
use App\Modules\School\FeesManagement\Permissions\FeePaymentPermissions;
use App\Modules\School\FeesManagement\Permissions\FeeRefundPermissions;
use App\Modules\School\FeesManagement\Permissions\FeeStructurePermissions;
use App\Modules\School\FeesManagement\Permissions\FeeTypePermissions;
use App\Modules\School\FeesManagement\Permissions\StudentFeePermissions;
use App\Modules\School\StudentManagement\Permissions\AcademicStudentPermissions;
use App\Modules\School\StudentManagement\Permissions\GuardianPermissions;
use App\Modules\School\StudentManagement\Permissions\StudentProfilePermissions;
use App\Modules\School\UserManagement\Permissions\ProfilePermissions;
use App\Contracts\RolePermissionSet;

class BursarPermissions implements RolePermissionSet
{
    public function permissions(): array
    {
        return [
            BankAccountPermissions::VIEW_BANK_ACCOUNTS,
            BankAccountPermissions::CREATE_BANK_ACCOUNTS,
            BankAccountPermissions::EDIT_BANK_ACCOUNTS,
            BankAccountPermissions::DEACTIVATE_BANK_ACCOUNTS,
            FeeInvoicePermissions::VIEW_FEE_INVOICES,
            FeeInvoicePermissions::CREATE_FEE_INVOICES,
            FeeInvoicePermissions::EDIT_FEE_INVOICES,
            FeePaymentPermissions::VIEW_FEE_PAYMENTS,
            FeePaymentPermissions::CREATE_FEE_PAYMENTS,
            FeePaymentPermissions::EDIT_FEE_PAYMENTS,
            FeePaymentPermissions::DELETE_FEE_PAYMENTS,
            FeeRefundPermissions::VIEW_FEE_REFUNDS,
            FeeRefundPermissions::CREATE_FEE_REFUNDS,
            FeeRefundPermissions::APPROVE_FEE_REFUNDS,
            FeeRefundPermissions::REJECT_FEE_REFUNDS,
            FeeRefundPermissions::PROCESS_FEE_REFUNDS,
            FeeRefundPermissions::DELETE_FEE_REFUNDS,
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
            StudentFeePermissions::VIEW_STUDENT_FEES,
            StudentFeePermissions::CREATE_STUDENT_FEES,
            StudentFeePermissions::EDIT_STUDENT_FEES,
            // Read access for billing context
            StudentProfilePermissions::VIEW_STUDENT_PROFILES,
            AcademicStudentPermissions::VIEW_ACADEMIC_STUDENTS,
            GuardianPermissions::VIEW_GUARDIANS,
            ProfilePermissions::VIEW_PROFILES,
            ProfilePermissions::EDIT_PROFILES,
        ];
    }
}
