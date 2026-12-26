/**
 * Hunt puzzle, under the summary wheel. Players drag the pieces they won, turn them by a quarter
 * and neighbors snap together. Every move is kept in the browser; the account only receives the
 * puzzle when the player asks for it, and once when the page is left with unsaved changes.
 */
(function () {
  'use strict';

  const TOTAL = 80;
  const COLS = 10;
  const ROWS = 8;
  // One cell is 100 units wide on the board.
  const BOARD_W = COLS * 100;
  const BOARD_H = ROWS * 100;
  const MARGIN = 34;
  // Two neighbors closer than this snap together (8 % of a cell).
  const SNAP = 8;
  const NO_SAVE = '0:0';
  const FRESH_GLOW_MS = 9000;

  /** Quarter turns around the origin. */
  const rotate = (x, y, turns) => {
    let point = [x, y];
    for (let k = 0; k < turns; k += 1) point = [-point[1], point[0]];
    return point;
  };

  const readStore = (key) => {
    try {
      return JSON.parse(window.localStorage.getItem(key));
    } catch (error) {
      return null;
    }
  };

  const writeStore = (key, value) => {
    try {
      window.localStorage.setItem(key, JSON.stringify(value));
    } catch (error) {
      // Private browsing or full storage: the account save still works.
    }
  };

  /**
   * Which puzzle to open: the one left in this browser, or the one of the account.
   * A conflict only exists when both moved on from the same save.
   */
  const choosePuzzle = (local, server) => {
    const fromServer = { state: server.state, token: server.token, synced: JSON.stringify(server.state) };
    if (!local || !Array.isArray(local.state)) return fromServer;
    if (local.token === server.token) return local;
    const mine = JSON.stringify(local.state);
    const row = (token) => String(token).split(':')[0];
    const related = row(local.token) === '0' || row(local.token) === row(server.token);
    if (mine === local.synced || mine === fromServer.synced || server.token === NO_SAVE || !related) {
      return fromServer;
    }
    // The account holds what this browser sent while leaving: just carry on from there.
    if (local.sent === fromServer.synced) return { ...local, token: server.token, synced: fromServer.synced };
    return { ...local, conflict: true };
  };

  /** Positions, snapping and groups, without any drawing. */
  const createTable = (list) => {
    const pieces = list.map((piece) => ({
      ...piece, place: '', x: 0, y: 0, turns: 0, group: piece.id, fresh: false,
    }));
    const byId = new Map(pieces.map((piece) => [piece.id, piece]));
    const byCell = new Map(pieces.map((piece) => [piece.row * 100 + piece.col, piece]));
    const table = { pieces, byId, tray: [], stack: [] };
    let nextGroup = 1000;

    const neighbors = (piece) => [[0, 1], [0, -1], [1, 0], [-1, 0]]
      .map(([row, col]) => byCell.get((piece.row + row) * 100 + piece.col + col))
      .filter((piece2) => piece2 && piece2.place === 'board');

    /** Where b must be, relative to a, once both are assembled. */
    const offset = (a, b) => rotate((b.col - a.col) * 100, (b.row - a.row) * 100, a.turns);

    table.groupOf = (group) => pieces.filter((piece) => piece.place === 'board' && piece.group === group);

    /** Keep a group on the board; one larger than the board may overflow. */
    table.keepInside = (group) => {
      const xs = group.map((piece) => piece.x);
      const ys = group.map((piece) => piece.y);
      const shift = (min, max, size) => {
        if (max - min > size - 95) return 0;
        if (min < 50) return 50 - min;
        return max > size - 50 ? size - 50 - max : 0;
      };
      const dx = shift(Math.min(...xs), Math.max(...xs), BOARD_W);
      const dy = shift(Math.min(...ys), Math.max(...ys), BOARD_H);
      group.forEach((piece) => {
        piece.x += dx;
        piece.y += dy;
      });
    };

    /** Snap a dropped group to every close neighbor. Returns the new joints. */
    table.snap = (dropped) => {
      const joints = [];
      let mine = dropped;
      let first = true;
      let found = true;
      while (found) {
        found = false;
        for (const piece of mine) {
          const match = neighbors(piece).find((other) => {
            if (other.group === piece.group || other.turns !== piece.turns) return false;
            const [u, v] = offset(piece, other);
            return Math.hypot(other.x - piece.x - u, other.y - piece.y - v) <= SNAP;
          });
          if (match) {
            const [u, v] = offset(piece, match);
            const dx = match.x - piece.x - u;
            const dy = match.y - piece.y - v;
            const other = table.groupOf(match.group);
            // The dropped group moves to the first neighbor, then further groups come to it.
            (first ? mine : other).forEach((member) => {
              member.x += first ? dx : -dx;
              member.y += first ? dy : -dy;
            });
            mine.forEach((member) => neighbors(member).forEach((near) => {
              if (other.includes(near)) joints.push([member, near]);
            }));
            first = false;
            other.forEach((member) => {
              member.group = piece.group;
            });
            mine = table.groupOf(piece.group);
            found = true;
            break;
          }
        }
      }
      return joints;
    };

    /** Turn a piece, and everything attached to it, by a quarter around that piece. */
    table.turn = (piece) => {
      const group = piece.place === 'board' ? table.groupOf(piece.group) : [piece];
      const { x, y } = piece;
      group.forEach((member) => {
        [member.x, member.y] = [x - (member.y - y), y + (member.x - x)];
        member.turns = (member.turns + 1) % 4;
      });
      piece.fresh = false;
      return group;
    };

    table.toBoard = (piece, x, y) => {
      table.tray = table.tray.filter((id) => id !== piece.id);
      nextGroup += 1;
      Object.assign(piece, { place: 'board', group: nextGroup, x, y, fresh: false });
      table.stack.push(piece.id);
    };

    table.toTray = (piece, index) => {
      table.stack = table.stack.filter((id) => id !== piece.id);
      piece.place = 'tray';
      table.tray.splice(index, 0, piece.id);
    };

    table.raise = (ids) => {
      table.stack = [...table.stack.filter((id) => !ids.has(id)), ...table.stack.filter((id) => ids.has(id))];
    };

    /** Find which pieces are assembled again, and put them exactly side by side. */
    table.regroup = () => {
      const seen = new Set();
      pieces.forEach((root) => {
        if (root.place !== 'board' || seen.has(root)) return;
        nextGroup += 1;
        const queue = [root];
        seen.add(root);
        while (queue.length) {
          const piece = queue.pop();
          piece.group = nextGroup;
          neighbors(piece).forEach((other) => {
            if (seen.has(other) || other.turns !== piece.turns) return;
            const [u, v] = offset(piece, other);
            // Stored positions are rounded.
            if (Math.hypot(other.x - piece.x - u, other.y - piece.y - v) < 2) {
              other.x = piece.x + u;
              other.y = piece.y + v;
              seen.add(other);
              queue.push(other);
            }
          });
        }
      });
    };

    /** Pieces never touched are left out: they come back as new ones. */
    table.serialize = () => [
      ...table.tray.map((id) => byId.get(id)).filter((piece) => !piece.fresh)
        .map((piece) => [piece.id, 0, 0, 0, piece.turns]),
      ...table.stack.map((id) => byId.get(id))
        .map((piece) => [piece.id, 1, Math.round(piece.x), Math.round(piece.y), piece.turns]),
    ];

    /** Lay out a saved state. Owned pieces it does not know are new and go first in the tray. */
    table.restore = (state, owned) => {
      table.tray = [];
      table.stack = [];
      pieces.forEach((piece) => Object.assign(piece, { place: '', fresh: false }));
      state.forEach(([id, onBoard, x, y, turns]) => {
        const piece = byId.get(id);
        if (!piece || !owned.has(id) || piece.place) return;
        Object.assign(piece, { place: onBoard ? 'board' : 'tray', x, y, turns });
        (onBoard ? table.stack : table.tray).push(id);
      });
      const fresh = pieces.filter((piece) => owned.has(piece.id) && !piece.place);
      fresh.forEach((piece) => Object.assign(piece, {
        place: 'tray', fresh: true, turns: Math.floor(Math.random() * 4),
      }));
      table.tray.unshift(...fresh.map((piece) => [Math.random(), piece.id])
        .sort((a, b) => a[0] - b[0]).map(([, id]) => id));
      table.regroup();
      return fresh.length;
    };

    table.isComplete = (group) => group.length === TOTAL && group[0].turns === 0;

    return table;
  };

  const start = (root) => {
    const data = JSON.parse(root.querySelector('[data-puzzle-donnees]').textContent);
    const text = data.text;
    const find = (name) => root.querySelector(`[data-puzzle-${name}]`);
    const game = find('jeu');
    const canvas = game.querySelector('canvas');
    const ctx = canvas.getContext('2d');
    if (!ctx) return;

    const storeKey = `cat-puzzle-${data.hunt}-${data.user}`;
    const helpKey = 'cat-puzzle-aide';
    const calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const touchScreen = window.matchMedia('(pointer: coarse)').matches;
    const table = createTable(data.pieces);
    const { byId } = table;
    const simulator = data.sources.length > 0;
    let owned = new Set(data.pieces.map((piece) => piece.id));

    /* ---------- images ---------- */
    let near = false;
    const paint = (size, draw) => {
      const layer = document.createElement('canvas');
      layer.width = size;
      layer.height = size;
      draw(layer.getContext('2d', { willReadFrequently: true }), layer);
      return layer;
    };
    const tint = (color, size, draw) => paint(size, (q) => {
      draw(q);
      q.globalCompositeOperation = 'source-in';
      q.fillStyle = color;
      q.fillRect(0, 0, size, size);
    });
    const loadImages = () => {
      if (!near) return;
      table.pieces.forEach((piece) => {
        if (!piece.place || piece.image) return;
        const image = new Image();
        piece.image = image;
        image.onload = () => {
          const shape = (q, x, size) => q.drawImage(image, 0, 0, 300, 300, x, x, size, size);
          paint(100, (q) => {
            shape(q, 0, 100);
            const pixels = q.getImageData(0, 0, 100, 100).data;
            piece.mask = Uint8Array.from({ length: 10000 }, (_, i) => (pixels[i * 4 + 3] > 90 ? 1 : 0));
          });
          piece.shadow = tint('#000', 44, (q) => shape(q, 2, 40));
          piece.glow = tint('#ffd978', 44, (q) => shape(q, 2, 40));
          piece.edge = tint('#ffedc8', 200, (q) => q.drawImage(image, 300, 0, 200, 200, 0, 0, 200, 200));
          piece.ready = true;
          refresh();
        };
        image.src = piece.url;
      });
    };

    /* ---------- layout ---------- */
    let width = 0;
    let height = 0;
    let density = 1;
    let board = null;
    let tray = null;
    let full = false;
    let backdrop = null;
    let scroll = 0;
    let camera = { zoom: 1, x: 0, y: 0 };

    const outerW = BOARD_W + 2 * MARGIN;
    const outerH = BOARD_H + 2 * MARGIN;
    const scale = () => Math.min(board.w / outerW, board.h / outerH) * camera.zoom;
    const origin = () => {
      const s = scale();
      return [
        board.x + board.w / 2 - (BOARD_W / 2 + camera.x) * s,
        board.y + board.h / 2 - (BOARD_H / 2 + camera.y) * s,
      ];
    };
    const toBoardUnits = (x, y) => {
      const s = scale();
      const [ox, oy] = origin();
      return [(x - ox) / s, (y - oy) / s];
    };
    const step = () => tray.size * 1.47;
    const columns = () => Math.ceil(table.tray.length / tray.rows);
    const maxScroll = () => Math.max(0, columns() * step() + 20 - (tray.vertical ? tray.h : tray.w));
    const clampView = () => {
      const s = scale();
      const limitX = Math.max(0, BOARD_W / 2 + MARGIN - board.w / 2 / s);
      const limitY = Math.max(0, BOARD_H / 2 + MARGIN - board.h / 2 / s);
      camera.x = Math.max(-limitX, Math.min(limitX, camera.x));
      camera.y = Math.max(-limitY, Math.min(limitY, camera.y));
      scroll = Math.max(0, Math.min(maxScroll(), scroll));
    };
    const slot = (index) => {
      const lane = index % tray.rows;
      const along = Math.floor(index / tray.rows);
      const across = (lane - (tray.rows - 1) / 2) * step();
      if (tray.vertical) return [tray.x + tray.w / 2 + across, tray.y + 10 + step() * (along + 0.5) - scroll];
      const blank = Math.max(0, (tray.w - 20 - columns() * step()) / 2);
      return [tray.x + 10 + blank + step() * (along + 0.5) - scroll, tray.y + tray.h / 2 + across];
    };

    const paintBackdrop = () => {
      backdrop = document.createElement('canvas');
      backdrop.width = canvas.width;
      backdrop.height = canvas.height;
      const q = backdrop.getContext('2d');
      q.scale(density, density);
      const { x, y, w, h } = tray;
      const wood = q.createLinearGradient(x, y, tray.vertical ? x + w : x, tray.vertical ? y : y + h);
      wood.addColorStop(0, '#1a100a');
      wood.addColorStop(0.12, '#35231a');
      wood.addColorStop(1, '#241710');
      q.fillStyle = wood;
      q.fillRect(x, y, w, h);
      q.save();
      q.beginPath();
      q.rect(x, y, w, h);
      q.clip();
      for (let i = 0; i < 70; i += 1) {
        q.strokeStyle = i % 3 ? '#0000001f' : '#c98f4a12';
        q.lineWidth = 0.6 + (i % 4) * 0.5;
        const v = y + h * ((i * 0.618) % 1);
        q.beginPath();
        q.moveTo(x, v);
        q.bezierCurveTo(x + w * 0.3, v + 6 * Math.sin(i), x + w * 0.6, v - 7 * Math.cos(i), x + w, v + 3);
        q.stroke();
      }
      q.restore();
      q.strokeStyle = '#a06c2e';
      q.lineWidth = 2;
      q.strokeRect(x + 1, y + 1, w - 2, h - 2);
      q.strokeStyle = '#5b3d16';
      q.lineWidth = 1;
      q.strokeRect(x + 4, y + 4, w - 8, h - 8);
    };

    /** Same bronze as the summary wheel: outer rim, worn brown band, rivets, thin gold line. */
    const forgeFrame = () => {
      const frame = document.createElement('canvas');
      frame.width = outerW * 2;
      frame.height = outerH * 2;
      const q = frame.getContext('2d');
      q.scale(2, 2);
      let seed = 7;
      const random = () => {
        seed = (seed * 16807) % 2147483647;
        return seed / 2147483647;
      };
      q.fillStyle = '#33210f';
      q.fillRect(0, 0, outerW, outerH);
      for (let i = 0; i < 90; i += 1) {
        const x = random() * outerW;
        const y = random() * outerH;
        const r = 40 + random() * 90;
        const stain = q.createRadialGradient(x, y, 0, x, y, r);
        stain.addColorStop(0, i % 2 ? '#7a4a1c55' : '#1a0f0866');
        stain.addColorStop(1, '#33210f00');
        q.fillStyle = stain;
        q.fillRect(x - r, y - r, 2 * r, 2 * r);
      }
      q.lineWidth = 0.5;
      for (let i = 0; i < 900; i += 1) {
        const x = random() * outerW;
        const y = random() * outerH;
        q.strokeStyle = i % 3 ? '#d79a4a26' : '#00000033';
        q.beginPath();
        q.moveTo(x, y);
        q.lineTo(x + 4 + random() * 16, y + (random() - 0.5) * 3);
        q.stroke();
      }
      const rim = (inset, size, blur, layers) => {
        [layers[0], ...layers].forEach(([part, color], i) => {
          q.shadowColor = '#000c';
          q.shadowBlur = i ? 0 : blur;
          q.strokeStyle = color;
          q.lineWidth = size * part;
          const d = inset + size / 2 - (i > 1 ? size * 0.1 : 0);
          q.strokeRect(d, d, outerW - 2 * d, outerH - 2 * d);
        });
      };
      rim(0, 9, 8, [[1, '#6b421a'], [0.72, '#a06c2e'], [0.42, '#c8924a'], [0.14, '#efc988']]);
      rim(26, 5, 6, [[1, '#7d5420'], [0.7, '#c8983e'], [0.3, '#f4d583']]);
      const rivet = (x, y) => {
        q.fillStyle = '#0009';
        q.beginPath();
        q.arc(x + 0.7, y + 1.2, 4.9, 0, 7);
        q.fill();
        const metal = q.createRadialGradient(x - 1.5, y - 1.7, 0.3, x, y, 4.6);
        metal.addColorStop(0, '#ffe6ab');
        metal.addColorStop(0.45, '#c08a40');
        metal.addColorStop(1, '#5a3714');
        q.fillStyle = metal;
        q.beginPath();
        q.arc(x, y, 4.4, 0, 7);
        q.fill();
      };
      const m = 17.5;
      for (let i = 0; i <= 10; i += 1) {
        const x = m + (i * (outerW - 2 * m)) / 10;
        rivet(x, m);
        rivet(x, outerH - m);
      }
      for (let i = 1; i < 8; i += 1) {
        const y = m + (i * (outerH - 2 * m)) / 8;
        rivet(m, y);
        rivet(outerW - m, y);
      }
      return frame;
    };
    const frame = forgeFrame();

    const fit = () => {
      density = Math.min(window.devicePixelRatio || 1, 2);
      width = game.clientWidth;
      if (!width) return;
      if (!full) {
        const s = width / outerW;
        const size = Math.max(s * 92, 46);
        board = { x: 0, y: 0, w: width, h: outerH * s };
        tray = { x: 0, y: board.h + 8, w: width, h: 2 * size * 1.5 + 16, rows: 2, size, vertical: false };
        height = tray.y + tray.h;
        camera = { zoom: 1, x: 0, y: 0 };
      } else {
        height = game.clientHeight || window.innerHeight;
        if (width > height) {
          const w = Math.min(width * 0.76, (height * outerW) / outerH);
          const size = Math.max((w / outerW) * 88, 44);
          board = { x: 0, y: 0, w, h: height };
          tray = { x: w + 8, y: 56, w: width - w - 8, h: height - 56, size, vertical: true };
          tray.rows = Math.max(1, Math.floor((tray.w - 10) / (size * 1.45)));
        } else {
          const h = Math.min(height * 0.62, ((width * outerH) / outerW) * 1.25);
          const size = Math.max((width / outerW) * 92, 52);
          board = { x: 0, y: 0, w: width, h };
          tray = { x: 0, y: h + 8, w: width, h: height - h - 64, size, vertical: false };
          tray.rows = Math.max(1, Math.floor((tray.h - 8) / (size * 1.45)));
        }
      }
      game.classList.toggle('puzzle__jeu--large', width > height);
      canvas.width = Math.round(width * density);
      canvas.height = Math.round(height * density);
      canvas.style.height = `${height}px`;
      clampView();
      paintBackdrop();
      refresh();
    };

    const zoomBy = (factor, x = board.x + board.w / 2, y = board.y + board.h / 2) => {
      const [u, v] = toBoardUnits(x, y);
      camera.zoom = Math.max(1, Math.min(5, camera.zoom * factor));
      const [u2, v2] = toBoardUnits(x, y);
      camera.x += u - u2;
      camera.y += v - v2;
      clampView();
      refresh();
    };

    /* ---------- drawing ---------- */
    let frameRequest = 0;
    let held = null;
    let turning = null;
    let flight = null;
    let sparks = null;
    let finale = 0;
    let glowUntil = 0;

    function refresh() {
      if (!frameRequest && backdrop) frameRequest = window.requestAnimationFrame(draw);
    }

    /** Numbers and signs never turn with their piece: they would tell which way is up. */
    const drawMarks = (piece, half, angle) => {
      const quarter = (((angle / (Math.PI / 2)) % 4) + 4) % 4;
      const a = Math.floor(quarter) % 4;
      const b = (a + 1) % 4;
      const d = quarter - Math.floor(quarter);
      const k = half / 150;
      piece.marks.forEach(({ box, at }) => {
        const u = at[a][0] * (1 - d) + at[b][0] * d;
        const v = at[a][1] * (1 - d) + at[b][1] * d;
        ctx.drawImage(
          piece.image, ...box,
          (u * half) / 100 - (box[2] * k) / 2, (v * half) / 100 - (box[3] * k) / 2, box[2] * k, box[3] * k,
        );
      });
    };

    /** `half` is the size of one cell on screen: images cover two cells. */
    const drawPiece = (piece, x, y, half, angle, lifted, glowing, now) => {
      if (!piece.ready) return;
      ctx.save();
      ctx.translate(x, y);
      if (glowing) {
        ctx.save();
        ctx.globalAlpha = calm ? 0.7 : 0.5 + 0.35 * Math.sin(now / 330);
        ctx.rotate(angle);
        ctx.drawImage(piece.glow, -half * 1.14, -half * 1.14, half * 2.28, half * 2.28);
        ctx.restore();
      }
      ctx.save();
      ctx.globalAlpha = lifted ? 0.4 : 0.55;
      ctx.translate(lifted ? half * 0.05 : 0, half * (lifted ? 0.13 : 0.035));
      ctx.rotate(angle);
      ctx.drawImage(piece.shadow, -half * 1.1, -half * 1.1, half * 2.2, half * 2.2);
      ctx.restore();
      ctx.save();
      ctx.rotate(angle);
      ctx.drawImage(piece.image, 0, 0, 300, 300, -half, -half, half * 2, half * 2);
      // The lit edge of the engraving always falls on the same side of the screen.
      const shift = half * 0.014;
      const cos = Math.cos(angle);
      const sin = Math.sin(angle);
      ctx.globalAlpha = 0.42;
      ctx.drawImage(piece.edge, -half + shift * (cos + sin), -half + shift * (cos - sin), half * 2, half * 2);
      ctx.globalAlpha = 1;
      ctx.drawImage(piece.image, 300, 0, 200, 200, -half, -half, half * 2, half * 2);
      ctx.restore();
      drawMarks(piece, half, angle);
      ctx.restore();
    };

    /** A short glint along each new joint. */
    const drawSparks = (now, s, ox, oy) => {
      const k = (now - sparks.at) / 520;
      if (k >= 1) {
        sparks = null;
        return;
      }
      const force = Math.sin(k * Math.PI);
      const slide = calm ? 0 : (k * 2 - 1) * 50;
      ctx.save();
      ctx.globalCompositeOperation = 'lighter';
      sparks.joints.forEach(([piece, other]) => {
        const [a, b] = rotate((other.col - piece.col) * 50, (other.row - piece.row) * 50, piece.turns);
        const x = ox + (piece.x + a + (b ? slide : 0)) * s;
        const y = oy + (piece.y + b + (a ? slide : 0)) * s;
        const r = 26 * s;
        const light = ctx.createRadialGradient(x, y, 0, x, y, r);
        light.addColorStop(0, `rgba(255,238,190,${0.9 * force})`);
        light.addColorStop(0.35, `rgba(255,196,96,${0.4 * force})`);
        light.addColorStop(1, 'rgba(255,170,60,0)');
        ctx.fillStyle = light;
        ctx.fillRect(x - r, y - r, 2 * r, 2 * r);
      });
      ctx.restore();
    };

    /** Puzzle completed: one light runs along the engraved lines. */
    let lines = null;
    let lightLayer = null;
    const boardLayer = () => {
      const layer = document.createElement('canvas');
      layer.width = BOARD_W;
      layer.height = BOARD_H;
      return layer;
    };
    const drawFinale = (now, s, ox, oy) => {
      const k = (now - finale) / 3200;
      if (k < 0) return;
      if (k >= 1) {
        finale = 0;
        lines = null;
        lightLayer = null;
        return;
      }
      if (!lines) {
        const flat = boardLayer();
        const q = flat.getContext('2d');
        table.pieces.forEach((piece) => piece.ready && q.drawImage(
          piece.image, 300, 0, 200, 200, piece.col * 100 - 150, piece.row * 100 - 150, 200, 200,
        ));
        lines = boardLayer();
        const glow = lines.getContext('2d');
        glow.filter = 'blur(5px)';
        for (let i = 0; i < 4; i += 1) glow.drawImage(flat, 0, 0);
        glow.filter = 'none';
        for (let i = 0; i < 5; i += 1) glow.drawImage(flat, 0, 0);
        lightLayer = boardLayer();
      }
      const q = lightLayer.getContext('2d');
      q.globalCompositeOperation = 'source-over';
      q.clearRect(0, 0, BOARD_W, BOARD_H);
      if (calm) {
        q.fillStyle = `rgba(255,226,150,${Math.sin(k * Math.PI)})`;
      } else {
        const u = -400 + k * 2300;
        const beam = q.createLinearGradient(u - 330, 0, u + 130, 130);
        beam.addColorStop(0, 'rgba(255,190,90,0)');
        beam.addColorStop(0.7, 'rgba(255,214,130,.85)');
        beam.addColorStop(0.88, 'rgba(255,250,225,1)');
        beam.addColorStop(1, 'rgba(255,220,140,0)');
        q.fillStyle = beam;
      }
      q.fillRect(0, 0, BOARD_W, BOARD_H);
      q.globalCompositeOperation = 'destination-in';
      q.drawImage(lines, 0, 0);
      ctx.save();
      ctx.globalCompositeOperation = 'lighter';
      ctx.drawImage(lightLayer, ox, oy, BOARD_W * s, BOARD_H * s);
      ctx.restore();
      table.pieces.forEach((piece) => {
        if (piece.place !== 'board' || !piece.ready) return;
        ctx.save();
        ctx.translate(ox + piece.x * s, oy + piece.y * s);
        drawMarks(piece, 100 * s, 0);
        ctx.restore();
      });
    };

    const clipTo = (area, inset, render) => {
      ctx.save();
      ctx.beginPath();
      ctx.rect(area.x + inset, area.y + inset, area.w - 2 * inset, area.h - 2 * inset);
      ctx.clip();
      render();
      ctx.restore();
    };

    function draw(now) {
      frameRequest = 0;
      let again = false;
      const s = scale();
      const [ox, oy] = origin();
      ctx.setTransform(density, 0, 0, density, 0, 0);
      ctx.clearRect(0, 0, width, height);
      ctx.drawImage(backdrop, 0, 0, width, height);
      clipTo(board, 0, () => {
        ctx.translate(ox, oy);
        ctx.scale(s, s);
        ctx.drawImage(frame, -MARGIN, -MARGIN, outerW, outerH);
        ctx.fillStyle = '#120b06';
        ctx.fillRect(-3, -3, BOARD_W + 6, BOARD_H + 6);
        const night = ctx.createRadialGradient(500, 400, 60, 500, 400, 680);
        night.addColorStop(0, '#232c42');
        night.addColorStop(1, '#111624');
        ctx.fillStyle = night;
        ctx.fillRect(-1, -1, BOARD_W + 2, BOARD_H + 2);
      });

      const turnPart = turning ? Math.min(1, (now - turning.at) / 150) : 1;
      const flightPart = flight ? 1 - (1 - Math.min(1, (now - flight.at) / 420)) ** 3 : 1;
      if (turnPart < 1 || flightPart < 1) again = true;
      const turnLeft = (-(1 - turnPart) * Math.PI) / 2;

      const drawOnBoard = (piece) => {
        let { x, y } = piece;
        let angle = (piece.turns * Math.PI) / 2;
        if (turning && turning.ids.has(piece.id)) {
          const u = x - turning.x;
          const v = y - turning.y;
          x = turning.x + u * Math.cos(turnLeft) - v * Math.sin(turnLeft);
          y = turning.y + u * Math.sin(turnLeft) + v * Math.cos(turnLeft);
          angle += turnLeft;
        }
        if (flight && flight.from.has(piece.id)) {
          const [x0, y0] = flight.from.get(piece.id);
          x = x0 + (x - x0) * flightPart;
          y = y0 + (y - y0) * flightPart;
        }
        const lifted = Boolean(held && held.ids.has(piece.id));
        drawPiece(piece, ox + x * s, oy + y * s, 100 * s, angle, lifted, false, now);
      };

      clipTo(board, 0, () => {
        table.stack.forEach((id) => (held && held.ids.has(id)) || drawOnBoard(byId.get(id)));
        if (sparks) {
          again = true;
          drawSparks(now, s, ox, oy);
        }
        if (finale) {
          again = true;
          drawFinale(now, s, ox, oy);
        }
      });

      const shown = demonstrate(now);
      if (shown && !calm) again = true;
      clipTo(tray, 3, () => table.tray.forEach((id, index) => {
        const piece = byId.get(id);
        const [x, y] = slot(index);
        const far = tray.size * 2;
        if (shown && shown.id === id) return;
        if (tray.vertical ? y < tray.y - far || y > height + far : x < -far || x > width + far) return;
        const angle = (piece.turns * Math.PI) / 2 + (turning && turning.ids.has(id) ? turnLeft : 0);
        const beating = piece.fresh && !calm && now < glowUntil;
        if (beating) again = true;
        drawPiece(piece, x, y, tray.size, angle, false, piece.fresh && (beating || calm), now);
      }));

      const overflow = maxScroll();
      if (overflow > 1) {
        const track = (tray.vertical ? tray.h : tray.w) - 24;
        const length = Math.max(30, (track * track) / (track + overflow));
        const at = 12 + ((track - length) * scroll) / overflow;
        ctx.fillStyle = '#e9c87899';
        if (tray.vertical) ctx.fillRect(tray.x + tray.w - 9, tray.y + at, 3, length);
        else ctx.fillRect(tray.x + at, tray.y + tray.h - 9, length, 3);
      }
      if (held) table.stack.forEach((id) => held.ids.has(id) && drawOnBoard(byId.get(id)));
      if (shown) {
        const piece = byId.get(shown.id);
        const angle = (piece.turns * Math.PI) / 2 + shown.angle;
        drawPiece(piece, shown.x, shown.y, tray.size, angle, shown.lifted, false, now);
      }
      if (turning && turnPart >= 1) endTurn();
      if (flight && flightPart >= 1) flight = null;
      if (again || turning) refresh();
    }

    /* ---------- demonstration: a hand turns a piece, then drags it to the board ---------- */
    const hand = find('main');
    const advice = find('conseil');
    const help = find('aide');
    let learned = Boolean(readStore(helpKey));
    let onScreen = true;
    let demo = null;
    let demoAfter = 0;
    let gesture = null;
    const smooth = (value) => {
      const x = Math.max(0, Math.min(1, value));
      return x * x * (3 - 2 * x);
    };

    function demonstrate(now) {
      const idle = !gesture && !held && !turning && help.hidden && !conflict;
      if (learned || !onScreen || !idle || !table.tray.length || now < demoAfter) {
        hand.style.opacity = 0;
        advice.hidden = true;
        demo = null;
        return null;
      }
      if (!demo || !table.tray.includes(demo.id)) {
        // The piece closest to the middle of the tray.
        const middle = table.tray.map((id, index) => {
          const [x, y] = slot(index);
          return [Math.hypot(x - tray.x - tray.w / 2, y - tray.y - tray.h / 2), id];
        }).sort((a, b) => a[0] - b[0])[0][1];
        demo = { id: middle, at: now };
      }
      const [x0, y0] = slot(table.tray.indexOf(demo.id));
      const k = calm ? 1 : ((now - demo.at) % 5600) / 1000;
      const targetX = board.x + board.w * (tray.vertical ? 0.6 : 0.5);
      const targetY = board.y + board.h * (tray.vertical ? 0.5 : 0.62);
      const moved = smooth((k - 2.3) / 1.1) * (1 - smooth((k - 4.5) / 0.6));
      const x = x0 + (targetX - x0) * moved;
      const y = y0 + (targetY - y0) * moved;
      const pressing = (k > 0.85 && k < 1.1) || (k > 2.1 && k < 3.9);
      const arriving = (1 - smooth(k / 0.8)) * 50;
      hand.style.opacity = calm ? 1 : smooth(k / 0.4) * (1 - smooth((k - 4.1) / 0.3));
      hand.style.transform = `translate(${x - 19 + arriving}px, ${y - 4 + arriving}px) scale(${pressing ? 0.88 : 1})`;
      advice.hidden = false;
      advice.style.left = `${board.x + board.w / 2}px`;
      advice.style.top = `${board.y + Math.max(20, board.h * 0.09)}px`;
      return {
        id: demo.id,
        x,
        y,
        angle: calm ? 0 : ((smooth((k - 1) / 0.22) - smooth((k - 4.9) / 0.3)) * Math.PI) / 2,
        lifted: moved > 0.02,
      };
    }
    const learn = () => {
      if (learned) return;
      learned = true;
      writeStore(helpKey, 1);
    };
    const resumeDemo = () => {
      if (learned) return;
      demoAfter = performance.now() + 3500;
      window.setTimeout(refresh, 3530);
    };

    /* ---------- moves ---------- */
    let audio = null;
    const click = () => {
      try {
        if (navigator.vibrate) navigator.vibrate(8);
        audio = audio || new AudioContext();
        const t = audio.currentTime;
        const tone = audio.createOscillator();
        const volume = audio.createGain();
        tone.type = 'triangle';
        tone.frequency.setValueAtTime(1500, t);
        tone.frequency.exponentialRampToValueAtTime(420, t + 0.05);
        volume.gain.setValueAtTime(0.12, t);
        volume.gain.exponentialRampToValueAtTime(0.001, t + 0.07);
        tone.connect(volume).connect(audio.destination);
        tone.start();
        tone.stop(t + 0.08);
      } catch (error) {
        // No sound available.
      }
    };
    const flyHome = (group) => {
      flight = { at: performance.now(), from: new Map(group.map((piece) => [piece.id, [piece.x, piece.y]])) };
      group.forEach((piece) => Object.assign(piece, { x: piece.col * 100 - 50, y: piece.row * 100 - 50 }));
    };
    const settle = (group) => {
      table.keepInside(group);
      const joints = table.snap(group);
      if (!joints.length) return;
      sparks = { at: performance.now(), joints };
      click();
      const whole = table.groupOf(group[0].group);
      if (table.isComplete(whole)) {
        flyHome(whole);
        finale = performance.now() + 500;
      }
    };
    function endTurn() {
      const done = turning;
      turning = null;
      if (done && done.then) done.then();
    }
    const turnPiece = (piece) => {
      learn();
      const { x, y } = piece;
      const group = table.turn(piece);
      turning = {
        at: performance.now(),
        x,
        y,
        ids: new Set(group.map((member) => member.id)),
        then: piece.place === 'board' ? () => {
          settle(group);
          changed();
        } : null,
      };
      changed();
    };

    /* ---------- saves ---------- */
    const saveButton = find('sauver');
    const saveLabel = saveButton.querySelector('span');
    const savePicture = saveButton.querySelector('path');
    const conflictBox = find('conflit');
    let token = NO_SAVE;
    let synced = '[]';
    let sent = '';
    let sending = false;
    let failure = '';
    let conflict = null;
    let storeTimer = 0;

    const isDirty = () => JSON.stringify(table.serialize()) !== synced;
    const store = () => {
      window.clearTimeout(storeTimer);
      writeStore(storeKey, { state: table.serialize(), token, synced, sent });
    };
    const showSave = () => {
      const dirty = isDirty();
      const label = (sending && text.sending) || (failure && dirty && text[failure])
        || (dirty ? text.save : text.saved);
      saveButton.setAttribute('aria-disabled', String(!dirty || sending));
      saveButton.title = label;
      saveButton.classList.toggle('puzzle__sauver--erreur', Boolean(failure && dirty));
      if (saveLabel.textContent !== label) saveLabel.textContent = label;
      savePicture.setAttribute('d', dirty || sending ? 'M9 13V2M5 6l4-4 4 4M2 12v4h14v-4' : 'M2 10l5 5L16 4');
    };
    function changed() {
      failure = '';
      showSave();
      window.clearTimeout(storeTimer);
      storeTimer = window.setTimeout(store, 200);
      refresh();
    }
    const showConflict = (other) => {
      conflict = other;
      conflictBox.hidden = !other;
      refresh();
    };

    const send = async () => {
      if (sending || conflict || !isDirty()) return;
      const state = JSON.stringify(table.serialize());
      const before = sent;
      let resend = false;
      sending = true;
      failure = '';
      sent = state;
      store();
      showSave();
      const body = new FormData();
      Object.entries({ action: data.action, nonce: data.nonce, chasse_id: data.hunt, token, state })
        .forEach(([name, value]) => body.append(name, value));
      try {
        // keepalive lets the last save finish after the page is gone.
        const answer = await fetch(data.url, { method: 'POST', body, credentials: 'same-origin', keepalive: true });
        const result = await answer.json();
        if (result && result.success) {
          token = result.data.token;
          synced = state;
        } else if (result && result.data && result.data.code === 'version') {
          if (result.data.token === NO_SAVE) {
            // The save was erased meanwhile: start again from an empty account.
            token = NO_SAVE;
            failure = 'retry';
          } else if ([state, before].includes(JSON.stringify(result.data.state))) {
            // Our own save, sent while leaving the previous page, arrived late.
            token = result.data.token;
            synced = JSON.stringify(result.data.state);
            resend = synced !== state;
          } else {
            showConflict(result.data);
          }
        } else {
          // An expired session answers -1 or 0, not JSON data.
          failure = 'expired';
        }
      } catch (error) {
        failure = error instanceof SyntaxError ? 'expired' : 'offline';
      }
      sending = false;
      store();
      showSave();
      if (resend) await send();
    };

    const open = (puzzle) => {
      if (table.restore(puzzle.state, owned)) {
        scroll = 0;
        glowUntil = performance.now() + FRESH_GLOW_MS;
      }
      token = puzzle.token;
      synced = puzzle.synced;
      sent = puzzle.sent || '';
      loadImages();
    };

    saveButton.addEventListener('click', send);
    document.addEventListener('visibilitychange', () => {
      if (document.hidden) {
        store();
        send();
      }
    });
    find('autre').addEventListener('click', () => {
      const other = conflict;
      showConflict(null);
      open({ state: other.state, token: other.token, synced: JSON.stringify(other.state) });
      store();
      fit();
      showSave();
    });
    find('garder').addEventListener('click', () => {
      token = conflict.token;
      showConflict(null);
      send();
    });

    /* ---------- mouse and finger ---------- */
    const touches = (piece, dx, dy) => {
      if (!piece.mask) return false;
      const [u, v] = rotate(dx, dy, (4 - piece.turns) % 4);
      const a = Math.round(50 + u / 2);
      const b = Math.round(50 + v / 2);
      return a >= 0 && b >= 0 && a < 100 && b < 100 && piece.mask[b * 100 + a] === 1;
    };
    const inside = (area, x, y) => x >= area.x && x <= area.x + area.w && y >= area.y && y <= area.y + area.h;
    const pick = (x, y, finger) => {
      if (inside(board, x, y)) {
        const [u, v] = toBoardUnits(x, y);
        const hit = [...table.stack].reverse().map((id) => byId.get(id))
          .find((piece) => touches(piece, u - piece.x, v - piece.y));
        if (hit || !finger) return hit || null;
        // A finger may land just beside a piece.
        const closest = table.stack.map((id) => byId.get(id))
          .map((piece) => [Math.hypot(u - piece.x, v - piece.y), piece])
          .filter(([distance]) => distance < 70)
          .sort((a, b) => a[0] - b[0])[0];
        return closest ? closest[1] : null;
      }
      const index = table.tray.findIndex((id, k) => {
        const [a, b] = slot(k);
        return Math.max(Math.abs(x - a), Math.abs(y - b)) < step() / 2;
      });
      return index < 0 ? null : byId.get(table.tray[index]);
    };
    const pointers = new Map();
    const position = (event) => {
      const box = canvas.getBoundingClientRect();
      return [((event.clientX - box.left) * width) / box.width, ((event.clientY - box.top) * height) / box.height];
    };
    const spread = () => {
      const [a, b] = [...pointers.values()];
      return { distance: Math.hypot(a[0] - b[0], a[1] - b[1]), x: (a[0] + b[0]) / 2, y: (a[1] + b[1]) / 2 };
    };

    const grab = (piece, x, y) => {
      const [u, v] = toBoardUnits(x, y);
      gesture.type = 'hold';
      canvas.style.cursor = 'grabbing';
      if (piece.place === 'tray') table.toBoard(piece, u, v);
      const group = table.groupOf(piece.group);
      const [u0, v0] = gesture.fromTray ? [u, v] : toBoardUnits(gesture.x, gesture.y);
      held = {
        ids: new Set(group.map((member) => member.id)),
        members: group.map((member) => [member, member.x - u0, member.y - v0]),
      };
      table.raise(held.ids);
      refresh();
    };
    const drop = (x, y) => {
      if (!held) return;
      const group = held.members.map(([piece]) => piece);
      held = null;
      canvas.style.cursor = 'grab';
      if (group.length === 1 && inside(tray, x, y)) {
        const distances = Array.from({ length: table.tray.length + 1 }, (_, k) => {
          const [a, b] = slot(k);
          return Math.hypot(a - x, b - y);
        });
        table.toTray(group[0], distances.indexOf(Math.min(...distances)));
      } else {
        settle(group);
      }
      clampView();
      changed();
    };

    canvas.addEventListener('touchstart', (event) => {
      if (!board || !event.cancelable) return;
      const [x, y] = position(event.changedTouches[0]);
      // Outside pieces, a finger still scrolls the page.
      if (full || pick(x, y, true)) event.preventDefault();
    }, { passive: false });
    canvas.addEventListener('contextmenu', (event) => event.preventDefault());
    canvas.addEventListener('pointerdown', (event) => {
      if (event.button || !board || conflict) return;
      const [x, y] = position(event);
      pointers.set(event.pointerId, [x, y]);
      try {
        canvas.setPointerCapture(event.pointerId);
      } catch (error) {
        // The pointer is already gone.
      }
      if (pointers.size === 2 && full) {
        drop(-1, -1);
        gesture = { type: 'pinch', ...spread() };
        return;
      }
      if (pointers.size > 1) return;
      if (turning) endTurn();
      const finger = event.pointerType !== 'mouse';
      const piece = pick(x, y, finger);
      const fromTray = inside(tray, x, y);
      let type = 'pan';
      if (piece) type = 'wait';
      else if (fromTray) type = 'tray';
      gesture = {
        type, piece, x, y, lastX: x, lastY: y, finger, fromTray, at: performance.now(), scroll,
      };
    });
    canvas.addEventListener('pointermove', (event) => {
      if (!board) return;
      const [x, y] = position(event);
      if (!pointers.has(event.pointerId)) {
        if (event.pointerType === 'mouse') canvas.style.cursor = pick(x, y, false) ? 'grab' : 'default';
        return;
      }
      pointers.set(event.pointerId, [x, y]);
      if (!gesture) return;
      if (gesture.type === 'pinch') {
        if (pointers.size < 2) return;
        const now = spread();
        camera.x -= (now.x - gesture.x) / scale();
        camera.y -= (now.y - gesture.y) / scale();
        zoomBy(now.distance / gesture.distance, now.x, now.y);
        Object.assign(gesture, now);
        return;
      }
      const dx = x - gesture.x;
      const dy = y - gesture.y;
      if (gesture.type === 'wait') {
        const slow = performance.now() - gesture.at > 200;
        if (Math.hypot(dx, dy) > (slow ? 0.9 : gesture.finger ? 7 : 4)) {
          const along = tray.vertical
            ? Math.abs(dy) > Math.abs(dx) * 1.2
            : Math.abs(dx) > Math.abs(dy) * 1.2;
          if (gesture.fromTray && gesture.finger && along && maxScroll() > 1) gesture.type = 'tray';
          else grab(gesture.piece, x, y);
        }
      }
      if (gesture.type === 'tray') {
        scroll = gesture.scroll - (tray.vertical ? dy : dx);
        clampView();
        refresh();
      } else if (gesture.type === 'pan' && full) {
        camera.x -= (x - gesture.lastX) / scale();
        camera.y -= (y - gesture.lastY) / scale();
        clampView();
        refresh();
      } else if (gesture.type === 'hold' && held) {
        const [u, v] = toBoardUnits(x, y);
        held.members.forEach(([piece, offsetX, offsetY]) => {
          piece.x = u + offsetX;
          piece.y = v + offsetY;
        });
        refresh();
      }
      gesture.lastX = x;
      gesture.lastY = y;
    });
    const release = (event) => {
      if (!pointers.has(event.pointerId)) return;
      pointers.delete(event.pointerId);
      if (!gesture) return;
      const up = event.type === 'pointerup';
      if (gesture.type === 'wait' && up && performance.now() - gesture.at < 450) turnPiece(gesture.piece);
      else if (gesture.type === 'hold') drop(...(up ? position(event) : [-1, -1]));
      if (gesture.type !== 'pinch' || !pointers.size) gesture = null;
      resumeDemo();
      refresh();
    };
    canvas.addEventListener('pointerup', release);
    canvas.addEventListener('pointercancel', release);
    canvas.addEventListener('wheel', (event) => {
      if (!board) return;
      const [x, y] = position(event);
      if (inside(tray, x, y) && maxScroll() > 1) {
        event.preventDefault();
        scroll += event.deltaY + event.deltaX;
        clampView();
        refresh();
      } else if (full) {
        event.preventDefault();
        zoomBy(Math.exp(-event.deltaY * 0.0015), x, y);
      }
    }, { passive: false });

    /* ---------- full screen and help ---------- */
    const screenButton = find('ecran');
    const helpButton = find('info');
    const replay = find('revoir');
    const setFull = (value) => {
      full = value;
      game.classList.toggle('puzzle__jeu--plein', value);
      document.documentElement.classList.toggle('puzzle-plein', value);
      screenButton.setAttribute('aria-label', value ? text.leaveFull : text.enterFull);
      camera = { zoom: 1, x: 0, y: 0 };
      fit();
    };
    const setHelp = (value) => {
      replay.hidden = !table.tray.length;
      help.hidden = !value;
      helpButton.setAttribute('aria-expanded', String(value));
      refresh();
    };
    screenButton.addEventListener('click', async () => {
      if (full) {
        setFull(false);
        if (document.fullscreenElement) document.exitFullscreen().catch(() => {});
        return;
      }
      setFull(true);
      try {
        // Without this API (iPhone), the game still covers the page.
        if (game.requestFullscreen) await game.requestFullscreen({ navigationUI: 'hide' });
      } catch (error) {
        // Refused by the browser: same fallback.
      }
    });
    document.addEventListener('fullscreenchange', () => !document.fullscreenElement && full && setFull(false));
    document.addEventListener('keydown', (event) => {
      if (event.key !== 'Escape') return;
      if (!help.hidden) setHelp(false);
      else if (full && !document.fullscreenElement) setFull(false);
    });
    find('plus').addEventListener('click', () => zoomBy(1.4));
    find('moins').addEventListener('click', () => zoomBy(1 / 1.4));
    helpButton.addEventListener('click', () => setHelp(help.hidden));
    replay.addEventListener('click', () => {
      setHelp(false);
      learned = false;
      demoAfter = 0;
      demo = null;
      refresh();
    });
    document.addEventListener('pointerdown', (event) => {
      if (!help.hidden && !help.contains(event.target) && !helpButton.contains(event.target)) setHelp(false);
    });
    root.querySelectorAll('[data-puzzle-tactile]').forEach((element) => {
      element.hidden = (element.dataset.puzzleTactile === '1') !== touchScreen;
    });

    /* ---------- simulator, for whoever runs the hunt ---------- */
    const setUpSimulator = () => {
      const simKey = `${storeKey}-simulateur`;
      const lit = new Set(readStore(simKey) || []);
      const boxes = [...root.querySelectorAll('[data-puzzle-source]')];
      const readOwned = () => new Set(boxes.filter((box) => box.checked)
        .flatMap((box) => data.sources[Number(box.dataset.puzzleSource)].pieces));
      boxes.forEach((box) => {
        box.checked = lit.has(box.value);
        box.addEventListener('change', give);
      });
      function give() {
        owned = readOwned();
        writeStore(simKey, boxes.filter((box) => box.checked).map((box) => box.value));
        const fresh = new Map(table.pieces.filter((piece) => piece.fresh).map((piece) => [piece.id, piece.turns]));
        table.restore(table.serialize(), owned);
        fresh.forEach((turns, id) => {
          byId.get(id).turns = turns;
        });
        scroll = 0;
        glowUntil = performance.now() + FRESH_GLOW_MS;
        loadImages();
        clampView();
        changed();
      }
      const all = (value) => {
        boxes.forEach((box) => {
          box.checked = value;
        });
        give();
      };
      find('tout').addEventListener('click', () => all(true));
      find('vider').addEventListener('click', () => all(false));
      find('melanger').addEventListener('click', () => {
        [...table.stack].forEach((id) => {
          const piece = byId.get(id);
          piece.turns = Math.floor(Math.random() * 4);
          table.toTray(piece, Math.floor(Math.random() * (table.tray.length + 1)));
        });
        scroll = 0;
        clampView();
        changed();
      });
      find('assembler').addEventListener('click', () => {
        const mine = table.pieces.filter((piece) => piece.place);
        mine.forEach((piece) => {
          if (piece.place === 'tray') table.toBoard(piece, BOARD_W / 2, BOARD_H + 20);
          piece.turns = 0;
        });
        flyHome(mine);
        table.regroup();
        if (mine.length === TOTAL) finale = performance.now() + 500;
        clampView();
        changed();
      });
      const map = find('carte');
      find('qui').addEventListener('click', (event) => {
        map.hidden = !map.hidden;
        event.currentTarget.setAttribute('aria-pressed', String(!map.hidden));
      });
      owned = readOwned();
    };

    if (simulator) setUpSimulator();
    const puzzle = choosePuzzle(readStore(storeKey), { state: data.state, token: data.token });
    open(puzzle);
    // Rounding must not look like a change made by the player.
    if (!puzzle.conflict && JSON.stringify(puzzle.state) === puzzle.synced) {
      synced = JSON.stringify(table.serialize());
    }
    if (puzzle.conflict) showConflict({ token: data.token, state: data.state });
    showSave();
    fit();
    new IntersectionObserver(([entry]) => {
      onScreen = entry.isIntersecting;
      refresh();
    }, { threshold: 0.35 }).observe(game);
    const approach = new IntersectionObserver(([entry]) => {
      if (!entry.isIntersecting) return;
      approach.disconnect();
      near = true;
      glowUntil = performance.now() + FRESH_GLOW_MS;
      loadImages();
    }, { rootMargin: '400px' });
    approach.observe(game);
    new ResizeObserver(() => {
      if (game.clientWidth !== width || (full && game.clientHeight !== height)) fit();
    }).observe(game);
  };

  if (typeof module !== 'undefined' && module.exports) {
    module.exports = { choosePuzzle, createTable };
  } else {
    document.querySelectorAll('[data-puzzle]').forEach(start);
  }
})();
