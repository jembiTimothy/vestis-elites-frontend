(function () {
	'use strict';

	var form = document.getElementById('ve-seo-metadata-settings');
	if (!form || !window.VESEOAdmin) return;

	var status = document.getElementById('ve-seo-settings-status');
	var fields = {
		defaultTitle: document.getElementById('ve-seo-default-title'),
		defaultDescription: document.getElementById('ve-seo-default-description'),
		titleTemplate: document.getElementById('ve-seo-title-template'),
		descriptionTemplate: document.getElementById('ve-seo-description-template')
	};

	function setStatus(message, isError) {
		status.textContent = message;
		status.setAttribute('aria-invalid', isError ? 'true' : 'false');
	}

	function request(method, body) {
		var options = {
			method: method,
			credentials: 'same-origin',
			headers: { 'X-WP-Nonce': VESEOAdmin.nonce }
		};
		if (body) {
			options.headers['Content-Type'] = 'application/json';
			options.body = JSON.stringify(body);
		}
		return fetch(VESEOAdmin.apiUrl, options).then(function (response) {
			return response.json().then(function (data) {
				if (!response.ok) throw new Error(data.message || VESEOAdmin.strings.saveError);
				return data;
			});
		});
	}

	function populate(data) {
		var defaults = data.global_defaults || {};
		var templates = data.templates || {};
		fields.defaultTitle.value = defaults.title || '';
		fields.defaultDescription.value = defaults.description || '';
		fields.titleTemplate.value = templates.title || '';
		fields.descriptionTemplate.value = templates.description || '';
	}

	setStatus(VESEOAdmin.strings.loading, false);
	request('GET').then(populate).then(function () {
		setStatus('', false);
	}).catch(function () {
		setStatus(VESEOAdmin.strings.loadError, true);
	});

	form.addEventListener('submit', function (event) {
		event.preventDefault();
		var submit = form.querySelector('[type="submit"]');
		submit.disabled = true;
		setStatus(VESEOAdmin.strings.saving, false);

		var payload = {
			global_defaults: {
				title: fields.defaultTitle.value,
				description: fields.defaultDescription.value
			},
			templates: {
				title: fields.titleTemplate.value,
				description: fields.descriptionTemplate.value
			}
		};

		request('POST', payload).then(function (data) {
			populate(data);
			setStatus(VESEOAdmin.strings.saved, false);
		}).catch(function (error) {
			setStatus(error.message || VESEOAdmin.strings.saveError, true);
		}).finally(function () {
			submit.disabled = false;
		});
	});
}());
