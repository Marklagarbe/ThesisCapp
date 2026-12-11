<?php

return [
    'upload_limit_mb' => 20,

    // Permission key => label, used by the Roles & Permissions page.
    'permissions' => [
        'projects.create' => 'Register a thesis / capstone project',
        'projects.view_all' => 'View every project',
        'projects.review' => 'Review assigned project proposals',
        'projects.approve' => 'Approve project proposals',
        'tasks.manage' => 'Create, assign and delete group tasks',
        'tasks.update' => 'Update status of tasks',
        'tasks.score' => 'Score completed tasks for assigned projects',
        'tasks.comment' => 'Comment on tasks for advised projects',
        'submissions.upload' => 'Upload requirements, chapters and manuscripts',
        'submissions.review' => 'Review submissions, give feedback, request revisions',
        'milestones.approve' => 'Approve milestones',
        'phases.manage' => 'Manage project phases and milestones',
        'assignments.manage' => 'Assign instructors and advisers',
        'reports.view' => 'Generate accomplishment reports',
        'users.manage' => 'Manage user accounts',
        'roles.manage' => 'Manage roles and permissions',
        'settings.manage' => 'Manage system settings',
        'records.manage' => 'Manage system records',
        'reports.system' => 'View system-wide reports',
        'logs.view' => 'View activity logs',
    ],

    // Default permissions per role (admin always has everything).
    'default_permissions' => [
        'student' => ['tasks.update', 'submissions.upload'],
        'leader' => ['projects.create', 'tasks.manage', 'tasks.update', 'submissions.upload'],
        'instructor' => ['submissions.review', 'projects.review', 'tasks.manage', 'tasks.score'],
        'adviser' => ['submissions.review', 'projects.review', 'projects.approve', 'milestones.approve', 'tasks.comment'],
        'coordinator' => ['projects.view_all', 'phases.manage', 'assignments.manage', 'reports.view'],
    ],
];
