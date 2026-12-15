<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventRsvp;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Http\Traits\ApiResponseTrait;
use Carbon\Carbon;

class EventController extends Controller
{
    use ApiResponseTrait;

    public function index(Request $request): JsonResponse 
    {
        $query = Event::with("user:id,name,role");
        
        if ($request->has('category')) $query->where('category', $request->query('category'));
        if ($request->has('status')) $query->where('status', $request->query('status'));
        if ($request->boolean('free')) $query->where('is_free', true);
        
        $events = $query->orderBy('date')->get();
        
        // Module 12: Append computed properties
        $events->each(fn($e) => $e->append(['rsvp_count', 'seats_available', 'is_full']));
        
        return $this->successResponse($events, "Events retrieved.");
    }

    public function show(string $id): JsonResponse 
    {
        $event = Event::with("user:id,name,role")->find($id);
        if (!$event) return $this->notFoundResponse("Event");
        
        // Module 12: Append computed properties
        $event->append(['rsvp_count', 'seats_available', 'is_full']);
        
        return $this->successResponse($event, "Event retrieved.");
    }

    public function store(Request $request): JsonResponse 
    {
        $validated = $request->validate([
            "title" => ["required", "string", "max:255"],
            "description" => ["required", "string"],
            "location" => ["required", "string", "max:255"],
            "event_date" => ["required", "date", "after_or_equal:today"],
            "start_time" => ["required", "date_format:H:i:s"],
            "end_time" => ["required", "date_format:H:i:s", "after:start_time"],
            "capacity" => ["required", "integer", "min:1"],
            "registration_deadline" => ["nullable", "date", "before_or_equal:event_date"],
            "category" => ["sometimes", "string", "max:100"],
            "is_free" => ["nullable", "boolean"],
            "contact_email" => ["nullable", "email"]
        ]);

        // Map request fields to match database schema (Module 11 fixes)
        $validated["date"] = $validated["event_date"];
        unset($validated["event_date"]);
        $validated["time_start"] = $validated["start_time"];
        unset($validated["start_time"]);
        $validated["time_end"] = $validated["end_time"];
        unset($validated["end_time"]);

        $validated["category"] = $validated["category"] ?? "workshop";
        $validated["status"] = "upcoming";
        $validated["is_free"] = $validated["is_free"] ?? true;
        $validated["user_id"] = $request->user()->id;

        $event = Event::create($validated);
        $event->load("user:id,name,role");
        
        // Module 12: Append computed properties
        $event->append(['rsvp_count', 'seats_available', 'is_full']);

        return $this->successResponse($event, "Event created.", 201);
    }

    public function update(Request $request, string $id): JsonResponse 
    {
        $event = Event::find($id);
        if (!$event) return $this->notFoundResponse("Event");

        $validated = $request->validate([
            "title" => ["sometimes", "string", "max:255"],
            "description" => ["sometimes", "string"],
            "location" => ["sometimes", "string", "max:255"],
            "event_date" => ["sometimes", "date"],
            "start_time" => ["sometimes", "date_format:H:i:s"],
            "end_time" => ["sometimes", "date_format:H:i:s"],
            "capacity" => ["sometimes", "integer", "min:1"],
            "registration_deadline" => ["sometimes", "date"],
            "category" => ["sometimes", "string", "max:100"],
            "status" => ["sometimes", "in:upcoming,ongoing,past,cancelled"],
            "is_free" => ["sometimes", "boolean"]
        ]);

        if (isset($validated["event_date"])) {
            $validated["date"] = $validated["event_date"];
            unset($validated["event_date"]);
        }
        if (isset($validated["start_time"])) {
            $validated["time_start"] = $validated["start_time"];
            unset($validated["start_time"]);
        }
        if (isset($validated["end_time"])) {
            $validated["time_end"] = $validated["end_time"];
            unset($validated["end_time"]);
        }

        $event->update($validated);
        $event->load("user:id,name,role");
        $event->append(['rsvp_count', 'seats_available', 'is_full']);

        return $this->successResponse($event, "Event updated.");
    }

    public function destroy(string $id): JsonResponse 
    {
        $event = Event::find($id);
        if (!$event) return $this->notFoundResponse("Event");

        $title = $event->title;
        $event->delete();

        return $this->successResponse(null, "\"{$title}\" deleted.");
    }

    public function rsvp(Request $request, string $id): JsonResponse 
    { 
        $event = Event::find($id); 
        if (!$event) return $this->notFoundResponse("Event"); 
        
        $user = $request->user(); 
        
        // CHECK 1: Duplicate RSVP
        $existing = EventRsvp::where("user_id", $user->id) 
                             ->where("event_id", $event->id)->first(); 
                             
        if ($existing) return $this->errorResponse("You have already RSVPed to this event.", 409);

        // CHECK 2: Capacity
        if ($event->is_full) return $this->errorResponse("This event is fully booked.", 409); 
        
        // CHECK 3: Registration deadline
        if ($event->registration_deadline && now()->gt(Carbon::parse($event->registration_deadline)->endOfDay())) {
            return $this->errorResponse("Registration deadline has passed.", 422);
        }
        
        $rsvp = EventRsvp::create([ 
            "user_id"  => $user->id, 
            "event_id" => $event->id, 
            "status"   => "confirmed", 
            "rsvp_at"  => now(), 
        ]); 
        
        return $this->successResponse([ 
            "rsvp_id"     => $rsvp->id, 
            "event_id"    => $event->id,
            "event_title" => $event->title, 
            "event_date"  => Carbon::parse($event->date)->toDateString(),
            "event_location"=> $event->location,
            "user_name"   => $user->name, 
            "status"      => "confirmed", 
            "rsvp_at"     => $rsvp->rsvp_at->toDateTimeString()
        ], "RSVP confirmed for \"{$event->title}\".", 201); 
    }
}