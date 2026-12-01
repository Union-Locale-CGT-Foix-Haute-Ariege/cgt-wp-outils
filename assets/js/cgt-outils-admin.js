/**
 * Scripts administration WordPress uniquement (`cgt-wp-outils`).
 * - Sélecteur PDF de la Médiathèque WordPress sur le CPT `cgt_ressource`.
 * - Bascule d'onglets sur l'écran Réglages « Outils CGT ».
 */
(function () {
	'use strict';

	function initPdfPicker() {
		const selectBtn = document.getElementById('cgt_ressource_pdf_select');
		const removeBtn = document.getElementById('cgt_ressource_pdf_remove');
		const inputEl = document.getElementById('cgt_ressource_pdf_id');
		const previewEl = document.getElementById('cgt_ressource_pdf_preview');

		if (!selectBtn || !inputEl || !previewEl) {
			return;
		}

		let frame = null;

		selectBtn.addEventListener('click', (event) => {
			event.preventDefault();
			if (typeof wp === 'undefined' || !wp.media) {
				return;
			}

			if (!frame) {
				frame = wp.media({
					title: 'Sélectionner un fichier PDF (Guide, Fiche ou Tract)',
					button: { text: 'Joindre ce PDF' },
					library: { type: 'application/pdf' },
					multiple: false,
				});

				frame.on('select', () => {
					const selection = frame.state().get('selection').first();
					if (!selection) {
						return;
					}
					const attachment = selection.toJSON();
					inputEl.value = String(attachment.id || 0);

					const filename = attachment.filename || attachment.title || 'Document PDF';
					const filesize = attachment.filesizeHumanReadable ? ' (PDF • ' + attachment.filesizeHumanReadable + ')' : '';
					const url = attachment.url || '';

					previewEl.innerHTML = '';
					const p = document.createElement('p');
					p.style.margin = '0';

					const strong = document.createElement('strong');
					strong.textContent = filename;
					p.appendChild(strong);

					if (filesize) {
						const span = document.createElement('span');
						span.textContent = filesize;
						p.appendChild(span);
					}

					if (url) {
						p.appendChild(document.createTextNode(' — '));
						const link = document.createElement('a');
						link.href = url;
						link.target = '_blank';
						link.rel = 'noopener noreferrer';
						link.textContent = 'Ouvrir le PDF';
						p.appendChild(link);
					}

					previewEl.appendChild(p);
					if (removeBtn) {
						removeBtn.style.display = '';
					}
				});
			}

			frame.open();
		});

		if (removeBtn) {
			removeBtn.addEventListener('click', (event) => {
				event.preventDefault();
				inputEl.value = '0';
				previewEl.innerHTML =
					'<p class="description" style="margin:0;">Aucun fichier PDF sélectionné (la fiche reste consultable en texte seul).</p>';
				removeBtn.style.display = 'none';
			});
		}
	}

	function initSettingsTabs() {
		const wrap = document.querySelector('[data-cgt-outils-tabs]');
		if (!wrap) {
			return;
		}

		const tabs = Array.from(wrap.querySelectorAll('[data-cgt-tab]'));
		const panels = Array.from(wrap.querySelectorAll('[data-cgt-panel]'));
		const activeTabField = wrap.querySelector('input[name="cgt_outils_active_tab"]');

		function activate(tabId) {
			tabs.forEach((btn) => {
				const isAct = btn.getAttribute('data-cgt-tab') === tabId;
				btn.classList.toggle('nav-tab-active', isAct);
				btn.setAttribute('aria-selected', isAct ? 'true' : 'false');
			});
			panels.forEach((panel) => {
				panel.hidden = panel.getAttribute('data-cgt-panel') !== tabId;
			});
			if (activeTabField) {
				activeTabField.value = tabId;
			}
		}

		tabs.forEach((btn) => {
			btn.addEventListener('click', (event) => {
				event.preventDefault();
				activate(btn.getAttribute('data-cgt-tab') || 'pages');
			});
		});
	}

	function boot() {
		initPdfPicker();
		initSettingsTabs();
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
})();
