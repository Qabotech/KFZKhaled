@extends('admin.layout')

@section('title', $popup->exists ? 'Popup bearbeiten' : 'Neues Popup')

@section('content')
    <p><a href="{{ route('admin.popups.index') }}">← Alle Popups</a></p>
    <h1>{{ $popup->exists ? 'Popup bearbeiten' : 'Neues Popup' }}</h1>

    <div class="admin-popup-layout">
        <section class="admin-card">
            <form method="POST"
                action="{{ $popup->exists ? route('admin.popups.update', $popup) : route('admin.popups.store') }}"
                enctype="multipart/form-data" class="admin-form" id="popup-form">
                @csrf
                @if ($popup->exists)
                    @method('PUT')
                @endif

                <label for="popup-title">Titel</label>
                <input id="popup-title" name="title" value="{{ old('title', $popup->title) }}" maxlength="120" required
                    placeholder="z. B. Reifenwechsel-Aktion">

                <label for="popup-body">Text</label>
                <textarea id="popup-body" name="body" rows="5" maxlength="1000" required
                    placeholder="z. B. Bis 31.10. sparen Sie 20 % auf den Reifenwechsel.">{{ old('body', $popup->body) }}</textarea>
                <p class="admin-muted">Nur Text, Zeilenumbrüche bleiben erhalten. Höchstens 1000 Zeichen.</p>

                <label for="popup-image">Bild <span class="admin-muted">(optional, JPG/PNG/WebP, max. 2 MB)</span></label>
                @if ($popup->image_path)
                    <img src="{{ route('popup.image', $popup) }}" alt="" class="admin-popup-thumb">
                    <label class="admin-checkbox">
                        <input type="hidden" name="remove_image" value="0">
                        <input type="checkbox" name="remove_image" value="1" id="popup-remove-image"> Bild entfernen
                    </label>
                @endif
                <input id="popup-image" name="image" type="file" accept="image/jpeg,image/png,image/webp">

                <fieldset class="admin-popup-fieldset">
                    <legend>Button <span class="admin-muted">(optional)</span></legend>
                    <label for="popup-button-label">Beschriftung</label>
                    <input id="popup-button-label" name="button_label" value="{{ old('button_label', $popup->button_label) }}" maxlength="40"
                        placeholder="z. B. Termin buchen">
                    <label for="popup-button-url">Link</label>
                    <input id="popup-button-url" name="button_url" value="{{ old('button_url', $popup->button_url) }}" maxlength="255"
                        placeholder="/termin oder https://…">
                    <p class="admin-muted">Seiten dieser Website mit / beginnen (z. B. <code>/termin</code>, <code>/#contact</code>), andere Websites mit https://.</p>
                </fieldset>

                <fieldset class="admin-popup-fieldset">
                    <legend>Zeitraum <span class="admin-muted">(leer = sofort / ohne Ende)</span></legend>
                    <div class="admin-grid-form">
                        <label>Anzeigen ab
                            <input type="date" name="starts_on" data-de-date value="{{ old('starts_on', $popup->starts_on?->toDateString()) }}">
                        </label>
                        <label>Anzeigen bis einschließlich
                            <input type="date" name="ends_on" data-de-date value="{{ old('ends_on', $popup->ends_on?->toDateString()) }}">
                        </label>
                    </div>
                </fieldset>

                <label class="admin-checkbox">
                    <input type="hidden" name="active" value="0">
                    <input type="checkbox" name="active" value="1" @checked(old('active', $popup->active))> Eingeschaltet
                </label>

                <div class="admin-actions">
                    <button type="submit" class="admin-button admin-button--primary">{{ $popup->exists ? 'Speichern' : 'Anlegen' }}</button>
                    <a href="{{ route('admin.popups.index') }}" class="admin-button">Abbrechen</a>
                </div>
            </form>
        </section>

        <section class="admin-card" aria-labelledby="popup-preview-heading">
            <h2 id="popup-preview-heading">Vorschau</h2>
            <div class="admin-popup-preview" aria-hidden="true">
                <img data-preview="image" src="{{ $popup->image_path ? route('popup.image', $popup) : '' }}" alt="" @if (! $popup->image_path) hidden @endif>
                <div class="admin-popup-preview__content">
                    <strong data-preview="title">{{ old('title', $popup->title) ?: 'Titel' }}</strong>
                    <p data-preview="body">{{ old('body', $popup->body) ?: 'Text des Popups' }}</p>
                    <span data-preview="button" class="admin-popup-preview__button" @if (! old('button_label', $popup->button_label)) hidden @endif>{{ old('button_label', $popup->button_label) }}</span>
                </div>
            </div>
            <p class="admin-muted">So ungefähr sieht das Fenster auf der Startseite aus.</p>
        </section>
    </div>

    @vite('resources/js/admin/dateInput.ts')
    <script>
        // Live preview (plain text only, via textContent).
        (() => {
            const form = document.getElementById('popup-form');
            const $ = (k) => document.querySelector(`[data-preview="${k}"]`);
            const sync = () => {
                $('title').textContent = form.title.value.trim() || 'Titel';
                $('body').textContent = form.body.value.trim() || 'Text des Popups';
                const label = form.button_label.value.trim();
                $('button').textContent = label;
                $('button').hidden = label === '';
            };
            form.addEventListener('input', sync);
            form.image.addEventListener('change', () => {
                const file = form.image.files[0];
                if (file) {
                    $('image').src = URL.createObjectURL(file);
                    $('image').hidden = false;
                }
            });
            document.getElementById('popup-remove-image')?.addEventListener('change', (e) => {
                $('image').hidden = e.target.checked;
            });
        })();
    </script>
@endsection
