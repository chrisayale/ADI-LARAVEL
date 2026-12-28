<?php

namespace App\Http\Requests;

use App\Models\LoanApplication;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class StoreLoanApplicationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // user_id is required for admin (creating for member), but not for member (uses auth()->id())
        $rules = [
            'amount_applied' => 'required|numeric|min:10000|max:10000000',
            'purpose' => 'required|string|max:1000',
            'repayment_frequency' => 'nullable|in:daily,weekly,monthly',
            // Same limits as the approval
            'duration_value' => 'nullable|integer|min:1|max:' . ($this->input('repayment_frequency') === 'monthly' ? 60 : 365),
            'amortization_method' => 'nullable|in:french,flat_rate,constant_capital,pato_ndogo',
            // Pato Ndogo: 10% per month, so more than 100% after 10 months
            'interest_rate' => 'nullable|numeric|min:0|max:' . ($this->input('amortization_method') === 'pato_ndogo' ? 999 : 100),
            'has_collateral' => 'nullable|boolean',
            'collateral_type' => 'required_if:has_collateral,1,true|nullable|string|max:255',
            'collateral_description' => 'required_if:has_collateral,1,true|nullable|string',
            'collateral_value' => 'required_if:has_collateral,1,true|nullable|numeric|min:0',
            'guarantors' => 'required|array|min:1|max:3',
            'guarantors.*.name' => 'required|string|max:255',
            'guarantors.*.phone' => 'required|string|max:20',
            'guarantors.*.email' => 'nullable|email|max:255',
            'guarantors.*.id_number' => 'required|string|max:50',
            'guarantors.*.occupation' => 'nullable|string|max:100',
            'guarantors.*.address' => 'nullable|string',
            'guarantors.*.relationship' => 'nullable|string|max:100',
            'documents' => 'nullable|array|max:10',
            'documents.*' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:15360',
            'apply_late_penalty' => 'boolean',
            'late_penalty_amount' => 'nullable|numeric|min:0',
            'adjusted_daily_amount' => 'nullable|numeric|min:1',
            'theoretical_daily_amount' => 'nullable|numeric|min:0',
            'total_surplus_amount' => 'nullable|numeric|min:0',
            'surplus_type' => 'nullable|in:surplus,shortfall,none',
        ];

        // Add user_id rule only for admin routes
        if ($this->routeIs('admin.loans.store')) {
            $rules['user_id'] = ['required', User::inCurrentSaccoRule(), function ($attribute, $value, $fail) {
                if (!User::inCurrentSacco()->role('member')->where('status', 'active')->whereKey($value)->exists()) {
                    $fail(__('lf_member_invalid'));
                }
            }];
        }

        return $rules;
    }

    /**
     * Terms of a request, computed here and never taken from the page.
     */
    public function terms(): array
    {
        $terms = [
            'apply_late_penalty' => $this->boolean('apply_late_penalty', true),
            'late_penalty_amount' => $this->late_penalty_amount ?? 2000,
            'adjusted_daily_amount' => null, 'theoretical_daily_amount' => null,
            'total_surplus_amount' => 0, 'surplus_type' => 'none',
        ];
        [$method, $frequency, $duration] = [$this->amortization_method, $this->repayment_frequency, (int) $this->duration_value];

        // 10% per month of 30 days
        if ($frequency && $duration && ($method === 'pato_ndogo' || ($method === 'flat_rate' && $frequency === 'daily'))) {
            $terms['interest_rate'] = round(LoanApplication::patoNdogoRate($frequency, $duration) * 100, 2);
        }
        if ($method !== 'pato_ndogo' || !$frequency || !$duration) {
            return $terms;
        }

        $chosen = $this->adjusted_daily_amount;
        $patoNdogo = LoanApplication::patoNdogoTerms((float) $this->amount_applied, $frequency, $duration, $chosen === null ? null : (float) $chosen);
        $exact = $patoNdogo['theoretical_daily_amount'];
        // One cent of tolerance: the page displays a rounded amount
        if ($patoNdogo['adjusted_daily_amount'] < $exact - 0.01) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'adjusted_daily_amount' => __('lf_adjusted_low', ['amount' => number_format($exact, 2, ',', ' ')]),
            ]);
        }

        return array_merge($terms, $patoNdogo);
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'user_id.required' => 'Veuillez sélectionner un membre.',
            'user_id.exists' => 'Le membre sélectionné n\'existe pas.',
            'amount_applied.required' => 'Le montant demandé est obligatoire.',
            'amount_applied.numeric' => 'Le montant demandé doit être un nombre.',
            'amount_applied.min' => 'Le montant minimum est de 10 000 CDF.',
            'amount_applied.max' => 'Le montant maximum est de 10 000 000 CDF.',
            'purpose.required' => 'L\'objet du prêt est obligatoire.',
            'purpose.max' => 'L\'objet du prêt ne doit pas dépasser 1000 caractères.',
            'collateral_type.required_if' => 'Le type de garantie est requis lorsque la case "A une Garantie" est cochée.',
            'collateral_description.required_if' => 'La description de la garantie est requise lorsque la case "A une Garantie" est cochée.',
            'collateral_value.required_if' => 'La valeur estimée de la garantie est requise lorsque la case "A une Garantie" est cochée.',
            'guarantors.required' => 'Au moins un garant est requis.',
            'guarantors.min' => 'Au moins un garant est requis.',
            'guarantors.max' => 'Maximum 3 garants autorisés.',
            'guarantors.*.name.required' => 'Le nom du garant est obligatoire.',
            'guarantors.*.phone.required' => 'Le numéro de téléphone du garant est obligatoire.',
            'guarantors.*.id_number.required' => 'Le numéro d\'identité du garant est obligatoire.',
            'documents.*.mimes' => 'Le fichier doit être au format PDF, JPG, JPEG ou PNG.',
            'documents.*.max' => 'La taille du fichier ne doit pas dépasser 15 MB.',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Ensure application_number is never passed from request
        $this->request->remove('application_number');
    }
}