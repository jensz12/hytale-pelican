<x-filament-panels::page>
@php
    $t = fn (string $key, array $replace = []) => trans("hytale-curseforge::strings.ui.$key", $replace);
    $folder = $this->getModsFolderLabel();
    $updatable = $this->updatableMods();
    $categoryOptions = $this->isConfigured() ? $this->getCategoryOptions() : [];
    $icons = [
        'cube' => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4',
        'search' => 'M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0',
        'arrow' => 'M14 5l7 7m0 0l-7 7m7-7H3',
        'filter' => 'M3 4a1 1 0 011-1h16a1 1 0 011 1v2a1 1 0 01-.293.707L14 13.414V19a1 1 0 01-.553.894l-4 2A1 1 0 018 21v-7.586L3.293 6.707A1 1 0 013 6V4z',
        'refresh' => 'M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15',
        'trash' => 'M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16',
        'download' => 'M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4',
        'check' => 'M5 13l4 4L19 7',
        'chev' => 'M9 5l7 7-7 7',
        'text' => 'M8 10h8M8 14h5m-7 7l-4-4V5a2 2 0 012-2h16a2 2 0 012 2v12a2 2 0 01-2 2H8l-2 2z',
        'image' => 'M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z',
        'external' => 'M14 3h7m0 0v7m0-7L10 14M5 5h5M5 5a2 2 0 00-2 2v12a2 2 0 002 2h12a2 2 0 002-2v-5',
        'close' => 'M6 18L18 6M6 6l12 12',
        'folder' => 'M3 7a2 2 0 012-2h4l2 2h8a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V7z',
        'warn' => 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z',
        'key' => 'M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z',
        'info' => 'M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
        'link' => 'M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1',
    ];
    $svg = fn (string $name, string $class = '') => new \Illuminate\Support\HtmlString(
        '<svg class="'.e($class).'" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="'.$icons[$name].'"/></svg>'
    );
@endphp

<style>
    .hmb {
        --hmb-accent: #7c5cff;
        --hmb-accent-2: #22d3ee;
        --hmb-accent-lo: color-mix(in srgb, var(--hmb-accent) 14%, transparent);
        --hmb-grad: linear-gradient(135deg, var(--hmb-accent), color-mix(in srgb, var(--hmb-accent) 55%, var(--hmb-accent-2)));
        --hmb-cf: #f16436;
        --hmb-success: #22c55e;
        --hmb-warn: #f59e0b;
        --hmb-danger: #ef4444;
        --hmb-surface: #ffffff;
        --hmb-surface-2: #f5f6fc;
        --hmb-surface-3: #ecedf6;
        --hmb-border: #e6e7f2;
        --hmb-border-2: #d9dbec;
        --hmb-text: #16151f;
        --hmb-text-2: #55536b;
        --hmb-muted: #8b8aa3;
        --hmb-shadow: 0 1px 2px rgba(24,22,45,.06), 0 4px 14px rgba(24,22,45,.05);
        color: var(--hmb-text);
    }
    .dark .hmb {
        --hmb-surface: #0c0c0f;
        --hmb-surface-2: #16161b;
        --hmb-surface-3: #212128;
        --hmb-border: rgba(255,255,255,.09);
        --hmb-border-2: rgba(255,255,255,.15);
        --hmb-text: #fafafa;
        --hmb-text-2: #a1a1aa;
        --hmb-muted: #71717a;
        --hmb-shadow: none;
    }
    .hmb *, .hmb *::before, .hmb *::after { box-sizing: border-box; }
    .hmb [x-cloak] { display: none !important; }
    .hmb svg { flex-shrink: 0; }

    @keyframes hmb-rise { from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: none; } }
    @keyframes hmb-spin { to { transform: rotate(360deg); } }
    @keyframes hmb-shimmer { 0% { background-position: -600px 0; } 100% { background-position: 600px 0; } }
    .hmb-rise { animation: hmb-rise .4s cubic-bezier(.16,1,.3,1) both; }
    .hmb-spin { animation: hmb-spin 1s linear infinite; }
    .hmb-shell { display: flex; flex-direction: column; gap: 20px; }

    /* hero */
    .hmb-hero { position: relative; overflow: hidden; border-radius: 22px; padding: 26px; background: var(--hmb-surface); border: 1px solid var(--hmb-border); box-shadow: var(--hmb-shadow); }
    .hmb-hero__glow { position: absolute; inset: -40% -10% auto auto; width: 520px; height: 320px; pointer-events: none; opacity: .5;
        background: radial-gradient(closest-side, color-mix(in srgb, var(--hmb-accent) 28%, transparent), transparent); }
    .hmb-hero__grid { position: absolute; inset: 0; pointer-events: none; opacity: .55;
        background-image: linear-gradient(color-mix(in srgb, var(--hmb-accent) 7%, transparent) 1px, transparent 1px), linear-gradient(90deg, color-mix(in srgb, var(--hmb-accent) 7%, transparent) 1px, transparent 1px);
        background-size: 34px 34px; mask-image: radial-gradient(80% 80% at 50% 0%, #000, transparent 75%); -webkit-mask-image: radial-gradient(80% 80% at 50% 0%, #000, transparent 75%); }
    .hmb-hero > :not(.hmb-hero__grid):not(.hmb-hero__glow) { position: relative; }
    .hmb-eyebrow { display: inline-flex; align-items: center; gap: 8px; margin: 0 0 8px; font-size: .66rem; font-weight: 800; letter-spacing: .16em; text-transform: uppercase; color: var(--hmb-accent); }
    .hmb-eyebrow svg { width: 15px; height: 15px; }
    .hmb-hero__title { margin: 0 0 2px; font-size: 1.5rem; font-weight: 800; letter-spacing: -.02em; }
    .hmb-hero__sub { margin: 0 0 18px; font-size: .84rem; color: var(--hmb-text-2); }
    .hmb-code { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: .78rem; padding: 2px 7px; border-radius: 6px; background: var(--hmb-surface-3); border: 1px solid var(--hmb-border); color: var(--hmb-text-2); }

    .hmb-omni { display: flex; align-items: center; background: var(--hmb-surface-2); border: 1.5px solid var(--hmb-border-2); border-radius: 15px; transition: border-color .18s, box-shadow .18s; }
    .hmb-omni:focus-within { border-color: var(--hmb-accent); box-shadow: 0 0 0 4px var(--hmb-accent-lo); }
    .hmb-omni__ico { display: flex; padding-left: 18px; color: var(--hmb-accent); }
    .hmb-omni__ico svg { width: 20px; height: 20px; }
    .hmb-omni input { flex: 1; min-width: 0; height: 56px; padding: 0 16px; border: 0; outline: 0; background: transparent; color: var(--hmb-text); font-size: 1rem; font-weight: 500; box-shadow: none; }
    .hmb-omni input::placeholder { color: var(--hmb-muted); font-weight: 400; }
    .hmb-omni input:focus { box-shadow: none; }
    .hmb-omni__go { margin: 6px; height: 44px; padding: 0 20px; display: inline-flex; align-items: center; gap: 7px; border: 0; border-radius: 11px; cursor: pointer; font-weight: 700; font-size: .88rem; color: #fff; background: var(--hmb-grad); box-shadow: 0 6px 18px color-mix(in srgb, var(--hmb-accent) 35%, transparent); transition: filter .15s, transform .12s; }
    .hmb-omni__go:hover { filter: brightness(1.08); transform: translateY(-1px); }
    .hmb-omni__go svg { width: 16px; height: 16px; }

    .hmb-pills { display: flex; flex-wrap: wrap; align-items: center; gap: 9px; margin-top: 16px; }
    .hmb-pill { display: inline-flex; align-items: center; gap: 8px; padding: 8px 15px; border-radius: 12px; cursor: pointer; font-size: .82rem; font-weight: 700; color: var(--hmb-text-2); background: var(--hmb-surface-2); border: 1px solid var(--hmb-border); transition: all .15s; }
    .hmb-pill:hover { color: var(--hmb-text); border-color: var(--hmb-border-2); transform: translateY(-1px); }
    .hmb-pill.is-active { color: #fff; border-color: transparent; background: var(--hmb-grad); box-shadow: 0 6px 18px color-mix(in srgb, var(--hmb-accent) 32%, transparent); }
    .hmb-pill__dot { width: 8px; height: 8px; border-radius: 50%; background: var(--hmb-cf); }
    .hmb-pill.is-active .hmb-pill__dot { background: rgba(255,255,255,.9); }
    .hmb-filterbtn { margin-left: auto; }
    .hmb-filterbtn svg { width: 16px; height: 16px; }
    .hmb-filterbtn.is-on { color: var(--hmb-accent); border-color: color-mix(in srgb, var(--hmb-accent) 45%, var(--hmb-border)); background: var(--hmb-accent-lo); }
    .hmb-badge-count { display: inline-flex; align-items: center; justify-content: center; min-width: 18px; height: 18px; padding: 0 5px; border-radius: 999px; font-size: .66rem; font-weight: 800; color: #fff; background: var(--hmb-accent); }
    .hmb-filterpanel { margin-top: 14px; padding: 18px; border-radius: 16px; background: var(--hmb-surface-2); border: 1px solid var(--hmb-border); }
    .hmb-label { display: block; margin-bottom: 9px; font-size: .68rem; font-weight: 800; text-transform: uppercase; letter-spacing: .08em; color: var(--hmb-text-2); }
    .hmb-label span { font-weight: 500; text-transform: none; letter-spacing: 0; color: var(--hmb-muted); }
    .hmb-chips { display: flex; flex-wrap: wrap; gap: 7px; }
    .hmb-filterchip { display: inline-flex; align-items: center; gap: 6px; padding: 7px 10px; border-radius: 9px; cursor: pointer; font-size: .75rem; font-weight: 700; color: var(--hmb-text-2); background: var(--hmb-surface); border: 1px solid var(--hmb-border); transition: all .14s; }
    .hmb-filterchip:hover { color: var(--hmb-text); border-color: var(--hmb-border-2); }
    .hmb-filterchip.is-active { color: #fff; border-color: var(--hmb-accent); background: var(--hmb-accent); }
    .hmb-filterchip::before { content: ""; width: 6px; height: 6px; border-radius: 50%; background: currentColor; }
    .hmb-filteractions { display: flex; justify-content: flex-end; margin-top: 14px; }

    /* installed */
    .hmb-card { border-radius: 20px; background: var(--hmb-surface); border: 1px solid var(--hmb-border); box-shadow: var(--hmb-shadow); overflow: hidden; }
    .hmb-card__head { display: flex; flex-wrap: wrap; align-items: center; gap: 10px 12px; padding: 16px 20px; border-bottom: 1px solid var(--hmb-border); }
    .hmb-card__title { margin: 0; font-size: .95rem; font-weight: 800; letter-spacing: -.01em; }
    .hmb-card__count { font-size: .72rem; font-weight: 700; color: var(--hmb-muted); }
    .hmb-card__tools { margin-left: auto; display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
    .hmb-minisearch { display: inline-flex; align-items: center; gap: 7px; height: 32px; padding: 0 11px; border-radius: 9px; background: var(--hmb-surface-2); border: 1px solid var(--hmb-border); }
    .hmb-minisearch:focus-within { border-color: var(--hmb-accent); box-shadow: 0 0 0 3px var(--hmb-accent-lo); }
    .hmb-minisearch svg { width: 14px; height: 14px; color: var(--hmb-muted); }
    .hmb-minisearch input { width: 170px; max-width: 40vw; padding: 0; border: 0; outline: 0; background: transparent; color: var(--hmb-text); font-size: .8rem; box-shadow: none; }
    .hmb-minisearch input:focus { box-shadow: none; }
    .hmb-tool { display: inline-flex; align-items: center; gap: 7px; height: 32px; padding: 0 12px; border-radius: 9px; cursor: pointer; font-size: .76rem; font-weight: 700; text-decoration: none; color: var(--hmb-text-2); background: var(--hmb-surface-2); border: 1px solid var(--hmb-border); transition: all .15s; }
    .hmb-tool:hover { color: var(--hmb-text); border-color: var(--hmb-border-2); }
    .hmb-tool svg { width: 14px; height: 14px; }
    .hmb-tool--warn { color: #fff; border-color: transparent; background: linear-gradient(135deg, var(--hmb-warn), #d97706); }
    .hmb-tool--warn:hover { color: #fff; filter: brightness(1.08); }
    .hmb-list { max-height: 360px; overflow-y: auto; overscroll-behavior: contain; }
    .hmb-jar { display: flex; align-items: center; gap: 13px; padding: 11px 20px; border-top: 1px solid var(--hmb-border); }
    .hmb-jar:first-child { border-top: 0; }
    .hmb-jar__art { width: 38px; height: 38px; border-radius: 10px; object-fit: cover; border: 1px solid var(--hmb-border-2); background: var(--hmb-surface-3); }
    .hmb-jar__art--ph { display: flex; align-items: center; justify-content: center; color: var(--hmb-accent); background: var(--hmb-accent-lo); border-color: color-mix(in srgb, var(--hmb-accent) 26%, transparent); }
    .hmb-jar__art--ph svg { width: 18px; height: 18px; }
    .hmb-jar__body { flex: 1; min-width: 0; }
    .hmb-jar__name { display: flex; align-items: center; flex-wrap: wrap; gap: 7px; font-size: .88rem; font-weight: 750; }
    .hmb-jar__file { margin-top: 2px; font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: .72rem; color: var(--hmb-muted); word-break: break-all; }
    .hmb-jar__actions { display: flex; align-items: center; gap: 7px; flex-shrink: 0; }
    .hmb-iconbtn { width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center; border-radius: 9px; cursor: pointer; color: var(--hmb-text-2); background: var(--hmb-surface-2); border: 1px solid var(--hmb-border); transition: all .15s; }
    .hmb-iconbtn:hover { color: var(--hmb-text); border-color: var(--hmb-border-2); }
    .hmb-iconbtn svg { width: 15px; height: 15px; }
    .hmb-rm { display: inline-flex; align-items: center; gap: 6px; height: 32px; padding: 0 11px; border-radius: 9px; cursor: pointer; font-size: .74rem; font-weight: 700; color: var(--hmb-danger); background: color-mix(in srgb, var(--hmb-danger) 10%, transparent); border: 1px solid color-mix(in srgb, var(--hmb-danger) 30%, transparent); }
    .hmb-rm:hover { background: color-mix(in srgb, var(--hmb-danger) 18%, transparent); }
    .hmb-rm svg { width: 13px; height: 13px; }
    .hmb-empty-line { padding: 22px 20px; text-align: center; font-size: .83rem; color: var(--hmb-muted); }
    @media (max-width: 760px) { .hmb-jar { flex-wrap: wrap; } .hmb-jar__actions { width: 100%; justify-content: flex-end; } }

    /* chips */
    .hmb-chip { --c: #8b8aa3; display: inline-flex; align-items: center; gap: 5px; padding: 3px 8px; border-radius: 7px; font-size: .62rem; font-weight: 800; letter-spacing: .03em; text-transform: uppercase; white-space: nowrap;
        color: var(--c); background: color-mix(in srgb, var(--c) 14%, transparent); border: 1px solid color-mix(in srgb, var(--c) 38%, transparent); }
    .hmb-chip::before { content: ""; width: 6px; height: 6px; border-radius: 50%; background: var(--c); }
    .hmb-chip--plain::before { display: none; }
    .hmb-chip--src { color: #fff; background: var(--c); border-color: var(--c); }
    .hmb-chip--src::before { background: rgba(255,255,255,.9); }
    .hmb-chip--mono { text-transform: none; letter-spacing: 0; font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-weight: 600; }

    /* results */
    .hmb-feedhead { display: flex; align-items: baseline; justify-content: space-between; gap: 12px; padding: 0 4px; }
    .hmb-feedhead h3 { margin: 0; font-size: .95rem; font-weight: 800; letter-spacing: -.01em; }
    .hmb-feedhead span { font-size: .75rem; font-weight: 600; color: var(--hmb-muted); }
    .hmb-feed { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 14px; }
    .hmb-row { position: relative; display: flex; flex-wrap: wrap; align-content: flex-start; gap: 14px 16px; padding: 16px; border-radius: 16px; cursor: pointer; text-align: left;
        background: var(--hmb-surface); border: 1px solid var(--hmb-border); box-shadow: var(--hmb-shadow); transition: transform .16s cubic-bezier(.16,1,.3,1), border-color .16s, box-shadow .16s; }
    .hmb-row::before { content: ""; position: absolute; left: 0; top: 12px; bottom: 12px; width: 3px; border-radius: 3px; background: var(--hmb-accent); opacity: 0; transition: opacity .16s; }
    .hmb-row:hover { transform: translateY(-3px); border-color: color-mix(in srgb, var(--hmb-accent) 45%, var(--hmb-border)); box-shadow: 0 10px 28px color-mix(in srgb, var(--hmb-accent) 14%, transparent); }
    .hmb-row:hover::before { opacity: 1; }
    .hmb-row:focus-visible { outline: 2px solid var(--hmb-accent); outline-offset: 2px; }
    .hmb-row__art { width: 56px; height: 56px; flex-shrink: 0; border-radius: 13px; object-fit: cover; border: 1px solid var(--hmb-border-2); background: var(--hmb-surface-3); box-shadow: 0 4px 12px rgba(0,0,0,.18); }
    .hmb-row__body { flex: 1 1 200px; min-width: 0; }
    .hmb-row__title { display: flex; align-items: center; flex-wrap: wrap; gap: 8px; }
    .hmb-row__name { margin: 0; max-width: 100%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: .98rem; font-weight: 800; letter-spacing: -.01em; }
    .hmb-row__desc { margin: 6px 0 0; font-size: .79rem; line-height: 1.45; color: var(--hmb-text-2); display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
    .hmb-row__meta { display: flex; flex-wrap: wrap; align-items: center; gap: 14px; margin-top: 8px; font-size: .72rem; color: var(--hmb-muted); }
    .hmb-row__meta span { display: inline-flex; align-items: center; gap: 5px; }
    .hmb-row__meta svg { width: 13px; height: 13px; }
    .hmb-row__meta .author { font-weight: 600; color: var(--hmb-text-2); }
    .hmb-row__quick { flex: 1 1 100%; display: flex; gap: 7px; }
    .hmb-quick { display: inline-flex; align-items: center; justify-content: center; gap: 6px; min-height: 31px; padding: 6px 10px; border-radius: 9px; cursor: pointer; text-decoration: none;
        font-size: .7rem; font-weight: 700; color: var(--hmb-text-2); background: var(--hmb-surface-2); border: 1px solid var(--hmb-border); transition: all .14s; }
    .hmb-quick:hover { color: var(--hmb-text); border-color: var(--hmb-border-2); background: var(--hmb-surface-3); }
    .hmb-quick svg { width: 13px; height: 13px; }
    .hmb-quick--grow { flex: 1; }
    .hmb-row__cta { flex: 1 1 100%; display: flex; align-items: center; gap: 12px; }
    .hmb-cta { flex: 1; display: inline-flex; align-items: center; justify-content: center; gap: 7px; padding: 10px 16px; border-radius: 11px; font-size: .82rem; font-weight: 700; white-space: nowrap; }
    .hmb-cta svg { width: 15px; height: 15px; }
    .hmb-cta--install { color: #fff; background: var(--hmb-grad); box-shadow: 0 6px 16px color-mix(in srgb, var(--hmb-accent) 30%, transparent); }
    .hmb-row:hover .hmb-cta--install { filter: brightness(1.08); }
    .hmb-cta--installed { color: var(--hmb-success); background: color-mix(in srgb, var(--hmb-success) 13%, transparent); border: 1px solid color-mix(in srgb, var(--hmb-success) 35%, transparent); }
    .hmb-cta--update { color: #fff; background: linear-gradient(135deg, var(--hmb-warn), #d97706); }
    .hmb-cta--external { color: var(--hmb-warn); background: color-mix(in srgb, var(--hmb-warn) 12%, transparent); border: 1px solid color-mix(in srgb, var(--hmb-warn) 35%, transparent); }
    .hmb-row__chev { display: flex; color: var(--hmb-muted); transition: transform .16s, color .16s; }
    .hmb-row__chev svg { width: 18px; height: 18px; }
    .hmb-row:hover .hmb-row__chev { transform: translateX(3px); color: var(--hmb-accent); }

    .hmb-skel { display: flex; align-items: center; gap: 16px; padding: 16px; border-radius: 16px; background: var(--hmb-surface); border: 1px solid var(--hmb-border); }
    .hmb-shimmer { border-radius: 7px; background: linear-gradient(90deg, var(--hmb-surface-2) 25%, var(--hmb-surface-3) 50%, var(--hmb-surface-2) 75%); background-size: 1200px 100%; animation: hmb-shimmer 1.5s infinite linear; }
    .hmb-empty { display: flex; flex-direction: column; align-items: center; gap: 12px; padding: 60px 20px; text-align: center; border-radius: 20px; color: var(--hmb-muted); background: var(--hmb-surface); border: 1px dashed var(--hmb-border-2); }
    .hmb-empty__orb { width: 72px; height: 72px; display: flex; align-items: center; justify-content: center; border-radius: 20px; color: var(--hmb-accent); background: var(--hmb-accent-lo); border: 1px solid color-mix(in srgb, var(--hmb-accent) 30%, transparent); }
    .hmb-empty__orb svg { width: 34px; height: 34px; }
    .hmb-empty b { font-size: 1rem; color: var(--hmb-text); }
    .hmb-empty p { margin: 0; font-size: .86rem; }
    .hmb-alert { display: flex; gap: 13px; align-items: flex-start; padding: 16px 18px; border-radius: 16px; font-size: .85rem; color: var(--hmb-warn); background: color-mix(in srgb, var(--hmb-warn) 9%, var(--hmb-surface)); border: 1px solid color-mix(in srgb, var(--hmb-warn) 34%, transparent); }
    .hmb-alert svg { width: 20px; height: 20px; margin-top: 1px; }
    .hmb-alert p { margin: 4px 0 0; color: var(--hmb-text-2); }

    .hmb-btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; padding: 11px 20px; border-radius: 12px; border: 1px solid transparent; cursor: pointer; text-decoration: none; font-size: .86rem; font-weight: 700; transition: all .15s; }
    .hmb-btn svg { width: 16px; height: 16px; }
    .hmb-btn:disabled { opacity: .5; cursor: not-allowed; }
    .hmb-btn--primary { color: #fff; background: var(--hmb-grad); box-shadow: 0 8px 22px color-mix(in srgb, var(--hmb-accent) 30%, transparent); }
    .hmb-btn--primary:hover:not(:disabled) { filter: brightness(1.08); transform: translateY(-1px); }
    .hmb-btn--ghost { color: var(--hmb-text); background: var(--hmb-surface-2); border-color: var(--hmb-border-2); }
    .hmb-btn--ghost:hover { background: var(--hmb-surface-3); }
    .hmb-more { display: flex; justify-content: center; }
    .hmb-more .hmb-btn { min-width: 200px; }

    /* drawer */
    .hmb-scrim { position: fixed; inset: 0; z-index: 9990; background: rgba(8,6,22,.75); backdrop-filter: blur(6px); }
    .hmb-drawer { position: fixed; top: 0; right: 0; bottom: 0; z-index: 9991; width: 100%; max-width: 480px; display: flex; flex-direction: column;
        background: var(--hmb-surface); border-left: 1px solid var(--hmb-border-2); box-shadow: 0 24px 60px rgba(0,0,0,.4);
        transform: translateX(100%); visibility: hidden; transition: transform .32s cubic-bezier(.16,1,.3,1), visibility 0s linear .32s; }
    .hmb-drawer.is-open { transform: none; visibility: visible; transition: transform .32s cubic-bezier(.16,1,.3,1); }
    .hmb-drawer__busy { position: absolute; inset: 0; z-index: 5; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 14px; text-align: center;
        background: color-mix(in srgb, var(--hmb-surface) 88%, transparent); backdrop-filter: blur(4px); }
    .hmb-drawer__busy svg { width: 40px; height: 40px; color: var(--hmb-accent); }
    .hmb-drawer__busy b { font-size: 1rem; }
    .hmb-drawer__busy small { display: block; color: var(--hmb-text-2); }
    .hmb-dhero { position: relative; overflow: hidden; flex-shrink: 0; padding: 22px; border-bottom: 1px solid var(--hmb-border); }
    .hmb-dhero__bg { position: absolute; inset: 0; background-size: cover; background-position: center; filter: blur(26px) saturate(1.4); opacity: .5; transform: scale(1.3); }
    .hmb-dhero__fade { position: absolute; inset: 0; background: linear-gradient(180deg, color-mix(in srgb, var(--hmb-surface) 40%, transparent), var(--hmb-surface)); }
    .hmb-dhero__row { position: relative; display: flex; align-items: flex-start; gap: 15px; }
    .hmb-dhero__art { width: 64px; height: 64px; flex-shrink: 0; border-radius: 15px; object-fit: cover; border: 1px solid var(--hmb-border-2); box-shadow: 0 8px 22px rgba(0,0,0,.35); }
    .hmb-dhero__name { margin: 0; font-size: 1.12rem; font-weight: 800; line-height: 1.25; }
    .hmb-dhero__author { margin: 4px 0 0; font-size: .8rem; color: var(--hmb-text-2); }
    .hmb-close { margin-left: auto; width: 34px; height: 34px; flex-shrink: 0; display: flex; align-items: center; justify-content: center; border-radius: 10px; cursor: pointer; color: var(--hmb-muted); background: var(--hmb-surface-2); border: 1px solid var(--hmb-border); }
    .hmb-close:hover { color: var(--hmb-text); }
    .hmb-close svg { width: 18px; height: 18px; }
    .hmb-dbadge { position: relative; display: inline-flex; align-items: center; gap: 7px; margin-top: 14px; padding: 6px 14px; border-radius: 999px; font-size: .72rem; font-weight: 800; color: var(--hmb-accent); background: var(--hmb-accent-lo); border: 1px solid color-mix(in srgb, var(--hmb-accent) 34%, transparent); }
    .hmb-dbadge::before { content: ""; width: 8px; height: 8px; border-radius: 50%; background: var(--hmb-accent); }
    .hmb-drawer__body { flex: 1; overflow-y: auto; display: flex; flex-direction: column; gap: 20px; padding: 22px; }
    .hmb-versions { display: flex; flex-direction: column; gap: 8px; }
    .hmb-version { display: flex; align-items: center; gap: 12px; padding: 11px 13px; border-radius: 12px; cursor: pointer; background: var(--hmb-surface-2); border: 1.5px solid var(--hmb-border); transition: all .14s; }
    .hmb-version:hover { border-color: var(--hmb-border-2); }
    .hmb-version.is-active { border-color: var(--hmb-accent); box-shadow: 0 0 0 3px var(--hmb-accent-lo); }
    .hmb-version.is-disabled { opacity: .55; cursor: not-allowed; }
    .hmb-version input { accent-color: var(--hmb-accent); }
    .hmb-version__body { flex: 1; min-width: 0; }
    .hmb-version__name { font-size: .84rem; font-weight: 700; word-break: break-word; }
    .hmb-version__meta { display: flex; flex-wrap: wrap; align-items: center; gap: 6px 10px; margin-top: 4px; font-size: .72rem; color: var(--hmb-muted); }
    .hmb-note { display: flex; align-items: flex-start; gap: 11px; padding: 14px; border-radius: 13px; font-size: .8rem; line-height: 1.5; color: var(--hmb-text-2); background: var(--hmb-surface-2); border: 1px solid var(--hmb-border); }
    .hmb-note svg { width: 18px; height: 18px; margin-top: 1px; color: var(--hmb-accent); }
    .hmb-note--warn svg { color: var(--hmb-warn); }
    .hmb-check { display: flex; align-items: flex-start; gap: 9px; margin-top: 12px; padding-top: 12px; border-top: 1px solid var(--hmb-border); cursor: pointer; }
    .hmb-check input { width: 16px; height: 16px; margin: 2px 0 0; flex-shrink: 0; accent-color: var(--hmb-accent); cursor: pointer; }
    .hmb-check span { display: flex; flex-direction: column; gap: 2px; }
    .hmb-check strong { color: var(--hmb-text); font-weight: 600; }
    .hmb-check small { font-size: .75rem; color: var(--hmb-text-3, var(--hmb-text-2)); }
    .hmb-note ul { margin: 6px 0 0; padding: 0; list-style: none; display: flex; flex-wrap: wrap; gap: 6px; }
    .hmb-drawer__foot { flex-shrink: 0; display: flex; gap: 11px; padding: 18px 22px; border-top: 1px solid var(--hmb-border); }
    .hmb-drawer__foot .hmb-btn--primary { flex: 1; }

    /* details modal */
    .hmb-info { position: fixed; left: 50%; top: 50%; z-index: 9993; width: min(860px, calc(100vw - 28px)); max-height: min(82vh, 760px); display: flex; flex-direction: column; overflow: hidden; transform: translate(-50%, -50%);
        border-radius: 20px; background: var(--hmb-surface); border: 1px solid var(--hmb-border-2); box-shadow: 0 28px 80px rgba(0,0,0,.5); }
    .hmb-info__head { display: flex; align-items: center; gap: 13px; padding: 16px 18px; border-bottom: 1px solid var(--hmb-border); }
    .hmb-info__art { width: 44px; height: 44px; border-radius: 11px; object-fit: cover; border: 1px solid var(--hmb-border-2); }
    .hmb-info__title { flex: 1; min-width: 0; }
    .hmb-info__title .hmb-eyebrow { margin: 0 0 2px; font-size: .62rem; }
    .hmb-info__name { margin: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: 1.05rem; font-weight: 800; }
    .hmb-tabs { display: inline-flex; gap: 4px; padding: 4px; border-radius: 12px; background: var(--hmb-surface-2); border: 1px solid var(--hmb-border); }
    .hmb-tab { display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border: 0; border-radius: 8px; cursor: pointer; font-size: .76rem; font-weight: 700; color: var(--hmb-text-2); background: transparent; }
    .hmb-tab svg { width: 14px; height: 14px; }
    .hmb-tab.is-active { color: #fff; background: var(--hmb-grad); }
    .hmb-info__body { padding: 20px; overflow: auto; }
    .hmb-desc { font-size: .88rem; line-height: 1.65; color: var(--hmb-text-2); overflow-wrap: anywhere; }
    .hmb-desc img { max-width: 100%; height: auto; border-radius: 10px; }
    .hmb-desc a { color: var(--hmb-accent); }
    .hmb-desc h1, .hmb-desc h2, .hmb-desc h3, .hmb-desc h4 { margin: 1.1em 0 .5em; font-weight: 800; color: var(--hmb-text); }
    .hmb-desc p { margin: 0 0 .8em; }
    .hmb-desc ul, .hmb-desc ol { margin: 0 0 .8em; padding-left: 1.3em; }
    .hmb-desc ul { list-style: disc; }
    .hmb-desc ol { list-style: decimal; }
    .hmb-gallery { display: grid; grid-template-columns: repeat(auto-fill, minmax(210px, 1fr)); gap: 12px; }
    .hmb-shot { display: block; overflow: hidden; border-radius: 13px; text-decoration: none; background: var(--hmb-surface-2); border: 1px solid var(--hmb-border); }
    .hmb-shot img { display: block; width: 100%; aspect-ratio: 16 / 9; object-fit: cover; background: var(--hmb-surface-3); }
    .hmb-shot span { display: block; padding: 9px 10px; font-size: .72rem; color: var(--hmb-text-2); }
    .hmb-info__foot { display: flex; justify-content: flex-end; gap: 9px; padding: 14px 18px; border-top: 1px solid var(--hmb-border); }
    .hmb-info__foot .hmb-btn { padding: 9px 16px; }
    @media (max-width: 560px) { .hmb-hero__title { font-size: 1.25rem; } .hmb-drawer { max-width: 100%; } }
</style>

<div class="hmb"
     x-data="{ filtersOpen: false, installing: false, q: '' }"
     x-on:hmb-done.window="installing = false"
     @if($this->isConfigured()) wire:init="loadPage" @endif>
<div class="hmb-shell">

    {{-- ══════════ Hero ══════════ --}}
    <div class="hmb-hero hmb-rise">
        <div class="hmb-hero__grid"></div>
        <div class="hmb-hero__glow"></div>

        <p class="hmb-eyebrow">{{ $svg('cube') }} {{ $t('eyebrow') }}</p>
        <h1 class="hmb-hero__title">{{ $t('hero_title') }}</h1>
        <p class="hmb-hero__sub">{!! $t('hero_sub', ['folder' => '<code class="hmb-code">'.e($folder).'</code>']) !!}</p>

        <form class="hmb-omni" wire:submit="searchMods">
            <span class="hmb-omni__ico">{{ $svg('search') }}</span>
            <input type="text" wire:model="search" placeholder="{{ $t('search_placeholder') }}" @disabled(!$this->isConfigured())>
            <button type="submit" class="hmb-omni__go" @disabled(!$this->isConfigured())>{{ $svg('arrow') }} {{ $t('search') }}</button>
        </form>

        <div class="hmb-pills">
            @if(trim($search) !== '')
                <button type="button" wire:click="setSort('relevance')" class="hmb-pill {{ $sort === 'relevance' ? 'is-active' : '' }}"><span class="hmb-pill__dot"></span>{{ trans('hytale-curseforge::strings.sort.relevance') }}</button>
            @endif
            @foreach($this->getSortOptions() as $value => $label)
                <button type="button" wire:click="setSort(@js($value))" class="hmb-pill {{ $sort === $value ? 'is-active' : '' }}"><span class="hmb-pill__dot"></span>{{ $label }}</button>
            @endforeach

            <button type="button" class="hmb-pill hmb-filterbtn {{ count($categories) ? 'is-on' : '' }}" @click="filtersOpen = !filtersOpen">
                {{ $svg('filter') }} {{ $t('filters') }}
                @if(count($categories))<span class="hmb-badge-count">{{ count($categories) }}</span>@endif
            </button>
        </div>

        <div class="hmb-filterpanel" x-show="filtersOpen" x-cloak x-transition>
            <label class="hmb-label">{{ $t('categories') }} <span>{{ $t('pick_any') }}</span></label>
            <div class="hmb-chips">
                @forelse($categoryOptions as $id => $name)
                    <button type="button" wire:click="toggleCategory({{ (int) $id }})" class="hmb-filterchip {{ in_array((int) $id, $categories, true) ? 'is-active' : '' }}">{{ $name }}</button>
                @empty
                    <span class="hmb-card__count">{{ $t('no_categories') }}</span>
                @endforelse
            </div>
            @if(count($categories))
                <div class="hmb-filteractions">
                    <button type="button" class="hmb-btn hmb-btn--ghost" wire:click="clearFilters">{{ $t('clear_filters') }}</button>
                </div>
            @endif
        </div>
    </div>

    @if(!$this->isConfigured())
        <div class="hmb-alert hmb-rise">
            {{ $svg('key') }}
            <div><b>{{ trans('hytale-curseforge::strings.page.not_configured') }}</b><p>{{ trans('hytale-curseforge::strings.page.not_configured_body') }}</p></div>
        </div>
    @endif

    {{-- ══════════ Installed mods ══════════ --}}
    <div class="hmb-card hmb-rise">
        <div class="hmb-card__head">
            <h3 class="hmb-card__title">{{ $t('installed_title') }}</h3>
            <span class="hmb-card__count">{{ trans_choice('hytale-curseforge::strings.ui.files', count($installed), ['count' => count($installed)]) }}</span>
            <span class="hmb-code">{{ $folder }}</span>
            <div class="hmb-card__tools">
                @if(count($installed))
                    <label class="hmb-minisearch">{{ $svg('search') }}<input type="text" x-model="q" placeholder="{{ $t('filter_installed') }}"></label>
                @endif
                @if(count($updatable))
                    <button type="button" class="hmb-tool hmb-tool--warn" wire:click="updateAll" wire:confirm="{{ $t('update_all_confirm', ['count' => count($updatable)]) }}">
                        {{ $svg('refresh') }} {{ trans('hytale-curseforge::strings.actions.update_all', ['count' => count($updatable)]) }}
                    </button>
                @endif
                @if($url = $this->getFilesUrl())
                    <a class="hmb-tool" href="{{ $url }}" target="_blank">{{ $svg('folder') }} {{ $t('open_folder') }}</a>
                @endif
                <button type="button" class="hmb-tool" wire:click="loadInstalled" wire:loading.attr="disabled" wire:target="loadInstalled">
                    <span wire:loading.class="hmb-spin" wire:target="loadInstalled" style="display:flex">{{ $svg('refresh') }}</span> {{ $t('refresh') }}
                </button>
            </div>
        </div>

        <div class="hmb-list">
            @if(!$installedReady)
                @foreach(range(1, 2) as $_)
                    <div class="hmb-jar">
                        <div class="hmb-shimmer" style="width:38px;height:38px;border-radius:10px"></div>
                        <div style="flex:1;display:flex;flex-direction:column;gap:7px"><div class="hmb-shimmer" style="height:12px;width:30%"></div><div class="hmb-shimmer" style="height:10px;width:45%"></div></div>
                    </div>
                @endforeach
            @else
                @forelse($installed as $mod)
                    <div class="hmb-jar" wire:key="jar-{{ md5($mod['filename']) }}" data-name="{{ strtolower($mod['name'].' '.$mod['filename']) }}" x-show="!q || $el.dataset.name.includes(q.toLowerCase())">
                        @if($mod['logo'])
                            <img class="hmb-jar__art" src="{{ $mod['logo'] }}" alt="" loading="lazy">
                        @else
                            <span class="hmb-jar__art hmb-jar__art--ph">{{ $svg('cube') }}</span>
                        @endif
                        <div class="hmb-jar__body">
                            <div class="hmb-jar__name">
                                {{ $mod['name'] }}
                                {{-- Many mods name their version after the file, which the line below already shows. --}}
                                @if($mod['installed_version'] && $mod['installed_version'] !== $mod['filename'])
                                    <span class="hmb-chip hmb-chip--plain hmb-chip--mono">{{ $mod['installed_version'] }}</span>
                                @endif
                                @if($mod['update_available'])
                                    <span class="hmb-chip" style="--c:var(--hmb-warn)">{{ $t('update_to', ['version' => $mod['latest_file']['displayName'] ?? '']) }}</span>
                                @elseif($mod['identified'])
                                    <span class="hmb-chip" style="--c:var(--hmb-success)">{{ trans('hytale-curseforge::strings.page.up_to_date') }}</span>
                                @else
                                    <span class="hmb-chip">{{ trans('hytale-curseforge::strings.page.not_on_curseforge') }}</span>
                                @endif
                            </div>
                            <div class="hmb-jar__file">{{ $mod['filename'] }} · {{ $this->formatSize($mod['size']) }}</div>
                        </div>
                        <div class="hmb-jar__actions">
                            @if($mod['update_available'] && $mod['allow_distribution'])
                                <button type="button" class="hmb-tool hmb-tool--warn" wire:click="updateInstalled(@js($mod['filename']))" @click="installing = true">{{ $svg('refresh') }} {{ trans('hytale-curseforge::strings.actions.update') }}</button>
                            @elseif($mod['update_available'] && $mod['url'])
                                <a class="hmb-tool" href="{{ $mod['url'] }}" target="_blank" rel="noopener noreferrer" title="{{ trans('hytale-curseforge::strings.page.distribution_disabled_hint') }}">{{ $svg('external') }} {{ trans('hytale-curseforge::strings.actions.manual_download') }}</a>
                            @endif
                            @if($mod['identified'])
                                <button type="button" class="hmb-iconbtn" title="{{ trans('hytale-curseforge::strings.actions.details') }}" wire:click="openInfo({{ (int) $mod['mod_id'] }})">{{ $svg('info') }}</button>
                            @endif
                            @if($this->canDelete())
                                <button type="button" class="hmb-rm" wire:click="removeInstalled(@js($mod['filename']))" wire:confirm="{{ $t('remove_confirm', ['file' => $mod['filename']]) }}">{{ $svg('trash') }} {{ $t('remove') }}</button>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="hmb-empty-line">{{ $installedError ? $t('installed_error') : $t('installed_empty', ['folder' => $folder]) }}</div>
                @endforelse
            @endif
        </div>
    </div>

    {{-- ══════════ Results ══════════ --}}
    @if($this->isConfigured())
        @if(!$ready)
            <div class="hmb-feed">
                @foreach(range(1, 6) as $_)
                    <div class="hmb-skel">
                        <div class="hmb-shimmer" style="width:56px;height:56px;border-radius:13px;flex-shrink:0"></div>
                        <div style="flex:1;display:flex;flex-direction:column;gap:9px">
                            <div class="hmb-shimmer" style="height:15px;width:40%"></div>
                            <div class="hmb-shimmer" style="height:11px;width:70%"></div>
                            <div class="hmb-shimmer" style="height:10px;width:45%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        @elseif(count($items))
            <div class="hmb-feedhead">
                <h3>{{ trim($search) !== '' ? $t('results') : $t('popular') }}</h3>
                <span>{{ $t('showing', ['count' => number_format(count($items)), 'total' => number_format($total)]) }}</span>
            </div>
            <div class="hmb-feed">
                @foreach($items as $i => $item)
                    @php $installedMod = $this->installedFor((int) $item['mod_id']); @endphp
                    <div class="hmb-row hmb-rise" style="animation-delay: {{ min(($i % 24) * 35, 300) }}ms" role="button" tabindex="0"
                         wire:key="mod-{{ $item['mod_id'] }}"
                         wire:click="openInstall({{ (int) $item['mod_id'] }})"
                         @keydown.enter="$wire.openInstall({{ (int) $item['mod_id'] }})">
                        @if($item['logo'])
                            <img class="hmb-row__art" src="{{ $item['logo'] }}" alt="" loading="lazy">
                        @else
                            <span class="hmb-row__art hmb-jar__art--ph" style="display:flex">{{ $svg('cube') }}</span>
                        @endif
                        <div class="hmb-row__body">
                            <div class="hmb-row__title">
                                <h3 class="hmb-row__name">{{ $item['name'] }}</h3>
                                <span class="hmb-chip hmb-chip--src" style="--c:var(--hmb-cf)">CurseForge</span>
                                @if($installedMod)
                                    <span class="hmb-chip" style="--c:{{ $installedMod['update_available'] ? 'var(--hmb-warn)' : 'var(--hmb-success)' }}">{{ $installedMod['update_available'] ? trans('hytale-curseforge::strings.page.update_available') : trans('hytale-curseforge::strings.actions.installed') }}</span>
                                @endif
                            </div>
                            @if($item['summary'])
                                <p class="hmb-row__desc">{{ $item['summary'] }}</p>
                            @endif
                            <div class="hmb-row__meta">
                                @if($item['author'])<span class="author">{{ $item['author'] }}</span>@endif
                                <span title="{{ trans('hytale-curseforge::strings.table.downloads') }}">{{ $svg('download') }} {{ $this->formatNumber($item['downloads']) }}</span>
                                @if($item['date_modified'])<span>{{ $svg('refresh') }} {{ $this->formatDate($item['date_modified']) }}</span>@endif
                            </div>
                        </div>

                        <div class="hmb-row__quick">
                            <button type="button" class="hmb-quick hmb-quick--grow" wire:click.stop="openInfo({{ (int) $item['mod_id'] }}, 'description')">{{ $svg('text') }} {{ trans('hytale-curseforge::strings.details.description') }}</button>
                            <button type="button" class="hmb-quick hmb-quick--grow" wire:click.stop="openInfo({{ (int) $item['mod_id'] }}, 'gallery')">{{ $svg('image') }} {{ trans('hytale-curseforge::strings.details.gallery') }}{{ count($item['screenshots']) ? ' · '.count($item['screenshots']) : '' }}</button>
                            @if($item['url'])
                                <a class="hmb-quick" href="{{ $item['url'] }}" target="_blank" rel="noopener noreferrer" @click.stop>{{ $svg('external') }} {{ $t('open') }}</a>
                            @endif
                        </div>

                        <div class="hmb-row__cta">
                            @if($installedMod && !$installedMod['update_available'])
                                <span class="hmb-cta hmb-cta--installed">{{ $svg('check') }} {{ trans('hytale-curseforge::strings.actions.installed') }}</span>
                            @elseif($installedMod)
                                <span class="hmb-cta hmb-cta--update">{{ $svg('refresh') }} {{ trans('hytale-curseforge::strings.actions.update') }}</span>
                            @elseif(!$item['allow_distribution'])
                                <span class="hmb-cta hmb-cta--external">{{ $svg('external') }} {{ trans('hytale-curseforge::strings.actions.manual_download') }}</span>
                            @else
                                <span class="hmb-cta hmb-cta--install">{{ $svg('download') }} {{ trans('hytale-curseforge::strings.actions.install') }}</span>
                            @endif
                            <span class="hmb-row__chev">{{ $svg('chev') }}</span>
                        </div>
                    </div>
                @endforeach
            </div>

            @if($this->hasMore())
                <div class="hmb-more">
                    <button type="button" class="hmb-btn hmb-btn--ghost" wire:click="loadMore" wire:loading.attr="disabled" wire:target="loadMore">
                        <span wire:loading.remove wire:target="loadMore">{{ $t('load_more') }}</span>
                        <span wire:loading wire:target="loadMore">{{ $t('loading') }}</span>
                    </button>
                </div>
            @endif
        @else
            <div class="hmb-empty hmb-rise">
                <div class="hmb-empty__orb">{{ $svg('cube') }}</div>
                <b>{{ trans('hytale-curseforge::strings.page.no_results') }}</b>
                <p>{{ $t('no_results_hint') }}</p>
            </div>
        @endif
    @endif

    {{-- ══════════ Install drawer + details modal (moved to <body> so they cover the whole panel) ══════════ --}}
    <template x-teleport="body">
    <div class="hmb">
        <div class="hmb-scrim" x-show="$wire.drawerOpen || $wire.infoOpen" x-cloak x-transition.opacity
             @click="$wire.drawerOpen ? $wire.closeDrawer() : $wire.closeInfo()"
             @keydown.escape.window="$wire.infoOpen ? $wire.closeInfo() : $wire.closeDrawer()"></div>

        <div class="hmb-drawer" :class="{ 'is-open': $wire.drawerOpen }" x-cloak>
            <div class="hmb-drawer__busy" x-show="installing" x-cloak x-transition.opacity>
                {{ $svg('refresh', 'hmb-spin') }}
                <div><b>{{ $t('installing') }}</b><small>{{ $t('installing_hint', ['folder' => $folder]) }}</small></div>
            </div>

            @if($drawerMod)
                @php
                    $drawerInstalled = $this->installedFor((int) $drawerMod['mod_id']);
                    $selectedFile = $this->selectedDrawerFile();
                    $dependencies = $this->selectedFileDependencies();
                @endphp
                <div class="hmb-dhero">
                    @if($drawerMod['logo_large'])<div class="hmb-dhero__bg" style="background-image:url('{{ $drawerMod['logo_large'] }}')"></div>@endif
                    <div class="hmb-dhero__fade"></div>
                    <div class="hmb-dhero__row">
                        @if($drawerMod['logo_large'])<img class="hmb-dhero__art" src="{{ $drawerMod['logo_large'] }}" alt="">@endif
                        <div style="min-width:0">
                            <h3 class="hmb-dhero__name">{{ $drawerMod['name'] }}</h3>
                            @if($drawerMod['author'])<p class="hmb-dhero__author">{{ trans('hytale-curseforge::strings.page.by_author', ['author' => $drawerMod['author']]) }}</p>@endif
                        </div>
                        <button type="button" class="hmb-close" wire:click="closeDrawer" aria-label="{{ trans('hytale-curseforge::strings.actions.close') }}">{{ $svg('close') }}</button>
                    </div>
                    <span class="hmb-dbadge">{{ $drawerInstalled ? $t('drawer_badge_update') : $t('drawer_badge_install') }}</span>
                </div>

                <div class="hmb-drawer__body" wire:key="drawer-{{ $drawerMod['mod_id'] }}">
                    <div>
                        <label class="hmb-label">{{ $t('version') }}</label>
                        @if(empty($drawerFiles))
                            <p class="hmb-card__count">{{ trans('hytale-curseforge::strings.version.none') }}</p>
                        @else
                            <div class="hmb-versions">
                                @foreach(array_slice($drawerFiles, 0, 15) as $file)
                                    @php
                                        $downloadable = $this->isDownloadable($file);
                                        $isCurrent = $drawerInstalled && $drawerInstalled['installed_file_id'] === (int) $file['id'];
                                        $type = (int) ($file['releaseType'] ?? 0);
                                    @endphp
                                    <label class="hmb-version {{ (string) $drawerFileId === (string) $file['id'] ? 'is-active' : '' }} {{ $downloadable ? '' : 'is-disabled' }}" wire:key="file-{{ $file['id'] }}">
                                        <input type="radio" wire:model.live="drawerFileId" value="{{ $file['id'] }}" @disabled(!$downloadable)>
                                        <div class="hmb-version__body">
                                            <div class="hmb-version__name">{{ $file['displayName'] ?? $file['fileName'] }}</div>
                                            <div class="hmb-version__meta">
                                                <span class="hmb-chip" style="--c:{{ $type === 1 ? 'var(--hmb-success)' : ($type === 2 ? 'var(--hmb-warn)' : 'var(--hmb-danger)') }}">{{ $this->releaseTypeLabel($type) }}</span>
                                                <span>{{ $this->formatDate($file['fileDate'] ?? null) }}</span>
                                                @if($isCurrent)<span class="hmb-chip" style="--c:var(--hmb-success)">{{ trans('hytale-curseforge::strings.actions.installed') }}</span>@endif
                                            </div>
                                        </div>
                                    </label>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    @if(!$drawerMod['allow_distribution'])
                        <div class="hmb-note hmb-note--warn">{{ $svg('warn') }}<div>{{ trans('hytale-curseforge::strings.page.distribution_disabled_hint') }}</div></div>
                    @endif

                    @if(count($dependencies))
                        <div class="hmb-note hmb-note--warn">
                            {{ $svg('link') }}
                            <div>
                                {{ $t('requires') }}
                                <ul>
                                    @foreach($dependencies as $dependency)
                                        <li><span class="hmb-chip" style="--c:{{ $dependency['installed'] ? 'var(--hmb-success)' : 'var(--hmb-warn)' }}">{{ $dependency['name'] }}{{ $dependency['installed'] ? ' ✓' : '' }}</span></li>
                                    @endforeach
                                </ul>
                                @if($drawerMod['allow_distribution'] && collect($dependencies)->contains('installed', false))
                                    <label class="hmb-check">
                                        <input type="checkbox" wire:model="withDependencies">
                                        <span><strong>{{ $t('install_dependencies') }}</strong><small>{{ $t('install_dependencies_hint') }}</small></span>
                                    </label>
                                @endif
                            </div>
                        </div>
                    @endif

                    <div class="hmb-note">
                        {{ $svg('folder') }}
                        <div>{!! $t('destination', ['folder' => '<code class="hmb-code">'.e($folder).'</code>']) !!}
                            @if($drawerInstalled) {{ $t('replaces', ['file' => $drawerInstalled['filename']]) }} @endif
                        </div>
                    </div>
                </div>

                <div class="hmb-drawer__foot">
                    <button type="button" class="hmb-btn hmb-btn--ghost" wire:click="closeDrawer">{{ $t('cancel') }}</button>
                    @if($drawerMod['allow_distribution'])
                        <button type="button" class="hmb-btn hmb-btn--primary" @disabled(!$selectedFile || ($drawerInstalled && $drawerInstalled['installed_file_id'] === (int) ($selectedFile['id'] ?? 0)))
                                @click="installing = true" wire:click="installSelected">
                            {{ $svg('download') }} {{ $drawerInstalled ? $t('install_version') : trans('hytale-curseforge::strings.actions.install') }}
                        </button>
                    @elseif($drawerMod['url'])
                        <a class="hmb-btn hmb-btn--primary" href="{{ $drawerMod['url'] }}" target="_blank" rel="noopener noreferrer">{{ $svg('external') }} {{ trans('hytale-curseforge::strings.actions.manual_download') }}</a>
                    @endif
                </div>
            @endif
        </div>

        <div class="hmb-info" x-show="$wire.infoOpen" x-cloak x-transition.opacity>
            @if($infoMod)
                <div class="hmb-info__head">
                    @if($infoMod['logo'])<img class="hmb-info__art" src="{{ $infoMod['logo'] }}" alt="">@endif
                    <div class="hmb-info__title">
                        <p class="hmb-eyebrow">{{ $t('mod_details') }}</p>
                        <h3 class="hmb-info__name">{{ $infoMod['name'] }}</h3>
                    </div>
                    <div class="hmb-tabs">
                        <button type="button" class="hmb-tab {{ $infoTab === 'description' ? 'is-active' : '' }}" wire:click="$set('infoTab', 'description')">{{ $svg('text') }} {{ trans('hytale-curseforge::strings.details.description') }}</button>
                        <button type="button" class="hmb-tab {{ $infoTab === 'gallery' ? 'is-active' : '' }}" wire:click="$set('infoTab', 'gallery')">{{ $svg('image') }} {{ trans('hytale-curseforge::strings.details.gallery') }}{{ count($infoMod['screenshots']) ? ' · '.count($infoMod['screenshots']) : '' }}</button>
                    </div>
                    <button type="button" class="hmb-close" wire:click="closeInfo" aria-label="{{ trans('hytale-curseforge::strings.actions.close') }}">{{ $svg('close') }}</button>
                </div>
                <div class="hmb-info__body">
                    @if($infoTab === 'gallery')
                        @if(count($infoMod['screenshots']))
                            <div class="hmb-gallery">
                                @foreach($infoMod['screenshots'] as $shot)
                                    <a class="hmb-shot" href="{{ $shot['url'] }}" target="_blank" rel="noopener noreferrer">
                                        <img src="{{ $shot['thumbnail'] }}" alt="{{ $shot['title'] }}" loading="lazy">
                                        @if($shot['title'])<span>{{ $shot['title'] }}</span>@endif
                                    </a>
                                @endforeach
                            </div>
                        @else
                            <div class="hmb-empty-line">{{ $t('no_gallery') }}</div>
                        @endif
                    @elseif($infoHtml !== '')
                        {{-- sanitized in HytaleModsPage::openInfo() --}}
                        <div class="hmb-desc">{!! $infoHtml !!}</div>
                    @else
                        <div class="hmb-empty-line">{{ $infoMod['summary'] ?: $t('no_description') }}</div>
                    @endif
                </div>
                <div class="hmb-info__foot">
                    @if($infoMod['url'])
                        <a class="hmb-btn hmb-btn--ghost" href="{{ $infoMod['url'] }}" target="_blank" rel="noopener noreferrer">{{ $svg('external') }} {{ trans('hytale-curseforge::strings.actions.open_curseforge') }}</a>
                    @endif
                    <button type="button" class="hmb-btn hmb-btn--primary" wire:click="openInstall({{ (int) $infoMod['mod_id'] }})">{{ $svg('download') }} {{ $t('choose_version') }}</button>
                </div>
            @endif
        </div>
    </div>
    </template>

</div>
</div>
</x-filament-panels::page>
