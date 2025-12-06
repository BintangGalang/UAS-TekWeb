<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Http\Resources\EventResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class EventController extends Controller
{
    /**
     * List all active events
     */
    public function index(Request $request)
    {
        $query = Event::active()->with('ticketTypes');

        // Search
        if ($request->has('search')) {
            $query->search($request->search);
        }

        // Category filter
        if ($request->has('category')) {
            $query->where('category', $request->category);
        }

        // Sorting
        $sortBy = $request->get('sort', 'created_at');
        $sortOrder = $request->get('order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        $events = $query->paginate($request->get('per_page', 12));

        return EventResource::collection($events);
    }

    /**
     * Get event by slug (for SEO)
     */
    public function show($slug)
    {
        $event = Event::where('slug_seo', $slug)
            ->active()
            ->with('ticketTypes')
            ->firstOrFail();

        return new EventResource($event);
    }

    /**
     * Get available dates for an event
     */
    public function availableDates($id)
    {
        $event = Event::findOrFail($id);
        $dates = $event->getAvailableDates();

        return response()->json([
            'success' => true,
            'dates' => $dates,
        ]);
    }

    /**
     * Get SEO meta data for event
     */
    public function seoMeta($slug)
    {
        $event = Event::where('slug_seo', $slug)->firstOrFail();
        $minPrice = $event->min_price;

        return response()->json([
            'title' => $event->name . ' - TiketLoka',
            'description' => Str::limit($event->description, 160),
            'keywords' => "{$event->name}, {$event->location}, tiket wisata, {$event->category}",
            'og_image' => $event->banner_image,
            'price' => 'Mulai dari Rp ' . number_format($minPrice, 0, ',', '.'),
            'location' => $event->location,
        ]);
    }

    // ============ ADMIN METHODS ============

    /**
     * Store new event (Admin)
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'location' => 'required|string|max:255',
            'category' => 'required|string|max:100',
            'banner_image' => 'nullable|image|max:2048',
        ]);

        $data = $request->only(['name', 'description', 'location', 'category']);
        $data['slug_seo'] = Str::slug($request->name);

        // Handle image upload
        if ($request->hasFile('banner_image')) {
            $path = $request->file('banner_image')->store('events', 'public');
            $data['banner_image'] = Storage::url($path);
        }

        $event = Event::create($data);

        return response()->json([
            'success' => true,
            'message' => 'Event berhasil dibuat',
            'event' => new EventResource($event),
        ], 201);
    }

    /**
     * Update event (Admin)
     */
    public function update(Request $request, $id)
    {
        $event = Event::findOrFail($id);

        $request->validate([
            'name' => 'sometimes|string|max:255',
            'description' => 'sometimes|string',
            'location' => 'sometimes|string|max:255',
            'category' => 'sometimes|string|max:100',
            'banner_image' => 'nullable|image|max:2048',
            'is_active' => 'sometimes|boolean',
        ]);

        $data = $request->only(['name', 'description', 'location', 'category', 'is_active']);

        if ($request->has('name')) {
            $data['slug_seo'] = Str::slug($request->name);
        }

        // Handle image upload
        if ($request->hasFile('banner_image')) {
            // Delete old image
            if ($event->banner_image) {
                Storage::delete(str_replace('/storage/', 'public/', $event->banner_image));
            }
            $path = $request->file('banner_image')->store('events', 'public');
            $data['banner_image'] = Storage::url($path);
        }

        $event->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Event berhasil diupdate',
            'event' => new EventResource($event->fresh()),
        ]);
    }

    /**
     * Delete event (Admin)
     */
    public function destroy($id)
    {
        $event = Event::findOrFail($id);

        // Delete banner image
        if ($event->banner_image) {
            Storage::delete(str_replace('/storage/', 'public/', $event->banner_image));
        }

        $event->delete();

        return response()->json([
            'success' => true,
            'message' => 'Event berhasil dihapus',
        ]);
    }

    /**
     * List all events for admin (including inactive)
     */
    public function adminIndex(Request $request)
    {
        $query = Event::with('ticketTypes');

        if ($request->has('search')) {
            $query->search($request->search);
        }

        $events = $query->orderBy('created_at', 'desc')
            ->paginate($request->get('per_page', 20));

        return EventResource::collection($events);
    }
}
