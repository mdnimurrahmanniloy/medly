// The moving petals on the landing page.
// They are drawn by the graphics card (WebGL). If that is not available, or the
// visitor asked for less motion, a still picture is shown instead.
(function () {
    // Shows the still picture instead.
    function still() { canvas.parentNode.classList.add('m-art'); }

    var canvas = document.querySelector('[data-petals]');
    if (!canvas) return;
    if (matchMedia('(prefers-reduced-motion: reduce)').matches) return still();

    var gl = canvas.getContext('webgl', { antialias: false, powerPreference: 'low-power' });
    if (!gl) return still();

    var vertex = 'attribute vec2 p;void main(){gl_Position=vec4(p,0.,1.);}';
    var fragment = [
        'precision highp float;',
        'uniform vec2 size;uniform float time,open,dark;uniform vec2 lean;',
        // Turns brightness into the stone and blue colours (light or dark).
        'vec3 mix5(float v,vec3 a,vec3 b,vec3 c,vec3 d,vec3 e,vec4 k){',
        ' vec3 o=mix(a,b,clamp(v/k.x,0.,1.));o=mix(o,c,clamp((v-k.x)/(k.y-k.x),0.,1.));',
        ' o=mix(o,d,clamp((v-k.y)/(k.z-k.y),0.,1.));return mix(o,e,clamp((v-k.z)/(1.-k.z),0.,1.));}',
        'float ease(float x){x=clamp(x,0.,1.);return 1.-pow(1.-x,3.);}',
        'void main(){',
        ' vec2 q=vec2(gl_FragCoord.x,size.y-gl_FragCoord.y)/size.y;',
        ' float w=size.x/size.y;float s0=max(1.,w);',
        ' vec2 c=vec2(w*.60,1.12*1.);vec2 r=(q-c)/mix(1.,s0,.55);',
        ' float a=atan(r.y,r.x),d=length(r);',
        ' float v=.80-.10*q.y;',
        ' for(int i=0;i<11;i++){',
        '  float f=float(i);float slot=mod(f*5.,11.)/10.;',
        '  float o=ease(open*1.55-f*.05);',
        '  float t=mix(-1.57,-2.75+2.35*slot,o)+(.020*sin(time*.42+f*1.7)+lean.x*.05*(.4+slot))*o;',
        '  float L=(1.28-.045*f+.05*fract(sin(f*12.9)*43.7))*mix(.42,1.,o)*(1.+.012*sin(time*.33+f*2.1)+lean.y*.015);',
        '  float wd=(.375+.04*fract(sin(f*7.3)*91.1))*mix(.45,1.,o);',
        '  float u=(a-t+.18*sin(d*2.2+f+time*.16))/wd;float au=abs(u);float cu=min(au,.995);',
        '  float root=sqrt(1.-cu*cu);float edge=L*root*(1.-.10*cu);',
        '  float slope=L*(cu/root*(1.-.10*cu)+.10*root)/(wd*max(d,.05));',
        '  float s=(edge-d)/sqrt(1.+slope*slope)-max(au-.995,0.)*wd*d;',
        '  float m=smoothstep(-.0012,.0012,s);',
        '  v*=1.-.21*(1.-m)*smoothstep(-.11,.0,s);',
        '  float g=clamp(d/L,0.,1.);float k=1.-g;',
        '  float tone=.50+.40*pow(g,1.5)+.13*u*(1.-g*.4)-.10*exp(-(u*u)/.01)*k+.022*sin(u*46.+3.*g)*pow(k,.6)+.10*exp(-(s*s)/.0002);',
        '  v=mix(v,tone,m);',
        ' }',
        ' v=clamp(v,0.,1.);',
        ' vec3 L5=mix5(v,vec3(.373,.486,.588),vec3(.545,.643,.722),vec3(.745,.792,.827),vec3(.882,.875,.863),vec3(.969,.957,.941),vec4(.35,.6,.8,0.));',
        ' vec3 D5=mix5(v,vec3(.063,.110,.157),vec3(.122,.204,.282),vec3(.192,.314,.420),vec3(.337,.463,.561),vec3(.663,.729,.776),vec4(.4,.65,.85,0.));',
        ' float n=fract(sin(dot(gl_FragCoord.xy,vec2(12.9898,78.233)))*43758.5453)-.5;',
        ' gl_FragColor=vec4(mix(L5,D5,dark)+n*.012,1.);}'
    ].join('\n');

    function shader(type, source) {
        var s = gl.createShader(type);
        gl.shaderSource(s, source);
        gl.compileShader(s);
        return s;
    }
    var program = gl.createProgram();
    gl.attachShader(program, shader(gl.VERTEX_SHADER, vertex));
    gl.attachShader(program, shader(gl.FRAGMENT_SHADER, fragment));
    gl.linkProgram(program);
    if (!gl.getProgramParameter(program, gl.LINK_STATUS)) return still();
    gl.useProgram(program);

    gl.bindBuffer(gl.ARRAY_BUFFER, gl.createBuffer());
    gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 3, -1, -1, 3]), gl.STATIC_DRAW);
    var place = gl.getAttribLocation(program, 'p');
    gl.enableVertexAttribArray(place);
    gl.vertexAttribPointer(place, 2, gl.FLOAT, false, 0, 0);

    var at = {};
    ['size', 'time', 'open', 'dark', 'lean'].forEach(function (n) { at[n] = gl.getUniformLocation(program, n); });

    var visible = true, started = null, last = 0, dark = isDark(), lean = [0, 0], aim = [0, 0];

    function isDark() { return document.documentElement.dataset.theme === 'dark' ? 1 : 0; }

    function resize() {
        var scale = Math.min(window.devicePixelRatio || 1, 1.5);
        canvas.width = Math.max(1, Math.round(canvas.clientWidth * scale));
        canvas.height = Math.max(1, Math.round(canvas.clientHeight * scale));
        gl.viewport(0, 0, canvas.width, canvas.height);
    }

    function draw(now) {
        requestAnimationFrame(draw);
        if (!visible) return;
        if (started === null) { started = now; canvas.style.opacity = 1; }
        var seconds = (now - started) / 1000;
        // Full speed while the flower opens, then 30 pictures a second to save battery.
        if (seconds > 4 && now - last < 32) return;
        last = now;
        dark += (isDark() - dark) * .12;
        lean[0] += (aim[0] - lean[0]) * .04;
        lean[1] += (aim[1] - lean[1]) * .04;
        gl.uniform2f(at.size, canvas.width, canvas.height);
        gl.uniform1f(at.time, seconds);
        gl.uniform1f(at.open, Math.min(1, seconds / 3.2));
        gl.uniform1f(at.dark, dark);
        gl.uniform2f(at.lean, lean[0], lean[1]);
        gl.drawArrays(gl.TRIANGLES, 0, 3);
    }

    new ResizeObserver(resize).observe(canvas);
    new IntersectionObserver(function (e) { visible = e[0].isIntersecting; }).observe(canvas);
    // The petals lean a little towards the mouse.
    window.addEventListener('pointermove', function (e) {
        aim[0] = e.clientX / innerWidth * 2 - 1;
        aim[1] = 1 - e.clientY / innerHeight * 2;
    }, { passive: true });
    resize();
    requestAnimationFrame(draw);
})();
