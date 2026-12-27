/**
 * Hunt puzzle, under the summary wheel. The whole table is a shield: pieces arrive in its tip, then
 * anywhere there is room once the tip is full. Players drag the pieces they won, turn them by a
 * quarter and neighbors snap together. Every move is kept in the browser; the account only receives
 * the puzzle when the player asks for it, and once when the page is left with unsaved changes.
 *
 * Until the first piece is won, two iron leaves close a smaller shield. Each won piece lights a rivet.
 */
(function () {
  'use strict';

  const TOTAL = 80;
  const COLS = 10;
  const ROWS = 8;
  // One cell is 100 units wide. The assembled puzzle fills x 0 to 1000 and y 0 to 800.
  const BOARD_W = COLS * 100;
  const BOARD_H = ROWS * 100;
  // Inside of the shield: straight sides, then two slightly rounded ones down to the tip.
  const MIDDLE = 500;
  const HALF = 546;
  const TOP = -34;
  const BAR = 830;
  const SHOULDER = 773;
  const TIP = 1340;
  const BEND = [368, 1148];
  // Places waiting in the tip for new pieces: [height, how many].
  const SLOTS = [[912, 6], [1046, 5], [1178, 2]].flatMap(([y, count]) => Array.from(
    { length: count }, (_, i) => [MIDDLE + (i - (count - 1) / 2) * 140, y],
  ));
  // Two neighbors closer than this snap together (8 % of a cell).
  const SNAP = 8;
  const NO_SAVE = '0:0';
  const FRESH_GLOW_MS = 9000;
  const OPENING_MS = 1700;
  const RIVETS_MS = 1200;

  /**
   * One rivet per piece, evenly spaced in the middle of the frame. They come in pairs, from the tip to
   * the top, so that the light climbs both sides together.
   */
  const placeRivets = (rim) => {
    const out = rim / 2;
    const side = Array.from({ length: 41 }, (_, i) => {
      const k = 1 - i / 40;
      const [a, b, c] = [(1 - k) ** 2, 2 * k * (1 - k), k * k];
      return [
        a * (HALF + out) + b * (BEND[0] + out * 0.95),
        a * (SHOULDER + out * 0.4) + b * (BEND[1] + out * 0.95) + c * (TIP + out * 1.4),
      ];
    });
    side.push([HALF + out, TOP - out], [0, TOP - out]);
    const parts = side.slice(1).map(([x, y], i) => Math.hypot(x - side[i][0], y - side[i][1]));
    const gap = parts.reduce((sum, part) => sum + part, 0) / (TOTAL / 2);
    const rivets = [];
    let left = gap / 2;
    parts.forEach((part, i) => {
      for (; left < part; left += gap) {
        const k = left / part;
        const x = side[i][0] + (side[i + 1][0] - side[i][0]) * k;
        const y = side[i][1] + (side[i + 1][1] - side[i][1]) * k;
        rivets.push([MIDDLE - x, y], [MIDDLE + x, y]);
      }
      left -= part;
    });
    return rivets;
  };

  /** Quarter turns around the origin. */
  const rotate = (x, y, turns) => {
    let point = [x, y];
    for (let k = 0; k < turns; k += 1) point = [-point[1], point[0]];
    return point;
  };

  /** Half width of the shield at a given height. */
  const halfWidth = (y) => {
    if (y <= SHOULDER) return HALF;
    if (y >= TIP) return 0;
    let low = 0;
    let high = 1;
    for (let i = 0; i < 20; i += 1) {
      const k = (low + high) / 2;
      if ((1 - k) ** 2 * SHOULDER + 2 * k * (1 - k) * BEND[1] + k * k * TIP < y) low = k;
      else high = k;
    }
    return (1 - low) ** 2 * HALF + 2 * low * (1 - low) * BEND[0];
  };

  /** The same piece always arrives at the same place: reloading the page moves nothing. */
  const noise = (id, salt) => {
    const value = Math.sin((id + 1) * 127.1 + salt * 311.7) * 43758.5453;
    return value - Math.floor(value);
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
      ...piece, placed: false, x: 0, y: 0, turns: 0, group: piece.id, fresh: false,
    }));
    const byId = new Map(pieces.map((piece) => [piece.id, piece]));
    const table = { pieces, byId, stack: [], settled: false };
    let nextGroup = 1000;

    // Two pieces fit when facing sides carry the same code; nothing tells where they belong.
    const SIDES = [[0, -100], [100, 0], [0, 100], [-100, 0]];
    const links = new Map(pieces.map((piece) => [piece, new Map()]));
    pieces.forEach((piece) => piece.edges.forEach((code, side) => {
      const match = code && pieces.find((other) => other !== piece && other.edges[(side + 2) % 4] === code);
      if (match) links.get(piece).set(match, SIDES[side]);
    }));
    const neighbors = (piece) => [...links.get(piece).keys()].filter((other) => other.placed);

    /** Where b must be, relative to a, once both are assembled. */
    const offset = (a, b) => rotate(...links.get(a).get(b), a.turns);
    table.offset = offset;

    table.groupOf = (group) => pieces.filter((piece) => piece.placed && piece.group === group);

    /** From the back to the front: assembled groups, then loose pieces, which never hide below. */
    table.layers = () => {
      const sizes = new Map();
      table.stack.forEach((id) => {
        const { group } = byId.get(id);
        sizes.set(group, (sizes.get(group) || 0) + 1);
      });
      const loose = (id) => sizes.get(byId.get(id).group) === 1;
      return [
        ...table.stack.filter((id) => !loose(id)),
        ...table.stack.filter(loose),
      ].map((id) => byId.get(id));
    };
    table.loose = () => {
      const groups = table.pieces.filter((piece) => piece.placed).map((piece) => piece.group);
      return table.pieces.filter((piece) => piece.placed
        && groups.indexOf(piece.group) === groups.lastIndexOf(piece.group));
    };

    /** Keep a group inside the shield; one larger than the shield may overflow. */
    table.keepInside = (group) => {
      const move = (dx, dy) => group.forEach((piece) => {
        piece.x += dx;
        piece.y += dy;
      });
      const shift = (values, low, high) => {
        const min = Math.min(...values);
        const max = Math.max(...values);
        if (max - min > high - low) return 0;
        return min < low ? low - min : Math.min(0, high - max);
      };
      move(shift(group.map((piece) => piece.x), 10, 990), shift(group.map((piece) => piece.y), 22, 1235));
      for (let i = 0; i < 150; i += 1) {
        const over = (side) => Math.max(...group.map(
          (piece) => side * (piece.x - MIDDLE) - halfWidth(piece.y + 40) + 56,
        ));
        const right = over(1);
        const left = over(-1);
        if (right <= 0.5 && left <= 0.5) return;
        // Too low: the sides close in, so go up; otherwise slide away from the edge.
        if (i > 20 || (right > 0 && left > 0)) move(0, -10);
        else move(right > 0 ? -right : left, 0);
      }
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
      const group = table.groupOf(piece.group);
      const { x, y } = piece;
      group.forEach((member) => {
        [member.x, member.y] = [x - (member.y - y), y + (member.x - x)];
        member.turns = (member.turns + 1) % 4;
      });
      piece.fresh = false;
      return group;
    };

    /** Hand out pieces: the tip of the shield first, then the free parts of the table. */
    table.deal = (list, salt = 0) => {
      list.forEach((piece) => {
        piece.placed = false;
      });
      table.stack = table.stack.filter((id) => byId.get(id).placed);
      const alone = new Set(table.loose());
      const distance = (piece, x, y) => Math.hypot(piece.x - x, piece.y - y);
      [...list].sort((a, b) => noise(a.id, salt) - noise(b.id, salt)).forEach((piece) => {
        const others = pieces.filter((other) => other.placed);
        let spot = SLOTS.find(([x, y]) => others.every((other) => distance(other, x, y) > 100));
        let best = -Infinity;
        for (let i = 1; !spot || best > -Infinity; i += 1) {
          if (i > 60) break;
          const x = 60 + 880 * noise(piece.id, salt + i);
          const y = 60 + 680 * noise(piece.id, salt + i + 0.5);
          // As far as possible from everything, and off the assembled groups.
          const room = Math.min(...others.map((other) => {
            const gap = distance(other, x, y);
            return !alone.has(other) && gap < 110 ? gap - 1000 : gap;
          }));
          if (room > best) {
            best = room;
            spot = [x, y];
          }
        }
        nextGroup += 1;
        Object.assign(piece, {
          placed: true, group: nextGroup, x: Math.round(spot[0]), y: Math.round(spot[1]),
          turns: Math.floor(noise(piece.id, salt + 0.25) * 4),
        });
        alone.add(piece);
        table.stack.push(piece.id);
      });
    };

    table.raise = (ids) => {
      table.stack = [...table.stack.filter((id) => !ids.has(id)), ...table.stack.filter((id) => ids.has(id))];
    };

    /** Find which pieces are assembled again, and put them exactly side by side. */
    table.regroup = () => {
      const seen = new Set();
      pieces.forEach((root) => {
        if (!root.placed || seen.has(root)) return;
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

    /** Until the player moves something, new pieces are left out: arriving is not a change to save. */
    table.serialize = () => table.stack.map((id) => byId.get(id))
      .filter((piece) => table.settled || !piece.fresh)
      .map((piece) => [piece.id, 1, Math.round(piece.x), Math.round(piece.y), piece.turns]);

    /** Lay out a saved state, then hand out the owned pieces it does not know. */
    table.restore = (state, owned) => {
      table.stack = [];
      table.settled = false;
      pieces.forEach((piece) => Object.assign(piece, { placed: false, fresh: false }));
      state.forEach(([id, placed, x, y, turns]) => {
        const piece = byId.get(id);
        if (!piece || !placed || !owned.has(id) || piece.placed) return;
        Object.assign(piece, { placed: true, x, y, turns });
        table.stack.push(id);
      });
      table.regroup();
      const fresh = pieces.filter((piece) => owned.has(piece.id) && !piece.placed);
      table.deal(fresh);
      fresh.forEach((piece) => {
        piece.fresh = true;
      });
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
    let emblem = null;
    let emblemAsked = false;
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
    /** A picture lost by the network is asked again: without it, its piece would stay invisible. */
    const fetchImage = (url, ready, attempt = 1) => {
      const image = new Image();
      let over = false;
      const retry = () => {
        if (over) return;
        over = true;
        if (attempt < 6) window.setTimeout(() => fetchImage(url, ready, attempt + 1), 1000 * attempt);
      };
      const patience = window.setTimeout(retry, 12000 * attempt);
      image.onload = () => {
        window.clearTimeout(patience);
        if (over) return;
        over = true;
        ready(image);
      };
      image.onerror = () => {
        window.clearTimeout(patience);
        retry();
      };
      image.src = url;
    };
    const loadImages = () => {
      if (!near) return;
      table.pieces.forEach((piece) => {
        if (!piece.placed || piece.asked) return;
        piece.asked = true;
        fetchImage(piece.url, (image) => {
          piece.image = image;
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
        });
      });
      if (data.emblem && !emblemAsked) {
        emblemAsked = true;
        fetchImage(data.emblem, (image) => {
          emblem = image;
          refresh();
        });
      }
    };

    /* ---------- layout ---------- */
    let width = 0;
    let height = 0;
    let density = 1;
    let view = null;
    let full = false;
    let table2d = null;
    let camera = { zoom: 1, x: 0, y: 0 };

    // The bronze frame is thinner on a phone, to leave more room to the pieces.
    let rim = 52;
    const outerW = () => 2 * (HALF + rim + 6);
    const outerH = () => TIP - TOP + 2.4 * rim + 12;
    const centerY = () => (TOP + TIP + 0.4 * rim) / 2;
    const scale = () => Math.min(view.w / outerW(), view.h / outerH()) * camera.zoom;
    const origin = () => {
      const s = scale();
      return [view.w / 2 - (MIDDLE + camera.x) * s, view.h / 2 - (centerY() + camera.y) * s];
    };
    const toBoardUnits = (x, y) => {
      const s = scale();
      const [ox, oy] = origin();
      return [(x - ox) / s, (y - oy) / s];
    };
    const clampView = () => {
      const s = scale();
      const limitX = Math.max(0, outerW() / 2 - view.w / 2 / s);
      const limitY = Math.max(0, outerH() / 2 - view.h / 2 / s);
      camera.x = Math.max(-limitX, Math.min(limitX, camera.x));
      camera.y = Math.max(-limitY, Math.min(limitY, camera.y));
    };

    /** Outline of the shield, pushed outward by some units. */
    const outline = (out) => {
      const path = new Path2D();
      const [bendX, bendY] = [BEND[0] + out * 0.95, BEND[1] + out * 0.95];
      const edge = HALF + out;
      path.moveTo(MIDDLE - edge, TOP - out);
      path.lineTo(MIDDLE + edge, TOP - out);
      path.lineTo(MIDDLE + edge, SHOULDER + out * 0.4);
      path.quadraticCurveTo(MIDDLE + bendX, bendY, MIDDLE, TIP + out * 1.4);
      path.quadraticCurveTo(MIDDLE - bendX, bendY, MIDDLE - edge, SHOULDER + out * 0.4);
      path.closePath();
      return path;
    };

    /** The empty table: night field, wooden tip, and the same bronze as the summary wheel around them. */
    const forgeTable = (sharpness) => {
      const layer = document.createElement('canvas');
      layer.width = Math.round(outerW() * sharpness);
      layer.height = Math.round(outerH() * sharpness);
      const q = layer.getContext('2d');
      q.scale(sharpness, sharpness);
      q.translate(outerW() / 2 - MIDDLE, outerH() / 2 - centerY());
      let seed = 7;
      const random = () => {
        seed = (seed * 16807) % 2147483647;
        return seed / 2147483647;
      };
      const anywhere = () => [-110 + random() * 1220, -100 + random() * 1520];
      const metal = (path, size, layers) => layers.forEach(([part, color]) => {
        q.lineWidth = size * part;
        q.strokeStyle = color;
        q.stroke(path);
      });

      q.save();
      q.fillStyle = '#33210f';
      q.fill(outline(rim));
      q.clip(outline(rim));
      for (let i = 0; i < 110; i += 1) {
        const [x, y] = anywhere();
        const r = 40 + random() * 90;
        const stain = q.createRadialGradient(x, y, 0, x, y, r);
        stain.addColorStop(0, i % 2 ? '#7a4a1c55' : '#1a0f0866');
        stain.addColorStop(1, '#33210f00');
        q.fillStyle = stain;
        q.fillRect(x - r, y - r, 2 * r, 2 * r);
      }
      q.lineWidth = 0.6;
      for (let i = 0; i < 1100; i += 1) {
        const [x, y] = anywhere();
        q.strokeStyle = i % 3 ? '#d79a4a26' : '#00000033';
        q.beginPath();
        q.moveTo(x, y);
        q.lineTo(x + 4 + random() * 16, y + (random() - 0.5) * 3);
        q.stroke();
      }
      q.restore();

      q.save();
      q.clip(outline(0));
      const night = q.createRadialGradient(MIDDLE, 400, 60, MIDDLE, 400, 720);
      night.addColorStop(0, '#262f4c');
      night.addColorStop(1, '#131a29');
      q.fillStyle = night;
      q.fillRect(MIDDLE - HALF, TOP, 2 * HALF, BAR - TOP);
      const wood = q.createLinearGradient(0, BAR, 0, TIP);
      wood.addColorStop(0, '#1a100a');
      wood.addColorStop(0.12, '#35231a');
      wood.addColorStop(1, '#241710');
      q.fillStyle = wood;
      q.fillRect(MIDDLE - HALF, BAR, 2 * HALF, TIP - BAR);
      for (let i = 0; i < 70; i += 1) {
        q.strokeStyle = i % 3 ? '#0000001f' : '#c98f4a12';
        q.lineWidth = 0.6 + (i % 4) * 0.8;
        const v = BAR + (TIP - BAR) * ((i * 0.618) % 1);
        q.beginPath();
        q.moveTo(-50, v);
        q.bezierCurveTo(280, v + 6 * Math.sin(i), 610, v - 7 * Math.cos(i), 1050, v + 3);
        q.stroke();
      }
      const bar = new Path2D();
      bar.moveTo(-60, BAR);
      bar.lineTo(1060, BAR);
      metal(bar, 9, [[1, '#6b421a'], [0.72, '#a06c2e'], [0.42, '#c8924a'], [0.14, '#efc988']]);
      // The frame casts a shadow on the table.
      q.shadowColor = '#000d';
      q.shadowBlur = 22 * sharpness;
      q.lineWidth = 8;
      q.strokeStyle = '#7d5420';
      q.stroke(outline(3));
      q.restore();

      metal(outline(rim - 5), 11, [[1, '#6b421a'], [0.72, '#a06c2e'], [0.42, '#c8924a'], [0.14, '#efc988']]);
      metal(outline(3), 7, [[1, '#7d5420'], [0.7, '#c8983e'], [0.3, '#f4d583']]);
      return layer;
    };

    /* ---------- the two iron leaves, and the rivets ---------- */
    let iron = null;
    let ironAsked = false;
    let hammered = null;
    let doors = null;
    let rivets = [];
    let rivetOff = null;
    let rivetOn = null;
    const forgeRivet = (colors, halo) => paint(96, (q) => {
      const disc = (x, y, r, fill) => {
        q.fillStyle = fill;
        q.beginPath();
        q.arc(x, y, r, 0, 7);
        q.fill();
      };
      if (halo) {
        const light = q.createRadialGradient(48, 48, 0, 48, 48, 48);
        light.addColorStop(0, '#ffc95c88');
        light.addColorStop(0.4, '#ffab3338');
        light.addColorStop(1, '#ffab3300');
        disc(48, 48, 48, light);
      }
      disc(49.5, 51.5, 21, '#000a');
      const shine = q.createRadialGradient(41, 40, 0.5, 48, 48, 19.5);
      colors.forEach((color, i) => shine.addColorStop([0, 0.45, 1][i], color));
      disc(48, 48, 18.5, shine);
    });

    /** Iron of the closed cells of the wheel: scattered patches of it, so that no pattern repeats. */
    const hammer = () => {
      const layer = document.createElement('canvas');
      [layer.width, layer.height] = [600, 740];
      const q = layer.getContext('2d');
      q.fillStyle = '#5f6467';
      q.fillRect(0, 0, 600, 740);
      if (!iron) return layer;
      const patch = paint(200, (p) => {
        p.drawImage(iron, 112, 135, 200, 140, 0, 0, 200, 200);
        p.globalCompositeOperation = 'destination-in';
        const soft = p.createRadialGradient(100, 100, 35, 100, 100, 100);
        soft.addColorStop(0, '#000');
        soft.addColorStop(1, '#0000');
        p.fillStyle = soft;
        p.fillRect(0, 0, 200, 200);
      });
      for (let i = 0; i < 380; i += 1) {
        q.save();
        q.translate(noise(i, 3) * 600, noise(i, 5) * 740);
        q.rotate((noise(i, 7) - 0.5) * 0.7);
        q.scale(noise(i, 9) < 0.5 ? 0.9 : -0.9, 0.63);
        q.drawImage(patch, -100, -100);
        q.restore();
      }
      return layer;
    };
    const forgeDoors = (sharpness) => {
      hammered = hammered || hammer();
      const layer = document.createElement('canvas');
      layer.width = Math.round(outerW() * sharpness);
      layer.height = Math.round(outerH() * sharpness);
      const q = layer.getContext('2d');
      q.scale(sharpness, sharpness);
      q.translate(outerW() / 2 - MIDDLE, outerH() / 2 - centerY());
      const spread = [hammered, MIDDLE - HALF, TOP, 2 * HALF, TIP - TOP];
      q.save();
      q.clip(outline(0));
      q.drawImage(...spread);
      const shade = q.createLinearGradient(0, TOP, 900, TIP);
      shade.addColorStop(0, '#ffffff1c');
      shade.addColorStop(0.5, '#00000010');
      shade.addColorStop(1, '#00000070');
      q.fillStyle = shade;
      q.fillRect(MIDDLE - HALF, TOP, 2 * HALF, TIP - TOP);
      const band = 52;
      const edges = new Path2D(outline(0));
      edges.moveTo(MIDDLE, TOP);
      edges.lineTo(MIDDLE, TIP);
      [[8, '#0b0d1099'], [3, '#93979a'], [0, '#454749']].forEach(([more, color]) => {
        q.lineWidth = 2 * band + more;
        q.strokeStyle = color;
        q.stroke(edges);
      });
      // The leaves meet here.
      q.lineWidth = 15;
      q.strokeStyle = '#aab0b855';
      const seam = new Path2D();
      seam.moveTo(MIDDLE, TOP);
      seam.lineTo(MIDDLE, TIP);
      q.stroke(seam);
      q.lineWidth = 9;
      q.strokeStyle = '#050608';
      q.stroke(seam);
      if (iron) {
        const nails = Array.from({ length: 9 }, (_, i) => [band / 2 + 5, TOP + 33 + i * 139]);
        for (let i = 0; i < 6; i += 1) nails.push([HALF - band / 2 - 2, TOP + 100 + i * 127]);
        [160, 288, 416].forEach((x) => nails.push([x, TOP + 28]));
        [0.13, 0.34, 0.54, 0.73].forEach((k) => {
          const y = SHOULDER + 30 + (TIP - SHOULDER - 90) * k;
          nails.push([halfWidth(y) - band * 0.62, y]);
        });
        nails.forEach(([x, y]) => [-1, 1].forEach((sign) => {
          q.drawImage(iron, 194, 68, 31, 31, MIDDLE + sign * x - 19, y - 19, 38, 38);
        }));
      }
      // The frame casts its shadow on the leaves too.
      q.shadowColor = '#000d';
      q.shadowBlur = 22 * sharpness;
      q.lineWidth = 8;
      q.strokeStyle = '#7d5420';
      q.stroke(outline(3));
      q.restore();
      return layer;
    };
    const drawDoors = (gap, s, ox, oy) => {
      ctx.save();
      ctx.translate(ox, oy);
      ctx.scale(s, s);
      ctx.clip(outline(-1));
      const [w, h] = [outerW() / 2, outerH()];
      const half = doors.width / 2;
      [-1, 1].forEach((sign) => ctx.drawImage(
        doors, sign < 0 ? 0 : half, 0, half, doors.height,
        MIDDLE + (sign < 0 ? -w : 0) + sign * gap * (HALF + 20), centerY() - h / 2, w, h,
      ));
      ctx.restore();
    };
    const drawRivets = (count, s, ox, oy) => {
      rivetOff = rivetOff || forgeRivet(['#6e6257', '#3a322b', '#17120e']);
      rivetOn = rivetOn || forgeRivet(['#fff2cc', '#f0bd52', '#a5661a'], true);
      const size = 5.2 * Math.max(9, rim * 0.22) * s;
      rivets.forEach(([x, y], i) => {
        const place = [ox + x * s - size / 2, oy + y * s - size / 2, size, size];
        const light = Math.max(0, Math.min(1, count - i));
        if (light < 1) ctx.drawImage(rivetOff, ...place);
        if (!light) return;
        ctx.globalAlpha = light;
        ctx.drawImage(rivetOn, ...place);
        ctx.globalAlpha = 1;
      });
    };

    /** On the page, the whole shield fits in the window: a piece goes from the tip to the top in one move. */
    const pageHeight = () => {
      const tallest = Math.max(560, window.innerHeight - 90);
      return Math.round(Math.min(tallest, (game.clientWidth * outerH()) / outerW()));
    };
    const fit = () => {
      density = Math.min(window.devicePixelRatio || 1, 2);
      width = game.clientWidth;
      if (!width) return;
      // Sealed, the frame already has the thickness of the open shield.
      rim = (sealed ? game.parentElement.clientWidth : width) < 520 ? 30 : 52;
      if (full) {
        height = game.clientHeight || window.innerHeight;
        // The buttons stand at the bottom of an upright screen, in a corner of a wide one.
        view = { w: width, h: width > height ? height : height - 64 };
      } else {
        height = pageHeight();
        view = { w: width, h: height };
        camera = { zoom: 1, x: 0, y: 0 };
      }
      game.classList.toggle('puzzle__jeu--large', width > height);
      canvas.width = Math.round(width * density);
      canvas.height = Math.round(height * density);
      canvas.style.height = `${height}px`;
      // The buttons line up with the right edge of the shield.
      const margin = Math.max(0, (width - outerW() * (scale() / camera.zoom)) / 2);
      game.style.setProperty('--puzzle-marge', `${Math.round(margin)}px`);
      clampView();
      const sharpness = Math.min(2, (scale() / camera.zoom) * density * 1.25);
      table2d = forgeTable(sharpness);
      doors = sealed || reveal ? forgeDoors(sharpness) : null;
      rivets = placeRivets(rim);
      refresh();
    };

    const zoomBy = (factor, x = view.w / 2, y = view.h / 2) => {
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
    // What the shield shows: number of lit rivets, closed leaves, and the change under way.
    let lit = 0;
    let sealed = false;
    let reveal = null;

    function refresh() {
      if (!frameRequest && table2d) frameRequest = window.requestAnimationFrame(draw);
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
        const [a, b] = table.offset(piece, other).map((value) => value / 2);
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
          piece.image, 300, 0, 200, 200, piece.x - 100, piece.y - 100, 200, 200,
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
        if (!piece.placed || !piece.ready) return;
        ctx.save();
        ctx.translate(ox + piece.x * s, oy + piece.y * s);
        drawMarks(piece, 100 * s, 0);
        ctx.restore();
      });
    };

    /** The reward: the emblem shows in the tip, emptied of its pieces. */
    const drawEmblem = (now, s, ox, oy) => {
      if (!emblem || !table.isComplete(table.groupOf(table.pieces[0].group))) return;
      const k = finale ? smooth(((now - finale) / 3200 - 0.45) / 0.45) : 1;
      const w = 590 * s;
      const h = (w * emblem.naturalHeight) / emblem.naturalWidth;
      const x = ox + MIDDLE * s;
      const y = oy + 1015 * s;
      ctx.save();
      ctx.globalAlpha = k;
      const halo = ctx.createRadialGradient(x, y, 0, x, y, w * 0.62);
      halo.addColorStop(0, '#e8b45a99');
      halo.addColorStop(1, '#e8b45a00');
      ctx.fillStyle = halo;
      ctx.save();
      ctx.translate(ox, oy);
      ctx.scale(s, s);
      ctx.clip(outline(0));
      ctx.beginPath();
      ctx.rect(-60, BAR + 5, 1120, 600);
      ctx.clip();
      ctx.scale(1 / s, 1 / s);
      ctx.translate(-ox, -oy);
      ctx.fillRect(x - w, y - w, 2 * w, 2 * w);
      ctx.restore();
      ctx.drawImage(emblem, x - w / 2, y - h / 2, w, h);
      ctx.restore();
    };

    /** Zoomed in, a piece held near the edge brings the rest of the table into view. */
    const slide = () => {
      if (!held || !gesture || camera.zoom <= 1) return false;
      const push = (at, size) => Math.max(0, at - size + 48) - Math.max(0, 48 - at);
      const { x, y } = camera;
      camera.x += (push(gesture.lastX, view.w) * 0.2) / scale();
      camera.y += (push(gesture.lastY, view.h) * 0.2) / scale();
      clampView();
      moveHeld(gesture.lastX, gesture.lastY);
      return Math.abs(camera.x - x) + Math.abs(camera.y - y) > 0.01;
    };

    function draw(now) {
      frameRequest = 0;
      let again = slide();
      const s = scale();
      const [ox, oy] = origin();
      ctx.setTransform(density, 0, 0, density, 0, 0);
      ctx.clearRect(0, 0, width, height);
      ctx.drawImage(
        table2d,
        ox + (MIDDLE - outerW() / 2) * s, oy + (centerY() - outerH() / 2) * s, outerW() * s, outerH() * s,
      );
      drawEmblem(now, s, ox, oy);
      let count = lit;
      let gap = sealed ? 0 : 1;
      if (reveal) {
        const time = now - reveal.at;
        const wait = reveal.opening ? OPENING_MS * 0.7 : 0;
        if (reveal.opening) gap = smooth((time - 250) / (OPENING_MS - 250));
        count = reveal.from + (lit - reveal.from) * smooth((time - wait) / RIVETS_MS);
        if (time >= wait + RIVETS_MS) {
          reveal = null;
          doors = null;
        }
        again = true;
      }
      drawRivets(count, s, ox, oy);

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
        const beating = piece.fresh && !calm && now < glowUntil;
        if (beating) again = true;
        const glowing = piece.fresh && (beating || calm);
        drawPiece(piece, ox + x * s, oy + y * s, 100 * s, angle, lifted, glowing, now);
      };

      const shown = demonstrate(now, s, ox, oy);
      if (shown && !calm) again = true;
      const layers = table.layers();
      const inHand = (piece) => Boolean(held && held.ids.has(piece.id));
      layers.forEach((piece) => inHand(piece) || (shown && shown.piece === piece) || drawOnBoard(piece));
      if (sparks) {
        again = true;
        drawSparks(now, s, ox, oy);
      }
      if (finale) {
        again = true;
        drawFinale(now, s, ox, oy);
      }
      if (held) layers.forEach((piece) => inHand(piece) && drawOnBoard(piece));
      if (shown) {
        const angle = (shown.piece.turns * Math.PI) / 2 + shown.angle;
        drawPiece(shown.piece, shown.x, shown.y, 100 * s, angle, shown.lifted, false, now);
      }
      if (doors && gap < 1) drawDoors(gap, s, ox, oy);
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

    function demonstrate(now, s, ox, oy) {
      const idle = !gesture && !held && !turning && help.hidden && !conflict && !sealed && !reveal;
      const loose = learned || !onScreen || !idle || now < demoAfter ? [] : table.loose();
      if (!loose.length) {
        hand.style.opacity = 0;
        advice.hidden = true;
        demo = null;
        return null;
      }
      if (!demo || !loose.includes(demo.piece)) {
        const fromTip = (piece) => Math.hypot(piece.x - MIDDLE, piece.y - 1000);
        demo = { piece: loose.reduce((a, b) => (fromTip(b) < fromTip(a) ? b : a)), at: now };
      }
      const { piece } = demo;
      const [x0, y0] = [ox + piece.x * s, oy + piece.y * s];
      const k = calm ? 1 : ((now - demo.at) % 5600) / 1000;
      const targetX = ox + 560 * s;
      const targetY = oy + 480 * s;
      const moved = smooth((k - 2.3) / 1.1) * (1 - smooth((k - 4.5) / 0.6));
      const x = x0 + (targetX - x0) * moved;
      const y = y0 + (targetY - y0) * moved;
      const pressing = (k > 0.85 && k < 1.1) || (k > 2.1 && k < 3.9);
      const arriving = (1 - smooth(k / 0.8)) * 50;
      hand.style.opacity = calm ? 1 : smooth(k / 0.4) * (1 - smooth((k - 4.1) / 0.3));
      hand.style.transform = `translate(${x - 19 + arriving}px, ${y - 4 + arriving}px) scale(${pressing ? 0.88 : 1})`;
      advice.hidden = false;
      advice.style.left = `${view.w / 2}px`;
      advice.style.top = `${Math.max(12, oy + 20 * s)}px`;
      return {
        piece,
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
    /** Glide to the middle of the field; the simulator alone knows the place of each piece. */
    const flyHome = (group, places) => {
      flight = { at: performance.now(), from: new Map(group.map((piece) => [piece.id, [piece.x, piece.y]])) };
      const left = Math.min(...group.map((piece) => piece.x)) - 50;
      const top = Math.min(...group.map((piece) => piece.y)) - 50;
      group.forEach((piece) => {
        const [row, col] = places ? places[piece.id] : [];
        piece.x = places ? col * 100 - 50 : piece.x - left;
        piece.y = places ? row * 100 - 50 : piece.y - top;
      });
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
        then: () => {
          settle(group);
          changed();
        },
      };
      changed();
    };

    /* ---------- saves ---------- */
    const saveButton = find('sauver');
    const saveLabel = saveButton.querySelector('span');
    const savePicture = saveButton.querySelector('[data-puzzle-etat]');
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
      // Inside the cloud: a tick once saved, an arrow while something waits, a mark when it failed.
      const waiting = failure ? 'M12 10.5v3M12 16v.01' : 'M12 16.2v-5M9.8 13.2l2.2-2.2 2.2 2.2';
      savePicture.setAttribute('d', dirty || sending ? waiting : 'M9.5 13.9l1.9 1.9 3.3-3.7');
    };
    function changed() {
      failure = '';
      table.settled = true;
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
    const pick = (x, y, finger) => {
      const [u, v] = toBoardUnits(x, y);
      const front = table.layers().reverse();
      const hit = front.find((piece) => touches(piece, u - piece.x, v - piece.y));
      if (hit || !finger) return hit || null;
      // A finger may land just beside a piece.
      const reach = (piece) => Math.hypot(u - piece.x, v - piece.y);
      const closest = front.length ? front.reduce((a, b) => (reach(b) < reach(a) ? b : a)) : null;
      return closest && reach(closest) < 70 ? closest : null;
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

    function moveHeld(x, y) {
      const [u, v] = toBoardUnits(x, y);
      held.members.forEach(([piece, offsetX, offsetY]) => {
        piece.x = u + offsetX;
        piece.y = v + offsetY;
      });
    }
    const grab = (piece) => {
      gesture.type = 'hold';
      canvas.style.cursor = 'grabbing';
      const group = table.groupOf(piece.group);
      const [u, v] = toBoardUnits(gesture.x, gesture.y);
      group.forEach((member) => {
        member.fresh = false;
      });
      held = {
        ids: new Set(group.map((member) => member.id)),
        members: group.map((member) => [member, member.x - u, member.y - v]),
      };
      table.raise(held.ids);
    };
    const drop = () => {
      if (!held) return;
      const group = held.members.map(([piece]) => piece);
      held = null;
      canvas.style.cursor = 'grab';
      settle(group);
      changed();
    };

    canvas.addEventListener('touchstart', (event) => {
      if (!view || !event.cancelable) return;
      const [x, y] = position(event.changedTouches[0]);
      // Outside pieces, a finger still scrolls the page.
      if (full || pick(x, y, true)) event.preventDefault();
    }, { passive: false });
    canvas.addEventListener('contextmenu', (event) => event.preventDefault());
    canvas.addEventListener('pointerdown', (event) => {
      if (event.button || !view || conflict) return;
      const [x, y] = position(event);
      pointers.set(event.pointerId, [x, y]);
      try {
        canvas.setPointerCapture(event.pointerId);
      } catch (error) {
        // The pointer is already gone.
      }
      if (pointers.size === 2 && full) {
        drop();
        gesture = { type: 'pinch', ...spread() };
        return;
      }
      if (pointers.size > 1) return;
      if (turning) endTurn();
      const finger = event.pointerType !== 'mouse';
      const piece = pick(x, y, finger);
      gesture = {
        type: piece ? 'wait' : 'pan', piece, x, y, lastX: x, lastY: y, finger, at: performance.now(),
      };
    });
    canvas.addEventListener('pointermove', (event) => {
      if (!view) return;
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
        if (Math.hypot(dx, dy) > (slow ? 0.9 : gesture.finger ? 7 : 4)) grab(gesture.piece);
      }
      if (gesture.type === 'pan' && full) {
        camera.x -= (x - gesture.lastX) / scale();
        camera.y -= (y - gesture.lastY) / scale();
        clampView();
        refresh();
      } else if (gesture.type === 'hold' && held) {
        moveHeld(x, y);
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
      else if (gesture.type === 'hold') drop();
      if (gesture.type !== 'pinch' || !pointers.size) gesture = null;
      resumeDemo();
      refresh();
    };
    canvas.addEventListener('pointerup', release);
    canvas.addEventListener('pointercancel', release);
    canvas.addEventListener('wheel', (event) => {
      if (!view || !full) return;
      event.preventDefault();
      zoomBy(Math.exp(-event.deltaY * 0.0015), ...position(event));
    }, { passive: false });

    /* ---------- full screen and help ---------- */
    const screenButton = find('ecran');
    const helpButton = find('info');
    const replay = find('revoir');
    const setFull = (value) => {
      full = value;
      game.classList.toggle('puzzle__jeu--plein', value);
      document.documentElement.classList.toggle('puzzle-plein', value);
      const label = value ? text.leaveFull : text.enterFull;
      screenButton.setAttribute('aria-label', label);
      screenButton.title = label;
      screenButton.querySelector('path').setAttribute('d', value
        ? 'M9 4v5H4M20 9h-5V4M15 20v-5h5M4 15h5v5'
        : 'M4 9V4h5M15 4h5v5M20 15v5h-5M9 20H4v-5');
      camera = { zoom: 1, x: 0, y: 0 };
      fit();
    };
    const setHelp = (value) => {
      replay.hidden = !table.loose().length;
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

    /* ---------- opening of the shield, light of the rivets ---------- */
    const rivetKey = `${storeKey}-rivets`;
    const seal = find('sceau');
    const setSealed = (value) => {
      sealed = value;
      seal.hidden = !value;
      game.classList.toggle('puzzle__jeu--scelle', value);
      if (!value || ironAsked) return;
      ironAsked = true;
      fetchImage(data.iron, (image) => {
        iron = image;
        hammered = null;
        if (table2d) fit();
      });
    };
    /** Light one rivet per owned piece. The first ones open the shield, once. */
    const showProgress = (animated) => {
      const from = lit;
      const opening = sealed && owned.size > 0;
      lit = owned.size;
      if (!simulator) writeStore(rivetKey, lit);
      reveal = null;
      if (!lit) {
        if (!sealed) setSealed(true);
        if (table2d) fit();
        return;
      }
      if (animated && !calm && lit > from) reveal = { at: performance.now(), from, opening };
      if (!opening) {
        refresh();
        return;
      }
      const before = scale();
      setSealed(false);
      fit();
      glowUntil = performance.now() + OPENING_MS + FRESH_GLOW_MS;
      if (reveal && canvas.animate) {
        canvas.animate(
          [{ transform: `scale(${before / scale()})` }, { transform: 'none' }],
          { duration: 900, easing: 'cubic-bezier(.3, .8, .3, 1)' },
        );
      }
    };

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
        table.settled = true;
        table.restore(table.serialize(), owned);
        glowUntil = performance.now() + FRESH_GLOW_MS;
        loadImages();
        changed();
        showProgress(true);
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
        table.deal(table.pieces.filter((piece) => piece.placed), 1 + Math.random() * 1000);
        changed();
      });
      find('assembler').addEventListener('click', () => {
        const mine = table.pieces.filter((piece) => piece.placed);
        mine.forEach((piece) => {
          piece.turns = 0;
        });
        flyHome(mine, data.places);
        table.regroup();
        if (mine.length === TOTAL) finale = performance.now() + 500;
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
    const local = readStore(storeKey);
    const puzzle = choosePuzzle(local, { state: data.state, token: data.token });
    // Rivets this player has already seen. A puzzle played before they existed starts with all of them.
    const seen = readStore(rivetKey);
    if (simulator || (seen === null && (local || data.token !== NO_SAVE))) lit = owned.size;
    else lit = Math.min(Number(seen) || 0, owned.size);
    if (!simulator) writeStore(rivetKey, lit);
    setSealed(!lit);
    open(puzzle);
    // Rounding must not look like a change made by the player.
    if (!puzzle.conflict && JSON.stringify(puzzle.state) === puzzle.synced) {
      synced = JSON.stringify(table.serialize());
    }
    if (puzzle.conflict) showConflict({ token: data.token, state: data.state });
    showSave();
    fit();
    new IntersectionObserver(([entry]) => {
      onScreen = entry.intersectionRatio >= 0.35;
      if (entry.intersectionRatio >= 0.5 && lit !== owned.size) showProgress(true);
      refresh();
    }, { threshold: [0.35, 0.5] }).observe(game);
    const approach = new IntersectionObserver(([entry]) => {
      if (!entry.isIntersecting) return;
      approach.disconnect();
      near = true;
      glowUntil = performance.now() + FRESH_GLOW_MS;
      loadImages();
    }, { rootMargin: '400px' });
    approach.observe(game);
    const refit = () => {
      if (game.clientWidth !== width || (full ? game.clientHeight : pageHeight()) !== height) fit();
    };
    new ResizeObserver(refit).observe(game);
    window.addEventListener('resize', refit);
  };

  if (typeof module !== 'undefined' && module.exports) {
    module.exports = { choosePuzzle, createTable, placeRivets };
  } else {
    document.querySelectorAll('[data-puzzle]').forEach(start);
  }
})();
