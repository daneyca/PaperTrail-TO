<?php

namespace App\Http\Controllers\BacSecretariat;

use App\Http\Controllers\Controller;
use App\Models\DocumentAttachment;
use App\Models\PhilgepsPosting;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\DocumentResolverService;
use App\Services\PhilgepsDocumentCatalog;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class PhilgepsPostingController extends Controller
{
    public function __construct(
        private readonly PhilgepsDocumentCatalog $catalog,
        private readonly DocumentResolverService $documentResolver,
    ) {
    }

    public function index(Request $request): View
    {
        $now = Carbon::now('Asia/Manila');
        $soon = $now->copy()->addHours(PhilgepsPosting::REMINDER_WINDOW_HOURS);
        $query = PhilgepsPosting::query()->with(['relatedDocument', 'createdBy']);
        $this->applyFilters($query, $request, $now, $soon);

        return view('bac-secretariat.philgeps.index', [
            'postings' => $query->latest('updated_at')->paginate(15)->withQueryString(),
            'filters' => [
                'search' => trim((string) $request->query('search', '')),
                'status' => (string) $request->query('status', ''),
            ],
            'stats' => $this->statusCounts($now, $soon),
            'now' => $now,
        ]);
    }

    public function create(): View
    {
        return view('bac-secretariat.philgeps.form', [
            'posting' => null,
            'documentTypes' => $this->catalog->types(),
            'documentOptions' => $this->catalog->options(),
            'selectedDocumentType' => old('related_document_type'),
            'selectedDocumentId' => old('related_document_id'),
            'projectTitle' => old('project_title'),
            'formAction' => route('bac-secretariat.philgeps.store'),
            'formMethod' => 'POST',
            'pageHeading' => 'Record PhilGEPS Posting',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);
        $relatedDocument = $this->resolveAuthorizedRelatedDocument($request->user(), $data);
        $storedPath = null;

        try {
            $posting = DB::transaction(function () use ($request, $data, $relatedDocument, &$storedPath): PhilgepsPosting {
                $posting = new PhilgepsPosting();
                $posting->fill($this->recordAttributes($data, $relatedDocument));
                $posting->created_by_user_id = $request->user()->id;
                $posting->updated_by_user_id = $request->user()->id;
                $posting->save();

                if ($request->file('proof_of_posting')) {
                    $storedPath = $this->storeProof($request->file('proof_of_posting'), $posting, $request->user());
                }

                return $posting;
            });
        } catch (Throwable $exception) {
            if ($storedPath) {
                Storage::disk('local')->delete($storedPath);
            }

            throw $exception;
        }

        AuditLogger::log(
            'PhilGEPS Monitoring',
            'Posting Record Created',
            'A PhilGEPS posting record was created for ' . $posting->project_title . '.',
            $posting,
            null,
            $this->auditValues($posting),
            'info',
            ['related_document_type' => $data['related_document_type'], 'related_document_id' => $data['related_document_id']],
        );

        return redirect()->route('bac-secretariat.philgeps.show', $posting)
            ->with('status', 'PhilGEPS posting record saved. Posting information is manually recorded and is not verified by PhilGEPS.');
    }

    public function show(PhilgepsPosting $posting): View
    {
        $posting->load(['relatedDocument', 'createdBy', 'updatedBy', 'attachments.uploadedBy']);

        return view('bac-secretariat.philgeps.show', compact('posting'));
    }

    public function edit(PhilgepsPosting $posting): View
    {
        $posting->load(['relatedDocument', 'attachments']);

        return view('bac-secretariat.philgeps.form', [
            'posting' => $posting,
            'documentTypes' => $this->catalog->types(),
            'documentOptions' => $this->catalog->options(),
            'selectedDocumentType' => old('related_document_type', $this->catalog->typeFor($posting->relatedDocument)),
            'selectedDocumentId' => old('related_document_id', $posting->related_document_id),
            'projectTitle' => old('project_title', $posting->project_title),
            'formAction' => route('bac-secretariat.philgeps.update', $posting),
            'formMethod' => 'PATCH',
            'pageHeading' => 'Edit PhilGEPS Posting',
        ]);
    }

    public function update(Request $request, PhilgepsPosting $posting): RedirectResponse
    {
        $posting->load('attachments');
        $oldValues = $this->auditValues($posting);
        $data = $this->validatedData($request, $posting);
        $relatedDocument = $this->resolveAuthorizedRelatedDocument($request->user(), $data);
        $storedPath = null;

        try {
            DB::transaction(function () use ($request, $posting, $data, $relatedDocument, &$storedPath): void {
                $oldClosingAt = $posting->closing_at?->format('Y-m-d H:i:s');
                $posting->fill($this->recordAttributes($data, $relatedDocument));
                $posting->updated_by_user_id = $request->user()->id;

                if ($oldClosingAt !== $posting->closing_at?->format('Y-m-d H:i:s')) {
                    $posting->last_reminder_date = null;
                }

                $posting->save();

                if ($request->file('proof_of_posting')) {
                    $storedPath = $this->storeProof($request->file('proof_of_posting'), $posting, $request->user());
                }
            });
        } catch (Throwable $exception) {
            if ($storedPath) {
                Storage::disk('local')->delete($storedPath);
            }

            throw $exception;
        }

        AuditLogger::log(
            'PhilGEPS Monitoring',
            'Posting Record Updated',
            'A PhilGEPS posting record was updated for ' . $posting->project_title . '.',
            $posting,
            $oldValues,
            $this->auditValues($posting),
            'info',
            ['related_document_type' => $data['related_document_type'], 'related_document_id' => $data['related_document_id']],
        );

        return redirect()->route('bac-secretariat.philgeps.show', $posting)
            ->with('status', 'PhilGEPS posting record updated. Earlier proof files remain in its record history.');
    }

    public function downloadProof(PhilgepsPosting $posting, DocumentAttachment $attachment): StreamedResponse
    {
        abort_unless(
            $attachment->attachable_type === PhilgepsPosting::class
                && (int) $attachment->attachable_id === (int) $posting->id
                && $attachment->status === DocumentAttachment::STATUS_ACTIVE
                && filled($attachment->file_path)
                && Storage::disk($attachment->storageDisk())->exists($attachment->file_path),
            404,
        );

        return Storage::disk($attachment->storageDisk())->download($attachment->file_path, $attachment->displayName());
    }

    private function validatedData(Request $request, ?PhilgepsPosting $posting = null): array
    {
        $rules = [
            'related_document_type' => ['required', Rule::in($this->catalog->typeKeys())],
            'related_document_id' => ['required', 'integer', 'min:1'],
            'project_title' => ['required', 'string', 'max:255'],
            'philgeps_reference_number' => ['nullable', 'string', 'max:120', 'required_if:status,posted'],
            'posting_date' => ['nullable', 'date_format:Y-m-d', 'required_if:status,posted'],
            'closing_at' => ['nullable', 'date_format:Y-m-d\\TH:i', 'required_if:status,posted'],
            'posting_url' => [
                'nullable', 'url', 'max:2048', 'required_if:status,posted',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (filled($value) && ! $this->isOfficialPhilgepsUrl((string) $value)) {
                        $fail('Use an HTTPS posting link hosted on an official philgeps.gov.ph domain.');
                    }
                },
            ],
            'status' => ['required', Rule::in([
                PhilgepsPosting::STATUS_PENDING_POSTING,
                PhilgepsPosting::STATUS_POSTED,
                PhilgepsPosting::STATUS_CANCELLED,
            ])],
            'remarks' => ['nullable', 'string', 'max:5000'],
            'proof_of_posting' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ];

        $validator = Validator::make($request->all(), $rules, [
            'proof_of_posting.mimes' => 'The proof of posting must be a PDF, JPG, JPEG, or PNG file.',
            'proof_of_posting.max' => 'The proof of posting must not exceed 10 MB.',
        ]);

        $validator->after(function ($validator) use ($request, $posting): void {
            if ($request->input('status') !== PhilgepsPosting::STATUS_POSTED) {
                return;
            }

            if (! $request->file('proof_of_posting') && ! $posting?->attachments()->where('status', DocumentAttachment::STATUS_ACTIVE)->exists()) {
                $validator->errors()->add('proof_of_posting', 'Attach proof of posting before saving this record as Posted.');
            }

            $postingDate = $request->input('posting_date');
            $closingAt = $request->input('closing_at');

            if ($postingDate && $closingAt) {
                try {
                    if (Carbon::parse($closingAt, 'Asia/Manila')->lt(Carbon::parse($postingDate, 'Asia/Manila')->startOfDay())) {
                        $validator->errors()->add('closing_at', 'The closing date and time must be on or after the posting date.');
                    }
                } catch (Throwable) {
                    // The field-level date rules provide the user-facing error for invalid date values.
                }
            }
        });

        return $validator->validate();
    }

    private function resolveAuthorizedRelatedDocument(User $user, array $data): \Illuminate\Database\Eloquent\Model
    {
        $document = $this->catalog->resolve($data['related_document_type'], $data['related_document_id']);
        abort_unless($this->documentResolver->canView($user, $document), 403);

        if ($document instanceof \App\Models\Rfq && $data['status'] === PhilgepsPosting::STATUS_POSTED) {
            app(\App\Services\SvpTimelineReview::class)->checkNotice($document, $data['posting_date'], $data['closing_at']);
        }

        return $document;
    }

    private function recordAttributes(array $data, \Illuminate\Database\Eloquent\Model $relatedDocument): array
    {
        return [
            'related_document_type' => $relatedDocument::class,
            'related_document_id' => $relatedDocument->getKey(),
            'philgeps_reference_number' => filled($data['philgeps_reference_number'] ?? null) ? trim($data['philgeps_reference_number']) : null,
            'project_title' => trim($data['project_title']),
            'posting_date' => $data['posting_date'] ?? null,
            'closing_at' => filled($data['closing_at'] ?? null)
                ? Carbon::createFromFormat('Y-m-d\\TH:i', $data['closing_at'], 'Asia/Manila')->setTimezone('UTC')
                : null,
            'posting_url' => filled($data['posting_url'] ?? null) ? trim($data['posting_url']) : null,
            'status' => $data['status'],
            'remarks' => filled($data['remarks'] ?? null) ? trim($data['remarks']) : null,
        ];
    }

    private function storeProof(\Illuminate\Http\UploadedFile $file, PhilgepsPosting $posting, User $user): string
    {
        $extension = strtolower((string) $file->extension());
        $storedName = (string) Str::uuid() . ($extension ? '.' . $extension : '');
        $directory = 'document-attachments/philgeps-posting/' . $posting->id;
        $path = $file->storeAs($directory, $storedName, 'local');

        if (! $path) {
            throw new \RuntimeException('The proof of posting could not be stored.');
        }

        try {
            $posting->attachments()->create([
                'document_type' => 'philgeps_posting',
                'document_id' => $posting->id,
                'tracking_number' => $posting->philgeps_reference_number ?: $posting->displayNumber(),
                'uploaded_by_user_id' => $user->id,
                'original_name' => $file->getClientOriginalName(),
                'original_filename' => $file->getClientOriginalName(),
                'stored_filename' => $storedName,
                'file_path' => $path,
                'disk' => 'local',
                'mime_type' => $file->getMimeType(),
                'file_extension' => $extension,
                'size' => (int) $file->getSize(),
                'file_size' => (int) $file->getSize(),
                'file_hash' => hash_file('sha256', $file->getRealPath()),
                'description' => 'PhilGEPS proof of posting',
                'document_section' => 'PhilGEPS Posting',
                'attachment_category' => DocumentAttachment::CATEGORY_SUPPORTING_DOCUMENT,
                'ocr_status' => DocumentAttachment::OCR_NOT_REQUIRED,
                'ai_analysis_status' => DocumentAttachment::AI_SKIPPED,
                'is_required' => false,
                'is_confidential' => true,
                'status' => DocumentAttachment::STATUS_ACTIVE,
            ]);
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        return $path;
    }

    private function applyFilters(Builder $query, Request $request, Carbon $now, Carbon $soon): void
    {
        $search = trim((string) $request->query('search', ''));
        if ($search !== '') {
            $query->where(function (Builder $searchQuery) use ($search): void {
                $searchQuery->where('project_title', 'like', '%' . $search . '%')
                    ->orWhere('philgeps_reference_number', 'like', '%' . $search . '%')
                    ->orWhere('remarks', 'like', '%' . $search . '%');
            });
        }

        $nowValue = $now->copy()->setTimezone('UTC')->format('Y-m-d H:i:s');
        $soonValue = $soon->copy()->setTimezone('UTC')->format('Y-m-d H:i:s');

        match ((string) $request->query('status', '')) {
            PhilgepsPosting::STATUS_PENDING_POSTING => $query->where('status', PhilgepsPosting::STATUS_PENDING_POSTING),
            PhilgepsPosting::STATUS_POSTED => $query->where('status', PhilgepsPosting::STATUS_POSTED)->where('closing_at', '>', $soonValue),
            PhilgepsPosting::STATUS_CLOSING_SOON => $query->where('status', PhilgepsPosting::STATUS_POSTED)->where('closing_at', '>', $nowValue)->where('closing_at', '<=', $soonValue),
            PhilgepsPosting::STATUS_CLOSED => $query->where('status', PhilgepsPosting::STATUS_POSTED)->where('closing_at', '<=', $nowValue),
            PhilgepsPosting::STATUS_CANCELLED => $query->where('status', PhilgepsPosting::STATUS_CANCELLED),
            default => null,
        };
    }

    private function statusCounts(Carbon $now, Carbon $soon): array
    {
        $base = PhilgepsPosting::query();
        $nowValue = $now->copy()->setTimezone('UTC')->format('Y-m-d H:i:s');
        $soonValue = $soon->copy()->setTimezone('UTC')->format('Y-m-d H:i:s');

        return [
            PhilgepsPosting::STATUS_PENDING_POSTING => (clone $base)->where('status', PhilgepsPosting::STATUS_PENDING_POSTING)->count(),
            PhilgepsPosting::STATUS_POSTED => (clone $base)->where('status', PhilgepsPosting::STATUS_POSTED)->where('closing_at', '>', $soonValue)->count(),
            PhilgepsPosting::STATUS_CLOSING_SOON => (clone $base)->where('status', PhilgepsPosting::STATUS_POSTED)->where('closing_at', '>', $nowValue)->where('closing_at', '<=', $soonValue)->count(),
            PhilgepsPosting::STATUS_CLOSED => (clone $base)->where('status', PhilgepsPosting::STATUS_POSTED)->where('closing_at', '<=', $nowValue)->count(),
            PhilgepsPosting::STATUS_CANCELLED => (clone $base)->where('status', PhilgepsPosting::STATUS_CANCELLED)->count(),
        ];
    }

    private function auditValues(PhilgepsPosting $posting): array
    {
        return [
            'related_document_type' => $posting->related_document_type,
            'related_document_id' => $posting->related_document_id,
            'philgeps_reference_number' => $posting->philgeps_reference_number,
            'project_title' => $posting->project_title,
            'posting_date' => $posting->posting_date?->format('Y-m-d'),
            'closing_at' => $posting->closing_at?->copy()->setTimezone('Asia/Manila')->format('Y-m-d H:i:s'),
            'posting_url' => $posting->posting_url,
            'recorded_status' => $posting->status,
            'monitoring_status' => $posting->monitoringStatusLabel(),
            'remarks' => $posting->remarks,
            'active_proof_count' => $posting->attachments()->where('status', DocumentAttachment::STATUS_ACTIVE)->count(),
            'proof_files' => $posting->attachments()
                ->where('status', DocumentAttachment::STATUS_ACTIVE)
                ->get(['original_filename', 'file_hash'])
                ->map(fn (DocumentAttachment $attachment): array => [
                    'original_filename' => $attachment->original_filename,
                    'file_hash' => $attachment->file_hash,
                ])
                ->all(),
        ];
    }

    private function isOfficialPhilgepsUrl(string $url): bool
    {
        $parts = parse_url($url);
        $host = strtolower(rtrim((string) ($parts['host'] ?? ''), '.'));

        return strtolower((string) ($parts['scheme'] ?? '')) === 'https'
            && ($host === 'philgeps.gov.ph' || str_ends_with($host, '.philgeps.gov.ph'));
    }
}
