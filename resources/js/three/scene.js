/**
 * ASTREA 3D objects, built procedurally (no downloaded models): the NFC card (black / white), the white
 * acrylic table stand and a phone. The card face is painted from the supplied logo artwork, the real QR
 * code and the printed text, with the print as a bump map (slightly raised printing).
 *
 * Modes: hero (one card, pointer tilt + drag), story (scroll progress drives a tap), viewer (pick an object).
 * Renders only while visible; DPR capped; one shadow-casting light.
 */
import {
    ACESFilmicToneMapping, CanvasTexture, Color, DirectionalLight, DoubleSide, ExtrudeGeometry, Group, MathUtils,
    Mesh, MeshBasicMaterial, MeshPhysicalMaterial, MeshStandardMaterial, PerspectiveCamera,
    PlaneGeometry, PMREMGenerator, RingGeometry, Scene, Shape, ShapeGeometry, SRGBColorSpace,
    Box3, Vector2, Vector3, WebGLRenderer,
} from 'three';
import { RoomEnvironment } from 'three/addons/environments/RoomEnvironment.js';

const INK = '#231f20';
const GOLD = '#c39956';
const NFC_RED = '#d6001c'; // the red NFC-wave icon stays on the physical card (CLAUDE.md §6)
const CARD_W = 0.856; // 85.6 mm
const CARD_H = 0.54; //  54 mm
const CARD_T = 0.012;

/* ── helpers ── */
const clamp01 = (v) => Math.min(1, Math.max(0, v));
const ease = (t) => (t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2);
const seg = (p, a, b) => ease(clamp01((p - a) / (b - a)));
const lerp = MathUtils.lerp;

function roundedRect(w, h, r) {
    const s = new Shape();
    const x = -w / 2, y = -h / 2;
    s.moveTo(x + r, y);
    s.lineTo(x + w - r, y); s.quadraticCurveTo(x + w, y, x + w, y + r);
    s.lineTo(x + w, y + h - r); s.quadraticCurveTo(x + w, y + h, x + w - r, y + h);
    s.lineTo(x + r, y + h); s.quadraticCurveTo(x, y + h, x, y + h - r);
    s.lineTo(x, y + r); s.quadraticCurveTo(x, y, x + r, y);
    return s;
}

/** Flat shape with 0..1 UVs across its bounding box. */
function faceGeometry(shape, w, h) {
    const g = new ShapeGeometry(shape, 16);
    const pos = g.attributes.position, uv = g.attributes.uv;
    for (let i = 0; i < pos.count; i++) uv.setXY(i, (pos.getX(i) + w / 2) / w, (pos.getY(i) + h / 2) / h);
    return g;
}

function slab(w, h, depth, r, bevel = 0.002) {
    const g = new ExtrudeGeometry(roundedRect(w, h, r), { depth, bevelEnabled: true, bevelThickness: bevel, bevelSize: bevel, bevelSegments: 3, curveSegments: 16 });
    g.translate(0, 0, -depth / 2);
    return g;
}

const loadImage = (src) => new Promise((resolve, reject) => {
    const img = new Image();
    img.decoding = 'async';
    img.onload = () => resolve(img);
    img.onerror = reject;
    img.src = src;
});

/* ── card face painting ── */
function paintCard(ctx, W, H, { bg, fg, logo, qr, bump }) {
    ctx.fillStyle = bump ? '#000' : bg;
    ctx.fillRect(0, 0, W, H);
    const ink = bump ? '#fff' : fg;
    const font = (weight, px) => `${weight} ${px}px Montserrat, 'Inter Variable', sans-serif`;

    // Logo, top left (supplied artwork in the card's print colour).
    const lw = 270, lh = lw * 545 / 565;
    if (bump) { ctx.globalCompositeOperation = 'source-over'; ctx.filter = 'brightness(0) invert(1)'; }
    ctx.drawImage(logo, 120, 78, lw, lh);
    ctx.filter = 'none';

    // NFC waves (red) + TAP ME / NFC, bottom left.
    ctx.lineCap = 'round';
    ctx.strokeStyle = bump ? '#fff' : NFC_RED;
    ctx.lineWidth = 11;
    const cx = 150, cy = 850;
    [26, 52, 78].forEach((r) => { ctx.beginPath(); ctx.arc(cx, cy, r, -0.95, 0.95); ctx.stroke(); });
    ctx.fillStyle = ink;
    ctx.textBaseline = 'alphabetic';
    if ('letterSpacing' in ctx) ctx.letterSpacing = '9px';
    ctx.font = font(600, 64);
    ctx.fillText('TAP ME', 270, 860);
    if ('letterSpacing' in ctx) ctx.letterSpacing = '12px';
    ctx.font = font(500, 34);
    ctx.globalAlpha = bump ? 1 : 0.8;
    ctx.fillText('NFC', 272, 914);
    ctx.globalAlpha = 1;

    // Centre hairline with OR.
    const mx = W / 2;
    ctx.fillStyle = ink;
    ctx.fillRect(mx - 2, 110, 4, H - 220);
    ctx.fillStyle = bump ? '#000' : bg;
    ctx.fillRect(mx - 40, H / 2 - 34, 80, 68);
    ctx.fillStyle = ink;
    ctx.font = font(600, 34);
    if ('letterSpacing' in ctx) ctx.letterSpacing = '6px';
    ctx.textAlign = 'center';
    ctx.fillText('OR', mx + 3, H / 2 + 12);

    // QR square + SCAN ME, right.
    const qx = mx + (W - mx) / 2, size = 420;
    ctx.fillStyle = bump ? '#fff' : '#ffffff';
    ctx.fillRect(qx - size / 2, 230, size, size);
    if (!bump && bg !== INK) { ctx.strokeStyle = 'rgba(0,0,0,.12)'; ctx.lineWidth = 3; ctx.strokeRect(qx - size / 2, 230, size, size); }
    if (!bump && qr) ctx.drawImage(qr, qx - size / 2 + 26, 256, size - 52, size - 52);
    ctx.fillStyle = ink;
    ctx.font = font(600, 50);
    if ('letterSpacing' in ctx) ctx.letterSpacing = '10px';
    ctx.fillText('SCAN ME', qx + 5, 770);
    ctx.textAlign = 'start';
    if ('letterSpacing' in ctx) ctx.letterSpacing = '0px';
}

async function cardTextures(tone, qrSrc, maxAniso) {
    const W = 1712, H = 1080;
    const black = tone === 'black';
    const [logo, qr] = await Promise.all([
        loadImage(black ? '/brand/astrea-logo.svg' : '/brand/astrea-logo-ink.svg'),
        qrSrc ? loadImage(qrSrc).catch(() => null) : null,
    ]);
    const make = (bump) => {
        const c = document.createElement('canvas');
        c.width = W; c.height = H;
        paintCard(c.getContext('2d'), W, H, { bg: black ? INK : '#f7f6f3', fg: black ? '#ffffff' : INK, logo, qr, bump });
        const t = new CanvasTexture(c);
        t.anisotropy = maxAniso;
        if (!bump) t.colorSpace = SRGBColorSpace;
        return t;
    };
    return { map: make(false), bump: make(true) };
}

async function makeCard(tone, qrSrc, maxAniso) {
    const g = new Group();
    const black = tone === 'black';
    const body = new Mesh(slab(CARD_W, CARD_H, CARD_T, 0.032, 0.0015), new MeshPhysicalMaterial({ color: black ? '#1a1718' : '#f2f1ee', roughness: 0.78, metalness: 0, sheen: 0.25, sheenRoughness: 0.8 }));
    body.castShadow = true;
    g.add(body);
    const { map, bump } = await cardTextures(tone, qrSrc, maxAniso);
    const shape = roundedRect(CARD_W, CARD_H, 0.032);
    const front = new Mesh(faceGeometry(shape, CARD_W, CARD_H), new MeshPhysicalMaterial({ map, bumpMap: bump, bumpScale: 1.4, roughness: 0.72, metalness: 0 }));
    front.position.z = CARD_T / 2 + 0.0016;
    g.add(front);
    const back = new Mesh(faceGeometry(shape, CARD_W, CARD_H), new MeshPhysicalMaterial({ color: black ? '#1a1718' : '#f2f1ee', roughness: 0.8 }));
    back.rotation.y = Math.PI;
    back.position.z = -CARD_T / 2 - 0.0016;
    g.add(back);
    g.userData.nfc = new Vector2(-CARD_W / 2 + 0.075, -CARD_H / 2 + 0.115);
    return g;
}

/** White matte acrylic L-stand: flat base + slightly reclined panel; the white card sits on the panel. */
async function makeStand(qrSrc, maxAniso) {
    const g = new Group();
    const acrylic = new MeshPhysicalMaterial({ color: '#f6f6f4', roughness: 0.42, metalness: 0, clearcoat: 0.35, clearcoatRoughness: 0.5, transmission: 0.06, thickness: 0.02 });
    const base = new Mesh(slab(0.98, 0.42, 0.024, 0.05, 0.004), acrylic);
    base.rotation.x = -Math.PI / 2;
    base.position.set(0, 0.012, 0.12);
    base.castShadow = base.receiveShadow = true;
    g.add(base);
    const panel = new Group();
    const plate = new Mesh(slab(0.98, 0.68, 0.024, 0.05, 0.004), acrylic);
    plate.position.y = 0.34;
    plate.castShadow = plate.receiveShadow = true;
    panel.add(plate);
    const card = await makeCard('white', qrSrc, maxAniso);
    card.position.set(0, 0.36, 0.012 + CARD_T / 2 + 0.002);
    panel.add(card);
    panel.rotation.x = -MathUtils.degToRad(14);
    panel.position.set(0, 0.012, -0.06);
    g.add(panel);
    g.userData.card = card;
    return g;
}

function makePhone(copy) {
    const g = new Group();
    const W = 0.72, H = 1.48;
    const body = new Mesh(slab(W, H, 0.07, 0.11, 0.008), new MeshPhysicalMaterial({ color: '#2b2729', metalness: 0.65, roughness: 0.32, clearcoat: 0.6 }));
    body.castShadow = true;
    g.add(body);

    const c = document.createElement('canvas');
    c.width = 720; c.height = 1480;
    const x = c.getContext('2d');
    const rtl = document.documentElement.dir === 'rtl';
    x.fillStyle = '#ffffff'; x.fillRect(0, 0, 720, 1480);
    x.fillStyle = INK; x.fillRect(0, 0, 720, 420);
    x.strokeStyle = GOLD; x.lineWidth = 6; x.beginPath(); x.arc(360, 230, 86, 0, Math.PI * 2); x.stroke();
    x.fillStyle = '#ffffff'; x.textAlign = 'center';
    x.font = `600 46px Montserrat, 'IBM Plex Sans Arabic', sans-serif`;
    x.direction = rtl ? 'rtl' : 'ltr';
    x.fillText(copy.title, 360, 380);
    (copy.links || []).forEach((label, i) => {
        const y = 520 + i * 170;
        x.strokeStyle = INK; x.lineWidth = 3; x.strokeRect(70, y, 580, 120);
        x.fillStyle = INK; x.font = `500 40px 'Inter Variable', 'IBM Plex Sans Arabic', sans-serif`;
        x.fillText(label, 360, y + 74);
    });
    const screenTex = new CanvasTexture(c);
    screenTex.colorSpace = SRGBColorSpace;
    const screenMat = new MeshStandardMaterial({ color: '#050505', roughness: 0.12, metalness: 0, emissive: new Color('#ffffff'), emissiveMap: screenTex, emissiveIntensity: 0 });
    const screen = new Mesh(faceGeometry(roundedRect(W - 0.05, H - 0.05, 0.085), W - 0.05, H - 0.05), screenMat);
    screen.position.z = 0.035 + 0.0085;
    g.add(screen);
    g.userData.screen = screenMat;
    return g;
}

/** Soft contact shadow (a blurred ellipse texture): realistic grounding at a fraction of a shadow map's cost. */
function makeShadow(opacity = 0.55) {
    const c = document.createElement('canvas');
    c.width = c.height = 256;
    const x = c.getContext('2d');
    const g = x.createRadialGradient(128, 128, 0, 128, 128, 128);
    g.addColorStop(0, 'rgba(0,0,0,1)');
    g.addColorStop(0.45, 'rgba(0,0,0,.55)');
    g.addColorStop(1, 'rgba(0,0,0,0)');
    x.fillStyle = g;
    x.fillRect(0, 0, 256, 256);
    const m = new Mesh(new PlaneGeometry(1, 1), new MeshBasicMaterial({ map: new CanvasTexture(c), transparent: true, depthWrite: false, opacity, color: '#000000' }));
    m.rotation.x = -Math.PI / 2;
    m.userData.base = opacity;
    return m;
}

function makeRings() {
    const g = new Group();
    for (let i = 0; i < 3; i++) {
        const m = new Mesh(new RingGeometry(0.98, 1, 96), new MeshBasicMaterial({ color: GOLD, transparent: true, opacity: 0, side: DoubleSide, depthWrite: false }));
        g.add(m);
    }
    return g;
}

/* ── scene ── */
export async function createScene(container, { mode = 'hero', rtl = false, finePointer = false } = {}) {
    const renderer = new WebGLRenderer({ antialias: window.devicePixelRatio < 2, alpha: true, powerPreference: 'default' });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio, 1.75));
    renderer.toneMapping = ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.05;
    renderer.outputColorSpace = SRGBColorSpace;
    const maxAniso = renderer.capabilities.getMaxAnisotropy();

    const scene = new Scene();
    const pmrem = new PMREMGenerator(renderer);
    scene.environment = pmrem.fromScene(new RoomEnvironment(), 0.04).texture;
    scene.environmentIntensity = 0.55;
    pmrem.dispose();

    const camera = new PerspectiveCamera(28, 1, 0.05, 50);
    camera.position.set(0, 0.25, 3.2);

    const key = new DirectionalLight('#fff3e2', 2.4);
    key.position.set(rtl ? 2 : -2, 3.2, 2.6);
    scene.add(key);
    const rim = new DirectionalLight(GOLD, 1.1);
    rim.position.set(rtl ? -2.5 : 2.5, 1.2, -2.2);
    scene.add(rim);

    const ground = new Group(); // holds the contact shadows
    scene.add(ground);

    if (document.fonts) {
        await Promise.all([document.fonts.load("600 40px Montserrat"), document.fonts.load("500 40px Montserrat")]).catch(() => {});
    }
    const qrSrc = container.querySelector('.pcard__qr img')?.src || document.querySelector('.pcard__qr img')?.src;

    const rig = new Group(); // pointer tilt + drag rotate the whole rig
    scene.add(rig);
    const objects = {};
    let drag = 0, dragV = 0, dragging = false, lastX = 0, autoSpin = 0;
    const pointer = new Vector2(), tilt = new Vector2();
    let progress = 0, entry = 0, current = null;
    const sign = rtl ? -1 : 1;

    if (mode === 'hero') {
        objects.card = await makeCard('black', qrSrc, maxAniso);
        rig.add(objects.card);
        ground.position.y = -0.62;
        objects.shadow = makeShadow(0.7);
        objects.shadow.scale.set(1.3, 0.55, 1);
        ground.add(objects.shadow);
        camera.position.set(0, 0.05, 2.6);
    } else if (mode === 'story') {
        objects.card = await makeCard('black', qrSrc, maxAniso);
        let copy = { title: 'ASTREA', links: [] };
        try { copy = JSON.parse(container.dataset.screen || '{}'); } catch { /* keep default */ }
        objects.phone = makePhone(copy);
        objects.stand = await makeStand(qrSrc, maxAniso);
        objects.rings = makeRings();
        rig.add(objects.card, objects.phone, objects.stand, objects.rings);
        ground.position.y = -0.5;
        objects.cardShadow = makeShadow(0.6);
        objects.standShadow = makeShadow(0.5);
        ground.add(objects.cardShadow, objects.standShadow);
        camera.position.set(0, 0.35, 3.6);
    } else {
        objects.black = await makeCard('black', qrSrc, maxAniso);
        objects.white = await makeCard('white', qrSrc, maxAniso);
        objects.stand = await makeStand(qrSrc, maxAniso);
        Object.values(objects).forEach((o) => { o.visible = false; rig.add(o); });
        ground.position.y = -0.43;
        objects.shadow = makeShadow(0.6);
        ground.add(objects.shadow);
        camera.position.set(0, 0.02, 3.8);
        current = 'black';
        objects.black.visible = true;
        autoSpin = 1;
    }

    container.prepend(renderer.domElement);
    renderer.domElement.setAttribute('aria-hidden', 'true');

    /* sizing */
    // Story: the canvas fills the screen. Measure where the objects travel during the whole
    // choreography once, then place the camera so that area always fits inside the free part
    // of the screen (beside the chapter text on wide screens, above it on narrow ones).
    let storyBox = null;
    if (mode === 'story') {
        storyBox = new Box3();
        const part = new Box3();
        for (let i = 0; i <= 40; i++) {
            const p = i / 40;
            story(p, 0);
            rig.updateMatrixWorld(true);
            const { card, phone, stand } = objects;
            if (card.visible) storyBox.union(part.setFromObject(card));
            if (stand.visible && p > 0.85) storyBox.union(part.setFromObject(stand)); // rises from below; framed once in place
            if (phone.visible) storyBox.union(part.setFromObject(phone));
        }
        story(0, 0);
    }
    const fitStory = (width, height) => {
        const wide = width >= 960;
        // Free area as fractions of the screen (text column takes the start side on wide screens).
        const area = wide
            ? { x0: rtl ? 0.04 : 0.44, x1: rtl ? 0.56 : 0.96, y0: 0.1, y1: 0.92 }
            : { x0: 0.06, x1: 0.94, y0: 0.08, y1: 0.6 };
        const size = storyBox.getSize(new Vector3());
        const center = storyBox.getCenter(new Vector3());
        const tanHalf = Math.tan(MathUtils.degToRad(camera.fov / 2));
        const margin = 1.14; // room for the pointer tilt and perspective
        const distH = (size.y * margin) / (2 * tanHalf * (area.y1 - area.y0));
        const distW = (size.x * margin) / (2 * tanHalf * camera.aspect * (area.x1 - area.x0));
        const dist = Math.max(distH, distW) + size.z / 2;
        const dir = new Vector3(0, 0.1, 1).normalize();
        camera.position.copy(center).addScaledVector(dir, dist);
        camera.lookAt(center);
        // Shift the picture so the objects' centre sits in the middle of the free area.
        const cx = (area.x0 + area.x1) / 2, cy = (area.y0 + area.y1) / 2;
        camera.setViewOffset(width, height, (0.5 - cx) * width, (0.5 - cy) * height, width, height);
    };
    const resize = () => {
        const { width, height } = container.getBoundingClientRect();
        if (!width || !height) return;
        renderer.setSize(width, height, false);
        camera.aspect = width / height;
        if (storyBox) fitStory(width, height);
        camera.updateProjectionMatrix();
    };
    const ro = new ResizeObserver(resize);
    ro.observe(container);
    resize();

    /* input: tilt follows a fine pointer; drag turns the object (touch keeps vertical scroll) */
    const el = renderer.domElement;
    if (finePointer) {
        window.addEventListener('pointermove', (e) => {
            pointer.set((e.clientX / window.innerWidth) * 2 - 1, (e.clientY / window.innerHeight) * 2 - 1);
        }, { passive: true });
    }
    if (mode !== 'story') {
        el.addEventListener('pointerdown', (e) => { dragging = true; lastX = e.clientX; el.setPointerCapture(e.pointerId); autoSpin = 0; });
        el.addEventListener('pointermove', (e) => { if (!dragging) return; const dx = e.clientX - lastX; lastX = e.clientX; dragV = dx * 0.008; drag += dragV; });
        const up = () => { dragging = false; };
        el.addEventListener('pointerup', up);
        el.addEventListener('pointercancel', up);
    }

    /* story choreography: 0 card · 1 phone taps · 2 page opens · 3 stand */
    function story(p, t) {
        const { card, phone, stand, rings } = objects;
        const a = seg(p, 0.02, 0.22), b = seg(p, 0.24, 0.46), c = seg(p, 0.5, 0.7), d = seg(p, 0.74, 0.94);

        card.position.set(lerp(lerp(0.15 * sign, 0, a), -0.75 * sign, d), lerp(lerp(0.05, -0.08, a), -0.2, c) + Math.sin(t * 0.9) * 0.012 * (1 - b), lerp(0, -0.4, d));
        card.rotation.set(lerp(lerp(-0.25, -1.05, a), -1.2, c), lerp(lerp(-0.7 * sign, 0.15 * sign, a), 0.5 * sign, d), lerp(0.08 * sign, 0, a));
        card.visible = d < 0.999;

        const tapX = card.position.x + 0.05 * sign, tapY = card.position.y + 0.42;
        phone.position.set(
            lerp(lerp(0.95 * sign, tapX, b), lerp(0.42 * sign, 0.66 * sign, d), c),
            lerp(lerp(0.75, tapY, b), lerp(0.08, 0.12, d), c),
            lerp(lerp(0.2, 0.12, b), lerp(0.55, 0.3, d), c),
        );
        phone.rotation.set(lerp(lerp(-0.4, -1.25, b), -0.06, c), lerp(lerp(-0.6 * sign, -0.15 * sign, b), lerp(-0.18 * sign, -0.35 * sign, d), c), lerp(0.25 * sign, 0, b));
        // The phone grows in beside the card (never waits half outside the frame).
        phone.visible = b > 0.001;
        phone.scale.setScalar(lerp(0.35, 1, ease(clamp01(b / 0.4))));
        phone.userData.screen.emissiveIntensity = lerp(0.04, 1, seg(p, 0.42, 0.62));

        // Waves between chip and phone while the tap happens.
        const pulse = b * (1 - c);
        rings.position.set(tapX, card.position.y + 0.05, card.position.z + 0.02);
        rings.rotation.x = -Math.PI / 2 + 0.25;
        rings.children.forEach((ring, i) => {
            const k = (t * 0.6 + i / 3) % 1;
            ring.scale.setScalar(0.05 + k * 0.32);
            ring.material.opacity = pulse * (1 - k) * 0.9;
        });

        stand.visible = d > 0.001;
        stand.position.set(lerp(-0.3 * sign, -0.62 * sign, d), lerp(-1.4, -0.5, d), 0);
        stand.rotation.y = lerp(0.6 * sign, 0.35 * sign, d);
    }

    /* viewer: swap objects with a short scale/fade */
    let swap = 1;
    const show = (key) => {
        if (mode !== 'viewer' || !objects[key] || key === current) return;
        ['black', 'white', 'stand'].forEach((k) => { objects[k].visible = k === key; });
        current = key;
        swap = 0;
        drag = 0; dragV = 0; autoSpin = 1;
    };

    /* loop: only while on screen */
    let running = false, raf = 0, last = performance.now(), time = 0;
    const frame = (now) => {
        const dt = Math.min((now - last) / 1000, 0.05);
        last = now; time += dt;
        tilt.lerp(pointer, 0.06);
        if (!dragging) { dragV *= 0.94; drag += dragV; }
        entry = Math.min(1, entry + dt / 1.8);

        if (mode === 'hero') {
            const card = objects.card;
            const e = ease(entry);
            card.rotation.set(-0.18 + tilt.y * 0.22 + Math.sin(time * 0.7) * 0.03, lerp(-1.3 * sign, -0.32 * sign, e) + tilt.x * 0.4 + drag, 0.06 * sign + Math.sin(time * 0.5) * 0.015);
            card.position.y = Math.sin(time * 0.9) * 0.03;
            const s = objects.shadow;
            s.material.opacity = s.userData.base * (0.85 - card.position.y * 3);
            s.scale.set(1.3 * Math.abs(Math.cos(card.rotation.y)) + 0.25, 0.5, 1);
        } else if (mode === 'story') {
            story(progress, time);
            const { card, stand, cardShadow, standShadow } = objects;
            cardShadow.position.set(card.position.x, 0, card.position.z);
            cardShadow.scale.set(1.2, 0.6, 1);
            cardShadow.material.opacity = card.visible ? cardShadow.userData.base * clamp01(1 - (card.position.y + 0.1)) : 0;
            standShadow.position.set(stand.position.x, 0.002, stand.position.z + 0.05);
            standShadow.scale.set(1.5, 0.8, 1);
            standShadow.material.opacity = stand.visible ? standShadow.userData.base * seg(progress, 0.8, 0.95) : 0;
            rig.rotation.y = tilt.x * 0.08;
            rig.rotation.x = tilt.y * 0.04;
        } else {
            const o = objects[current];
            swap = Math.min(1, swap + dt / 0.6);
            const s = ease(swap);
            o.scale.setScalar(lerp(0.85, 1, s));
            if (autoSpin) drag += dt * 0.25 * autoSpin;
            o.rotation.y = lerp(-0.9, -0.35, ease(entry)) * sign + drag + tilt.x * 0.2;
            o.rotation.x = current === 'stand' ? 0 : -0.12 + tilt.y * 0.12;
            o.position.y = current === 'stand' ? -0.42 : Math.sin(time * 0.9) * 0.02;
            objects.shadow.scale.set(current === 'stand' ? 1.5 : 1.1, current === 'stand' ? 0.9 : 0.45, 1);
            objects.shadow.material.opacity = objects.shadow.userData.base * (current === 'stand' ? 1 : 0.7);
        }
        renderer.render(scene, camera);
        raf = running ? requestAnimationFrame(frame) : 0;
    };
    const start = () => { if (running) return; running = true; last = performance.now(); raf = requestAnimationFrame(frame); };
    const stop = () => { running = false; cancelAnimationFrame(raf); };
    const io = new IntersectionObserver(([e]) => (e.isIntersecting ? start() : stop()), { rootMargin: '100px 0px' });
    io.observe(container);

    return {
        setProgress: (p) => { progress = p; },
        show,
        dispose: () => { stop(); io.disconnect(); ro.disconnect(); renderer.dispose(); },
    };
}
