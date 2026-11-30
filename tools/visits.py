"""開いた数と、「いま」の欄ごとに分けた狼の予測を表示する（作者用）。

    python tools/visits.py            本番（fanfic.subara3.com）から読む
    python tools/visits.py <api の URL>

合言葉は server/secret.php から読む（リポジトリには入れていない）。
"""
import json
import re
import sys
import urllib.request
from collections import defaultdict
from pathlib import Path

API = sys.argv[1] if len(sys.argv) > 1 else 'https://fanfic.subara3.com/byonou/api.php'
secret = (Path(__file__).resolve().parent.parent / 'server' / 'secret.php').read_text(encoding='utf-8')
key = re.search(r"return '([^']+)'", secret).group(1)
r = json.load(urllib.request.urlopen(f'{API}?visits={key}'))

days = defaultdict(lambda: [0, 0, 0])
refs = defaultdict(int)
langs = defaultdict(int)
for v in r['visits']:
    d = days[v['day']]
    d[0] += v['hits']; d[1] += v['news']; d[2] += v['shares']
    refs[v['ref'] or '（直接・不明）'] += v['hits']
    langs[v['lang']] += v['hits']

print('日付        開いた端末  はじめて  共有リンクから')
for day in sorted(days):
    h, n, s = days[day]
    print(f'{day}  {h:>10}  {n:>8}  {s:>14}')
print('合計', sum(d[0] for d in days.values()))
print('\n入ってきた先:', ', '.join(f'{k} {v}' for k, v in sorted(refs.items(), key=lambda x: -x[1])))
print('言語:', ', '.join(f'{k} {v}' for k, v in sorted(langs.items(), key=lambda x: -x[1])))

NAMES = ['選ばない', 'プレイ前', '体験版後', 'その他']
st = r['stages']
print('\n予測の件数：' + '、'.join(f'{NAMES[k]} {st[k]["n"]}' for k in range(4)))
print('狼だと思う人の割合（' + ' / '.join(NAMES) + '）')
for i, cid in enumerate(st[0]['ids']):
    cells = [f"{st[k]['w'][i] / st[k]['n'] * 100:4.0f}%" if st[k]['n'] else '   -' for k in range(4)]
    print(f'  {cid:<8} ' + ' / '.join(cells))
if r['notes']:
    print('\nその他の記述:')
    for n in r['notes']:
        print('  -', n)
