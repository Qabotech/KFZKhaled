<?php

namespace App\Http\Requests\Appointments;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Query for GET /api/appointments/slots (date=YYYY-MM-DD) and
 * GET /api/appointments/days (month=YYYY-MM), both with services[].
 */
class AvailabilityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'services' => ['required', 'array', 'min:1', 'max:20'],
            'services.*' => ['integer', 'distinct', Rule::exists('services', 'id')->where('active', true)],
        ];

        if ($this->routeIs('appointments.days')) {
            $rules['month'] = ['required', 'date_format:Y-m'];
        } else {
            $rules['date'] = ['required', 'date_format:Y-m-d'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'services.required' => 'Bitte wählen Sie mindestens eine Leistung aus.',
            'services.min' => 'Bitte wählen Sie mindestens eine Leistung aus.',
            'services.max' => 'Bitte wählen Sie höchstens :max Leistungen aus.',
            'services.array' => 'Die Auswahl der Leistungen ist ungültig.',
            'services.*.integer' => 'Die Auswahl der Leistungen ist ungültig.',
            'services.*.distinct' => 'Jede Leistung kann nur einmal gewählt werden.',
            'services.*.exists' => 'Eine gewählte Leistung ist nicht mehr verfügbar.',
            'date.required' => 'Bitte wählen Sie ein Datum.',
            'date.date_format' => 'Das Datum muss im Format JJJJ-MM-TT angegeben werden.',
            'month.required' => 'Bitte geben Sie einen Monat an.',
            'month.date_format' => 'Der Monat muss im Format JJJJ-MM angegeben werden.',
        ];
    }

    /** @return list<int> */
    public function serviceIds(): array
    {
        return array_map('intval', $this->validated('services'));
    }
}
