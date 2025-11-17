// Fondo de “nodos + líneas” simple y eficiente (sin librerías)
const canvas = document.getElementById('bg-net');
if (canvas) {
  const ctx = canvas.getContext('2d');
  let w, h, dpr, particles;

  const BRAND = 'rgba(5,179,22,';
  const LINK_R = 120;     // distancia máxima para conectar
  const N = 60;           // cantidad de nodos

  function resize() {
    dpr = window.devicePixelRatio || 1;
    w = canvas.clientWidth;
    h = canvas.clientHeight;
    canvas.width = w * dpr;
    canvas.height = h * dpr;
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
  }

  function init() {
    particles = Array.from({ length: N }).map(() => ({
      x: Math.random() * w,
      y: Math.random() * h,
      vx: (Math.random() - 0.5) * 0.6,
      vy: (Math.random() - 0.5) * 0.6,
      r: 1.2 + Math.random() * 1.6
    }));
  }

  function step() {
    ctx.clearRect(0, 0, w, h);

    // líneas
    for (let i = 0; i < N; i++) {
      const p = particles[i];
      for (let j = i + 1; j < N; j++) {
        const q = particles[j];
        const dx = p.x - q.x, dy = p.y - q.y;
        const dist = Math.hypot(dx, dy);
        if (dist < LINK_R) {
          const alpha = 0.25 * (1 - dist / LINK_R);
          ctx.strokeStyle = `${BRAND}${alpha})`;
          ctx.lineWidth = 1;
          ctx.beginPath();
          ctx.moveTo(p.x, p.y);
          ctx.lineTo(q.x, q.y);
          ctx.stroke();
        }
      }
    }

    // nodos
    for (let i = 0; i < N; i++) {
      const p = particles[i];
      p.x += p.vx; p.y += p.vy;
      if (p.x < 0 || p.x > w) p.vx *= -1;
      if (p.y < 0 || p.y > h) p.vy *= -1;

      const grd = ctx.createRadialGradient(p.x, p.y, 0, p.x, p.y, 6);
      grd.addColorStop(0, `${BRAND}.9)`);
      grd.addColorStop(1, `${BRAND}0)`);
      ctx.fillStyle = grd;
      ctx.beginPath();
      ctx.arc(p.x, p.y, p.r + 2, 0, Math.PI * 2);
      ctx.fill();

      ctx.fillStyle = '#9EFBC0'; // puntito claro
      ctx.beginPath();
      ctx.arc(p.x, p.y, 1, 0, Math.PI * 2);
      ctx.fill();
    }

    requestAnimationFrame(step);
  }

  window.addEventListener('resize', () => { resize(); init(); });
  resize(); init(); step();
}
