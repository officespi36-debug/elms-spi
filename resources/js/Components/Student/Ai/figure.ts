// A figure cut out of a photographed page and cleaned like a scan: white paper, sharp dark lines, nothing cut off at
// the edge. Every line comes from the photo itself; nothing is drawn anew, so the figure cannot become a wrong one.

export interface Cut { plain: string; /** Missing when the figure is a photo or has colours: those stay as they are. */ clean?: string }

const LONG = 1400 // the longest side of a cleaned figure, in pixels

const step = (from: number, to: number, x: number) => { const p = Math.min(1, Math.max(0, (x - from) / (to - from))); return p * p * (3 - 2 * p) }

const crop = (image: HTMLImageElement, [top, left, bottom, right]: number[], scale: number) => {
  const [w, h] = [image.naturalWidth, image.naturalHeight]
  const canvas = document.createElement('canvas')
  canvas.width = Math.max(1, Math.round((right - left) * w * scale / 1000))
  canvas.height = Math.max(1, Math.round((bottom - top) * h * scale / 1000))
  const pen = canvas.getContext('2d', { willReadFrequently: true })!
  pen.imageSmoothingQuality = 'high'
  pen.drawImage(image, left * w / 1000, top * h / 1000, (right - left) * w / 1000, (bottom - top) * h / 1000, 0, 0, canvas.width, canvas.height)
  return { canvas, pen }
}

/** How bright the paper is at each point: the bright part of each tile, smoothed, so shadows and folds go away. */
const paper = (light: Float32Array, width: number, height: number) => {
  const size = Math.max(16, Math.round(Math.max(width, height) / 14))
  const [across, down] = [Math.ceil(width / size), Math.ceil(height / size)]
  const tiles = new Float32Array(across * down)
  for (let ty = 0; ty < down; ty++) for (let tx = 0; tx < across; tx++) {
    const seen: number[] = []
    for (let y = ty * size; y < Math.min(height, (ty + 1) * size); y += 2) for (let x = tx * size; x < Math.min(width, (tx + 1) * size); x += 2) seen.push(light[y * width + x])
    seen.sort((a, b) => a - b)
    tiles[ty * across + tx] = Math.max(1, seen[Math.floor(seen.length * 0.7)] ?? 255)
  }
  return (x: number, y: number) => {
    const fx = Math.min(across - 1, Math.max(0, x / size - 0.5)); const fy = Math.min(down - 1, Math.max(0, y / size - 0.5))
    const [x0, y0] = [Math.floor(fx), Math.floor(fy)]
    const [x1, y1] = [Math.min(across - 1, x0 + 1), Math.min(down - 1, y0 + 1)]
    const [px, py] = [fx - x0, fy - y0]
    return (tiles[y0 * across + x0] * (1 - px) + tiles[y0 * across + x1] * px) * (1 - py) + (tiles[y1 * across + x0] * (1 - px) + tiles[y1 * across + x1] * px) * py
  }
}

// A wider part than the box is read, so that a letter standing on the edge of the box is found whole.
const around = ([top, left, bottom, right]: number[]) => {
  const [moreY, moreX] = [(bottom - top) * 0.12, (right - left) * 0.12]
  return [Math.max(0, top - moreY), Math.max(0, left - moreX), Math.min(1000, bottom + moreY), Math.min(1000, right + moreX)]
}

interface Ink { canvas: HTMLCanvasElement; pen: CanvasRenderingContext2D; width: number; height: number; /** 0: paper, 1: black */ depth: Float32Array; low: number; inside: number[]; /** How many times larger than in the photo. */ scale: number }

/** Where the ink is and how dark; nothing for a photo or a figure with colours. */
const measure = (image: HTMLImageElement, box: number[], long: number): Ink | undefined => {
  const [top, left, bottom, right] = box
  const wide = around(box)
  const side = Math.max((wide[3] - wide[1]) * image.naturalWidth, (wide[2] - wide[0]) * image.naturalHeight) / 1000
  if (side < 40) return
  const scale = Math.min(8, long / side)
  const { canvas, pen } = crop(image, wide, scale)
  const [width, height] = [canvas.width, canvas.height]
  const dots = pen.getImageData(0, 0, width, height).data
  const all = width * height
  const light = new Float32Array(all)
  let [red, green, blue] = [0, 0, 0]
  for (let i = 0; i < all; i++) {
    const [r, g, b] = [dots[i * 4], dots[i * 4 + 1], dots[i * 4 + 2]]
    light[i] = 0.299 * r + 0.587 * g + 0.114 * b
    red += r; green += g; blue += b
  }
  // Colours are measured against the tint of the paper, which a photo by lamplight always has.
  const mean = (red + green + blue) / 3
  const tint = [mean / Math.max(1, red), mean / Math.max(1, green), mean / Math.max(1, blue)]
  const at = paper(light, width, height)
  const depth = new Float32Array(all)
  const count = new Uint32Array(101)
  let coloured = 0
  for (let y = 0, i = 0; y < height; y++) for (let x = 0; x < width; x++, i++) {
    depth[i] = Math.min(1, Math.max(0, 1 - light[i] / at(x, y)))
    count[Math.round(depth[i] * 100)]++
    const [r, g, b] = [dots[i * 4] * tint[0], dots[i * 4 + 1] * tint[1], dots[i * 4 + 2] * tint[2]]
    if (Math.max(r, g, b) - Math.min(r, g, b) > 70) coloured++
  }
  // The ink: as dark as the darkest few dots. Thin lines cover less than a hundredth of the picture.
  let ink = 100
  for (let rest = all * 0.003; ink > 0 && (rest -= count[ink]) > 0;) ink--
  const dark = ink / 100
  if (dark < 0.12 || coloured > all * 0.02) return
  // Black print next to a grey figure must not hide the figure.
  const low = Math.min(dark * 0.34, 0.14)
  let inked = 0
  for (let i = 0; i < all; i++) if (depth[i] > low) inked++
  if (inked > all * 0.22) return // a photo or a filled drawing, not lines
  const inside = [(top - wide[0]) / (wide[2] - wide[0]) * height, (left - wide[1]) / (wide[3] - wide[1]) * width, (bottom - wide[0]) / (wide[2] - wide[0]) * height, (right - wide[1]) / (wide[3] - wide[1]) * width]
  return { canvas, pen, width, height, depth, low, inside, scale }
}

interface Pieces { piece: Int32Array; keep: boolean[]; dark: number[]; edges: number[] }

/** The pieces of ink. Kept: those with really dark parts that stand mostly in the box; specks and the text next to it go. */
const piecesIn = ({ width, height, depth, low, inside }: Ink): Pieces | undefined => {
  const all = width * height
  const piece = new Int32Array(all)
  const stack = new Int32Array(all)
  const keep: boolean[] = [false]
  const dark: number[] = [1]
  const boxes: number[][] = [[]]
  for (let first = 0; first < all; first++) {
    if (piece[first] || depth[first] <= low) continue
    const no = keep.length
    let [held, size, within] = [1, 0, 0]
    const tones = new Uint32Array(101)
    let [y0, x0, y1, x1] = [height, width, 0, 0]
    stack[0] = first; piece[first] = no
    while (held) {
      const i = stack[--held]
      const x = i % width; const y = (i - x) / width
      size++
      tones[Math.round(depth[i] * 100)]++
      if (y >= inside[0] && y <= inside[2] && x >= inside[1] && x <= inside[3]) within++
      if (y < y0) y0 = y; if (y > y1) y1 = y; if (x < x0) x0 = x; if (x > x1) x1 = x
      for (let dy = -1; dy <= 1; dy++) for (let dx = -1; dx <= 1; dx++) {
        const [nx, ny] = [x + dx, y + dy]
        if (nx < 0 || ny < 0 || nx >= width || ny >= height) continue
        const next = ny * width + nx
        if (!piece[next] && depth[next] > low) { piece[next] = no; stack[held++] = next }
      }
    }
    // Each piece is measured by its own ink: a pencil line is as good as a printed letter.
    let tone = 100
    for (let rest = size * 0.1; tone > 0 && (rest -= tones[tone]) > 0;) tone--
    dark.push(tone / 100)
    // Small pieces cut by the border are scraps of text or a dark corner of the photo.
    const cutOff = (y0 === 0 || x0 === 0 || y1 === height - 1 || x1 === width - 1) && Math.max(y1 - y0, x1 - x0) < Math.max(width, height) * 0.15
    const good = !cutOff && within > size * 0.45 && size > 60 && tone / 100 > low * 1.45
    keep.push(good)
    boxes.push([y0, x0, y1, x1])
  }
  // What stands apart from the lines is a scrap of the text around the figure.
  const long = Math.max(width, height)
  const hull = (rows: number[][]) => rows.reduce((all, row) => [Math.min(all[0], row[0]), Math.min(all[1], row[1]), Math.max(all[2], row[2]), Math.max(all[3], row[3])], [height, width, 0, 0])
  const large = boxes.filter((row, no) => keep[no] && Math.max(row[2] - row[0], row[3] - row[1]) > long * 0.15)
  if (large.length) {
    const [y0, x0, y1, x1] = hull(large)
    const room = long * 0.09
    boxes.forEach((row, no) => { if (keep[no] && (row[2] < y0 - room || row[3] < x0 - room || row[0] > y1 + room || row[1] > x1 + room)) keep[no] = false })
  }
  const [up, start, under, end] = hull(boxes.filter((_, no) => keep[no]))
  return under <= up || end <= start ? undefined : { piece, keep, dark, edges: [up, start, under, end] }
}

const clean = (image: HTMLImageElement, box: number[]): string | undefined => {
  const ink = measure(image, box, LONG)
  const found = ink && piecesIn(ink)
  if (!ink || !found) return
  const { canvas, pen, width, height, depth, scale } = ink
  const { piece, keep, dark, edges: [up, start, under, end] } = found
  // Broad dark parts are the edge of the sheet, a shadow or a filled drawing, not lines: the photo is better as it is.
  const broad = Math.round(Math.max(width, height) * 0.02)
  let solid = 0
  for (let y = broad; y < height - broad; y += 2) for (let x = broad; x < width - broad; x += 2) {
    const i = y * width + x
    if (keep[piece[i]] && piece[i - broad] && piece[i + broad] && piece[i - broad * width] && piece[i + broad * width] && piece[i - broad * width - broad] && piece[i + broad * width + broad]) solid++
  }
  if (solid * 4 > width * height * 0.004) return
  const data = pen.getImageData(0, 0, width, height)
  const dots = data.data
  const full = 0.82 + Math.min(0.4, Math.max(0, scale - 1) * 0.1) // a small photo is blurred: its ink is drawn lighter
  const soft = Math.round(Math.max(width, height) / 350) // the soft edge of a line lies just outside its piece
  for (let y = 0, i = 0; y < height; y++) for (let x = 0; x < width; x++, i++) {
    let of = piece[i]
    for (let far = 1; !of && far <= soft; far++) of = (x >= far && piece[i - far]) || (x < width - far && piece[i + far]) || (y >= far && piece[i - far * width]) || (y < height - far && piece[i + far * width]) || 0
    // Soft from paper to ink: a hard border would tear thin lines of a small photo apart.
    const tone = keep[of] ? Math.round(255 - 235 * step(dark[of] * 0.14, dark[of] * full, depth[i])) : 255
    dots[i * 4] = dots[i * 4 + 1] = dots[i * 4 + 2] = tone
    dots[i * 4 + 3] = 255
  }
  pen.putImageData(data, 0, 0)
  const room = Math.round(Math.max(width, height) * 0.035)
  const done = document.createElement('canvas')
  done.width = end - start + 1 + room * 2
  done.height = under - up + 1 + room * 2
  const last = done.getContext('2d')!
  last.fillStyle = '#fff'
  last.fillRect(0, 0, done.width, done.height)
  last.drawImage(canvas, start, up, end - start + 1, under - up + 1, room, room, end - start + 1, under - up + 1)
  return done.toDataURL('image/png')
}

/** The part of the photo the AI looks at beside the letters, enlarged. */
export const forReading = (image: HTMLImageElement, box: number[]): string => {
  const wide = around(box)
  const side = Math.max((wide[3] - wide[1]) * image.naturalWidth, (wide[2] - wide[0]) * image.naturalHeight) / 1000
  return crop(image, wide, Math.min(6, 900 / Math.max(1, side))).canvas.toDataURL('image/jpeg', 0.88)
}

interface Point { name: string; x: number; y: number }

const away = (x: number, y: number, a: Point, b: Point) => {
  const [dx, dy] = [b.x - a.x, b.y - a.y]
  const p = Math.min(1, Math.max(0, ((x - a.x) * dx + (y - a.y) * dy) / Math.max(1, dx * dx + dy * dy)))
  return Math.hypot(x - a.x - p * dx, y - a.y - p * dy)
}

export interface Drawing {
  /** The printed letter next to each corner, enlarged and numbered: the AI reads them. */
  sheet: () => string
  corners: number
  /** The sharp figure and its shape with these letters; nothing when they are not one letter for each corner. */
  draw: (letters?: string[]) => { picture: string; shape: string } | undefined
}

/**
 * A figure made only of straight lines between corners, drawn again with sharp lines. Corners and lines are found in
 * the photo itself: every drawn line lies on ink from end to end, and no ink may be left over that is not a letter
 * next to its corner. Otherwise there is no drawing, and the cleaned photo stays.
 *
 * `shape` is what was found before: "A 52 330 B 800 745 C 400 120|AB BC AC".
 */
export function traceFigure(image: HTMLImageElement, box: number[], shape?: string): Drawing | undefined {
  const ink = measure(image, box, 700)
  const found = ink && piecesIn(ink)
  if (!ink || !found) return
  const { width, height, depth, low } = ink
  const { piece, keep } = found
  const long = Math.max(width, height)
  let points: Point[] = []
  let lines: [Point, Point][] = []

  const inkAt = (x: number, y: number) => { const [px, py] = [Math.round(x), Math.round(y)]; return px < 0 || py < 0 || px >= width || py >= height ? 0 : Math.min(depth[py * width + px], low * 3) }
  const along = (a: Point, b: Point, x = a.x, y = a.y) => {
    const steps = Math.max(8, Math.round(Math.hypot(b.x - x, b.y - y) / 3))
    let sum = 0
    for (let i = 0; i <= steps; i++) sum += inkAt(x + (b.x - x) * i / steps, y + (b.y - y) * i / steps)
    return sum / (steps + 1)
  }
  const other = (point: Point) => lines.filter(line => line.includes(point)).map(([a, b]) => (a === point ? b : a))
  // Each corner is moved to where its lines lie best on the ink.
  const settle = (reaches: number[]) => {
    for (const reach of reaches) for (let round = 0; round < 2; round++) for (const point of points) {
      const ends = other(point)
      const size = Math.max(1, reach * long)
      let best = { x: point.x, y: point.y, score: -1 }
      for (let dy = -3; dy <= 3; dy++) for (let dx = -3; dx <= 3; dx++) {
        const [x, y] = [point.x + dx * size / 3, point.y + dy * size / 3]
        // The weakest line counts double: a corner lies on all of its lines.
        const scores = ends.map(end => along(point, end, x, y))
        const score = scores.reduce((sum, one) => sum + one, 0) / scores.length + Math.min(...scores) - Math.hypot(dx, dy) * low * 0.002
        if (score > best.score) best = { x, y, score }
      }
      point.x = best.x; point.y = best.y
    }
  }
  const beside = Math.max(3, long * 0.009)
  type Spot = { x: number; y: number }
  /** Ink from end to end between two places? */
  const joined = (a: Spot, b: Spot, near = beside) => {
    const length = Math.hypot(b.x - a.x, b.y - a.y)
    if (length < long * 0.04) return false
    const steps = Math.max(12, Math.round(length / 3))
    const [ux, uy] = [(b.y - a.y) / length, (a.x - b.x) / length]
    let [hit, gap, longest] = [0, 0, 0]
    for (let i = 0; i <= steps; i++) {
      const [x, y] = [a.x + (b.x - a.x) * i / steps, a.y + (b.y - a.y) * i / steps]
      let dark = false
      for (let off = -near; off <= near && !dark; off++) dark = inkAt(x + ux * off, y + uy * off) > low
      if (dark) { hit++; gap = 0 } else longest = Math.max(longest, ++gap)
    }
    return hit >= steps * 0.93 && longest * 3 <= long * 0.035
  }
  /** Do the lines of the AI already lie between these two corners? */
  const drawn = (a: Spot, b: Spot) => [0.15, 0.3, 0.4, 0.5, 0.6, 0.7, 0.85].every(p => lines.some(([c, d]) => away(a.x + (b.x - a.x) * p, a.y + (b.y - a.y) * p, c, d) < beside * 1.7))
  const fits = () => points.every((a, i) => points.every((b, j) => j <= i || Math.hypot(a.x - b.x, a.y - b.y) >= long * 0.04)) && lines.every(([a, b]) => joined(a, b))
    && points.every((a, i) => points.every((b, j) => j <= i || drawn(a, b) || !joined(a, b))) // a line of the photo that the AI left out

  /** The corners in the photo itself: places where two or more straight lines meet. */
  const corners = () => {
    const seen: (Spot & { score: number })[] = []
    const reach = long * 0.1
    for (let y = 1; y < height; y += 2) for (let x = 1; x < width; x += 2) {
      if (depth[y * width + x] <= low || !keep[piece[y * width + x]]) continue
      const arms: { turn: number; score: number }[] = []
      for (let turn = 0; turn < 60; turn++) {
        const [dx, dy] = [Math.cos(turn * Math.PI / 30), Math.sin(turn * Math.PI / 30)]
        let [sum, whole] = [0, true]
        for (let far = 3; far <= reach && whole; far += 3) { const one = inkAt(x + dx * far, y + dy * far); sum += one; whole = one > low * 0.8 }
        if (whole) arms.push({ turn, score: sum })
      }
      const most = Math.max(0, ...arms.map(arm => arm.score))
      let score = 0
      for (const a of arms) for (const b of arms) { const turn = Math.abs(a.turn - b.turn) % 60; const open = Math.min(turn, 60 - turn); if (open >= 3 && open <= 27) score = Math.max(score, Math.min(a.score, b.score) + most) }
      if (score) seen.push({ x, y, score })
    }
    seen.sort((a, b) => b.score - a.score)
    const kept: Spot[] = []
    for (const spot of seen) if (kept.length < 14 && kept.every(one => Math.hypot(one.x - spot.x, one.y - spot.y) > long * 0.055)) kept.push(spot)
    return kept
  }

  /** All lines of ink between these corners, each in its shortest parts: M-C and C-B, not M-B as well. */
  const linesOf = (near: number) => {
    const pairs = points.flatMap((a, i) => points.slice(i + 1).filter(b => joined(a, b, near)).map(b => [a, b] as [Point, Point]))
    const has = (a: Point, b: Point) => pairs.some(pair => pair.includes(a) && pair.includes(b))
    return pairs.filter(([a, b]) => !points.some(c => c !== a && c !== b && has(a, c) && has(c, b) && away(c.x, c.y, a, b) < near * 1.7))
  }
  /** A place on one straight line where nothing else meets is no corner: a letter or a speck touches the line there. */
  const bends = (point: Point) => {
    const turns = other(point).map(end => Math.atan2(end.y - point.y, end.x - point.x))
    return turns.some(a => turns.some(b => Math.abs(Math.sin(a - b)) > 0.12))
  }
  if (shape) {
    const [places, names = ''] = shape.split('|')
    points = [...places.matchAll(/([A-Z]\d?) (\d+) (\d+)/g)].map(row => ({ name: row[1], y: Number(row[2]) * height / 1000, x: Number(row[3]) * width / 1000 }))
    const of = (name: string) => points.find(point => point.name === name)!
    lines = [...names.matchAll(/([A-Z]\d?)([A-Z]\d?)/g)].map(row => [of(row[1]), of(row[2])] as [Point, Point])
    if (lines.some(([a, b]) => !a || !b)) return
  } else {
    points = corners().map(spot => ({ ...spot, name: '' }))
    // Loosely first, for the places are rough; then again once each corner stands where its lines meet.
    for (const [near, reaches] of [[2, [0.045, 0.03, 0.015, 0.006]], [1.2, [0.01, 0.005, 0.003]]] as [number, number[]][]) {
      for (let before = -1; before !== points.length;) {
        before = points.length
        lines = linesOf(beside * near)
        points = points.filter(bends)
      }
      lines = linesOf(beside * near)
      if (points.length < 3 || points.length > 12) return
      settle(reaches)
      // A letter that touches its corner looks like a second corner and moves onto the first.
      points = points.filter((a, i) => points.every((b, j) => j >= i || Math.hypot(a.x - b.x, a.y - b.y) >= long * 0.05))
      lines = linesOf(beside * near)
    }
    if (!fits()) return
  }

  // The ink beside the lines: letters next to their corners. Anything else that hangs on the lines was missed by the AI.
  const letter = long * 0.105
  const [y0, y1] = [Math.min(...points.map(p => p.y)) - letter, Math.max(...points.map(p => p.y)) + letter]
  const [x0, x1] = [Math.min(...points.map(p => p.x)) - letter, Math.max(...points.map(p => p.x)) + letter]
  const letters = points.map(() => ({ x: 0, y: 0, n: 0 }))
  let [total, over] = [0, 0]
  for (let y = 0, i = 0; y < height; y++) for (let x = 0; x < width; x++, i++) {
    if (!keep[piece[i]] || !piece[i]) continue
    total++
    if (lines.some(([a, b]) => away(x, y, a, b) < beside * 1.7)) continue
    let [at, least] = [0, Infinity]
    points.forEach((point, no) => { const d = Math.hypot(x - point.x, y - point.y); if (d < least) { least = d; at = no } })
    if (least < letter) { letters[at].x += x; letters[at].y += y; letters[at].n++ } else if (x > x0 && x < x1 && y > y0 && y < y1) over++
  }
  if (over > total * 0.04) return

  /** From the corner to its letter, in the photo; away from the lines when it cannot be made out. */
  const toLetter = (point: Point, no: number) => {
    const { x, y, n } = letters[no]
    if (n > 12) return { angle: Math.atan2(y / n - point.y, x / n - point.x), far: Math.hypot(y / n - point.y, x / n - point.x) }
    const ends = other(point).map(end => Math.atan2(end.y - point.y, end.x - point.x))
    return { angle: Math.atan2(-ends.reduce((sum, turn) => sum + Math.sin(turn), 0), -ends.reduce((sum, turn) => sum + Math.cos(turn), 0)), far: long * 0.05 }
  }

  const sheet = () => {
    const [tile, across] = [220, Math.min(4, points.length)]
    const canvas = document.createElement('canvas')
    canvas.width = across * (tile + 24) + 24
    canvas.height = Math.ceil(points.length / across) * (tile + 60) + 12
    const pen = canvas.getContext('2d')!
    pen.fillStyle = '#fff'
    pen.fillRect(0, 0, canvas.width, canvas.height)
    pen.imageSmoothingQuality = 'high'
    pen.fillStyle = '#c00'
    pen.font = 'bold 30px Arial, sans-serif'
    const half = long * 0.075
    points.forEach((point, no) => {
      const { angle, far } = toLetter(point, no)
      const [cx, cy] = [point.x + Math.cos(angle) * far, point.y + Math.sin(angle) * far]
      const [px, py] = [24 + no % across * (tile + 24), 48 + Math.floor(no / across) * (tile + 60)]
      pen.fillText(String(no + 1), px, py - 10)
      pen.drawImage(ink.canvas, cx - half, cy - half, half * 2, half * 2, px, py, tile, tile)
      pen.strokeStyle = '#c00'
      pen.strokeRect(px, py, tile, tile)
    })
    return canvas.toDataURL('image/jpeg', 0.9)
  }

  const draw = (read?: string[]) => {
    if (read) {
      if (read.length !== points.length || new Set(read).size !== read.length || read.some(name => !/^[A-Z]\d?$/.test(name))) return
      points.forEach((point, no) => { point.name = read[no] })
    }
    return { picture: paint(), shape: `${points.map(point => `${point.name} ${Math.round(point.y / height * 1000)} ${Math.round(point.x / width * 1000)}`).join(' ')}|${lines.map(([a, b]) => a.name + b.name).join(' ')}` }
  }

  const paint = () => {
    // The letters stand where they stand in the book, moved off the lines.
    const size = Math.max(Math.max(...points.map(p => p.x)) - Math.min(...points.map(p => p.x)), Math.max(...points.map(p => p.y)) - Math.min(...points.map(p => p.y))) * 0.075
    const labels = points.map((point, no) => {
      const want = toLetter(point, no).angle
      let best = { x: point.x, y: point.y, cost: Infinity }
      for (let turn = -12; turn < 12; turn++) for (const far of [0.72, 0.9, 1.1]) {
        const angle = want + turn * Math.PI / 12
        const [lx, ly] = [point.x + Math.cos(angle) * size * far, point.y + Math.sin(angle) * size * far]
        const free = Math.min(...lines.map(([a, b]) => away(lx, ly, a, b)))
        const cost = Math.abs(turn) * 0.12 + far * 0.5 + Math.max(0, size * 0.6 - free) / size * 14
        if (cost < best.cost) best = { x: lx, y: ly, cost }
      }
      return { name: point.name, x: best.x, y: best.y }
    })
    const room = size * 0.85
    const [allX, allY] = [[...points, ...labels].map(p => p.x), [...points, ...labels].map(p => p.y)]
    const [vx, vy] = [Math.min(...allX) - room, Math.min(...allY) - room]
    const [vw, vh] = [Math.max(...allX) + room - vx, Math.max(...allY) + room - vy]
    const canvas = document.createElement('canvas')
    const scale = LONG / Math.max(vw, vh)
    canvas.width = Math.round(vw * scale)
    canvas.height = Math.round(vh * scale)
    const pen = canvas.getContext('2d')!
    pen.fillStyle = '#fff'
    pen.fillRect(0, 0, canvas.width, canvas.height)
    pen.setTransform(scale, 0, 0, scale, -vx * scale, -vy * scale)
    pen.strokeStyle = pen.fillStyle = '#15171c'
    pen.lineWidth = size * 0.055
    pen.lineCap = pen.lineJoin = 'round'
    pen.beginPath()
    for (const [a, b] of lines) { pen.moveTo(a.x, a.y); pen.lineTo(b.x, b.y) }
    pen.stroke()
    pen.font = `italic ${size}px "Times New Roman", Tinos, serif`
    pen.textAlign = 'center'
    pen.textBaseline = 'middle'
    for (const label of labels) pen.fillText(label.name, label.x, label.y + size * 0.04)
    return canvas.toDataURL('image/png')
  }

  return { sheet, corners: points.length, draw }
}

/** `box`: top, left, bottom, right, from 0 to 1000 over the whole photo. */
export function cutFigure(image: HTMLImageElement, box: number[]): Cut {
  const plain = crop(image, box, 1).canvas.toDataURL('image/jpeg', 0.92)
  // The whole page stands in for a figure that was not found: it is shown as it is.
  if ((box[2] - box[0]) * (box[3] - box[1]) > 900_000) return { plain }
  try { return { plain, clean: clean(image, box) } } catch { return { plain } }
}
