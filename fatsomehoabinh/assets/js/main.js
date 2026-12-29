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

	/* ================= v1.3 ================= */
	var AJAX = (window.FHB && FHB.ajax) || '/wp-admin/admin-ajax.php';
	function store(k, v) { try { if (v === undefined) return JSON.parse(localStorage.getItem(k) || '[]'); localStorage.setItem(k, JSON.stringify(v)); } catch (e) { return []; } }
	function loadCards(ids, mode, cb) {
		if (!ids.length) { cb(''); return; }
		fetch(AJAX + '?action=fhb_cards&mode=' + (mode || '') + '&ids=' + ids.join(','), { credentials: 'same-origin' })
			.then(function (r) { return r.json(); }).then(function (j) { cb(j && j.success ? j.data : ''); }).catch(function () { cb(''); });
	}

	/* ---------- Yêu thích ---------- */
	function wishPaint() {
		var w = store('fhb_wish');
		$$('[data-wish]').forEach(function (b) { b.classList.toggle('is-on', w.indexOf(+b.dataset.wish) > -1); });
		$$('[data-wish-count]').forEach(function (c) { c.textContent = w.length; c.hidden = !w.length; });
	}
	document.addEventListener('click', function (e) {
		var b = e.target.closest('[data-wish]');
		if (!b) return;
		e.preventDefault();
		var id = +b.dataset.wish, w = store('fhb_wish'), i = w.indexOf(id);
		if (i > -1) w.splice(i, 1); else w.unshift(id);
		store('fhb_wish', w.slice(0, 60));
		wishPaint();
		var grid = document.querySelector('[data-wishlist-grid]');
		if (grid && i > -1) { var card = b.closest('.p-card'); if (card) card.remove(); if (!w.length) document.querySelector('[data-wishlist-empty]').hidden = false; }
	});
	wishPaint();
	var wg = document.querySelector('[data-wishlist-grid]');
	if (wg) {
		var wl = store('fhb_wish');
		if (!wl.length) document.querySelector('[data-wishlist-empty]').hidden = false;
		loadCards(wl, '', function (h) { wg.innerHTML = h; wishPaint(); if (!h) document.querySelector('[data-wishlist-empty]').hidden = false; });
	}

	/* ---------- Sản phẩm đã xem ---------- */
	var prodEl = document.querySelector('[data-product-id]');
	if (prodEl) {
		var sid = +prodEl.dataset.productId, seen = store('fhb_seen').filter(function (x) { return x !== sid; });
		seen.unshift(sid); store('fhb_seen', seen.slice(0, 20));
	}
	$$('[data-seen-box]').forEach(function (box) {
		var ex = +box.dataset.exclude, ids = store('fhb_seen').filter(function (x) { return x !== ex; }).slice(0, 12);
		if (!ids.length) return;
		loadCards(ids, 'mini', function (h) {
			if (!h) return;
			box.querySelector('[data-seen-list]').innerHTML = h; box.hidden = false; wishPaint();
			var s = box.querySelector('[data-slider]'); if (s) { delete s.dataset.ready; }
		});
		var c = box.querySelector('[data-seen-clear]');
		if (c) c.addEventListener('click', function () { store('fhb_seen', []); box.hidden = true; });
	});

	/* ---------- Bấm thay nút khác (thanh mua dính) ---------- */
	$$('[data-proxy-click]').forEach(function (b) {
		b.addEventListener('click', function () { var t = document.querySelector('form.cart ' + b.dataset.proxyClick); if (t) t.click(); });
	});

	/* ---------- Gạch: quy đổi thùng ⇄ viên + tổng tiền ---------- */
	var cform = document.querySelector('form.cart');
	var tot = document.querySelector('[data-sp-total]');
	if (cform && tot) {
		var box = tot.parentNode, unit = +box.dataset.unitPrice, pcs = +box.dataset.pcs || 0;
		var qty = cform.querySelector('input.qty'), pin = cform.querySelector('[data-pcs-input]'), nb = document.querySelector('[data-pcs-boxes]');
		var money = function (n) { return Math.round(n).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.') + 'đ'; };
		var sync = function (from) {
			var q = Math.max(1, parseInt(qty.value, 10) || 1);
			if (from === 'pcs' && pin && pcs) { q = Math.max(1, Math.ceil((parseInt(pin.value, 10) || 1) / pcs)); qty.value = q; }
			if (pin && pcs && from !== 'pcs') pin.value = q * pcs;
			if (nb) nb.textContent = q;
			tot.textContent = money(q * unit);
		};
		if (qty) { qty.addEventListener('input', function () { sync('qty'); }); qty.addEventListener('change', function () { sync('qty'); }); }
		if (pin) pin.addEventListener('change', function () { sync('pcs'); pin.value = (parseInt(qty.value, 10) || 1) * pcs; });
		sync('qty');
	}

	/* ---------- Combo mua kèm ---------- */
	$$('[data-combo]').forEach(function (cb) {
		var tEl = cb.querySelector('[data-combo-total]'), cEl = cb.querySelector('[data-combo-count]'), base = +tEl.dataset.mainPrice;
		var money = function (n) { return Math.round(n).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.') + 'đ'; };
		var paint = function () {
			var t = base, n = 1;
			$$('[data-combo-id]', cb).forEach(function (i) { if (i.checked) { t += +i.dataset.price; n++; } });
			tEl.textContent = money(t); cEl.textContent = n;
		};
		$$('[data-combo-id]', cb).forEach(function (i) { i.addEventListener('change', paint); });
		cb.querySelector('[data-combo-buy]').addEventListener('click', function () {
			var btn = this, ids = [+cb.dataset.main];
			$$('[data-combo-id]', cb).forEach(function (i) { if (i.checked) ids.push(+i.dataset.comboId); });
			btn.disabled = true; btn.textContent = 'Đang thêm…';
			var add = function (k) {
				if (k >= ids.length) { location.href = (window.wc_add_to_cart_params && wc_add_to_cart_params.cart_url) || '/gio-hang/'; return; }
				var fd = new FormData(); fd.append('product_id', ids[k]); fd.append('quantity', 1);
				fetch('/?wc-ajax=add_to_cart', { method: 'POST', body: fd, credentials: 'same-origin' }).then(function () { add(k + 1); }).catch(function () { add(k + 1); });
			};
			add(0);
		});
	});

	/* ---------- Ảnh trong thư viện (Giải thưởng, Công trình…) bấm để phóng to ---------- */
	$$('.about-awards .wp-block-gallery, .about-awards .gallery, .install-gallery .wp-block-gallery, .install-gallery .gallery').forEach(function (g) {
		g.setAttribute('data-lightbox-group', '');
		$$('img', g).forEach(function (img) {
			var a = img.closest('a');
			var full = img.getAttribute('src').replace(/-\d+x\d+(\.[a-z]+)$/i, '$1');
			var set = (img.getAttribute('srcset') || '').split(',').map(function (x) { return x.trim().split(' '); });
			if (set.length && set[0][0]) {
				set.sort(function (x, y) { return parseInt(y[1], 10) - parseInt(x[1], 10); });
				full = set[0][0];
			}
			if (!a) {
				a = document.createElement('a');
				img.parentNode.insertBefore(a, img);
				a.appendChild(img);
			}
			a.href = full;
			a.setAttribute('data-lightbox', '');
		});
	});

	/* ---------- Lightbox ảnh sản phẩm ---------- */
	var lb = document.querySelector('[data-lightbox-box]');
	if (lb) {
		var imgs = [], idx = 0, im = lb.querySelector('img');
		var show = function (i) { idx = (i + imgs.length) % imgs.length; im.src = imgs[idx]; };
		document.addEventListener('click', function (e) {
			var a = e.target.closest('[data-lightbox]');
			if (!a) return;
			e.preventDefault();
			var g = a.closest('[data-lightbox-group]');
			imgs = $$('[data-lightbox]', g || document).map(function (x) { return x.href; });
			show(imgs.indexOf(a.href)); lb.hidden = false; document.body.style.overflow = 'hidden';
		});
		var close = function () { lb.hidden = true; document.body.style.overflow = ''; };
		lb.querySelector('[data-lightbox-close]').addEventListener('click', close);
		lb.querySelector('[data-lightbox-prev]').addEventListener('click', function () { show(idx - 1); });
		lb.querySelector('[data-lightbox-next]').addEventListener('click', function () { show(idx + 1); });
		lb.addEventListener('click', function (e) { if (e.target === lb) close(); });
		document.addEventListener('keydown', function (e) {
			if (lb.hidden) return;
			if (e.key === 'Escape') close(); if (e.key === 'ArrowLeft') show(idx - 1); if (e.key === 'ArrowRight') show(idx + 1);
		});
	}
	$$('[data-gallery-more]').forEach(function (b) { b.addEventListener('click', function () { b.previousElementSibling.classList.add('is-expanded'); b.remove(); }); });

	/* ---------- Thông số: xem tất cả ---------- */
	$$('[data-specs-toggle]').forEach(function (b) {
		b.addEventListener('click', function () { var s = b.closest('[data-specs]'); s.classList.toggle('is-collapsed'); b.firstChild.textContent = s.classList.contains('is-collapsed') ? 'Xem tất cả ' : 'Thu gọn '; });
	});

	/* ---------- Sao chép mã ---------- */
	$$('[data-copy]').forEach(function (b) {
		b.addEventListener('click', function () {
			if (navigator.clipboard) navigator.clipboard.writeText(b.dataset.copy);
			b.classList.add('is-done'); setTimeout(function () { b.classList.remove('is-done'); }, 1200);
		});
	});

	/* ---------- Tham quan 360° ---------- */
	$$('[data-tour-play]').forEach(function (b) {
		b.addEventListener('click', function () {
			var s = b.closest('[data-tour]'), u = s.dataset.tour;
			if (!u) return;
			s.innerHTML = '<iframe src="' + u + '" allow="fullscreen; xr-spatial-tracking; gyroscope; accelerometer" allowfullscreen title="Tham quan showroom 360°"></iframe>';
			s.classList.add('is-playing');
		});
	});

	/* ---------- Mở bộ lọc tới đúng nhóm (mobile) ---------- */
	$$('[data-open-filter]').forEach(function (b) {
		b.addEventListener('click', function () {
			var name = b.dataset.openFilter, f = document.getElementById('shop-filter');
			if (!f) return;
			f.classList.add('is-open');
			if (name) {
				var g = $$('.f-group summary', f).filter(function (s) { return s.textContent.trim().indexOf(name) === 0; })[0];
				if (g) { g.parentNode.open = true; setTimeout(function () { g.scrollIntoView({ block: 'start' }); }, 50); }
			}
		});
	});

	/* ---------- Tự tải trang sau khi cuộn tới cuối danh sách ---------- */
	var inf = document.querySelector('[data-infinite]');
	if (inf && 'IntersectionObserver' in window) {
		var status = document.querySelector('[data-infinite-status]'), page = 1, busy = false;
		var nextLink = function (doc) { var a = (doc || document).querySelector('.woocommerce-pagination a.next'); return a ? a.href : ''; };
		var next = nextLink();
		var pag = document.querySelector('.woocommerce-pagination');
		if (next && pag) {
			pag.style.display = 'none';
			var io = new IntersectionObserver(function (en) {
				if (!en[0].isIntersecting || busy || !next) return;
				busy = true; status.innerHTML = '<span class="spin"></span> Đang tải thêm…';
				fetch(next, { credentials: 'same-origin' }).then(function (r) { return r.text(); }).then(function (html) {
					var doc = new DOMParser().parseFromString(html, 'text/html'), g = doc.querySelector('[data-infinite]');
					page++;
					var sep = document.createElement('div'); sep.className = 'page-sep'; sep.innerHTML = '<span>' + page + '</span>';
					inf.appendChild(sep);
					if (g) $$('.p-card', g).forEach(function (c) { inf.appendChild(c); });
					next = nextLink(doc); status.innerHTML = next ? '' : ''; busy = false; wishPaint();
					if (window.jQuery) jQuery(document.body).trigger('post-load');
				}).catch(function () { busy = false; status.innerHTML = ''; pag.style.display = ''; });
			}, { rootMargin: '600px' });
			io.observe(status);
		}
	}

	/* ---------- Ô tính: gạch (m² → thùng) ---------- */
	$$('[data-calc-tile]').forEach(function (c) {
		var m2 = parseFloat(c.dataset.m2), area = c.querySelector('[data-calc-area]'), waste = c.querySelector('[data-calc-waste]');
		var out = c.querySelector('[data-calc-out]'), apply = c.querySelector('[data-calc-apply]'), price = parseFloat(c.dataset.price || 0), boxes = 0;
		var fmt = function (n) { return Math.round(n).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.') + 'đ'; };
		var run = function () {
			var a = parseFloat(area.value || 0);
			if (!a) { out.textContent = 'Nhập diện tích để tính số thùng.'; apply.hidden = true; return; }
			var need = a * (1 + parseFloat(waste.value));
			boxes = Math.ceil(need / m2);
			out.innerHTML = 'Cần <b>' + boxes + ' thùng</b> (≈ ' + (boxes * m2).toFixed(2).replace('.', ',') + ' m², đã tính hao hụt)' + (price ? ' · Tạm tính <b>' + fmt(boxes * price) + '</b>' : '');
			apply.hidden = false;
		};
		area.addEventListener('input', run); waste.addEventListener('change', run);
		apply.addEventListener('click', function () {
			var q = document.querySelector('form.cart input.qty');
			if (q && boxes) { q.value = boxes; q.dispatchEvent(new Event('input', { bubbles: true })); q.dispatchEvent(new Event('change', { bubbles: true })); q.scrollIntoView({ block: 'center', behavior: 'smooth' }); }
		});
	});

	/* ---------- Ô tính: sơn (m² → lít, gợi ý dung tích) ---------- */
	$$('[data-calc-paint]').forEach(function (c) {
		var cov = parseFloat(c.dataset.cov), unit = c.dataset.unit || 'L';
		var area = c.querySelector('[data-calc-area]'), layers = c.querySelector('[data-calc-layers]'), out = c.querySelector('[data-calc-out]');
		var form = document.querySelector('form.variations_form'), sizes = [];
		var fmt = function (n) { return Math.round(n).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.') + 'đ'; };
		if (form) {
			try {
				JSON.parse(form.dataset.product_variations || '[]').forEach(function (v) {
					var slug = '';
					for (var k in v.attributes) { if (k.indexOf('dung-tich') > -1) slug = v.attributes[k]; }
					// Đọc theo tên hiển thị ("2,5 L") vì mã của dung tích lẻ bị mất dấu phẩy ("25-l").
					var opt = $$('.variations select option', form).filter(function (o) { return o.value === slug; })[0];
					var m = /^(\d+)(?:[,.](\d+))?\s*(l|kg)$/i.exec(opt ? opt.textContent.trim() : '');
					if (m && v.is_purchasable && v.is_in_stock) sizes.push({ color: (/Màu:\s*([^·<]+)/.exec(v.variation_description || '') || ['', ''])[1].trim(), q: parseFloat(m[1] + '.' + (m[2] || 0)), price: v.display_price, label: m[1] + (m[2] ? ',' + m[2] : '') + ' ' + (m[3].toLowerCase() === 'l' ? 'L' : 'kg') });
				});
			} catch (e) {}
			sizes.sort(function (a, b) { return b.q - a.q; });
		}
		// Tổ hợp rẻ nhất đủ lượng sơn, chỉ ghép các dung tích cùng loại màu.
		var best = function (list, need) {
			var win = null;
			(function walk(i, rest, pick, cost) {
				if (win && cost >= win.cost) return;
				if (rest <= 0.0001) { win = { pick: pick, cost: cost }; return; }
				if (i >= list.length) return;
				var max = Math.ceil(rest / list[i].q - 0.0001), min = i === list.length - 1 ? max : Math.max(0, max - 6);
				for (var n = max; n >= min; n--) walk(i + 1, rest - n * list[i].q, n ? pick.concat([[n, list[i]]]) : pick, cost + n * list[i].price);
			})(0, need, [], 0);
			return win;
		};
		var suggest = function (need) {
			var groups = {}, html = '';
			sizes.forEach(function (s) { (groups[s.color] = groups[s.color] || []).push(s); });
			// Mỗi loại màu một gợi ý, vì màu pha máy và màu trắng không thay thế cho nhau.
			Object.keys(groups).forEach(function (k) {
				var r = best(groups[k], need);
				if (r) html += '<br>Gợi ý mua' + (k ? ' (' + k + ')' : '') + ': <b>' + r.pick.map(function (p) { return p[0] + ' × ' + p[1].label; }).join(' + ') + '</b> · Tạm tính <b>' + fmt(r.cost) + '</b>';
			});
			return html;
		};
		var run = function () {
			var a = parseFloat(area.value || 0), l = parseInt(layers.value || 1, 10);
			if (!a) { return; }
			var need = a * l / cov;
			out.innerHTML = 'Cần khoảng <b>' + need.toFixed(1).replace('.', ',') + ' ' + unit + '</b> cho ' + a + ' m² × ' + l + ' lớp (theo độ phủ lý thuyết ' + String(cov).replace('.', ',') + ' m²/' + unit + '/lớp).' + suggest(need);
		};
		area.addEventListener('input', run); layers.addEventListener('input', run);
	});

	/* ---------- Mua ngay với sản phẩm nhiều dung tích: chưa chọn thì nhắc chọn ---------- */
	$$('form.variations_form .btn-buy').forEach(function (b) {
		b.addEventListener('click', function (e) {
			var f = b.closest('form'), v = f.querySelector('input.variation_id');
			if (!v || !+v.value) { e.preventDefault(); f.querySelector('.single_add_to_cart_button').click(); }
		});
	});
})();
