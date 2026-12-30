(function (wp, labels) {
	'use strict';

	var name = 'media-switcher/embeds';
	var Panel = wp.editor.PluginDocumentSettingPanel || wp.editPost.PluginDocumentSettingPanel;
	var element = wp.element.createElement;
	var Button = wp.components.Button;

	wp.blocks.registerBlockType(name, {
		apiVersion: 2,
		title: labels.title,
		icon: 'controls-repeat',
		category: 'media',
		keywords: [labels.embeds],
		attributes: {
			embeds: { type: 'array', default: [] }
		},
		edit: function (props) {
			var embeds = props.attributes.embeds;
			var blockProps = wp.blockEditor.useBlockProps();
			var isSelected = props.isSelected;

			function update(index, field, value) {
				props.setAttributes({
					embeds: embeds.map(function (embed, row) {
						if (row !== index) {
							return embed;
						}
						var next = Object.assign({}, embed);
						next[field] = value;
						return next;
					})
				});
			}

			return element(
				'div',
				blockProps,
				element('strong', null, labels.title),
				isSelected && element(
					'div',
					null,
					embeds.map(function (embed, index) {
						return element(
							'fieldset',
							{ key: index },
							element('legend', null, labels.code + ' ' + (index + 1)),
							element(wp.components.TextareaControl, {
								label: labels.code,
								placeholder: labels.help,
								value: embed.code || '',
								dir: 'ltr',
								spellCheck: false,
								onChange: function (value) { update(index, 'code', value); }
							}),
							element(wp.components.ToggleControl, {
								label: labels.active,
								checked: Boolean(embed.enabled),
								onChange: function (value) { update(index, 'enabled', value); }
							}),
							element(Button, {
								isDestructive: true,
								onClick: function () {
									props.setAttributes({ embeds: embeds.filter(function (_, row) { return row !== index; }) });
								}
							}, labels.remove)
						);
					}),
					element(Button, {
						variant: 'secondary',
						onClick: function () {
							props.setAttributes({ embeds: embeds.concat({ code: '', enabled: true }) });
						}
					}, labels.add)
				)
			);
		},
		save: function () { return null; }
	});

	if (Panel) {
		wp.plugins.registerPlugin('media-switcher', {
			render: function () {
				return element(
					Panel,
					{ name: 'media-embeds', title: labels.title },
					element(Button, {
						variant: 'secondary',
						icon: 'plus',
						onClick: function () {
							wp.data.dispatch('core/block-editor').insertBlocks(wp.blocks.createBlock(name));
						}
					}, labels.title)
				);
			}
		});
	}
}(window.wp, window.mediaSwitcherBlockEditor));
