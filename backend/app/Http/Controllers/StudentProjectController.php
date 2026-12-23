<?php

namespace App\Http\Controllers;

use App\Http\Requests\PaginationRequest;
use App\Http\Resources\ProjectResource;
use App\Models\Project;
use App\Services\StudentProjectService;
use App\Support\ApiPagination;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudentProjectController extends Controller
{
    public function __construct(private readonly StudentProjectService $projectService) {}

    public function index(PaginationRequest $request): JsonResponse
    {
        $projects = $this->projectService->getRecommendedProjects($request->user()->id);

        $paginated = ApiPagination::collection($request, $projects);
        $paginated['data'] = ProjectResource::collection($paginated['data'])->resolve($request);

        return response()->json([
            'message' => 'Published projects retrieved successfully.',
            ...$paginated,
        ]);
    }

    public function show(Request $request, Project $project): JsonResponse
    {
        if ($project->status !== 'published') {
            return response()->json([
                'message' => 'Project is not available.',
            ], 404);
        }

        if ($project->end_at->isPast()) {
            return response()->json([
                'message' => 'Project has already ended.',
            ], 404);
        }

        $enriched = $this->projectService->enrichProjectMatch($project, $request->user()->id);

        return response()->json([
            'message' => 'Project retrieved successfully.',
            'data' => (new ProjectResource($enriched))->resolve($request),
        ]);
    }
}
