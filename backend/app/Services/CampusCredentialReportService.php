<?php

namespace App\Services;

use App\Models\Credential;
use Illuminate\Support\Collection;

class CampusCredentialReportService
{
    public function getCampusCredentials(int $campusId): Collection
    {
        return Credential::with([
            'application.project',
            'application.studentProfile',
        ])
            ->whereHas('application.studentProfile', function ($query) use ($campusId) {
                $query->where('campus_id', $campusId);
            })
            ->latest('issued_at')
            ->get();
    }

    public function getFilteredVolunteerCredentials(int $campusId, array $filters): Collection
    {
        $query = Credential::with([
            'application.project',
            'application.studentProfile',
            'application.completion',
        ])
            ->whereHas('application.studentProfile', function ($query) use ($campusId) {
                $query->where('campus_id', $campusId);
            });

        if (! empty($filters['from'])) {
            $query->whereDate('issued_at', '>=', $filters['from']);
        }

        if (! empty($filters['to'])) {
            $query->whereDate('issued_at', '<=', $filters['to']);
        }

        if (! empty($filters['credential_status'])) {
            $query->where('status', $filters['credential_status']);
        }

        return $query->latest('issued_at')->get();
    }

    public function formatVolunteerActivitiesReport(Collection $credentials): array
    {
        $report = $credentials->map(function ($credential) {
            $application = $credential->application;
            $student = $application->studentProfile;
            $project = $application->project;
            $completion = $application->completion;

            return [
                'credential_number' => $credential->credential_number,
                'credential_status' => $credential->status,
                'student' => [
                    'nim' => $student->nim,
                    'study_program' => $student->study_program,
                ],
                'volunteer_activity' => [
                    'project_id' => $project->id,
                    'title' => $project->title,
                    'location' => $project->location,
                    'start_at' => $project->start_at,
                    'end_at' => $project->end_at,
                ],
                'completion' => [
                    'status' => $completion?->status,
                    'total_hours' => $completion?->total_hours,
                    'confirmed_at' => $completion?->confirmed_at,
                ],
            ];
        });

        // Sum hours with bcmath decimal precision (never float) to prevent rounding drift.
        $totalHoursDecimal = $report->reduce(function (string $carry, array $item): string {
            $hours = (string) ($item['completion']['total_hours'] ?? '0');

            return bcadd($carry, is_numeric($hours) ? $hours : '0', 2);
        }, '0.00');

        return [
            'report' => $report,
            'total_records' => $report->count(),
            'total_hours' => rtrim(rtrim($totalHoursDecimal, '0'), '.') ?: '0',
        ];
    }
}
