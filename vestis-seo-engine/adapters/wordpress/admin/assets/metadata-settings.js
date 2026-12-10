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
	var typeTemplateFields = {};
	['page', 'post', 'product'].forEach(function (type) {
		typeTemplateFields[type] = {
			title: document.getElementById('ve-seo-' + type + '-title-template'),
			description: document.getElementById('ve-seo-' + type + '-description-template')
		};
	});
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
		['page', 'post', 'product'].forEach(function (type) {
			var typeTemplates = templates[type] || {};
			typeTemplateFields[type].title.value = typeTemplates.title || '';
			typeTemplateFields[type].description.value = typeTemplates.description || '';
		});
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
		['page', 'post', 'product'].forEach(function (type) {
			payload.templates[type] = {
				title: typeTemplateFields[type].title.value,
				description: typeTemplateFields[type].description.value
			};
		});
		request(VESEOAdmin.apiUrl, 'POST', payload).then(function (data) {
			populateGlobal(data);
			setStatus(VESEOAdmin.strings.saved, false);
		}).catch(function (error) {
			setStatus(error.message || VESEOAdmin.strings.saveError, true);
		}).finally(function () {
			submit.disabled = false;
		});
	});

	function collectEntityValues() {
		return {
			title: document.getElementById('ve-seo-entity-title').value,
			description: document.getElementById('ve-seo-entity-description').value,
			canonical_url: document.getElementById('ve-seo-entity-canonical').value,
			robots: {
				index: document.getElementById('ve-seo-robots-index').checked,
				follow: document.getElementById('ve-seo-robots-follow').checked
			},
			open_graph: {
				title: document.getElementById('ve-seo-og-title').value,
				description: document.getElementById('ve-seo-og-description').value,
				image: document.getElementById('ve-seo-og-image').value
			},
			twitter: {
				card: document.getElementById('ve-seo-twitter-card').value,
				title: document.getElementById('ve-seo-twitter-title').value,
				description: document.getElementById('ve-seo-twitter-description').value,
				image: document.getElementById('ve-seo-twitter-image').value
			}
		};
	}

	function renderQuality(quality) {
		var panel = document.getElementById('ve-seo-quality-panel');
		panel.textContent = '';
		var heading = document.createElement('p');
		var score = quality && typeof quality.score === 'number' ? quality.score : '—';
		var grade = quality && quality.grade ? quality.grade.replace(/_/g, ' ') : 'unavailable';
		heading.textContent = 'Metadata quality: ' + score + '/100 (' + grade + ')';
		panel.appendChild(heading);
		var list = document.createElement('ul');
		(quality && Array.isArray(quality.issues) ? quality.issues : []).forEach(function (issue) {
			var item = document.createElement('li');
			item.textContent = '[' + issue.severity + '] ' + issue.message;
			list.appendChild(item);
		});
		if (list.childNodes.length) panel.appendChild(list);
		var note = document.createElement('p');
		note.textContent = quality && quality.guidance ? quality.guidance : 'Quality guidance is advisory.';
		panel.appendChild(note);
	}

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
			var metadata = data.metadata || {};
			var robots = metadata.robots || {};
			var og = metadata.open_graph || {};
			var twitter = metadata.twitter || {};
			document.getElementById('ve-seo-robots-index').checked = robots.index !== false;
			document.getElementById('ve-seo-robots-follow').checked = robots.follow !== false;
			document.getElementById('ve-seo-og-title').value = og.title || '';
			document.getElementById('ve-seo-og-description').value = og.description || '';
			document.getElementById('ve-seo-og-image').value = og.image || '';
			document.getElementById('ve-seo-twitter-card').value = twitter.card || 'summary_large_image';
			document.getElementById('ve-seo-twitter-title').value = twitter.title || '';
			document.getElementById('ve-seo-twitter-description').value = twitter.description || '';
			document.getElementById('ve-seo-twitter-image').value = twitter.image || '';
			entityBaseline = collectEntityValues();
			entityEditor.hidden = false;
			renderQuality(data.quality);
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
		var current = collectEntityValues();
		var payload = {};
		['title', 'description', 'canonical_url'].forEach(function (key) {
			if (entityBaseline && current[key] !== entityBaseline[key]) payload[key] = current[key];
		});
		['robots', 'open_graph', 'twitter'].forEach(function (group) {
			payload[group] = {};
			Object.keys(current[group]).forEach(function (key) {
				if (entityBaseline && current[group][key] !== entityBaseline[group][key]) payload[group][key] = current[group][key];
			});
			if (!Object.keys(payload[group]).length) delete payload[group];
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
			entityBaseline = collectEntityValues();
			renderQuality(data.quality);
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


	function renderDuplicateGroups(container, headingText, groups) {
		var heading = document.createElement('h4');
		heading.textContent = headingText + ' (' + groups.length + ')';
		container.appendChild(heading);
		if (!groups.length) {
			var empty = document.createElement('p');
			empty.textContent = 'No duplicate groups found.';
			container.appendChild(empty);
			return;
		}
		groups.forEach(function (group) {
			var section = document.createElement('section');
			var label = document.createElement('p');
			label.textContent = group.count + ' entities share: ' + group.value;
			section.appendChild(label);
			var list = document.createElement('ul');
			group.items.forEach(function (entity) {
				var item = document.createElement('li');
				var link = document.createElement('a');
				link.textContent = entity.title + ' (' + entity.type + ', #' + entity.id + ')';
				link.href = entity.permalink;
				link.target = '_blank';
				link.rel = 'noopener noreferrer';
				item.appendChild(link);
				list.appendChild(item);
			});
			section.appendChild(list);
			container.appendChild(section);
		});
	}

	var auditButton = document.getElementById('ve-seo-run-audit');
	if (auditButton) {
		auditButton.addEventListener('click', function () {
			var panel = document.getElementById('ve-seo-audit-results');
			auditButton.disabled = true;
			panel.textContent = 'Scanning published content in bounded batches…';
			request(VESEOAdmin.auditUrl, 'GET').then(function (report) {
				panel.textContent = '';
				var summary = document.createElement('p');
				summary.textContent = 'Scanned ' + report.scanned + ' published entities. Duplicate title groups: ' +
					report.duplicate_title_count + '. Duplicate description groups: ' + report.duplicate_description_count +
					'.' + (report.truncated ? ' Scan reached the safety limit; additional content remains unscanned.' : '');
				panel.appendChild(summary);
				renderDuplicateGroups(panel, 'Duplicate SEO titles', report.duplicate_title_groups || []);
				renderDuplicateGroups(panel, 'Duplicate meta descriptions', report.duplicate_description_groups || []);
				var note = document.createElement('p');
				note.textContent = report.note || 'Review duplicate groups before changing metadata.';
				panel.appendChild(note);
			}).catch(function (error) {
				panel.textContent = error.message || 'The metadata audit could not be completed.';
			}).finally(function () {
				auditButton.disabled = false;
			});
		});
	}


	// Schema settings are deliberately separate from metadata ownership.
	var schemaForm = document.getElementById('ve-seo-schema-settings');
	if (schemaForm) {
		var schemaStatus = document.getElementById('ve-seo-schema-status');
		var schemaEnabled = document.getElementById('ve-seo-schema-enabled');
		var schemaName = document.getElementById('ve-seo-schema-organization-name');
		var schemaUrl = document.getElementById('ve-seo-schema-organization-url');
		var schemaLogo = document.getElementById('ve-seo-schema-logo-url');
		var schemaSameAs = document.getElementById('ve-seo-schema-same-as');
		var schemaPolicy = document.getElementById('ve-seo-schema-policy');
		function schemaMessage(message, error) {
			schemaStatus.textContent = message;
			schemaStatus.setAttribute('aria-invalid', error ? 'true' : 'false');
		}
		function renderSchemaSettings(data) {
			var settings = data.settings || {};
			var policy = data.output_policy || {};
			schemaEnabled.checked = settings.enabled === true;
			schemaName.value = settings.organization_name || '';
			schemaUrl.value = settings.organization_url || '';
			schemaLogo.value = settings.logo_url || '';
			schemaSameAs.value = Array.isArray(settings.same_as) ? settings.same_as.join('\\n') : '';
			schemaPolicy.textContent = (policy.reason || 'Output policy unavailable') +
				' Configured owner: ' + (policy.configured_owner || 'unknown') +
				'. Rank Math detected: ' + (policy.rank_math_detected ? 'yes' : 'no') +
				'. Effective output: ' + (settings.enabled === true && policy.output_enabled === true ? 'enabled' : 'blocked/off') + '.';
		}
		function loadSchemaSettings() {
			request(VESEOAdmin.schemaSettingsUrl, 'GET').then(renderSchemaSettings).then(function () {
				schemaMessage('Schema settings loaded. Front-end output remains subject to the ownership policy.', false);
			}).catch(function (error) {
				schemaMessage(error.message || 'Could not load schema settings.', true);
			});
		}
		schemaForm.addEventListener('submit', function (event) {
			event.preventDefault();
			var submit = schemaForm.querySelector('[type="submit"]');
			submit.disabled = true;
			schemaMessage('Saving schema settings…', false);
			var profiles = schemaSameAs.value.split(/\\r?\\n/).map(function (value) { return value.trim(); }).filter(Boolean);
			request(VESEOAdmin.schemaSettingsUrl, 'POST', {
				enabled: schemaEnabled.checked,
				organization_name: schemaName.value,
				organization_url: schemaUrl.value,
				logo_url: schemaLogo.value,
				same_as: profiles
			}).then(function (data) {
				renderSchemaSettings(data);
				schemaMessage('Schema settings saved. Output is not enabled unless ownership checks also pass.', false);
			}).catch(function (error) {
				schemaMessage(error.message || 'Could not save schema settings.', true);
			}).finally(function () { submit.disabled = false; });
		});
		var schemaPreviewButton = document.getElementById('ve-seo-schema-preview-button');
		schemaPreviewButton.addEventListener('click', function () {
			var id = document.getElementById('ve-seo-schema-preview-id').value;
			var result = document.getElementById('ve-seo-schema-preview-result');
			if (!/^[1-9][0-9]*$/.test(id)) {
				result.textContent = 'Enter a valid published content ID.';
				return;
			}
			schemaPreviewButton.disabled = true;
			result.textContent = 'Building read-only preview…';
			request(VESEOAdmin.schemaPreviewUrl + encodeURIComponent(id), 'GET').then(function (data) {
				result.textContent = JSON.stringify(data, null, 2);
			}).catch(function (error) {
				result.textContent = error.message || 'Schema preview unavailable.';
			}).finally(function () { schemaPreviewButton.disabled = false; });
		});
		loadSchemaSettings();
	}

	loadGlobalSettings();
}());
