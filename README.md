# ThesisCap

ThesisCap is a web-based Thesis and Capstone Milestone Monitoring System for student groups, instructors, advisers, project coordinators, and administrators. It tracks proposals, project assignments, milestones, tasks, document submissions, feedback, and progress.

**Stack:** PHP 8.2+, Laravel 11.31+/12, Blade, and MySQL/MariaDB or SQLite. The application uses the CSS and JavaScript files under `public/`; a Node.js, npm, or Vite build is not required.

## Requirements
- PHP 8.2+ with extensions: mbstring, openssl, fileinfo, ctype, json, tokenizer, xml, and the PDO extension for the selected database (`pdo_mysql` or `pdo_sqlite`)
- Composer
- MySQL/MariaDB (XAMPP is fine) or SQLite

## Local setup

1. Install the requirements and open a terminal in the project folder.
2. Create the local environment file if one does not already exist:
   ```bash
   cp .env.example .env
   ```
   In PowerShell, use `Copy-Item .env.example .env`.
3. Configure the database in `.env`. The example defaults to MySQL; create an empty `thesiscap` database using `utf8mb4_unicode_ci`, then set `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` for your local database. For SQLite, set `DB_CONNECTION=sqlite` and set `DB_DATABASE` to the absolute path of `database/database.sqlite`.
4. Install PHP dependencies, create the application key, migrate, seed, and start the development server:
   ```bash
   composer install
   php artisan key:generate
   php artisan migrate --seed
   php artisan serve
   ```
5. Open http://127.0.0.1:8000.

Do not overwrite an existing `.env`; keep credentials and `APP_KEY` out of source control. The committed `.env.example` is a template, not a production configuration.

## Demo accounts
| Role | Email |
|---|---|
| Administrator | admin@thesiscap.test |
| Project Coordinator | coordinator@thesiscap.test |
| Instructor (BSIT) | instructor@thesiscap.test |
| Adviser (BSIT) | adviser@thesiscap.test |
| Student Project Manager / Group Leader (BSIT) | leader@thesiscap.test |
| Student Member (BSIT) | member@thesiscap.test, member2@thesiscap.test |
| BSHM group | leader.hm@thesiscap.test, member.hm@thesiscap.test, instructor.hm@thesiscap.test, adviser.hm@thesiscap.test |
| BSBA group (no staff assigned yet) | leader.ba@thesiscap.test |

All accounts created by `DatabaseSeeder` use the local test password `password`. These are seeded test accounts, not accounts provisioned for a real deployment. The login page does not display a demo-account picker. Change or remove the seeded accounts and passwords before any production use.

## Roles and what they can do
- **Student Member** (`student`): own landing page (`/member`), milestones, assigned tasks, submit files, feedback and revisions, personal progress.
- **Student Project Manager / Group Leader** (`leader`): own landing page (`/manager`), register project, add or remove members, assign tasks, member progress, group deadlines, group submissions.
- **Instructor**: assigned groups, student progress, review project proposals and submissions, assign group tasks, and score completed tasks (0–100).
- **Adviser**: advised projects, review and approve project proposals, review chapters, give recommendations, comment on tasks, monitor revisions, and approve milestones.
- **Project Coordinator**: all projects, overall progress, phases and milestones (add, edit dates, delete), instructor and adviser assignments, delayed projects, accomplishment report (print and CSV).
- **Administrator**: users (create, edit, disable, delete), roles and permissions matrix, settings and departments, records, system-wide reports, activity logs.

Chapters and Manuscripts show files only from projects the signed-in user can access. Students and assigned instructors/advisers see their projects and related files directly; coordinators and administrators with `projects.view_all` can browse by department.
Add departments in Admin > Settings.

## Main screens

| Screen / route | Purpose |
|---|---|
| `/`, `/login`, `/register` | Landing page, sign-in, and registration |
| `/dashboard` | Creates due reminders, then redirects to the current user's role dashboard |
| `/member`, `/manager`, `/instructor`, `/adviser`, `/coordinator`, `/admin` | Role-specific dashboards |
| `/projects`, `/projects/{project}` | Project list and project workspace, including milestones, reviews, updates, and timeline |
| `/tasks`, `/tasks/{task}` | Task list and task activity/feedback history |
| `/submissions`, `/submissions/create`, `/submissions/{submission}` | Uploads, versions, reviews, feedback, previews, and downloads |
| `/library/chapters`, `/library/manuscripts` | Department-organized submitted chapters and manuscripts visible to the user |
| `/notifications`, `/profile` | In-app notifications and personal account settings |
| `/coordinator/*` | Workflow templates, assignments, delayed projects, reports, and CSV export |
| `/admin/*` | Users, Registered IDs, roles, settings/departments, records, system reports, and logs |

## Implemented feature checklist
Registration and login, profile management, project creation, group and member management, phases and milestones,
task assignment and deadlines, **progress updates** (project > Progress updates tab), file and document submission,
**revision and version history** (Version history card on every submission), instructor feedback and approval,
**project timeline** (project > Timeline tab), **individual task activity history** (open any task),
group progress dashboard (Manager home), **notifications and reminders**, progress and completion reports.

Reminders for due-soon and overdue tasks and milestones are created automatically when a user signs in.
To send them to everyone at once (or from Windows Task Scheduler): `php artisan thesiscap:remind`

## Sample process included
`php artisan migrate --seed` creates sample data for demonstrations and local testing:
- **SagipAlert (BSIT, capstone)**: registered 62 days ago, instructor and adviser assigned, Topic approval needed one revision, Chapter 1 needed one revision and was approved, Chapter 2 version 2 is waiting for the adviser and is overdue (shows as delayed), tasks with full activity history, progress updates, feedback trail, notifications and activity logs.
- **Guest Experience Mapping (BSHM, thesis)**: earlier in the process.
- **Digital Marketing Adoption (BSBA, thesis)**: just registered with no instructor or adviser yet, so the Coordinator can assign them.

The sample submissions have database records and original filenames but no uploaded file content. Upload a real file to test preview, download, or review actions; the system requires an available file before a reviewer can approve or request revisions.

To load it on an existing database: `php artisan migrate:fresh --seed` (this erases all data).
To add only the department workflow drafts to an existing database without erasing data: `php artisan db:seed --class=DepartmentWorkflowSeeder`.

## Full system flow

ThesisCap coordinates the work of student groups, instructors, advisers, project coordinators, and administrators. The usual end-to-end flow is:

```text
Admin prepares departments, accounts/Registered IDs, permissions, and settings
  -> Student or staff member registers and signs in
  -> Student Project Manager registers a thesis/capstone project
  -> Coordinator assigns an instructor and adviser
  -> Instructor reviews the proposal and may add feedback
  -> Adviser approves the proposal or requests revisions
  -> If revisions are requested, the project manager updates and resubmits it
  -> After approval, project members work through milestones and assigned tasks
  -> Members upload submissions and post progress updates
  -> Assigned instructor/adviser reviews and gives feedback
  -> Students revise and resubmit, or the adviser approves
  -> Adviser approves each project milestone
  -> All milestones approved: project is marked completed
```

### 1. Account setup and access

- An administrator creates departments and adds Registered IDs. Each ID has a type (student, instructor, adviser, or coordinator) and may be linked to a department.
- Registration is controlled by the `allow_registration` setting. A person must provide an unused Registered ID, an email, a password, and a role allowed by that ID type. The ID is claimed once the account is created.
- Public registration supports student, student project manager, instructor, adviser, and coordinator roles; it does not allow public administrator registration. Student, instructor, and adviser accounts need a department. A coordinator may omit one. Administrators can also create accounts directly from the admin screen, including administrator accounts.
- Users can upload a JPG, PNG, or WebP profile photo (up to 2 MB). Photos are stored privately and served only through authenticated pages.
- Signing in takes the user to the dashboard for their role. Disabled accounts cannot use authenticated pages.
- Routes are protected by authentication, active-account checks, role checks, and permission checks. Administrators have all permissions; other roles use the role-permission matrix.

### 2. Project registration and group setup

- A Student Project Manager registers a project with its title, thesis/capstone type, abstract, and optional due date. The project department is assigned automatically from the manager's account; accounts without a department cannot register projects until an administrator updates them.
- Project titles must be unique across all departments. If another project already uses a title, registration is rejected with a clear message; edits are checked too.
- The new project is marked `pending_review`; it does not start work until the coordinator assigns both staff members and the adviser approves the proposal. Existing projects are treated as already approved when this workflow is introduced.
- The project manager becomes the project leader and is added to the project as a member. The group leader can add other student accounts by email and remove members; tasks assigned to a removed member are reassigned to the leader.
- On creation, the project receives one project-specific row for each milestone in the selected department workflow, or the shared fallback workflow if that department has no workflow. The coordinator is notified of the new project.
- The Project Coordinator assigns an instructor and adviser. The leader and assigned staff are notified.
- Assignments are limited to active staff in the project's department. The assignment page shows the department name and code, and the server rejects cross-department assignments.
- The assigned instructor can add comments or recommendations. The assigned adviser makes the final decision: approve the proposal or request revisions. On revision, the project manager updates the project details and explicitly resubmits it.
- Until approval, milestone actions, task work/assignment, progress updates, and file submissions are unavailable. Approval records the project start date.
- Project visibility is limited to its group members, leader, assigned instructor/adviser, and roles with the `projects.view_all` permission.

### 3. Phases and milestones

- Phases and milestone templates define the academic sequence. A phase can be shared as a fallback or assigned to one department. The Project Coordinator manages these templates and due dates.
- BSBA, BSCRIM, BSED, BSHM, and BSIT each have an editable draft workflow, shared by thesis and capstone projects in that department. These draft workflows must be reviewed with department faculty before being treated as official requirements.
- New projects use their department-specific workflow when one exists; otherwise, they use the shared fallback phases. Existing projects keep their current project-milestone records and are not rewritten when department workflows are added.
- When a coordinator adds a milestone, it is added only to active projects already using that workflow. Updating a template's due date updates the due date on related milestones that are not already approved.
- Phases and milestones within a workflow follow their configured position.
- For each project, the leader can start a milestone (`in_progress`). Uploading a file linked to the milestone automatically submits it for review (`submitted`); the assigned instructor or adviser opens that submission to review the actual file. PDFs and DOCX files preview inside ThesisCap; other supported formats can be downloaded.
- A submission without an available file cannot be approved or sent back for revision. Staff leave revision requests or approval feedback on the submission; these actions update the linked milestone to `revision` or `approved`.
- Milestone submissions notify the relevant staff. Milestone start/submit actions and submission reviews are recorded in the activity log. A milestone is delayed when it is not approved and its due date has passed.
- Project progress is the percentage of project milestones that are approved. The project is marked completed when it has at least one milestone and all its milestones are approved; otherwise its stored status remains ongoing.

**Existing data:** the original shared phases remain available as a fallback. The department-specific draft templates are applied to newly registered projects, while existing projects continue with their current milestones.

### 4. Tasks and progress updates

- The project leader or assigned instructor creates tasks for project members, optionally linking each task to a project milestone and setting a due date.
- The assignee or project leader can update a task through `todo`, `in_progress`, and `done`, subject to the `tasks.update` permission. Task creation and status changes are visible in that task's activity history.
- After a task is marked `done`, the assigned instructor can give it a 0–100 score and optional feedback. The assigned adviser can comment at any time to guide the task assignee. Scores and comments are retained as a history and notify the group.
- Project members can post progress updates, optionally associated with a task. These updates are shown on the project and may also appear in its timeline.
- Task assignment, status changes, and progress updates can notify the assigned user, task creator, or project staff as applicable.

### 5. Submission, review, and revision

- A project member uploads a chapter, manuscript, or requirement and may link it to a project milestone. Accepted formats and maximum file size are validated; files are stored privately and downloaded through an authenticated route. Administrators may set the upload limit from 1 MB to 20 MB, with 20 MB as the hard system cap.
- The system assigns a version number based on the same project, submission type, and title. Each upload is a separate submission record, preserving earlier versions and their feedback.
- The project's assigned instructor and adviser are notified. Only assigned staff (or an administrator with the required permission) can review the submission.
- Review actions include comments, recommendations, marking a submission `under_review`, requesting a revision (`revision_requested`), or approving it (`approved`). The assigned adviser can approve; an administrator also has the all-permissions override.
- A revision request also puts its linked milestone into `revision`. Approval also approves the linked milestone and records who approved it and when. Feedback and status changes notify the project group.

### 6. Notifications, reminders, and activity history

- In-app notifications are generated for events such as new projects, assignments, task updates, submissions, feedback, milestone reviews, and progress updates. Users can read notifications from the notifications page.
- When a user visits `/dashboard` after signing in, the system checks for their due-soon and overdue tasks and (for students) project milestones. It avoids creating duplicate reminders for the same item on the same day.
- `php artisan thesiscap:remind` performs the reminder check for all active users and can be run by a scheduler or Windows Task Scheduler.
- Activity logs capture important system actions. Task activity history, submission feedback/version history, progress updates, and project timeline entries provide more specific work histories.

### 7. Role dashboards and administration

- **Student Member:** sees their projects, assigned tasks, feedback, submissions, and personal task progress.
- **Student Project Manager:** sees their groups, member/task progress, submissions, and approaching milestone deadlines; manages group membership and tasks.
- **Instructor:** sees assigned projects, proposals and submissions awaiting review, and completed tasks awaiting a score.
- **Adviser:** sees project proposals awaiting a decision, advised projects, chapters awaiting review, revision requests, and milestones awaiting approval.
- **Project Coordinator:** sees overall project progress, delayed/unassigned projects, manages phases/milestones and staff assignments, and produces accomplishment reports (including CSV export).
- **Administrator:** manages users and Registered IDs, role permissions, settings and departments, retained records, system reports, and activity logs.

### Main records and relationships

- A **Project** belongs to a department and has a leader, members, optional instructor/adviser, an approval state, review history, project milestones, tasks, submissions, and progress updates.
- A **Project milestone** is a project's tracked instance of a milestone template; its status, due date, approval, and remarks are tracked separately.
- A **Submission** belongs to a project and may be linked to a project milestone. It has a version number and can have multiple feedback records.
- A **Task** belongs to a project, may be linked to a project milestone, and may have an assignee, activity records, instructor scores, and adviser comments.
- **Notices** are per-user in-app notifications; **activity logs** record system actions.

## Documentation reference

Use this section as an implementation-grounded reference when preparing system, user, or technical documents. Describe policy decisions as institutional policy only after the appropriate school representatives have confirmed them.

### Default roles and permissions

The role-permission matrix is editable under **Admin > Roles & Permissions**. Administrators always have every permission; the defaults below are initially populated by `DatabaseSeeder`.

| Role | Default permissions |
|---|---|
| Student Member (`student`) | Update tasks; upload submissions |
| Student Project Manager (`leader`) | Create projects; manage and update tasks; upload submissions |
| Instructor (`instructor`) | Review projects and submissions; manage tasks; score completed tasks |
| Adviser (`adviser`) | Review and approve projects; review submissions; approve milestones; comment on tasks |
| Project Coordinator (`coordinator`) | View all projects; manage phases/milestones and assignments; view reports |
| Administrator (`admin`) | All permissions; role is not publicly selectable during registration |

These are application defaults, not a statement of official school authority. Individual controllers also enforce project assignment, project membership, role, and workflow-state checks.

### Main inputs, processing, and outputs

| Process | Main inputs | Processing and outputs |
|---|---|---|
| Account setup | Department code/name; Registered ID number/type and optional name/department; user name, email, role, password | Validates an unused ID and role/type match; creates account; claims the ID; sends the user to the role dashboard |
| Project proposal | Title, thesis/capstone type, abstract, optional due date; manager's department is taken from the account | Creates a pending-review project, makes the manager a member, copies the applicable milestone workflow, and notifies coordinators |
| Staff assignment and proposal review | Active same-department instructor and adviser; review kind and feedback | Saves assignments and review history; adviser approves or requests revisions; approval records the start date |
| Project execution | Milestone actions; task title/description, member assignee, optional due date/milestone; progress update text | Tracks milestone and task states, project activity, deadlines, and role-based dashboards |
| Document submission | Project/milestone, submission type/title, optional chapter number and notes, file | Validates project membership, approval state, file type and size; stores a private file; creates a version and notifies assigned staff |
| Review and revision | Review kind and feedback text; optional task score from 0 to 100 | Saves feedback and status history; revision requests return work to the group; approval or revision actions update a linked milestone |
| Administration | Site/school name, academic year, registration toggle, upload limit; departments, users, roles and permissions | Updates system settings, access, records, reports, and activity-log views |

`DatabaseSeeder` initializes the settings `site_name=ThesisCap`, `school_name=Your University`, `academic_year=2026-2027`, `allow_registration=1`, and `max_upload_mb=20` when those keys do not already exist. Treat the school name and academic year as sample values and change them in **Admin > Settings**.

### Important input validation

- Emails must be unique. Public registration requires an unused Registered ID, matching role, name, email, and a password of at least 8 characters; confirmation must match.
- Registered IDs are normalized to uppercase with whitespace removed and must use the ID-type prefix, a dash, and 4–10 digits (`ST`, `TE`, `AD`, or `CO`).
- Project titles are globally unique and limited to 255 characters; abstracts are limited to 3,000 characters. Project type is `thesis` or `capstone`.
- Task titles are limited to 200 characters and task descriptions to 2,000. Progress updates are limited to 2,000 characters.
- Submission files must be PDF, DOC/DOCX, PPT/PPTX, ZIP, XLS/XLSX. Chapter numbers, when supplied, must be 1–10. Upload size is controlled by the admin setting (1–20 MB).
- Department codes are unique (and uppercased when added); department codes are limited to 20 characters and names to 150.

### Statuses and calculations

| Record | Values and meaning |
|---|---|
| Project proposal (`approval_status`) | `pending_review`, `revision_requested`, `approved` |
| Project (`status`) | `ongoing` or `completed`; a delayed label is derived when an approved, incomplete project has at least one overdue, unapproved milestone |
| Project milestone | `pending`, `in_progress`, `submitted`, `revision`, `approved` |
| Task | `todo`, `in_progress`, `done` |
| Submission | `submitted`, `under_review`, `revision_requested`, `approved` |

Project progress is the rounded percentage of that project's milestones marked `approved`; a project with no milestones reports 0%. Completion requires at least one milestone and all of the project's milestones to be approved. A milestone is overdue when its due date is before today and it is not approved.

### Main data relationships

| Data record | Relationships and purpose |
|---|---|
| Department | Has users, projects, and optional department-specific phases |
| User | Has a role, optional department, and notifications; may lead, join, instruct, or advise projects |
| Registered ID | Unique, typed ID; may belong to a department and is linked to the account that claims it |
| Phase / Milestone | Ordered workflow templates; a phase can be shared (no department) or department-specific |
| Project | Belongs to a department and leader; optionally assigned instructor/adviser; has members, milestone instances, tasks, submissions, reviews, and progress updates |
| Project milestone | Joins a project to a milestone template and stores project-specific status, due date, approval, and remarks |
| Task | Belongs to a project; may link to a project milestone, assignee, creator, activity history, and feedback |
| Submission | Belongs to a project and author; may link to a project milestone; versioned by project, type, and title; has feedback records |
| Project review / Task feedback | Retains proposal decisions/comments and task scores/adviser comments |
| Notice / Activity log | Stores per-user in-app notifications and system-action records respectively |
| Setting / Role permission | Stores editable system settings and non-admin permission grants |

### Access, files, reports, and boundaries

- Authenticated routes require an active account. Role and permission middleware restricts role-specific screens and actions. Project data is additionally limited to project members, leader, assigned instructor/adviser, and users with `projects.view_all`.
- The assigned adviser alone can approve or request revisions for a project proposal. Administrators have all permission keys, but this proposal decision is explicitly restricted to the assigned adviser.
- Passwords are hashed by Laravel. Submission files and profile photos use the private local storage disk by default; submission download and preview are served through authenticated routes. Submission formats are PDF, DOC/DOCX, PPT/PPTX, ZIP, XLS/XLSX. The configured upload limit is 1–20 MB, with a 20 MB code-level maximum. Profile photos accept JPG/JPEG, PNG, or WebP up to 2 MB. Phone values, when supplied, must contain digits only.
- Notifications are in-app; no email or SMS notification workflow is configured in the current application. Due-soon and overdue reminders are generated when a user reaches `/dashboard` and by `php artisan thesiscap:remind`.
- The coordinator's accomplishment report can be filtered by department and exported as CSV. Administrator reports summarize users by role, users/projects/submissions by department, submission and project statuses, and logins in the last seven days.
- Current seed workflows for BSBA, BSCRIM, BSED, BSHM, and BSIT are explicitly marked as editable drafts to be confirmed with faculty. The application uses the same department workflow for thesis and capstone projects. Do not describe the draft milestones or dates as approved school policy without stakeholder confirmation.
- For deployment, provide the real `APP_URL`, generate and protect `APP_KEY`, set production database credentials, disable debug output (`APP_DEBUG=false`), use HTTPS, and plan storage permissions, backups, and restore procedures. The repository does not supply production hosting or measured service-level guarantees.

### Information to confirm for formal school documents

The repository describes implemented behavior, but it cannot establish the institution's approved policy or measured outcomes. Before finalizing a thesis, user manual, or deployment document, confirm and supply:

1. Official school/system owner, approved system name, department names, and academic-year conventions.
2. Approved workflow phases, milestone names, due-date rules, and whether thesis and capstone processes should differ by department or project type.
3. Which staff roles may comment, request revisions, approve proposals, approve submissions/milestones, and score tasks in actual school practice.
4. Registration rules, the staff responsible for adding IDs, account deactivation/deletion rules, and the data-retention and backup policy.
5. Production host/URL, database and storage plan, HTTPS/backup/restore procedures, supported browsers/devices, and operational contact.
6. Any evaluation results, usability findings, performance measurements, or user acceptance evidence. These must come from actual testing; they are not generated by the source code.

## Registration needs a registered ID
Nobody can create an account unless their ID number is already in the database (Admin > **Registered IDs**).
- Formats: students `ST-1234567`, teachers/instructors `TE-3346776`, advisers `AD-5500123`, coordinators `CO-7700001` (prefix, dash, 4 to 10 digits).
- An ID works once. After registering, it is linked to that account and cannot be reused.
- The ID decides which roles are allowed: a student ID can register as Student Member or Student Project Manager; a TE- ID only as Instructor; AD- only as Adviser; CO- only as Project Coordinator.
- If the admin attached a department to the ID, it is applied automatically.
- Admins add IDs one by one or paste many at once (one per line: `ID` or `ID, Full name`).
- `RegisteredIdSeeder` also inserts unused test IDs: ST-1000101, ST-1000102, ST-1000103, TE-3346800, TE-3346801, AD-5500200, and CO-7700100. These can be entered manually on the registration form; the form no longer displays sample-ID buttons.
- Existing database: `php artisan migrate` then `php artisan db:seed --class=RegisteredIdSeeder` (keeps your data).

## Notes
- Uploaded files are stored in `storage/app/submissions` and are downloaded only through the app (login required).
- Roles & Permissions page changes take effect immediately.
- Fonts load from Google Fonts. Offline, the UI falls back to system fonts.
