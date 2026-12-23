<?php

namespace App\Http\Controllers;

use App\Http\Requests\VolunteerActivityReportRequest;
use App\Http\Resources\CredentialResource;
use App\Services\CampusCredentialReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CampusCredentialReportController extends Controller
{
    public function __construct(private readonly CampusCredentialReportService $reportService) {}

    public function index(Request $request): JsonResponse
    {
        $campusProfile = $request->user()->campusProfile;

        if (! $campusProfile) {
            return response()->json(['message' => 'Campus profile not found.'], 404);
        }

        $credentials = $this->reportService->getCampusCredentials($campusProfile->campus_id);

        return response()->json([
            'message' => 'Campus credential report retrieved successfully.',
            'data' => CredentialResource::collection($credentials)->resolve($request),
        ]);
    }

    public function volunteerActivities(VolunteerActivityReportRequest $request): JsonResponse
    {
        $campusProfile = $request->user()->campusProfile;

        if (! $campusProfile) {
            return response()->json(['message' => 'Campus profile not found.'], 404);
        }

        $validated = $request->validated();
        $credentials = $this->reportService->getFilteredVolunteerCredentials($campusProfile->campus_id, $validated);
        $formatted = $this->reportService->formatVolunteerActivitiesReport($credentials);

        return response()->json([
            'message' => 'Campus volunteer activity report retrieved successfully.',
            'data' => $formatted['report'],
            'meta' => [
                'total_records' => $formatted['total_records'],
                'total_hours' => $formatted['total_hours'],
                'filters' => [
                    'from' => $validated['from'] ?? null,
                    'to' => $validated['to'] ?? null,
                    'credential_status' => $validated['credential_status'] ?? null,
                ],
            ],
        ]);
    }

    public function exportVolunteerActivities(VolunteerActivityReportRequest $request): JsonResponse|StreamedResponse
    {
        $campusProfile = $request->user()->campusProfile;

        if (! $campusProfile) {
            return response()->json(['message' => 'Campus profile not found.'], 404);
        }

        $credentials = $this->reportService->getFilteredVolunteerCredentials(
            $campusProfile->campus_id,
            $request->validated()
        );
        $filename = 'volunteer-activities-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($credentials) {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, [
                'Credential Number', 'Credential Status', 'NIM', 'Study Program',
                'Project ID', 'Project Title', 'Location', 'Start At', 'End At',
                'Completion Status', 'Total Hours', 'Confirmed At', 'Issued At',
            ]);

            foreach ($credentials as $credential) {
                $application = $credential->application;
                $student = $application->studentProfile;
                $project = $application->project;
                $completion = $application->completion;

                fputcsv($handle, [
                    $credential->credential_number, $credential->status,
                    $student->nim, $student->study_program,
                    $project->id, $project->title, $project->location,
                    $project->start_at, $project->end_at,
                    $completion?->status, $completion?->total_hours,
                    $completion?->confirmed_at, $credential->issued_at,
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
