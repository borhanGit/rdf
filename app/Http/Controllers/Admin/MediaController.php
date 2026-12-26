<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MediaLibrary;
use App\Services\MediaLibraryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class MediaController extends Controller
{
    public function __construct(
        protected MediaLibraryService $mediaService,
    ) {
        $this->middleware(['permission:view_products|view_settings'])->only(['index', 'browse']);
        $this->middleware(['permission:create_products|edit_products|update_settings'])->only(['upload']);
        $this->middleware(['permission:delete_products|update_settings'])->only(['destroy']);
    }

    public function index()
    {
        return view('admin.media.index');
    }

    /**
     * Paginated JSON feed of all images in Spatie's `media` table (both central
     * MediaLibrary uploads and model-owned media) with filename search.
     */
    public function browse(Request $request)
    {
        $query = Media::query()
            ->where('mime_type', 'like', 'image/%')
            ->latest('id');

        if ($search = trim((string) $request->input('q', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('file_name', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%");
            });
        }

        $paginator = $query->paginate(24);

        return response()->json([
            'data' => $paginator->getCollection()
                ->map(fn (Media $media) => $this->mediaService->formatMedia($media))
                ->values(),
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'total' => $paginator->total(),
            'has_more' => $paginator->hasMorePages(),
        ]);
    }

    /**
     * Upload one or more images into the central MediaLibrary model.
     */
    public function upload(Request $request)
    {
        $request->validate([
            'files' => ['required', 'array', 'min:1'],
            'files.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp,svg,gif', 'max:5120'],
        ]);

        $hub = MediaLibrary::central();
        $uploaded = [];

        foreach ($request->file('files') as $file) {
            $media = $hub->addMedia($file)->toMediaCollection('library');
            $uploaded[] = $this->mediaService->formatMedia($media);
        }

        return response()->json([
            'message' => count($uploaded).' file(s) uploaded.',
            'data' => $uploaded,
        ], 201);
    }

    /**
     * Delete a media record with Safe Delete Protection: blocks deletion and
     * returns usage list (HTTP 409) if referenced in settings, banners,
     * categories, or products unless `force=1` is explicitly confirmed.
     */
    public function destroy(Request $request, Media $media)
    {
        $usages = $this->mediaService->findUsages($media);

        if ($usages !== [] && ! $request->boolean('force')) {
            if ($request->expectsJson()) {
                return response()->json([
                    'requires_confirmation' => true,
                    'message' => 'This media file is currently in use.',
                    'usages' => $usages,
                ], 409);
            }

            return back()->withErrors([
                'media' => 'This file is in use by: '.implode(', ', $usages).'. Confirm force delete to remove it.',
            ]);
        }

        if ($usages !== []) {
            $this->mediaService->detachReferences($media);
            Cache::forget('homepage_v2');
        }

        $media->delete();

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Media deleted successfully.']);
        }

        return back()->with('success', 'Media deleted successfully.');
    }
}
