@php
    use Illuminate\Support\Facades\Route;

    $user = auth()->user();
    if ($user?->user_id === \App\Services\BacsecMpdoWorkspaceService::WORKSPACE) {
        $user = $user->loginAccount();
    }
    $roleSlug = $user?->roleSlug() ?? '';

    $isSvpPostingProcessor = $user?->user_id === 'BACSEC-003';
    $isBacsecPrSignatureOnly = $user?->user_id === 'BACSEC-002';
    $hasBacsec002PurchaseRequestCapability = $user?->hasBacsec002PurchaseRequestCapability() ?? false;

    $safeCount = function (callable $callback): int {
        try {
            return (int) $callback();
        } catch (\Throwable $exception) {
            return 0;
        }
    };

    $pendingSignatureCount = $safeCount(function () use ($user) {
        if (! $user) {
            return 0;
        }

        return app(\App\Services\SignatureRequestService::class)
            ->getPendingRequestsForUser($user)
            ->count();
    });

    $pendingControlCount = $roleSlug === 'pr-numbering' ? $safeCount(fn () =>
        \App\Models\ProcurementDocument::query()
            ->where('status', \App\Models\ProcurementDocument::STATUS_PENDING_PR_NUMBER_ASSIGNMENT)
            ->where('pr_number_status', \App\Models\ProcurementDocument::PR_NUMBER_STATUS_PENDING_ASSIGNMENT)
            ->count()
        + \App\Models\Rfq::query()
            ->where('status', \App\Models\Rfq::STATUS_PENDING_CONTROL)
            ->count()
        + \App\Models\PurchaseOrder::query()
            ->where('status', \App\Models\PurchaseOrder::STATUS_PENDING_CONTROL)
            ->count()
    ) : 0;

    $pendingPpmpReviewCount = $roleSlug === 'bac-secretariat' ? $safeCount(fn () => \App\Models\ProcurementDocument::query()
        ->whereIn('status', [
            \App\Models\ProcurementDocument::STATUS_PENDING_PPMP_REVIEW,
            \App\Models\ProcurementDocument::STATUS_UNDER_PPMP_REVIEW,
        ])
        ->count()) : 0;

    $submittedPrCount = $roleSlug === 'bac-secretariat' ? $safeCount(function () use ($user) {
        if (! $user) {
            return 0;
        }

        return \App\Models\ProcurementDocument::query()
            ->purchaseRequestsForBacSecretariat($user)
            ->where(function ($query) {
                $query->whereIn('status', [
                    \App\Models\ProcurementDocument::STATUS_PR_SUBMITTED,
                    \App\Models\ProcurementDocument::STATUS_SUBMITTED_TO_BAC_SECRETARIAT,
                    \App\Models\ProcurementDocument::STATUS_READY_FOR_BAC_RESOLUTION,
                    \App\Models\ProcurementDocument::STATUS_BAC_RESOLUTION_CREATED,
                ])->orWhereHas('bacResolutions');
            })
            ->count();
    }) : 0;

    $signatureMenu = [
        'label' => 'Signatures',
        'icon' => 'signature',
        'count' => $pendingSignatureCount,
        'children' => [
            ['label' => 'Pending Signatures', 'route' => 'signature-requests.index', 'active' => 'signature-requests.*', 'query' => ['status' => 'pending'], 'count' => $pendingSignatureCount],
            ['label' => 'Signed Documents', 'route' => 'signature-requests.index', 'active' => 'signature-requests.index', 'query' => ['status' => \App\Models\SignatureRequest::STATUS_SIGNED]],
        ],
    ];

    $roleMenus = [
        'admin' => [
            ['section' => 'Workspace'],
            ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'icon' => 'dashboard'],
            [
                'label' => 'Management',
                'icon' => 'users',
                'children' => [
                    ['label' => 'Users', 'route' => 'admin.users.index', 'active' => 'admin.users.*'],
                    ['label' => 'Offices', 'route' => 'admin.offices.index', 'active' => 'admin.offices.*'],
                    ['label' => 'Roles & Permissions', 'route' => 'admin.roles.index', 'active' => 'admin.roles.*'],
                    ['label' => 'Document Templates', 'route' => 'admin.document-templates.index', 'active' => 'admin.document-templates.*'],
                ],
            ],
            [
                'label' => 'Monitoring',
                'icon' => 'tracking',
                'children' => [
                    ['label' => 'Audit Trail', 'route' => 'admin.audit.index', 'active' => 'admin.audit.*'],
                    ['label' => 'Reports', 'route' => 'admin.reports.index', 'active' => 'admin.reports.*'],
                    ['label' => 'AI Summary', 'route' => 'admin.ai-summary.index', 'active' => 'admin.ai-summary.*'],
                ],
            ],
            ... (app()->environment(['local', 'testing']) ? [[
                'label' => 'AI Center', 'icon' => 'review',
                'children' => [
                    ['label' => 'Document Verification', 'route' => 'ai-document-verification.index', 'active' => 'ai-document-verification.*'],
                    ['label' => 'OCR Evaluation', 'route' => 'admin.ocr.index', 'active' => 'admin.ocr.*'],
                ],
            ]] : []),
            ['label' => 'Settings', 'route' => 'admin.settings.index', 'icon' => 'settings', 'active' => 'admin.settings.*'],
        ],
        'head-office' => [
            ['section' => 'Workspace'],
            ['label' => 'Dashboard', 'route' => 'head-office.dashboard', 'icon' => 'dashboard'],
            [
                'label' => 'Documents',
                'icon' => 'planning',
                'children' => [
                    ['label' => 'My Documents', 'route' => 'head-office.documents.index', 'active' => ['head-office.documents.*', 'head-office.returned.*']],
                    ['label' => 'Status Tracking', 'route' => 'status-tracking.index', 'active' => ['status-tracking.*', 'head-office.svp-tracking.*']],
                ],
            ],
            [
                'label' => 'Small Value Procurement',
                'icon' => 'workflow',
                'children' => [
                    ['label' => 'PPMP', 'route' => 'head-office.ppmp.index', 'active' => 'head-office.ppmp.*'],
                    ['label' => 'Create PR', 'route' => 'head-office.pr.create', 'active' => 'head-office.pr.create'],
                    ['label' => 'Received BAC Resolutions', 'route' => 'head-office.resolutions.index', 'active' => 'head-office.resolutions.*'],
                    ['label' => 'RFQ', 'route' => 'head-office.rfqs.create', 'active' => 'head-office.rfqs.*'],
                    ['label' => 'Abstract', 'route' => 'head-office.abstracts.create', 'active' => 'head-office.abstracts.*'],
                    ['label' => 'Purchase Order', 'route' => 'head-office.purchase-orders.create', 'active' => 'head-office.purchase-orders.*'],
                    ['label' => 'Inspection / Acceptance', 'route' => 'head-office.inspection.index', 'active' => 'head-office.inspection.*'],
                ],
            ],
            ['label' => 'AI Center', 'route' => 'assistant.index', 'icon' => 'review', 'active' => 'assistant.*'],
        ],
        'budget' => [
            ['section' => 'Workspace'],
            ['label' => 'Dashboard', 'route' => 'budget.dashboard', 'icon' => 'dashboard'],
            [
                'label' => 'Budget Review',
                'icon' => 'budget',
                'children' => [
                    ['label' => 'Pending Review', 'route' => 'budget.pending-review.index', 'active' => 'budget.pending-review.*'],
                    ['label' => 'Reviewed Documents', 'route' => 'budget.reviewed.index', 'active' => 'budget.reviewed.*'],
                    ['label' => 'Returned Documents', 'route' => 'budget.returned.index', 'active' => 'budget.returned.*'],
                    ['label' => 'Reports', 'route' => 'budget.reports.index', 'active' => 'budget.reports.*'],
                ],
            ],
            ['label' => 'AI Center', 'route' => 'assistant.index', 'icon' => 'review', 'active' => 'assistant.*'],
        ],
        'accounting' => [
            ['section' => 'Workspace'],
            ['label' => 'Dashboard', 'route' => 'accounting.dashboard', 'icon' => 'dashboard'],
            [
                'label' => 'Accounting Review',
                'icon' => 'review',
                'children' => [
                    ['label' => 'Pending Review', 'route' => 'accounting.pending-review.index', 'active' => 'accounting.pending-review.*'],
                    ['label' => 'Reviewed Documents', 'route' => 'accounting.reviewed.index', 'active' => 'accounting.reviewed.*'],
                    ['label' => 'Returned Documents', 'route' => 'accounting.returned.index', 'active' => 'accounting.returned.*'],
                    ['label' => 'Reports', 'route' => 'accounting.reports.index', 'active' => 'accounting.reports.*'],
                ],
            ],
            ['label' => 'AI Center', 'route' => 'assistant.index', 'icon' => 'review', 'active' => 'assistant.*'],
        ],
        'pr-numbering' => [
            ['section' => 'Workspace'],
            ['label' => 'Dashboard', 'route' => 'pr-numbering.dashboard', 'icon' => 'dashboard'],
            [
                'label' => 'Procurement Control',
                'icon' => 'hash',
                'count' => $pendingControlCount,
                'children' => [
                    ['label' => 'Pending Assignments', 'route' => 'pr-numbering.pending.index', 'active' => 'pr-numbering.pending.*', 'count' => $pendingControlCount],
                    ['label' => 'Assignment History', 'route' => 'pr-numbering.assigned.index', 'active' => 'pr-numbering.assigned.*'],
                ],
            ],
            ['label' => 'AI Center', 'route' => 'assistant.index', 'icon' => 'review', 'active' => 'assistant.*'],
        ],
        'bac-secretariat' => [
            ['section' => 'Workspace'],
            ['label' => 'Dashboard', 'route' => 'bac-secretariat.dashboard', 'icon' => 'dashboard'],
            [
                'label' => 'SVP Plans',
                'icon' => 'planning',
                'children' => [
                    ['label' => 'PPMP Review', 'route' => 'bac-secretariat.ppmp.index', 'active' => 'bac-secretariat.ppmp.*', 'count' => $pendingPpmpReviewCount],
                    ['label' => 'APP Consolidation', 'route' => 'bac-secretariat.app.index', 'active' => 'bac-secretariat.app.*'],
                    ['label' => 'Supplemental APP', 'route' => 'bac-secretariat.supplemental-apps.create', 'active' => 'bac-secretariat.supplemental-apps.*'],
                ],
            ],
            [
                'label' => 'Small Value Procurement',
                'icon' => 'workflow',
                'children' => [
                    ['label' => 'Incoming Documents', 'route' => 'bac-secretariat.incoming.index', 'active' => 'bac-secretariat.incoming.*'],
                    ['label' => 'Purchase Requests', 'route' => 'bac-secretariat.pr.index', 'active' => 'bac-secretariat.pr.*', 'count' => $submittedPrCount],
                    ['label' => 'BAC Resolution', 'route' => 'bac-secretariat.resolutions.create', 'active' => 'bac-secretariat.resolutions.*'],
                    ['label' => 'RFQ', 'route' => 'bac-secretariat.rfqs.create', 'active' => 'bac-secretariat.rfqs.*'],
                    ['label' => 'Abstract', 'route' => 'bac-secretariat.abstracts.create', 'active' => 'bac-secretariat.abstracts.*'],
                    ['label' => 'Purchase Order', 'route' => 'bac-secretariat.purchase-orders.create', 'active' => 'bac-secretariat.purchase-orders.*'],
                    ['label' => 'Posting', 'route' => 'bac-secretariat.svp-posting.pending', 'active' => 'bac-secretariat.svp-posting.*', 'posting_only' => true],
                ],
            ],
            [
                'label' => 'Monitoring',
                'icon' => 'tracking',
                'children' => [
                    ['label' => 'Document Routing', 'route' => 'bac-secretariat.routing.index', 'active' => 'bac-secretariat.routing.*'],
                    ['label' => 'SVP Monitoring', 'route' => 'bac-secretariat.svp-monitoring.index', 'active' => 'bac-secretariat.svp-monitoring.*'],
                    ['label' => 'PhilGEPS Monitoring', 'route' => 'bac-secretariat.philgeps.index', 'active' => 'bac-secretariat.philgeps.*'],
                    ['label' => 'Audit Trail', 'route' => 'bac-secretariat.audit.index', 'active' => 'bac-secretariat.audit.*'],
                    ['label' => 'Reports', 'route' => 'bac-secretariat.reports.index', 'active' => 'bac-secretariat.reports.*'],
                ],
            ],
            ['label' => 'AI Center', 'route' => 'assistant.index', 'icon' => 'review', 'active' => 'assistant.*'],
        ],
        'bac-member' => [
            ['section' => 'Workspace'],
            ['label' => 'Dashboard', 'route' => 'bac-member.dashboard', 'icon' => 'dashboard'],
            [
                'label' => 'BAC Review',
                'icon' => 'review',
                'children' => [
                    ['label' => 'Documents for Review', 'route' => 'bac-member.review.index', 'active' => 'bac-member.review.*'],
                    ['label' => 'Reviewed Documents', 'route' => 'bac-member.reviewed.index', 'active' => 'bac-member.reviewed.*'],
                    ['label' => 'Deliberations', 'route' => 'bac-member.deliberations.index', 'active' => 'bac-member.deliberations.*'],
                ],
            ],
        ],
        'bac-chair' => [
            ['section' => 'Workspace'],
            ['label' => 'Dashboard', 'route' => 'bac-chair.dashboard', 'icon' => 'dashboard'],
            ...($user?->hasRole(\App\Models\User::ROLE_BAC_CHAIR) ? [['label' => 'Sealed Quotations', 'route' => 'bac-chair.sealed.index', 'icon' => 'documents', 'active' => 'bac-chair.sealed.*']] : []),
            [
                'label' => 'BAC Chairperson Review',
                'icon' => 'approval',
                'children' => [
                    ['label' => 'Approvals', 'route' => 'bac-chair.approvals.index', 'active' => 'bac-chair.approvals.*'],
                    ['label' => 'Reviewed Documents', 'route' => 'bac-chair.reviewed.index', 'active' => 'bac-chair.reviewed.*'],
                    ['label' => 'BAC Resolutions', 'route' => 'bac-chair.resolutions.index', 'active' => 'bac-chair.resolutions.*'],
                    ['label' => 'Reports', 'route' => 'bac-chair.reports.index', 'active' => 'bac-chair.reports.*'],
                ],
            ],
        ],
        'approving-authority' => [
            ['section' => 'Workspace'],
            ['label' => 'Dashboard', 'route' => 'approving-authority.dashboard', 'icon' => 'dashboard'],
            [
                'label' => 'Approvals',
                'icon' => 'approval',
                'children' => [
                    ['label' => 'Pending Approval', 'route' => 'approving-authority.pending.index', 'active' => 'approving-authority.pending.*'],
                    ['label' => 'Approved Documents', 'route' => 'approving-authority.approved.index', 'active' => 'approving-authority.approved.*'],
                    ['label' => 'Returned Documents', 'route' => 'approving-authority.returned.index', 'active' => 'approving-authority.returned.*'],
                    ['label' => 'Reports', 'route' => 'approving-authority.reports.index', 'active' => 'approving-authority.reports.*'],
                ],
            ],
        ],
    ];

    $items = $roleMenus[$roleSlug] ?? [
        ['section' => 'Workspace'],
        ['label' => 'Dashboard', 'route' => 'dashboard', 'icon' => 'dashboard'],
    ];
    $svpDocumentMenu = collect($roleMenus['head-office'])->first(fn ($item) => ($item['label'] ?? null) === 'Small Value Procurement');

    if ($user?->isOfficeDocumentPreparer()) {
        $items = [
            ['section' => 'Workspace'],
            ['label' => 'Dashboard', 'route' => 'head-office.dashboard', 'icon' => 'dashboard'],
            [
                'label' => 'Documents',
                'icon' => 'planning',
                'children' => [
                    ['label' => 'My Documents', 'route' => 'head-office.documents.index', 'active' => ['head-office.documents.*', 'head-office.returned.*']],
                    ['label' => 'Status Tracking', 'route' => 'status-tracking.index', 'active' => ['status-tracking.*', 'head-office.svp-tracking.*']],
                ],
            ],
            $svpDocumentMenu,
            ['label' => 'AI Center', 'route' => 'assistant.index', 'icon' => 'review', 'active' => 'assistant.*'],
        ];
    }

    if ($user?->isOfficeDocumentActor() && ! $user->canManageSvpDocuments()) {
        $items = array_values(array_filter($items, fn ($item) => ($item['label'] ?? null) !== 'Small Value Procurement'));
    }

    if ($duty = $user?->officeWorkflowRole()) {
        array_splice($items, 4, 0, [$roleMenus[$duty['slug']][2]]);
    }

    if ($roleSlug === 'bac-secretariat' && ($hasBacsec002PurchaseRequestCapability || $isBacsecPrSignatureOnly)) {
        $items = array_values(array_filter($items, fn ($item) => ($item['label'] ?? null) !== 'SVP Plans'));
    }

    if ($roleSlug === 'bac-secretariat' && $isBacsecPrSignatureOnly) {
        $items = array_values(array_filter($items, fn ($item) => ($item['label'] ?? null) !== 'Small Value Procurement'));
        array_splice($items, 2, 0, [[
            'label' => 'Competitive Bidding',
            'icon' => 'workflow',
            'children' => [
                ['label' => 'Pre-Bid Conference Minutes', 'route' => 'bac-secretariat.competitive-bidding.pre-bid-minutes.template'],
            ],
        ]]);
    }

    if ($roleSlug === 'bac-secretariat' && $isSvpPostingProcessor) {
        foreach ($items as &$item) {
            if (($item['label'] ?? null) === 'Small Value Procurement') {
                $item['label'] = 'Posting Management';
                $item['children'] = array_values(array_filter($item['children'] ?? [], fn ($child) => ! empty($child['posting_only'])));
            }
        }
        unset($item);
        $items = array_values(array_filter($items, fn ($item) => ($item['label'] ?? null) !== 'Monitoring'));
    } elseif ($roleSlug === 'bac-secretariat') {
        foreach ($items as &$item) {
            if (($item['label'] ?? null) === 'Small Value Procurement') {
                if ($user?->user_id === 'BACSEC-001') {
                    $item['children'] = [
                        ['section' => true, 'label' => 'MPDO Documents'],
                        ...$svpDocumentMenu['children'],
                        ['section' => true, 'label' => 'BAC Secretariat Tasks'],
                        ['label' => 'PR Copies', 'route' => 'bac-secretariat.pr.index', 'active' => 'bac-secretariat.pr.*', 'count' => $submittedPrCount],
                        ['label' => 'BAC Resolutions', 'route' => 'bac-secretariat.resolutions.index', 'active' => 'bac-secretariat.resolutions.*'],
                    ];
                } else {
                    $item['children'] = array_values(array_filter($item['children'] ?? [], fn ($child) => empty($child['posting_only'])));
                }
            }
        }
        unset($item);
    }

    if ($roleSlug === 'bac-secretariat' && ($hasBacsec002PurchaseRequestCapability || $isSvpPostingProcessor) && ! $isBacsecPrSignatureOnly) {
        $competitiveBiddingTask = fn (string $label, string $task) => [
            'label' => $label,
            'route' => 'bac-secretariat.competitive-bidding.menu',
            'active' => 'bac-secretariat.competitive-bidding.menu',
            'query' => ['task' => $task],
        ];

        $bacsec002CompetitiveBiddingMenu = [
            'label' => 'Competitive Bidding',
            'icon' => 'workflow',
            'children' => [
                ['label' => 'Competitive Bidding', 'section' => true],
                ['label' => 'Supporting Documents', 'route' => 'bac-secretariat.competitive-bidding.supporting-documents.index', 'active' => 'bac-secretariat.competitive-bidding.supporting-documents.*'],
                [
                    'label' => 'Checklist Requirements',
                    'children' => [
                        ['label' => 'Technical', 'route' => 'bac-secretariat.competitive-bidding.checklist.technical', 'active' => 'bac-secretariat.competitive-bidding.checklist.technical*'],
                        ['label' => 'Financial', 'route' => 'bac-secretariat.competitive-bidding.checklist.financial', 'active' => 'bac-secretariat.competitive-bidding.checklist.financial*'],
                    ],
                ],
                [
                    'label' => 'Abstract of Bids',
                    'children' => [
                        ['label' => 'As Read', 'route' => 'bac-secretariat.competitive-bidding.abstract-bids.as-read', 'active' => 'bac-secretariat.competitive-bidding.abstract-bids.as-read*'],
                        ['label' => 'As Calculated', 'route' => 'bac-secretariat.competitive-bidding.abstract-bids.as-calculated', 'active' => 'bac-secretariat.competitive-bidding.abstract-bids.as-calculated*'],
                    ],
                ],
                ['label' => 'Bid Evaluation', 'route' => 'bac-secretariat.competitive-bidding.bid-evaluation', 'active' => 'bac-secretariat.competitive-bidding.bid-evaluation*'],
                ['label' => 'Post Qualification Evaluation', 'route' => 'bac-secretariat.competitive-bidding.post-qualification-evaluation', 'active' => 'bac-secretariat.competitive-bidding.post-qualification-evaluation*'],
                ['label' => 'Post Qualification Report of Technical Working Group', 'route' => 'bac-secretariat.competitive-bidding.post-qualification-report-twg', 'active' => 'bac-secretariat.competitive-bidding.post-qualification-report-twg*'],
                ['label' => 'Notice of Post Qualification', 'route' => 'bac-secretariat.competitive-bidding.notice-of-post-qualification', 'active' => 'bac-secretariat.competitive-bidding.notice-of-post-qualification*'],
                ['label' => 'BAC Resolution on Post Qualification', 'route' => 'bac-secretariat.competitive-bidding.bac-resolution-on-post-qualification', 'active' => 'bac-secretariat.competitive-bidding.bac-resolution-on-post-qualification*'],
                $competitiveBiddingTask('Notice Issued by the BAC', 'notice-issued-by-the-bac'),
                ['label' => 'Notice of Award of Contract', 'route' => 'bac-secretariat.competitive-bidding.notice-of-award', 'active' => 'bac-secretariat.competitive-bidding.notice-of-award*'],
                ['label' => 'Contract Agreement Form', 'route' => 'bac-secretariat.competitive-bidding.contract-agreement', 'active' => 'bac-secretariat.competitive-bidding.contract-agreement*'],
                ['label' => 'Notice to Proceed', 'route' => 'bac-secretariat.competitive-bidding.notice-to-proceed', 'active' => 'bac-secretariat.competitive-bidding.notice-to-proceed*'],
                ['label' => 'Supplier Signatures', 'route' => 'supplier-signatures.index', 'active' => 'supplier-signatures.*'],
            ],
        ];

        $bacsec003CompetitiveBiddingMenu = [
            'label' => 'Competitive Bidding',
            'icon' => 'workflow',
            'children' => [
                $competitiveBiddingTask('Annual Procurement Plan', 'annual-procurement-plan'),
                $competitiveBiddingTask('Approved Budget for the Contract (ABC)', 'approved-budget-for-the-contract'),
                [
                    'label' => 'Printout of the PhilGEPS (Bid Notice Abstract)',
                    'route' => 'bac-secretariat.competitive-bidding.supporting-submissions.index',
                    'active' => 'bac-secretariat.competitive-bidding.supporting-submissions.*',
                    'query' => ['document' => 'philgeps_bid_notice_abstract'],
                ],
                $competitiveBiddingTask('Certification of the Head of the BAC Secretariat', 'bac-secretariat-head-certification'),
                ['label' => 'Letter of Invitation to Observer', 'route' => 'bac-secretariat.competitive-bidding.observers.index', 'active' => 'bac-secretariat.competitive-bidding.observers.*'],
                [
                    'label' => 'Bidding Docs',
                    'children' => [
                        $competitiveBiddingTask('Invitation to Bid', 'invitation-to-bid'),
                        $competitiveBiddingTask('Instructions to Bidders', 'instructions-to-bidders'),
                        $competitiveBiddingTask('Bid Data Sheet', 'bid-data-sheet'),
                        $competitiveBiddingTask('General Conditions of Contract', 'general-conditions-of-contract'),
                        $competitiveBiddingTask('Special Conditions of Contract', 'special-conditions-of-contract'),
                    ],
                ],
                ['label' => 'Submit Project Documents to BACSEC-001', 'route' => 'bac-secretariat.competitive-bidding.supporting-submissions.index', 'active' => 'bac-secretariat.competitive-bidding.supporting-submissions.*', 'active_query' => ['document' => null]],
                ['label' => 'Post-Award', 'section' => true],
                ['label' => 'Purchase Order', 'route' => 'bac-secretariat.purchase-orders.create', 'active' => ['bac-secretariat.purchase-orders.menu', 'bac-secretariat.purchase-orders.*']],
            ],
        ];

        $menusToInsert = [];

        $menusToInsert[] = $isSvpPostingProcessor
            ? $bacsec003CompetitiveBiddingMenu
            : $bacsec002CompetitiveBiddingMenu;

        $competitiveBiddingInsertIndex = 2;

        if ($isSvpPostingProcessor) {
            foreach ($items as $index => $item) {
                if (($item['label'] ?? null) === 'Posting Management') {
                    $competitiveBiddingInsertIndex = $index + 1;
                    break;
                }
            }
        }

        array_splice($items, $competitiveBiddingInsertIndex, 0, $menusToInsert);
    }

    // Keep public bidding navigation available for a future expansion of the system's scope.
    if ($roleSlug === 'bac-secretariat' && ! config('papertrail.competitive_bidding_navigation_enabled', false)) {
        $items = array_values(array_filter($items, fn ($item) => ($item['label'] ?? null) !== 'Competitive Bidding'));
    }

    // Add this after account-specific menu changes so every workspace retains tracking.
    $hasStatusTracking = function (array $entries) use (&$hasStatusTracking): bool {
        foreach ($entries as $entry) {
            if (($entry['route'] ?? null) === 'status-tracking.index'
                || $hasStatusTracking($entry['children'] ?? [])) {
                return true;
            }
        }
        return false;
    };
    if (! $hasStatusTracking($items)) {
        array_splice($items, 2, 0, [[
            'label' => 'Status Tracking',
            'route' => 'status-tracking.index',
            'active' => 'status-tracking.*',
            'icon' => 'tracking',
        ]]);
    }

    $canShowSignatureMenu = $user?->user_id === 'MO-STAFF' || in_array($roleSlug, [
        'head-office',
        'budget',
        'accounting',
        'bac-secretariat',
        'bac-member',
        'bac-chair',
        'approving-authority',
    ], true);

    if ($canShowSignatureMenu) {
        $items[] = $signatureMenu;
    }

    $items = array_merge($items, [
        ['section' => 'Account'],
        ['label' => 'Email Activity', 'route' => 'email-activity.index', 'icon' => 'mail', 'active' => 'email-activity.*'],
        ['label' => 'Profile', 'route' => 'profile.show', 'icon' => 'user', 'active' => ['profile.show', 'profile.edit', 'profile.activity']],
        [
            'label' => 'Security & Recovery',
            'icon' => 'settings',
            'children' => array_values(array_filter([
                ['label' => 'Change Password', 'route' => 'profile.show', 'active' => 'profile.show', 'query' => ['password' => 1]],
                ['label' => 'Manage E-Signature', 'route' => 'profile.signature.edit', 'active' => 'profile.signature.*'],
                ['label' => 'Email Verification', 'route' => 'profile.show', 'active' => 'profile.show', 'query' => ['email_recovery' => 1], 'modal' => 'email-verification'],
            ])),
        ],
    ]);

    $routeMatches = function ($patterns): bool {
        foreach ((array) $patterns as $pattern) {
            if ($pattern && request()->routeIs($pattern)) {
                return true;
            }
        }

        return false;
    };

    $queryMatches = function (array $query): bool {
        foreach ($query as $key => $value) {
            if ((string) request()->query($key) !== (string) $value) {
                return false;
            }
        }

        return true;
    };

    $itemIsActive = function (array $item) use (&$itemIsActive, $routeMatches, $queryMatches): bool {
        $patterns = $item['active'] ?? ($item['route'] ?? null);
        $active = $patterns ? $routeMatches($patterns) : false;

        if ($active && ! empty($item['query']) && ! $queryMatches($item['query'])) {
            $active = false;
        }

        if ($active && array_key_exists('active_query', $item) && ! $queryMatches($item['active_query'])) {
            $active = false;
        }

        if ($active) {
            return true;
        }

        foreach ($item['children'] ?? [] as $child) {
            if (empty($child['section']) && $itemIsActive($child)) {
                return true;
            }
        }

        return false;
    };

    $routeUrl = function (array $item): ?string {
        if (empty($item['url']) && (empty($item['route']) || ! Route::has($item['route']))) {
            return null;
        }

        if (! empty($item['url'])) {
            return $item['url'];
        }

        return route($item['route'], array_merge($item['parameters'] ?? [], $item['query'] ?? []));
    };

    $isRenderable = function (array $item) use ($routeUrl): bool {
        return ! empty($item['section']) || ! empty($item['children']) || $routeUrl($item) !== null || ! empty($item['disabled']);
    };

    $hasPendingCount = function (array $item) use (&$hasPendingCount, $routeUrl): bool {
        if (! empty($item['section']) || ! empty($item['disabled'])) {
            return false;
        }
        if (empty($item['children']) && $routeUrl($item) === null) {
            return false;
        }
        if ((int) ($item['count'] ?? 0) > 0) {
            return true;
        }
        foreach ($item['children'] ?? [] as $child) {
            if ($hasPendingCount($child)) {
                return true;
            }
        }
        return false;
    };

    $dashboardRoute = $user?->dashboardRoute() ?? 'dashboard';
    $dashboardHref = Route::has($dashboardRoute) ? route($dashboardRoute) : url('/');
    $paperTrailLogoPath = 'images/logos/papertrail-logo.jpg';
    $hasPaperTrailLogo = file_exists(public_path($paperTrailLogoPath));
@endphp

<aside id="dashboard-sidebar" class="dashboard-sidebar" aria-label="Primary navigation">
    <div class="sidebar-top">
        <div class="sidebar-header">
            <a href="{{ $dashboardHref }}" class="sidebar-brand">
                <span class="brand-mark {{ $hasPaperTrailLogo ? 'brand-mark--image' : '' }}">
                    @if ($hasPaperTrailLogo)
                        <img src="{{ asset($paperTrailLogoPath) }}" alt="" aria-hidden="true">
                    @else
                        PT
                    @endif
                </span>
                <span class="brand-text">
                    <strong>PaperTrail</strong>
                    <small>LGU Procurement</small>
                </span>
            </a>
        </div>

        <nav class="sidebar-nav">
            @foreach ($items as $item)
                @if (! empty($item['section']))
                    <span class="sidebar-section-label">{{ $item['section'] }}</span>
                    @continue
                @endif

                @if (! $isRenderable($item))
                    @continue
                @endif

                @php
                    $hasChildren = ! empty($item['children']);
                    $itemActive = $itemIsActive($item);
                    $itemHref = $routeUrl($item);
                    $itemCount = (int) ($item['count'] ?? 0);
                @endphp

                @if ($hasChildren)
                    <div class="sidebar-dropdown {{ $itemActive ? 'is-open' : '' }}" data-sidebar-dropdown data-sidebar-key="{{ $item['label'] }}">
                        <button
                            class="sidebar-dropdown-toggle"
                            type="button"
                            title="{{ $item['label'] }}"
                            aria-expanded="{{ $itemActive ? 'true' : 'false' }}"
                            data-sidebar-dropdown-toggle
                        >
                            <x-sidebar-icon :name="$item['icon'] ?? 'circle'" />
                            <span class="sidebar-link-label">{{ $item['label'] }}</span>
                            @if ($hasPendingCount($item))
                                <span class="sidebar-pending-dot {{ ($item['label'] ?? '') === 'Signatures' ? 'sidebar-pending-dot--signature' : '' }}" role="img" aria-label="Pending documents" title="Pending documents"></span>
                            @endif
                            <span class="sidebar-dropdown-arrow" aria-hidden="true">
                                <svg viewBox="0 0 20 20" focusable="false">
                                    <path d="m6 8 4 4 4-4" />
                                </svg>
                            </span>
                        </button>

                        <div class="sidebar-submenu sidebar-dropdown-menu">
                            @foreach ($item['children'] as $child)
                                @if (! empty($child['section']))
                                    <span class="sidebar-submenu-heading">{{ $child['label'] }}</span>
                                    @continue
                                @endif

                                @php
                                    $childHasChildren = ! empty($child['children']);
                                    $childHref = $routeUrl($child);
                                    $childActive = $itemIsActive($child);
                                    $childCount = (int) ($child['count'] ?? 0);
                                    $childBadgeClass = ($item['label'] ?? '') === 'Signatures' && ($child['label'] ?? '') === 'Pending Signatures'
                                        ? 'sidebar-count-badge--signature'
                                        : '';
                                @endphp

                                @if ($childHasChildren)
                                    <div class="sidebar-nested-dropdown {{ $childActive ? 'is-open' : '' }}" data-sidebar-dropdown data-sidebar-key="{{ $item['label'] }} / {{ $child['label'] }}">
                                        <button
                                            class="sidebar-nested-toggle {{ $childActive ? 'is-active' : '' }}"
                                            type="button"
                                            title="{{ $child['label'] }}"
                                            aria-expanded="{{ $childActive ? 'true' : 'false' }}"
                                            data-sidebar-dropdown-toggle
                                        >
                                            <span class="sidebar-link-label">{{ $child['label'] }}</span>
                                            @if ($hasPendingCount($child))
                                                <span class="sidebar-pending-dot" role="img" aria-label="Pending documents" title="Pending documents"></span>
                                            @endif
                                            <span class="sidebar-dropdown-arrow" aria-hidden="true">
                                                <svg viewBox="0 0 20 20" focusable="false">
                                                    <path d="m6 8 4 4 4-4" />
                                                </svg>
                                            </span>
                                        </button>

                                        <div class="sidebar-nested-menu">
                                            @foreach ($child['children'] as $nestedChild)
                                                @if (! empty($nestedChild['section']))
                                                    <span class="sidebar-submenu-heading">{{ $nestedChild['label'] }}</span>
                                                    @continue
                                                @endif

                                                @php
                                                    $nestedHref = $routeUrl($nestedChild);
                                                    $nestedActive = $itemIsActive($nestedChild);
                                                    $nestedCount = (int) ($nestedChild['count'] ?? 0);
                                                @endphp

                                                @if (! $nestedHref)
                                                    @continue
                                                @endif

                                                <a
                                                    href="{{ $nestedHref }}"
                                                    class="{{ $nestedActive ? 'is-active' : '' }}"
                                                    title="{{ $nestedChild['label'] }}"
                                                    data-sidebar-link="true"
                                                >
                                                    <span class="sidebar-link-label">{{ $nestedChild['label'] }}</span>
                                                    @if ($nestedCount > 0)
                                                        <span class="sidebar-count-badge">{{ $nestedCount > 99 ? '99+' : number_format($nestedCount) }}</span>
                                                    @elseif (! empty($nestedChild['badge']))
                                                        <span class="sidebar-coming-soon">{{ $nestedChild['badge'] }}</span>
                                                    @endif
                                                </a>
                                            @endforeach
                                        </div>
                                    </div>
                                    @continue
                                @endif

                                @if (! $childHref)
                                    @continue
                                @endif

                                <a
                                    href="{{ $childHref }}"
                                    class="{{ $childActive ? 'is-active' : '' }}"
                                    title="{{ $child['label'] }}"
                                    data-sidebar-link="true"
                                    @if (! empty($child['modal'])) data-profile-modal-open="{{ $child['modal'] }}" @endif
                                >
                                    <span class="sidebar-link-label">{{ $child['label'] }}</span>
                                    @if ($childCount > 0)
                                        <span class="sidebar-count-badge {{ $childBadgeClass }}">{{ $childCount > 99 ? '99+' : number_format($childCount) }}</span>
                                    @elseif (! empty($child['badge']))
                                        <span class="sidebar-coming-soon">{{ $child['badge'] }}</span>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    </div>
                @elseif ($itemHref)
                    <a
                        href="{{ $itemHref }}"
                        class="{{ $itemActive ? 'is-active' : '' }}"
                        title="{{ $item['label'] }}"
                        data-sidebar-link="true"
                    >
                        <x-sidebar-icon :name="$item['icon'] ?? 'circle'" />
                        <span class="sidebar-link-label">{{ $item['label'] }}</span>
                        @if ($itemCount > 0)
                            <span class="sidebar-count-badge">{{ $itemCount > 99 ? '99+' : number_format($itemCount) }}</span>
                        @endif
                    </a>

                @endif
            @endforeach
        </nav>
    </div>

    <form method="POST" action="{{ route('logout') }}" class="sidebar-logout">
        @csrf
        <button type="submit" title="Logout">
            <x-sidebar-icon name="logout" />
            <span class="sidebar-link-label">Logout</span>
        </button>
    </form>
</aside>
