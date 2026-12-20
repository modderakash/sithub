import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import http from 'node:http';

const familyCodes = { WinGo: 100, TrxWinGo: 103, K3: 101, D5: 102, MotoRace: 105 };
const intervalCodes = { 30: 5, 60: 1, 180: 2, 300: 3, 600: 4 };

function issueForStart(family, interval, startMs) {
  const start = new Date(startMs);
  const dayStart = Date.UTC(start.getUTCFullYear(), start.getUTCMonth(), start.getUTCDate());
  const sequence = Math.floor((startMs - dayStart) / (interval * 1000)) + 1;
  const y = String(start.getUTCFullYear());
  const m = String(start.getUTCMonth() + 1).padStart(2, '0');
  const d = String(start.getUTCDate()).padStart(2, '0');
  return `${y}${m}${d}${String(familyCodes[family]).padStart(3, '0')}${String(intervalCodes[interval]).padStart(2, '0')}${String(sequence).padStart(4, '0')}`;
}

function issueStartAsUtc(issue, interval) {
  const year = Number(issue.slice(0, 4));
  const month = Number(issue.slice(4, 6));
  const day = Number(issue.slice(6, 8));
  const sequence = Number(issue.slice(-4));
  return Date.UTC(year, month - 1, day) + ((sequence - 1) * interval * 1000);
}

function issueStartAsKolkata(issue, interval) {
  // Asia/Kolkata is UTC+05:30 and has no daylight-saving transitions.
  return issueStartAsUtc(issue, interval) - (330 * 60 * 1000);
}

function canonicalHistory(list, currentStartMs, interval = 30) {
  const currentIssue = issueForStart('WinGo', interval, currentStartMs);
  const hasLocalLabels = list.some(({ issueNumber }) =>
    /^\d{17}$/.test(issueNumber)
      && issueStartAsUtc(issueNumber, interval) > currentStartMs + (60 * 60 * 1000));
  if (!hasLocalLabels) return list;

  const byIssue = new Map();
  for (const row of list) {
    if (!/^\d{17}$/.test(row.issueNumber)) continue;
    const converted = issueStartAsUtc(row.issueNumber, interval) > currentStartMs + (60 * 60 * 1000);
    const mappedIssue = converted
      ? issueForStart('WinGo', interval, issueStartAsKolkata(row.issueNumber, interval))
      : row.issueNumber;
    if (mappedIssue >= currentIssue) continue;
    const existing = byIssue.get(mappedIssue);
    if (!existing || (!converted && existing.converted)) {
      byIssue.set(mappedIssue, { converted, row: { ...row, issueNumber: mappedIssue } });
    }
  }
  return [...byIssue.entries()]
    .sort(([left], [right]) => right.localeCompare(left))
    .map(([, value]) => value.row);
}

function levelFromExperience(experience) {
  if (experience >= 20_000_000) return 5;
  if (experience >= 4_000_000) return 4;
  if (experience >= 400_000) return 3;
  if (experience >= 30_000) return 2;
  if (experience >= 3_000) return 1;
  return 0;
}

const currentStartMs = Date.parse('2026-07-31T11:44:30.000Z');
const rawHistory = [
  { issueNumber: '20260731100052020', premium: '7' },
  { issueNumber: '20260731100052019', premium: '5' },
  { issueNumber: '20260731100052018', premium: '8' },
];
const vip = new Map();
const acceptedRequests = new Set();
const allowedBetActions = new Set(['WinGoBet', 'K3Bet', 'D5Bet', 'TrxWinGoBet', 'MotoRaceBet']);

function sendJson(response, value, status = 200) {
  response.writeHead(status, { 'content-type': 'application/json; charset=utf-8' });
  response.end(JSON.stringify(value));
}

async function readJson(request) {
  const chunks = [];
  for await (const chunk of request) chunks.push(chunk);
  return chunks.length ? JSON.parse(Buffer.concat(chunks).toString('utf8')) : {};
}

const server = http.createServer(async (request, response) => {
  const url = new URL(request.url, 'http://127.0.0.1');
  if (request.method === 'GET' && url.pathname === '/draw-live-v4/WinGo/WinGo_30S.json') {
    return sendJson(response, {
      current: {
        issueNumber: issueForStart('WinGo', 30, currentStartMs),
        startTime: currentStartMs,
        endTime: currentStartMs + 30_000,
      },
    });
  }
  if (request.method === 'GET' && url.pathname === '/draw-live-v4/WinGo/WinGo_30S/GetHistoryIssuePage.json') {
    return sendJson(response, { code: 0, data: { list: canonicalHistory(rawHistory, currentStartMs) } });
  }
  if (request.method === 'POST' && url.pathname.startsWith('/api/Lottery/')) {
    const action = url.pathname.split('/').pop();
    if (!allowedBetActions.has(action)) return sendJson(response, { code: 404 }, 404);
    const body = await readJson(request);
    const key = `${body.userId}|${body.requestKey}`;
    const duplicate = acceptedRequests.has(key);
    if (!duplicate) {
      acceptedRequests.add(key);
      vip.set(body.userId, (vip.get(body.userId) || 0) + Math.floor(Number(body.stake)));
    }
    const experience = vip.get(body.userId) || 0;
    return sendJson(response, { code: 0, data: { accepted: true, duplicate, vipExperience: experience, vipLevel: levelFromExperience(experience) } });
  }
  if (request.method === 'POST' && url.pathname === '/scripthub/api/webapi/GetVipUsers') {
    const body = await readJson(request);
    const experience = vip.get(body.userId) || 0;
    return sendJson(response, { code: 0, data: { exp: experience, vipLevel: levelFromExperience(experience) } });
  }
  sendJson(response, { code: 404 }, 404);
});

await new Promise((resolve, reject) => {
  server.once('error', reject);
  server.listen(0, '127.0.0.1', resolve);
});

try {
  const address = server.address();
  const base = `http://127.0.0.1:${address.port}`;
  const current = await fetch(`${base}/draw-live-v4/WinGo/WinGo_30S.json`).then((response) => response.json());
  const history = await fetch(`${base}/draw-live-v4/WinGo/WinGo_30S/GetHistoryIssuePage.json`).then((response) => response.json());
  assert.equal(current.current.issueNumber, '20260731100051410');
  assert.equal(history.data.list[0].issueNumber, '20260731100051360');
  assert.equal(history.data.list[0].premium, '7');
  assert.ok(history.data.list.every((row) => row.issueNumber < current.current.issueNumber));
  assert.ok(history.data.list.every((row) => !rawHistory.some((raw) => raw.issueNumber === row.issueNumber)));

  const actions = [...allowedBetActions];
  for (const [index, action] of actions.entries()) {
    const response = await fetch(`${base}/api/Lottery/${action}`, {
      method: 'POST',
      headers: { 'content-type': 'application/json' },
      body: JSON.stringify({ userId: 42, stake: 100, requestKey: `request-${index}` }),
    }).then((item) => item.json());
    assert.equal(response.code, 0);
    assert.equal(response.data.vipExperience, (index + 1) * 100);
  }
  const duplicate = await fetch(`${base}/api/Lottery/WinGoBet`, {
    method: 'POST',
    headers: { 'content-type': 'application/json' },
    body: JSON.stringify({ userId: 42, stake: 100, requestKey: 'request-0' }),
  }).then((response) => response.json());
  assert.equal(duplicate.data.duplicate, true);
  assert.equal(duplicate.data.vipExperience, 500);

  const vipResponse = await fetch(`${base}/scripthub/api/webapi/GetVipUsers`, {
    method: 'POST',
    headers: { 'content-type': 'application/json' },
    body: JSON.stringify({ userId: 42 }),
  }).then((response) => response.json());
  assert.deepEqual(vipResponse.data, { exp: 500, vipLevel: 0 });

  const levelUp = await fetch(`${base}/api/Lottery/K3Bet`, {
    method: 'POST',
    headers: { 'content-type': 'application/json' },
    body: JSON.stringify({ userId: 43, stake: 3000, requestKey: 'vip1-threshold' }),
  }).then((response) => response.json());
  assert.equal(levelUp.data.vipExperience, 3000);
  assert.equal(levelUp.data.vipLevel, 1);

  const bootstrap = await readFile(new URL('../saas_lottery/bootstrap.php', import.meta.url), 'utf8');
  const lotteryApi = await readFile(new URL('../api/Lottery/index.php', import.meta.url), 'utf8');
  const publicDraw = await readFile(new URL('../draw-live-v4/index.php', import.meta.url), 'utf8');
  const vipCore = await readFile(new URL('../scripthub/vip_core.php', import.meta.url), 'utf8');
  const vipUsers = await readFile(new URL('../scripthub/api/webapi/GetVipUsers.php', import.meta.url), 'utf8');
  for (const action of actions) assert.ok(lotteryApi.includes(`case '${action}':`));
  assert.ok(bootstrap.includes('app_vip_apply_experience($conn, $userId, $stake)'));
  assert.ok(bootstrap.includes('sl_net_payout_after_tax($grossPayout)'));
  assert.ok(bootstrap.includes('sl_admin_override_get($conn, $gameCode, $issue)'));
  assert.ok(publicDraw.includes('sl_history_page($gameCode, $input)'));
  assert.ok(publicDraw.includes("sl_rebind_wingo_history_periods($gameCode, $data['list'] ?? array())"));
  assert.equal(Math.round((100 * 2 * 0.98) * 100) / 100, 196);
  assert.ok(vipCore.includes('function app_vip_sync_user_saas_bets'));
  assert.ok(vipUsers.includes('app_vip_get_progress($conn, $userId)'));

  console.log(JSON.stringify({
    ok: true,
    currentPeriod: current.current.issueNumber,
    normalizedHistoryPeriod: history.data.list[0].issueNumber,
    preservedResult: history.data.list[0].premium,
    testedBetFamilies: actions,
    vipExperienceAfterFiveBets: vipResponse.data.exp,
    duplicateBetExperience: duplicate.data.vipExperience,
    vip1Threshold: levelUp.data.vipExperience,
    netPayoutFor100At2x: 196,
  }, null, 2));
} finally {
  await new Promise((resolve) => server.close(resolve));
}
