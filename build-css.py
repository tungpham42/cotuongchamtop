#!/usr/bin/env python3
"""
Build helper for PageSpeed:
  public/css/full.css      -> public/css/full.min.css      (minified, loaded async)
  public/css/full.css      -> public/css/critical.min.css  (above-the-fold subset, inlined in <head>)

Usage (from repo root):  python3 scripts/build-css.py
Re-run it whenever public/css/full.css changes, then bump the ?v= in head.blade.php.
Critical = design tokens (:root / html[data-*-theme] custom properties), html/body/*
base rules, @font-face, and the site header / navbar. Everything else loads async.
"""
import re, sys, pathlib

SRC = pathlib.Path('public/css/full.css')
OUT_MIN = pathlib.Path('public/css/full.min.css')
OUT_CRIT = pathlib.Path('public/css/critical.min.css')
OUT_THEMES = pathlib.Path('public/css/critical-themes.min.css')

# Default tokens stay inline; every other board/pieces theme is split out and only
# fetched (render-blocking, from <head>) when the visitor's saved theme needs it.
DEFAULT_BOARD, DEFAULT_PIECES = 'banco-cozy', 'default'
THEME_ATTR = re.compile(r'data-(board|pieces)-theme="([^"]+)"')
def is_non_default_theme(sel):
    m = THEME_ATTR.search(sel)
    if not m: return False
    return m.group(2) != (DEFAULT_BOARD if m.group(1) == 'board' else DEFAULT_PIECES)

def strip_comments(css):
    return re.sub(r'/\*.*?\*/', '', css, flags=re.S)

def split_blocks(css):
    """Split top-level CSS into (prelude, body|None) items; body None for ;-terminated at-rules."""
    items, i, n = [], 0, len(css)
    while i < n:
        while i < n and css[i].isspace(): i += 1
        if i >= n: break
        start, depth, j, q = i, 0, i, None
        while j < n:
            c = css[j]
            if q:
                if c == '\\': j += 1
                elif c == q: q = None
            elif c in '"\'': q = c
            elif c == '{': depth += 1
            elif c == '}':
                depth -= 1
                if depth == 0: j += 1; break
            elif c == ';' and depth == 0:
                j += 1; break
            j += 1
        chunk = css[start:j].strip()
        if '{' in chunk:
            k = chunk.index('{')
            items.append((chunk[:k].strip(), chunk[k+1:-1]))
        else:
            items.append((chunk.rstrip(';'), None))
        i = j
    return items

def split_selectors(sel):
    out, depth, cur = [], 0, ''
    for c in sel:
        if c in '([': depth += 1
        elif c in ')]': depth -= 1
        if c == ',' and depth == 0: out.append(cur.strip()); cur = ''
        else: cur += c
    if cur.strip(): out.append(cur.strip())
    return out

SIMPLE_ROOT = re.compile(r'^(:root|html|body|\*)(\[[^\]]*\]|\.[\w-]+|:[\w-]+(\([^)]*\))?)*$')
def selector_is_critical(s):
    if 'site-header' in s or '.navbar' in s or '.skip-link' in s: return True
    if '::' in s and not s.startswith(('*', ':root', 'html', 'body')): return False
    return bool(SIMPLE_ROOT.match(s))

def critical(items):
    out = []
    for pre, body in items:
        if body is None:
            continue
        if pre.startswith('@font-face'):
            out.append((pre, body)); continue
        if pre.startswith(('@media', '@supports')):
            inner = critical(split_blocks(body))
            if inner:
                out.append((pre, '\n'.join(f'{p}{{{b}}}' for p, b in inner)))
            continue
        if pre.startswith('@'):
            continue  # keyframes etc. load with the async sheet
        keep = [s for s in split_selectors(pre) if selector_is_critical(s)]
        if keep:
            out.append((', '.join(keep), body))
    return out

def partition(items):
    base, themed = [], []
    for p, b in items:
        if p.startswith('@'):
            inner_items = split_blocks(b) if p.startswith(('@media', '@supports')) else None
            if inner_items is not None:
                bi, ti = partition(inner_items)
                if bi: base.append((p, '\n'.join(f'{x}{{{y}}}' for x, y in bi)))
                if ti: themed.append((p, '\n'.join(f'{x}{{{y}}}' for x, y in ti)))
                continue
            base.append((p, b)); continue
        sels = split_selectors(p)
        t = [x for x in sels if is_non_default_theme(x)]
        d = [x for x in sels if not is_non_default_theme(x)]
        if d: base.append((', '.join(d), b))
        if t: themed.append((', '.join(t), b))
    return base, themed

def minify(css):
    css = strip_comments(css)
    css = re.sub(r'\s+', ' ', css)
    css = re.sub(r'\s*([{};,>])\s*', r'\1', css)      # keep ':' spacing: safe for selectors like "a :hover"
    css = re.sub(r'\s*:\s+', ':', css)
    css = css.replace(';}', '}')
    return css.strip()

def main():
    raw = strip_comments(SRC.read_text(encoding='utf-8'))
    full = minify(raw)
    OUT_MIN.write_text(full, encoding='utf-8')
    base, themed = partition(critical(split_blocks(raw)))
    crit = minify('\n'.join(f'{p}{{{b}}}' for p, b in base))
    OUT_CRIT.write_text(crit, encoding='utf-8')
    th = minify('\n'.join(f'{p}{{{b}}}' for p, b in themed))
    OUT_THEMES.write_text(th, encoding='utf-8')
    print(f'critical-themes {len(th.encode())/1024:6.1f} KB (only loaded for non-default saved themes)')
    print(f'full.css      {SRC.stat().st_size/1024:8.1f} KB')
    print(f'full.min.css  {len(full.encode())/1024:8.1f} KB')
    print(f'critical.min  {len(crit.encode())/1024:8.1f} KB (inline budget: ~14 KB gzipped)')

if __name__ == '__main__':
    main()
