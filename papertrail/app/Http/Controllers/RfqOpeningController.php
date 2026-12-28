<?php

namespace App\Http\Controllers;

use App\Models\Rfq;
use App\Models\RfqSupplierQuotation;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\RfqSupplierWorkflowService;
use App\Services\SealedQuotation;
use App\Services\SvpChainService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class RfqOpeningController extends Controller
{
    public function __construct(private SealedQuotation $seal, private RfqSupplierWorkflowService $workflow) {}

    private function chair(Request $request): User
    {
        $user = $request->user();
        abort_unless($user && $user->status === User::STATUS_ACTIVE && $user->hasRole(User::ROLE_BAC_CHAIR), 403);

        return $user;
    }

    public function index(Request $request)
    {
        $chair = $this->chair($request);
        $records = Rfq::where('supplier_response_enabled', true)->whereNotNull('control_assigned_at')
            ->whereIn('status', [Rfq::STATUS_SUBMITTED, Rfq::STATUS_ISSUED, Rfq::STATUS_QUOTED])
            ->where(fn ($q) => $q->whereNull('opening_chair_id')->orWhere('opening_chair_id', $chair->id))
            ->with(['supplierQuotations' => fn ($q) => $q->select(['id', 'rfq_id', 'supplier_name', 'status', 'opened_at', 'expires_at'])])
            ->orderByDesc('id')->paginate(12);

        return view('rfq-responses.opening', compact('records'));
    }

    public function register(Request $request, Rfq $rfq)
    {
        $chair = $this->chair($request);
        $data = $request->validate(['current_password' => 'required|current_password', 'public_key' => 'required|string|max:200',
            'opening' => 'required|date_format:Y-m-d\TH:i']);
        $this->seal->publicKey($data['public_key']);
        $time = CarbonImmutable::parse($data['opening'], 'Asia/Manila')->utc();
        DB::transaction(function () use ($rfq, $chair, $data, $time) {
            $locked = Rfq::lockForUpdate()->findOrFail($rfq->id);
            abort_unless(! $locked->opening_public_key && $locked->isControlled() && $locked->supplier_response_enabled, 409);
            if (! $time->isFuture() || $locked->supplierQuotations()->whereIn('status', ['pending', 'viewed'])->where('expires_at', '>=', $time)->exists()) {
                throw ValidationException::withMessages(['opening' => 'Choose an opening time after all supplier deadlines.']);
            }
            $locked->forceFill(['opening_public_key' => $data['public_key'], 'opening_chair_id' => $chair->id, 'opening_at' => $time])->save();
            AuditLogger::log('RFQ', 'Opening scheduled', 'Chair registered the public key and opening time.', $locked, null,
                ['fingerprint' => hash('sha256', $data['public_key']), 'opening_at' => $time->toIso8601String()]);
        });

        return response()->json(['registered' => true]);
    }

    public function challenge(Request $request, RfqSupplierQuotation $quotation)
    {
        $chair = $this->chair($request);
        try {
            $params = $this->seal->challenge($chair, $quotation->rfq, $quotation);
        } catch (HttpExceptionInterface $e) {
            AuditLogger::log('RFQ', 'Opening blocked', 'Opening parameters withheld.', $quotation, null, null, 'warning');
            throw $e;
        }
        AuditLogger::log('RFQ', 'Opening requested', 'Chair requested public opening parameters.', $quotation);

        return response()->json($params)->header('Cache-Control', 'no-store');
    }

    public function open(Request $request, RfqSupplierQuotation $quotation)
    {
        $chair = $this->chair($request);
        $release = $request->input('release');
        $request->offsetUnset('release');
        try {
            $request->validate(['current_password' => 'required|current_password', 'session_reference' => 'required|string|max:120', 'confirmed' => 'accepted']);
            abort_unless(is_string($release) && strlen($release) === 44, 422);
            DB::transaction(function () use ($chair, $quotation, $request, $release) {
                $rfq = Rfq::lockForUpdate()->findOrFail($quotation->rfq_id);
                $locked = RfqSupplierQuotation::lockForUpdate()->findOrFail($quotation->id);
                abort_unless($this->workflow->officerSignatureIsCurrent($rfq), 409, 'The issued RFQ has changed.');
                $this->seal->open($chair, $rfq, $locked, $release);
                AuditLogger::log('RFQ', 'Sealed quotation opened', 'Chair released a quotation for staff verification.', $locked, null,
                    ['session_reference' => $request->input('session_reference'), 'rfq_id' => $rfq->id]);
                app(SvpChainService::class)->linkRfq($rfq, $chair, 'Sealed quotation opened', 'Awaiting staff verification.');
                $this->workflow->notifyOwner($rfq, 'Quotation ready for review', 'The Chair opened a sealed response for RFQ '.$rfq->rfq_number.'.');
            });
        } catch (HttpExceptionInterface|ValidationException $e) {
            AuditLogger::log('RFQ', 'Opening denied', 'The sealed response was not released.', $quotation, null, null, 'warning');
            throw $e;
        }

        return response()->json(['opened' => true]);
    }
}
