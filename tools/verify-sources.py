#!/usr/bin/env python3
"""
Check the outside sources cited in the community and guide content.

For every link in plugin/c21bs-core/content/**/*.html, fetch the page and check that the
specific claims written next to the link (phone numbers, street numbers, figures like
"2,062 acres") appear on that page. Also checks every URL in the .json files (resources)
and the 2020 census figures against the Census TIGERweb tables.

Usage: python3 tools/verify-sources.py <content dir> <report.json>
Prints a short summary; the full result goes to the JSON report.
"""
import concurrent.futures as cf
import gzip
import html
import json
import re
import ssl
import sys
import urllib.request
from pathlib import Path

UA = 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0 Safari/537.36'
TIMEOUT = 25
CENSUS = [
    'https://tigerweb.geo.census.gov/tigerwebmain/Files/acs25/tigerweb_acs25_cdp_2020_tab20_mt.html',
    'https://tigerweb.geo.census.gov/tigerwebmain/Files/bas26/tigerweb_bas26_incplace_2020_tab20_mt.html',
]


def fetch(url):
    req = urllib.request.Request(url, headers={'User-Agent': UA, 'Accept': '*/*', 'Accept-Encoding': 'gzip'})
    try:
        with urllib.request.urlopen(req, timeout=TIMEOUT, context=ssl.create_default_context()) as r:
            body = r.read(6_000_000)
            if r.headers.get('Content-Encoding') == 'gzip':
                body = gzip.decompress(body)
            return r.status, r.geturl(), r.headers.get('Content-Type', ''), body
    except urllib.error.HTTPError as e:
        return e.code, url, '', b''
    except Exception as e:  # noqa: BLE001
        return 0, url, type(e).__name__ + ': ' + str(e)[:80], b''


def page_text(ctype, body):
    if not body:
        return ''
    if 'pdf' in ctype or body[:4] == b'%PDF':
        # Crude: pull readable runs out of the PDF; good enough for phone numbers and figures.
        return b' '.join(re.findall(rb'[ -~]{4,}', body)[:200000]).decode('latin-1')
    t = body.decode('utf-8', 'replace')
    t = re.sub(r'(?is)<(script|style)[^>]*>.*?</\1>', ' ', t)
    t = re.sub(r'<[^>]+>', ' ', t)
    return html.unescape(t)


def norm_digits(s):
    return re.sub(r'\D', '', s)


def claims(text):
    """Phone numbers, street numbers and figures worth checking."""
    out = set()
    for m in re.finditer(r'\(?\b\d{3}\)?[\s.\-]\d{3}[\s.\-]\d{4}\b', text):
        out.add(('phone', norm_digits(m.group())))
    for m in re.finditer(r'\b\d{3}[.\-]\d{4}\b', text):
        out.add(('phone7', norm_digits(m.group())))
    for m in re.finditer(r'\b\d{1,3}(?:,\d{3})+\b', text):
        out.add(('number', m.group()))
    for m in re.finditer(r'\b(\d{2,6}) (?:[NSEW]\.? )?[A-Z0-9][a-z0-9]*(?: [A-Z][a-z]+)* (?:St|Street|Ave|Avenue|Rd|Road|Dr|Drive|Ln|Lane|Way|Hwy|Highway|Loop|Blvd)\b', text):
        out.add(('street', m.group(1)))
    return sorted(out)


def found(kind, val, text, digits):
    if kind in ('phone', 'phone7'):
        return val in digits or (kind == 'phone' and val[3:] in digits)
    if kind == 'number':
        return val in text or val.replace(',', '') in text
    if kind == 'street':
        return re.search(r'\b' + re.escape(val) + r'\b', text) is not None
    return True


def blocks(html_text):
    """Yield (block text, [urls]) for each paragraph, list item or table row."""
    for m in re.finditer(r'(?is)<(li|p|tr)[^>]*>(.*?)</\1>', html_text):
        inner = m.group(2)
        urls = re.findall(r'href="(https?://[^"]+)"', inner)
        if urls:
            yield html.unescape(re.sub(r'<[^>]+>', ' ', inner)), urls


def main():
    root, report = Path(sys.argv[1]), sys.argv[2]
    items = []  # (file, block text, url)
    for f in sorted(root.rglob('*.html')):
        for text, urls in blocks(f.read_text()):
            for u in urls:
                items.append((f.stem, text, u))
    json_urls = []
    for f in sorted(root.rglob('*.json')):
        data = json.loads(f.read_text())
        for v in data.values():
            for u in re.findall(r'https?://[^\s|"]+', str(v)):
                json_urls.append((f.stem, u))

    urls = sorted({u for _, _, u in items} | {u for _, u in json_urls} | set(CENSUS))
    pages = {}
    with cf.ThreadPoolExecutor(10) as ex:
        for u, res in zip(urls, ex.map(fetch, urls)):
            status, final, ctype, body = res
            text = page_text(ctype, body)
            pages[u] = {'status': status, 'final': final, 'note': ctype if status == 0 else '', 'text': text}

    results = {'links': {}, 'claims': [], 'census': []}
    for u, p in pages.items():
        results['links'][u] = {'status': p['status'], 'final': p['final'], 'note': p['note'], 'chars': len(p['text'])}

    for page, text, u in items:
        p = pages[u]
        if p['status'] != 200 or len(p['text']) < 200:
            continue
        digits = norm_digits(p['text'])
        for kind, val in claims(text):
            if not found(kind, val, p['text'], digits):
                results['claims'].append({'page': page, 'url': u, 'kind': kind, 'value': val, 'context': text.strip()[:160]})

    census = ' '.join(pages[c]['text'] for c in CENSUS)
    for f in sorted(root.rglob('communities/*.json')):
        pop = json.loads(f.read_text()).get('population', '')
        m = re.match(r'([\d,]+)', pop)
        if m and '2020 census' in pop:
            n = m.group(1).replace(',', '')
            results['census'].append({'page': f.stem, 'value': m.group(1), 'in_tigerweb': bool(re.search(r'\b' + n + r'\b', census))})

    Path(report).write_text(json.dumps(results, indent=1))
    bad = {u: r for u, r in results['links'].items() if r['status'] != 200}
    print(f'URLs checked: {len(urls)}; not 200: {len(bad)}; claim mismatches: {len(results["claims"])}')
    print('Census: ' + ', '.join(f"{c['page']}={c['value']}:{'ok' if c['in_tigerweb'] else 'MISSING'}" for c in results['census']))


if __name__ == '__main__':
    main()
