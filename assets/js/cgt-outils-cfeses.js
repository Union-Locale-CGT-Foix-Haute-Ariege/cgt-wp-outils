/**
 * Moteur JS Vanilla ES6 — Générateur de demande de congé CFESES (`cgt-wp-outils`).
 *
 * GARANTIE RGPD NON NÉGOCIABLE :
 * - 100 % côté client (navigateur).
 * - Zéro appel réseau (aucun fetch / XMLHttpRequest / sendBeacon).
 * - Zéro stockage persistant (aucun localStorage / sessionStorage / cookie).
 */
(function () {
	'use strict';

	const MONTHS_FR = [
		'janvier',
		'février',
		'mars',
		'avril',
		'mai',
		'juin',
		'juillet',
		'août',
		'septembre',
		'octobre',
		'novembre',
		'décembre',
	];

	function parseYmd(value) {
		if (!value || !/^\d{4}-\d{2}-\d{2}$/.test(value)) {
			return null;
		}
		const parts = value.split('-').map(Number);
		const d = new Date(parts[0], parts[1] - 1, parts[2]);
		if (
			Number.isNaN(d.getTime()) ||
			d.getFullYear() !== parts[0] ||
			d.getMonth() !== parts[1] - 1 ||
			d.getDate() !== parts[2]
		) {
			return null;
		}
		d.setHours(0, 0, 0, 0);
		return d;
	}

	function formatDateFr(dateObj) {
		if (!dateObj) {
			return '';
		}
		const day = dateObj.getDate();
		const dayLabel = day === 1 ? '1er' : String(day);
		return dayLabel + ' ' + MONTHS_FR[dateObj.getMonth()] + ' ' + dateObj.getFullYear();
	}

	function formatDateShortFr(dateObj) {
		if (!dateObj) {
			return '';
		}
		const dd = String(dateObj.getDate()).padStart(2, '0');
		const mm = String(dateObj.getMonth() + 1).padStart(2, '0');
		return dd + '/' + mm + '/' + dateObj.getFullYear();
	}

	function escapeHtml(text) {
		return String(text || '')
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;')
			.replace(/'/g, '&#039;');
	}

	function initInstance(root) {
		const configEl = root.querySelector('[data-cgt-cfeses-config]');
		const form = root.querySelector('[data-cgt-cfeses-form]');
		const previewEl = root.querySelector('[data-cgt-cfeses-preview]');
		if (!configEl || !form || !previewEl) {
			return;
		}

		let config = {};
		try {
			config = JSON.parse(configEl.textContent || '{}');
		} catch (e) {
			return;
		}

		const statuses = config.statuses || {};
		const deliveryModes = Array.isArray(config.delivery_modes) ? config.delivery_modes : [];
		const deadlineDays = Number(config.deadline_days || 30);

		const lawHintEl = root.querySelector('[data-cgt-law-hint]');
		const jobLabelEl = root.querySelector('[data-cgt-job-label]');
		const employerLabelEl = root.querySelector('[data-cgt-employer-label]');
		const customStageWrap = root.querySelector('[data-cgt-custom-stage-wrap]');
		const j30El = root.querySelector('[data-cgt-j30-status]');
		const copyBtn = root.querySelector('[data-cgt-cfeses-copy]');
		const copyLabelEl = root.querySelector('[data-cgt-copy-label]');
		const printBtn = root.querySelector('[data-cgt-cfeses-print]');
		const resetBtn = root.querySelector('[data-cgt-cfeses-reset]');

		const fields = {};
		form.querySelectorAll('[data-field]').forEach((el) => {
			fields[el.getAttribute('data-field')] = el;
		});

		let recipientEditedManually = false;
		let daysEditedManually = false;
		let currentPlainText = '';

		const initialValues = {
			status: fields.status ? fields.status.value : 'prive',
			organisme: fields.organisme ? fields.organisme.value : config.default_organism || '',
			ville_redaction: fields.ville_redaction ? fields.ville_redaction.value : config.default_city || 'Foix',
			date_redaction: fields.date_redaction ? fields.date_redaction.value : '',
		};

		form.addEventListener('submit', (event) => {
			event.preventDefault();
		});

		function getStatusCfg() {
			const key = fields.status ? fields.status.value : 'prive';
			return statuses[key] || statuses.prive || {};
		}

		function getDeliveryCfg() {
			const id = fields.delivery_mode ? fields.delivery_mode.value : 'lrar';
			return deliveryModes.find((m) => m.id === id) || deliveryModes[0] || {
				id: 'lrar',
				header_mention: 'Lettre recommandée avec accusé de réception (LRAR)',
				include_receipt: false,
			};
		}

		function syncStatusLabels(forceRecipient) {
			const cfg = getStatusCfg();
			if (lawHintEl && cfg.law_reference) {
				lawHintEl.textContent = 'Base légale appliquée : ' + cfg.law_reference;
			}
			if (jobLabelEl && cfg.job_label) {
				jobLabelEl.textContent = cfg.job_label;
			}
			if (employerLabelEl && cfg.employer_label) {
				employerLabelEl.textContent = cfg.employer_label;
			}
			if (fields.destinataire_qualite && cfg.default_recipient_role && (forceRecipient || !recipientEditedManually)) {
				fields.destinataire_qualite.value = cfg.default_recipient_role;
			}
		}

		function syncStageVisibility() {
			if (!fields.stage_preset || !customStageWrap) {
				return;
			}
			const isCustom = fields.stage_preset.value.toLowerCase().includes('autre stage');
			customStageWrap.hidden = !isCustom;
		}

		function computeDurationDays(startDate, endDate) {
			if (!startDate) {
				return '';
			}
			const effectiveEnd = endDate && endDate >= startDate ? endDate : startDate;
			const diff = Math.round((effectiveEnd.getTime() - startDate.getTime()) / 86400000) + 1;
			return String(Math.max(1, diff));
		}

		function updateJ30Indicator() {
			if (!j30El) {
				return;
			}
			const startVal = fields.date_debut ? fields.date_debut.value : '';
			const startDate = parseYmd(startVal);
			if (!startDate) {
				j30El.innerHTML = '';
				return;
			}

			const today = new Date();
			today.setHours(0, 0, 0, 0);
			const diffDays = Math.floor((startDate.getTime() - today.getTime()) / 86400000);
			const deadlineDate = new Date(startDate.getTime() - deadlineDays * 86400000);
			const urgentPhone = config.urgent_phone || '07 60 49 64 69';
			const urgentTel = config.urgent_phone_tel || urgentPhone.replace(/[^0-9+]/g, '');
			const urgentUrl = config.urgent_contact_url || '/contact/#permanence';

			if (diffDays >= deadlineDays) {
				j30El.innerHTML =
					'<div class="cgt-j30-status" role="status">' +
					'<span class="cgt-j30-status__badge">Délai légal respecté (J-' + escapeHtml(diffDays) + ')</span>' +
					'<span>Votre demande peut être transmise dès aujourd\'hui. Date limite légale de remise à l\'employeur : <strong>' +
					escapeHtml(formatDateFr(deadlineDate)) +
					' (' +
					escapeHtml(formatDateShortFr(deadlineDate)) +
					')</strong>.</span>' +
					'</div>';
				return;
			}

			if (diffDays >= 0) {
				j30El.innerHTML =
					'<div class="cgt-callout cgt-callout--warning" role="alert">' +
					'<h4 class="cgt-callout__title">Vigilance — Délai légal de 30 jours dépassé (J-' + escapeHtml(diffDays) + ')</h4>' +
					'<p>La date limite légale était fixée au <strong>' + escapeHtml(formatDateShortFr(deadlineDate)) + '</strong>. ' +
					'L\'employeur ou l\'administration est légalement en droit de refuser votre demande pour dépôt hors délai, mais un accord amiable reste possible.</p>' +
					'<p>Besoin d\'appui ? Contactez l\'Union Locale CGT au <a href="tel:' + escapeHtml(urgentTel) + '"><strong>' +
					escapeHtml(urgentPhone) +
					'</strong></a> ou via <a href="' + escapeHtml(urgentUrl) + '">notre page contact</a>.</p>' +
					'</div>';
				return;
			}

			j30El.innerHTML =
				'<div class="cgt-callout cgt-callout--warning" role="alert">' +
				'<h4 class="cgt-callout__title">Date de stage antérieure à aujourd\'hui</h4>' +
				'<p>La date de début sélectionnée est déjà passée. Vérifiez les dates de votre stage avant d\'imprimer le courrier.</p>' +
				'</div>';
		}

		function buildLetterData() {
			const statusCfg = getStatusCfg();
			const deliveryCfg = getDeliveryCfg();
			const reqType = fields.request_type ? fields.request_type.value : 'standard';

			const civilite = fields.civilite ? fields.civilite.value.trim() : '';
			const prenom = fields.prenom ? fields.prenom.value.trim() : '';
			const nom = fields.nom ? fields.nom.value.trim() : '';
			const fullName = [civilite, prenom, nom].filter(Boolean).join(' ') || '[Prénom Nom]';
			const signName = [prenom, nom].filter(Boolean).join(' ') || '[Prénom Nom]';

			const adresse = fields.adresse ? fields.adresse.value.trim() : '';
			const poste = fields.poste ? fields.poste.value.trim() : '';

			const employeurNom = fields.employeur_nom ? fields.employeur_nom.value.trim() : '';
			const destinataireQualite = fields.destinataire_qualite ? fields.destinataire_qualite.value.trim() : '';
			const employeurAdresse = fields.employeur_adresse ? fields.employeur_adresse.value.trim() : '';

			const stagePreset = fields.stage_preset ? fields.stage_preset.value.trim() : '';
			const stageCustom = fields.stage_custom ? fields.stage_custom.value.trim() : '';
			const stageTitle = stagePreset.toLowerCase().includes('autre stage')
				? (stageCustom || '[Intitulé du stage]')
				: (stagePreset || '[Intitulé du stage]');

			const startDate = parseYmd(fields.date_debut ? fields.date_debut.value : '');
			const endDate = parseYmd(fields.date_fin ? fields.date_fin.value : '');
			const nbJours = fields.nb_jours && fields.nb_jours.value ? fields.nb_jours.value.trim() : computeDurationDays(startDate, endDate);

			const organisme = fields.organisme && fields.organisme.value.trim()
				? fields.organisme.value.trim()
				: (config.default_organism || 'La Formation Syndicale CGT');

			const ville = fields.ville_redaction && fields.ville_redaction.value.trim()
				? fields.ville_redaction.value.trim()
				: '[Ville]';
			const redacDate = parseYmd(fields.date_redaction ? fields.date_redaction.value : '') || new Date();

			let periodPhrase = 'du [date de début] au [date de fin]';
			if (startDate && (!endDate || endDate.getTime() === startDate.getTime())) {
				periodPhrase = 'le ' + formatDateFr(startDate);
			} else if (startDate && endDate && endDate > startDate) {
				periodPhrase = 'du ' + formatDateFr(startDate) + ' au ' + formatDateFr(endDate) + ' inclus';
			}

			const daysPhrase = nbJours
				? ' (soit ' + nbJours + ' jour' + (Number(nbJours) > 1 ? 's' : '') + ')'
				: '';

			const senderLines = [
				fullName,
				poste ? poste : '',
				adresse ? adresse : '[Votre adresse postale]',
			].filter(Boolean);

			const recipientLines = [
				destinataireQualite || statusCfg.default_recipient_role || 'Madame, Monsieur le Directeur',
				employeurNom || '[Nom de l\'entreprise ou de l\'administration]',
				employeurAdresse || '[Adresse postale du destinataire]',
			].filter(Boolean);

			const salutation = destinataireQualite || statusCfg.default_recipient_role || 'Madame, Monsieur';
			const subject = statusCfg.subject || 'Demande de congé de formation économique, sociale, environnementale et syndicale (CFESES)';
			const lawRef = statusCfg.law_reference || '';
			const quotaClause = reqType === 'animateur'
				? (statusCfg.animateur_clause || '')
				: (statusCfg.standard_clause || '');
			const politeness = (config.politeness_formula || "Je vous prie d'agréer, {recipient_salutation}, l'expression de mes salutations distinguées.")
				.replace('{recipient_salutation}', salutation);

			const paragraphs = [
				salutation + ',',
				'Conformément aux dispositions en vigueur (' + lawRef + '), j\'ai l\'honneur de solliciter le bénéfice d\'un congé de formation syndicale ' +
					periodPhrase + daysPhrase + ', afin de participer au stage intitulé « ' + stageTitle + ' », organisé par ' + organisme + '.',
				quotaClause,
				statusCfg.remuneration_clause || '',
				statusCfg.certificate_clause || '',
				politeness,
			].filter(Boolean);

			return {
				senderLines,
				recipientLines,
				placeDate: 'Fait à ' + ville + ', le ' + formatDateFr(redacDate),
				deliveryMention: deliveryCfg.header_mention || '',
				subject,
				paragraphs,
				signName,
				includeReceipt: Boolean(deliveryCfg.include_receipt),
				receiptTitle: deliveryCfg.receipt_title || 'Récépissé de remise en main propre contre décharge',
				receiptText: deliveryCfg.receipt_text || "Reçu en main propre en double exemplaire le : ____ / ____ / ________\nNom, qualité, signature et cachet :",
			};
		}

		function renderPreview() {
			const data = buildLetterData();

			const htmlParts = [
				'<div class="cgt-letter-doc__header">',
				'<div class="cgt-letter-doc__sender">' + escapeHtml(data.senderLines.join('\n')) + '</div>',
				'<div class="cgt-letter-doc__recipient">' + escapeHtml(data.recipientLines.join('\n')) + '</div>',
				'</div>',
				'<p class="cgt-letter-doc__place-date">' + escapeHtml(data.placeDate) + '</p>',
				data.deliveryMention ? '<p class="cgt-letter-doc__delivery">' + escapeHtml(data.deliveryMention) + '</p>' : '',
				'<p class="cgt-letter-doc__subject">Objet : ' + escapeHtml(data.subject) + '</p>',
				'<div class="cgt-letter-doc__body">',
				data.paragraphs.map((p) => '<p>' + escapeHtml(p) + '</p>').join(''),
				'</div>',
				'<div class="cgt-letter-doc__signature">',
				'<p class="cgt-letter-doc__signature-name">' + escapeHtml(data.signName) + '</p>',
				'<p class="cgt-help">(Signature)</p>',
				'</div>',
			];

			if (data.includeReceipt) {
				htmlParts.push(
					'<div class="cgt-letter-doc__receipt">',
					'<p class="cgt-letter-doc__receipt-title">' + escapeHtml(data.receiptTitle) + '</p>',
					escapeHtml(data.receiptText),
					'</div>'
				);
			}

			previewEl.innerHTML = htmlParts.join('');

			const plainParts = [
				data.senderLines.join('\n'),
				'',
				data.recipientLines.join('\n'),
				'',
				data.placeDate,
				data.deliveryMention,
				'',
				'Objet : ' + data.subject,
				'',
				data.paragraphs.join('\n\n'),
				'',
				data.signName,
			];
			if (data.includeReceipt) {
				plainParts.push('', '---', data.receiptTitle, data.receiptText);
			}
			currentPlainText = plainParts.filter((line, idx, arr) => !(line === '' && arr[idx - 1] === '')).join('\n');
		}

		if (fields.status) {
			fields.status.addEventListener('change', () => {
				syncStatusLabels(false);
				renderPreview();
			});
		}

		if (fields.destinataire_qualite) {
			fields.destinataire_qualite.addEventListener('input', () => {
				recipientEditedManually = true;
			});
		}

		if (fields.nb_jours) {
			fields.nb_jours.addEventListener('input', () => {
				daysEditedManually = fields.nb_jours.value.trim() !== '';
			});
		}

		if (fields.stage_preset) {
			fields.stage_preset.addEventListener('change', () => {
				syncStageVisibility();
				renderPreview();
			});
		}

		function handleDateChange() {
			const startDate = parseYmd(fields.date_debut ? fields.date_debut.value : '');
			let endDate = parseYmd(fields.date_fin ? fields.date_fin.value : '');
			if (startDate && (!endDate || endDate < startDate) && fields.date_fin) {
				fields.date_fin.value = fields.date_debut.value;
				endDate = startDate;
			}
			if (startDate && fields.nb_jours && !daysEditedManually) {
				fields.nb_jours.value = computeDurationDays(startDate, endDate);
			}
			updateJ30Indicator();
			renderPreview();
		}

		if (fields.date_debut) {
			fields.date_debut.addEventListener('change', handleDateChange);
		}
		if (fields.date_fin) {
			fields.date_fin.addEventListener('change', handleDateChange);
		}

		form.addEventListener('input', renderPreview);
		form.addEventListener('change', renderPreview);

		// Pré-remplissage depuis un stage issu de cgt-wp-calendar
		root.querySelectorAll('[data-cgt-prefill-stage]').forEach((btn) => {
			btn.addEventListener('click', () => {
				const stageTitle = btn.getAttribute('data-stage-title') || '';
				const stageStart = btn.getAttribute('data-stage-start') || '';
				const stageEnd = btn.getAttribute('data-stage-end') || stageStart;

				if (fields.stage_preset) {
					const opts = Array.from(fields.stage_preset.options);
					const exactOpt = opts.find((o) => o.value.toLowerCase() === stageTitle.toLowerCase());
					const customOpt = opts.find((o) => o.value.toLowerCase().includes('autre stage'));
					if (exactOpt) {
						fields.stage_preset.value = exactOpt.value;
					} else if (customOpt) {
						fields.stage_preset.value = customOpt.value;
						if (fields.stage_custom) {
							fields.stage_custom.value = stageTitle;
						}
					}
					syncStageVisibility();
				}

				daysEditedManually = false;
				if (fields.date_debut && stageStart) {
					fields.date_debut.value = stageStart;
				}
				if (fields.date_fin && stageEnd) {
					fields.date_fin.value = stageEnd;
				}

				handleDateChange();
				form.scrollIntoView({ behavior: 'smooth', block: 'start' });
			});
		});

		if (printBtn) {
			printBtn.addEventListener('click', () => {
				window.print();
			});
		}

		if (copyBtn) {
			copyBtn.addEventListener('click', async () => {
				const originalLabel = copyLabelEl ? copyLabelEl.textContent : 'Copier le texte du courrier';
				let copied = false;

				if (navigator.clipboard && navigator.clipboard.writeText) {
					try {
						await navigator.clipboard.writeText(currentPlainText);
						copied = true;
					} catch (e) {
						copied = false;
					}
				}

				if (!copied) {
					const ta = document.createElement('textarea');
					ta.value = currentPlainText;
					ta.setAttribute('readonly', '');
					ta.style.position = 'fixed';
					ta.style.left = '-9999px';
					document.body.appendChild(ta);
					ta.select();
					try {
						copied = document.execCommand('copy');
					} catch (e) {
						copied = false;
					}
					document.body.removeChild(ta);
				}

				if (copied && copyLabelEl) {
					copyLabelEl.textContent = 'Copié !';
					window.setTimeout(() => {
						copyLabelEl.textContent = originalLabel;
					}, 2200);
				}
			});
		}

		if (resetBtn) {
			resetBtn.addEventListener('click', () => {
				form.reset();
				recipientEditedManually = false;
				daysEditedManually = false;
				if (fields.status) {
					fields.status.value = initialValues.status;
				}
				if (fields.organisme) {
					fields.organisme.value = initialValues.organisme;
				}
				if (fields.ville_redaction) {
					fields.ville_redaction.value = initialValues.ville_redaction;
				}
				if (fields.date_redaction) {
					fields.date_redaction.value = initialValues.date_redaction;
				}
				syncStatusLabels(true);
				syncStageVisibility();
				updateJ30Indicator();
				renderPreview();
			});
		}

		syncStatusLabels(true);
		syncStageVisibility();
		updateJ30Indicator();
		renderPreview();
	}

	function boot() {
		document.querySelectorAll('[data-cgt-cfeses-root]').forEach(initInstance);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
})();
