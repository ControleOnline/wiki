#!/usr/bin/env python3
"""
Publishes the wiki pages kept in pages/ (templates of the documentation kit, etc.) through the MediaWiki API.

  pages/<Namespace>/<Title>.wiki   ->  "<Namespace>:<Title>"   (wikitext)
  pages/(Principal)/<Title>.wiki   ->  "<Title>"               (main namespace)
  pages/<Namespace>/<Title>.css    ->  "<Namespace>:<Title>.css" (TemplateStyles: sanitized-css)

  wiki-pages.py changed <before> <after>   publish the pages changed between two commits
  wiki-pages.py all                        publish every page

Env: MW_API (e.g. https://ajuda.controleonline.com/api.php), MW_USER, MW_PASS (a bot password or the account's
password); DRY_RUN=true only lists. Pages in Predefinição: and Ajuda: (kit, style guide) are protected so only administrators edit them
(edit=sysop, move=sysop) when the account may protect; otherwise a warning is printed.
Never deletes a page: a file removed from pages/ is only reported.
"""
import json, os, subprocess, sys, urllib.parse, urllib.request, http.cookiejar

ROOT = 'pages'
PROTECT_NS = ('Predefinição:', 'Ajuda:')


def title_of(path):
    rel = os.path.relpath(path, ROOT).replace(os.sep, '/')
    ns, _, rest = rel.partition('/')
    if rest.endswith('.wiki'):
        rest = rest[:-5]
    return rest if ns == '(Principal)' else f'{ns}:{rest}'


def model_of(path):
    return 'sanitized-css' if path.endswith('.css') else 'wikitext'


class Api:
    def __init__(self, url):
        self.url = url
        self.opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
        self.opener.addheaders = [('User-Agent', 'ControleOnline-wiki-pages/1.0 (GitHub Actions)')]

    def call(self, params, post=False):
        params = dict(params, format='json', formatversion='2')
        data = urllib.parse.urlencode(params).encode()
        req = urllib.request.Request(self.url, data=data) if post else urllib.request.Request(self.url + '?' + data.decode())
        with self.opener.open(req, timeout=60) as r:
            return json.loads(r.read().decode())

    def token(self, kind):
        return self.call({'action': 'query', 'meta': 'tokens', 'type': kind})['query']['tokens'][f'{kind}token']

    def login(self, user, password):
        res = self.call({'action': 'login', 'lgname': user, 'lgpassword': password, 'lgtoken': self.token('login')}, post=True)
        if res.get('login', {}).get('result') == 'Success':
            return
        # Not a bot password: interactive-style login.
        res = self.call({'action': 'clientlogin', 'username': user, 'password': password,
                         'loginreturnurl': self.url, 'logintoken': self.token('login')}, post=True)
        if res.get('clientlogin', {}).get('status') != 'PASS':
            raise SystemExit('::error::MediaWiki login failed: ' + json.dumps(res.get('clientlogin') or res.get('login') or res)[:300])

    def rights(self):
        return set(self.call({'action': 'query', 'meta': 'userinfo', 'uiprop': 'rights'})['query']['userinfo'].get('rights', []))


def git_names(*args):
    # -z: raw UTF-8 names (titles like "Predefinição:..."), never C-quoted.
    out = subprocess.run(['git', 'diff', '-z', '--name-only', *args, '--', ROOT + '/'],
                         capture_output=True, check=True).stdout.decode('utf-8')
    return [f for f in out.split('\0') if f]


def changed_files(before, after):
    for f in git_names('--diff-filter=D', before, after):
        print(f'removed in git, kept on the wiki (delete by hand if needed): {title_of(f)}')
    return git_names('--diff-filter=ACMRT', before, after)


def all_files():
    found = []
    for base, _, names in os.walk(ROOT):
        found += [os.path.join(base, n) for n in names if n.endswith(('.wiki', '.css'))]
    return found


def main():
    mode = sys.argv[1] if len(sys.argv) > 1 else 'all'
    if mode == 'changed':
        before, after = sys.argv[2], sys.argv[3]
        if set(before) == {'0'} or subprocess.run(['git', 'cat-file', '-e', before + '^{commit}']).returncode:
            files = all_files()
        else:
            files = changed_files(before, after)
    else:
        files = all_files()
    files = sorted(f for f in files if f.endswith(('.wiki', '.css')))
    # Styles before the templates that load them.
    files.sort(key=lambda f: (not f.endswith('.css'), f))
    if not files:
        print('No page to publish.')
        return
    dry = os.environ.get('DRY_RUN') == 'true'
    for f in files:
        print(('would publish: ' if dry else 'publish: ') + title_of(f))
    if dry:
        return
    api = Api(os.environ['MW_API'])
    api.login(os.environ['MW_USER'], os.environ['MW_PASS'])
    rights = api.rights()
    commit = subprocess.run(['git', 'rev-parse', '--short', 'HEAD'], capture_output=True, text=True).stdout.strip()
    failed = 0
    for f in files:
        title = title_of(f)
        with open(f, encoding='utf-8') as fh:
            text = fh.read()
        res = api.call({'action': 'edit', 'title': title, 'text': text, 'contentmodel': model_of(f),
                        'summary': f'Publicado do repositório ControleOnline/wiki ({commit})', 'bot': '1',
                        'token': api.token('csrf')}, post=True)
        if 'error' in res:
            failed += 1
            print(f'::error::{title}: {res["error"].get("code")}: {res["error"].get("info")}')
            continue
        print(f'{title}: {res["edit"].get("result")}{" (sem mudança)" if res["edit"].get("nochange") else ""}')
        if title.startswith(PROTECT_NS):
            if 'protect' not in rights:
                print(f'::warning::{title}: the account cannot protect pages; protect it by hand (edit/move: administradores).')
                continue
            res = api.call({'action': 'protect', 'title': title, 'protections': 'edit=sysop|move=sysop',
                            'expiry': 'infinite|infinite', 'reason': 'Página versionada no repositório da wiki: edição só por administradores',
                            'token': api.token('csrf')}, post=True)
            if 'error' in res:
                print(f'::warning::{title}: protect: {res["error"].get("info")}')
    if failed:
        raise SystemExit(f'{failed} page(s) failed.')


if __name__ == '__main__':
    main()
