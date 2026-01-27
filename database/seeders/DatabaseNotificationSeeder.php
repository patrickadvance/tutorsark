<?php

namespace Database\Seeders;

use App\Enums\NotificationTag;
use App\Enums\NotificationType;
use App\Models\User;
use App\Notifications\SchoolUserNotification;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseNotificationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $user = User::find(1);
        
        if (!$user) {
            $this->command->error('User 1 not found');
            return;
        }

        // Clear existing notifications for User 1
        DB::table('notifications')->where('notifiable_id', 1)->delete();
        $this->command->info('Cleared existing notifications');

        $types = [
            NotificationType::INFO,
            NotificationType::SUCCESS,
            NotificationType::WARNING,
            NotificationType::ERROR,
        ];
        
        $titleTemplates = [
            'New Assignment: %s',
            'Grade Updated: %s',
            'Meeting Scheduled: %s',
            'Document Uploaded: %s',
            'Payment Received: %s',
            'Class Cancelled: %s',
            'Exam Reminder: %s',
            'New Message from %s',
            'Profile Updated: %s',
            'Attendance Marked: %s',
            'Course Enrolled: %s',
            'Certificate Available: %s',
            'Fee Payment Due: %s',
            'Announcement: %s',
            'Test Results: %s',
            'Library Notice: %s',
            'Event Invitation: %s',
            'Survey Request: %s',
            'System Update: %s',
            'Reminder: %s'
        ];

        $subjects = [
            'Mathematics', 'Physics', 'Chemistry', 'Biology', 'English',
            'History', 'Geography', 'Computer Science', 'Art', 'Music',
            'Physical Education', 'Economics', 'Literature', 'Spanish', 'French'
        ];

        $allTags = [
            NotificationTag::ASSIGNMENT,
            NotificationTag::GRADE,
            NotificationTag::MEETING,
            NotificationTag::DOCUMENT,
            NotificationTag::PAYMENT,
            NotificationTag::CLASS_SCHEDULE,
            NotificationTag::EXAM,
            NotificationTag::MESSAGE,
            NotificationTag::PROFILE,
            NotificationTag::ATTENDANCE,
            NotificationTag::COURSE,
            NotificationTag::CERTIFICATE,
            NotificationTag::FEE,
            NotificationTag::ANNOUNCEMENT,
            NotificationTag::EVENT,
            NotificationTag::URGENT,
            NotificationTag::IMPORTANT,
        ];

        $messageTemplates = [
            'Your %s has been updated successfully.',
            'Please review the new %s posted in your dashboard.',
            'Important %s requires your attention.',
            'New %s is now available for your course.',
            'The %s you requested has been processed.',
            'Reminder about upcoming %s event.',
            'Your %s submission has been received.',
            'New %s has been added to your account.',
            'Please complete the %s by the deadline.',
            'The %s you enrolled in starts next week.'
        ];

        $count = 0;
        for ($i = 0; $i < 200; $i++) {
            $subject = $subjects[$i % count($subjects)];
            $title = sprintf($titleTemplates[$i % count($titleTemplates)], $subject);
            $message = sprintf($messageTemplates[$i % count($messageTemplates)], $subject);
            
            // Generate random tags (0-3 tags)
            $numTags = rand(0, 3);
            $tags = [];
            if ($numTags > 0) {
                $selectedIndexes = (array) array_rand($allTags, $numTags);
                $tags = array_map(fn($index) => $allTags[$index], $selectedIndexes);
            }
            
            // Generate actions for some notifications
            $actions = [];
            if ($i % 7 === 0) {
                $actions[] = [
                    'label' => 'View Details',
                    'url' => '/dashboard',
                    'style' => 'default',
                ];
            }
            if ($i % 11 === 0) {
                $actions[] = [
                    'label' => 'Download',
                    'url' => '/downloads',
                    'style' => 'secondary',
                ];
            }
            
            $user->notify(new SchoolUserNotification(
                title: $title,
                message: $message,
                type: $types[$i % 4],
                actionUrl: $i % 5 === 0 ? '/dashboard' : null,
                tags: $tags,
                actions: $actions
            ));
            
            $count++;
            
            if ($count % 50 === 0) {
                $this->command->info("Created {$count} notifications...");
            }
        }

        // Update all notifications to have school_id = 1
        DB::table('notifications')
            ->where('notifiable_id', 1)
            ->update(['school_id' => 1]);

        $total = DB::table('notifications')->where('notifiable_id', 1)->count();
        $this->command->info("Successfully created 200 notifications for User 1 with school_id = 1");
        $this->command->info("Total notifications: {$total}");
    }
}
