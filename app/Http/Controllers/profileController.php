<?php
namespace App\Http\Controllers;

use App\Models\User;
use App\Models\PointInterested;
use App\Models\DonationPoint;
use App\Models\EventPoint;
use App\Models\SwapPoint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class profileController extends Controller
{
    /**
     * Display point map page
     */
    public function showPointMap()
    {
        try {
            $user = Auth::user();
            
            $donationPoints = DonationPoint::where('is_hidden', false)
                ->orderBy('created_at', 'desc')
                ->get();

            $eventPoints = EventPoint::where('is_hidden', false)
                ->with('user')
                ->orderBy('start_time', 'asc')
                ->get();

            return Inertia::render('pointMap', [
                'donationPoints' => $donationPoints,
                'eventPoints' => $eventPoints,
                'userRole' => $user->role ?? 'user',
            ]);
        } catch (\Exception $e) {
            return Inertia::render('pointMap', [
                'donationPoints' => [],
                'eventPoints' => [],
                'userRole' => 'user',
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Create a new point (donation/event) and automatically mark as interested
     */
    public function createPointOnMap(Request $request)
    {
        $user = Auth::user();

        try {
            // Validasi role untuk donation point
            if ($request->input('point_type') === 'donation' && $user->role !== 'institution') {
                return back()->withErrors(['point_type' => 'Hanya institution yang dapat membuat donation point']);
            }

            // Validasi input berdasarkan point_type
            $rules = [
                'point_type' => 'required|in:donation,event',
                'title' => 'required|string|max:255',
                'description' => 'required|string',
                'longitude' => 'required|numeric|between:-180,180',
                'latitude' => 'required|numeric|between:-90,90',
                'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            ];

            // Event specific validation
            if ($request->input('point_type') === 'event') {
                $rules['category'] = 'required|string|max:255';
                $rules['start_time'] = 'required|date';
                $rules['end_time'] = 'required|date|after:start_time';
            }

            $request->validate($rules);

            // Mulai database transaction
            DB::beginTransaction();

            $pointType = $request->input('point_type');
            $imagePath = null;

            // Upload image jika ada
            if ($request->hasFile('image')) {
                $imagePath = $request->file('image')->store('points', 'public');
            }

            // Buat point berdasarkan tipe
            if ($pointType === 'donation') {
                $point = DonationPoint::create([
                    'Title' => $request->input('title'),
                    'Description' => $request->input('description'),
                    'longitude' => $request->input('longitude'),
                    'latitude' => $request->input('latitude'),
                    'image' => $imagePath,
                    'is_completed' => false,
                    'is_hidden' => false,
                ]);
            } elseif ($pointType === 'event') {
                $point = EventPoint::create([
                    'user_id' => $user->id,
                    'Title' => $request->input('title'),
                    'Description' => $request->input('description'),
                    'category' => $request->input('category'),
                    'longitude' => $request->input('longitude'),
                    'latitude' => $request->input('latitude'),
                    'image' => $imagePath,
                    'start_time' => $request->input('start_time'),
                    'end_time' => $request->input('end_time'),
                    'is_completed' => false,
                    'is_hidden' => false,
                ]);
            }

            // Otomatis buat PointInterested untuk user yang membuat
            PointInterested::create([
                'user_id' => $user->id,
                'point_type' => $pointType,
                'point_id' => $point->id,
            ]);

            // Commit transaction
            DB::commit();

            return back()->with('success', "Point {$pointType} berhasil dibuat!");

        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            
            if (isset($imagePath) && $imagePath) {
                Storage::disk('public')->delete($imagePath);
            }
            
            throw $e;

        } catch (\Exception $e) {
            DB::rollBack();

            if (isset($imagePath) && $imagePath) {
                Storage::disk('public')->delete($imagePath);
            }

            return back()->withErrors(['error' => 'Gagal membuat point: ' . $e->getMessage()]);
        }
    }

    /**
     * Mark interest on existing point (donation/event/swap)
     */
    public function markPointInterest(Request $request)
    {
        $user = Auth::user();

        try {
            $request->validate([
                'point_type' => 'required|in:swap,donation,event',
                'point_id' => 'required|string',
            ]);

            $pointType = $request->input('point_type');
            $pointId = $request->input('point_id');

            // Verifikasi bahwa point yang direferensikan benar-benar ada
            $pointExists = $this->verifyPointExists($pointType, $pointId);

            if (!$pointExists) {
                return back()->withErrors(['point_id' => 'Point tidak ditemukan']);
            }

            // Cek apakah user sudah menandai point ini sebelumnya
            $existingInterest = PointInterested::where('user_id', $user->id)
                ->where('point_type', $pointType)
                ->where('point_id', $pointId)
                ->first();

            if ($existingInterest) {
                return back()->with('info', 'Anda sudah menandai interest pada point ini');
            }

            // Buat point interested baru
            PointInterested::create([
                'user_id' => $user->id,
                'point_type' => $pointType,
                'point_id' => $pointId,
            ]);

            return back()->with('success', 'Berhasil menandai interest pada point');

        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'Gagal menandai interest: ' . $e->getMessage()]);
        }
    }

    /**
     * Get all points interested by user
     */
    public function getUserPointsInterested()
    {
        $user = Auth::user();

        try {
            $pointsInterested = PointInterested::where('user_id', $user->id)
                ->with('point')
                ->orderBy('created_at', 'desc')
                ->get();

            return Inertia::render('UserPointsInterested', [
                'pointsInterested' => $pointsInterested
            ]);

        } catch (\Exception $e) {
            return Inertia::render('UserPointsInterested', [
                'pointsInterested' => [],
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Remove interest from a point
     */
    public function removePointInterest($id)
    {
        $user = Auth::user();

        try {
            $pointInterested = PointInterested::where('id', $id)
                ->where('user_id', $user->id)
                ->first();

            if (!$pointInterested) {
                return back()->withErrors(['error' => 'Point interest tidak ditemukan']);
            }

            $pointInterested->delete();

            return back()->with('success', 'Berhasil menghapus interest');

        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'Gagal menghapus interest: ' . $e->getMessage()]);
        }
    }

    /**
     * Verify if point exists based on type
     */
    private function verifyPointExists($pointType, $pointId)
    {
        switch ($pointType) {
            case 'donation':
                return DonationPoint::where('id', $pointId)
                    ->where('is_hidden', false)
                    ->exists();
            
            case 'event':
                return EventPoint::where('id', $pointId)
                    ->where('is_hidden', false)
                    ->exists();
            
            case 'swap':
                // Assuming you have SwapPoint model
                // return SwapPoint::where('id', $pointId)
                //     ->where('is_hidden', false)
                //     ->exists();
                return true; // temporary, implement when SwapPoint model is ready
            
            default:
                return false;
        }
    }
}