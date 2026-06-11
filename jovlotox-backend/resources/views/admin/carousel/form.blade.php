@extends('admin.layouts.app')
@section('title', $item ? 'Modifier un élément' : 'Nouvel élément carrousel')

@section('content')

<div style="max-width:720px;">

    <a href="{{ route('admin.carousel.index') }}" class="btn btn-outline btn-sm" style="margin-bottom:20px;">
        ← Retour au carrousel
    </a>

    <div class="card">
        <div class="card-header">
            <div class="card-title">
                {{ $item ? '✏️ Modifier : ' . Str::limit($item->headline, 40) : '➕ Nouvel élément' }}
            </div>
        </div>
        <div class="card-body">
            <form method="POST"
                  action="{{ $item ? route('admin.carousel.update', $item) : route('admin.carousel.store') }}"
                  enctype="multipart/form-data">
                @csrf
                @if ($item) @method('PUT') @endif

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">

                    <div class="form-group" style="grid-column:1/-1;">
                        <label>Titre accrocheur <span style="color:var(--danger)">*</span></label>
                        <input type="text" name="headline"
                               value="{{ old('headline', $item?->headline) }}"
                               placeholder="Ex: Gagnez Chaque Soir à 20h00"
                               required>
                        <small style="color:var(--text-sec);font-size:11px;">Max 100 caractères</small>
                    </div>

                    <div class="form-group">
                        <label>Mot mis en orange <span style="color:var(--danger)">*</span></label>
                        <input type="text" name="highlight_word"
                               value="{{ old('highlight_word', $item?->highlight_word) }}"
                               placeholder="Ex: Chaque Soir"
                               required>
                        <small style="color:var(--text-sec);font-size:11px;">Doit être présent dans le titre</small>
                    </div>

                    <div class="form-group">
                        <label>Texte du badge <span style="color:var(--danger)">*</span></label>
                        <input type="text" name="badge_text"
                               value="{{ old('badge_text', $item?->badge_text) }}"
                               placeholder="🏆 +2 400 gagnants ce mois"
                               required>
                    </div>

                    <div class="form-group" style="grid-column:1/-1;">
                        <label>Description <span style="color:var(--danger)">*</span></label>
                        <textarea name="subtext" rows="3"
                                  placeholder="Texte sous le titre (max 300 caractères)"
                                  required>{{ old('subtext', $item?->subtext) }}</textarea>
                    </div>

                    <div class="form-group">
                        <label>Type de média</label>
                        <select name="media_type" id="media_type"
                                onchange="updateMediaAccept()">
                            <option value="image" {{ old('media_type', $item?->media_type) === 'image' ? 'selected' : '' }}>🖼 Image</option>
                            <option value="video" {{ old('media_type', $item?->media_type) === 'video' ? 'selected' : '' }}>🎬 Vidéo</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Fichier {{ $item ? '(laisser vide pour garder l\'actuel)' : '' }}</label>
                        <input type="file" name="media_file" id="media_file"
                               accept="image/jpeg,image/png,image/webp"
                               style="padding:8px;">
                        <small style="color:var(--text-sec);font-size:11px;">
                            Images : JPG, PNG, WebP (max 50 Mo) · Vidéos : MP4, MOV
                        </small>
                    </div>

                    @if ($item?->media_url)
                    <div style="grid-column:1/-1;">
                        <label>Média actuel</label>
                        <div style="border:1px solid var(--border);border-radius:10px;overflow:hidden;max-width:300px;">
                            @if ($item->media_type === 'video')
                                <video src="{{ $item->media_url }}" controls style="width:100%;max-height:160px;"></video>
                            @else
                                <img src="{{ $item->media_url }}" alt="" style="width:100%;max-height:160px;object-fit:cover;">
                            @endif
                        </div>
                    </div>
                    @endif

                    <div class="form-group" style="display:flex;align-items:center;gap:12px;">
                        <label class="toggle">
                            <input type="checkbox" name="is_active" value="1"
                                   {{ old('is_active', $item?->is_active ?? true) ? 'checked' : '' }}>
                            <span class="slider"></span>
                        </label>
                        <span style="font-size:13px;font-weight:600;">Visible sur l'application</span>
                    </div>
                </div>

                <div style="display:flex;gap:12px;margin-top:8px;">
                    <button type="submit" class="btn btn-primary">
                        {{ $item ? '💾 Sauvegarder les modifications' : '✅ Créer l\'élément' }}
                    </button>
                    <a href="{{ route('admin.carousel.index') }}" class="btn btn-outline">Annuler</a>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
    function updateMediaAccept() {
        const type  = document.getElementById('media_type').value;
        const input = document.getElementById('media_file');
        input.accept = type === 'video'
            ? 'video/mp4,video/quicktime'
            : 'image/jpeg,image/png,image/webp';
    }
</script>
@endpush
