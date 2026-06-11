@extends('admin.layouts.app')
@section('title', 'Carrousel d\'accueil')

@section('content')

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;">
    <div>
        <p style="color:var(--text-sec);font-size:13px;margin-top:4px;">
            Faites glisser les éléments pour réordonner • Les changements sont appliqués immédiatement sur l'app
        </p>
    </div>
    <a href="{{ route('admin.carousel.create') }}" class="btn btn-primary">
        + Ajouter un élément
    </a>
</div>

<div class="card">
    <div class="card-header">
        <div class="card-title">📱 Éléments du carrousel ({{ $items->count() }})</div>
        <span style="font-size:12px;color:var(--text-sec)">🔄 Glisser-déposer pour réordonner</span>
    </div>
    <div class="card-body" style="padding:0;">
        <div id="sortable-list">
            @foreach ($items as $item)
            <div class="carousel-row" data-id="{{ $item->id }}"
                 style="display:flex;align-items:center;gap:16px;padding:16px 24px;border-bottom:1px solid var(--border);cursor:grab;">

                {{-- Drag handle --}}
                <div style="color:#ccc;cursor:grab;font-size:18px;user-select:none;">⠿</div>

                {{-- Ordre --}}
                <div style="width:32px;height:32px;background:var(--blue);color:white;border-radius:8px;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:13px;flex-shrink:0;">
                    {{ $item->display_order }}
                </div>

                {{-- Aperçu media --}}
                <div style="width:72px;height:52px;border-radius:8px;overflow:hidden;background:var(--surface);flex-shrink:0;">
                    @if ($item->media_url)
                        @if ($item->media_type === 'video')
                            <video src="{{ $item->media_url }}" style="width:100%;height:100%;object-fit:cover;" muted></video>
                        @else
                            <img src="{{ $item->media_url }}" alt="" style="width:100%;height:100%;object-fit:cover;">
                        @endif
                    @else
                        <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;font-size:20px;">🖼</div>
                    @endif
                </div>

                {{-- Contenu --}}
                <div style="flex:1;min-width:0;">
                    <div style="font-weight:700;font-size:14px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                        {{ $item->headline }}
                        <span style="color:var(--orange)">{{ $item->highlight_word }}</span>
                    </div>
                    <div style="font-size:12px;color:var(--text-sec);margin-top:2px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                        {{ Str::limit($item->subtext, 80) }}
                    </div>
                    <div style="display:flex;gap:8px;margin-top:6px;">
                        <span class="badge badge-grey" style="font-size:10px;">{{ strtoupper($item->media_type) }}</span>
                        <span class="badge badge-grey" style="font-size:10px;">{{ $item->badge_text }}</span>
                    </div>
                </div>

                {{-- Toggle actif/inactif --}}
                <div>
                    <label class="toggle" title="{{ $item->is_active ? 'Désactiver' : 'Activer' }}">
                        <input type="checkbox" {{ $item->is_active ? 'checked' : '' }}
                               onchange="toggleCarousel({{ $item->id }}, this)">
                        <span class="slider"></span>
                    </label>
                </div>

                {{-- Actions --}}
                <div style="display:flex;gap:8px;flex-shrink:0;">
                    <a href="{{ route('admin.carousel.edit', $item) }}" class="btn btn-outline btn-sm">✏️ Modifier</a>
                    <form method="POST" action="{{ route('admin.carousel.destroy', $item) }}"
                          onsubmit="return confirm('Supprimer cet élément ?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-danger btn-sm">🗑</button>
                    </form>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
    // ── Drag & Drop réordonnement ──
    const list = document.getElementById('sortable-list');

    Sortable.create(list, {
        animation: 200,
        handle: '[style*="grab"]',
        onEnd: async function () {
            const ids = [...list.querySelectorAll('.carousel-row')]
                .map(el => parseInt(el.dataset.id));

            const res = await fetch('{{ route('admin.carousel.reorder') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({ ids }),
            });

            const data = await res.json();
            if (data.success) {
                showToast('✅ Ordre mis à jour en temps réel');
            }
        }
    });

    // ── Toggle actif/inactif ──
    async function toggleCarousel(id, checkbox) {
        const res = await fetch(`/x9-admin/carousel/${id}/toggle`, {
            method: 'PATCH',
            headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
        });
        const data = await res.json();
        showToast(data.message);
    }

    // ── Toast notification ──
    function showToast(msg) {
        const toast = document.createElement('div');
        toast.textContent = msg;
        Object.assign(toast.style, {
            position: 'fixed', bottom: '24px', right: '24px',
            background: '#1565C0', color: '#fff',
            padding: '12px 20px', borderRadius: '10px',
            fontFamily: 'Inter', fontSize: '13px', fontWeight: '600',
            zIndex: 9999, boxShadow: '0 8px 24px rgba(0,0,50,0.2)',
            transform: 'translateY(20px)', opacity: '0',
            transition: 'all 0.3s',
        });
        document.body.appendChild(toast);
        requestAnimationFrame(() => {
            toast.style.transform = 'translateY(0)';
            toast.style.opacity = '1';
        });
        setTimeout(() => {
            toast.style.opacity = '0';
            setTimeout(() => toast.remove(), 300);
        }, 3000);
    }
</script>
@endpush
