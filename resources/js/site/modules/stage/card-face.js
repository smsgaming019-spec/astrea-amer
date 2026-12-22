// Draws the ASTREA card faces (front and back, black or white) onto a canvas texture.
import * as THREE from 'three';

export function cardFace(back, white = false) {
  const W = 1712, H = 1080, cv = document.createElement('canvas'); cv.width = W; cv.height = H;
  const g = cv.getContext('2d');
  const bg = white ? '#f4f1ec' : '#1b1819', fg = white ? '#231F20' : '#f4efe6';
  g.fillStyle = bg; g.fillRect(0, 0, W, H);
  const img = g.getImageData(0, 0, W, H);
  for (let p = 0; p < img.data.length; p += 4) { const n = (Math.random() - .5) * 8; img.data[p] += n; img.data[p + 1] += n; img.data[p + 2] += n; }
  g.putImageData(img, 0, 0);
  const tex = new THREE.CanvasTexture(cv); tex.colorSpace = THREE.SRGBColorSpace; tex.anisotropy = 8;
  const logo = new Image();
  logo.onload = () => {
    if (back) {
      const s = 520; g.drawImage(logo, W / 2 - s * 0.52, H / 2 - s * 0.5, s * 1.04, s);
    } else {
      g.drawImage(logo, 110, 100, 300, 290);
      g.lineWidth = 16; g.strokeStyle = '#d9352b'; g.lineCap = 'round';
      for (let k = 0; k < 3; k++) { g.beginPath(); g.arc(150, 640, 40 + k * 38, -0.9, 0.9); g.stroke(); }
      g.fillStyle = fg; g.font = '700 92px Inter, Arial, sans-serif'; g.fillText('TAP ME', 110, 840);
      g.font = '500 44px Inter, Arial, sans-serif'; g.fillStyle = '#a39d94'; g.fillText('NFC', 112, 910);
      g.fillStyle = fg; g.fillRect(W / 2 + 40, 200, 4, 680);
      g.font = '600 40px Inter, Arial, sans-serif'; g.fillText('OR', W / 2 + 14, 560);
      g.fillStyle = white ? '#ffffff' : '#f7f4ee'; g.beginPath(); g.roundRect(1060, 170, 520, 520, 26); g.fill();
      if (white) { g.strokeStyle = '#d8d2c8'; g.lineWidth = 4; g.stroke(); }
      g.fillStyle = '#1b1819';
      const n = 21, cell = 440 / n;
      for (let y = 0; y < n; y++) for (let x = 0; x < n; x++) {
        const fx = x % (n - 7), fy = y % (n - 7);
        const inF = (x < 7 && y < 7) || (x >= n - 7 && y < 7) || (x < 7 && y >= n - 7);
        const on = inF ? (fx === 0 || fx === 6 || fy === 0 || fy === 6 || (fx >= 2 && fx <= 4 && fy >= 2 && fy <= 4)) : ((x * 7 + y * 13 + x * y) % 3 === 0);
        if (on) g.fillRect(1100 + x * cell, 210 + y * cell, cell + .5, cell + .5);
      }
      g.fillStyle = fg; g.font = '700 70px Inter, Arial, sans-serif'; g.fillText('SCAN ME', 1155, 830);
    }
    tex.needsUpdate = true;
  };
  logo.src = back ? '/brand/astrea-logo-gold.svg' : (white ? '/brand/astrea-logo-ink.svg' : '/brand/astrea-logo.svg');
  return tex;
}
