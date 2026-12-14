<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Mail\AppointmentThankYouMail;
use App\Models\Appointment;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class AppointmentController extends Controller
{
    /** Allowed admin transitions: from => [to, …]. */
    private const TRANSITIONS = [
        'pending' => ['confirmed', 'cancelled'],
        'confirmed' => ['completed', 'cancelled'],
        'cancelled' => [],
        'completed' => [],
    ];

    public function index(Request $request): View
    {
        $tz = config('shop.timezone');
        $filters = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'status' => ['nullable', Rule::in(['open', 'all', ...array_column(AppointmentStatus::cases(), 'value')])],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $from = $filters['from'] ?? CarbonImmutable::now($tz)->toDateString();
        $status = $filters['status'] ?? 'open';

        $query = Appointment::query()
            ->with('services')
            ->where('starts_at', '>=', CarbonImmutable::parse($from, $tz)->startOfDay()->utc())
            ->orderBy('starts_at');

        if (! empty($filters['to'])) {
            $query->where('starts_at', '<', CarbonImmutable::parse($filters['to'], $tz)->addDay()->startOfDay()->utc());
        }

        match ($status) {
            'all' => null,
            'open' => $query->blocking(),
            default => $query->where('status', $status),
        };

        if (! empty($filters['q'])) {
            $term = '%'.str_replace(['%', '_'], ['\%', '\_'], $filters['q']).'%';
            $id = preg_match('/^KH-\d{4}-0*(\d+)$/i', trim($filters['q']), $m) ? (int) $m[1] : null;
            $query->where(fn ($q) => $q
                ->where('vehicle_plate', 'like', $term)
                ->orWhere('customer_name', 'like', $term)
                ->orWhere('email', 'like', $term)
                ->orWhere('phone', 'like', $term)
                ->when($id, fn ($q) => $q->orWhere('id', $id)));
        }

        return view('admin.appointments.index', [
            'appointments' => $query->paginate(50)->withQueryString(),
            'filters' => ['from' => $from, 'to' => $filters['to'] ?? '', 'status' => $status, 'q' => $filters['q'] ?? ''],
            'statuses' => AppointmentStatus::cases(),
            'transitions' => self::TRANSITIONS,
        ]);
    }

    /** The customer's uploaded Fahrzeugschein (private disk, admins only). */
    public function vehicleRegistration(Appointment $appointment): StreamedResponse
    {
        abort_unless($appointment->hasVehicleRegistration(), 404);

        return Storage::disk(Appointment::REGISTRATION_DISK)->download(
            $appointment->vehicle_registration_path,
            $appointment->vehicleRegistrationFilename(),
            ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff'],
        );
    }

    /**
     * The Fahrzeugschein inline, for the viewer dialog in /admin/termine.
     * Only image/PDF types from an allowlist are served inline (Content-Type
     * from the extension, which the upload validated against the content).
     */
    public function showVehicleRegistration(Appointment $appointment): StreamedResponse
    {
        abort_unless($appointment->hasVehicleRegistration(), 404);

        $type = Appointment::REGISTRATION_INLINE_TYPES[$appointment->vehicleRegistrationExtension()] ?? null;
        abort_if($type === null, 415);

        $headers = [
            'Content-Type' => $type,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ];

        // Images never need scripts; Chrome's PDF viewer does not work in a sandbox.
        if ($type !== 'application/pdf') {
            $headers['Content-Security-Policy'] = "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox";
        }

        return Storage::disk(Appointment::REGISTRATION_DISK)->response(
            $appointment->vehicle_registration_path,
            $appointment->vehicleRegistrationFilename(),
            $headers,
            'inline',
        );
    }

    public function updateStatus(Request $request, Appointment $appointment): RedirectResponse
    {
        $allowed = self::TRANSITIONS[$appointment->status->value];

        $data = $request->validate([
            'status' => ['required', Rule::in($allowed)],
            // "Erledigt" form: thank-you mail to the customer, optionally with review request.
            'thank_you' => ['sometimes', 'boolean'],
            'review' => ['sometimes', 'boolean'],
        ], [
            'status.in' => 'Dieser Statuswechsel ist nicht möglich.',
            'status.required' => 'Dieser Statuswechsel ist nicht möglich.',
        ]);

        $status = AppointmentStatus::from($data['status']);
        $appointment->update([
            'status' => $status,
            'cancelled_at' => $status === AppointmentStatus::Cancelled ? CarbonImmutable::now() : $appointment->cancelled_at,
        ]);

        $message = "Termin {$appointment->reference}: {$status->label()}.";

        if ($status === AppointmentStatus::Completed && $request->boolean('thank_you')) {
            $message .= ' '.$this->sendThankYou($appointment, $request->boolean('review'));
        }

        return back()->with('status', $message);
    }

    /**
     * Thank-you mail after "Erledigt". Sent only from this admin action (the
     * nightly appointments:complete-past job sends nothing) and only once, as
     * "completed" is a final status. A mail failure never blocks the status.
     */
    private function sendThankYou(Appointment $appointment, bool $askForReview): string
    {
        try {
            Mail::to($appointment->email, $appointment->customer_name)
                ->send(new AppointmentThankYouMail($appointment->loadMissing('services'), $askForReview));
        } catch (\Throwable $e) {
            report($e);

            return 'Die Dankes-Mail konnte nicht gesendet werden.';
        }

        return $askForReview
            ? "Dankes-Mail mit Bewertungsbitte an {$appointment->email} gesendet."
            : "Dankes-Mail an {$appointment->email} gesendet.";
    }
}
