/* Hero video: play muted on a loop unless the visitor prefers reduced motion; pause/play button. */
(function () {
	var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	document.querySelectorAll('.c21-hero--video').forEach(function (hero) {
		var video = hero.querySelector('.c21-hero__video');
		var btn = hero.querySelector('.c21-hero__toggle');
		if (!video || !btn) { return; }
		video.muted = true;
		function state(playing) {
			btn.classList.toggle('is-paused', !playing);
			btn.setAttribute('aria-label', playing ? 'Pause background video' : 'Play background video');
		}
		function play() {
			var p = video.play();
			if (p && p.catch) { p.catch(function () { state(false); }); }
			state(true);
		}
		btn.addEventListener('click', function () {
			if (video.paused) { play(); } else { video.pause(); state(false); }
		});
		if (reduce) { state(false); } else { play(); }
	});
})();
