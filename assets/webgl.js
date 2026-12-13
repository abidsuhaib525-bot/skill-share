/* ============================================================
   Hero field — a hand-written WebGL shader, no library.
   Slow mint ink drifting on white paper. Pauses offscreen,
   renders once when the user prefers reduced motion.
   ============================================================ */
(() => {
  const canvas = document.getElementById('gl');
  if (!canvas) return;

  const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  const gl = canvas.getContext('webgl2', { antialias: false, alpha: true, premultipliedAlpha: false })
          || canvas.getContext('webgl', { antialias: false, alpha: true, premultipliedAlpha: false });

  if (!gl) {
    canvas.style.display = 'none';
    return;
  }

  const VERT = `
    attribute vec2 a_pos;
    void main() { gl_Position = vec4(a_pos, 0.0, 1.0); }
  `;

  const FRAG = `
    precision highp float;

    uniform vec2  u_res;
    uniform float u_time;
    uniform vec2  u_mouse;
    uniform float u_scroll;

    float hash(vec2 p) {
      return fract(sin(dot(p, vec2(127.1, 311.7))) * 43758.5453123);
    }

    float noise(vec2 p) {
      vec2 i = floor(p);
      vec2 f = fract(p);
      vec2 u = f * f * (3.0 - 2.0 * f);
      return mix(mix(hash(i + vec2(0.0, 0.0)), hash(i + vec2(1.0, 0.0)), u.x),
                 mix(hash(i + vec2(0.0, 1.0)), hash(i + vec2(1.0, 1.0)), u.x), u.y);
    }

    float fbm(vec2 p) {
      float v = 0.0;
      float a = 0.55;
      for (int i = 0; i < 5; i++) {
        v += a * noise(p);
        p = p * 2.03 + vec2(17.0, 9.0);
        a *= 0.5;
      }
      return v;
    }

    void main() {
      vec2 uv = gl_FragCoord.xy / u_res;
      vec2 p  = (gl_FragCoord.xy - 0.5 * u_res) / min(u_res.x, u_res.y);

      float t = u_time * 0.045;

      // domain warp: two slow fields bending each other
      vec2 q = vec2(fbm(p * 1.6 + vec2(0.0, t)),
                    fbm(p * 1.6 + vec2(5.2, -t)));
      vec2 r = vec2(fbm(p * 2.4 + 3.0 * q + vec2(1.7, 9.2) + 0.35 * t),
                    fbm(p * 2.4 + 3.0 * q + vec2(8.3, 2.8) - 0.28 * t));
      float f = fbm(p * 2.2 + 2.0 * r);

      // paper -> mint wash
      vec3 paper = vec3(1.0, 1.0, 1.0);
      vec3 mint  = vec3(0.42, 1.00, 0.66);
      vec3 deep  = vec3(0.05, 0.72, 0.42);

      float wash = smoothstep(0.30, 0.92, f + 0.14 * r.x);
      vec3 col = mix(paper, mint, wash * 0.42);
      col = mix(col, deep, smoothstep(0.62, 1.0, f) * 0.16);

      // pointer light
      vec2 m = (u_mouse - 0.5) * vec2(u_res.x / u_res.y, 1.0);
      float d = length(p - m * 1.15);
      col += vec3(0.02, 0.30, 0.16) * smoothstep(0.95, 0.0, d) * 0.22;

      // vignette to white so edges blend into the page
      float vig = smoothstep(0.30, 1.25, length(p * vec2(0.85, 1.0)));
      col = mix(col, paper, vig * 0.85);

      // top fade
      col = mix(col, paper, smoothstep(0.55, 1.0, uv.y) * 0.55);

      // film grain
      float g = hash(gl_FragCoord.xy + u_time) - 0.5;
      col += g * 0.018;

      // scroll parallax dim
      col = mix(col, paper, clamp(u_scroll * 0.35, 0.0, 0.55));

      gl_FragColor = vec4(col, 1.0);
    }
  `;

  const compile = (type, src) => {
    const sh = gl.createShader(type);
    gl.shaderSource(sh, src);
    gl.compileShader(sh);
    if (!gl.getShaderParameter(sh, gl.COMPILE_STATUS)) {
      console.warn('shader: ' + gl.getShaderInfoLog(sh));
      return null;
    }
    return sh;
  };

  const vs = compile(gl.VERTEX_SHADER, VERT);
  const fs = compile(gl.FRAGMENT_SHADER, FRAG);
  if (!vs || !fs) {
    canvas.style.display = 'none';
    return;
  }

  const program = gl.createProgram();
  gl.attachShader(program, vs);
  gl.attachShader(program, fs);
  gl.linkProgram(program);
  if (!gl.getProgramParameter(program, gl.LINK_STATUS)) {
    canvas.style.display = 'none';
    return;
  }
  gl.useProgram(program);

  const buffer = gl.createBuffer();
  gl.bindBuffer(gl.ARRAY_BUFFER, buffer);
  gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 3, -1, -1, 3]), gl.STATIC_DRAW);

  const loc = gl.getAttribLocation(program, 'a_pos');
  gl.enableVertexAttribArray(loc);
  gl.vertexAttribPointer(loc, 2, gl.FLOAT, false, 0, 0);

  const uRes = gl.getUniformLocation(program, 'u_res');
  const uTime = gl.getUniformLocation(program, 'u_time');
  const uMouse = gl.getUniformLocation(program, 'u_mouse');
  const uScroll = gl.getUniformLocation(program, 'u_scroll');

  let dpr = 1;
  let width = 0;
  let height = 0;

  const resize = () => {
    const rect = canvas.getBoundingClientRect();

    // keep the fragment count sane: a tall phone hero would otherwise
    // ask for >1.3M pixels of fBm per frame
    const budget = 900 * 900;
    const area = Math.max(1, rect.width * rect.height);
    const cap = Math.sqrt(budget / area);
    dpr = Math.min(window.devicePixelRatio || 1, 1.75, Math.max(0.6, cap));

    width = Math.max(1, Math.round(rect.width * dpr));
    height = Math.max(1, Math.round(rect.height * dpr));
    if (canvas.width === width && canvas.height === height) return;
    canvas.width = width;
    canvas.height = height;
    gl.viewport(0, 0, width, height);
    gl.uniform2f(uRes, width, height);
  };

  const mouse = { x: 0.5, y: 0.5, tx: 0.5, ty: 0.5 };
  const state = { scroll: 0, tscroll: 0, time: 0 };

  window.addEventListener('pointermove', (e) => {
    mouse.tx = e.clientX / window.innerWidth;
    mouse.ty = 1 - e.clientY / window.innerHeight;
  }, { passive: true });

  window.addEventListener('scroll', () => {
    state.tscroll = Math.min(1, window.scrollY / Math.max(1, window.innerHeight));
  }, { passive: true });

  let visible = true;
  const io = new IntersectionObserver(([entry]) => { visible = entry.isIntersecting; }, { threshold: 0 });
  io.observe(canvas);

  const draw = (now) => {
    state.time = now * 0.001;
    mouse.x += (mouse.tx - mouse.x) * 0.06;
    mouse.y += (mouse.ty - mouse.y) * 0.06;
    state.scroll += (state.tscroll - state.scroll) * 0.08;

    gl.uniform1f(uTime, state.time);
    gl.uniform2f(uMouse, mouse.x, mouse.y);
    gl.uniform1f(uScroll, state.scroll);
    gl.drawArrays(gl.TRIANGLES, 0, 3);
  };

  const loop = (now) => {
    if (visible) draw(now);
    requestAnimationFrame(loop);
  };

  resize();

  if (reduced) {
    // one static frame, no loop
    width = 0;
    resize();
    draw(1200);
    return;
  }

  window.addEventListener('resize', resize);
  requestAnimationFrame(loop);
})();