(function () {
	tinymce.PluginManager.add('nld_button_inserter', function (editor) {
		editor.addButton('nld_insert_button', {
			text: 'Insert Button',
			icon: false,
			tooltip: 'Insert a styled button shortcode',
			onclick: function () {
				editor.windowManager.open({
					title: 'Insert Event Button',
					body: [
						{
							type: 'textbox',
							name: 'label',
							label: 'Button label',
							value: 'Button name'
						},
						{
							type: 'textbox',
							name: 'link',
							label: 'Link URL',
							value: 'https://'
						},
						{
							type: 'listbox',
							name: 'style',
							label: 'Style',
							values: [
								{ text: 'Primary (Filled)', value: 'primary' },
								{ text: 'Outline', value: 'outline' }
							]
						}
					],
					onsubmit: function (e) {
						var label = (e.data.label || '').replace(/"/g, '&quot;').trim();
						var link = (e.data.link || '').replace(/"/g, '').trim();
						if (!label) {
							return;
						}
						if (link === 'https://') {
							link = '';
						}
						var styleAttr = e.data.style === 'outline' ? ' style="outline"' : '';
						editor.insertContent(
							'[button label="' + label + '" link="' + link + '"' + styleAttr + ']'
						);
					}
				});
			}
		});
	});
})();