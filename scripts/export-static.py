#!/usr/bin/env python3
"""Export the public journal over an existing local Tor SOCKS connection."""

import argparse
import html
from html.parser import HTMLParser
import json
from pathlib import Path, PurePosixPath
import re
import subprocess
from urllib.parse import urljoin, urlsplit, urlunsplit


PAGE = re.compile(r"/(?:|(?:about|resources|publications)/|publications/page/[1-9]\d*/|journal/[a-z0-9-]+/|journal/category/[a-z0-9-]+/(?:page/[1-9]\d*/)?)")
ASSET = re.compile(r"/(?:wp-content/(?:themes/koto-onion|uploads)|wp-includes/css/dist/block-library)/[a-zA-Z0-9_./%-]+\.(?:css|webp|png|jpe?g|gif|ico|woff2?)")


class PublicPage(HTMLParser):
    def __init__(self, source_url, mirror, queue):
        super().__init__(convert_charrefs=False)
        self.source_url = source_url
        self.source = urlsplit(source_url)
        self.mirror = mirror
        self.queue = queue
        self.parts = []

    def local(self, value, asset_only=False):
        if value.startswith(('#', 'data:')):
            return value
        url = urlsplit(urljoin(self.source_url, value))
        if url.netloc != self.source.netloc:
            if asset_only:
                raise ValueError(f'Unexpected external asset: {url.hostname}')
            return value
        if url.scheme not in ('http', 'https'):
            raise ValueError('Unexpected URL scheme')
        path = url.path
        if PAGE.fullmatch(path) and not asset_only:
            self.queue.add(path)
        elif ASSET.fullmatch(path) and '..' not in PurePosixPath(path).parts and '%' not in path:
            self.queue.add(path)
        else:
            raise ValueError(f'Unsupported URL in public HTML: {path}')
        return urlunsplit(('', '', path, '', url.fragment))

    def start(self, tag, attrs, close):
        values = dict(attrs)
        if tag in ('script', 'iframe', 'object', 'embed'):
            raise ValueError(f'Unexpected element in public HTML: {tag}')
        if tag == 'link':
            rel = (values.get('rel') or '').split()
            if 'canonical' in rel:
                return
            if not set(rel).intersection({'stylesheet', 'icon', 'apple-touch-icon'}):
                return
        if tag == 'meta' and values.get('name') in ('robots', 'generator'):
            return
        rewritten = []
        for key, value in attrs:
            if value is not None and key in ('href', 'src', 'poster'):
                value = self.local(value, asset_only=tag != 'a')
            elif value is not None and key == 'srcset':
                candidates = [candidate.strip().split(maxsplit=1) for candidate in value.split(',')]
                value = ', '.join(' '.join([self.local(url, asset_only=True), *descriptor]) for url, *descriptor in candidates)
            rewritten.append(f' {key}' if value is None else f' {key}="{html.escape(value, quote=True)}"')
        self.parts.append(f"<{tag}{''.join(rewritten)}{close}>")

    def handle_starttag(self, tag, attrs):
        self.start(tag, attrs, '')

    def handle_startendtag(self, tag, attrs):
        self.start(tag, attrs, '/')

    def handle_endtag(self, tag):
        if tag == 'head':
            url = html.escape(self.mirror + self.source.path, quote=True)
            self.parts.append(f'<link rel="canonical" href="{url}">\n')
        if tag == 'footer':
            url = html.escape(self.source_url, quote=True)
            self.parts.append(f'<div class="wrap"><a href="{url}">Открыть в Tor</a></div>')
        self.parts.append(f'</{tag}>')

    def handle_data(self, data):
        self.parts.append(re.sub(r'/\*# sourceURL=.*?\*/', '', data))

    def handle_entityref(self, name):
        self.parts.append(f'&{name};')

    def handle_charref(self, name):
        self.parts.append(f'&#{name};')

    def handle_decl(self, decl):
        self.parts.append(f'<!{decl}>')


def export(source, mirror, socks, output):
    if not re.fullmatch(r'http://[a-z2-7]{56}\.onion', source):
        raise ValueError('Expected an onion origin')
    if not re.fullmatch(r'https://[a-z0-9.-]+', mirror):
        raise ValueError('Expected an HTTPS mirror origin')
    output.mkdir()
    queue = {'/', '/about/', '/publications/', '/resources/'}
    complete = set()
    while queue:
        path = min(queue)
        queue.remove(path)
        if path in complete:
            continue
        if len(complete) >= 500:
            raise ValueError('Export unexpectedly exceeds 500 files')
        result = subprocess.run(
            ['curl', '--fail', '--silent', '--show-error', '--max-time', '60', '--socks5-hostname', socks, source + path],
            check=True, capture_output=True,
        ).stdout
        if PAGE.fullmatch(path):
            parser = PublicPage(source + path, mirror, queue)
            parser.feed(result.decode('utf-8'))
            parser.close()
            if not parser.parts or '</html>' not in parser.parts:
                raise ValueError(f'Incomplete public page: {path}')
            result = ''.join(parser.parts).encode('utf-8')
            target = output / path.lstrip('/') / 'index.html'
        else:
            if path.endswith('.css'):
                css = result.decode('utf-8')
                if re.search(r'@import', css, re.I):
                    raise ValueError(f'Unexpected CSS import: {path}')
                for dependency in re.findall(r'url\(\s*["\']?([^"\')\s]+)', css, re.I):
                    if dependency.startswith(('data:', '#')):
                        continue
                    target = urlsplit(urljoin(source + path, dependency))
                    if target.netloc != urlsplit(source).netloc or not ASSET.fullmatch(target.path):
                        raise ValueError(f'Unexpected CSS dependency: {path}')
                    queue.add(target.path)
            target = output / path.lstrip('/')
        target.parent.mkdir(parents=True, exist_ok=True)
        target.write_bytes(result)
        complete.add(path)
    manifest = {'pages': sorted(p for p in complete if PAGE.fullmatch(p)),
                'assets': sorted(p for p in complete if ASSET.fullmatch(p))}
    (output.parent / 'manifest.json').write_text(json.dumps(manifest, indent=2) + '\n', encoding='utf-8')


if __name__ == '__main__':
    arguments = argparse.ArgumentParser(description=__doc__)
    arguments.add_argument('--source', required=True)
    arguments.add_argument('--mirror', required=True)
    arguments.add_argument('--socks', required=True)
    arguments.add_argument('--output', type=Path, required=True)
    export(**vars(arguments.parse_args()))
