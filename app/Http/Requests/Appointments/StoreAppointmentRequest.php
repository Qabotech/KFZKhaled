<?php

namespace App\Http\Requests\Appointments;

use App\Rules\GermanLicensePlate;
use App\Rules\Turnstile;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * POST /api/appointments. Client-side mirror: resources/js/booking/validation.ts.
 */
class StoreAppointmentRequest extends FormRequest
{
    public const MAX_MILEAGE = 2_000_000;

    public const MILEAGE_MESSAGE = 'Bitte geben Sie den Kilometerstand als ganze Zahl ein (z. B. 123456).';

    public const PHONE_PATTERN = '/^[+0-9 ()\/-]{6,40}$/';

    /** Fahrzeugschein upload: allowed extensions and max size in KB (mirror in validation.ts). */
    public const REGISTRATION_MIMES = ['jpg', 'jpeg', 'png', 'webp', 'heic', 'heif', 'pdf'];

    public const REGISTRATION_MAX_KB = 10240;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $trimmed = [];

        foreach (['customer_name', 'email', 'phone', 'vehicle_make', 'vehicle_model', 'notes'] as $field) {
            if (is_string($this->input($field))) {
                $value = trim($this->input($field));
                $trimmed[$field] = $value === '' ? null : $value;
            }
        }

        if (is_string($this->input('vehicle_mileage'))) {
            $trimmed['vehicle_mileage'] = self::normalizeMileage($this->input('vehicle_mileage'));
        }

        if (is_string($this->input('vehicle_plate'))) {
            $trimmed['vehicle_plate'] = GermanLicensePlate::normalize($this->input('vehicle_plate'));
        }

        $this->merge($trimmed);
    }

    public function rules(): array
    {
        return [
            'services' => ['required', 'array', 'min:1', 'max:20'],
            'services.*' => ['integer', 'distinct', Rule::exists('services', 'id')->where('active', true)],
            'vehicle_plate' => ['required', 'string', 'max:15', new GermanLicensePlate],
            'vehicle_make' => ['required', 'string', 'max:60'],
            'vehicle_model' => ['nullable', 'string', 'max:60'],
            'vehicle_mileage' => ['nullable', 'integer', 'min:0', 'max:'.self::MAX_MILEAGE],
            'starts_at' => ['required', 'date_format:Y-m-d\TH:i'],
            'customer_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email:rfc', 'max:190'],
            'phone' => ['required', 'string', 'regex:'.self::PHONE_PATTERN],
            'notes' => ['nullable', 'string', 'max:1000'],
            // Photo/scan of the Fahrzeugschein (multipart); required unless
            // shop.booking.registration_required is off.
            'vehicle_registration' => [config('shop.booking.registration_required') ? 'required' : 'nullable', 'file', 'mimes:'.implode(',', self::REGISTRATION_MIMES), 'max:'.self::REGISTRATION_MAX_KB],
            'privacy' => ['accepted'],
            // Honeypot: real users never see or fill this field.
            'website' => ['nullable', 'string', 'max:255'],
            // Optional Cloudflare Turnstile (config/shop.php → turnstile.enabled).
            'turnstile_token' => config('shop.turnstile.enabled')
                ? ['bail', 'required', 'string', new Turnstile($this->ip())]
                : ['nullable'],
        ];
    }

    public function messages(): array
    {
        return [
            'vehicle_mileage.integer' => self::MILEAGE_MESSAGE,
            'vehicle_mileage.min' => self::MILEAGE_MESSAGE,
            'vehicle_mileage.max' => 'Der Kilometerstand darf höchstens 2.000.000 km betragen.',
            'services.required' => 'Bitte wählen Sie mindestens eine Leistung aus.',
            'services.min' => 'Bitte wählen Sie mindestens eine Leistung aus.',
            'services.max' => 'Bitte wählen Sie höchstens :max Leistungen aus.',
            'services.array' => 'Die Auswahl der Leistungen ist ungültig.',
            'services.*.integer' => 'Die Auswahl der Leistungen ist ungültig.',
            'services.*.distinct' => 'Jede Leistung kann nur einmal gewählt werden.',
            'services.*.exists' => 'Eine gewählte Leistung ist nicht mehr verfügbar.',
            'vehicle_plate.required' => 'Bitte geben Sie Ihr Kennzeichen ein.',
            'vehicle_make.required' => 'Bitte geben Sie die Fahrzeugmarke ein.',
            'starts_at.required' => 'Bitte wählen Sie einen Termin.',
            'starts_at.date_format' => 'Der gewählte Termin ist ungültig.',
            'customer_name.required' => 'Bitte geben Sie Ihren Namen ein.',
            'email.required' => 'Bitte geben Sie Ihre E-Mail-Adresse ein.',
            'email.email' => 'Bitte geben Sie eine gültige E-Mail-Adresse ein.',
            'phone.required' => 'Bitte geben Sie Ihre Telefonnummer ein.',
            'phone.regex' => 'Bitte geben Sie eine gültige Telefonnummer ein.',
            'vehicle_registration.required' => 'Bitte laden Sie Ihren Fahrzeugschein hoch.',
            'vehicle_registration.file' => 'Der Fahrzeugschein konnte nicht hochgeladen werden. Bitte versuchen Sie es erneut.',
            'vehicle_registration.uploaded' => 'Der Fahrzeugschein konnte nicht hochgeladen werden (höchstens 10 MB).',
            'vehicle_registration.mimes' => 'Bitte laden Sie den Fahrzeugschein als Foto (JPG, PNG, HEIC) oder PDF hoch.',
            'vehicle_registration.max' => 'Der Fahrzeugschein darf höchstens 10 MB groß sein.',
            'privacy.accepted' => 'Bitte stimmen Sie der Datenschutzerklärung zu.',
            'turnstile_token.required' => 'Bitte bestätigen Sie die Sicherheitsprüfung.',
            '*.max' => ':Attribute darf höchstens :max Zeichen lang sein.',
            '*.string' => ':Attribute ist ungültig.',
        ];
    }

    public function attributes(): array
    {
        return [
            'vehicle_plate' => 'Kennzeichen',
            'vehicle_make' => 'Marke',
            'vehicle_model' => 'Modell',
            'vehicle_mileage' => 'Kilometerstand',
            'customer_name' => 'Name',
            'email' => 'E-Mail-Adresse',
            'phone' => 'Telefonnummer',
            'notes' => 'Anmerkungen',
            'website' => 'Website',
        ];
    }

    /**
     * "123.456 km", "123 456" → "123456" (thousands separators, spaces and a
     * trailing "km" removed). Empty → null. Anything else is left for the
     * integer rule. Client-side mirror: normalizeMileage() in validation.ts.
     */
    public static function normalizeMileage(string $value): ?string
    {
        $value = preg_replace('/\s*km\.?$/iu', '', trim($value));
        $value = preg_replace('/[\s.\x{00A0}\x{202F}]/u', '', $value);

        return $value === '' ? null : $value;
    }

    /** True if the honeypot was filled (bot). */
    public function isSpam(): bool
    {
        return filled($this->input('website'));
    }

    /** @return list<int> */
    public function serviceIds(): array
    {
        return array_map('intval', $this->validated('services'));
    }

    /** Requested start as wall-clock time in the shop timezone. */
    public function localStart(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m-d\TH:i', $this->validated('starts_at'), config('shop.timezone'));
    }
}
