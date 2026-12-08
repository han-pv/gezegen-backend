<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Hotel;
use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * The room types of one hotel: /admin/hotels/{hotel}/rooms
 */
class RoomController extends Controller
{
    /**
     * GET /admin/hotels/{hotel}/rooms
     */
    public function index(Hotel $hotel)
    {
        return view('admin.rooms.index', [
            'hotel' => $hotel,
            'rooms' => $hotel->rooms()->withCount(['bookings as active_bookings_count' => fn ($b) => $b->holding()->where('check_out', '>=', now()->toDateString())])
                ->orderBy('price_per_night')->orderBy('id')->get(),
        ]);
    }

    /**
     * GET /admin/hotels/{hotel}/rooms/create
     */
    public function create(Hotel $hotel)
    {
        return view('admin.rooms.form', ['hotel' => $hotel, 'room' => new Room()]);
    }

    /**
     * POST /admin/hotels/{hotel}/rooms
     */
    public function store(Request $request, Hotel $hotel)
    {
        $request->validate($this->rules());

        $room = new Room();
        $room->hotel_id = $hotel->id;
        $this->fill($room, $request);
        $room->save();

        $this->saveImage($request, $room);

        return redirect()->route('admin.rooms.index', $hotel)->with('success', 'Room added.');
    }

    /**
     * GET /admin/hotels/{hotel}/rooms/{room}/edit
     */
    public function edit(Hotel $hotel, Room $room)
    {
        return view('admin.rooms.form', ['hotel' => $hotel, 'room' => $room]);
    }

    /**
     * PUT /admin/hotels/{hotel}/rooms/{room}
     * A new price is used only for NEW bookings: old bookings keep the price they were made with.
     */
    public function update(Request $request, Hotel $hotel, Room $room)
    {
        $request->validate($this->rules());

        $this->fill($room, $request);
        $room->save();

        $this->saveImage($request, $room);

        return redirect()->route('admin.rooms.index', $hotel)->with('success', 'Room updated.');
    }

    /**
     * DELETE /admin/hotels/{hotel}/rooms/{room}
     * Only a room that was never booked. Otherwise hide it (untick "Active").
     */
    public function destroy(Hotel $hotel, Room $room)
    {
        if ($room->hasAnyBookings()) {
            return redirect()->route('admin.rooms.index', $hotel)
                ->with('error', 'This room has bookings, so it cannot be deleted. Untick "Active" to hide it instead.');
        }

        $room->deleteWithFile();

        return redirect()->route('admin.rooms.index', $hotel)->with('success', 'Room deleted.');
    }

    private function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:2000',
            'max_guests' => 'required|integer|between:1,20',
            'beds' => 'nullable|string|max:100',
            'size_m2' => 'nullable|integer|between:1,2000',
            'price_per_night' => 'required|numeric|min:1|max:99999999',
            'quantity' => 'required|integer|between:1,1000',
            'is_active' => 'boolean',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
        ];
    }

    private function fill(Room $room, Request $request): void
    {
        $room->name = $request->input('name');
        $room->description = $request->input('description');
        $room->max_guests = $request->integer('max_guests');
        $room->beds = $request->input('beds');
        $room->size_m2 = $request->filled('size_m2') ? $request->integer('size_m2') : null;
        $room->price_per_night = $request->input('price_per_night');
        $room->quantity = $request->integer('quantity');
        $room->is_active = $request->boolean('is_active');
    }

    /**
     * New photo: crop to 1200x800, WebP, delete the old file.
     */
    private function saveImage(Request $request, Room $room): void
    {
        if (! $request->hasFile('image')) {
            return;
        }

        $path = $request->image('image')->cover(1200, 800)->toWebp()->storePublicly('rooms', 'public');

        if ($room->image) {
            Storage::disk('public')->delete($room->image);
        }

        $room->image = $path;
        $room->save();
    }
}
