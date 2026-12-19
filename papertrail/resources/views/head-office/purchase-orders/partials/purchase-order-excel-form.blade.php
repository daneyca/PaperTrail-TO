@php
    $mode = $mode ?? 'show';
    $isEditable = in_array($mode, ['create', 'edit'], true);
    if ($isEditable) {
        $po->forceFill(\App\Support\AssignedDocumentSigners::fields(\App\Services\PurchaseOrderSignatureWorkflowService::SIGNERS));
    }
    $sourceDocument = $sourceDocument ?? $po->sourcePrDocument;
    $sourceAbstract = $sourceAbstract ?? $po->sourceAbstract;
    $field = fn (string $name, mixed $default = '') => old($name, filled($po->{$name} ?? null) ? $po->{$name} : $default);
    $money = fn ($value) => filled($value) ? number_format((float) $value, 2, '.', ',') : '';
    $quantity = fn ($value) => filled($value) ? rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.') : '';
    $text = fn ($value, string $fallback = '') => e(filled($value) ? $value : $fallback);
    $sourceId = old('source_pr_document_id', $po->source_pr_document_id ?? $sourceDocument?->id);
    $sourceAbstractId = old('source_abstract_id', $po->source_abstract_id ?? $sourceAbstract?->id);
    $poDate = $po->po_date?->format('Y-m-d');
    $signatureSlots = collect($signatureSlots ?? []);
    $mayorSignature = $signatureSlots->get('authorized_official');
    $accountantSignature = $signatureSlots->get('municipal_accountant');
    $supplierSignatureRequest = $supplierSignatureRequest ?? null;
    $supplierSignatureIsImage = $supplierSignatureRequest?->hasSignedDocument()
        && str_starts_with((string) $supplierSignatureRequest->signed_document_mime, 'image/');
    $items = collect(old('items_json') ? json_decode(old('items_json'), true) : null);

    if ($items->isEmpty()) {
        if (is_array($po->items_json)) {
            $items = collect($po->items_json);
        } elseif ($po->relationLoaded('items') || $po->exists) {
            $items = $po->items->map(fn ($item) => [
                'item_no' => $item->item_no,
                'quantity' => $item->quantity,
                'unit' => $item->unit,
                'description' => $item->description ?: $item->item_description,
                'unit_cost' => $item->unit_cost,
                'total_cost' => $item->total_cost,
            ]);
        }
    }

    $rowCount = max(25, $items->count());
    $penalty = $field('penalty_clause', 'In case of failure to make the full delivery within the time specified above, a penalty of one-tenth (1/10) of one percent for every day of delay shall be imposed.');
@endphp

@if ($isEditable)
    <input type="hidden" name="source_pr_document_id" value="{{ $sourceId }}">
    <input type="hidden" name="source_abstract_id" value="{{ $sourceAbstractId }}">
    <input type="hidden" name="document_html" id="po_document_html">
    <input type="hidden" name="document_text" id="po_document_text">
    <input type="hidden" name="items_json" id="po_items_json">
    @foreach ([
        'supplier_name', 'supplier_address', 'supplier_email', 'supplier_contact', 'supplier_tin', 'mode_of_procurement', 'place_of_delivery',
        'date_of_delivery', 'delivery_term', 'payment_term', 'total_amount', 'total_amount_words', 'penalty_clause',
        'authorized_official_name', 'authorized_official_designation', 'supplier_representative_name',
        'supplier_representative_designation', 'supplier_conforme_date', 'fund_available_text', 'alobs_number',
        'alobs_amount', 'accountant_name', 'accountant_designation'
    ] as $hiddenField)
        <input type="hidden" name="{{ $hiddenField }}" data-hidden-field="{{ $hiddenField }}">
    @endforeach
@endif

<div class="po-document-wrap po-head-office-po">
    <section class="po-a4-page">
        <div id="purchaseOrderEditor" class="po-paper-content po-clean-document po-head-office-po-content po-lgu-template">
            <div class="po-lgu-form-heading">
            <header class="po-title-block po-lgu-heading" aria-label="Official LGU Purchase Order">
                <div class="po-cell po-annex" data-field="annex_number">Annex 29</div>
                <div class="po-cell po-title" data-field="po_title">PURCHASE ORDER</div>
                <div class="po-title-office">TOMAS OPPUS</div>
                <div class="po-title-lgu">LGU</div>
            </header>

            <div class="po-meta-grid">
                <div class="po-meta-left">
                    <div class="po-line-field">
                        <span class="po-label">Supplier</span>
                        <span class="po-colon">:</span>
                        <span class="po-cell po-edit-line" data-field="supplier_name" data-placeholder="Enter supplier name">{!! $text($field('supplier_name')) !!}</span>
                    </div>
                    <div class="po-line-field">
                        <span class="po-label">Address</span>
                        <span class="po-colon">:</span>
                        <span class="po-cell po-edit-line" data-field="supplier_address" data-placeholder="Enter supplier address">{!! $text($field('supplier_address')) !!}</span>
                    </div>
                    @if ($isEditable)
                        <span hidden class="po-cell" data-field="supplier_email">{!! $text($field('supplier_email')) !!}</span>
                    @endif
                </div>
                <div class="po-meta-right">
                    <div class="po-line-field">
                        <span class="po-label">P.O. No.</span>
                        <span class="po-colon">:</span>
                        <span class="po-cell po-control-field po-edit-line" data-field="po_number">{!! $text($po->po_number, 'Pending Procurement Controller') !!}</span>
                    </div>
                    <div class="po-line-field">
                        <span class="po-label">Date</span>
                        <span class="po-colon">:</span>
                        <span class="po-cell po-control-field po-edit-line" data-field="po_date">{!! $text($poDate, 'Pending Procurement Controller') !!}</span>
                    </div>
                    <div class="po-line-field">
                        <span class="po-label">Mode of Procurement</span>
                        <span class="po-colon">:</span>
                        <span class="po-cell po-edit-line" data-field="mode_of_procurement" data-placeholder="Enter procurement mode">{!! $text($field('mode_of_procurement')) !!}</span>
                    </div>
                    <div class="po-line-field">
                        <span class="po-label">PR No./s</span>
                        <span class="po-colon">:</span>
                        <span class="po-cell po-edit-line" data-field="pr_numbers">{!! $text($sourceDocument?->pr_no) !!}</span>
                    </div>
                </div>
            </div>

            <div class="po-gentlemen-section">
                <p class="po-label">Gentlemen:</p>
                <p class="po-cell po-center" data-field="gentlemen_text">Please furnish this office the following articles subject to the terms and conditions contained herein:</p>
            </div>

            <div class="po-delivery-grid">
                <div>
                    <div class="po-line-field">
                        <span class="po-label">Place of Delivery</span>
                        <span class="po-colon">:</span>
                        <span class="po-cell po-edit-line" data-field="place_of_delivery" data-placeholder="Enter delivery location">{!! $text($field('place_of_delivery', $po->delivery_place)) !!}</span>
                    </div>
                    <div class="po-line-field">
                        <span class="po-label">Date of Delivery</span>
                        <span class="po-colon">:</span>
                        <span class="po-cell po-edit-line" data-field="date_of_delivery" data-placeholder="Enter delivery date">{!! $text($field('date_of_delivery', $po->delivery_date?->format('M d, Y'))) !!}</span>
                    </div>
                </div>
                <div>
                    <div class="po-line-field">
                        <span class="po-label">Delivery Term</span>
                        <span class="po-colon">:</span>
                        <span class="po-cell po-edit-line" data-field="delivery_term" data-placeholder="Enter delivery terms">{!! $text($field('delivery_term', $po->delivery_terms)) !!}</span>
                    </div>
                    <div class="po-line-field">
                        <span class="po-label">Project Term</span>
                        <span class="po-colon">:</span>
                        <span class="po-cell po-edit-line" data-field="payment_term" data-placeholder="Enter payment terms">{!! $text($field('payment_term', $po->payment_terms)) !!}</span>
                    </div>
                </div>
            </div>
            </div>

            <table class="po-items-table" id="purchaseOrderItemsTable">
                <colgroup>
                    <col style="width: 7%">
                    <col style="width: 7%">
                    <col style="width: 9%">
                    <col style="width: 51%">
                    <col style="width: 12%">
                    <col style="width: 14%">
                </colgroup>
                <thead>
                    <tr class="po-items-header po-item-heading-row">
                        <th>Item<br>No.</th>
                        <th>Qty.</th>
                        <th>Unit</th>
                        <th>Description</th>
                        <th>Unit<br>Cost</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody id="poItemsBody">
                    @for ($index = 0; $index < $rowCount; $index++)
                        @php $item = $items->get($index, []); @endphp
                        <tr class="po-item-row" data-row="{{ $index }}">
                            <td class="po-cell po-item-cell po-center" data-column="item_no" data-row="{{ $index }}" data-placeholder="Item no.">{!! $text($item['item_no'] ?? '') !!}</td>
                            <td class="po-cell po-item-cell po-center po-number" data-column="quantity" data-row="{{ $index }}" data-placeholder="Enter quantity">{!! $text($quantity($item['quantity'] ?? null)) !!}</td>
                            <td class="po-cell po-item-cell po-center" data-column="unit" data-row="{{ $index }}" data-placeholder="Enter unit">{!! $text($item['unit'] ?? '') !!}</td>
                            <td class="po-cell po-item-cell po-description-cell" data-column="description" data-row="{{ $index }}" data-placeholder="Enter item description">{!! $text($item['description'] ?? '') !!}</td>
                            <td class="po-cell po-item-cell po-money" data-column="unit_cost" data-row="{{ $index }}" data-placeholder="Enter unit cost">{!! $text($money($item['unit_cost'] ?? null)) !!}</td>
                            <td class="po-cell po-item-cell po-money total-cell" data-column="total_cost" data-row="{{ $index }}" data-placeholder="Enter total cost">{!! $text($money($item['total_cost'] ?? null)) !!}</td>
                        </tr>
                    @endfor
                </tbody>
            </table>

            <div class="po-total-section">
                <div class="po-total-words">
                    <span class="po-label">(Total Amount in Words)</span>
                    <span class="po-cell po-edit-line po-total-words-value" data-field="total_amount_words" data-placeholder="Enter total amount in words">{!! $text($field('total_amount_words')) !!}</span>
                </div>
                <div class="po-total-amount">
                    <span class="po-label">TOTAL</span>
                    <span class="po-cell po-money po-grand-total" data-field="total_amount" data-placeholder="Calculated from item totals">{!! $text($money($field('total_amount'))) !!}</span>
                </div>
            </div>

            <p class="po-cell po-penalty" data-field="penalty_clause" data-placeholder="Enter penalty clause">{!! $text($penalty) !!}</p>

            <div class="po-signature-section">
                <div class="po-sign-block">
                    <p class="po-label po-sign-heading">Conforme:</p>
                    @if ($isEditable)
                        <div class="po-signature-editor-panel">
                            <span class="po-signature-recipient-label">Recipient</span>
                            <strong class="po-signature-recipient">Supplier / Contractor (secure signing link)</strong>
                            @if ($po->source_rfq_supplier_quotation_id)
                                <small>Details from verified RFQ. Submit for Signatures after PO control to create the separate PO signing link.</small>
                            @endif
                            <span
                                class="po-cell po-signature-editor-field"
                                data-field="supplier_representative_name"
                                data-placeholder="Enter Name"
                            >{!! $text($field('supplier_representative_name')) !!}</span>
                            <span
                                class="po-cell po-signature-editor-field"
                                data-field="supplier_representative_designation"
                                data-placeholder="Enter position"
                            >{!! $text($field('supplier_representative_designation')) !!}</span>
                            <label>Contact No.
                                <span class="po-cell po-signature-editor-field" data-field="supplier_contact" data-placeholder="Enter contact number">{!! $text($field('supplier_contact')) !!}</span>
                            </label>
                            <label>TIN
                                <span class="po-cell po-signature-editor-field" data-field="supplier_tin" data-placeholder="Enter TIN">{!! $text($field('supplier_tin')) !!}</span>
                            </label>
                        </div>
                        <div class="po-signature-template-output" aria-hidden="true">
                            <span class="po-sign-line po-sign-name" data-print-field="supplier_representative_name"></span>
                            <span class="po-sign-label">(Signature over printed name)</span>
                            <span class="po-sign-label" data-print-field="supplier_representative_designation"></span>
                            <span class="po-sign-line po-sign-date" data-print-field="supplier_conforme_date"></span>
                            <span class="po-sign-label">(Date)</span>
                        </div>
                    @elseif ($supplierSignatureIsImage)
                        <img
                            class="po-external-signature-image"
                            src="{{ route('supplier-signing.signed-document', $supplierSignatureRequest->public_token) }}"
                            alt="Supplier electronic signature"
                        >
                        <span class="po-sign-line po-sign-name">{{ $supplierSignatureRequest->signatory_name ?: $supplierSignatureRequest->supplier_name }}</span>
                        <span class="po-sign-label">{{ data_get($supplierSignatureRequest->metadata, 'supplier_designation', 'Authorized Supplier Representative') }}</span>
                        <span class="po-sign-date">{{ $supplierSignatureRequest->submitted_at?->format('M d, Y') }}</span>
                    @else
                        <span class="po-cell po-sign-line po-sign-name" data-field="supplier_representative_name" data-placeholder="Enter Name">{!! $text($field('supplier_representative_name')) !!}</span>
                        <span class="po-sign-label">(Signature over printed name)</span>
                        <span class="po-cell po-sign-line po-sign-date" data-field="supplier_conforme_date" data-placeholder="Enter date">{!! $text($field('supplier_conforme_date')) !!}</span>
                        <span class="po-sign-label">(Date)</span>
                    @endif
                </div>
                <div class="po-sign-block">
                    <p class="po-label po-sign-heading">Very truly yours,</p>
                    @if ($isEditable)
                        <div class="po-signature-editor-panel">
                            <span class="po-signature-recipient-label">Recipient account</span>
                            <strong class="po-signature-recipient">Office of the Municipal Mayor (MO-001)</strong>
                            <span
                                class="po-cell po-signature-editor-field"
                                contenteditable="false" data-field="authorized_official_name"
                                data-placeholder="Enter Name"
                            >{!! $text($field('authorized_official_name')) !!}</span>
                            <span
                                class="po-cell po-signature-editor-field"
                                contenteditable="false" data-field="authorized_official_designation"
                                data-placeholder="Enter position"
                            >{!! $text($field('authorized_official_designation')) !!}</span>
                        </div>
                        <div class="po-signature-template-output" aria-hidden="true">
                            <span class="po-sign-line po-sign-name" data-print-field="authorized_official_name"></span>
                            <span class="po-sign-label" data-print-field="authorized_official_designation">Authorized Official</span>
                        </div>
                    @elseif ($mayorSignature)
                        <x-e-signature.compact-signed-block :signature="$mayorSignature" />
                    @else
                        <span class="po-cell po-sign-line po-sign-name" contenteditable="false" data-field="authorized_official_name" data-placeholder="Enter Name">{!! $text($field('authorized_official_name')) !!}</span>
                        <span class="po-cell po-sign-label" contenteditable="false" data-field="authorized_official_designation">{!! $text($field('authorized_official_designation', 'Authorized Official')) !!}</span>
                    @endif
                </div>
            </div>

            <div class="po-fund-section">
                <div class="po-fund-left">
                    <p class="po-cell po-fund-label" data-field="fund_available_text">{!! $text($field('fund_available_text', 'Funds Available:')) !!}</p>
                    @if ($isEditable)
                        <div class="po-signature-editor-panel">
                            <span class="po-signature-recipient-label">Recipient account</span>
                            <strong class="po-signature-recipient">Municipal Accounting Office (ACC-001)</strong>
                            <span
                                class="po-cell po-signature-editor-field"
                                contenteditable="false" data-field="accountant_name"
                                data-placeholder="Enter Name"
                            >{!! $text($field('accountant_name')) !!}</span>
                            <span
                                class="po-cell po-signature-editor-field"
                                contenteditable="false" data-field="accountant_designation"
                                data-placeholder="Enter position"
                            >{!! $text($field('accountant_designation')) !!}</span>
                        </div>
                        <div class="po-signature-template-output" aria-hidden="true">
                            <span class="po-sign-line po-sign-name" data-print-field="accountant_name"></span>
                            <span class="po-sign-label" data-print-field="accountant_designation">Municipal Accountant</span>
                        </div>
                    @elseif ($accountantSignature)
                        <x-e-signature.compact-signed-block :signature="$accountantSignature" />
                    @else
                        <span class="po-cell po-sign-line po-sign-name" contenteditable="false" data-field="accountant_name" data-placeholder="Enter Name">{!! $text($field('accountant_name')) !!}</span>
                        <span class="po-cell po-sign-label" contenteditable="false" data-field="accountant_designation">{!! $text($field('accountant_designation', 'Municipal Accountant')) !!}</span>
                    @endif
                </div>
                <div class="po-fund-right">
                    <div class="po-line-field">
                        <span class="po-label">ALOBS No.</span>
                        <span class="po-colon">:</span>
                        <span class="po-cell po-edit-line" data-field="alobs_number" data-placeholder="Enter ALOBS number">{!! $text($field('alobs_number')) !!}</span>
                    </div>
                    <div class="po-line-field">
                        <span class="po-label">Amount</span>
                        <span class="po-colon">:</span>
                        <span class="po-cell po-edit-line po-money" data-field="alobs_amount" data-placeholder="Enter ALOBS amount">{!! $text($money($field('alobs_amount'))) !!}</span>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<div id="purchaseOrderPrintArea" class="po-print-area">
    <section id="purchaseOrderPrintPaper" class="po-a4-page"></section>
</div>

@if ($isEditable)
    <script>
        (function () {
            const editor = document.getElementById('purchaseOrderEditor');
            const form = document.querySelector('.po-editor-form');
            if (!editor) return;

            const columns = ['item_no', 'quantity', 'unit', 'description', 'unit_cost', 'total_cost'];

            function setEditableState() {
                editor.querySelectorAll('.po-cell:not([contenteditable="false"]):not(.po-control-field):not([data-field="po_number"]):not([data-field="po_date"]):not([data-field="pr_numbers"])').forEach((cell) => cell.setAttribute('contenteditable', 'true'));
                reindexRows();
            }

            function cells() {
                return Array.from(editor.querySelectorAll('.po-cell[contenteditable="true"]'));
            }

            function focusCell(cell) {
                if (!cell) return;
                cell.focus();
                const range = document.createRange();
                range.selectNodeContents(cell);
                range.collapse(false);
                const selection = window.getSelection();
                selection.removeAllRanges();
                selection.addRange(range);
            }

            function moveToNextPoCell(cell, offset) {
                const all = cells();
                focusCell(all[all.indexOf(cell) + offset] || cell);
            }

            function moveToCellBelow(cell) {
                const row = cell.closest('.po-item-row');
                const column = cell.dataset.column;
                if (!row || !column) return moveToNextPoCell(cell, 1);
                focusCell(row.nextElementSibling?.querySelector(`[data-column="${column}"]`) || cell);
            }

            function number(value) {
                const parsed = Number(String(value || '').replace(/[^0-9.-]/g, ''));
                return Number.isFinite(parsed) ? parsed : 0;
            }

            function normalizeCellText(value) {
                return String(value ?? '')
                    .replace(/\u00a0/g, ' ')
                    .replace(/\s+/g, ' ')
                    .trim();
            }

            function getCellValue(cell) {
                if (!cell) return '';

                const value = cell.matches('input, textarea, select')
                    ? cell.value
                    : (cell.innerText || cell.textContent || '');

                return String(value ?? '').replace(/\u00a0/g, ' ').trim();
            }

            function isCellBlank(cell) {
                if (!cell) return true;

                if (cell.matches('input, textarea, select')) {
                    return normalizeCellText(cell.value) === '';
                }

                return normalizeCellText(cell.innerText || cell.textContent || '') === '';
            }

            function isPoRowEmpty(row) {
                if (!row) return true;

                const fields = row.querySelectorAll('input, textarea, select, [contenteditable="true"], .po-item-cell');

                if (!fields.length) {
                    return normalizeCellText(row.innerText || row.textContent || '') === '';
                }

                return Array.from(fields).every((field) => isCellBlank(field));
            }

            function removeEmptyRows(rowSelector, minimumRows = 1) {
                const rows = Array.from(editor.querySelectorAll(rowSelector));
                let removed = 0;

                rows.forEach((row) => {
                    const currentRows = editor.querySelectorAll(rowSelector);

                    if (currentRows.length <= minimumRows) return;

                    if (isPoRowEmpty(row)) {
                        row.remove();
                        removed++;
                    }
                });

                return removed;
            }

            function format(value) {
                return value > 0 ? value.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) : '';
            }

            function reindexRows() {
                editor.querySelectorAll('.po-item-row').forEach((row, rowIndex) => {
                    row.dataset.row = rowIndex;
                    row.querySelectorAll('.po-item-cell').forEach((cell) => cell.dataset.row = rowIndex);
                });
            }

            function itemRowHtml(index) {
                return `<tr class="po-item-row" data-row="${index}">
                    <td class="po-cell po-item-cell po-center" contenteditable="true" data-column="item_no" data-row="${index}" data-placeholder="Item no."></td>
                    <td class="po-cell po-item-cell po-center po-number" contenteditable="true" data-column="quantity" data-row="${index}" data-placeholder="Enter quantity"></td>
                    <td class="po-cell po-item-cell po-center" contenteditable="true" data-column="unit" data-row="${index}" data-placeholder="Enter unit"></td>
                    <td class="po-cell po-item-cell po-description-cell" contenteditable="true" data-column="description" data-row="${index}" data-placeholder="Enter item description"></td>
                    <td class="po-cell po-item-cell po-money" contenteditable="true" data-column="unit_cost" data-row="${index}" data-placeholder="Enter unit cost"></td>
                    <td class="po-cell po-item-cell po-money total-cell" contenteditable="true" data-column="total_cost" data-row="${index}" data-placeholder="Enter total cost"></td>
                </tr>`;
            }

            window.addPurchaseOrderRow = function () {
                const rows = editor.querySelectorAll('.po-item-row');
                rows[rows.length - 1]?.insertAdjacentHTML('afterend', itemRowHtml(rows.length));
                reindexRows();
            };

            window.removeEmptyPurchaseOrderRows = function () {
                const removed = removeEmptyRows('.po-item-row', 1);
                reindexRows();

                if (removed === 0) {
                    window.PaperTrailDialog?.notice('No empty Purchase Order rows to remove.', {
                        title: 'No Empty Rows',
                    });
                }
            };

            function recalcRow(row) {
                const qty = number(row.querySelector('[data-column="quantity"]')?.innerText);
                const unitCost = number(row.querySelector('[data-column="unit_cost"]')?.innerText);
                const totalCell = row.querySelector('[data-column="total_cost"]');
                if (totalCell && !totalCell.dataset.manual && (qty > 0 || unitCost > 0)) totalCell.innerText = format(qty * unitCost);
            }

            function recalcGrandTotal() {
                let total = 0;
                editor.querySelectorAll('[data-column="total_cost"]').forEach((cell) => total += number(cell.innerText));
                const grand = editor.querySelector('[data-field="total_amount"]');
                if (grand && !grand.dataset.manual) grand.innerText = format(total);
            }

            function collectItems() {
                return Array.from(editor.querySelectorAll('.po-item-row')).map((row) => {
                    const item = {};
                    columns.forEach((column) => item[column] = getCellValue(row.querySelector(`[data-column="${column}"]`)));
                    return item;
                }).filter((item) => Object.values(item).some((value) => normalizeCellText(value) !== ''));
            }

            window.preparePurchaseOrderPrint = function () {
                const printPaper = document.getElementById('purchaseOrderPrintPaper');
                if (!editor || !printPaper) {
                    console.warn('Purchase Order print source or target missing.');
                    return;
                }
                const clone = editor.cloneNode(true);
                clone.querySelectorAll('[data-print-field]').forEach((output) => {
                    const source = clone.querySelector(`[data-field="${output.dataset.printField}"]`);
                    const value = getCellValue(source);

                    if (value !== '') output.textContent = value;
                });
                clone.querySelectorAll('[contenteditable]').forEach((el) => el.removeAttribute('contenteditable'));
                printPaper.innerHTML = '';
                printPaper.appendChild(clone);
            };

            window.printPurchaseOrderDocument = function () {
                window.preparePurchaseOrderPrint();
                setTimeout(() => window.print(), 100);
            };

            function collectPurchaseOrderData() {
                const clone = editor.cloneNode(true);
                clone.querySelectorAll('[contenteditable]').forEach((el) => el.removeAttribute('contenteditable'));
                document.getElementById('po_document_html').value = clone.outerHTML.trim();
                document.getElementById('po_document_text').value = editor.innerText.trim();
                document.getElementById('po_items_json').value = JSON.stringify(collectItems());

                form.querySelectorAll('[data-hidden-field]').forEach((input) => {
                    const fieldCell = editor.querySelector(`[data-field="${input.dataset.hiddenField}"]`);
                    input.value = getCellValue(fieldCell);
                });
            }

            document.getElementById('removeEmptyPoRowsBtn')?.addEventListener('click', window.removeEmptyPurchaseOrderRows);

            document.addEventListener('keydown', function (event) {
                const cell = event.target.closest('.po-cell');
                if (!cell || !editor.contains(cell)) return;

                if (event.key === 'Tab') {
                    event.preventDefault();
                    moveToNextPoCell(cell, event.shiftKey ? -1 : 1);
                }

                if (event.key === 'Enter') {
                    event.preventDefault();
                    moveToCellBelow(cell);
                }
            });

            document.addEventListener('paste', function (event) {
                const cell = event.target.closest('.po-item-cell');
                if (!cell || !editor.contains(cell)) return;
                const text = event.clipboardData?.getData('text/plain') || '';
                if (!text.includes('\t') && !text.includes('\n')) return;
                event.preventDefault();

                const startRow = Number(cell.dataset.row || 0);
                const startColumn = columns.indexOf(cell.dataset.column);
                text.replace(/\r/g, '').split('\n').filter((line) => line.length).forEach((line, rowOffset) => {
                    while (editor.querySelectorAll('.po-item-row').length <= startRow + rowOffset) window.addPurchaseOrderRow();
                    const row = editor.querySelectorAll('.po-item-row')[startRow + rowOffset];
                    line.split('\t').forEach((value, colOffset) => {
                        const target = row.querySelector(`[data-column="${columns[startColumn + colOffset]}"]`);
                        if (target) target.innerText = value.trim();
                    });
                    recalcRow(row);
                });
                recalcGrandTotal();
            });

            document.addEventListener('input', function (event) {
                const cell = event.target.closest('.po-cell');
                if (!cell || !editor.contains(cell)) return;
                if (cell.dataset.column === 'total_cost' || cell.dataset.field === 'total_amount') cell.dataset.manual = '1';
                if (['quantity', 'unit_cost', 'total_cost'].includes(cell.dataset.column)) {
                    recalcRow(cell.closest('.po-item-row'));
                    recalcGrandTotal();
                }
            });

            form?.addEventListener('submit', collectPurchaseOrderData);
            window.addEventListener('beforeprint', window.preparePurchaseOrderPrint);
            setEditableState();
            window.preparePurchaseOrderPrint();
        })();
    </script>
@else
    <script>
        window.preparePurchaseOrderPrint = function () {
            const editor = document.getElementById('purchaseOrderEditor');
            const printPaper = document.getElementById('purchaseOrderPrintPaper');
            if (!editor || !printPaper) {
                console.warn('Purchase Order print source or target missing.');
                return;
            }
            const clone = editor.cloneNode(true);
            clone.querySelectorAll('[contenteditable]').forEach((el) => el.removeAttribute('contenteditable'));
            printPaper.innerHTML = '';
            printPaper.appendChild(clone);
        };
        window.printPurchaseOrderDocument = function () {
            window.preparePurchaseOrderPrint();
            setTimeout(() => window.print(), 100);
        };
        window.addEventListener('beforeprint', window.preparePurchaseOrderPrint);
        window.addEventListener('DOMContentLoaded', window.preparePurchaseOrderPrint);
        window.preparePurchaseOrderPrint();
    </script>
@endif
