<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SubmitNgoVerificationRequest;
use App\Http\Resources\VerificationRecordResource;
use App\Models\VerificationRecord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\StreamedResponse;

class NgoVerificationController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $ngo = $request->user()->ngoProfile;

        if (! $ngo) {
            return response()->json([
                'message' => 'NGO profile not found.',
            ], 404);
        }

        $verification = $ngo
            ->verificationRecords()
            ->latest('id')
            ->first();

        return response()->json([
            'verification_status' => $ngo->verification_status,
            'verification_tier' => $ngo->verification_tier,
            'verification' => $verification
                ? (new VerificationRecordResource($verification))->resolve($request)
                : null,
        ]);
    }

    public function submit(SubmitNgoVerificationRequest $request): JsonResponse
    {
        $ngo = $request->user()->ngoProfile;

        if (! $ngo) {
            return response()->json([
                'message' => 'NGO profile not found. Please complete your organization profile first.',
            ], 404);
        }

        /*
        |--------------------------------------------------------------------------
        | Prevent duplicate submission
        |--------------------------------------------------------------------------
        |
        | Kalau masih ada verification dengan status submitted,
        | NGO tidak boleh membuat verification baru lagi.
        |
        */

        $pendingVerification = $ngo
            ->verificationRecords()
            ->where('status', 'submitted')
            ->latest('id')
            ->first();

        if ($pendingVerification) {
            return response()->json([
                'message' => 'Verification has already been submitted and is waiting for admin review.',
                'verification' => (new VerificationRecordResource($pendingVerification))->resolve($request),
            ], 409);
        }

        /*
        |--------------------------------------------------------------------------
        | Prevent resubmission after approval
        |--------------------------------------------------------------------------
        */

        if ($ngo->verification_status === 'approved') {
            $approvedVerification = $ngo
                ->verificationRecords()
                ->where('status', 'approved')
                ->latest('id')
                ->first();

            return response()->json([
                'message' => 'This NGO has already been verified.',
                'verification' => $approvedVerification
                    ? (new VerificationRecordResource($approvedVerification))->resolve($request)
                    : null,
            ], 409);
        }

        /*
        |--------------------------------------------------------------------------
        | Validation
        |--------------------------------------------------------------------------
        */

        $validated = $request->validated();

        $evidenceReference = $validated['evidence_reference'] ?? null;
        if ($request->hasFile('evidence_file')) {
            $path = $request->file('evidence_file')->store('verifications', 'local');
            $evidenceReference = $path;
        } elseif ($request->hasFile('evidence_image')) {
            $path = $request->file('evidence_image')->store('verifications', 'local');
            $evidenceReference = $path;
        }

        $verification = $ngo
            ->verificationRecords()
            ->create([
                'status' => 'submitted',
                'evidence_reference' => $evidenceReference,
                'notes' => $validated['notes'] ?? null,
                'submitted_at' => now(),
                'reviewed_at' => null,
                'reviewer_id' => null,
            ]);

        $ngo->update([
            'verification_status' => 'submitted',
        ]);

        $signedUrl = str_starts_with((string) $evidenceReference, 'verifications/')
            ? URL::temporarySignedRoute(
                'ngo.verification.evidence',
                now()->addMinutes(30),
                ['verification' => $verification->id]
            )
            : null;

        return response()->json([
            'message' => 'NGO verification submitted successfully.',
            'verification_status' => 'submitted',
            'signed_evidence_url' => $signedUrl,
            'verification' => (new VerificationRecordResource($verification))->resolve($request),
        ], 201);
    }

    public function downloadEvidence(Request $request, int $verification): StreamedResponse|JsonResponse
    {
        if (! $request->hasValidSignature()) {
            return response()->json(['message' => 'Invalid or expired signed URL.'], 403);
        }

        $record = VerificationRecord::findOrFail($verification);
        $path = (string) $record->evidence_reference;

        if (! str_starts_with($path, 'verifications/') || ! Storage::disk('local')->exists($path)) {
            return response()->json(['message' => 'Evidence file not found.'], 404);
        }

        return Storage::disk('local')->download($path);
    }
}
