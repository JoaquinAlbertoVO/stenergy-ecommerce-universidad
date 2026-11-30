/* ST Store: carga el perfil de TikTok en la portada solo cuando el visitante lo pide (sin cookies de TikTok antes del clic). */
(function () {
	var box = document.querySelector('.sts-tiktok__embed');
	if (!box) {
		return;
	}
	box.addEventListener('click', function (e) {
		if (!e.target.closest('.sts-tiktok__load')) {
			return;
		}
		var handle = box.getAttribute('data-tiktok-handle');
		var url = box.getAttribute('data-tiktok-url');

		var videoId = box.getAttribute('data-tiktok-video');
		var quote = document.createElement('blockquote');
		quote.className = 'tiktok-embed';
		quote.setAttribute('cite', url);
		if (videoId) {
			quote.setAttribute('data-video-id', videoId); // un video específico
		} else {
			quote.setAttribute('data-unique-id', handle); // el perfil con sus últimos videos
			quote.setAttribute('data-embed-type', 'creator');
		}
		quote.style.maxWidth = '780px';
		quote.style.minWidth = '288px';
		var section = document.createElement('section');
		var link = document.createElement('a');
		link.href = url;
		link.target = '_blank';
		link.rel = 'noopener';
		link.textContent = '@' + handle;
		section.appendChild(link);
		quote.appendChild(section);

		box.innerHTML = '';
		box.appendChild(quote);
		var s = document.createElement('script');
		s.async = true;
		s.src = 'https://www.tiktok.com/embed.js';
		document.body.appendChild(s);

		if (typeof window.gtag === 'function') {
			window.gtag('event', 'tiktok_embed_open', { social_network: 'tiktok', link_location: 'portada' });
		}
	});
})();
