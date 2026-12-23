<?php

namespace App\Services;

use App\Models\Project;
use App\Models\StudentProfile;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class StudentProjectService
{
    public function getRecommendedProjects(int $userId): Collection
    {
        $studentProfile = StudentProfile::where('user_id', $userId)->first();

        return Project::with('ngoProfile')
            ->withCount([
                'applications as accepted_applications_count' => function ($query) {
                    $query->where('status', 'accepted');
                },
            ])
            ->where('status', 'published')
            ->where('end_at', '>=', now())
            ->get()
            ->filter(fn (Project $project) => $project->accepted_applications_count < $project->capacity)
            ->map(function (Project $project) use ($studentProfile) {
                $matching = $this->calculateMatch($studentProfile, $project);
                $project->match_score = $matching['score'];
                $project->match_breakdown = $matching['breakdown'];
                $project->match_reasons = $matching['reasons'];

                return $project;
            })
            ->sortByDesc('match_score')
            ->values();
    }

    public function enrichProjectMatch(Project $project, int $userId): Project
    {
        $project->load('ngoProfile');
        $project->loadCount([
            'applications as accepted_applications_count' => function ($query) {
                $query->where('status', 'accepted');
            },
        ]);

        $studentProfile = StudentProfile::where('user_id', $userId)->first();
        $matching = $this->calculateMatch($studentProfile, $project);

        $project->match_score = $matching['score'];
        $project->match_breakdown = $matching['breakdown'];
        $project->match_reasons = $matching['reasons'];

        return $project;
    }

    public function calculateMatch(?StudentProfile $student, Project $project): array
    {
        if (! $student) {
            return [
                'score' => 0,
                'breakdown' => [
                    'skills' => 0,
                    'interests' => 0,
                    'availability' => 0,
                    'location' => 0,
                ],
                'reasons' => [
                    'Complete your student profile to get better recommendations.',
                ],
            ];
        }

        $studentSkills = $this->normalizeList($student->skills ?? []);
        $studentInterests = $this->normalizeList($student->interests ?? []);
        $requiredSkills = $this->normalizeList($project->required_skills ?? []);
        $requiredInterests = $this->normalizeList($project->required_interests ?? []);

        $matchedSkills = array_values(array_intersect($studentSkills, $requiredSkills));
        $skillScore = count($requiredSkills) === 0
            ? 40
            : round((count($matchedSkills) / count($requiredSkills)) * 40);

        $matchedInterests = array_values(array_intersect($studentInterests, $requiredInterests));
        $interestScore = count($requiredInterests) === 0
            ? 30
            : round((count($matchedInterests) / count($requiredInterests)) * 30);

        $availabilityMatch = $this->matchesAvailability(
            $student->availability ?? [],
            $project->start_at,
            $project->end_at
        );
        $availabilityScore = $availabilityMatch ? 20 : 0;

        $locationMatch = $this->matchesLocation($student->location, $project->location);
        $locationScore = $locationMatch ? 10 : 0;

        $score = $skillScore + $interestScore + $availabilityScore + $locationScore;

        $reasons = [];
        if (! empty($matchedSkills)) {
            $reasons[] = 'Skill matched: '.implode(', ', $matchedSkills);
        }
        if (! empty($matchedInterests)) {
            $reasons[] = 'Interest matched: '.implode(', ', $matchedInterests);
        }
        if ($availabilityMatch) {
            $reasons[] = 'Available during the project schedule.';
        }
        if ($locationMatch) {
            $reasons[] = 'Project location matches your location.';
        }
        if (empty($reasons)) {
            $reasons[] = 'This project is available, but your profile has limited matching factors.';
        }

        return [
            'score' => min(100, max(0, $score)),
            'breakdown' => [
                'skills' => $skillScore,
                'interests' => $interestScore,
                'availability' => $availabilityScore,
                'location' => $locationScore,
            ],
            'reasons' => $reasons,
        ];
    }

    private function normalizeList(array $values): array
    {
        return array_values(
            array_unique(
                array_filter(
                    array_map(
                        fn ($value) => strtolower(trim((string) $value)),
                        $values
                    )
                )
            )
        );
    }

    private function matchesLocation(?string $studentLocation, ?string $projectLocation): bool
    {
        if (! $studentLocation || ! $projectLocation) {
            return false;
        }

        $student = strtolower(trim($studentLocation));
        $project = strtolower(trim($projectLocation));

        return str_contains($project, $student) || str_contains($student, $project);
    }

    private function matchesAvailability(array $availability, Carbon $startAt, Carbon $endAt): bool
    {
        if (empty($availability)) {
            return false;
        }

        $localStart = $startAt->copy()->timezone('Asia/Makassar');
        $localEnd = $endAt->copy()->timezone('Asia/Makassar');
        $day = strtolower($localStart->format('l'));

        if (array_is_list($availability)) {
            $values = $this->normalizeList($availability);

            if (in_array('weekend', $values, true) && in_array($day, ['saturday', 'sunday'], true)) {
                return true;
            }

            if (in_array('weekday', $values, true) && in_array($day, ['monday', 'tuesday', 'wednesday', 'thursday', 'friday'], true)) {
                return true;
            }

            return in_array($day, $values, true);
        }

        $daySlots = $availability[$day] ?? [];
        if (! is_array($daySlots)) {
            return false;
        }

        $projectStart = $localStart->format('H:i');
        $projectEnd = $localEnd->format('H:i');

        foreach ($daySlots as $slot) {
            if (! is_string($slot)) {
                continue;
            }

            $parts = explode('-', $slot);
            if (count($parts) !== 2) {
                continue;
            }

            if ($projectStart >= trim($parts[0]) && $projectEnd <= trim($parts[1])) {
                return true;
            }
        }

        return false;
    }
}
