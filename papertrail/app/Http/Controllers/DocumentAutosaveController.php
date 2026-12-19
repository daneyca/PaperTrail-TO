<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DocumentAutosaveController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $key = $this->validatedKey($request);
        $draft = $request->session()->get($this->sessionKey($request, $key));

        return response()->json(['draft' => is_array($draft) ? $draft : null]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'key' => ['required', 'string', 'max:190', 'regex:/^[A-Za-z0-9_.:-]+$/'],
            'revision' => ['required', 'integer', 'min:0'],
            'base_version' => ['nullable', 'string', 'max:100'],
            'payload' => ['required', 'array'],
        ]);

        $encodedPayload = json_encode($validated['payload'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($encodedPayload === false || strlen($encodedPayload) > 700_000) {
            return response()->json(['message' => 'This recovery copy is too large to save. Save the document as a draft when the connection is available.'], 413);
        }

        $sessionKey = $this->sessionKey($request, $validated['key']);
        $current = $request->session()->get($sessionKey);
        $payloadHash = hash('sha256', $encodedPayload);

        if (is_array($current) && (int) ($current['revision'] ?? 0) !== (int) $validated['revision']) {
            $currentHash = hash('sha256', json_encode($current['payload'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '');
            if (hash_equals($currentHash, $payloadHash)
                && ($current['base_version'] ?? null) === ($validated['base_version'] ?? null)) {
                return response()->json([
                    'revision' => (int) $current['revision'],
                    'saved_at' => $current['saved_at'] ?? now()->toIso8601String(),
                    'already_saved' => true,
                ]);
            }

            return response()->json([
                'message' => 'A newer recovery copy exists. Reload the page before saving more changes.',
                'revision' => (int) ($current['revision'] ?? 0),
            ], 409);
        }

        $revision = (int) ($current['revision'] ?? 0) + 1;
        $draft = [
            'revision' => $revision,
            'base_version' => $validated['base_version'] ?? null,
            'payload' => $validated['payload'],
            'saved_at' => now()->toIso8601String(),
        ];
        $request->session()->put($sessionKey, $draft);

        return response()->json(['revision' => $revision, 'saved_at' => $draft['saved_at']]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $key = $this->validatedKey($request);
        $request->session()->forget($this->sessionKey($request, $key));

        return response()->json(['deleted' => true]);
    }

    private function validatedKey(Request $request): string
    {
        return (string) $request->validate([
            'key' => ['required', 'string', 'max:190', 'regex:/^[A-Za-z0-9_.:-]+$/'],
        ])['key'];
    }

    private function sessionKey(Request $request, string $key): string
    {
        return 'document_autosaves.'.(int) $request->user()->getAuthIdentifier().'.'.hash('sha256', $key);
    }
}
