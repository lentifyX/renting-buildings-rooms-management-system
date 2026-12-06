<?php

namespace App\Services;

use App\Models\Building;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\Status;
use Illuminate\Support\Carbon;

class AdminDashboardMetricsService
{
    /**
     * Build dashboard metrics used by both admin web view and API.
     */
    public function getMetrics(): array
    {
        $today = Carbon::today()->toDateString();

        $activeBuildings = Building::query()->where('is_active', true)->count();
        $totalRooms = Room::query()->count();
        $availableRooms = Room::query()->where('is_available', true)->count();

        $nonCancelled = Reservation::query()->whereHas('status', function ($query) {
            $query->where('status', '!=', Status::CANCELLED);
        });

        $activeReservations = (clone $nonCancelled)->count();
        $pendingReservations = Reservation::query()->whereHas('status', function ($query) {
            $query->where('status', Status::PENDING);
        })->count();

        $occupiedRoomsToday = Reservation::query()
            ->whereHas('status', function ($query) {
                $query->where('status', '!=', Status::CANCELLED);
            })
            ->whereDate('check_in_date', '<=', $today)
            ->whereDate('check_out_date', '>', $today)
            ->distinct()
            ->count('room_id');

        $occupancyPercent = $totalRooms > 0
            ? (int) round(($occupiedRoomsToday / $totalRooms) * 100)
            : 0;

        $grossRevenue = (float) ((clone $nonCancelled)->sum('price'));

        $statusCounts = Reservation::query()
            ->selectRaw('status_id, COUNT(*) as aggregate')
            ->groupBy('status_id')
            ->pluck('aggregate', 'status_id');

        $statusOrder = [
            Status::PENDING,
            Status::CONFIRMED,
            Status::CHECKED_IN,
            Status::COMPLETED,
            Status::CANCELLED,
        ];

        $statuses = Status::query()->get()->keyBy('status');
        $statusDistribution = [];
        foreach ($statusOrder as $statusName) {
            $status = $statuses->get($statusName);
            $statusDistribution[] = [
                'status' => $statusName,
                'color' => $status?->color ?? 'coral',
                'count' => (int) ($status ? ($statusCounts[$status->id] ?? 0) : 0),
            ];
        }

        $upcomingReservations = Reservation::query()
            ->with(['room.building', 'status', 'user'])
            ->whereHas('status', function ($query) {
                $query->whereIn('status', [Status::PENDING, Status::CONFIRMED, Status::CHECKED_IN]);
            })
            ->whereDate('check_out_date', '>=', $today)
            ->orderByRaw("CASE WHEN check_in_date <= ? THEN 0 ELSE 1 END", [$today])
            ->orderBy('check_in_date')
            ->orderBy('created_at', 'desc')
            ->limit(8)
            ->get()
            ->map(function (Reservation $reservation) {
                return [
                    'id' => $reservation->id,
                    'booking_code' => $reservation->booking_code,
                    'guest_name' => $reservation->guest_name,
                    'guest_email' => $reservation->guest_email,
                    'guests_count' => (int) $reservation->guests_count,
                    'check_in_date' => optional($reservation->check_in_date)->toDateString(),
                    'check_out_date' => optional($reservation->check_out_date)->toDateString(),
                    'nights' => (int) $reservation->nights,
                    'price' => (float) $reservation->price,
                    'status' => [
                        'id' => $reservation->status?->id,
                        'status' => $reservation->status?->status,
                        'color' => $reservation->status?->color,
                    ],
                    'room' => [
                        'id' => $reservation->room?->id,
                        'number' => $reservation->room?->number,
                        'name' => $reservation->room?->name,
                    ],
                    'building' => [
                        'id' => $reservation->room?->building?->id,
                        'name' => $reservation->room?->building?->name,
                    ],
                ];
            })
            ->values()
            ->all();

        return [
            'kpis' => [
                'active_buildings' => (int) $activeBuildings,
                'total_rooms' => (int) $totalRooms,
                'available_rooms' => (int) $availableRooms,
                'active_reservations' => (int) $activeReservations,
                'pending_reservations' => (int) $pendingReservations,
                'occupancy_percent' => (int) $occupancyPercent,
                'gross_revenue' => round($grossRevenue, 2),
            ],
            'status_distribution' => $statusDistribution,
            'upcoming_reservations' => $upcomingReservations,
        ];
    }
}
