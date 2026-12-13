<?php

namespace App\Http\Controllers;

use App\Models\Popup;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Public side of the homepage popup (admin: Admin\PopupController).
 * Stateless: no session, no cookies.
 */
final class PopupController extends Controller
{
    /** GET /api/popup */
    public function current(): JsonResponse
    {
        $popup = Popup::current();

        return response()->json(['popup' => $popup ? [
            'id' => $popup->id,
            // Changes when the popup is edited: a visitor who closed it sees the new version.
            'version' => $popup->updated_at?->timestamp ?? 0,
            'title' => $popup->title,
            'body' => $popup->body,
            'imageUrl' => $popup->image_path
                ? route('popup.image', ['popup' => $popup, 'v' => $popup->updated_at?->timestamp], absolute: false)
                : null,
            'button' => $popup->button_label && $popup->button_url
                ? ['label' => $popup->button_label, 'url' => $popup->button_url]
                : null,
        ] : null])->setPublic()->setMaxAge(60);
    }

    /** GET /popup-bild/{popup}: streams the image (no storage:link needed). */
    public function image(Popup $popup): StreamedResponse
    {
        $disk = Storage::disk('public');
        abort_unless($popup->image_path && $disk->exists($popup->image_path), 404);

        return $disk->response($popup->image_path, headers: ['Cache-Control' => 'public, max-age=86400']);
    }
}
