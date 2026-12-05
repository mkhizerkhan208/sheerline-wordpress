/* Editor side of the Sheerline dynamic blocks: sidebar controls + live server-rendered preview. */
(function (wp) {
	const { registerBlockType } = wp.blocks;
	const { createElement: el, Fragment } = wp.element;
	const { InspectorControls, useBlockProps, MediaUpload, MediaUploadCheck } = wp.blockEditor;
	const { PanelBody, TextControl, TextareaControl, ToggleControl, RangeControl, SelectControl, Button } = wp.components;
	const ServerSideRender = wp.serverSideRender;

	const icon = el('svg', { viewBox: '0 0 24 24', width: 24, height: 24 },
		el('path', { d: 'M12 3c3 4 6 7 6 11a6 6 0 0 1-12 0c0-4 3-7 6-11z', fill: 'none', stroke: 'currentColor', strokeWidth: 1.6, strokeLinejoin: 'round' }));

	// [attribute, control, label, extra]
	const controls = {
		'hero-glass': [['eyebrow', 'text', 'Eyebrow'], ['heading', 'text', 'Headline (a full stop starts the italic line)'], ['text', 'area', 'Intro'], ['image', 'image', 'Photo behind the glass'], ['ctaText', 'text', 'Button label'], ['ctaUrl', 'text', 'Button link'], ['cta2Text', 'text', 'Second button label'], ['cta2Url', 'text', 'Second button link']],
		'page-hero': [['eyebrow', 'text', 'Eyebrow'], ['heading', 'text', 'Heading (a full stop starts the italic line)'], ['text', 'area', 'Intro'], ['image', 'image', 'Background image'], ['rain', 'toggle', 'Rain on glass (WebGL)']],
		services: [['eyebrow', 'text', 'Eyebrow'], ['heading', 'text', 'Heading'], ['layout', 'select', 'Layout', { options: [{ label: 'Grid', value: 'grid' }, { label: 'Detailed list', value: 'list' }] }], ['count', 'range', 'Services to show', { min: 1, max: 12 }]],
		'service-detail': [],
		'pressure-wash': [['eyebrow', 'text', 'Eyebrow'], ['heading', 'text', 'Heading'], ['text', 'area', 'Text']],
		'before-after': [['eyebrow', 'text', 'Eyebrow'], ['heading', 'text', 'Heading'], ['count', 'range', 'Comparisons', { min: 1, max: 6 }]],
		process: [['eyebrow', 'text', 'Eyebrow'], ['heading', 'text', 'Heading']],
		stats: [],
		testimonials: [['eyebrow', 'text', 'Eyebrow'], ['heading', 'text', 'Heading'], ['count', 'range', 'Testimonials', { min: 2, max: 20 }]],
		'service-area': [['eyebrow', 'text', 'Eyebrow'], ['heading', 'text', 'Heading'], ['text', 'area', 'Text'], ['zoom', 'range', 'Map zoom', { min: 8, max: 15 }]],
		quote: [['heading', 'text', 'Heading'], ['text', 'area', 'Intro']],
		plans: [['eyebrow', 'text', 'Eyebrow'], ['heading', 'text', 'Heading']],
	};


	const media = (attributes, setAttributes, key, label, multiple) => el(MediaUploadCheck, { key },
		el(MediaUpload, {
			allowedTypes: ['image'],
			multiple: multiple ? 'add' : false,
			gallery: !!multiple,
			value: multiple ? attributes[key] : undefined,
			onSelect: (m) => setAttributes({ [key]: multiple ? m.map((x) => x.id) : m.url }),
			render: ({ open }) => el('div', { className: 'sheerline-editor-media', style: { marginBottom: 16 } },
				el('p', { style: { margin: '0 0 6px', fontWeight: 600 } }, label),
				!multiple && attributes[key] ? el('img', { src: attributes[key], alt: '', style: { width: '100%', borderRadius: 6, marginBottom: 8 } }) : null,
				multiple && attributes[key] && attributes[key].length ? el('p', null, attributes[key].length + ' images selected') : null,
				el(Button, { variant: 'secondary', onClick: open }, (multiple ? attributes[key].length : attributes[key]) ? 'Replace' : 'Choose'),
				(multiple ? attributes[key].length : attributes[key]) ? el(Button, { variant: 'link', isDestructive: true, onClick: () => setAttributes({ [key]: multiple ? [] : '' }) }, 'Use demo images') : null),
		}));

	Object.keys(controls).forEach((slug) => {
		const name = 'sheerline/' + slug;
		registerBlockType(name, {
			icon,
			edit: (props) => {
				const { attributes, setAttributes } = props;
				const blockProps = useBlockProps({ className: 'sheerline-editor-preview' });
				const fields = controls[slug].map(([key, type, label, extra = {}]) => {
					const onChange = (v) => setAttributes({ [key]: v });
					switch (type) {
						case 'area': return el(TextareaControl, { key, label, value: attributes[key], onChange });
						case 'select': return el(SelectControl, Object.assign({ key, label, value: attributes[key], onChange }, extra));
						case 'toggle': return el(ToggleControl, { key, label, checked: !!attributes[key], onChange });
						case 'range': return el(RangeControl, Object.assign({ key, label, value: attributes[key], onChange }, extra));
						case 'image': return media(attributes, setAttributes, key, label, false);
						case 'gallery': return media(attributes, setAttributes, key, label, true);
						default: return el(TextControl, { key, label, value: attributes[key], onChange });
					}
				});
				return el(Fragment, null,
					fields.length ? el(InspectorControls, null, el(PanelBody, { title: 'Settings', initialOpen: true }, fields)) : null,
					el('div', blockProps, el(ServerSideRender, { block: name, attributes })));
			},
			save: () => null,
		});
	});
})(window.wp);
