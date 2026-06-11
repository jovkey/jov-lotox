<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CarouselItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class CarouselController extends Controller
{
    public function index()
    {
        $items = CarouselItem::orderBy('display_order')->get();
        return view('admin.carousel.index', compact('items'));
    }

    public function create()
    {
        return view('admin.carousel.form', ['item' => null]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'headline'       => 'required|string|max:100',
            'highlight_word' => 'required|string|max:50',
            'subtext'        => 'required|string|max:300',
            'badge_text'     => 'required|string|max:80',
            'media_type'     => 'required|in:image,video',
            'media_file'     => 'nullable|file|max:51200|mimes:jpg,jpeg,png,webp,mp4,mov',
            'is_active'      => 'boolean',
        ]);

        $mediaPath = null;
        $mediaUrl  = null;

        if ($request->hasFile('media_file')) {
            $mediaPath = $request->file('media_file')
                ->store("carousel/{$data['media_type']}s", 'public');
            $mediaUrl  = Storage::url($mediaPath);
        }

        $maxOrder = CarouselItem::max('display_order') ?? 0;

        CarouselItem::create([
            ...$data,
            'media_path'    => $mediaPath,
            'media_url'     => $mediaUrl,
            'display_order' => $maxOrder + 1,
            'is_active'     => $request->boolean('is_active', true),
            'created_by'    => Auth::guard('admin')->id(),
        ]);

        return redirect()->route('admin.carousel.index')
            ->with('success', 'Élément ajouté au carrousel avec succès.');
    }

    public function edit(CarouselItem $item)
    {
        return view('admin.carousel.form', compact('item'));
    }

    public function update(Request $request, CarouselItem $item)
    {
        $data = $request->validate([
            'headline'       => 'required|string|max:100',
            'highlight_word' => 'required|string|max:50',
            'subtext'        => 'required|string|max:300',
            'badge_text'     => 'required|string|max:80',
            'media_type'     => 'required|in:image,video',
            'media_file'     => 'nullable|file|max:51200|mimes:jpg,jpeg,png,webp,mp4,mov',
            'is_active'      => 'boolean',
        ]);

        if ($request->hasFile('media_file')) {
            // Supprimer l'ancien fichier
            if ($item->media_path) {
                Storage::disk('public')->delete($item->media_path);
            }
            $data['media_path'] = $request->file('media_file')
                ->store("carousel/{$data['media_type']}s", 'public');
            $data['media_url']  = Storage::url($data['media_path']);
        }

        $data['is_active'] = $request->boolean('is_active');
        $item->update($data);

        return redirect()->route('admin.carousel.index')
            ->with('success', 'Élément mis à jour. Les changements sont en ligne.');
    }

    public function destroy(CarouselItem $item)
    {
        if ($item->media_path) {
            Storage::disk('public')->delete($item->media_path);
        }
        $item->delete();

        return back()->with('success', 'Élément supprimé du carrousel.');
    }

    /**
     * Mettre à jour l'ordre via drag & drop (AJAX).
     * Body: { ids: [3, 1, 4, 2] }
     */
    public function reorder(Request $request)
    {
        $request->validate(['ids' => 'required|array']);
        CarouselItem::reorder($request->ids);

        return response()->json(['success' => true, 'message' => 'Ordre mis à jour.']);
    }

    public function toggle(CarouselItem $item)
    {
        $item->update(['is_active' => !$item->is_active]);
        return response()->json([
            'is_active' => $item->is_active,
            'message'   => $item->is_active ? 'Élément activé.' : 'Élément masqué.',
        ]);
    }
}
