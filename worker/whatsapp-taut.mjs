/**
 * Worker WhatsApp perangkat tertaut LapakPilot.
 *
 * Library: @whiskeysockets/baileys 7.3.1 (MIT) dan qrcode 1.5.4 (MIT).
 * Jalur ini tidak resmi. QR, auth state, nomor, dan isi pesan tidak
 * pernah ditulis ke log. Laravel menyimpan semuanya terenkripsi dan
 * worker hanya bicara lewat endpoint internal HMAC turunan APP_KEY.
 */
import crypto from 'node:crypto';
import QRCode from 'qrcode';
import makeWASocket, {
  BufferJSON,
  DisconnectReason,
  initAuthCreds,
  jidNormalizedUser,
  makeCacheableSignalKeyStore,
  proto,
} from '@whiskeysockets/baileys';

const baseUrl = String(process.env.WHATSAPP_TAUT_BASE_URL || process.env.APP_URL || 'https://lapakpilot.my.id').replace(/\/+$/, '');
// Auth state dan isi pesan hanya boleh lewat HTTPS. HTTP hanya untuk
// pengembangan lokal, supaya salah konfigurasi tidak membocorkannya.
try {
  const parsedBase = new URL(baseUrl);
  const lokal = ['localhost', '127.0.0.1', '::1'].includes(parsedBase.hostname);
  if (parsedBase.protocol !== 'https:' && !lokal) {
    console.error('Worker WhatsApp tertaut berhenti: alamat Laravel wajib HTTPS.');
    process.exit(1);
  }
} catch {
  console.error('Worker WhatsApp tertaut berhenti: alamat Laravel tidak sah.');
  process.exit(1);
}
const appKey = String(process.env.APP_KEY || '');
if (!appKey) {
  console.error('Worker WhatsApp tertaut berhenti: APP_KEY belum diatur di server.');
  process.exit(1);
}
const workerSecret = crypto.createHmac('sha256', appKey)
  .update('lapakpilot-whatsapp-taut-worker-v1').digest('hex');

const sessions = new Map();
let stopping = false;

const silentLogger = {
  level: 'silent',
  child() { return this; },
  trace() {}, debug() {}, info() {}, warn() {}, error() {}, fatal() {},
};

function sleep(ms) { return new Promise((resolve) => setTimeout(resolve, ms)); }

async function api(path, payload = {}) {
  const body = JSON.stringify(payload);
  const time = String(Math.floor(Date.now() / 1000));
  const signature = crypto.createHmac('sha256', workerSecret)
    .update(`${time}.${body}`).digest('hex');
  const response = await fetch(`${baseUrl}/api/internal/whatsapp-taut${path}`, {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'Accept': 'application/json',
      'X-LapakPilot-Worker-Time': time,
      'X-LapakPilot-Worker-Signature': signature,
    },
    body,
    signal: AbortSignal.timeout(20000),
  });
  const data = await response.json().catch(() => ({}));
  if (!response.ok) throw new Error(`Laravel menolak worker HTTP ${response.status}`);
  return data;
}

function parseAuth(raw) {
  if (!raw) return { creds: initAuthCreds(), keys: {} };
  const parsed = JSON.parse(raw, BufferJSON.reviver);
  if (!parsed || typeof parsed !== 'object' || !parsed.creds) {
    return { creds: initAuthCreds(), keys: {} };
  }
  parsed.keys ||= {};
  return parsed;
}

function makeAuthState(session, raw) {
  const state = parseAuth(raw);
  session.authState = state;
  let saveTimer = null;
  let saving = Promise.resolve();

  const save = () => {
    clearTimeout(saveTimer);
    saveTimer = setTimeout(() => {
      const serialized = JSON.stringify(state, BufferJSON.replacer);
      saving = saving.then(async () => {
        const result = await api(`/sesi/${session.id}/auth`, { auth_state: serialized });
        if (result.auth_version) session.authVersion = result.auth_version;
      }).catch(() => {
        console.error(`Worker WhatsApp tertaut sesi ${session.id}: auth state belum tersimpan.`);
      });
    }, 350);
  };
  session.saveAuth = save;
  session.flushAuth = async () => {
    clearTimeout(saveTimer);
    const serialized = JSON.stringify(state, BufferJSON.replacer);
    await api(`/sesi/${session.id}/auth`, { auth_state: serialized }).catch(() => {});
    await saving.catch(() => {});
  };

  return {
    creds: state.creds,
    keys: makeCacheableSignalKeyStore({
      get(type, ids) {
        const out = {};
        for (const id of ids) {
          let value = state.keys[type]?.[id];
          if (type === 'app-state-sync-key' && value) {
            value = proto.Message.AppStateSyncKeyData.fromObject(value);
          }
          if (value !== undefined) out[id] = value;
        }
        return out;
      },
      set(data) {
        for (const [type, values] of Object.entries(data || {})) {
          state.keys[type] ||= {};
          for (const [id, value] of Object.entries(values || {})) {
            if (value === null || value === undefined) delete state.keys[type][id];
            else state.keys[type][id] = value;
          }
        }
        save();
      },
    }, silentLogger),
  };
}

function extractText(message) {
  const m = message?.message || {};
  return String(
    m.conversation
    || m.extendedTextMessage?.text
    || m.imageMessage?.caption
    || m.videoMessage?.caption
    || m.documentMessage?.caption
    || m.buttonsResponseMessage?.selectedDisplayText
    || m.listResponseMessage?.title
    || '',
  ).trim();
}

async function postEvent(session, payload) {
  try {
    await api(`/sesi/${session.id}/peristiwa`, payload);
  } catch {
    console.error(`Worker WhatsApp tertaut sesi ${session.id}: peristiwa belum tercatat.`);
  }
}

async function claimLoop(session) {
  const generation = (session.claimGeneration || 0) + 1;
  session.claimGeneration = generation;
  while (!stopping && sessions.get(session.id) === session && session.connected
    && session.socket && session.claimGeneration === generation) {
    try {
      const result = await api(`/sesi/${session.id}/pesan/klaim`, {});
      for (const item of result.pesan || []) {
        if (!session.connected || !session.socket) break;
        try {
          let sent;
          if (item.berkas_base64) {
            sent = await session.socket.sendMessage(item.tujuan, {
              document: Buffer.from(item.berkas_base64, 'base64'),
              mimetype: item.berkas_mime || 'application/octet-stream',
              fileName: item.berkas_nama || 'lapakpilot-rekap.csv',
              caption: String(item.teks || '').slice(0, 1000),
            });
          } else {
            sent = await session.socket.sendMessage(item.tujuan, {
              text: String(item.teks || '').slice(0, 4096),
            });
          }
          await api(`/pesan/${item.id}/hasil`, {
            ok: true,
            message_id: sent?.key?.id || null,
          });
        } catch {
          await api(`/pesan/${item.id}/hasil`, { ok: false }).catch(() => {});
        }
        // Jeda kirim konservatif untuk mengurangi pola spam dan risiko blokir.
        await sleep(1500);
      }
      if (!(result.pesan || []).length) await sleep(2500);
    } catch {
      await sleep(5000);
    }
  }
}

async function startSession(remote) {
  const session = {
    id: remote.id,
    authVersion: remote.auth_version,
    pairingVersion: remote.pairing_version,
    connected: false,
    socket: null,
    reconnectAttempt: 0,
    closing: false,
  };
  sessions.set(session.id, session);
  const auth = makeAuthState(session, remote.auth_state);
  const socket = makeWASocket({
    auth,
    logger: silentLogger,
    browser: ['LapakPilot', 'Chrome', '1.0.0'],
    syncFullHistory: false,
    markOnlineOnConnect: false,
    generateHighQualityLinkPreview: false,
    connectTimeoutMs: 30000,
    defaultQueryTimeoutMs: 30000,
  });
  session.socket = socket;

  socket.ev.on('creds.update', () => session.saveAuth?.());
  socket.ev.on('connection.update', async (update) => {
    if (sessions.get(session.id) !== session) return;
    if (update.qr) {
      try {
        const qr = await QRCode.toDataURL(update.qr, {
          errorCorrectionLevel: 'M', margin: 2, width: 360,
        });
        await postEvent(session, { jenis: 'qr', qr });
      } catch {
        console.error(`Worker WhatsApp tertaut sesi ${session.id}: QR belum bisa dibuat.`);
      }
    }
    if (update.connection === 'open') {
      session.connected = true;
      session.reconnectAttempt = 0;
      const jid = jidNormalizedUser(socket.user?.id || '');
      await session.flushAuth?.();
      await postEvent(session, { jenis: 'terhubung', jid });
      claimLoop(session);
    }
    if (update.connection === 'close') {
      session.connected = false;
      const statusCode = update.lastDisconnect?.error?.output?.statusCode;
      if (session.closing) return;
      if (statusCode === DisconnectReason.loggedOut) {
        sessions.delete(session.id);
        await postEvent(session, { jenis: 'perlu_qr' });
        return;
      }
      if (statusCode === DisconnectReason.forbidden) {
        sessions.delete(session.id);
        await postEvent(session, { jenis: 'diblokir' });
        return;
      }
      if (statusCode === DisconnectReason.badSession) {
        sessions.delete(session.id);
        await postEvent(session, { jenis: 'perlu_qr' });
        return;
      }
      await postEvent(session, { jenis: 'terputus_sementara' });
      session.reconnectAttempt += 1;
      const delay = Math.min(60000, 3000 * (2 ** Math.min(session.reconnectAttempt, 4)));
      await sleep(delay);
      if (!stopping && sessions.get(session.id) === session && !session.closing) {
        sessions.delete(session.id);
        await startSession({
          id: session.id,
          auth_version: session.authVersion,
          pairing_version: session.pairingVersion,
          auth_state: JSON.stringify(session.authState, BufferJSON.replacer),
        }).catch(() => {});
      }
    }
  });

  socket.ev.on('messages.upsert', async ({ messages, type }) => {
    if (type !== 'notify') return;
    for (const message of messages || []) {
      const key = message.key || {};
      const remoteJid = key.remoteJidAlt || key.remoteJid || '';
      const participant = key.participantAlt || key.participant || remoteJid;
      const text = extractText(message);
      if (!key.id || !remoteJid || !text) continue;
      if (remoteJid.endsWith('@g.us') || remoteJid.endsWith('@broadcast')
        || remoteJid.endsWith('@newsletter') || remoteJid === 'status@broadcast') continue;
      try {
        await api(`/sesi/${session.id}/masuk`, {
          message_id: key.id,
          remote_jid: remoteJid,
          pengirim_jid: key.fromMe ? jidNormalizedUser(socket.user?.id || '') : participant,
          dari_sendiri: Boolean(key.fromMe),
          teks: text.slice(0, 8000),
        });
      } catch {
        console.error(`Worker WhatsApp tertaut sesi ${session.id}: pesan masuk belum diproses.`);
      }
    }
  });
  return session;
}

async function stopSession(session, logout) {
  session.closing = true;
  session.connected = false;
  sessions.delete(session.id);
  try {
    if (logout && session.socket) await session.socket.logout();
  } catch {}
  try { session.socket?.end?.(new Error('Diputuskan pemilik')); } catch {}
  await postEvent(session, { jenis: 'putus' });
}

async function syncLoop() {
  while (!stopping) {
    try {
      const dikenal = [...sessions.values()].map((session) => ({
        id: session.id, auth_version: session.authVersion,
      }));
      const result = await api('/sinkron', { sesi: dikenal });
      const wanted = new Map((result.sesi || []).map((item) => [item.id, item]));
      for (const [id, session] of [...sessions.entries()]) {
        const remote = wanted.get(id);
        if (!remote || !remote.diinginkan) {
          await stopSession(session, true);
        } else if ((remote.pairing_version !== session.pairingVersion
          || (remote.auth_state && remote.auth_version !== session.authVersion)) && !session.connected) {
          await stopSession(session, false);
        }
      }
      for (const remote of result.sesi || []) {
        if (remote.diinginkan && !sessions.has(remote.id)) {
          await startSession(remote);
        }
      }
    } catch {
      console.error('Worker WhatsApp tertaut: sinkronisasi Laravel gagal, mencoba lagi.');
    }
    await sleep(4000);
  }
}

for (const signal of ['SIGTERM', 'SIGINT']) {
  process.on(signal, async () => {
    stopping = true;
    for (const session of [...sessions.values()]) {
      session.closing = true;
      await session.flushAuth?.().catch(() => {});
      try { session.socket?.end?.(new Error('Worker berhenti')); } catch {}
    }
    process.exit(0);
  });
}

console.log('Worker WhatsApp perangkat tertaut LapakPilot berjalan.');
syncLoop();
