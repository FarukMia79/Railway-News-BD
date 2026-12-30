<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateNewsRequest;
use Illuminate\Http\Request;
use App\Http\Requests\StoreNewsRequest;
use App\Http\Resources\NewsResource;
use App\Models\News;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;
use App\Models\Tag;
use App\Models\ActivityLog;


class NewsController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = News::with(['category', 'user'])->latest();

        if ($request->search) {
            $query->where('title', 'like', '%' . $request->search . '%');
        }

        if ($request->category_id) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->status) {
            $query->where('status', $request->status);
        }   

        $news = $query->paginate(10);
        return NewsResource::collection($news);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreNewsRequest $request)
    {
        $data = $request->validated();

        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $imageName = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $imagePath = public_path('uploads/news/');

            if (!file_exists($imagePath)) {
                mkdir($imagePath, 0777, true);
            }

            if (extension_loaded('gd')) {
                $manager = new ImageManager(new Driver());
                $image = $manager->read($file);
                $image->cover(480, 250);
                $image->save($imagePath . $imageName);
            } else {
                $file->move($imagePath, $imageName);
            }

            $data['image'] = 'uploads/news/' . $imageName;
        }

        $data['user_id'] = auth()->id();

        $news = News::create($data);
        ActivityLog::record('news.created', 'news', $news->id, $news->title);

        if ($request->has('tags')) {
            $tagIds = [];
            foreach ($request->tags as $tagName) {
                $tag = Tag::firstOrCreate(
                    ['name' => trim($tagName)],
                    ['slug' => str()->slug(trim($tagName))]
                );
                $tagIds[] = $tag->id;
            }
            $news->tags()->sync($tagIds);
        }


        return new NewsResource($news);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $news = News::with(['category', 'subCategory', 'division', 'tags', 'user'])->findOrFail($id);
        return new NewsResource($news);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateNewsRequest $request, string $id)
    {
        $news = News::findOrFail($id);
        $data = $request->validated();

        if ($request->hasFile('image')) {
            $oldImagePath = $news->image ? public_path($news->image) : null;

            $file = $request->file('image');
            $imageName = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $imagePath = public_path('uploads/news/');

            if (!file_exists($imagePath)) {
                mkdir($imagePath, 0777, true);
            }

            if (extension_loaded('gd')) {
                $manager = new ImageManager(new Driver());
                $image = $manager->read($file);
                $image->cover(480, 250);
                $image->save($imagePath . $imageName);
            } else {
                $file->move($imagePath, $imageName);
            }

            if ($oldImagePath && file_exists($oldImagePath)) {
                unlink($oldImagePath);
            }

            $data['image'] = 'uploads/news/' . $imageName;
        }

        $news->update($data);
        ActivityLog::record('news.updated', 'news', $news->id, $news->title);

        if ($request->has('tags')) {
            $tagIds = [];
            $tagsArray = is_array($request->tags) ? $request->tags : explode(',', $request->tags);
            
            foreach ($tagsArray as $tagName) {
                $tag = Tag::firstOrCreate(
                    ['name' => trim($tagName)],
                    ['slug' => str()->slug(trim($tagName))]
                );
                $tagIds[] = $tag->id;
            }
            $news->tags()->sync($tagIds);
        }

        return new NewsResource($news);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $news = News::findOrFail($id);
        if ($news->image) {
            $imagePath = public_path($news->image);
            if (file_exists($imagePath)) {
                unlink($imagePath);
            }
        }
        ActivityLog::record('news.deleted', 'news', $news->id, $news->title);
        $news->delete();
        return response()->json(['message' => 'News deleted successfully']);
    }
}