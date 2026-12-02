/* ممتازی‌شو motion layer: WebGL aurora, pointer parallax and 3D tilt, magnetic buttons, word reveals,
   counters and scroll progress. No dependencies; everything stops under prefers-reduced-motion. */
(function () {
  'use strict';
  var d = document, w = window;
  var reduce = w.matchMedia && w.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var finePointer = w.matchMedia && w.matchMedia('(hover: hover) and (pointer: fine)').matches;
  var raf = w.requestAnimationFrame || function (f) { return setTimeout(f, 16); };

  // ------------------------------------------------------------ WebGL aurora
  function aurora(canvas) {
    var gl = canvas.getContext('webgl', { antialias: false, alpha: true, premultipliedAlpha: false });
    if (!gl) return;
    var vs = 'attribute vec2 p;void main(){gl_Position=vec4(p,0.,1.);}';
    var fs = [
      'precision mediump float;uniform vec2 r;uniform float t;uniform vec2 m;',
      'vec3 c1=vec3(.141,.314,.663);vec3 c2=vec3(.122,.498,.627);vec3 c3=vec3(.161,.631,.451);vec3 c4=vec3(.031,.09,.224);',
      'float h(vec2 p){return fract(sin(dot(p,vec2(127.1,311.7)))*43758.5453);}',
      'float n(vec2 p){vec2 i=floor(p),f=fract(p);f=f*f*(3.-2.*f);return mix(mix(h(i),h(i+vec2(1,0)),f.x),mix(h(i+vec2(0,1)),h(i+vec2(1,1)),f.x),f.y);}',
      'float fbm(vec2 p){float v=0.,a=.5;for(int i=0;i<5;i++){v+=a*n(p);p*=2.02;a*=.5;}return v;}',
      'void main(){vec2 uv=gl_FragCoord.xy/r;vec2 p=uv*vec2(r.x/r.y,1.)*1.6;',
      'float q=fbm(p+vec2(t*.05,t*.03));float k=fbm(p+q*1.7+vec2(-t*.04,t*.06)+m*.35);',
      'vec3 col=mix(c4,c1,smoothstep(.15,.75,k));col=mix(col,c2,smoothstep(.45,.9,q*k*1.6));',
      'col=mix(col,c3,smoothstep(.55,.95,fbm(p*1.3-t*.03+m*.2)));',
      'float glow=.35/length(uv-(m*.5+.5))*.08;col+=vec3(.3,.9,.7)*glow;',
      'col*=.55+.6*(1.-uv.y*.5);gl_FragColor=vec4(col,1.);}'
    ].join('');
    function sh(type, src) { var s = gl.createShader(type); gl.shaderSource(s, src); gl.compileShader(s); return s; }
    var pr = gl.createProgram();
    gl.attachShader(pr, sh(gl.VERTEX_SHADER, vs)); gl.attachShader(pr, sh(gl.FRAGMENT_SHADER, fs)); gl.linkProgram(pr);
    if (!gl.getProgramParameter(pr, gl.LINK_STATUS)) return;
    gl.useProgram(pr);
    var b = gl.createBuffer(); gl.bindBuffer(gl.ARRAY_BUFFER, b);
    gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 1, -1, -1, 1, 1, 1]), gl.STATIC_DRAW);
    var loc = gl.getAttribLocation(pr, 'p'); gl.enableVertexAttribArray(loc); gl.vertexAttribPointer(loc, 2, gl.FLOAT, false, 0, 0);
    var uR = gl.getUniformLocation(pr, 'r'), uT = gl.getUniformLocation(pr, 't'), uM = gl.getUniformLocation(pr, 'm');
    var mx = 0, my = 0, tx = 0, ty = 0, visible = true, start = performance.now();
    function size() {
      var s = Math.min(1, 900 / Math.max(1, canvas.clientWidth)) * 0.6; // render small, CSS scales it up
      canvas.width = Math.max(2, canvas.clientWidth * s | 0); canvas.height = Math.max(2, canvas.clientHeight * s | 0);
      gl.viewport(0, 0, canvas.width, canvas.height);
    }
    size(); w.addEventListener('resize', size);
    canvas.parentNode.addEventListener('pointermove', function (e) {
      var r = canvas.getBoundingClientRect(); tx = ((e.clientX - r.left) / r.width) * 2 - 1; ty = 1 - ((e.clientY - r.top) / r.height) * 2;
    });
    if ('IntersectionObserver' in w) new IntersectionObserver(function (en) { visible = en[0].isIntersecting; }).observe(canvas);
    canvas.classList.add('is-on');
    (function loop() {
      if (visible) {
        mx += (tx - mx) * 0.04; my += (ty - my) * 0.04;
        gl.uniform2f(uR, canvas.width, canvas.height);
        gl.uniform1f(uT, reduce ? 8 : (performance.now() - start) / 1000);
        gl.uniform2f(uM, mx, my);
        gl.drawArrays(gl.TRIANGLE_STRIP, 0, 4);
      }
      if (!reduce) raf(loop);
    })();
  }
  d.querySelectorAll('canvas.aurora').forEach(aurora);

  // ------------------------------------------------------------ pointer parallax (data-depth)
  var scenes = d.querySelectorAll('[data-parallax]');
  if (finePointer && !reduce) {
    scenes.forEach(function (scene) {
      var layers = scene.querySelectorAll('[data-depth]'), tilt = scene.querySelector('[data-tilt3d]');
      var cx = 0, cy = 0, x = 0, y = 0, running = false;
      function frame() {
        x += (cx - x) * 0.08; y += (cy - y) * 0.08;
        layers.forEach(function (l) { var k = parseFloat(l.getAttribute('data-depth')) || 0; l.style.transform = 'translate3d(' + (x * k * 30) + 'px,' + (y * k * 22) + 'px,0)'; });
        if (tilt) tilt.style.transform = 'rotateY(' + (x * 10) + 'deg) rotateX(' + (-y * 8) + 'deg)';
        if (Math.abs(cx - x) > 0.001 || Math.abs(cy - y) > 0.001) raf(frame); else running = false;
      }
      scene.addEventListener('pointermove', function (e) {
        var r = scene.getBoundingClientRect();
        cx = ((e.clientX - r.left) / r.width) * 2 - 1; cy = ((e.clientY - r.top) / r.height) * 2 - 1;
        if (!running) { running = true; raf(frame); }
      });
      scene.addEventListener('pointerleave', function () { cx = 0; cy = 0; if (!running) { running = true; raf(frame); } });
    });
  }

  // ------------------------------------------------------------ 3D tilt cards with glare + spotlight border
  if (finePointer && !reduce) {
    d.querySelectorAll('.tilt').forEach(function (el) {
      el.addEventListener('pointermove', function (e) {
        var r = el.getBoundingClientRect(), px = (e.clientX - r.left) / r.width, py = (e.clientY - r.top) / r.height;
        el.style.setProperty('--rx', ((0.5 - py) * 10).toFixed(2) + 'deg');
        el.style.setProperty('--ry', ((px - 0.5) * 12).toFixed(2) + 'deg');
        el.style.setProperty('--mx', (px * 100).toFixed(1) + '%');
        el.style.setProperty('--my', (py * 100).toFixed(1) + '%');
        el.classList.add('is-tilting');
      });
      el.addEventListener('pointerleave', function () { el.style.setProperty('--rx', '0deg'); el.style.setProperty('--ry', '0deg'); el.classList.remove('is-tilting'); });
    });
    // magnetic buttons
    d.querySelectorAll('.magnetic').forEach(function (el) {
      el.addEventListener('pointermove', function (e) {
        var r = el.getBoundingClientRect();
        el.style.transform = 'translate(' + ((e.clientX - r.left - r.width / 2) * 0.18) + 'px,' + ((e.clientY - r.top - r.height / 2) * 0.25) + 'px)';
      });
      el.addEventListener('pointerleave', function () { el.style.transform = ''; });
    });
  }

  // ------------------------------------------------------------ word-by-word headings
  d.querySelectorAll('.split').forEach(function (h) {
    if (h.dataset.split) return; h.dataset.split = '1';
    var i = 0;
    (function walk(node) {
      Array.prototype.slice.call(node.childNodes).forEach(function (c) {
        if (c.nodeType === 3) {
          var frag = d.createDocumentFragment();
          c.textContent.split(/(\s+)/).forEach(function (part) {
            if (!part) return;
            if (/^\s+$/.test(part)) { frag.appendChild(d.createTextNode(part)); return; }
            var s = d.createElement('span'); s.className = 'w'; s.style.setProperty('--i', i++); s.textContent = part; frag.appendChild(s);
          });
          node.replaceChild(frag, c);
        } else if (c.nodeType === 1) { walk(c); }
      });
    })(h);
  });

  // ------------------------------------------------------------ in-view: reveals, counters
  var FA = '۰۱۲۳۴۵۶۷۸۹';
  function fa(n) { return String(n).replace(/\d/g, function (x) { return FA[x]; }); }
  function count(el) {
    var to = parseInt(el.getAttribute('data-count'), 10) || 0, t0 = null, dur = 1400;
    if (reduce) { el.textContent = fa(to); return; }
    raf(function step(ts) {
      if (!t0) t0 = ts; var p = Math.min(1, (ts - t0) / dur), e = 1 - Math.pow(1 - p, 3);
      el.textContent = fa(Math.round(to * e)); if (p < 1) raf(step);
    });
  }
  var watch = d.querySelectorAll('.split, [data-count], .stagger');
  if ('IntersectionObserver' in w) {
    var io = new IntersectionObserver(function (en) {
      en.forEach(function (x) {
        if (!x.isIntersecting) return;
        x.target.classList.add('is-in');
        if (x.target.hasAttribute('data-count')) count(x.target);
        io.unobserve(x.target);
      });
    }, { rootMargin: '0px 0px -10% 0px' });
    watch.forEach(function (el) { io.observe(el); });
  } else { watch.forEach(function (el) { el.classList.add('is-in'); if (el.hasAttribute('data-count')) count(el); }); }

  // The hero headline is the first thing people read: reveal it on load, never wait for an observer.
  d.querySelectorAll('.hero .split').forEach(function (h) { setTimeout(function () { h.classList.add('is-in'); }, 80); });
  // Safety net: anything already on screen after load gets revealed even if an observer never fires.
  w.addEventListener('load', function () {
    setTimeout(function () {
      d.querySelectorAll('.split:not(.is-in), .stagger:not(.is-in), [data-count]:not(.is-in)').forEach(function (el) {
        var r = el.getBoundingClientRect();
        if (r.top < w.innerHeight && r.bottom > 0) { el.classList.add('is-in'); if (el.hasAttribute('data-count')) count(el); }
      });
    }, 1200);
  });

  // ------------------------------------------------------------ scroll: progress bar + hero depth
  var bar = d.querySelector('.scroll-progress'), heroCopy = d.querySelector('.hero-copy'), founder = d.querySelector('.founder');
  var ticking = false;
  function onScroll() {
    var y = w.scrollY, h = d.documentElement.scrollHeight - w.innerHeight;
    if (bar) bar.style.transform = 'scaleX(' + (h > 0 ? y / h : 0) + ')';
    if (!reduce && y < 900) {
      if (heroCopy) { heroCopy.style.transform = 'translate3d(0,' + (y * 0.12) + 'px,0)'; heroCopy.style.opacity = String(Math.max(0, 1 - y / 700)); }
      if (founder) founder.style.transform = 'translate3d(0,' + (y * -0.06) + 'px,0) scale(' + (1 + y * 0.00012) + ')';
    }
    ticking = false;
  }
  w.addEventListener('scroll', function () { if (!ticking) { ticking = true; raf(onScroll); } }, { passive: true });
  onScroll();
})();
