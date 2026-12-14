<?php

namespace App\Http\Requests;

use App\Http\Requests\Appointments\StoreAppointmentRequest;
use Illuminate\Foundation\Http\FormRequest;

/**
 * POST /api/contact (Kontakt page form). Client-side mirror:
 * resources/js/contact/validation.ts.
 */
class ContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $trimmed = [];

        foreach (['name', 'email', 'phone', 'message'] as $field) {
            if (is_string($this->input($field))) {
                $value = trim($this->input($field));
                $trimmed[$field] = $value === '' ? null : $value;
            }
        }

        $this->merge($trimmed);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email:rfc', 'max:190'],
            'phone' => ['nullable', 'string', 'regex:'.StoreAppointmentRequest::PHONE_PATTERN],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
            'privacy' => ['accepted'],
            // Honeypot: real users never see or fill this field.
            'website' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Bitte geben Sie Ihren Namen ein.',
            'email.required' => 'Bitte geben Sie Ihre E-Mail-Adresse ein.',
            'email.email' => 'Bitte geben Sie eine gültige E-Mail-Adresse ein.',
            'phone.regex' => 'Bitte geben Sie eine gültige Telefonnummer ein.',
            'message.required' => 'Bitte schreiben Sie uns eine Nachricht.',
            'message.min' => 'Ihre Nachricht ist etwas kurz – bitte mindestens :min Zeichen.',
            'privacy.accepted' => 'Bitte stimmen Sie der Datenschutzerklärung zu.',
            '*.max' => ':Attribute darf höchstens :max Zeichen lang sein.',
            '*.string' => ':Attribute ist ungültig.',
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'Name',
            'email' => 'E-Mail-Adresse',
            'phone' => 'Telefonnummer',
            'message' => 'Nachricht',
            'website' => 'Website',
        ];
    }

    /** True if the honeypot was filled (bot). */
    public function isSpam(): bool
    {
        return filled($this->input('website'));
    }
}
