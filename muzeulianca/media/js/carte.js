/*
  Muzeul pe scurt: filele paginii devin o carte care se rasfoieste pe orizontala.
  Butoanele Înapoi / Înainte, sagetile stanga si dreapta (si PageUp, PageDown,
  Home, End) cand cartea are focusul, glisarea cu degetul (scroll-snap nativ),
  contorul „3 din 12” anuntat cititoarelor de ecran. Cuprinsul duce la fila aleasa.
  Fara JavaScript, cu „Oprește animațiile” din panoul de accesibilitate sau cu
  miscare redusa in sistem, cartea ramane o pagina obisnuita, cu filele una sub alta.
*/
(function () {
	'use strict';
	var carte = document.querySelector('[data-carte]');
	if (!carte) return;
	var file = carte.querySelector('.carte__file');
	var filele = [].slice.call(file.querySelectorAll('.carte__fila'));
	var n = filele.length;
	if (n < 2) return;
	var root = document.documentElement;
	var mq = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : null;
	var pornita = false, curent = 0, nav, inapoi, inainte, pag, timer;

	function liniste() {
		var m = root.getAttribute('data-motion');
		return m === 'reduce' || (m !== 'full' && mq && mq.matches);
	}
	function buton(cls, text, fn) {
		var b = document.createElement('button');
		b.type = 'button';
		b.className = 'btn btn--line ' + cls;
		b.innerHTML = '<svg aria-hidden="true" focusable="false"><use href="#i-arrow"/></svg><span>' + text + '</span>';
		b.addEventListener('click', fn);
		return b;
	}
	function inaltime() {
		if (pornita) file.style.height = filele[curent].offsetHeight + 'px';
	}
	// inaltimea cartii se potriveste dupa ce fila s-a oprit (o schimbare in timpul
	// derularii l-ar face pe browser sa sara inca o fila)
	function arata(i, gata) {
		curent = i;
		pag.textContent = (i + 1) + ' din ' + n;
		inapoi.disabled = i === 0;
		inainte.disabled = i === n - 1;
		if (gata) inaltime();
	}
	function du(i, fara) {
		i = Math.max(0, Math.min(n - 1, i));
		file.scrollTo({ left: i * file.clientWidth, behavior: fara ? 'auto' : 'smooth' });
		arata(i, fara);
	}
	function dinScroll() {
		var i = Math.round(file.scrollLeft / Math.max(1, file.clientWidth));
		if (i >= 0 && i < n) arata(i, true);
	}
	function taste(e) {
		if (!pornita || e.altKey || e.ctrlKey || e.metaKey) return;
		var t = { ArrowRight: curent + 1, PageDown: curent + 1, ArrowLeft: curent - 1, PageUp: curent - 1, Home: 0, End: n - 1 }[e.key];
		if (t === undefined) return;
		e.preventDefault();
		du(t);
	}
	function cuprins(e) {
		var a = e.target.closest('a[href^="#fila-"]');
		if (!a || !pornita) return;
		var i = filele.indexOf(document.getElementById(a.getAttribute('href').slice(1)));
		if (i < 0) return;
		e.preventDefault();
		file.scrollIntoView({ block: 'start', behavior: 'smooth' });
		du(i);
		if (history.replaceState) history.replaceState(null, '', '#fila-' + (i + 1));
		file.focus({ preventScroll: true });
	}

	function porneste() {
		if (pornita) return;
		pornita = true;
		if (!nav) {
			nav = document.createElement('div');
			nav.className = 'carte__nav';
			inapoi = buton('btn--back', 'Înapoi', function () { du(curent - 1); });
			inainte = buton('btn--next', 'Înainte', function () { du(curent + 1); });
			pag = document.createElement('p');
			pag.className = 'carte__pag';
			pag.setAttribute('aria-live', 'polite');
			pag.setAttribute('aria-atomic', 'true');
			nav.appendChild(inapoi); nav.appendChild(pag); nav.appendChild(inainte);
		}
		file.parentNode.insertBefore(nav, file);
		carte.classList.add('is-carte');
		file.setAttribute('tabindex', '0');
		file.setAttribute('role', 'region');
		file.setAttribute('aria-roledescription', 'carte');
		file.setAttribute('aria-label', 'Muzeul pe scurt, ' + n + ' file. Săgețile stânga și dreapta întorc fila.');
		var h = /^#fila-(\d+)$/.exec(location.hash);
		du(h ? +h[1] - 1 : 0, true);
	}
	function opreste() {
		if (!pornita) return;
		pornita = false;
		carte.classList.remove('is-carte');
		if (nav && nav.parentNode) nav.parentNode.removeChild(nav);
		['tabindex', 'role', 'aria-roledescription', 'aria-label'].forEach(function (a) { file.removeAttribute(a); });
		file.style.height = '';
	}
	function alege() { if (liniste()) opreste(); else porneste(); }

	file.addEventListener('keydown', taste);
	file.addEventListener('scroll', function () { clearTimeout(timer); timer = setTimeout(dinScroll, 60); }, { passive: true });
	carte.addEventListener('click', cuprins);
	window.addEventListener('resize', function () { if (pornita) du(curent, true); });
	filele.forEach(function (f) { [].forEach.call(f.querySelectorAll('img'), function (im) { im.addEventListener('load', inaltime); }); });
	if (mq && mq.addEventListener) mq.addEventListener('change', alege);
	if (window.MutationObserver) new MutationObserver(alege).observe(root, { attributes: true, attributeFilter: ['data-motion'] });
	window.addEventListener('beforeprint', opreste);
	window.addEventListener('afterprint', alege);
	alege();
})();
