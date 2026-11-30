{{-- Pilih lisensi dengan kotak pencarian.
     Parameter (dari controller/halaman induk): $licenses, $licenseId
     Pasang di dalam .df-ctrl, menggantikan <select> lisensi lama:
         @include('dashboard.finance_license_picker') --}}
@if ($licenses->count() > 1)
    @php
        $labelAktif = $licenseId
            ? ($licenses->firstWhere('id', $licenseId)->name ?? 'Semua lisensi')
            : 'Semua lisensi';
    @endphp

    <style>
        .df-pick{position:relative}
        .df-pick [hidden]{display:none !important}
        .df-pick-btn{border:0;display:inline-flex;align-items:center;gap:8px;font:inherit;font-weight:700;max-width:260px;cursor:pointer;outline:0}
        .df-pick-btn:focus-visible{outline:2px solid var(--brand);outline-offset:2px}
        .df-pick-label{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
        .df-pick-btn svg{width:14px;height:14px;flex:none;transition:transform .15s}
        .df-pick-btn[aria-expanded="true"] svg{transform:rotate(180deg)}
        .df-pick-panel{position:absolute;top:calc(100% + 6px);right:0;width:300px;background:var(--surface);border:1px solid var(--line);border-radius:14px;box-shadow:0 12px 32px rgba(0,0,0,.14);z-index:1040;overflow:hidden}
        .df-pick-search{display:flex;align-items:center;gap:8px;padding:10px 12px;border-bottom:1px solid var(--line)}
        .df-pick-search svg{width:16px;height:16px;flex:none;color:var(--muted)}
        .df-pick-search input{border:0;outline:0;width:100%;font:inherit;background:transparent;color:var(--ink)}
        .df-pick-list{max-height:260px;overflow:auto;margin:0;padding:6px;list-style:none}
        .df-pick-list li{display:flex;align-items:center;justify-content:space-between;gap:8px;padding:8px 10px;border-radius:8px;cursor:pointer;font-size:14px}
        .df-pick-list li.hl{background:var(--brand-soft)}
        .df-pick-list li.sel{font-weight:700}
        .df-pick-list li.sel::after{content:"\2713";color:var(--brand);font-weight:800}
        .df-pick-empty{padding:14px;text-align:center;color:var(--muted);font-size:13px}
        @media (max-width:575.98px){
            .df-pick{width:100%}
            .df-pick-btn{width:100%;max-width:none;justify-content:space-between}
            .df-pick-panel{left:0;right:0;width:auto}
        }
    </style>

    <div class="df-pick" id="licPick">
        <button type="button" class="df-chip df-lic df-pick-btn" aria-haspopup="listbox" aria-expanded="false" aria-label="Pilih lisensi">
            <span class="df-pick-label">{{ $labelAktif }}</span>
            <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3.5 6l4.5 4.5L12.5 6"/></svg>
        </button>

        <div class="df-pick-panel" hidden>
            <div class="df-pick-search">
                <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="7" cy="7" r="4.5"/><path d="M10.5 10.5L14 14"/></svg>
                <input type="text" placeholder="Cari lisensi..." autocomplete="off" aria-label="Cari lisensi">
            </div>
            <ul class="df-pick-list" role="listbox">
                <li role="option" data-name="semua lisensi" data-url="{{ request()->fullUrlWithQuery(['license_id' => 'all']) }}" class="{{ !$licenseId ? 'sel' : '' }}">Semua lisensi</li>
                @foreach ($licenses as $lic)
                    <li role="option" data-name="{{ \Illuminate\Support\Str::lower($lic->name) }}" data-url="{{ request()->fullUrlWithQuery(['license_id' => $lic->id]) }}" class="{{ $licenseId == $lic->id ? 'sel' : '' }}">{{ $lic->name }}</li>
                @endforeach
            </ul>
            <div class="df-pick-empty" hidden>Lisensi tidak ditemukan</div>
        </div>
    </div>

    @push('js')
    <script>
        (() => {
            const root = document.getElementById('licPick');
            if (!root) return;
            const btn   = root.querySelector('.df-pick-btn');
            const panel = root.querySelector('.df-pick-panel');
            const input = root.querySelector('input');
            const empty = root.querySelector('.df-pick-empty');
            const items = [...root.querySelectorAll('li')];
            let hl = -1;

            const visible = () => items.filter(li => !li.hidden);

            const setHl = i => {
                const v = visible();
                items.forEach(li => li.classList.remove('hl'));
                if (!v.length) { hl = -1; return; }
                hl = (i + v.length) % v.length;
                v[hl].classList.add('hl');
                v[hl].scrollIntoView({block: 'nearest'});
            };

            const filter = q => {
                q = q.trim().toLowerCase();
                items.forEach(li => { li.hidden = !!q && !li.dataset.name.includes(q); });
                empty.hidden = visible().length > 0;
                setHl(0);
            };

            const open = () => {
                panel.hidden = false;
                btn.setAttribute('aria-expanded', 'true');
                input.value = '';
                filter('');
                const aktif = visible().findIndex(li => li.classList.contains('sel'));
                setHl(aktif < 0 ? 0 : aktif);
                input.focus();
            };
            const close = () => {
                panel.hidden = true;
                btn.setAttribute('aria-expanded', 'false');
            };
            const pilih = li => {
                if (li.classList.contains('sel')) { close(); return; }
                location.href = li.dataset.url;
            };

            btn.addEventListener('click', () => panel.hidden ? open() : close());
            input.addEventListener('input', () => filter(input.value));
            input.addEventListener('keydown', e => {
                if (e.key === 'ArrowDown')      { e.preventDefault(); setHl(hl + 1); }
                else if (e.key === 'ArrowUp')   { e.preventDefault(); setHl(hl - 1); }
                else if (e.key === 'Enter')     { e.preventDefault(); const v = visible(); if (v[hl]) pilih(v[hl]); }
                else if (e.key === 'Escape')    { close(); btn.focus(); }
            });
            items.forEach(li => {
                li.addEventListener('click', () => pilih(li));
                li.addEventListener('mousemove', () => {
                    items.forEach(x => x.classList.remove('hl'));
                    li.classList.add('hl');
                    hl = visible().indexOf(li);
                });
            });
            document.addEventListener('click', e => { if (!root.contains(e.target)) close(); });
        })();
    </script>
    @endpush
@else
    <span class="df-chip df-lic">{{ $licenses->first()?->name ?? '-' }}</span>
@endif