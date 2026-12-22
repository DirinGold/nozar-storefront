/* Gold-rate board and price calculator (markup: inc/gold.php). Display only. */
(function () {
	'use strict';
	var DAY = 86400000, POLL = 120000;
	var nf = new Intl.NumberFormat('fa-IR', { maximumFractionDigits: 0 });
	function fa(n) { return nf.format(Math.round(n)); }
	function dec(n, d) { return new Intl.NumberFormat('fa-IR', { maximumFractionDigits: d }).format(n); }
	function dateFmt(o) { o.timeZone = 'Asia/Tehran'; return new Intl.DateTimeFormat('fa-IR-u-ca-persian', o); }
	var fDay = dateFmt({ day: 'numeric', month: 'long' }), fFull = dateFmt({ weekday: 'long', day: 'numeric', month: 'long' }), fTime = dateFmt({ hour: '2-digit', minute: '2-digit', hourCycle: 'h23' });
	/* Noon in Tehran, so the calendar day never shifts. */
	function dayTs(ymd) { return Date.parse(ymd + 'T12:00:00+03:30'); }
	function json(id) { var e = document.getElementById(id); return e ? JSON.parse(e.textContent) : null; }
	function change(now, before) {
		var d = now - before, p = Math.abs(d / before * 100);
		return { d: d, dir: d > 0 ? 'up' : d < 0 ? 'down' : 'flat', arrow: d > 0 ? '▲' : d < 0 ? '▼' : '', pct: dec(p, 2) + '٪' };
	}
	/* Keeps the rate fresh even when the page came from a cache. */
	function live(root, onData) {
		var api = root.getAttribute('data-api');
		if (!api) { return; }
		function get() {
			if (document.hidden) { return; }
			fetch(api + (api.indexOf('?') < 0 ? '?' : '&') + '_=' + Date.now(), { credentials: 'omit' })
				.then(function (r) { if (!r.ok) { throw new Error(r.status); } return r.json(); })
				.then(function (d) { onData(d, true); })
				.catch(function () { onData(null, false); });
		}
		get();
		setInterval(get, POLL);
		document.addEventListener('visibilitychange', get);
	}

	/* ------------------------------------------------------------------ board */
	function board(root) {
		var data = json('nz-gold-data'), range = 0, rows = 7, pts = [], hover = -1;
		function $(k) { return root.querySelector('[data-g="' + k + '"]'); }
		function set(k, v) { $(k).textContent = v; }
		var box = $('chart'), svg = box.querySelector('svg'), tip = box.querySelector('.nz-g-tip'), empty = box.querySelector('.nz-g-empty');

		function days() { return data.days.map(function (d) { return { day: d[0], t: dayTs(d[0]), hi: d[2], lo: d[3], v: d[4] }; }); }
		function todayTicks() {
			var start = Date.parse(data.today + 'T00:00:00+03:30');
			var p = data.ticks.filter(function (t) { return t[0] * 1000 >= start; }).map(function (t) { return { t: t[0] * 1000, v: t[1] }; });
			if (data.rate && data.at && p.length && data.at * 1000 > p[p.length - 1].t) { p.push({ t: data.at * 1000, v: data.rate }); }
			return p;
		}
		function points(r) {
			if (r === 1) { return todayTicks(); }
			var from = dayTs(data.today) - (r - 1) * DAY - DAY / 2;
			return days().filter(function (d) { return d.t >= from; });
		}

		function text() {
			var all = days(), today = null, prev = null;
			all.forEach(function (d) { if (d.day === data.today) { today = d; } else if (d.day < data.today) { prev = d; } });
			var now = data.rate;
			set('rate', now ? fa(now) : '—');
			set('time', now ? 'به‌روزرسانی ساعت ' + fTime.format(data.at * 1000) : 'نرخ لحظه‌ای فعلاً در دسترس نیست');
			root.classList.toggle('is-off', !now);
			set('today', now ? fa(now) : today ? fa(today.v) : '—');
			set('prev', prev ? fa(prev.v) : '—');
			set('prev-label', prev && dayTs(data.today) - prev.t > DAY * 1.5 ? fDay.format(prev.t) : 'دیروز');
			set('low', today ? fa(now ? Math.min(today.lo, now) : today.lo) : now ? fa(now) : '—');
			set('high', today ? fa(now ? Math.max(today.hi, now) : today.hi) : now ? fa(now) : '—');
			var el = $('delta');
			el.hidden = !(now && prev);
			if (now && prev) {
				var c = change(now, prev.v);
				el.className = 'nz-g-delta is-' + c.dir;
				el.textContent = c.d ? c.arrow + ' ' + fa(Math.abs(c.d)) + ' تومان (' + c.pct + ') ' + (c.d > 0 ? 'بالاتر' : 'پایین‌تر') + ' از ' + $('prev-label').textContent : 'بدون تغییر نسبت به ' + $('prev-label').textContent;
			}
			set('k24', now ? fa(now * 24 / 18) : '—');
			set('mesghal', now ? fa(now * 4.3318) : '—'); /* 4.6083 g × 705/750 */
			set('g5', now ? fa(now * 5) : '—');
			set('g10', now ? fa(now * 10) : '—');

			var body = $('rows');
			body.textContent = '';
			var list = all.slice().reverse();
			list.slice(0, rows).forEach(function (d, i) {
				var tr = document.createElement('tr'), before = list[i + 1], c = before ? change(d.v, before.v) : null;
				var cells = [d.day === data.today ? 'امروز' : fDay.format(d.t), fa(d.v), c ? (c.d ? c.arrow + ' ' + c.pct : '۰٪') : '—', fa(d.lo), fa(d.hi)];
				cells.forEach(function (v, k) {
					var td = document.createElement(k ? 'td' : 'th');
					if (!k) { td.scope = 'row'; }
					if (k === 2 && c) { td.className = 'is-' + c.dir; }
					td.textContent = v;
					tr.appendChild(td);
				});
				body.appendChild(tr);
			});
			if (!list.length) { body.innerHTML = '<tr><td colspan="5">ثبت نرخ‌ها از امروز شروع می‌شود.</td></tr>'; }
			$('more').hidden = list.length <= rows;
		}

		function step(span) {
			var raw = span / 3, m = Math.pow(10, Math.floor(Math.log10(raw))), n = raw / m;
			return (n <= 1 ? 1 : n <= 2 ? 2 : n <= 5 ? 5 : 10) * m;
		}
		var geo = null;
		function draw() {
			pts = points(range);
			hover = -1; tip.hidden = true;
			var ok = pts.length > 1;
			empty.hidden = ok; svg.style.display = ok ? '' : 'none';
			geo = null;
			root.querySelectorAll('[data-range]').forEach(function (b) { b.setAttribute('aria-pressed', String(+b.getAttribute('data-range') === range)); });
			if (!ok) { set('chart-title', 'روند نرخ'); return; }
			var W = box.clientWidth, H = box.clientHeight, L = 52, R = 14, T = 14, B = 30;
			var c = change(pts[pts.length - 1].v, pts[0].v);
			set('chart-title', c.d ? c.pct + (c.d > 0 ? ' رشد' : ' افت') + ' در این بازه' : 'بدون تغییر در این بازه');
			var vs = pts.map(function (p) { return p.v; }), lo = Math.min.apply(0, vs), hi = Math.max.apply(0, vs);
			if (hi === lo) { hi += lo * 0.002; lo -= lo * 0.002; }
			var st = step(hi - lo), y0 = Math.floor(lo / st) * st, y1 = Math.ceil(hi / st) * st;
			var t0 = pts[0].t, t1 = pts[pts.length - 1].t;
			var X = function (t) { return L + (t - t0) / (t1 - t0) * (W - L - R); }, Y = function (v) { return T + (y1 - v) / (y1 - y0) * (H - T - B); };
			var digits = Math.max(0, Math.min(3, -Math.floor(Math.log10(st / 1e6) + 1e-9))), s = '';
			for (var v = y0; v <= y1 + st / 2; v += st) {
				s += '<line class="g" x1="' + L + '" x2="' + (W - R) + '" y1="' + Y(v) + '" y2="' + Y(v) + '"/><text x="' + (L - 8) + '" y="' + (Y(v) + 4) + '" text-anchor="end">' + new Intl.NumberFormat('fa-IR', { minimumFractionDigits: digits, maximumFractionDigits: digits }).format(v / 1e6) + '</text>';
			}
			var n = W < 520 ? 3 : 5, f = range === 1 ? fTime : fDay, seen = {};
			for (var i = 0; i < n; i++) {
				var p = pts[Math.round(i * (pts.length - 1) / (n - 1))], lab = f.format(p.t);
				if (seen[lab]) { continue; }
				seen[lab] = 1;
				s += '<text x="' + X(p.t) + '" y="' + (H - 8) + '" text-anchor="' + (i === 0 ? 'start' : i === n - 1 ? 'end' : 'middle') + '">\u2067' + lab + '\u2069</text>';
			}
			var end = pts[pts.length - 1];
			s += '<path class="l" d="' + pts.map(function (p, i) { return (i ? 'L' : 'M') + X(p.t).toFixed(1) + ' ' + Y(p.v).toFixed(1); }).join('') + '"/>';
			s += '<circle class="e" r="5" cx="' + X(end.t) + '" cy="' + Y(end.v) + '"/><g class="h" style="display:none"><line y1="' + T + '" y2="' + (H - B) + '"/><circle r="5"/></g>';
			svg.setAttribute('viewBox', '0 0 ' + W + ' ' + H);
			svg.innerHTML = s;
			geo = { X: X, Y: Y, W: W };
			box.setAttribute('aria-label', 'نمودار نرخ هر گرم طلای ۱۸ عیار، از ' + fa(pts[0].v) + ' تا ' + fa(end.v) + ' تومان. با کلیدهای چپ و راست روی نقطه‌ها حرکت کنید.');
		}
		function point(i) {
			var g = svg.querySelector('.h');
			if (!geo || !g || i < 0) { tip.hidden = true; if (g) { g.style.display = 'none'; } hover = -1; return; }
			hover = Math.max(0, Math.min(pts.length - 1, i));
			var p = pts[hover], x = geo.X(p.t), y = geo.Y(p.v);
			g.style.display = '';
			g.firstChild.setAttribute('x1', x); g.firstChild.setAttribute('x2', x);
			g.lastChild.setAttribute('cx', x); g.lastChild.setAttribute('cy', y);
			tip.hidden = false;
			tip.firstChild.textContent = fa(p.v) + ' تومان';
			tip.lastChild.textContent = range === 1 ? 'ساعت ' + fTime.format(p.t) : fFull.format(p.t);
			var w = tip.offsetWidth;
			tip.style.left = Math.max(0, Math.min(geo.W - w, x - w / 2)) + 'px';
			tip.style.top = (y > 84 ? y - 70 : y + 16) + 'px';
		}
		function near(e) {
			if (!geo) { return; }
			var x = e.clientX - box.getBoundingClientRect().left, best = 0, bd = 1e9;
			pts.forEach(function (p, i) { var d = Math.abs(geo.X(p.t) - x); if (d < bd) { bd = d; best = i; } });
			point(best);
		}
		box.addEventListener('pointermove', near);
		box.addEventListener('pointerdown', near);
		box.addEventListener('pointerleave', function () { point(-1); });
		box.addEventListener('blur', function () { point(-1); });
		box.addEventListener('keydown', function (e) {
			if (e.key !== 'ArrowLeft' && e.key !== 'ArrowRight') { return; }
			e.preventDefault();
			point(hover < 0 ? pts.length - 1 : Math.max(0, hover + (e.key === 'ArrowRight' ? 1 : -1)));
		});
		root.querySelectorAll('[data-range]').forEach(function (b) {
			b.addEventListener('click', function () { range = +b.getAttribute('data-range'); draw(); });
		});
		$('more').addEventListener('click', function () { rows += 14; text(); });
		new ResizeObserver(function () { if (box.clientWidth) { draw(); } }).observe(box);

		function all() {
			if (!range) { range = points(30).length > 1 ? 30 : 1; }
			text(); draw();
		}
		all();
		live(root, function (d) {
			if (d) { data = d; if (hover < 0) { all(); } else { text(); } }
			/* No answer: do not keep calling an old number live (the plugin's limit is 15 minutes). */
			else if (data.at && Date.now() - data.at * 1000 > 900000) { data.rate = null; text(); }
		});
	}

	/* ------------------------------------------------------------- calculator */
	/* Same formula and rounding as Gold Engine: each part is rounded, the total is the sum of the parts. */
	function price(rate, weight, karat, making, profit, tax) {
		var raw = weight * rate * (karat / 18), m = raw * making / 100, p = (raw + m) * profit / 100, t = (m + p) * tax / 100;
		var o = { raw: Math.round(raw), making: Math.round(m), profit: Math.round(p), tax: Math.round(t) };
		o.total = o.raw + o.making + o.profit + o.tax;
		return o;
	}
	function parse(s) {
		s = String(s).replace(/[۰-۹]/g, function (c) { return c.charCodeAt(0) - 1776; }).replace(/[٠-٩]/g, function (c) { return c.charCodeAt(0) - 1632; })
			.replace(/[٬,\s]/g, '').replace(/[٫/]/g, '.');
		return /^\d*\.?\d+$|^\d+\.$/.test(s) ? parseFloat(s) : NaN;
	}
	function faText(s) { return String(s).replace(/\d/g, function (d) { return String.fromCharCode(1776 + +d); }).replace('.', '٫'); }

	function calc(root) {
		var data = json('nz-calc-data'), base = data.rate, touched = false, shown = 6;
		function $(k) { return root.querySelector('[data-c="' + k + '"]'); }
		function inp(k) { return document.getElementById('nz-c-' + k); }
		var rateEl = inp('rate'), slider = inp('slider'), list = $('list'), cards = [];
		var fields = [['weight', 'وزن', 0.001, 10000], ['making', 'اجرت', 0, 100], ['profit', 'سود', 0, 100], ['tax', 'مالیات', 0, 100]];

		function bounds() {
			var u = 100000, min = Math.floor(base * 0.8 / u) * u, max = Math.ceil(base * 1.2 / u) * u;
			slider.min = min; slider.max = max; slider.step = 1000;
			$('min').textContent = fa(min); $('max').textContent = fa(max);
		}
		function setRate(v) { rateEl.value = fa(v); slider.value = v; }
		data.products.forEach(function (p) {
			var li = document.createElement('li'), a = document.createElement('a'), pic = document.createElement('span'), t = document.createElement('span'), pr = document.createElement('span');
			a.href = p.url; pic.className = 'nz-c-pic'; t.className = 'nz-c-name'; pr.className = 'nz-c-price';
			if (p.img) { var im = new Image(); im.loading = 'lazy'; im.alt = ''; im.width = im.height = 64; im.src = p.img; pic.appendChild(im); }
			var b = document.createElement('b'), s = document.createElement('small'), v = document.createElement('b'), d = document.createElement('small');
			b.textContent = p.name; s.textContent = dec(p.weight, 3) + ' گرم، اجرت ' + dec(p.making, 2) + '٪';
			t.append(b, s); pr.append(v, d); a.append(pic, t, pr); li.appendChild(a); list.appendChild(li);
			cards.push({ p: p, li: li, v: v, d: d });
		});
		function visible() {
			cards.forEach(function (c, i) { c.li.hidden = i >= shown; });
			$('more').hidden = cards.length <= shown;
			$('products').hidden = !cards.length;
		}

		function run() {
			var err = '', rate = parse(rateEl.value), val = {};
			var rateOk = rate >= 100000 && rate <= 1000000000;
			rateEl.setAttribute('aria-invalid', String(!rateOk));
			if (!rateOk) { err = 'نرخ هر گرم را به تومان وارد کنید.'; }
			fields.forEach(function (f) {
				var v = parse(inp(f[0]).value), ok = v >= f[2] && v <= f[3];
				inp(f[0]).setAttribute('aria-invalid', String(!ok));
				if (!ok && !err) { err = f[0] === 'weight' ? 'وزن را به گرم وارد کنید؛ مثلاً ۵٫۵.' : f[1] + ' باید عددی بین ۰ تا ۱۰۰ باشد.'; }
				val[f[0]] = v;
			});
			$('error').hidden = !err; $('error').textContent = err;
			var o = err ? null : price(rate, val.weight, 18, val.making, val.profit, val.tax);
			['raw', 'making', 'profit', 'tax', 'total'].forEach(function (k) { $(k).textContent = o ? fa(o[k]) : '—'; });
			root.querySelectorAll('.nz-c-bar i').forEach(function (i) { var w = o ? o[i.getAttribute('data-part')] / o.total : 0; i.style.flexGrow = w; i.hidden = !w; });
			$('per').textContent = o ? 'هر گرم این قطعه برای شما ' + fa(o.total / val.weight) + ' تومان تمام می‌شود.' : '';

			var moved = rateOk && base && rate !== base;
			$('reset').hidden = !moved;
			if (moved) { var c = change(rate, base); $('diff').textContent = c.pct + (c.d > 0 ? ' بالاتر' : ' پایین‌تر') + ' از امروز'; }
			else { $('diff').textContent = base ? 'نرخ امروز' : 'نرخ امروز در دسترس نیست؛ خودتان وارد کنید'; }
			var lo = +slider.min, hi = +slider.max;
			slider.style.setProperty('--p', (rateOk ? Math.max(0, Math.min(100, (rate - lo) / (hi - lo) * 100)) : 0) + '%');
			slider.setAttribute('aria-valuetext', rateOk ? fa(rate) + ' تومان' : '');

			cards.forEach(function (c) {
				var p = c.p;
				if (!rateOk) { c.v.textContent = '—'; c.d.textContent = ''; return; }
				/* The shop's own tax percent, not the one typed above. */
				var n = price(rate, p.weight, p.karat, p.making, p.profit, data.tax).total;
				c.v.textContent = fa(n) + ' تومان';
				if (moved) { var x = change(n, price(base, p.weight, p.karat, p.making, p.profit, data.tax).total); c.d.className = 'is-' + x.dir; c.d.textContent = x.arrow + ' ' + fa(Math.abs(x.d)); }
				else { c.d.className = ''; c.d.textContent = base ? 'قیمت امروز' : ''; }
			});
		}
		function rebase(r) {
			var had = !!base;
			base = r; slider.hidden = !base;
			root.querySelector('.nz-c-ends').classList.toggle('is-off', !base);
			if (base) { var keep = parse(rateEl.value); bounds(); if (!touched || !had && isNaN(keep)) { setRate(base); } else { slider.value = keep; } }
			run();
		}
		slider.addEventListener('input', function () { touched = true; rateEl.value = fa(+slider.value); run(); });
		rateEl.addEventListener('input', function () { touched = true; var v = parse(rateEl.value); if (v) { slider.value = v; } run(); });
		rateEl.addEventListener('blur', function () { var v = parse(rateEl.value); if (v) { rateEl.value = fa(v); } });
		fields.forEach(function (f) {
			var e = inp(f[0]);
			e.addEventListener('input', run);
			e.addEventListener('blur', function () { if (!isNaN(parse(e.value))) { e.value = faText(parse(e.value)); } });
		});
		root.querySelector('form').addEventListener('submit', function (e) { e.preventDefault(); });
		$('reset').addEventListener('click', function () { touched = false; setRate(base); run(); rateEl.focus(); });
		$('more').addEventListener('click', function () { shown += 12; visible(); });
		visible(); rebase(base);
		live(root, function (d) { if (d && d.rate !== base) { rebase(d.rate); } });
	}

	var b = document.getElementById('nz-gold-board'), c = document.getElementById('nz-gold-calc');
	if (b) { board(b); }
	if (c) { calc(c); }
})();
