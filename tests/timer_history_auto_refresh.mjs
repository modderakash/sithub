import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import http from 'node:http';

const endingIssue = '20260731100051459';
const oldIssue = '20260731100051458';
let historyCalls = 0;

function sendJson(response, value) {
  response.writeHead(200, {
    'content-type': 'application/json; charset=utf-8',
    'cache-control': 'no-store',
  });
  response.end(JSON.stringify(value));
}

const server = http.createServer((request, response) => {
  const url = new URL(request.url, 'http://127.0.0.1');
  if (url.pathname.endsWith('/GetHistoryIssuePage.json')) {
    historyCalls += 1;
    const settled = historyCalls >= 3;
    return sendJson(response, {
      code: 0,
      data: {
        list: [
          { issueNumber: settled ? endingIssue : oldIssue, premium: settled ? '6' : '2' },
        ],
      },
    });
  }
  sendJson(response, { code: 404 });
});

await new Promise((resolve, reject) => {
  server.once('error', reject);
  server.listen(0, '127.0.0.1', resolve);
});

async function autoRefreshHistory(expectedIssue, getHistory, delay) {
  let visibleList = [];
  await delay();
  for (let attempt = 0; attempt < 12; attempt += 1) {
    const list = await getHistory();
    if (list.length) visibleList = list;
    if (list[0]?.issueNumber === expectedIssue) break;
    if (attempt < 11) await delay();
  }
  return visibleList;
}

try {
  const address = server.address();
  const endpoint = `http://127.0.0.1:${address.port}/draw-live-v4/WinGo/WinGo_30S/GetHistoryIssuePage.json`;
  const visibleList = await autoRefreshHistory(
    endingIssue,
    async () => {
      const payload = await fetch(`${endpoint}?ts=${Date.now()}`).then((response) => response.json());
      return payload.data.list;
    },
    () => new Promise((resolve) => setTimeout(resolve, 10)),
  );

  assert.equal(historyCalls, 3);
  assert.equal(visibleList[0].issueNumber, endingIssue);
  assert.equal(visibleList[0].premium, '6');

  const modules = [
    '../assets/js/useWinGo3-CmnPeXOf.js',
    '../assets/js/useWinGo3-BkM4vrXy.js',
    '../assets/js/useWinGo3-zcjbOs2G.js',
  ];
  for (const modulePath of modules) {
    const source = await readFile(new URL(modulePath, import.meta.url), 'utf8');
    assert.ok(source.includes('const a = p.value;'));
    assert.ok(source.includes('for (let o = 0; o < 12; o++)'));
    assert.ok(source.includes('if (s?.item) break;'));
    assert.ok(!source.includes('const a = await we(p.value);'));
  }

  const draw = await readFile(new URL('../draw-live-v4/index.php', import.meta.url), 'utf8');
  const indexHtml = await readFile(new URL('../index.html', import.meta.url), 'utf8');
  const activeBundle = await readFile(new URL('../assets/js/index-B0odO8FB.js', import.meta.url), 'utf8');
  assert.ok(draw.includes('function dlv4_history_with_boundary_wait'));
  assert.ok(draw.includes('microtime(true) + 7.5'));
  assert.ok(indexHtml.includes('src="/assets/js/index-B0odO8FB.js"'));
  assert.ok(!indexHtml.includes('index-B0odO8FB.js?v='));
  assert.ok(activeBundle.includes('useWinGo3-CmnPeXOf.js?v=timer-auto-v9'));

  console.log(JSON.stringify({
    ok: true,
    startingHistoryPeriod: oldIssue,
    endingPeriod: endingIssue,
    automaticHistoryPeriod: visibleList[0].issueNumber,
    providerPolls: historyCalls,
    manualPageRefreshRequired: false,
  }, null, 2));
} finally {
  await new Promise((resolve) => server.close(resolve));
}
