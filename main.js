(function () {
	var btn = document.querySelector('.nav-toggle');
	var nav = document.getElementById('site-nav');
	if (!btn || !nav) return;

	function setOpen(open) {
		btn.setAttribute('aria-expanded', String(open));
		nav.classList.toggle('is-open', open);
	}

	btn.addEventListener('click', function () {
		setOpen(btn.getAttribute('aria-expanded') !== 'true');
	});

	// tapping a link closes the menu
	nav.addEventListener('click', function (e) {
		if (e.target.closest('a')) setOpen(false);
	});

	// Escape closes it too, and puts focus back on the button
	document.addEventListener('keydown', function (e) {
		if (e.key === 'Escape' && btn.getAttribute('aria-expanded') === 'true') {
			setOpen(false);
			btn.focus();
		}
	});
})();
