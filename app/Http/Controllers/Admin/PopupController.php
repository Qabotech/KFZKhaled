<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Popup;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * News/offer popups for the homepage. The newest live popup is shown
 * (Popup::current()); images live on the "public" disk under popups/ and
 * are streamed by PopupImageController (no storage:link needed).
 */
final class PopupController extends Controller
{
    public function index(): View
    {
        return view('admin.popups.index', [
            'popups' => Popup::query()->latest('id')->get(),
            'current' => Popup::current(),
        ]);
    }

    public function create(): View
    {
        return view('admin.popups.form', ['popup' => new Popup(['active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $popup = Popup::create($this->validated($request));
        $this->storeImage($request, $popup);

        return redirect()->route('admin.popups.index')->with('status', "Popup „{$popup->title}“ angelegt.");
    }

    public function edit(Popup $popup): View
    {
        return view('admin.popups.form', ['popup' => $popup]);
    }

    public function update(Request $request, Popup $popup): RedirectResponse
    {
        $popup->update($this->validated($request));
        $this->storeImage($request, $popup);

        return redirect()->route('admin.popups.index')->with('status', "Popup „{$popup->title}“ gespeichert.");
    }

    public function toggle(Popup $popup): RedirectResponse
    {
        $popup->update(['active' => ! $popup->active]);

        return redirect()->route('admin.popups.index')
            ->with('status', "Popup „{$popup->title}“ ".($popup->active ? 'eingeschaltet.' : 'ausgeschaltet.'));
    }

    public function destroy(Popup $popup): RedirectResponse
    {
        $this->deleteImage($popup);
        $popup->delete();

        return redirect()->route('admin.popups.index')->with('status', "Popup „{$popup->title}“ gelöscht.");
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'body' => ['required', 'string', 'max:1000'],
            'button_label' => ['nullable', 'required_with:button_url', 'string', 'max:40'],
            // Same-site path (/termin, /#contact) or https URL. No javascript:, no http:.
            'button_url' => ['nullable', 'required_with:button_label', 'string', 'max:255', 'regex:#^(/(?!/)\S*|https://\S+)$#'],
            'starts_on' => ['nullable', 'date_format:Y-m-d'],
            'ends_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
            'active' => ['boolean'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_image' => ['boolean'],
        ], [
            'title.required' => 'Bitte einen Titel angeben.',
            'title.max' => 'Der Titel darf höchstens 120 Zeichen lang sein.',
            'body.required' => 'Bitte einen Text angeben.',
            'body.max' => 'Der Text darf höchstens 1000 Zeichen lang sein.',
            'button_label.required_with' => 'Bitte eine Beschriftung für den Button angeben (oder den Link leeren).',
            'button_label.max' => 'Die Button-Beschriftung darf höchstens 40 Zeichen lang sein.',
            'button_url.required_with' => 'Bitte einen Link für den Button angeben (oder die Beschriftung leeren).',
            'button_url.regex' => 'Der Link muss mit / (z. B. /termin) oder https:// beginnen.',
            'button_url.max' => 'Der Link darf höchstens 255 Zeichen lang sein.',
            'starts_on.date_format' => 'Bitte ein gültiges Startdatum wählen.',
            'ends_on.date_format' => 'Bitte ein gültiges Enddatum wählen.',
            'ends_on.after_or_equal' => 'Das Enddatum darf nicht vor dem Startdatum liegen.',
            'image.image' => 'Das Bild muss eine JPG-, PNG- oder WebP-Datei sein.',
            'image.mimes' => 'Das Bild muss eine JPG-, PNG- oder WebP-Datei sein.',
            'image.max' => 'Das Bild darf höchstens 2 MB groß sein.',
            'image.uploaded' => 'Das Bild konnte nicht hochgeladen werden (höchstens 2 MB).',
        ]);

        $data['active'] = $request->boolean('active');
        unset($data['image'], $data['remove_image']);

        return $data;
    }

    private function storeImage(Request $request, Popup $popup): void
    {
        if ($request->hasFile('image')) {
            $this->deleteImage($popup);
            $popup->update(['image_path' => $request->file('image')->store('popups', 'public')]);
        } elseif ($request->boolean('remove_image')) {
            $this->deleteImage($popup);
            $popup->update(['image_path' => null]);
        }
    }

    private function deleteImage(Popup $popup): void
    {
        if ($popup->image_path) {
            Storage::disk('public')->delete($popup->image_path);
        }
    }
}
