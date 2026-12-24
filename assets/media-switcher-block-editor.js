(function (wp, labels) {
	'use strict';

	var Panel = wp.editor.PluginDocumentSettingPanel || wp.editPost.PluginDocumentSettingPanel;
	var element = wp.element.createElement;

	if (!Panel) {
		return;
	}

	function openMediaEmbeds(event) {
		var box = document.getElementById('media-switcher-embeds');
		if (!box) {
			return;
		}

		event.preventDefault();
		var toggle = box.querySelector('.handlediv[aria-expanded="false"]');
		if (toggle) {
			toggle.click();
		}
		var placement = box.querySelector('#media-switcher-placement');
		box.scrollIntoView({ block: 'start' });
		if (placement) {
			placement.focus({ preventScroll: true });
		}
	}

	wp.plugins.registerPlugin('media-switcher', {
		render: function () {
			return element(
				Panel,
				{ name: 'media-embeds', title: labels.title },
				element('a', { href: '#media-switcher-embeds', onClick: openMediaEmbeds }, labels.link)
			);
		}
	});
}(window.wp, window.mediaSwitcherBlockEditor));
