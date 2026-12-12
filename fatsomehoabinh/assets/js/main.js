/* Fatsome Hòa Bình – main.js (không phụ thuộc thư viện) */
(function () {
	'use strict';
	var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };

	/* ---------- Slider (scroll-snap + nút) ---------- */
	function initSlider(el) {
		var track = el.querySelector('.slider__track');
		if (!track || el.dataset.ready) return;
		el.dataset.ready = 1;
		var prev = el.querySelector(':scope > .slider__btn.prev');
		var next = el.querySelector(':scope > .slider__btn.next');
		function step() { return track.clientWidth * 0.8; }
		function update() {
			var max = track.scrollWidth - track.clientWidth - 2;
			if (prev) prev.disabled = track.scrollLeft <= 2;
			if (next) next.disabled = track.scrollLeft >= max;
		}
		if (prev) prev.addEventListener('click', function () { track.scrollBy({ left: -step(), behavior: 'smooth' }); });
		if (next) next.addEventListener('click', function () { track.scrollBy({ left: step(), behavior: 'smooth' }); });
		track.addEventListener('scroll', function () { window.requestAnimationFrame(update); }, { passive: true });
		window.addEventListener('resize', update);
		update();
	}
	$$('[data-slider]').forEach(initSlider);

	/* ---------- Tabs ---------- */
	$$('[data-tabs]').forEach(function (box) {
		var btns = $$(':scope > .tabs__nav > button', box);
		btns.forEach(function (b) {
			b.addEventListener('click', function () {
				btns.forEach(function (x) { x.classList.remove('is-active'); x.setAttribute('aria-selected', 'false'); });
				$$(':scope > .tabs__panel', box).forEach(function (p) { p.classList.remove('is-active'); });
				b.classList.add('is-active');
				b.setAttribute('aria-selected', 'true');
				var panel = document.getElementById(b.dataset.tab);
				if (panel) {
					panel.classList.add('is-active');
					$$('[data-slider]', panel).forEach(function (s) { delete s.dataset.ready; initSlider(s); });
				}
			});
		});
	});

	/* ---------- Countdown tới cuối ngày ---------- */
	$$('[data-countdown]').forEach(function (el) {
		var h = el.querySelector('[data-h]'), m = el.querySelector('[data-m]'), s = el.querySelector('[data-s]');
		function pad(n) { return (n < 10 ? '0' : '') + n; }
		function tick() {
			var now = new Date(), end = new Date(now);
			end.setHours(23, 59, 59, 999);
			var d = Math.max(0, Math.floor((end - now) / 1000));
			h.textContent = pad(Math.floor(d / 3600));
			m.textContent = pad(Math.floor(d % 3600 / 60));
			s.textContent = pad(d % 60);
		}
		tick();
		setInterval(tick, 1000);
	});

	/* ---------- Modal ---------- */
	function openModal(id) {
		var m = document.getElementById(id);
		if (!m) return;
		m.classList.add('is-open');
		m.setAttribute('aria-hidden', 'false');
		document.body.style.overflow = 'hidden';
		var f = m.querySelector('input:not([type=hidden]),textarea,select');
		if (f) setTimeout(function () { f.focus(); }, 150);
		var pn = m.querySelector('input[name="san-pham"]');
		var title = document.querySelector('.product_title');
		if (pn && title && !pn.value) pn.value = title.textContent.trim();
	}
	function closeModal(m) {
		m.classList.remove('is-open');
		m.setAttribute('aria-hidden', 'true');
		document.body.style.overflow = '';
	}
	document.addEventListener('click', function (e) {
		var t = e.target.closest('[data-modal]');
		if (t) { e.preventDefault(); openModal(t.dataset.modal); return; }
		var c = e.target.closest('[data-close]');
		if (c) { closeModal(c.closest('.fhb-modal')); }
	});
	document.addEventListener('keydown', function (e) {
		if (e.key === 'Escape') {
			$$('.fhb-modal.is-open').forEach(closeModal);
			closeNav();
		}
	});

	/* ---------- Menu mobile ---------- */
	var mnav = document.getElementById('mnav');
	function closeNav() { if (mnav) { mnav.classList.remove('is-open'); document.body.style.overflow = ''; } }
	$$('[data-open-nav]').forEach(function (b) {
		b.addEventListener('click', function () { mnav.classList.add('is-open'); document.body.style.overflow = 'hidden'; });
	});
	$$('[data-close-nav]').forEach(function (b) { b.addEventListener('click', closeNav); });
	$$('.mnav__menu .menu-item-has-children').forEach(function (li) {
		var btn = document.createElement('button');
		btn.className = 'sub-toggle';
		btn.setAttribute('aria-label', 'Mở menu con');
		btn.textContent = '+';
		btn.addEventListener('click', function () { li.classList.toggle('is-open'); btn.textContent = li.classList.contains('is-open') ? '–' : '+'; });
		li.insertBefore(btn, li.querySelector('.sub-menu'));
	});

	/* ---------- Bộ lọc mobile ---------- */
	var filter = document.getElementById('shop-filter');
	$$('[data-open-filter]').forEach(function (b) { b.addEventListener('click', function () { filter.classList.add('is-open'); }); });
	$$('[data-close-filter]').forEach(function (b) { b.addEventListener('click', function () { filter.classList.remove('is-open'); }); });

	/* ---------- Sticky mua hàng & nút lên đầu ---------- */
	var sticky = document.querySelector('[data-sticky-buy]');
	var cartForm = document.querySelector('form.cart');
	var toTop = document.querySelector('.float-cta__top');
	window.addEventListener('scroll', function () {
		var y = window.scrollY;
		if (toTop) toTop.classList.toggle('is-show', y > 600);
		if (sticky && cartForm) {
			var r = cartForm.getBoundingClientRect();
			sticky.classList.toggle('is-show', r.bottom < 0);
		}
	}, { passive: true });
	$$('[data-scroll-cart]').forEach(function (a) {
		a.addEventListener('click', function (e) {
			if (cartForm) { e.preventDefault(); cartForm.scrollIntoView({ behavior: 'smooth', block: 'center' }); }
		});
	});

	/* ---------- Đóng modal khi gửi form CF7 thành công ---------- */
	document.addEventListener('wpcf7mailsent', function (e) {
		var m = e.target.closest('.fhb-modal');
		if (m) setTimeout(function () { closeModal(m); }, 2500);
	});

	/* ---------- Mega menu (bấm để mở) ---------- */
	var megaItems = $$('.menu-primary .has-mega');
	function closeMega() {
		megaItems.forEach(function (li) { li.classList.remove('is-open'); var b = li.querySelector('.mega-toggle'); if (b) b.setAttribute('aria-expanded', 'false'); });
		document.body.classList.remove('mega-open');
	}
	megaItems.forEach(function (li) {
		var btn = li.querySelector('.mega-toggle');
		btn.addEventListener('click', function (e) {
			e.stopPropagation();
			var open = li.classList.contains('is-open');
			closeMega();
			if (!open) { li.classList.add('is-open'); btn.setAttribute('aria-expanded', 'true'); document.body.classList.add('mega-open'); }
		});
	});
	document.addEventListener('click', function (e) { if (!e.target.closest('.has-mega')) closeMega(); });
	document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeMega(); });

	/* ---------- Tab đơn giản (bảng giá, quy trình) ---------- */
	$$('[data-tabs-lite]').forEach(function (box) {
		var btns = $$('[data-tab-lite]', box);
		btns.forEach(function (b) {
			b.addEventListener('click', function () {
				btns.forEach(function (x) {
					x.classList.remove('is-active');
					var p = document.getElementById(x.dataset.tabLite); if (p) p.classList.remove('is-active');
				});
				b.classList.add('is-active');
				var t = document.getElementById(b.dataset.tabLite); if (t) t.classList.add('is-active');
			});
		});
	});

	/* ---------- Tab neo (trang thương hiệu) ---------- */
	$$('[data-anchor-tabs] a').forEach(function (a, i, all) {
		a.addEventListener('click', function () { all.forEach(function (x) { x.classList.remove('is-active'); }); a.classList.add('is-active'); });
	});

	/* ---------- Mục lục & menu cẩm nang ---------- */
	$$('[data-toc-toggle]').forEach(function (b) { b.addEventListener('click', function () { b.parentNode.classList.toggle('is-closed'); }); });
	$$('[data-blog-toggle]').forEach(function (b) { b.addEventListener('click', function () { b.parentNode.classList.toggle('is-open'); }); });

	/* ---------- Bộ lọc: thanh kéo giá ---------- */
	$$('[data-price-filter]').forEach(function (form) {
		var lo = form.querySelector('[data-range=min]'), hi = form.querySelector('[data-range=max]');
		var tlo = form.querySelector('[data-price-text=min]'), thi = form.querySelector('[data-price-text=max]');
		var vlo = form.querySelector('[data-price-val=min]'), vhi = form.querySelector('[data-price-val=max]');
		var fill = form.querySelector('[data-range-fill]');
		var min = +form.dataset.min, max = +form.dataset.max;
		function fmt(n) { return Math.round(n).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.') + 'đ'; }
		function num(s) { return +String(s).replace(/\D/g, '') || 0; }
		function paint() {
			var a = +lo.value, b = +hi.value;
			if (a > b) { var t = a; a = b; b = t; }
			tlo.value = fmt(a); thi.value = fmt(b);
			fill.style.left = ((a - min) / (max - min) * 100) + '%';
			fill.style.right = (100 - (b - min) / (max - min) * 100) + '%';
		}
		function submit() {
			var a = Math.floor(Math.min(+lo.value, +hi.value) / 1000) * 1000, b = Math.ceil(Math.max(+lo.value, +hi.value) / 1000) * 1000;
			vlo.value = a > min ? a : ''; vhi.value = b < max ? b : '';
			vlo.disabled = !vlo.value; vhi.disabled = !vhi.value;
			form.submit();
		}
		[lo, hi].forEach(function (r) { r.addEventListener('input', paint); r.addEventListener('change', submit); });
		[[tlo, lo], [thi, hi]].forEach(function (p) {
			p[0].addEventListener('focus', function () { p[0].value = num(p[0].value); });
			p[0].addEventListener('blur', function () { p[1].value = Math.max(min, Math.min(max, num(p[0].value))); paint(); });
			p[0].addEventListener('keydown', function (e) {
				if (e.key === 'Enter') { e.preventDefault(); p[1].value = Math.max(min, Math.min(max, num(p[0].value))); submit(); }
			});
		});
		paint();
	});

	/* ---------- Bộ lọc: xem thêm ---------- */
	$$('[data-more]').forEach(function (b) {
		var html = b.innerHTML;
		b.addEventListener('click', function () {
			var w = b.previousElementSibling, open = w.classList.toggle('is-expanded');
			b.innerHTML = open ? b.dataset.moreText : html;
		});
	});
})();
