<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create roles
        $superAdmin = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'Super Administrateur']);
        $adminPeda = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'Administrateur Pédagogique']);
        $formateur = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'Formateur']);
        $apprenant = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'Apprenant']);
        $auditeur = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'Auditeur']);

        // Create permissions with wildcards
        $permissions = [
            // Users management
            'users.view',
            'users.create',
            'users.edit',
            'users.delete',
            'users.manage',

            // Formations management
            'formations.view',
            'formations.create',
            'formations.edit',
            'formations.delete',
            'formations.publish',
            'formations.*',

            // Categories
            'categories.*',

            // Chapters
            'chapters.*',

            // Enrollments
            'enrollments.view',
            'enrollments.manage',

            // Quizzes
            'quizzes.*',

            // Questions/Answers
            'questions.*',
            'answers.*',

            // Quiz attempts
            'quiz_attempts.view',
            'quiz_attempts.manage',

            // Quiz answers
            'quiz_answers.correct',

            // Documents
            'documents.view',
            'documents.create',
            'documents.edit',
            'documents.delete',

            // Progress
            'progress.view',
            'progress.manage',

            // Certificates
            'certificates.view',
            'certificates.create',
            'certificates.edit',
            'certificates.delete',

            // Reports/Analytics
            'reports.view',
            'analytics.view',

            // Settings
            'settings.manage',

            // RGPD
            'rgpd.export',
            'rgpd.delete',
        ];

        foreach ($permissions as $permission) {
            \Spatie\Permission\Models\Permission::firstOrCreate(['name' => $permission]);
        }

        // Assign permissions to roles
        $superAdmin->givePermissionTo(\Spatie\Permission\Models\Permission::all());

        $adminPeda->givePermissionTo([
            'users.view', 'users.create', 'users.edit',
            'formations.*',
            'categories.*',
            'chapters.*',
            'enrollments.view', 'enrollments.manage',
            'quizzes.*',
            'questions.*',
            'answers.*',
            'quiz_attempts.view', 'quiz_attempts.manage',
            'documents.view', 'documents.create', 'documents.edit', 'documents.delete',
            'progress.view', 'progress.manage',
            'certificates.view', 'certificates.create', 'certificates.edit', 'certificates.delete',
            'reports.view', 'analytics.view',
            'settings.manage',
            'rgpd.export', 'rgpd.delete',
        ]);

        $formateur->givePermissionTo([
            'formations.view', 'formations.create', 'formations.edit',
            'chapters.*',
            'quizzes.*',
            'questions.*',
            'answers.*',
            'quiz_attempts.view',
            'quiz_answers.correct',
            'documents.view', 'documents.create', 'documents.edit', 'documents.delete',
            'progress.view',
            'certificates.view',
        ]);

        $apprenant->givePermissionTo([
            'formations.view',
            'enrollments.view',
            'quiz_attempts.view',
            'documents.view',
            'progress.view',
            'certificates.view',
        ]);

        $auditeur->givePermissionTo([
            'formations.view',
            'enrollments.view',
            'quiz_attempts.view',
            'progress.view',
            'reports.view',
            'analytics.view',
        ]);
    }
}
