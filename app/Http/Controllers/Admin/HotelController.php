<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\Hotel;
use App\Models\HotelImage;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class HotelController extends Controller
{
    /**
     * GET /admin/hotels
     * All hotels (active and hidden), 15 per page. Optional search by name.
     */
    public function index(Request $request)
    {
        $search = $request->input('search');

        $query = Hotel::query()->with('city')->withCount('rooms')->orderBy('name');

        if ($search) {
            $query->where('name', 'like', '%'.$search.'%');
        }

        return view('admin.hotels.index', [
            'hotels' => $query->paginate(15)->withQueryString(),
            'search' => $search,
        ]);
    }

    /**
     * GET /admin/hotels/create
     */
    public function create()
    {
        return view('admin.hotels.form', [
            'hotel' => new Hotel(),
            'cities' => City::query()->orderBy('name')->get(),
        ]);
    }

    /**
     * POST /admin/hotels
     */
    public function store(Request $request)
    {
        $request->validate($this->rules());

        $hotel = new Hotel();
        $this->fill($hotel, $request);
        $hotel->save();

        $this->saveCover($request, $hotel);
        $this->saveGallery($request, $hotel);

        return redirect()->route('admin.hotels.index')->with('success', 'Hotel created.');
    }

    /**
     * GET /admin/hotels/{hotel}/edit
     */
    public function edit(Hotel $hotel)
    {
        $hotel->load('images');

        return view('admin.hotels.form', [
            'hotel' => $hotel,
            'cities' => City::query()->orderBy('name')->get(),
        ]);
    }

    /**
     * PUT /admin/hotels/{hotel}
     */
    public function update(Request $request, Hotel $hotel)
    {
        $request->validate($this->rules($hotel));

        $this->fill($hotel, $request);
        $hotel->save();

        $this->saveCover($request, $hotel);
        $this->removeGalleryImages($request, $hotel);
        $this->sortGalleryImages($request, $hotel);
        $this->saveGallery($request, $hotel);

        return redirect()->route('admin.hotels.index')->with('success', 'Hotel updated.');
    }

    /**
     * DELETE /admin/hotels/{hotel}
     * Also deletes the rooms, the cover, the gallery and the review photos from the disk.
     * Blocked while the hotel has bookings (also in the trash).
     */
    public function destroy(Hotel $hotel)
    {
        if ($hotel->hasAnyBookings()) {
            return redirect()->route('admin.hotels.index')
                ->with('error', 'This hotel has bookings, so it cannot be deleted. Untick "Active" to hide it instead.');
        }

        $hotel->deleteWithFiles();

        return redirect()->route('admin.hotels.index')->with('success', 'Hotel deleted.');
    }

    private function rules(?Hotel $hotel = null): array
    {
        return [
            'city_id' => 'required|exists:cities,id',
            'name' => ['required', 'string', 'max:255', Rule::unique('hotels', 'name')->ignore($hotel?->id)],
            'description' => 'nullable|string',
            'address' => 'nullable|string|max:255',
            'stars' => 'required|integer|between:1,5',
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9 ()-]{6,30}$/'],
            'email' => 'nullable|email|max:255',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'is_active' => 'boolean',
            'cover' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'images' => 'nullable|array|max:20',
            'images.*' => 'image|mimes:jpg,jpeg,png,webp|max:4096',
            'delete_images' => 'nullable|array',
            'delete_images.*' => 'integer',
            'sort' => 'nullable|array',
            'sort.*' => 'integer|min:0|max:100000',
        ];
    }

    private function fill(Hotel $hotel, Request $request): void
    {
        $hotel->city_id = $request->input('city_id');
        $hotel->name = $request->input('name');
        $hotel->slug = Str::slug($request->input('name'));
        $hotel->description = $request->input('description');
        $hotel->address = $request->input('address');
        $hotel->stars = $request->integer('stars');
        $hotel->phone = $request->input('phone');
        $hotel->email = $request->input('email');
        $hotel->latitude = $request->input('latitude');
        $hotel->longitude = $request->input('longitude');
        $hotel->is_active = $request->boolean('is_active');
    }

    /**
     * New cover: crop to 1200x800, save as WebP, delete the old file.
     */
    private function saveCover(Request $request, Hotel $hotel): void
    {
        if (! $request->hasFile('cover')) {
            return;
        }

        $path = $request->image('cover')->cover(1200, 800)->toWebp()->storePublicly('hotels', 'public');

        if ($hotel->cover_image) {
            Storage::disk('public')->delete($hotel->cover_image);
        }

        $hotel->cover_image = $path;
        $hotel->save();
    }

    /**
     * New gallery photos: max 1600 px wide, WebP, put at the end of the list.
     */
    private function saveGallery(Request $request, Hotel $hotel): void
    {
        $files = $request->file('images', []);
        $order = (int) $hotel->images()->max('sort_order');

        foreach (array_keys($files) as $index) {
            if (! $files[$index] instanceof UploadedFile) {
                continue;
            }

            $path = $request->image("images.$index")->scale(width: 1600)->toWebp()->storePublicly('hotels/gallery', 'public');

            $image = new HotelImage();
            $image->hotel_id = $hotel->id;
            $image->path = $path;
            $image->sort_order = ++$order;
            $image->save();
        }
    }

    /**
     * Ticked "delete" boxes. Only images of THIS hotel can be deleted.
     */
    private function removeGalleryImages(Request $request, Hotel $hotel): void
    {
        $ids = $request->input('delete_images', []);

        $images = $hotel->images()->whereIn('id', $ids)->get();

        Storage::disk('public')->delete($images->pluck('path')->all());

        $hotel->images()->whereIn('id', $images->pluck('id'))->delete();
    }

    /**
     * The sort number typed next to each gallery image.
     */
    private function sortGalleryImages(Request $request, Hotel $hotel): void
    {
        foreach ($request->input('sort', []) as $id => $sortOrder) {
            $hotel->images()->where('id', $id)->update(['sort_order' => $sortOrder]);
        }
    }
}
