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
	var entitySearch = document.getElementById('ve-seo-entity-search');
	var entityResults = document.getElementById('ve-seo-entity-results');
	var entityEditor = document.getElementById('ve-seo-entity-editor');
	var selectedEntity = null;
	var entityBaseline = null;

	function setStatus(message, isError) {
		status.textContent = message;
		status.setAttribute('aria-invalid', isError ? 'true' : 'false');
	}

	function request(url, method, body) {
		var options = {
			method: method,
			credentials: 'same-origin',
			headers: { 'X-WP-Nonce': VESEOAdmin.nonce }
		};
		if (body) {
			options.headers['Content-Type'] = 'application/json';
			options.body = JSON.stringify(body);
		}
		return fetch(url, options).then(function (response) {
			return response.json().then(function (data) {
				if (!response.ok) throw new Error(data.message || VESEOAdmin.strings.saveError);
				return data;
			});
		});
	}

	function updatePreview(prefix, title, description, url) {
		document.getElementById(prefix + '-preview-title').textContent = title || 'SEO title preview';
		document.getElementById(prefix + '-preview-description').textContent = description || 'Meta description preview';
		document.getElementById(prefix + '-preview-url').textContent = url || 'https://vestiselites.com.ng/';
		document.getElementById(prefix + '-preview-count').textContent =
			'Title: ' + (title || '').length + ' characters · Description: ' + (description || '').length +
			' characters. Preview only; search engines may rewrite or truncate snippets.';
	}

	function updateGlobalPreview() {
		updatePreview('ve-seo-global', fields.defaultTitle.value, fields.defaultDescription.value, 'https://vestiselites.com.ng/');
	}

	function updateEntityPreview() {
		var title = document.getElementById('ve-seo-entity-title').value;
		var description = document.getElementById('ve-seo-entity-description').value;
		var canonical = document.getElementById('ve-seo-entity-canonical').value;
		var permalink = document.getElementById('ve-seo-entity-context').textContent;
		updatePreview('ve-seo-entity', title, description, canonical || permalink);
	}

	function populateGlobal(data) {
		var defaults = data.global_defaults || {};
		var templates = data.templates || {};
		fields.defaultTitle.value = defaults.title || '';
		fields.defaultDescription.value = defaults.description || '';
		fields.titleTemplate.value = templates.title || '';
		fields.descriptionTemplate.value = templates.description || '';
		updateGlobalPreview();
	}

	function loadGlobalSettings() {
		setStatus(VESEOAdmin.strings.loading, false);
		request(VESEOAdmin.apiUrl, 'GET').then(populateGlobal).then(function () {
			setStatus('', false);
		}).catch(function () {
			setStatus(VESEOAdmin.strings.loadError, true);
		});
	}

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
		request(VESEOAdmin.apiUrl, 'POST', payload).then(function (data) {
			populateGlobal(data);
			setStatus(VESEOAdmin.strings.saved, false);
		}).catch(function (error) {
			setStatus(error.message || VESEOAdmin.strings.saveError, true);
		}).finally(function () {
			submit.disabled = false;
		});
	});

	function loadEntity(entity) {
		selectedEntity = entity;
		entityEditor.hidden = true;
		entityResults.textContent = 'Loading ' + entity.title + '…';
		request(VESEOAdmin.metadataUrl + encodeURIComponent(entity.id), 'GET').then(function (data) {
			document.getElementById('ve-seo-entity-heading').textContent = entity.title + ' (' + entity.type + ')';
			document.getElementById('ve-seo-entity-context').textContent = data.permalink || entity.permalink || '';
			document.getElementById('ve-seo-entity-title').value = (data.metadata && data.metadata.title) || '';
			document.getElementById('ve-seo-entity-description').value = (data.metadata && data.metadata.description) || '';
			document.getElementById('ve-seo-entity-canonical').value = (data.metadata && data.metadata.canonical_url) || '';
			entityBaseline = {
				title: document.getElementById('ve-seo-entity-title').value,
				description: document.getElementById('ve-seo-entity-description').value,
				canonical_url: document.getElementById('ve-seo-entity-canonical').value
			};
			entityEditor.hidden = false;
			updateEntityPreview();
			entityResults.textContent = '';
			setStatus(VESEOAdmin.strings.entityLoaded, false);
		}).catch(function (error) {
			entityResults.textContent = error.message || VESEOAdmin.strings.searchError;
		});
	}

	document.getElementById('ve-seo-entity-search-button').addEventListener('click', function () {
		var term = entitySearch.value.trim();
		entityResults.textContent = '';
		entityEditor.hidden = true;
		if (term.length < 2) {
			entityResults.textContent = 'Enter at least two characters.';
			return;
		}
		request(VESEOAdmin.entitiesUrl + '?search=' + encodeURIComponent(term), 'GET').then(function (items) {
			if (!items.length) {
				entityResults.textContent = VESEOAdmin.strings.noResults;
				return;
			}
			var list = document.createElement('ul');
			items.forEach(function (item) {
				var li = document.createElement('li');
				var button = document.createElement('button');
				button.type = 'button';
				button.className = 'button-link';
				button.textContent = item.title + ' — ' + item.type + ' (#' + item.id + ')';
				button.addEventListener('click', function () { loadEntity(item); });
				li.appendChild(button);
				list.appendChild(li);
			});
			entityResults.appendChild(list);
		}).catch(function () {
			entityResults.textContent = VESEOAdmin.strings.searchError;
		});
	});

	entitySearch.addEventListener('keydown', function (event) {
		if (event.key === 'Enter') {
			event.preventDefault();
			document.getElementById('ve-seo-entity-search-button').click();
		}
	});

	document.getElementById('ve-seo-entity-save').addEventListener('click', function () {
		if (!selectedEntity) return;
		var button = this;
		button.disabled = true;
		var current = {
			title: document.getElementById('ve-seo-entity-title').value,
			description: document.getElementById('ve-seo-entity-description').value,
			canonical_url: document.getElementById('ve-seo-entity-canonical').value
		};
		var payload = {};
		Object.keys(current).forEach(function (key) {
			if (entityBaseline && current[key] !== entityBaseline[key]) payload[key] = current[key];
		});
		if (!Object.keys(payload).length) {
			setStatus('No entity metadata changes to save.', false);
			button.disabled = false;
			return;
		}
		request(VESEOAdmin.metadataUrl + encodeURIComponent(selectedEntity.id), 'POST', payload).then(function (data) {
			document.getElementById('ve-seo-entity-title').value = (data.metadata && data.metadata.title) || '';
			document.getElementById('ve-seo-entity-description').value = (data.metadata && data.metadata.description) || '';
			document.getElementById('ve-seo-entity-canonical').value = (data.metadata && data.metadata.canonical_url) || '';
			entityBaseline = current;
			setStatus(VESEOAdmin.strings.entitySaved, false);
		}).catch(function (error) {
			setStatus(error.message || VESEOAdmin.strings.saveError, true);
		}).finally(function () {
			button.disabled = false;
		});
	});

	Object.keys(fields).forEach(function (key) {
		fields[key].addEventListener('input', updateGlobalPreview);
	});
	['ve-seo-entity-title', 've-seo-entity-description', 've-seo-entity-canonical'].forEach(function (id) {
		document.getElementById(id).addEventListener('input', updateEntityPreview);
	});

	loadGlobalSettings();
}());
