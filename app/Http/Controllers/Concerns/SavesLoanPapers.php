<?php

namespace App\Http\Controllers\Concerns;

use App\Http\Requests\StoreLoanApplicationRequest;
use App\Models\LoanApplication;
use App\Models\LoanDocument;

/** The guarantors and files sent with a loan request, by the office or by the member. */
trait SavesLoanPapers
{
    /** @param string[] $stored the files written, to delete them if the request fails */
    private function savePapers(LoanApplication $loan, StoreLoanApplicationRequest $request, array &$stored): void
    {
        $guarantorIds = [];
        foreach ($request->guarantors as $index => $guarantor) {
            $guarantorIds['guarantor_' . $index] = $loan->guarantors()->create([
                'sacco_id' => $loan->sacco_id,
                'name' => $guarantor['name'],
                'phone' => $guarantor['phone'],
                'email' => $guarantor['email'] ?? null,
                'id_number' => $guarantor['id_number'],
                'occupation' => $guarantor['occupation'] ?? null,
                'address' => $guarantor['address'] ?? null,
                'relationship' => $guarantor['relationship'] ?? null,
                'status' => 'pending',
            ])->id;
        }

        foreach ($request->file('documents') ?? [] as $index => $document) {
            $name = $document->getClientOriginalName();
            $type = strtolower($document->getClientOriginalExtension());
            $stored[] = $path = $document->storeAs('loan-documents/' . $loan->id, time() . '_' . $index . '_' . uniqid() . '.' . $type, 'public');

            LoanDocument::create([
                'loan_application_id' => $loan->id,
                'sacco_id' => $loan->sacco_id,
                'uploaded_by' => auth()->id(),
                'document_name' => $name,
                'original_name' => $name,
                'file_path' => $path,
                'file_type' => $type,
                'file_size' => $document->getSize(),
                'mime_type' => $document->getMimeType(),
                'category' => $request->document_categories[$index] ?? $this->determineDocumentCategory($name, $index),
                'guarantor_id' => $guarantorIds[$request->document_guarantor[$index] ?? ''] ?? null,
                'description' => $request->document_descriptions[$index] ?? null,
                'verification_status' => 'pending',
            ]);
        }
    }

    /**
     * Helper method to determine document category based on filename
     */
    private function determineDocumentCategory($filename, $index)
    {
        $filename = strtolower($filename);

        if (strpos($filename, 'guarantor') !== false || strpos($filename, 'id') !== false) {
            return 'guarantor_id';
        }
        if (strpos($filename, 'collateral') !== false) {
            if (strpos($filename, 'photo') !== false || in_array(pathinfo($filename, PATHINFO_EXTENSION), ['jpg', 'jpeg', 'png'])) {
                return 'collateral_photo';
            }
            return 'collateral_document';
        }
        if (strpos($filename, 'income') !== false || strpos($filename, 'salary') !== false || strpos($filename, 'payslip') !== false) {
            return 'proof_of_income';
        }
        if (strpos($filename, 'bank') !== false || strpos($filename, 'statement') !== false) {
            return 'bank_statement';
        }
        if (strpos($filename, 'application') !== false || strpos($filename, 'form') !== false) {
            return 'application_form';
        }

        return 'other';
    }
}
