<?php

namespace App\Observers;

use App\Enums\SchoolRoleEnum;
use App\Models\User;
use App\Modules\School\ClassManagement\Models\AcademicClass;

class AcademicClassObserver
{
    public function created(AcademicClass $academicClass): void
    {
        // Seed default score types
        $defaults = config('school.default_score_types', []);

        foreach ($defaults as $scoreType) {
            $academicClass->scoreTypes()->create([
                'name'      => $scoreType['name'],
                'code'      => $scoreType['code'],
                'max_score' => $scoreType['max_score'],
                'position'  => $scoreType['position'],
                'is_active' => true,
            ]);
        }

        // Assign class-teacher role to the assigned teacher
        if ($academicClass->teacher_id) {
            $academicClass->teacher?->assignRole(SchoolRoleEnum::CLASS_TEACHER->value);
        }

        // Assign assistant-class-teacher role to the assistant teacher
        if ($academicClass->assistant_teacher_id) {
            $academicClass->assistantTeacher?->assignRole(SchoolRoleEnum::ASSISTANT_CLASS_TEACHER->value);
        }
    }

    public function updated(AcademicClass $academicClass): void
    {
        // --- Class teacher ---
        if ($academicClass->wasChanged('teacher_id')) {
            $oldTeacherId = $academicClass->getOriginal('teacher_id');
            $newTeacherId = $academicClass->teacher_id;

            if ($newTeacherId) {
                /** @var User|null $newTeacher */
                $newTeacher = User::find($newTeacherId);
                $newTeacher?->assignRole(SchoolRoleEnum::CLASS_TEACHER->value);
            }

            if ($oldTeacherId && $oldTeacherId !== $newTeacherId) {
                $stillAssigned = AcademicClass::where('teacher_id', $oldTeacherId)
                    ->where('id', '!=', $academicClass->id)
                    ->exists();

                if (! $stillAssigned) {
                    /** @var User|null $oldTeacher */
                    $oldTeacher = User::find($oldTeacherId);
                    $oldTeacher?->removeRole(SchoolRoleEnum::CLASS_TEACHER->value);
                }
            }
        }

        // --- Assistant class teacher ---
        if ($academicClass->wasChanged('assistant_teacher_id')) {
            $oldAssistantId = $academicClass->getOriginal('assistant_teacher_id');
            $newAssistantId = $academicClass->assistant_teacher_id;

            if ($newAssistantId) {
                /** @var User|null $newAssistant */
                $newAssistant = User::find($newAssistantId);
                $newAssistant?->assignRole(SchoolRoleEnum::ASSISTANT_CLASS_TEACHER->value);
            }

            if ($oldAssistantId && $oldAssistantId !== $newAssistantId) {
                $stillAssigned = AcademicClass::where('assistant_teacher_id', $oldAssistantId)
                    ->where('id', '!=', $academicClass->id)
                    ->exists();

                if (! $stillAssigned) {
                    /** @var User|null $oldAssistant */
                    $oldAssistant = User::find($oldAssistantId);
                    $oldAssistant?->removeRole(SchoolRoleEnum::ASSISTANT_CLASS_TEACHER->value);
                }
            }
        }
    }

    public function deleted(AcademicClass $academicClass): void
    {
        // Remove class-teacher role only if no other active class assignment remains
        if ($academicClass->teacher_id) {
            $stillAssigned = AcademicClass::where('teacher_id', $academicClass->teacher_id)
                ->where('id', '!=', $academicClass->id)
                ->exists();

            if (! $stillAssigned) {
                $academicClass->teacher?->removeRole(SchoolRoleEnum::CLASS_TEACHER->value);
            }
        }

        // Remove assistant-class-teacher role only if no other active class assignment remains
        if ($academicClass->assistant_teacher_id) {
            $stillAssigned = AcademicClass::where('assistant_teacher_id', $academicClass->assistant_teacher_id)
                ->where('id', '!=', $academicClass->id)
                ->exists();

            if (! $stillAssigned) {
                $academicClass->assistantTeacher?->removeRole(SchoolRoleEnum::ASSISTANT_CLASS_TEACHER->value);
            }
        }
    }
}
