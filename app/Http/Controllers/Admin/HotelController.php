<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Room;
use App\Models\RoomType;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Room types and physical rooms. */
class HotelController extends Controller
{
    public function index()
    {
        return view('admin.hotel.index', [
            'roomTypes' => RoomType::withCount('rooms')->orderBy('price_per_night')->get(),
            'rooms' => Room::with('roomType')->orderBy('room_number')->get(),
        ]);
    }

    public function storeType(Request $request)
    {
        RoomType::create($this->typeData($request) + ['is_active' => true]);

        return back()->with('success', 'Room type added.');
    }

    public function updateType(Request $request, RoomType $roomType)
    {
        $roomType->update($this->typeData($request, $roomType) + ['is_active' => $request->boolean('is_active')]);

        return back()->with('success', 'Room type updated.');
    }

    public function storeRoom(Request $request)
    {
        $data = $request->validate([
            'room_type_id' => ['required', 'exists:room_types,room_type_id'],
            'room_number' => ['required', 'string', 'max:50', 'unique:rooms,room_number'],
            'description' => ['nullable', 'string'],
            'photo' => ['nullable', 'image', 'max:4096'],
        ]);

        $fields = collect($data)->except('photo')->all() + ['status' => 'available'];
        if ($request->hasFile('photo')) {
            $fields['image_url'] = $this->savePhoto($request->file('photo'), $data['room_number']);
        }

        Room::create($fields);

        return back()->with('success', 'Room added.');
    }

    public function updateRoom(Request $request, Room $room)
    {
        $data = $request->validate([
            'status' => ['sometimes', 'required', Rule::in(Room::STATUSES)],
            'photo' => ['nullable', 'image', 'max:4096'],
        ]);

        $fields = collect($data)->only('status')->all();
        if ($request->hasFile('photo')) {
            $this->deletePhoto($room);
            $fields['image_url'] = $this->savePhoto($request->file('photo'), $room->room_number);
        }

        $room->update($fields);

        $message = isset($fields['image_url']) && ! isset($fields['status'])
            ? "Photo for room {$room->room_number} updated."
            : "Room {$room->room_number} is now ".label($room->status).'.';

        return back()->with('success', $message);
    }

    private function savePhoto(UploadedFile $file, string $roomNumber): string
    {
        $name = Str::slug($roomNumber).'-'.Str::random(8).'.'.($file->guessExtension() ?: 'jpg');
        $file->move(public_path(Room::PHOTO_DIR), $name);

        return Room::PHOTO_DIR.'/'.$name;
    }

    private function deletePhoto(Room $room): void
    {
        if ($room->image_url && str_starts_with($room->image_url, Room::PHOTO_DIR.'/')) {
            @unlink(public_path($room->image_url));
        }
    }

    private function typeData(Request $request, ?RoomType $type = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('room_types', 'name')->ignore($type?->room_type_id, 'room_type_id')],
            'description' => ['nullable', 'string'],
            'price_per_night' => ['required', 'numeric', 'min:0'],
            'max_pets' => ['required', 'integer', 'min:1', 'max:10'],
        ]);
    }
}
