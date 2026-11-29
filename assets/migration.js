/* TLDers Website Migration: checklist progress (saved in this browser) and the pre-migration check. */
(function (T) {
	'use strict';
	var esc = T.esc;

	function store(key, val) {
		try { if (val === undefined) return JSON.parse(localStorage.getItem(key) || '[]'); localStorage.setItem(key, JSON.stringify(val)); } catch (e) { return []; }
	}

	document.querySelectorAll('.tlders-mig').forEach(function (root) {
		var key = 'tlders-mig-' + root.getAttribute('data-list');
		var boxes = Array.prototype.slice.call(root.querySelectorAll('input[type=checkbox]'));
		var bar = root.querySelector('progress');
		var count = root.querySelector('.tlders-mig__done');

		function update() {
			var done = boxes.filter(function (b) { return b.checked; });
			bar.value = done.length;
			count.textContent = done.length;
			boxes.forEach(function (b) { b.closest('li').classList.toggle('is-done', b.checked); });
			store(key, done.map(function (b) { return b.value; }));
		}
		var saved = store(key);
		boxes.forEach(function (b) { b.checked = saved.indexOf(b.value) !== -1; b.addEventListener('change', update); });
		update();
		root.querySelector('.tlders-mig__print').addEventListener('click', function () { window.print(); });
		root.querySelector('.tlders-mig__reset').addEventListener('click', function () { boxes.forEach(function (b) { b.checked = false; }); update(); });
	});

	T.initAll('.tlders-mig-check', 'migration/check', function (d) {
		var html = T.table([
			['Current IP addresses', d.ips],
			['DNS hosted at', [d.dns_provider || '', (d.nameservers || []).join(', ')].filter(Boolean).join(' — ')],
			['A record TTL', d.a_ttl == null ? '' : d.a_ttl + ' s'],
			['www', d.www],
			['Email (MX)', [d.mail || '', (d.mx || []).join(', ')].filter(Boolean).join(' — ')],
			['SPF', d.spf]
		]);
		if (d.advice && d.advice.length) {
			html += '<ul class="tlders-mig__advice">' + d.advice.map(function (a) {
				return '<li class="is-' + esc(a[0]) + '">' + esc(a[1]) + '</li>';
			}).join('') + '</ul>';
		}
		return '<p class="tlders-summary">' + esc(d.domain) + '</p>' + html;
	});
})(window.TLDers);
