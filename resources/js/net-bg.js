export function startNet(canvas) {
  if (!canvas) return;
  const ctx = canvas.getContext('2d');
  let w, h, pts = [];

  function resize() {
    w = canvas.width = canvas.offsetWidth;
    h = canvas.height = canvas.offsetHeight;
    const n = Math.max(12, Math.round((w*h)/28000));
    pts = Array.from({length:n}, () => ({
      x: Math.random()*w, y: Math.random()*h,
      vx:(Math.random()-.5)*.35, vy:(Math.random()-.5)*.35
    }));
  }

  function frame() {
    ctx.clearRect(0,0,w,h);
    // puntos
    ctx.fillStyle = 'rgba(16,185,129,.9)';
    for (const p of pts) {
      p.x+=p.vx; p.y+=p.vy;
      if (p.x<0||p.x>w) p.vx*=-1;
      if (p.y<0||p.y>h) p.vy*=-1;
      ctx.fillRect(p.x, p.y, 2, 2);
    }
    // líneas
    for (let i=0;i<pts.length;i++){
      for (let j=i+1;j<pts.length;j++){
        const dx=pts[i].x-pts[j].x, dy=pts[i].y-pts[j].y;
        const d=dx*dx+dy*dy;
        if (d<9000){
          ctx.globalAlpha = 1 - d/9000;
          ctx.strokeStyle = 'rgba(16,185,129,.25)';
          ctx.beginPath(); ctx.moveTo(pts[i].x,pts[i].y); ctx.lineTo(pts[j].x,pts[j].y); ctx.stroke();
          ctx.globalAlpha = 1;
        }
      }
    }
    requestAnimationFrame(frame);
  }

  window.addEventListener('resize', resize);
  resize(); frame();
}
