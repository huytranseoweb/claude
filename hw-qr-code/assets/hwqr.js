(function () {
	'use strict';
	function init(form) {
		var radios = form.querySelectorAll('input[name="hwqr[type]"]');
		var groups = form.querySelectorAll('.hwqr-group[data-types]');
		function sync() {
			var cur = form.querySelector('input[name="hwqr[type]"]:checked');
			var type = cur ? cur.value : 'text';
			groups.forEach(function (g) {
				var show = g.getAttribute('data-types').split(' ').indexOf(type) !== -1;
				g.hidden = !show;
				g.querySelectorAll('input,textarea,select').forEach(function (el) { el.disabled = !show; });
			});
		}
		radios.forEach(function (r) { r.addEventListener('change', sync); });
		sync();
		form.addEventListener('submit', function () {
			var btn = form.querySelector('button[type="submit"]');
			if (btn) { btn.disabled = true; btn.textContent = 'Đang tạo…'; }
		});
	}
	document.addEventListener('DOMContentLoaded', function () {
		document.querySelectorAll('.hwqr-form').forEach(init);
	});
})();
