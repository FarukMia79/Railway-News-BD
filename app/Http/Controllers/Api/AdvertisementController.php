<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAdvertisementRequest;
use App\Http\Requests\UpdateAdvertisementRequest;
use App\Http\Resources\AdvertisementResource;
use App\Models\Advertisement;
use Illuminate\Http\Request;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;

class AdvertisementController extends Controller
{
    public function index(Request $request)
    {
        $query = Advertisement::latest();

        if ($request->search) {
            $query->where('client_name', 'like', '%' . $request->search . '%');
        }

        if ($request->placement) {
            $query->where('placement', $request->placement);
        }

        if ($request->status) {
            $query->where('status', $request->status);
        }

        $advertisements = $query->paginate(10);

        return AdvertisementResource::collection($advertisements);
    }

    private function placementDimensions(string $placement): array
    {
        return match ($placement) {
            'header' => [1140, 130],
            'sidebar', 'content_top' => [300, 250],
            'content_bottom' => [728, 90],
            'popup' => [800, 600],
            default => [1140, 130],
        };
    }

    private function saveAdImage($file, string $placement): string
    {
        $imageName = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
        $uploadPath = public_path('uploads/advertisements/');

        if (!file_exists($uploadPath)) {
            mkdir($uploadPath, 0777, true);
        }

        if (extension_loaded('gd')) {
            [$maxWidth, $maxHeight] = $this->placementDimensions($placement);
            $manager = new ImageManager(new Driver());
            $image = $manager->read($file);
            // Fit inside placement dimensions while keeping original aspect ratio (no cropping)
            $image->scaleDown(width: $maxWidth, height: $maxHeight);
            $image->save($uploadPath . $imageName);
        } else {
            $file->move($uploadPath, $imageName);
        }

        return 'uploads/advertisements/' . $imageName;
    }

    public function store(StoreAdvertisementRequest $request)
    {
        $data = $request->validated();

        if ($request->hasFile('image')) {
            $data['image'] = $this->saveAdImage($request->file('image'), $data['placement']);
        }

        $data['user_id'] = auth()->id();
        $advertisement = Advertisement::create($data);

        return new AdvertisementResource($advertisement);
    }

    public function show(Advertisement $advertisement)
    {
        return new AdvertisementResource($advertisement);
    }

    public function update(UpdateAdvertisementRequest $request, Advertisement $advertisement)
    {
        $data = $request->validated();

        if ($request->hasFile('image')) {
            $oldImagePath = $advertisement->image ? public_path($advertisement->image) : null;
            $data['image'] = $this->saveAdImage($request->file('image'), $data['placement']);

            if ($oldImagePath && file_exists($oldImagePath)) {
                unlink($oldImagePath);
            }
        }

        $advertisement->update($data);

        return new AdvertisementResource($advertisement);
    }

    public function destroy(Advertisement $advertisement)
    {
        if ($advertisement->image) {
            $imagePath = public_path($advertisement->image);
            if (file_exists($imagePath)) {
                unlink($imagePath);
            }
        }

        $advertisement->delete();

        return response()->json(['message' => 'Advertisement deleted successfully']);
    }
}
