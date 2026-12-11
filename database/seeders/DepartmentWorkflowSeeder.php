<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Milestone;
use App\Models\Phase;
use Illuminate\Database\Seeder;

class DepartmentWorkflowSeeder extends Seeder
{
    public function run(): void
    {
        $workflows = [
            'BSBA' => [
                ['Proposal and Business Case', 'Develop and defend the business research topic, title, and problem context.', [['Topic approval', -50], ['Title defense', -38]]],
                ['Business Research Chapters 1-3', 'Establish the business problem, related studies, and research method.', [['Chapter 1: Introduction', -26], ['Chapter 2: Review of Related Literature', -12], ['Chapter 3: Methodology', 5]]],
                ['Proposal Defense and Readiness', 'Present the business research proposal before fieldwork.', [['Pre-oral defense', 20]]],
                ['Market Research and Business Analysis', 'Validate research tools, gather business data, and analyze findings for practical recommendations.', [['Validate business research instrument', 30], ['Conduct market or organizational data gathering', 45], ['Chapter 4: Results and Business Analysis', 65], ['Chapter 5: Conclusions and Business Recommendations', 80]]],
                ['Final Defense and Business Output', 'Complete the final manuscript, defense, revisions, and final business research outputs.', [['Final manuscript', 95], ['Final defense', 110], ['Final revisions and final submission', 125]]],
            ],
            'BSCRIM' => [
                ['Criminology Topic and Title Approval', 'Define and defend the criminological research topic, title, and scope.', [['Topic approval', -50], ['Title defense', -38]]],
                ['Criminology Research Chapters 1-3', 'Develop the criminological problem, related literature, ethical method, and sampling plan.', [['Chapter 1: Introduction', -26], ['Chapter 2: Review of Related Literature', -12], ['Chapter 3: Methodology', 5]]],
                ['Proposal Defense and Readiness', 'Present the research proposal and prepare for ethics and agency review.', [['Pre-oral defense', 20]]],
                ['Ethics, Agency Clearance, and Field Research', 'Secure required approvals before collecting protected or sensitive criminological data.', [['Secure ethics clearance and agency permission', 30], ['Conduct approved criminological fieldwork', 45], ['Chapter 4: Criminological Data Analysis', 65], ['Chapter 5: Conclusions and Recommendations', 80]]],
                ['Final Defense and Completion', 'Complete the final manuscript, defense, revisions, and approved submission copies.', [['Final manuscript', 95], ['Final defense', 110], ['Final revisions and final submission', 125]]],
            ],
            'BSED' => [
                ['Education Topic and Title Approval', 'Define and defend the education research topic, target setting, and title.', [['Topic approval', -50], ['Title defense', -38]]],
                ['Education Research Chapters 1-3', 'Develop the educational problem, related literature, research design, and instruments.', [['Chapter 1: Introduction', -26], ['Chapter 2: Review of Related Literature', -12], ['Chapter 3: Methodology', 5]]],
                ['Proposal Defense and Readiness', 'Present the study plan and prepare the research tools for review.', [['Pre-oral defense', 20]]],
                ['School Approval and Classroom Research', 'Obtain school approvals and consent, validate tools, and conduct the approved classroom study.', [['Obtain school or DepEd approval and participant consent', 25], ['Validate instructional materials and research instruments', 35], ['Conduct classroom study or approved intervention', 45], ['Chapter 4: Results and Discussion', 65], ['Chapter 5: Conclusions and Recommendations', 80]]],
                ['Final Defense and Completion', 'Complete the final manuscript, defense, revisions, and approved submission copies.', [['Final manuscript', 95], ['Final defense', 110], ['Final revisions and final submission', 125]]],
            ],
            'BSHM' => [
                ['Hospitality Topic and Title Approval', 'Define and defend the hospitality research topic, establishment context, and title.', [['Topic approval', -50], ['Title defense', -38]]],
                ['Hospitality Research Chapters 1-3', 'Develop the hospitality problem, related studies, research design, and instruments.', [['Chapter 1: Introduction', -26], ['Chapter 2: Review of Related Literature', -12], ['Chapter 3: Methodology', 5]]],
                ['Proposal Defense and Readiness', 'Present the proposal and prepare for establishment and participant permissions.', [['Pre-oral defense', 20]]],
                ['Hospitality Fieldwork and Service Analysis', 'Obtain permissions, validate instruments, gather hospitality data, and analyze service or guest experience.', [['Obtain establishment permission and participant consent', 25], ['Pilot-test guest or service research instrument', 35], ['Collect hospitality operations or guest-experience data', 45], ['Chapter 4: Hospitality Results and Discussion', 65], ['Chapter 5: Conclusions and Service Recommendations', 80]]],
                ['Final Defense and Completion', 'Complete the final manuscript, defense, revisions, and approved submission copies.', [['Final manuscript', 95], ['Final defense', 110], ['Final revisions and final submission', 125]]],
            ],
            'BSIT' => [
                ['IT Topic and Title Approval', 'Define and defend the information technology problem, proposed solution, and title.', [['Topic approval', -50], ['Title defense', -38]]],
                ['IT Research Chapters 1-3', 'Document the problem, related systems and studies, and research and development method.', [['Chapter 1: Introduction', -26], ['Chapter 2: Review of Related Literature', -12], ['Chapter 3: Methodology', 5]]],
                ['Proposal Defense and Readiness', 'Present the proposal and confirm the project scope before system implementation.', [['Pre-oral defense', 20]]],
                ['Requirements, Development, and System Evaluation', 'Validate requirements, build the proposed system, test it, and discuss evaluation results.', [['Validate system requirements and architecture', 30], ['Develop and document the proposed system', 45], ['Complete technical and user-acceptance testing', 60], ['Chapter 4: System Results and Discussion', 70], ['Chapter 5: Conclusions and Recommendations', 85]]],
                ['Final Defense and System Turnover', 'Complete the final manuscript, defense, revisions, and system documentation or turnover.', [['Final manuscript', 95], ['Final defense', 110], ['Final revisions and system documentation turnover', 125]]],
            ],
        ];

        $base = now()->startOfDay();

        foreach ($workflows as $departmentCode => $phases) {
            $department = Department::where('code', $departmentCode)->firstOrFail();

            foreach ($phases as $phaseIndex => [$name, $description, $milestones]) {
                $phase = Phase::firstOrCreate(
                    ['department_id' => $department->id, 'name' => $name],
                    [
                        'description' => 'Editable draft - confirm this process with '.$departmentCode.' faculty before official adoption. '.$description,
                        'position' => $phaseIndex + 1,
                    ]
                );

                foreach ($milestones as $milestoneIndex => [$title, $dueOffset]) {
                    Milestone::firstOrCreate(
                        ['phase_id' => $phase->id, 'title' => $title],
                        [
                            'position' => $milestoneIndex + 1,
                            'due_date' => $base->copy()->addDays($dueOffset),
                        ]
                    );
                }
            }
        }
    }
}
