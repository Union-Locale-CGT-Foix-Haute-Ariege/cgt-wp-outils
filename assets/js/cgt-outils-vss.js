/**
 * Moteur JS Vanilla ES6 — Assistant d'orientation VSS anonyme, Quick Exit (Double Échap),
 * filtres instantanés Annuaire Ariège & filtres Ressources (`cgt-wp-outils`).
 *
 * GARANTIE RGPD & SÉCURITÉ VSS NON NÉGOCIABLE :
 * - 100 % côté client et anonyme.
 * - Zéro appel réseau, zéro localStorage, zéro sessionStorage, zéro cookie.
 * - Zéro modification de l'URL ou de l'historique (history.pushState / replaceState).
 * - Quick Exit utilise strictement window.location.replace(urlNeutre).
 */
(function () {
	'use strict';

	const DEFAULT_QUICK_EXIT_URL = 'https://meteofrance.com';

	function escapeHtml(text) {
		return String(text || '')
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;')
			.replace(/'/g, '&#039;');
	}

	function sanitizeQuickExitUrl(url) {
		const candidate = String(url || '').trim();
		if (candidate.startsWith('https://') || candidate.startsWith('http://')) {
			return candidate;
		}
		return DEFAULT_QUICK_EXIT_URL;
	}

	function executeQuickExit(url) {
		const target = sanitizeQuickExitUrl(url);
		window.location.replace(target);
	}

	/* ----------------------------------------------------------------------
	 * 1. Sécurité « Quitter vite » (clic de repli + raccourci Double Échap)
	 * ------------------------------------------------------------------- */
	function initQuickExit() {
		const vssRoot = document.querySelector('[data-cgt-vss-root]');
		const triggerEl = document.querySelector('[data-cgt-quick-exit]');
		const globalExitUrl = sanitizeQuickExitUrl(
			(vssRoot && vssRoot.getAttribute('data-quick-exit-url')) ||
				(triggerEl && triggerEl.getAttribute('data-cgt-quick-exit')) ||
				DEFAULT_QUICK_EXIT_URL
		);

		// Gestionnaire de clic (repli autonome si cgt-wp-theme/assets/js/main.js n'est pas chargé)
		document.addEventListener('click', (event) => {
			const btn = event.target && event.target.closest ? event.target.closest('[data-cgt-quick-exit]') : null;
			if (!btn) {
				return;
			}
			event.preventDefault();
			executeQuickExit(btn.getAttribute('data-cgt-quick-exit') || globalExitUrl);
		});

		// Raccourci clavier Double Échap (< 700 ms) actif uniquement sur les pages portant un espace VSS / Quick Exit
		if (vssRoot || triggerEl) {
			let lastEscapeTime = 0;
			document.addEventListener('keydown', (event) => {
				if (event.key !== 'Escape') {
					return;
				}
				const now = Date.now();
				if (now - lastEscapeTime <= 700) {
					event.preventDefault();
					executeQuickExit(globalExitUrl);
					return;
				}
				lastEscapeTime = now;
			});
		}
	}

	/* ----------------------------------------------------------------------
	 * 2. Assistant d'orientation VSS (arbre 3 étapes en mémoire vive uniquement)
	 * ------------------------------------------------------------------- */
	function initVssWizard(root) {
		const treeEl = root.querySelector('[data-cgt-vss-tree]');
		const dirEl = root.querySelector('[data-cgt-vss-directory]');
		const stageEl = root.querySelector('[data-cgt-vss-stage]');
		const roadmapEl = root.querySelector('[data-cgt-vss-roadmap]');
		const navEl = root.querySelector('[data-cgt-vss-nav]');
		const backBtn = root.querySelector('[data-cgt-vss-back]');
		const restartBtn = root.querySelector('[data-cgt-vss-restart]');
		const stepIndicators = root.querySelectorAll('[data-step-indicator]');

		if (!treeEl || !stageEl || !roadmapEl) {
			return;
		}

		let tree = {};
		let directory = [];
		try {
			tree = JSON.parse(treeEl.textContent || '{}');
		} catch (e) {
			return;
		}
		try {
			directory = dirEl ? JSON.parse(dirEl.textContent || '[]') : [];
		} catch (e) {
			directory = [];
		}

		const state = {
			step: 1,
			role: '',
			danger: '',
			cadre: '',
			auteur: '',
			showingDangerScreen: false,
		};

		function updateStepper(activeStep) {
			stepIndicators.forEach((el) => {
				const num = Number(el.getAttribute('data-step-indicator') || 0);
				el.classList.toggle('is-active', num === activeStep);
				el.classList.toggle('is-done', num < activeStep);
				if (num === activeStep) {
					el.setAttribute('aria-current', 'step');
				} else {
					el.removeAttribute('aria-current');
				}
			});
		}

		function setRoadmapPrintable(enabled) {
			roadmapEl.classList.toggle('cgt-printable-document', Boolean(enabled));
		}

		function matchLocalContacts(targetTags) {
			if (!Array.isArray(directory) || directory.length === 0) {
				return [];
			}

			const tagSet = new Set(targetTags);
			const scored = directory
				.map((item) => {
					const itemTags = Array.isArray(item.vss_tags) ? item.vss_tags : [];
					let score = 0;
					itemTags.forEach((t) => {
						if (tagSet.has(t)) {
							score += t === 'enfant' || t === 'urgence' ? 4 : 2;
						}
					});
					return { item, score };
				})
				.filter((entry) => entry.score > 0);

			scored.sort((a, b) => {
				if (b.score !== a.score) {
					return b.score - a.score;
				}
				return Number(a.item.priority || 50) - Number(b.item.priority || 50);
			});

			const top = scored.slice(0, 4).map((e) => e.item);
			if (top.length >= 2) {
				return top;
			}
			return directory.slice(0, 3);
		}

		function renderStep1() {
			state.step = 1;
			state.showingDangerScreen = false;
			updateStepper(1);
			setRoadmapPrintable(false);
			roadmapEl.hidden = true;
			roadmapEl.innerHTML = '';
			stageEl.hidden = false;
			if (navEl) {
				navEl.hidden = true;
			}

			const step1 = (tree.steps && tree.steps[0]) || {};
			const choices = Array.isArray(step1.choices) ? step1.choices : [];

			stageEl.innerHTML =
				'<div class="cgt-vss-step" data-step-panel="1">' +
				'<h3 class="cgt-vss-question__title">' + escapeHtml(step1.question || 'Quelle est votre situation ?') + '</h3>' +
				'<div class="cgt-choice-grid">' +
				choices
					.map((c) => {
						const selected = state.role === c.id;
						return (
							'<button type="button" class="cgt-choice-card' +
							(selected ? ' is-selected' : '') +
							'" data-vss-select-role="' +
							escapeHtml(c.id) +
							'" aria-pressed="' +
							(selected ? 'true' : 'false') +
							'">' +
							'<span class="cgt-choice-card__title">' + escapeHtml(c.title) + '</span>' +
							'<span class="cgt-choice-card__desc">' + escapeHtml(c.desc) + '</span>' +
							'</button>'
						);
					})
					.join('') +
				'</div>' +
				'</div>';
		}

		function renderImmediateDangerScreen() {
			state.step = 2;
			state.showingDangerScreen = true;
			updateStepper(2);
			setRoadmapPrintable(false);
			roadmapEl.hidden = true;
			stageEl.hidden = false;
			if (navEl) {
				navEl.hidden = false;
			}

			const screen = tree.immediate_danger_screen || {};
			const items = Array.isArray(screen.items) ? screen.items : [];

			stageEl.innerHTML =
				'<div class="cgt-vss-danger-screen" role="alert">' +
				'<h3 class="cgt-vss-danger-screen__title">' + escapeHtml(screen.title || 'Mise en sécurité immédiate') + '</h3>' +
				'<p>' + escapeHtml(screen.lead || '') + '</p>' +
				'<div class="cgt-vss-danger-list">' +
				items
					.map((it) => {
						return (
							'<div class="cgt-vss-danger-item">' +
							'<span class="cgt-badge cgt-badge--red">' + escapeHtml(it.badge) + '</span>' +
							'<h4 class="cgt-vss-danger-item__title">' + escapeHtml(it.title) + '</h4>' +
							'<p class="cgt-vss-danger-item__detail">' + escapeHtml(it.detail) + '</p>' +
							'<a href="' + escapeHtml(it.href) + '" class="cgt-btn cgt-btn--primary cgt-directory-tel">' + escapeHtml(it.cta) + '</a>' +
							'</div>'
						);
					})
					.join('') +
				'</div>' +
				'<button type="button" class="cgt-btn cgt-btn--subtle" data-vss-continue-after-danger>' +
				'Continuer vers ma feuille de route & contacts en Ariège →' +
				'</button>' +
				'</div>';
		}

		function renderStep2() {
			state.step = 2;
			state.showingDangerScreen = false;
			updateStepper(2);
			setRoadmapPrintable(false);
			roadmapEl.hidden = true;
			stageEl.hidden = false;
			if (navEl) {
				navEl.hidden = false;
			}

			const step2 = (tree.steps && tree.steps[1]) || {};
			const dangerQ = step2.danger_question || {};
			const cadreQ = step2.cadre_question || {};
			const auteurQ = step2.auteur_question || {};
			const showAuteur = Array.isArray(auteurQ.show_for_cadres) && auteurQ.show_for_cadres.includes(state.cadre);
			const canFinish = Boolean(state.danger && state.cadre && (!showAuteur || state.auteur));

			const renderCards = (choices, attrName, currentVal) => {
				return (choices || [])
					.map((c) => {
						const selected = currentVal === c.id;
						return (
							'<button type="button" class="cgt-choice-card' +
							(selected ? ' is-selected' : '') +
							'" ' +
							attrName +
							'="' +
							escapeHtml(c.id) +
							'" aria-pressed="' +
							(selected ? 'true' : 'false') +
							'">' +
							'<span class="cgt-choice-card__title">' + escapeHtml(c.title) + '</span>' +
							'<span class="cgt-choice-card__desc">' + escapeHtml(c.desc) + '</span>' +
							'</button>'
						);
					})
					.join('');
			};

			let html = '<div class="cgt-vss-step" data-step-panel="2">';

			html +=
				'<div class="cgt-vss-question">' +
				'<h3 class="cgt-vss-question__title">' + escapeHtml(dangerQ.title || 'Y a-t-il un danger immédiat ?') + '</h3>' +
				'<div class="cgt-choice-grid">' +
				renderCards(dangerQ.choices, 'data-vss-select-danger', state.danger) +
				'</div>' +
				'</div>';

			html +=
				'<div class="cgt-vss-question">' +
				'<h3 class="cgt-vss-question__title">' + escapeHtml(cadreQ.title || 'Dans quel cadre les faits ont-ils lieu ?') + '</h3>' +
				'<div class="cgt-choice-grid">' +
				renderCards(cadreQ.choices, 'data-vss-select-cadre', state.cadre) +
				'</div>' +
				'</div>';

			if (showAuteur) {
				html +=
					'<div class="cgt-vss-question">' +
					'<h3 class="cgt-vss-question__title">' + escapeHtml(auteurQ.title || "Lien avec l'auteur") + '</h3>' +
					'<div class="cgt-choice-grid">' +
					renderCards(auteurQ.choices, 'data-vss-select-auteur', state.auteur) +
					'</div>' +
					'</div>';
			}

			html +=
				'<div class="cgt-vss-step__submit">' +
				'<button type="button" class="cgt-btn cgt-btn--primary" data-vss-show-roadmap' +
				(canFinish ? '' : ' disabled') +
				'>Afficher ma feuille de route personnalisée →</button>' +
				'</div>';

			html += '</div>';
			stageEl.innerHTML = html;
		}

		function renderStep3() {
			state.step = 3;
			state.showingDangerScreen = false;
			updateStepper(3);
			stageEl.hidden = true;
			roadmapEl.hidden = false;
			// Active .cgt-printable-document UNIQUEMENT à l'étape 3 (évite le piège body:has(.cgt-printable-document))
			setRoadmapPrintable(true);
			if (navEl) {
				navEl.hidden = false;
			}

			const roadmaps = tree.roadmaps || {};
			const roleCfg = (roadmaps.roles && roadmaps.roles[state.role]) || {};
			const cadreCfg = (roadmaps.cadres && roadmaps.cadres[state.cadre]) || {};
			const auteurCfg = state.auteur && roadmaps.auteurs ? roadmaps.auteurs[state.auteur] || null : null;

			const tags = new Set();
			(roleCfg.vss_tags || []).forEach((t) => tags.add(t));
			(cadreCfg.vss_tags || []).forEach((t) => tags.add(t));
			if (auteurCfg && Array.isArray(auteurCfg.vss_tags)) {
				auteurCfg.vss_tags.forEach((t) => tags.add(t));
			}
			if (state.danger === 'oui_immediat') {
				tags.add('urgence');
				tags.add('soins');
			}
			if (state.danger === 'mineur_concerne') {
				tags.add('enfant');
			}

			const contacts = matchLocalContacts(Array.from(tags));
			const permanenceUrl = tree.permanence_url || '/contact/#permanence';
			const ulPhone = tree.ul_phone || '07 60 49 64 69';
			const ulPhoneTel = tree.ul_phone_tel || '0760496469';

			let html =
				'<div class="cgt-vss-roadmap">' +
				'<div class="cgt-vss-roadmap__head">' +
				'<div>' +
				'<h3 class="cgt-vss-roadmap__title">' + escapeHtml(roleCfg.heading || 'Votre feuille de route personnalisée') + '</h3>' +
				'<p class="cgt-vss-roadmap__summary">' + escapeHtml(roleCfg.summary || '') + '</p>' +
				'</div>' +
				'<button type="button" class="cgt-btn cgt-btn--subtle cgt-no-print" data-vss-print-roadmap>Imprimer ma feuille de route</button>' +
				'</div>';

			if (state.danger === 'mineur_concerne') {
				html +=
					'<div class="cgt-callout cgt-callout--danger">' +
					'<h4 class="cgt-callout__title">Protection d\'un enfant ou mineur — Numéro prioritaire : 119</h4>' +
					'<p>Appelez le <strong><a href="tel:119">119 (Allô Enfance en danger)</a></strong>, gratuit 24h/24, et rapprochez-vous de l\'association ariégeoise <strong>Notre Puissant Son</strong> (ci-dessous).</p>' +
					'</div>';
			}

			if (Array.isArray(roleCfg.actions) && roleCfg.actions.length > 0) {
				html +=
					'<div class="cgt-vss-roadmap__block">' +
					'<h4>1. Vos réflexes immédiats</h4>' +
					'<ul class="cgt-vss-roadmap__list">' +
					roleCfg.actions.map((a) => '<li>' + escapeHtml(a) + '</li>').join('') +
					'</ul>' +
					'</div>';
			}

			if (cadreCfg && Array.isArray(cadreCfg.points) && cadreCfg.points.length > 0) {
				html +=
					'<div class="cgt-vss-roadmap__block">' +
					'<h4>2. ' + escapeHtml(cadreCfg.title || 'Selon votre cadre') + '</h4>' +
					'<ul class="cgt-vss-roadmap__list">' +
					cadreCfg.points.map((p) => '<li>' + escapeHtml(p) + '</li>').join('') +
					'</ul>' +
					'</div>';
			}

			if (auteurCfg && Array.isArray(auteurCfg.points) && auteurCfg.points.length > 0) {
				html +=
					'<div class="cgt-vss-roadmap__block">' +
					'<h4>3. ' + escapeHtml(auteurCfg.title || 'Précautions spécifiques') + '</h4>' +
					'<ul class="cgt-vss-roadmap__list">' +
					auteurCfg.points.map((p) => '<li>' + escapeHtml(p) + '</li>').join('') +
					'</ul>' +
					'</div>';
			}

			if (contacts.length > 0) {
				html +=
					'<div class="cgt-vss-roadmap__block">' +
					'<h4>Interlocuteurs locaux recommandés en Ariège (09)</h4>' +
					'<div class="cgt-vss-roadmap__contacts">' +
					contacts
						.map((c) => {
							const phones = [];
							if (c.phone && c.phone_tel) {
								phones.push(
									'<a href="tel:' + escapeHtml(c.phone_tel) + '" class="cgt-btn cgt-btn--primary cgt-directory-tel">' + escapeHtml(c.phone) + '</a>'
								);
							}
							if (c.phone_secondary && c.phone_secondary_tel) {
								phones.push(
									'<a href="tel:' + escapeHtml(c.phone_secondary_tel) + '" class="cgt-btn cgt-btn--subtle cgt-directory-tel">' + escapeHtml(c.phone_secondary) + '</a>'
								);
							}
							return (
								'<article class="cgt-vss-contact-mini">' +
								'<h5 class="cgt-vss-contact-mini__title">' + escapeHtml(c.title) + '</h5>' +
								(c.description ? '<p class="cgt-vss-contact-mini__meta">' + escapeHtml(c.description) + '</p>' : '') +
								(c.permanences ? '<p class="cgt-vss-contact-mini__meta"><strong>Permanences :</strong> ' + escapeHtml(c.permanences) + '</p>' : '') +
								(phones.length ? '<div class="cgt-directory-card__actions">' + phones.join('') + '</div>' : '') +
								'</article>'
							);
						})
						.join('') +
					'</div>' +
					'</div>';
			}

			html +=
				'<div class="cgt-vss-roadmap__cta cgt-no-print">' +
				'<div>' +
				'<strong>Permanence confidentielle de l\'Union Locale CGT Foix Haute-Ariège</strong><br />' +
				'<span>Écoute bienveillante, défense au travail et confidentialité absolue — Tél. ' + escapeHtml(ulPhone) + '</span>' +
				'</div>' +
				'<div class="cgt-directory-card__actions">' +
				'<a href="' + escapeHtml(permanenceUrl) + '" class="cgt-btn cgt-btn--primary">Contacter la permanence UL</a>' +
				'<a href="tel:' + escapeHtml(ulPhoneTel) + '" class="cgt-btn cgt-btn--subtle">' + escapeHtml(ulPhone) + '</a>' +
				'</div>' +
				'</div>';

			html += '</div>';
			roadmapEl.innerHTML = html;
		}

		stageEl.addEventListener('click', (event) => {
			const target = event.target && event.target.closest ? event.target : null;
			if (!target) {
				return;
			}

			const roleBtn = target.closest('[data-vss-select-role]');
			if (roleBtn) {
				state.role = roleBtn.getAttribute('data-vss-select-role') || '';
				renderStep2();
				return;
			}

			const dangerBtn = target.closest('[data-vss-select-danger]');
			if (dangerBtn) {
				state.danger = dangerBtn.getAttribute('data-vss-select-danger') || '';
				if (state.danger === 'oui_immediat') {
					renderImmediateDangerScreen();
				} else {
					renderStep2();
				}
				return;
			}

			if (target.closest('[data-vss-continue-after-danger]')) {
				renderStep2();
				return;
			}

			const cadreBtn = target.closest('[data-vss-select-cadre]');
			if (cadreBtn) {
				state.cadre = cadreBtn.getAttribute('data-vss-select-cadre') || '';
				if (!['prive', 'fonction_publique'].includes(state.cadre)) {
					state.auteur = '';
				}
				renderStep2();
				return;
			}

			const auteurBtn = target.closest('[data-vss-select-auteur]');
			if (auteurBtn) {
				state.auteur = auteurBtn.getAttribute('data-vss-select-auteur') || '';
				renderStep2();
				return;
			}

			const submitBtn = target.closest('[data-vss-show-roadmap]');
			if (submitBtn && !submitBtn.disabled) {
				renderStep3();
			}
		});

		roadmapEl.addEventListener('click', (event) => {
			const printBtn = event.target && event.target.closest ? event.target.closest('[data-vss-print-roadmap]') : null;
			if (printBtn) {
				setRoadmapPrintable(true);
				window.print();
			}
		});

		if (backBtn) {
			backBtn.addEventListener('click', () => {
				if (state.step === 3) {
					renderStep2();
				} else if (state.step === 2 && state.showingDangerScreen) {
					state.danger = '';
					renderStep2();
				} else {
					renderStep1();
				}
			});
		}

		if (restartBtn) {
			restartBtn.addEventListener('click', () => {
				state.role = '';
				state.danger = '';
				state.cadre = '';
				state.auteur = '';
				renderStep1();
			});
		}

		renderStep1();
	}

	/* ----------------------------------------------------------------------
	 * 3. Filtres dynamiques sans rechargement sur l'Annuaire Ariège (09)
	 * ------------------------------------------------------------------- */
	function initDirectoryFilters(container) {
		const cards = Array.from(container.querySelectorAll('[data-dir-card]'));
		if (cards.length === 0) {
			return;
		}

		const cityButtons = Array.from(container.querySelectorAll('[data-dir-city]'));
		const missionButtons = Array.from(container.querySelectorAll('[data-dir-mission]'));
		const countEl = container.querySelector('[data-dir-count]');
		const emptyEl = container.querySelector('[data-dir-empty]');

		let activeCity = 'all';
		let activeMission = 'all';

		function applyFilters() {
			let visibleCount = 0;

			cards.forEach((card) => {
				const cities = (card.getAttribute('data-cities') || '').split(',').filter(Boolean);
				const missions = (card.getAttribute('data-missions') || '').split(',').filter(Boolean);

				const matchCity = activeCity === 'all' || cities.includes(activeCity);
				const matchMission = activeMission === 'all' || missions.includes(activeMission);
				const show = matchCity && matchMission;

				card.hidden = !show;
				if (show) {
					visibleCount += 1;
				}
			});

			if (countEl) {
				countEl.textContent =
					visibleCount <= 1
						? visibleCount + ' structure affichée'
						: visibleCount + ' structures affichées';
			}
			if (emptyEl) {
				emptyEl.hidden = visibleCount > 0;
			}
		}

		cityButtons.forEach((btn) => {
			btn.addEventListener('click', () => {
				activeCity = btn.getAttribute('data-dir-city') || 'all';
				cityButtons.forEach((b) => {
					const isAct = b === btn;
					b.classList.toggle('is-active', isAct);
					b.setAttribute('aria-pressed', isAct ? 'true' : 'false');
				});
				applyFilters();
			});
		});

		missionButtons.forEach((btn) => {
			btn.addEventListener('click', () => {
				activeMission = btn.getAttribute('data-dir-mission') || 'all';
				missionButtons.forEach((b) => {
					const isAct = b === btn;
					b.classList.toggle('is-active', isAct);
					b.setAttribute('aria-pressed', isAct ? 'true' : 'false');
				});
				applyFilters();
			});
		});
	}

	/* ----------------------------------------------------------------------
	 * 4. Filtres dynamiques sur les grilles Ressources (`[cgt_ressources]` / Hub)
	 * ------------------------------------------------------------------- */
	function initResourceFilters(container) {
		const buttons = Array.from(container.querySelectorAll('[data-res-theme]'));
		const cards = Array.from(container.querySelectorAll('[data-res-card]'));
		if (buttons.length === 0 || cards.length === 0) {
			return;
		}

		buttons.forEach((btn) => {
			btn.addEventListener('click', () => {
				const chosen = btn.getAttribute('data-res-theme') || 'all';
				buttons.forEach((b) => {
					const isAct = b === btn;
					b.classList.toggle('is-active', isAct);
					b.setAttribute('aria-pressed', isAct ? 'true' : 'false');
				});
				cards.forEach((card) => {
					const theme = card.getAttribute('data-theme') || '';
					card.hidden = chosen !== 'all' && theme !== chosen;
				});
			});
		});
	}

	function boot() {
		initQuickExit();
		document.querySelectorAll('[data-cgt-vss-root]').forEach(initVssWizard);
		document.querySelectorAll('[data-cgt-directory]').forEach(initDirectoryFilters);
		document.querySelectorAll('[data-cgt-resources]').forEach(initResourceFilters);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
})();
