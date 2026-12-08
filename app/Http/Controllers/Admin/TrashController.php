<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Airport;
use App\Models\Booking;
use App\Models\Flight;
use App\Models\HotelBooking;
use Illuminate\Support\Facades\Auth;

/**
 * The trash: bookings, hotel bookings, flights and airports that were soft deleted.
 *
 * - A Super Admin sees ALL trashed records.
 * - Everybody else sees only the records THEY put in the trash, and only in sections where their role has "Delete".
 * - The "Delete" box of a section covers all three: move to the trash, restore, delete for good.
 */
class TrashController extends Controller
{
    /** section => [model, title, relations to load] */
    private const TYPES = [
        'bookings' => [Booking::class, 'Bookings', ['user', 'flight.fromAirport', 'flight.toAirport', 'deleter']],
        'hotel_bookings' => [HotelBooking::class, 'Hotel bookings', ['user', 'hotel', 'room', 'deleter']],
        'flights' => [Flight::class, 'Flights', ['fromAirport', 'toAirport', 'deleter']],
        'airports' => [Airport::class, 'Airports', ['city', 'deleter']],
    ];

    /**
     * GET /admin/trash
     */
    public function index()
    {
        $admin = Auth::guard('admin')->user();

        $sections = [];
        foreach (self::TYPES as $section => [$model, $title, $with]) {
            if (! $admin->hasPermission($section, 'delete')) {
                continue;
            }

            $sections[$section] = [
                'title' => $title,
                'items' => $model::onlyTrashed()->trashVisibleTo($admin)->with($with)->latest('deleted_at')->limit(200)->get(),
            ];
        }

        abort_if($sections === [], 403, 'Your role cannot use the trash.');

        return view('admin.trash.index', ['sections' => $sections, 'seeAll' => $admin->isSuper()]);
    }

    /**
     * POST /admin/trash/{type}/{id}/restore
     */
    public function restore(string $type, int $id)
    {
        $record = $this->find($type, $id);

        // A child cannot come back while its parent is still in the trash.
        if ($record instanceof Booking && $record->flight->trashed()) {
            return back()->with('error', 'Restore the flight of this booking first.');
        }

        if ($record instanceof Flight && ($record->fromAirport->trashed() || $record->toAirport->trashed())) {
            return back()->with('error', 'Restore the airports of this flight first.');
        }

        $record->deleted_by = null;
        $record->save();
        $record->restore();

        return back()->with('success', 'Restored.');
    }

    /**
     * DELETE /admin/trash/{type}/{id}
     * Deletes for good. Not possible while other records still point to it.
     */
    public function forceDelete(string $type, int $id)
    {
        $record = $this->find($type, $id);

        if ($record instanceof Flight && $record->hasAnyBookings()) {
            return back()->with('error', 'This flight has bookings (even in the trash), so it cannot be deleted for good.');
        }

        if ($record instanceof Airport && $record->hasAnyFlights()) {
            return back()->with('error', 'This airport has flights (even in the trash), so it cannot be deleted for good.');
        }

        $record->forceDelete(); // a flight booking takes its passengers with it (cascade)

        return back()->with('success', 'Deleted for good.');
    }

    /**
     * Find a TRASHED record of this type that this admin may touch (the role has "Delete" and, for a
     * non-super, the admin trashed it). Anything else answers 403 or 404.
     */
    private function find(string $type, int $id)
    {
        abort_unless(isset(self::TYPES[$type]), 404);

        $admin = Auth::guard('admin')->user();
        abort_unless($admin->hasPermission($type, 'delete'), 403, 'Your role does not allow this.');

        [$model] = self::TYPES[$type];

        return $model::onlyTrashed()->trashVisibleTo($admin)->findOrFail($id);
    }
}
