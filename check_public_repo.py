#!/usr/bin/env python3
"""Check Git-visible files before sharing. Reports locations, never secret values."""
import argparse
import base64
import json
from pathlib import Path
import re
import subprocess

RULES = [
    ('Google API key', r'AIza[0-9A-Za-z_-]{30,}'),
    ('Supabase privileged key', r'sb_secret_[A-Za-z0-9_-]{15,}|sbp_[a-fA-F0-9]{30,}'),
    ('GitHub token', r'gh[pousr]_[A-Za-z0-9]{20,}|github_pat_[A-Za-z0-9_]{30,}'),
    ('AWS access key', r'(?:AKIA|ASIA)[A-Z0-9]{16}'),
    ('Private signing key', r'-----BEGIN (?:RSA |EC |OPENSSH |DSA )?PRIVATE KEY-----'),
    ('Provider secret', r'\b(?:sk_live_|sk_test_|re_)[A-Za-z0-9]{24,}'),
    ('Laravel application key', r'base64:[A-Za-z0-9+/]{43}='),
    ('Database credential URL', r'(?:postgres(?:ql)?|mysql|redis)://[^\s:/\'"<>]+:[^\s@\'"<>]+@'),
]
FORBIDDEN = {'.env', 'dart_defines.json', 'auth.json', 'key.properties', 'GoogleMaps.xcconfig'}
PLACEHOLDER = re.compile(r'^(?:null|none|false|password|secret|testing|test-password|test-key|dummy|synthetic|your[ _-].*|replace.*|<.*>|\$.*)$', re.I)

def findings(path, text):
    hits = []
    for label, pattern in RULES:
        for match in re.finditer(pattern, text):
            hits.append((text.count('\n', 0, match.start()) + 1, label))
    for match in re.finditer(r'eyJ[A-Za-z0-9_-]+\.eyJ[A-Za-z0-9_-]+\.[A-Za-z0-9_-]{10,}', text):
        try:
            role = json.loads(base64.urlsafe_b64decode(match.group().split('.')[1] + '====')).get('role')
        except (ValueError, json.JSONDecodeError):
            role = None
        if role != 'anon':
            hits.append((text.count('\n', 0, match.start()) + 1, 'Privileged or session JWT'))
    for match in re.finditer(r'^[ \t]*([A-Z_]*(?:PASSWORD|SECRET|TOKEN|API_KEY|APP_KEY)[A-Z_]*)[ \t]*=[ \t]*([^\r\n]*)$', text, re.M):
        value = match.group(2).strip().strip('"\'')
        if value and not PLACEHOLDER.fullmatch(value):
            hits.append((text.count('\n', 0, match.start()) + 1, 'Populated secret environment value'))
    if not any(part in ('test', 'tests') for part in Path(path).parts):
        for match in re.finditer(r'''(?:_passwordController\.text|\bpassword)[ \t]*[:=][ \t]*['"]([^'"\r\n]+)['"]''', text):
            if not PLACEHOLDER.fullmatch(match.group(1)):
                hits.append((text.count('\n', 0, match.start()) + 1, 'Hardcoded login password'))
    return sorted(set(hits))

def scan(root, include_untracked=False):
    args = ['git', '-C', str(root), 'ls-files', '-z', '--cached']
    if include_untracked:
        args += ['--others', '--exclude-standard']
    paths = {value.decode() for value in subprocess.check_output(args).split(b'\0') if value}
    result = []
    for name in sorted(paths):
        path = root / name
        if path.name in FORBIDDEN or path.suffix.lower() in ('.p12', '.p8', '.jks', '.keystore', '.mobileprovision', '.dump', '.sqlite', '.sqlite3'):
            result.append((name, 1, 'Private configuration, data or signing file must stay outside Git'))
        if not path.is_file() or path.is_symlink():
            continue
        data = path.read_bytes()
        if b'\0' in data[:4096]:
            continue
        result.extend((name, line, label) for line, label in findings(name, data.decode('utf-8', errors='replace')))
    return result

def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--include-untracked', action='store_true')
    args = parser.parse_args()
    root = Path(subprocess.check_output(['git', 'rev-parse', '--show-toplevel']).decode().strip())
    found = scan(root, args.include_untracked)
    for path, line, label in found:
        print(f'{path}:{line}: {label} [value redacted]')
    print(f'Secret scan: {len(found)} finding(s). Ignored local credentials are not read.')
    return bool(found)

if __name__ == '__main__':
    raise SystemExit(main())
