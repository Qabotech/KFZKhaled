<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Service;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Admin "Statistik": key figures for customer accounts and appointments.
 *
 * Done and cancelled appointments are pruned after
 * shop.booking.retention_months (DSGVO), so all appointment figures cover
 * that window. Aggregation happens in PHP on a few columns, which keeps it
 * database-agnostic (MySQL live, SQLite in tests); the data set is small.
 */
final class StatisticsController extends Controller
{
    private const MONTHS = 12;

    private const TOP_SERVICES = 8;

    public function __invoke(): View
    {
        $tz = config('shop.timezone');
        $now = CarbonImmutable::now($tz);

        $appointments = Appointment::query()->get(['email', 'status', 'starts_at']);

        $byStatus = collect(AppointmentStatus::cases())
            ->mapWithKeys(fn (AppointmentStatus $s) => [$s->value => $appointments->where('status', $s)->count()]);

        $total = $appointments->count();

        // Returning customers: same e-mail with at least two appointments that took place or are planned.
        $perCustomer = $appointments
            ->where('status', '!=', AppointmentStatus::Cancelled)
            ->countBy(fn (Appointment $a) => mb_strtolower($a->email));

        return view('admin.statistics.index', [
            'customers' => [
                'total' => Customer::query()->count(),
                'verified' => Customer::query()->whereNotNull('email_verified_at')->count(),
                'new30' => Customer::query()->where('created_at', '>=', $now->subDays(30)->utc())->count(),
            ],
            'appointments' => [
                'total' => $total,
                'byStatus' => $byStatus,
                'upcoming' => Appointment::query()->blocking()->where('starts_at', '>=', $now->utc())->count(),
                'doneThisMonth' => $appointments
                    ->where('status', AppointmentStatus::Completed)
                    ->filter(fn (Appointment $a) => $a->starts_at->setTimezone($tz)->isSameMonth($now))
                    ->count(),
                'cancelRate' => $total > 0 ? round($byStatus['cancelled'] / $total * 100) : null,
                'distinctCustomers' => $perCustomer->count(),
                'returning' => $perCustomer->filter(fn (int $n) => $n >= 2)->count(),
            ],
            'months' => $this->months($appointments, $now, $tz),
            'services' => Service::query()
                ->withCount(['appointments as bookings' => fn ($q) => $q->whereIn('status', [
                    AppointmentStatus::Confirmed, AppointmentStatus::Completed,
                ])])
                ->orderByDesc('bookings')
                ->orderBy('name')
                ->limit(self::TOP_SERVICES)
                ->get()
                ->filter(fn (Service $s) => $s->bookings > 0)
                ->values(),
            'retentionMonths' => (int) config('shop.booking.retention_months'),
        ]);
    }

    /**
     * Last MONTHS calendar months (by appointment date, shop timezone), newest first.
     *
     * @param  Collection<int, Appointment>  $appointments
     * @return list<array{label: string, booked: int, completed: int, cancelled: int}>
     */
    private function months($appointments, CarbonImmutable $now, string $tz): array
    {
        $grouped = $appointments->groupBy(fn (Appointment $a) => $a->starts_at->setTimezone($tz)->format('Y-m'));

        $rows = [];
        for ($i = 0; $i < self::MONTHS; $i++) {
            $month = $now->startOfMonth()->subMonths($i);
            $items = $grouped->get($month->format('Y-m'), collect());
            $rows[] = [
                'label' => $month->locale('de')->isoFormat('MMMM YYYY'),
                'booked' => $items->count(),
                'completed' => $items->where('status', AppointmentStatus::Completed)->count(),
                'cancelled' => $items->where('status', AppointmentStatus::Cancelled)->count(),
            ];
        }

        return $rows;
    }
}
