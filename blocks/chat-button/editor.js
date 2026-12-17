(function (wp) {
	'use strict';
	var el = wp.element.createElement, __ = wp.i18n.__, C = wp.components;
	var SSR = wp.serverSideRender;
	wp.blocks.registerBlockType('cartok/chat-button', {
		edit: function (props) {
			var a = props.attributes, set = props.setAttributes;
			return el('div', wp.blockEditor.useBlockProps(), [
				el(wp.blockEditor.InspectorControls, { key: 'inspector' },
					el(C.PanelBody, { title: __('WhatsApp button', 'cartok'), initialOpen: true }, [
						el(C.TextControl, { key: 't', label: __('Button text', 'cartok'), value: a.text, onChange: function (v) { set({ text: v }); } }),
						el(C.TextControl, { key: 'p', label: __('WhatsApp number (optional)', 'cartok'), help: __('With country code. Empty = number set for this page, or your main number.', 'cartok'), value: a.phone, onChange: function (v) { set({ phone: v }); } }),
						el(C.TextareaControl, { key: 'm', label: __('Prefilled message (optional)', 'cartok'), value: a.message, onChange: function (v) { set({ message: v }); } }),
						el(C.ToggleControl, { key: 's', label: __('Show icon', 'cartok'), checked: a.showIcon, onChange: function (v) { set({ showIcon: v }); } })
					])
				),
				el(SSR, { key: 'render', block: 'cartok/chat-button', attributes: a })
			]);
		},
		save: function () { return null; }
	});
})(window.wp);
