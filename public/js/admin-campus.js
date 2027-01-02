(() => {
  const shell = document.querySelector('.ev-admin');
  if (!shell) return;
  const sidebar = shell.querySelector('#sidebar');
  const menu = shell.querySelector('[data-studio-menu]');
  const close = sidebar.querySelector('[data-close-sidebar]');
  const shade = shell.querySelector('.studio-backdrop');
  const mobile = matchMedia('(max-width:900px)');
  const current = sidebar.querySelector('[aria-current=page]');
  if (current) current.scrollIntoView({block:'nearest', behavior:'instant'});
  const setOpen = (open, restore = true) => {
    sidebar.classList.toggle('open', open);
    shell.querySelector('.workspace-main').inert = open;
    shade.hidden = !open;
    menu.setAttribute('aria-expanded', String(open));
    if (open) close.focus();
    else if (restore) menu.focus();
  };
  menu.addEventListener('click', () => setOpen(true));
  shade.addEventListener('click', () => setOpen(false));
  close.addEventListener('click', () => setOpen(false));
  mobile.addEventListener('change', () => setOpen(false, false));
  sidebar.addEventListener('click', e => {
    if (mobile.matches && e.target.closest('a')) setOpen(false);
  });
  const dismiss = target => {
    shell.querySelectorAll('[data-disclosure][open]').forEach(item => {
      if (!item.contains(target)) item.open = false;
    });
  };
  document.addEventListener('click', event => dismiss(event.target));
  document.addEventListener('focusin', event => dismiss(event.target));
  document.addEventListener('keydown', e => {
    if (sidebar.classList.contains('open')) {
      if (e.key === 'Escape') setOpen(false);
      if (e.key !== 'Tab') return;
      const links = sidebar.querySelectorAll('a,button');
      const last = links[links.length - 1], first = links[0];
      if (e.shiftKey && document.activeElement === first) {
        e.preventDefault();
        last.focus();
      } else if (!e.shiftKey && document.activeElement === last) {
        e.preventDefault();
        first.focus();
      }
    } else if (e.key === 'Escape') {
      const item = shell.querySelector('[data-disclosure][open]');
      if (item) {
        item.open = false;
        item.querySelector('summary').focus();
      }
    }
  });

  shell.querySelector('.ev-filters > select[name=type]')?.addEventListener('change', e => e.target.form.requestSubmit());

  function svgNode(name, attrs) {
    const node = document.createElementNS('http://www.w3.org/2000/svg', name);
    Object.entries(attrs).forEach(([key, value]) => node.setAttribute(key, value));
    return node;
  }

  function drawLine(svg, values, max, height, color, gradient) {
    const dx = 100 / (values.length - 1);
    const y = values.map(v => height * (1 - v / max));
    let d = 'M0 ' + y[0];
    for (let i = 1; i < y.length; i++) {
      const mid = dx * (i - .5);
      d += ' C' + [mid, y[i-1], mid, y[i], dx*i, y[i]].join(' ');
    }
    if (gradient) {
      const fade = svgNode('linearGradient', {id:gradient, x1:0, y1:0, x2:0, y2:1});
      fade.append(svgNode('stop', {offset:0, 'stop-color':color, 'stop-opacity':.21}),
                  svgNode('stop', {offset:1, 'stop-color':color, 'stop-opacity':0}));
      svg.append(fade, svgNode('path', {d:d+' L100 '+height+' H0 Z', fill:'url(#'+gradient+')'}));
    }
    svg.append(svgNode('path', {d, fill:'none', stroke:color, 'stroke-width':height === 100 ? 2.8 : 2,
      'vector-effect':'non-scaling-stroke', 'stroke-linejoin':'round'}));
  }

  shell.querySelectorAll('.ev-spark').forEach((svg, i) => {
    const values = svg.dataset.points.split(',').map(Number);
    drawLine(svg, values, Math.max(1, ...values), 36, 'currentColor', 'ev-spark-'+i);
  });

  // The server-rendered table remains available without JS and supplies all chart values.
  const panel = shell.querySelector('[data-trends]');
  if (!panel) return;
  const plot = panel.querySelector('.ev-plot');
  const table = panel.querySelector('#activity-data');
  const period = panel.querySelector('[data-period]');
  const toggle = panel.querySelector('[data-data-toggle]');
  const tableLabel = toggle.textContent;
  const rows = Array.from(table.querySelectorAll('tbody tr'));
  const names = Array.from(table.querySelectorAll('thead th')).slice(1).map(th => th.textContent);
  const colors = ['var(--ev-green)', 'var(--ev-gold)'];
  const make = (tag, cls, text) => {
    const node = document.createElement(tag);
    if (cls) node.className = cls;
    if (text !== undefined) node.textContent = text;
    return node;
  };

  function render() {
    const count = Number(period.value);
    rows.forEach((tr, i) => tr.hidden = i < rows.length - count);
    const data = rows.slice(-count).map(row => ({
      label:row.dataset.label, month:row.cells[0].textContent,
      values:[Number(row.cells[1].textContent), Number(row.cells[2].textContent)]
    }));
    plot.replaceChildren();
    const largest = Math.max(1, ...data.flatMap(d => d.values));
    const base = 10 ** Math.max(0, Math.floor(Math.log10(largest / 4)));
    // Use quarter steps within a decade, with integral labels even for small counts.
    const unit = Math.max(1, Math.round(base / 4));
    const step = Math.ceil(largest / (4 * unit)) * unit;
    const max = step * 4;
    for (let n = 0; n <= 4; n++) {
      const line = make('div','ev-rule');
      line.style.bottom = (n * 25) + '%';
      line.append(make('small', '', n * step));
      plot.append(line);
    }
    const svg = svgNode('svg', {viewBox:'0 0 100 100', preserveAspectRatio:'none', 'aria-hidden':true});
    colors.forEach((color, j) => drawLine(svg, data.map(d => d.values[j]), max, 100, color, j === 0 ? 'ev-chart-fill' : null));
    plot.append(svg);
    const tip = make('div','ev-tooltip');
    tip.hidden = true;
    tip.dir = document.documentElement.dir;
    tip.setAttribute('aria-hidden', 'true');
    plot.append(tip);
    const interval = 100 / (count - 1);
    data.forEach(({label, month, values}, i) => {
      const x = interval * i;
      const tick = make('span','ev-label',label);
      tick.style.left = x + '%';
      const hit = make('button','ev-point');
      hit.type = 'button';
      const left = Math.max(x - interval/2, 0);
      const width = Math.min(100, x + interval/2) - left;
      hit.style.left = left + '%';
      hit.style.width = width + '%';
      hit.style.setProperty('--x', ((x-left)/width * 100) + '%');
      hit.setAttribute('aria-label', [month,...names.map((name,j) => name+' '+values[j])].join(', '));
      values.forEach((value, j) => {
        const marker = make('i');
        marker.style.left = 'var(--x)';
        marker.style.bottom = (100 * value / max) + '%';
        marker.style.background = colors[j];
        hit.append(marker);
      });
      const show = () => {
        tip.replaceChildren(make('strong','',month));
        names.forEach((name, j) => {
          const line = make('span','',name);
          line.append(make('b','',values[j]));
          tip.append(line);
        });
        tip.hidden = false;
        tip.style.left = Math.max(0, Math.min(plot.clientWidth - tip.offsetWidth, x/100*plot.clientWidth - tip.offsetWidth/2))+'px';
      };
      hit.addEventListener('focus', show);
      hit.addEventListener('pointerenter', show);
      hit.addEventListener('blur', () => tip.hidden = true);
      hit.addEventListener('pointerleave', () => tip.hidden = true);
      hit.addEventListener('keydown', e => { if (e.key === 'Escape') tip.hidden = true; });
      plot.append(tick,hit);
    });
    fitLabels();
  }

  function fitLabels() {
    const ticks = plot.querySelectorAll('.ev-label');
    const capacity = Math.max(2, Math.floor(plot.clientWidth / 54) + 1);
    const stride = Math.ceil((ticks.length - 1) / (capacity - 1));
    ticks.forEach((tick, i) => {
      const last = ticks.length - 1;
      tick.hidden = i !== last && (i % stride !== 0 || (last - i) * plot.clientWidth / last < 43);
    });
  }
  plot.hidden = period.hidden = toggle.hidden = false;
  table.hidden = true;
  render();
  period.addEventListener('change', render);
  toggle.addEventListener('click', () => {
    table.hidden = !table.hidden;
    plot.hidden = !table.hidden;
    toggle.textContent = table.hidden ? tableLabel : toggle.dataset.chartLabel;
    toggle.setAttribute('aria-expanded', String(!table.hidden));
    if (table.hidden) fitLabels();
  });
  if ('ResizeObserver' in window) new ResizeObserver(fitLabels).observe(plot);
})();
