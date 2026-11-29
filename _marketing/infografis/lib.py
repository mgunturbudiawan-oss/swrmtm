"""Shared helpers for the infographic builders (build.py renders every page to PNG)."""
import pathlib

D = pathlib.Path(__file__).parent
CSS = (D / 'common.css').read_text(encoding='utf-8')
FERRY = (D / 'ferry.svg.html').read_text(encoding='utf-8')
LOGO = (D / '..' / 'logo.png').resolve().as_uri()
FONT = ('<link rel="preconnect" href="https://fonts.googleapis.com">'
        '<link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">')


def page(title, extra_css, body):
    return (f'<!doctype html><html lang="id"><head><meta charset="utf-8"><title>{title}</title>{FONT}'
            f'<style>{CSS}{extra_css}</style></head><body><div class="page"><div class="grid-bg"></div>'
            f'<div class="top"><img src="{LOGO}" alt="SuaraMaritim"><span class="chip"><i></i>Infografis</span></div>{body}</div></body></html>')


def foot(src):
    return f'<div class="foot"><span class="src"><b>Sumber:</b> {src}</span><b>suaramaritim.com</b></div>'


def svg(path, color='#fff', fill='none', w=1.8):
    return (f'<svg viewBox="0 0 24 24" fill="{fill}" stroke="{color}" stroke-width="{w}" '
            f'stroke-linecap="round" stroke-linejoin="round">{path}</svg>')


ICONS = {
    'vest': '<path d="M9 3 5 6l1 5v9h4V11M15 3l4 3-1 5v9h-4V11M9 3c0 2 1.2 3 3 3s3-1 3-3M10 15h4"/>',
    'exit': '<path d="M14 4h5a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1h-5"/><path d="M4 12h10M10 8l4 4-4 4"/>',
    'ear': '<path d="M7 9a5 5 0 1 1 10 0c0 3-3 3-3 6a2.5 2.5 0 0 1-5 0"/><path d="M12 9a1.5 1.5 0 0 1 3 0"/>',
    'cloud': '<path d="M7 18a4 4 0 0 1-.5-7.97A5.5 5.5 0 0 1 17 9a4.5 4.5 0 0 1 .5 9z"/><path d="m11 14-2 4h3l-1 3"/>',
    'ticket': '<path d="M3 8a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v2a2 2 0 0 0 0 4v2a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-2a2 2 0 0 0 0-4z"/><path d="M14 6v12" stroke-dasharray="2 2"/>',
    'nosmoke': '<circle cx="12" cy="12" r="9"/><path d="m5.6 5.6 12.8 12.8M8 14h8M16 11v3"/>',
    'buoy': '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="3.5"/><path d="m5.6 5.6 3.9 3.9M14.5 14.5l3.9 3.9M18.4 5.6l-3.9 3.9M9.5 14.5l-3.9 3.9"/>',
    'raft': '<path d="M3 13a9 7 0 0 1 18 0z"/><path d="M3 13h18v3a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>',
    'bell': '<path d="M6 17V11a6 6 0 0 1 12 0v6l2 2H4z"/><path d="M10 21a2 2 0 0 0 4 0"/>',
    'fire': '<path d="M10 3h4v3h-4zM12 6v2M9 8h6a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H9a2 2 0 0 1-2-2v-9a2 2 0 0 1 2-2z"/><path d="M17 5h3v3"/>',
    'radio': '<circle cx="12" cy="12" r="2"/><path d="M7.5 7.5a6.4 6.4 0 0 0 0 9M16.5 7.5a6.4 6.4 0 0 1 0 9M4.7 4.7a10.4 10.4 0 0 0 0 14.6M19.3 4.7a10.4 10.4 0 0 1 0 14.6"/>',
    'scale': '<path d="M12 3v18M7 21h10M5 7h14"/><path d="m5 7-3 7a3 3 0 0 0 6 0zM19 7l-3 7a3 3 0 0 0 6 0z"/>',
    'book': '<path d="M4 5a2 2 0 0 1 2-2h13v16H6a2 2 0 0 0-2 2z"/><path d="M4 21a2 2 0 0 1 2-2h13"/>',
    'anchor': '<circle cx="12" cy="5" r="2"/><path d="M12 7v14M5 12H3a9 9 0 0 0 18 0h-2M8 11h8"/>',
    'check': '<path d="m5 12 5 5 9-10"/>',
    'clock': '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    'phone': '<rect x="7" y="2.5" width="10" height="19" rx="2.5"/><path d="M11 18.5h2"/>',
    'sun': '<circle cx="12" cy="12" r="4"/><path d="M12 2v2.5M12 19.5V22M2 12h2.5M19.5 12H22M4.9 4.9l1.8 1.8M17.3 17.3l1.8 1.8M4.9 19.1l1.8-1.8M17.3 6.7l1.8-1.8"/>',
    'car': '<path d="M4 16v-4l2-5h12l2 5v4zM4 16v2M20 16v2"/><circle cx="8" cy="14" r=".8"/><circle cx="16" cy="14" r=".8"/>',
    'pin': '<path d="M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>',
    'ship': '<path d="M3 17 5 11h14l2 6a4 4 0 0 1-4 3H7a4 4 0 0 1-4-3zM8 11V6h8v5M12 6V3"/>',
    'users': '<circle cx="9" cy="8" r="3.2"/><path d="M3 20a6 6 0 0 1 12 0M16 5a3 3 0 0 1 0 6M18 14a6 6 0 0 1 3 6"/>',
    'doc': '<path d="M6 3h8l4 4v14H6z"/><path d="M14 3v4h4M9 12h6M9 16h6"/>',
    'leaf': '<path d="M5 19C5 10 10 5 20 4c0 10-5 15-14 15zM5 19l8-8"/>',
    'heart': '<path d="M12 20s-8-5-8-11a4.5 4.5 0 0 1 8-2.5A4.5 4.5 0 0 1 20 9c0 6-8 11-8 11z"/>',
    'shield': '<path d="M12 3 4 6v6c0 4.5 3.2 7.8 8 9 4.8-1.2 8-4.5 8-9V6z"/><path d="m9 12 2.2 2.2L15.5 10"/>',
    'cross': '<path d="M10 3h4v7h7v4h-7v7h-4v-7H3v-4h7z"/>',
    'key': '<circle cx="8" cy="15" r="4"/><path d="m11 12 9-9M16 7l3 3"/>',
    'warn': '<path d="M12 3 2 20h20z"/><path d="M12 10v4M12 17.5v.5"/>',
}


def ic(name, bg, color='#fff', size=76):
    return (f'<div class="ico" style="background:{bg};width:{size}px;height:{size}px">'
            f'{svg(ICONS[name], color)}</div>')


def write(name, html):
    p = D / f'{name}.html'
    p.write_text(html, encoding='utf-8')
    return p
