(function () {
	'use strict';

	var wrappers = document.querySelectorAll('.media-switcher-embeds[data-media-switcher-fallback="true"]');

	function probe(url, timeout) {
		if (!url || typeof window.fetch !== 'function') {
			return Promise.resolve(true);
		}

		return new Promise(function (resolve) {
			var settled = false;
			var controller = typeof window.AbortController === 'function' ? new window.AbortController() : null;
			var timer = window.setTimeout(function () {
				if (controller) {
					controller.abort();
				}
				finish(false);
			}, timeout);
			var options = {
				method: 'GET',
				cache: 'no-store',
				credentials: 'omit',
				signal: controller ? controller.signal : undefined
			};

			function finish(available) {
				if (settled) {
					return;
				}
				settled = true;
				window.clearTimeout(timer);
				resolve(available);
			}

			window.fetch(url, Object.assign({}, options, { mode: 'cors' }))
				.then(function (response) {
					finish(response.status === 200);
				})
				.catch(function () {
					if (settled) {
						return;
					}

					// Opaque responses confirm reachability, but browsers hide their HTTP status.
					window.fetch(url, Object.assign({}, options, { mode: 'no-cors' }))
						.then(function () {
							finish(true);
						})
						.catch(function () {
							finish(false);
						});
				});
		});
	}

	function showEmbed(embeds, selectedIndex) {
		Array.prototype.forEach.call(embeds, function (embed, index) {
			embed.hidden = index !== selectedIndex;
		});
	}

	function activateEmbed(embed) {
		var deferredSources = embed.querySelectorAll('[data-media-switcher-src], [data-media-switcher-poster]');
		Array.prototype.forEach.call(deferredSources, function (element) {
			var source = element.getAttribute('data-media-switcher-src');
			var poster = element.getAttribute('data-media-switcher-poster');

			if (source) {
				element.setAttribute('src', source);
				element.removeAttribute('data-media-switcher-src');
			}
			if (poster) {
				element.setAttribute('poster', poster);
				element.removeAttribute('data-media-switcher-poster');
			}
			if (/^(AUDIO|VIDEO)$/.test(element.tagName) && typeof element.load === 'function') {
				element.load();
			}
		});
	}

	function tryNextEmbed(embeds, index) {
		if (index >= embeds.length) {
			activateEmbed(embeds[embeds.length - 1]);
			showEmbed(embeds, embeds.length - 1);
			return;
		}

		var embed = embeds[index];
		var url = embed.getAttribute('data-media-switcher-probe');

		if (!url) {
			embed.hidden = true;
			tryNextEmbed(embeds, index + 1);
			return;
		}

		probe(url, 10000).then(function (available) {
			if (available) {
				activateEmbed(embed);
				showEmbed(embeds, index);
				return;
			}

			embed.hidden = true;
			tryNextEmbed(embeds, index + 1);
		});
	}

	Array.prototype.forEach.call(wrappers, function (wrapper) {
		var embeds = wrapper.querySelectorAll('.media-switcher-embed');
		if (embeds.length > 1) {
			showEmbed(embeds, 0);
			tryNextEmbed(embeds, 0);
		}
	});
}());
