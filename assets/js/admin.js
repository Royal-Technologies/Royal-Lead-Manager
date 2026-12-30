/**
 * Royal Lead Manager — Admin JavaScript
 * Uses local SweetAlert2, local DataTables, instant client-side tabs,
 * right-slide-over drawer modals with strict close & scroll lock,
 * live template preview, Bangla SMS 70-char counter, and eSMS provider presets.
 */
(function ($) {
	'use strict';

	var data = window.rlmData || {};
	var i18n = data.i18n || {};

	function toast(icon, title, text) {
		if (window.Swal) {
			var resolvedIcon = icon || 'success';
			Swal.fire({
				toast: true,
				position: 'top-end',
				icon: resolvedIcon,
				title: title || '',
				text: text || '',
				showConfirmButton: false,
				timer: resolvedIcon === 'success' ? 1500 : 3200,
				timerProgressBar: true
			});
		}
	}

	function modal(icon, title, text) {
		if (window.Swal) {
			var opts = { icon: icon, title: title, text: text, confirmButtonColor: '#2563eb' };
			if (icon === 'success') {
				opts.timer = 1500;
				opts.timerProgressBar = true;
			}
			return Swal.fire(opts);
		}
		return Promise.resolve();
	}

	function ajaxPost(payload) {
		payload.nonce = data.nonce;
		return $.ajax({
			url: data.ajaxUrl,
			type: 'POST',
			dataType: 'json',
			data: payload
		});
	}

	function ajaxErrorMessage(jqXHR, fallback) {
		if (jqXHR && jqXHR.responseJSON && jqXHR.responseJSON.data && jqXHR.responseJSON.data.message) {
			return jqXHR.responseJSON.data.message;
		}
		if (jqXHR && jqXHR.responseText) {
			try {
				var parsed = JSON.parse(jqXHR.responseText);
				if (parsed && parsed.data && parsed.data.message) {
					return parsed.data.message;
				}
			} catch (e) {}
		}
		return fallback || 'Request failed.';
	}

	// =========================================================================
	// Right Slide-Over Drawer Modal Engine
	// - Slides in from the right
	// - Sticky header & sticky footer (body scrolls internally)
	// - ONLY closes via explicit close button ([data-rlm-drawer-close]) inside modal
	// - Backdrop click & Escape key NEVER close the modal
	// - Locks all background scrolling and hides background scrollbars while open
	// =========================================================================
	var savedScrollY = 0;
	var scrollLockActive = false;

	function getOpenDrawers() {
		return $('.rlm-drawer-overlay.is-open');
	}

	function getScrollableBody(target) {
		if (!target || !target.closest) return null;
		// Allow SweetAlert2 dialogs above the drawer to scroll normally if needed.
		if (target.closest('.swal2-container')) return target.closest('.swal2-popup') || target;
		return target.closest('.rlm-drawer-overlay.is-open .rlm-drawer-body');
	}

	function onLockedWheel(e) {
		if (!scrollLockActive) return;
		var body = getScrollableBody(e.target);
		if (!body) {
			e.preventDefault();
			return;
		}
		// Prevent scroll chaining to background when at top/bottom of drawer body.
		if (body.classList && body.classList.contains('rlm-drawer-body')) {
			var canScroll = body.scrollHeight > body.clientHeight;
			if (!canScroll) {
				e.preventDefault();
				return;
			}
			var delta = e.deltaY;
			if ((delta < 0 && body.scrollTop <= 0) || (delta > 0 && body.scrollTop + body.clientHeight >= body.scrollHeight - 1)) {
				e.preventDefault();
			}
		}
	}

	function onLockedTouchMove(e) {
		if (!scrollLockActive) return;
		var body = getScrollableBody(e.target);
		if (!body) {
			e.preventDefault();
			return;
		}
		if (body.classList && body.classList.contains('rlm-drawer-body') && body.scrollHeight <= body.clientHeight) {
			e.preventDefault();
		}
	}

	function onLockedKeyDown(e) {
		if (!scrollLockActive) return;
		// Block Escape from closing any drawer (only explicit close button may close).
		if (e.key === 'Escape' || e.keyCode === 27) {
			// Still allow SweetAlert2 popup to handle its own Escape if open.
			if (!document.querySelector('.swal2-container.swal2-shown')) {
				e.preventDefault();
				e.stopPropagation();
				var $open = getOpenDrawers().last();
				if ($open.length) {
					nudgeDrawer($open);
				}
			}
			return;
		}

		var scrollKeys = ['ArrowUp', 'ArrowDown', 'PageUp', 'PageDown', 'Home', 'End', ' '];
		if (scrollKeys.indexOf(e.key) === -1) return;

		var el = document.activeElement;
		if (el && /^(INPUT|TEXTAREA|SELECT)$/i.test(el.tagName)) return;
		if (el && el.isContentEditable) return;
		if (getScrollableBody(el)) return;

		e.preventDefault();
	}

	function lockBackgroundScroll() {
		if (scrollLockActive) return;
		savedScrollY = window.pageYOffset || document.documentElement.scrollTop || 0;
		scrollLockActive = true;
		document.documentElement.classList.add('rlm-drawer-open');
		document.body.classList.add('rlm-drawer-open');
		window.addEventListener('wheel', onLockedWheel, { passive: false });
		window.addEventListener('touchmove', onLockedTouchMove, { passive: false });
		document.addEventListener('keydown', onLockedKeyDown, true);
	}

	function unlockBackgroundScroll() {
		if (!scrollLockActive) return;
		scrollLockActive = false;
		document.documentElement.classList.remove('rlm-drawer-open');
		document.body.classList.remove('rlm-drawer-open');
		window.removeEventListener('wheel', onLockedWheel, { passive: false });
		window.removeEventListener('touchmove', onLockedTouchMove, { passive: false });
		document.removeEventListener('keydown', onLockedKeyDown, true);
		window.scrollTo(0, savedScrollY);
	}

	function nudgeDrawer($overlay) {
		var $panel = $overlay.find('.rlm-drawer');
		$panel.removeClass('is-nudged');
		// Force reflow to restart animation.
		if ($panel[0]) {
			void $panel[0].offsetWidth;
		}
		$panel.addClass('is-nudged');
	}

	function openDrawer(target) {
		var $overlay = (typeof target === 'string') ? $('#' + target) : $(target);
		if (!$overlay.length) return;
		lockBackgroundScroll();
		$overlay.attr('aria-hidden', 'false').addClass('is-open');
		// Reset internal body scroll to top when opening.
		var bodyEl = $overlay.find('.rlm-drawer-body')[0];
		if (bodyEl) {
			bodyEl.scrollTop = 0;
		}
		setTimeout(function () {
			var $first = $overlay.find('input:not([type="hidden"]):not(:disabled), select:not(:disabled), textarea:not(:disabled)').first();
			if ($first.length) {
				$first.trigger('focus');
			}
		}, 120);
	}

	function closeDrawer(target) {
		var $overlay = (typeof target === 'string') ? $('#' + target) : $(target);
		if (!$overlay.length) return;
		$overlay.removeClass('is-open').attr('aria-hidden', 'true');
		if (getOpenDrawers().length === 0) {
			unlockBackgroundScroll();
		}
	}

	// Open drawer trigger buttons
	$(document).on('click', '[data-rlm-drawer-open]', function (e) {
		e.preventDefault();
		var id = $(this).data('rlm-drawer-open');
		if (id) {
			openDrawer(id);
		}
	});

	// ONLY explicit close buttons inside the modal can close it
	$(document).on('click', '[data-rlm-drawer-close]', function (e) {
		e.preventDefault();
		var $overlay = $(this).closest('.rlm-drawer-overlay');
		if ($overlay.length) {
			closeDrawer($overlay);
		}
	});

	// Clicking backdrop NEVER closes — gives a subtle shake cue instead
	$(document).on('mousedown', '.rlm-drawer-overlay', function (e) {
		if (e.target === this) {
			nudgeDrawer($(this));
		}
	});

	// =========================================================================
	// Lead Add / Edit Drawer Helpers
	// =========================================================================
	function resetLeadDrawer() {
		var form = document.getElementById('rlm-lead-drawer-form');
		if (form) {
			form.reset();
		}
		$('#rlm-lead-id').val('0');
		$('#rlm-type').val('other');
		$('#rlm-status').val('new');
		$('#rlm-wa-status').val('unknown');
		$('#rlm-outreach-channel').val('');
		$('#rlm-assigned').val('0');
		$('#rlm-opt-out').prop('checked', false);
		$('#rlm-lead-drawer-loading').hide();
		$('#rlm-lead-drawer-fields').show();
		$('#rlm-lead-submit-btn').prop('disabled', false);
		syncLeadDrawerAreaSuggestions();
	}

	function openAddLeadDrawer() {
		resetLeadDrawer();
		$('#rlm-drawer-lead-title').text('Add New Lead');
		$('#rlm-drawer-lead-subtitle').text('Enter institution or contact details below.');
		$('#rlm-lead-submit-label').text('Save Lead');
		openDrawer('rlm-drawer-lead');
	}

	function populateLeadDrawer(lead) {
		$('#rlm-lead-id').val(lead.id || 0);
		$('#rlm-name').val(lead.name || '');
		$('#rlm-phone').val(lead.phone || '');
		$('#rlm-type').val(lead.type || 'other');
		$('#rlm-email').val(lead.email || '');
		$('#rlm-area').val(lead.area || '');
		$('#rlm-country').val(lead.country || '');
		$('#rlm-product').val(lead.product || '');
		$('#rlm-status').val(lead.status || 'new');
		$('#rlm-wa-status').val(lead.whatsapp_status || 'unknown');
		$('#rlm-outreach-channel').val(lead.outreach_channel || '');
		$('#rlm-source').val(lead.source || '');
		$('#rlm-assigned').val(lead.assigned_to ? String(lead.assigned_to) : '0');
		$('#rlm-website').val(lead.website || '');
		$('#rlm-contact-form-url').val(lead.contact_form_url || '');
		$('#rlm-facebook').val(lead.facebook || '');
		$('#rlm-segment').val(lead.segment || '');
		$('#rlm-priority-tier').val(lead.priority_tier || '');
		$('#rlm-icp-score').val(lead.icp_score !== null && typeof lead.icp_score !== 'undefined' ? String(lead.icp_score) : '');
		$('#rlm-relevant-offer').val(lead.relevant_offer || '');
		$('#rlm-buying-signal').val(lead.buying_signal || '');
		$('#rlm-confirmation-evidence').val(lead.confirmation_evidence || '');
		$('#rlm-last-contact').val(lead.last_contact || '');
		$('#rlm-next-followup').val(lead.next_followup || '');
		$('#rlm-address').val(lead.address || '');
		$('#rlm-notes').val(lead.notes || '');
		var rawTags = (lead.tags || '').replace(/^,+|,+$/g, '');
		$('#rlm-tags').val(rawTags ? rawTags.split(',').join(', ') : '');
		$('.rlm-cf-input').val('');
		if (lead.custom_fields) {
			var cfObj = {};
			try { cfObj = typeof lead.custom_fields === 'string' ? JSON.parse(lead.custom_fields) : lead.custom_fields; } catch (e) { cfObj = {}; }
			if (cfObj && typeof cfObj === 'object') {
				Object.keys(cfObj).forEach(function (k) {
					$('.rlm-cf-input[data-cf-key="' + k + '"]').val(cfObj[k]);
				});
			}
		}
		$('#rlm-opt-out').prop('checked', parseInt(lead.opt_out, 10) === 1);
		syncLeadDrawerAreaSuggestions();
	}

	function parseJsonAttr($el, attrName, fallback) {
		var raw = $el.length ? $el.attr(attrName) : '';
		if (!raw) return fallback;
		try {
			var parsed = JSON.parse(raw);
			return parsed && typeof parsed === 'object' ? parsed : fallback;
		} catch (e) {
			return fallback;
		}
	}

	function getAreaMap($scope) {
		var $form = ($scope && $scope.length) ? $scope.closest('form') : $('form.rlm-filter-bar[data-areas-by-country]').first();
		var allAreas = parseJsonAttr($form, 'data-all-areas', null);
		var byCountry = parseJsonAttr($form, 'data-areas-by-country', null);
		if (!Array.isArray(allAreas)) {
			allAreas = Array.isArray(data.allAreas) ? data.allAreas : [];
		}
		if (!byCountry || typeof byCountry !== 'object' || Array.isArray(byCountry)) {
			byCountry = (data.areasByCountry && typeof data.areasByCountry === 'object') ? data.areasByCountry : {};
		}
		return { allAreas: allAreas, byCountry: byCountry };
	}

	function syncDependentAreaFilter($countrySel) {
		if (!$countrySel || !$countrySel.length) return;
		var $form = $countrySel.closest('form');
		var $areaSel = $form.find('[data-rlm-area-filter]');
		if (!$areaSel.length) return;

		var maps = getAreaMap($countrySel);
		var countryKey = $.trim($countrySel.val() || '').toLowerCase();
		var prevArea = $.trim($areaSel.val() || '');
		var prevLower = prevArea.toLowerCase();
		var options = countryKey === ''
			? maps.allAreas
			: (Array.isArray(maps.byCountry[countryKey]) ? maps.byCountry[countryKey] : []);

		$areaSel.empty();
		if (countryKey !== '' && options.length === 0) {
			$('<option>', { value: '', text: i18n.noAreasForCountry || 'No areas for this country' }).appendTo($areaSel);
			$areaSel.prop('disabled', true);
			return;
		}

		$areaSel.prop('disabled', false);
		$('<option>', { value: '', text: i18n.allAreas || 'All Areas' }).appendTo($areaSel);
		var matched = '';
		options.forEach(function (areaName) {
			$('<option>', { value: areaName, text: areaName }).appendTo($areaSel);
			if (prevLower && areaName.toLowerCase() === prevLower) {
				matched = areaName;
			}
		});
		$areaSel.val(matched);
	}

	function syncLeadDrawerAreaSuggestions() {
		var $list = $('#rlm-area-suggestions');
		if (!$list.length) return;
		var maps = getAreaMap($('form.rlm-filter-bar[data-areas-by-country]').first());
		var countryKey = $.trim($('#rlm-country').val() || '').toLowerCase();
		var options = countryKey === ''
			? maps.allAreas
			: (Array.isArray(maps.byCountry[countryKey]) ? maps.byCountry[countryKey] : []);
		$list.empty();
		options.forEach(function (areaName) {
			$('<option>', { value: areaName }).appendTo($list);
		});
	}

	$(document).on('change', '[data-rlm-country-filter]', function () {
		syncDependentAreaFilter($(this));
	});

	$(document).on('input change', '#rlm-country', function () {
		syncLeadDrawerAreaSuggestions();
	});

	function openEditLeadDrawer(leadId) {
		resetLeadDrawer();
		$('#rlm-drawer-lead-title').text('Edit Lead Details');
		$('#rlm-drawer-lead-subtitle').text('Update lead information and save changes.');
		$('#rlm-lead-submit-label').text('Update Lead');
		$('#rlm-lead-drawer-fields').hide();
		$('#rlm-lead-drawer-loading').show();
		$('#rlm-lead-submit-btn').prop('disabled', true);
		openDrawer('rlm-drawer-lead');

		ajaxPost({ action: 'rlm_get_lead', lead_id: leadId }).done(function (resp) {
			if (resp.success && resp.data && resp.data.lead) {
				populateLeadDrawer(resp.data.lead);
				$('#rlm-lead-drawer-loading').hide();
				$('#rlm-lead-drawer-fields').show();
				$('#rlm-lead-submit-btn').prop('disabled', false);
			} else {
				closeDrawer('rlm-drawer-lead');
				modal('error', i18n.errorTitle, (resp.data && resp.data.message) || 'Could not load lead.');
			}
		}).fail(function () {
			closeDrawer('rlm-drawer-lead');
			modal('error', i18n.errorTitle, 'Could not load lead details.');
		});
	}

	$(document).on('click', '.rlm-js-open-lead-add', function (e) {
		e.preventDefault();
		openAddLeadDrawer();
	});

	$(document).on('click', '.rlm-js-open-lead-edit', function (e) {
		e.preventDefault();
		var leadId = parseInt($(this).data('lead-id'), 10) || 0;
		if (leadId > 0) {
			openEditLeadDrawer(leadId);
		}
	});

	// =========================================================================
	// Template Add / Edit Drawer Helpers
	// =========================================================================
	function calcSmsCounter(text, $target) {
		if (!$target.length) return;
		var len = Array.from(text || '').length;
		var isUnicode = /[^\x09\x0A\x0D\x20-\x7E]/.test(text || '');
		var single = isUnicode ? 70 : 160;
		var multi = isUnicode ? 67 : 153;
		var parts = len === 0 ? 0 : (len <= single ? 1 : Math.ceil(len / multi));
		var mode = isUnicode ? (i18n.unicodeLabel || 'Unicode / Bangla (70 chars/part)') : (i18n.gsmLabel || 'Standard GSM-7 (160 chars/part)');
		$target.text(len + ' ' + (i18n.charsLabel || 'chars') + ' · ' + parts + ' ' + (i18n.partsLabel || 'SMS part(s)') + ' — ' + mode);
	}

	function renderClientPreview() {
		var body = $('#rlm-tpl-body').val() || '';
		var subj = $('#rlm-tpl-subject').val() || '';
		var ch = $('#rlm-tpl-channel').val() || 'whatsapp';
		var sample = data.sampleLead || { name: 'Greenview High School', type: 'School', area: 'Mirpur, Dhaka', product: 'School Management' };

		function applyVars(str) {
			return str
				.replace(/\{name\}/g, sample.name)
				.replace(/\{type\}/g, sample.type)
				.replace(/\{area\}/g, sample.area)
				.replace(/\{product\}/g, sample.product)
				.replace(/\{sender_name\}/g, data.senderName || 'Team')
				.replace(/\{company\}/g, data.company || 'Royal Technologies');
		}

		$('#rlm-tpl-subject-wrap').toggle(ch === 'email');
		$('#rlm-tpl-preview-subject').toggle(ch === 'email' && subj !== '').text('Subject: ' + applyVars(subj));
		$('#rlm-tpl-preview-body').text(applyVars(body));

		if (ch === 'sms') {
			$('#rlm-sms-counter').show();
			calcSmsCounter(applyVars(body), $('#rlm-sms-counter'));
		} else {
			$('#rlm-sms-counter').hide();
		}
	}

	function openTemplateDrawer(tpl) {
		var form = document.getElementById('rlm-template-drawer-form');
		if (form) {
			form.reset();
		}
		if (tpl && tpl.id) {
			$('#rlm-drawer-template-title').text('Edit Template');
			$('#rlm-tpl-submit-label').text('Update Template');
			$('#rlm-tpl-id').val(tpl.id);
			$('#rlm-tpl-name').val(tpl.name || '');
			$('#rlm-tpl-channel').val(tpl.channel || 'whatsapp');
			$('#rlm-tpl-subject').val(tpl.subject || '');
			$('#rlm-tpl-body').val(tpl.body || '');
		} else {
			$('#rlm-drawer-template-title').text('Create Template');
			$('#rlm-tpl-submit-label').text('Save Template');
			$('#rlm-tpl-id').val('0');
			$('#rlm-tpl-name').val('');
			$('#rlm-tpl-channel').val('whatsapp');
			$('#rlm-tpl-subject').val('');
			$('#rlm-tpl-body').val('');
		}
		renderClientPreview();
		openDrawer('rlm-drawer-template');
	}

	$(document).on('click', '.rlm-js-open-template-add', function (e) {
		e.preventDefault();
		openTemplateDrawer(null);
	});

	$(document).on('click', '.rlm-js-open-template-edit', function (e) {
		e.preventDefault();
		var tpl = $(this).data('template');
		if (typeof tpl === 'string') {
			try { tpl = JSON.parse(tpl); } catch (err) { tpl = null; }
		}
		openTemplateDrawer(tpl);
	});

	$(document).on('input change', '#rlm-tpl-body, #rlm-tpl-subject, #rlm-tpl-channel', renderClientPreview);

	$(document).on('click', '.rlm-js-insert-tag', function () {
		var tag = $(this).data('tag');
		var el = document.getElementById('rlm-tpl-body');
		if (!el) return;
		var start = el.selectionStart || 0;
		var end = el.selectionEnd || 0;
		el.value = el.value.substring(0, start) + tag + el.value.substring(end);
		el.focus();
		el.selectionStart = el.selectionEnd = start + tag.length;
		renderClientPreview();
	});

	// 1. Show server flash message with SweetAlert2 on load
	if (data.flash && data.flash.message) {
		modal(data.flash.type || 'success', data.flash.title || '', data.flash.message);
	}

	// =========================================================================
	// Instant AJAX/PJAX Tab Navigation Engine
	// - Click any top tab (or internal RLM link) without full WP Admin reload
	// - Hover / focus / pointerdown prefetch for near-0ms switching
	// - Short-lived view cache (auto-invalidated on any AJAX mutation)
	// - Browser History (pushState / popstate) + WP sidebar active sync
	// =========================================================================
	var VIEW_CACHE_TTL = 20000; // 20 seconds
	var viewCache = {};
	var prefetchRequests = {};
	var hoverTimer = null;
	var activeNavXhr = null;
	var currentNavKey = '';

	function invalidateViewCache() {
		viewCache = {};
	}

	// 2. Scoped Client-Side Sub-Tab Switching with URL hash persistence
	function initSubTabs($scope, hashOverride) {
		$scope.find('[data-rlm-tabs]').each(function () {
			var $group = $(this);
			var $tabs = $group.find('> .rlm-tabs .rlm-tab');
			var $panels = $group.find('> .rlm-tab-panel');
			var $hiddenTabInput = $group.find('#rlm-settings-active-tab');
			if (!$hiddenTabInput.length) {
				$hiddenTabInput = $('#rlm-settings-active-tab');
			}

			function activateTab(tabId, pushHash) {
				if (!tabId) return;
				var $target = $tabs.filter('[data-tab="' + tabId + '"]');
				if (!$target.length) return;
				$tabs.removeClass('is-active');
				$target.addClass('is-active');
				$panels.removeClass('is-active');
				$panels.filter('[data-panel="' + tabId + '"]').addClass('is-active');
				if ($hiddenTabInput.length && $group.data('rlm-tabs') === 'settings') {
					$hiddenTabInput.val(tabId);
				}
				if (pushHash && window.history && window.history.replaceState) {
					var base = window.location.pathname + window.location.search;
					window.history.replaceState(window.history.state, '', base + '#' + tabId);
				}
				if ($.fn.DataTable) {
					$panels.filter('[data-panel="' + tabId + '"]').find('table.rlm-datatable').each(function () {
						if ($.fn.DataTable.isDataTable(this)) {
							$(this).DataTable().columns.adjust();
						}
					});
				}
				if (tabId === 'sms') {
					autoFetchSmsBalances($panels.filter('[data-panel="sms"]'));
				}
			}

			$tabs.off('click.rlmSubTab').on('click.rlmSubTab', function () {
				activateTab($(this).data('tab'), true);
			});

			var initialHash = (typeof hashOverride === 'string' ? hashOverride : (window.location.hash || '')).replace(/^#/, '');
			if (initialHash) {
				activateTab(initialHash, false);
			}
		});
	}

	// 3. Local DataTables initializer & safe destroyer
	function initDataTables($scope) {
		if (!$.fn.DataTable) return;
		$scope.find('.rlm-datatable').each(function () {
			if ($.fn.DataTable.isDataTable(this)) return;
			var $tbl = $(this);
			var pageLen = parseInt($tbl.data('page-length'), 10) || 25;
			var orderCol = $tbl.data('order-col');
			var orderDir = $tbl.data('order-dir') || 'desc';
			var opts = {
				pageLength: pageLen,
				order: [],
				language: {
					search: '',
					searchPlaceholder: i18n.searchPlaceholder || 'Quick search...'
				}
			};
			if ($tbl.attr('data-auto-width') === 'false') {
				opts.autoWidth = false;
			}
			if (typeof orderCol !== 'undefined' && orderCol !== '') {
				opts.order = [[parseInt(orderCol, 10), orderDir]];
			}
			$tbl.DataTable(opts);
		});
	}

	function destroyDataTables($scope) {
		if (!$.fn.DataTable) return;
		$scope.find('table.rlm-datatable').each(function () {
			if ($.fn.DataTable.isDataTable(this)) {
				$(this).DataTable().destroy();
			}
		});
	}

	function updateCampSmsCounter() {
		var $opt = $('#rlm-sms-tpl option:selected');
		if ($opt.length) {
			calcSmsCounter($opt.data('body') || '', $('#rlm-camp-sms-counter'));
		}
	}

	function syncSmsProviderFields() {
		var $sel = $('#rlm-gw-provider');
		if (!$sel.length) return;
		var p = $sel.val() || 'generic';
		$('#rlm-sms-gw-form .rlm-sms-username-wrap').toggle(p === 'mimsms' || p === 'bdwebs');
		$('#rlm-sms-gw-form .rlm-sms-tx-wrap').toggle(p === 'mimsms');
		$('#rlm-sms-gw-form .rlm-sms-generic-only').toggle(p === 'generic');
		$('#rlm-sms-gw-form .rlm-sms-generic-field').toggle(p === 'generic' || p === 'bdwebs');

		var isBdwebs = (p === 'bdwebs');
		var isMimsms = (p === 'mimsms');
		$('#rlm-gw-username-label').text(isBdwebs ? 'API Username' : (isMimsms ? 'Username (Account Email)' : 'Username / Account Email'));
		$('#rlm-gw-api-key-label').text(isBdwebs ? 'API Password' : (isMimsms ? 'API Key' : 'API Key / Token / Password'));
		$('#rlm-gw-api-url').attr('placeholder', isBdwebs ? 'Default: http://63.142.254.221/api/v1/campaigns/sendsms/plain' : 'https://api.example.com/sms/send');
		$('#rlm-gw-balance-url').attr('placeholder', isBdwebs ? 'Default: http://63.142.254.221/balance' : 'https://api.example.com/balance');
		$('#rlm-gw-api-url-help').toggle(isBdwebs);
		$('#rlm-gw-balance-url-help').toggle(isBdwebs);
	}

	function autoFetchSmsBalances($scope, force) {
		var $root = ($scope && $scope.length) ? $scope : $('#rlm-sms-gateways-tbody');
		if (!$root.length) return;
		$root.find('.rlm-js-sms-gw-balance[data-auto-balance="1"]').each(function () {
			var $btn = $(this);
			if (!force && $btn.data('rlmBalanceLoaded')) return;
			var id = $btn.data('gateway-id');
			if (!id) return;
			$btn.data('rlmBalanceLoaded', true);
			var $val = $btn.find('.rlm-sms-balance-val');
			var prev = $val.text();
			$btn.prop('disabled', true);
			$val.text('...');
			ajaxPost({ action: 'rlm_sms_balance', gateway_id: id }).done(function (resp) {
				if (resp && resp.success && resp.data && typeof resp.data.balance !== 'undefined') {
					$val.text(resp.data.balance);
					$btn.attr('title', 'Click to refresh live balance');
				} else {
					var err = (resp && resp.data && resp.data.message) ? resp.data.message : 'Could not fetch balance.';
					$val.text(prev || 'Check');
					$btn.attr('title', err);
				}
			}).fail(function (jqXHR) {
				$val.text(prev || 'Check');
				$btn.attr('title', ajaxErrorMessage(jqXHR, 'Could not fetch balance.'));
			}).always(function () {
				$btn.prop('disabled', false);
			});
		});
	}

	function escHtml(str) {
		return $('<div>').text(str == null ? '' : String(str)).html();
	}

	function renderSmsGatewaysTable(list) {
		var $tbody = $('#rlm-sms-gateways-tbody');
		if (!$tbody.length) return;
		if (!list || !list.length) {
			$tbody.html(
				'<tr class="rlm-sms-empty-row"><td colspan="6">' +
				'<div class="rlm-empty-state rlm-empty-compact">' +
				'<span class="dashicons dashicons-rss"></span>' +
				'<p>No SMS gateways configured yet. Click "+ Add New API" to add one.</p>' +
				'</div></td></tr>'
			);
			return;
		}
		var html = '';
		list.forEach(function (gw) {
			var endpoint = gw.api_url ? gw.api_url : (gw.username ? gw.username : '—');
			var bal = gw.last_balance ? gw.last_balance : 'Check';
			var supportsBalance = (typeof gw.supports_balance !== 'undefined')
				? !!gw.supports_balance
				: (gw.provider === 'alpha' || gw.provider === 'mimsms' || gw.provider === 'bdwebs' || !!gw.balance_url);
			var balanceHtml = supportsBalance
				? '<button type="button" class="rlm-sms-balance-pill rlm-js-sms-gw-balance" data-gateway-id="' + escHtml(gw.id) + '" data-auto-balance="1" title="Click to refresh live balance">' +
					'<span class="dashicons dashicons-money-alt"></span><span class="rlm-sms-balance-val">' + escHtml(bal) + '</span></button>'
				: '<span class="rlm-muted">&mdash;</span>';
			var statusHtml = gw.status
				? '<span class="rlm-badge rlm-badge-success rlm-sms-status-pill"><span class="dashicons dashicons-yes-alt"></span> Active</span>'
				: '<span class="rlm-badge rlm-badge-neutral rlm-sms-status-pill">Inactive</span>';
			var payload = escHtml(JSON.stringify(gw));
			html += '<tr data-gateway-id="' + escHtml(gw.id) + '">' +
				'<td><span class="rlm-sms-priority-badge">' + escHtml(gw.priority) + '</span></td>' +
				'<td><div class="rlm-sms-gw-name">' + escHtml(gw.name) + '</div><div class="rlm-sms-gw-meta">' + escHtml(gw.added_ago || '') + '</div></td>' +
				'<td class="rlm-sms-gw-url">' + escHtml(endpoint) + '</td>' +
				'<td>' + balanceHtml + '</td>' +
				'<td>' + statusHtml + '</td>' +
				'<td style="text-align:right;"><div class="rlm-btn-group" style="justify-content:flex-end;">' +
					'<button type="button" class="rlm-btn rlm-btn-sm rlm-btn-outline rlm-js-open-sms-gw-edit" data-gateway="' + payload + '">' +
						'<span class="dashicons dashicons-edit"></span><span>Edit</span></button>' +
					'<button type="button" class="rlm-btn rlm-btn-sm rlm-btn-danger-outline rlm-js-sms-gw-delete" data-gateway-id="' + escHtml(gw.id) + '" data-gateway-name="' + escHtml(gw.name) + '">' +
						'<span class="dashicons dashicons-trash"></span><span>Delete</span></button>' +
				'</div></td>' +
			'</tr>';
		});
		$tbody.html(html);
		autoFetchSmsBalances($tbody, true);
	}

	function resetSmsGwDrawer(gw) {
		var isEdit = !!(gw && gw.id);
		$('#rlm-drawer-sms-gw-title').text(isEdit ? 'Edit SMS API' : 'Add New SMS API');
		$('#rlm-gw-submit-label').text(isEdit ? 'Update API' : 'Save API');
		$('#rlm-gw-id').val(isEdit ? gw.id : '');
		$('#rlm-gw-provider').val(isEdit ? gw.provider : 'bdwebs');
		$('#rlm-gw-name').val(isEdit ? gw.name : '');
		$('#rlm-gw-priority').val(isEdit ? gw.priority : 1);
		$('#rlm-gw-username').val(isEdit ? (gw.username || '') : '');
		$('#rlm-gw-api-key').val('').attr('placeholder', isEdit && gw.has_api_key ? '•••••••• (saved — leave blank to keep)' : '');
		$('#rlm-gw-api-key-clear').prop('checked', false);
		$('#rlm-gw-clear-key-wrap').toggle(isEdit && !!gw.has_api_key);
		$('#rlm-gw-sender-id').val(isEdit ? (gw.sender_id || '') : '');
		$('#rlm-gw-tx-type').val(isEdit ? (gw.transaction_type || 'T') : 'T');
		$('#rlm-gw-price').val(isEdit ? (gw.price || '') : '');
		$('#rlm-gw-api-url').val(isEdit ? (gw.api_url || '') : '');
		$('#rlm-gw-balance-url').val(isEdit ? (gw.balance_url || '') : '');
		$('#rlm-gw-method').val(isEdit ? (gw.api_method || 'POST') : 'POST');
		$('#rlm-gw-format').val(isEdit ? (gw.body_format || 'form') : 'form');
		$('#rlm-gw-p-key').val(isEdit ? (gw.param_api_key || 'api_key') : 'api_key');
		$('#rlm-gw-p-sender').val(isEdit ? (gw.param_sender_id || 'senderid') : 'senderid');
		$('#rlm-gw-p-to').val(isEdit ? (gw.param_to || 'number') : 'number');
		$('#rlm-gw-p-msg').val(isEdit ? (gw.param_message || 'message') : 'message');
		$('#rlm-gw-extra').val(isEdit ? (gw.extra_params || '') : '');
		$('#rlm-gw-status').prop('checked', isEdit ? !!gw.status : true);
		syncSmsProviderFields();
	}

	function initAutoDrawers($scope, hashOverride) {
		var $autoLead = $scope.find('.rlm-js-auto-lead-drawer').first();
		if ($autoLead.length) {
			var leadMode = $autoLead.data('mode');
			var autoLeadId = parseInt($autoLead.data('lead-id'), 10) || 0;
			if (leadMode === 'add') {
				openAddLeadDrawer();
			} else if (leadMode === 'edit' && autoLeadId > 0) {
				openEditLeadDrawer(autoLeadId);
			}
		}

		var $autoTpl = $scope.find('.rlm-js-auto-template-drawer').first();
		if ($autoTpl.length) {
			var tplData = $autoTpl.data('template');
			if (typeof tplData === 'string') {
				try { tplData = JSON.parse(tplData); } catch (err) { tplData = null; }
			}
			if (tplData && tplData.id) {
				openTemplateDrawer(tplData);
			}
		}

		var $autoDrawer = $scope.find('.rlm-js-auto-drawer').first();
		if ($autoDrawer.length && $autoDrawer.data('drawer-id')) {
			openDrawer($autoDrawer.data('drawer-id'));
		}

		var pageHash = (typeof hashOverride === 'string' ? hashOverride : (window.location.hash || '')).replace(/^#/, '');
		if (pageHash === 'tab-email' && $scope.find('#rlm-drawer-email-campaign').length) {
			openDrawer('rlm-drawer-email-campaign');
		} else if (pageHash === 'tab-sms' && $scope.find('#rlm-drawer-sms-campaign').length) {
			openDrawer('rlm-drawer-sms-campaign');
		}
	}

	function initView($scope, hashOverride) {
		initSubTabs($scope, hashOverride);
		initDataTables($scope);
		renderClientPreview();
		updateCampSmsCounter();
		syncSmsProviderFields();
		initAutoDrawers($scope, hashOverride);
	}

	function parseRlmUrl(rawHref) {
		if (!rawHref) return null;
		var parsedUrl;
		try {
			parsedUrl = new URL(rawHref, window.location.origin);
		} catch (e) {
			return null;
		}
		if (parsedUrl.origin !== window.location.origin) return null;
		if (parsedUrl.pathname !== window.location.pathname) return null;

		var page = parsedUrl.searchParams.get('page') || '';
		if (page !== 'royal-lead-manager' && page.indexOf('rlm-') !== 0) return null;

		// Skip direct exports, update checks, and nonced GET endpoints
		if (
			parsedUrl.searchParams.has('rlm_export') ||
			parsedUrl.searchParams.has('rlm_check_update') ||
			parsedUrl.searchParams.has('_wpnonce')
		) {
			return null;
		}

		var query = {};
		var keys = [];
		parsedUrl.searchParams.forEach(function (val, key) {
			if (key !== 'page') {
				query[key] = val;
				keys.push(key);
			}
		});
		keys.sort();

		var canonicalParts = [];
		for (var i = 0; i < keys.length; i++) {
			canonicalParts.push(encodeURIComponent(keys[i]) + '=' + encodeURIComponent(query[keys[i]]));
		}

		return {
			url: parsedUrl.pathname + parsedUrl.search + parsedUrl.hash,
			baseUrl: parsedUrl.pathname + parsedUrl.search,
			page: page,
			query: query,
			hash: parsedUrl.hash ? parsedUrl.hash.replace(/^#/, '') : '',
			cacheKey: page + (canonicalParts.length ? '?' + canonicalParts.join('&') : '')
		};
	}

	function pageSlugFromMenuSlug(menuSlug) {
		return menuSlug === 'royal-lead-manager' ? 'dashboard' : menuSlug.replace(/^rlm-/, '');
	}

	function syncNavUI(pageSlug, menuSlug, pageTitle) {
		var $links = $('.rlm-nav .rlm-nav-link');
		$links.removeClass('is-active').removeAttr('aria-current');
		var $active = $links.filter('[data-rlm-nav-slug="' + pageSlug + '"]');
		if ($active.length) {
			$active.addClass('is-active').attr('aria-current', 'page');
			var navEl = $active.closest('.rlm-nav')[0];
			var linkEl = $active[0];
			if (navEl && linkEl && navEl.scrollWidth > navEl.clientWidth) {
				var left = linkEl.offsetLeft - 8;
				var right = linkEl.offsetLeft + linkEl.offsetWidth + 8;
				if (left < navEl.scrollLeft || right > navEl.scrollLeft + navEl.clientWidth) {
					navEl.scrollTo({ left: Math.max(0, left - 24), behavior: 'smooth' });
				}
			}
		}

		if (typeof pageTitle === 'string' && pageTitle !== '') {
			$('#rlm-page-subtitle').text(pageTitle);
		}

		var $menu = $('#toplevel_page_royal-lead-manager');
		if ($menu.length && menuSlug) {
			var $items = $menu.find('.wp-submenu li');
			$items.removeClass('current');
			$items.find('a').removeClass('current').removeAttr('aria-current');
			var $match = $items.find('a[href$="page=' + menuSlug + '"]');
			if ($match.length) {
				$match.addClass('current').attr('aria-current', 'page');
				$match.closest('li').addClass('current');
			}
		}

		$('#rlm-page-content').attr('data-page', pageSlug);
	}

	function setNavLoading(isLoading) {
		$('#rlm-nav-progress').toggleClass('is-active', !!isLoading);
		$('#rlm-page-content').toggleClass('is-loading', !!isLoading);
	}

	function isCacheFresh(cacheKey) {
		var entry = viewCache[cacheKey];
		return !!(entry && (Date.now() - entry.ts) < VIEW_CACHE_TTL);
	}

	function requestView(parsed) {
		return ajaxPost({
			action: 'rlm_load_view',
			page: parsed.page,
			query: parsed.query
		});
	}

	function prefetchUrl(rawHref) {
		var parsed = parseRlmUrl(rawHref);
		if (!parsed || parsed.cacheKey === currentNavKey) return;
		if (isCacheFresh(parsed.cacheKey) || prefetchRequests[parsed.cacheKey]) return;

		var xhr = requestView(parsed);
		prefetchRequests[parsed.cacheKey] = xhr;

		xhr.done(function (resp) {
			if (resp && resp.success && resp.data) {
				viewCache[parsed.cacheKey] = {
					ts: Date.now(),
					data: resp.data
				};
			}
		}).always(function () {
			delete prefetchRequests[parsed.cacheKey];
		});
	}

	function applyView(respData, parsed, opts) {
		opts = opts || {};
		var $content = $('#rlm-page-content');
		if (!$content.length) {
			window.location.href = parsed.url;
			return;
		}

		// Ensure any open drawer inside swapped content doesn't leave scroll locked
		$content.find('.rlm-drawer-overlay.is-open').each(function () {
			closeDrawer($(this));
		});
		destroyDataTables($content);

		var temp = document.createElement('div');
		temp.innerHTML = respData.html || '';
		if (document.getElementById('royal-hub-about-css')) {
			var dupStyle = temp.querySelector('#royal-hub-about-css');
			if (dupStyle && dupStyle.parentNode) {
				dupStyle.parentNode.removeChild(dupStyle);
			}
		}

		$content.empty();
		while (temp.firstChild) {
			$content[0].appendChild(temp.firstChild);
		}

		syncNavUI(respData.page, respData.menu_slug, respData.page_title);
		setNavLoading(false);

		$content.removeClass('is-entered');
		void $content[0].offsetWidth;
		$content.addClass('is-entered');

		if (opts.historyMode === 'push' && window.history && window.history.pushState) {
			window.history.pushState({ rlmUrl: parsed.url }, '', parsed.url);
		} else if (opts.historyMode === 'replace' && window.history && window.history.replaceState) {
			window.history.replaceState({ rlmUrl: parsed.url }, '', parsed.url);
		}

		currentNavKey = parsed.cacheKey;
		initView($content, parsed.hash);

		if (!opts.preserveScroll && window.scrollY > 180) {
			window.scrollTo({ top: 0, behavior: 'smooth' });
		}
	}

	function navigateTo(rawHref, opts) {
		opts = opts || {};
		var parsed = parseRlmUrl(rawHref);
		if (!parsed) {
			window.location.href = rawHref;
			return;
		}

		var historyMode = opts.historyMode || 'push';

		if (!opts.force && parsed.cacheKey === currentNavKey) {
			if (parsed.hash) {
				initSubTabs($('#rlm-page-content'), parsed.hash);
				initAutoDrawers($('#rlm-page-content'), parsed.hash);
				if (window.history && window.history.replaceState) {
					window.history.replaceState({ rlmUrl: parsed.url }, '', parsed.url);
				}
				return;
			}
			opts.force = true;
		}

		if (!opts.force && isCacheFresh(parsed.cacheKey)) {
			if (activeNavXhr) {
				activeNavXhr.abort();
				activeNavXhr = null;
			}
			applyView(viewCache[parsed.cacheKey].data, parsed, {
				historyMode: historyMode,
				preserveScroll: opts.preserveScroll
			});
			return;
		}

		syncNavUI(pageSlugFromMenuSlug(parsed.page), parsed.page, '');
		setNavLoading(true);

		if (activeNavXhr) {
			activeNavXhr.abort();
			activeNavXhr = null;
		}

		var xhr = prefetchRequests[parsed.cacheKey] || requestView(parsed);
		activeNavXhr = xhr;

		xhr.done(function (resp) {
			if (activeNavXhr !== xhr) return;
			if (resp && resp.success && resp.data) {
				viewCache[parsed.cacheKey] = {
					ts: Date.now(),
					data: resp.data
				};
				applyView(resp.data, parsed, {
					historyMode: historyMode,
					preserveScroll: opts.preserveScroll
				});
			} else {
				window.location.href = parsed.url;
			}
		}).fail(function (jqXHR, textStatus) {
			if (textStatus === 'abort' || activeNavXhr !== xhr) return;
			window.location.href = parsed.url;
		}).always(function () {
			if (activeNavXhr === xhr) {
				activeNavXhr = null;
				setNavLoading(false);
			}
		});
	}

	function reloadCurrentView(preserveScroll) {
		invalidateViewCache();
		navigateTo(window.location.href, {
			force: true,
			historyMode: 'replace',
			preserveScroll: !!preserveScroll
		});
	}

	var initialParsed = parseRlmUrl(window.location.href);
	if (initialParsed) {
		currentNavKey = initialParsed.cacheKey;
		if (window.history && window.history.replaceState) {
			window.history.replaceState({ rlmUrl: initialParsed.url }, '', initialParsed.url);
		}
	}

	initView($(document));

	// Hover / focus / pointerdown prefetch for instant switching
	var prefetchSelector = '.rlm-nav .rlm-nav-link, .rlm-topbar-actions a, .rlm-pill-bar a';
	$(document).on('mouseenter focus', prefetchSelector, function () {
		var href = this.getAttribute('href');
		if (!href) return;
		clearTimeout(hoverTimer);
		hoverTimer = setTimeout(function () {
			prefetchUrl(href);
		}, 60);
	});
	$(document).on('mouseleave blur', prefetchSelector, function () {
		clearTimeout(hoverTimer);
	});
	$(document).on('pointerdown', prefetchSelector, function () {
		var href = this.getAttribute('href');
		if (href) prefetchUrl(href);
	});

	// Intercept internal RLM link clicks inside .rlm-app
	$(document).on('click', '.rlm-app a[href]', function (e) {
		if (e.isDefaultPrevented()) return;
		if (e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
		if (this.hasAttribute('download') || this.hasAttribute('data-no-pjax')) return;
		var target = this.getAttribute('target');
		if (target && target !== '_self') return;

		var href = this.getAttribute('href');
		if (!href || href.charAt(0) === '#') return;
		var parsed = parseRlmUrl(href);
		if (!parsed) return;

		e.preventDefault();
		navigateTo(parsed.url, { historyMode: 'push' });
	});

	// Intercept GET filter bar form on Leads screen
	$(document).on('submit', '.rlm-page-content form.rlm-filter-bar', function (e) {
		var method = (this.getAttribute('method') || 'get').toLowerCase();
		if (method !== 'get') return;
		var actionUrl = this.getAttribute('action') || window.location.pathname;
		var serialized = $(this).serialize();
		var targetUrl = actionUrl + (serialized ? '?' + serialized : '');
		if (!parseRlmUrl(targetUrl)) return;

		e.preventDefault();
		navigateTo(targetUrl, { force: true, historyMode: 'push' });
	});

	// Browser Back / Forward support
	window.addEventListener('popstate', function () {
		var parsed = parseRlmUrl(window.location.href);
		if (!parsed) return;
		if (parsed.cacheKey === currentNavKey) {
			if (parsed.hash) {
				initSubTabs($('#rlm-page-content'), parsed.hash);
				initAutoDrawers($('#rlm-page-content'), parsed.hash);
			}
			return;
		}
		navigateTo(parsed.url, { historyMode: 'none' });
	});

	// 4. Leads Bulk Actions UI
	$(document).on('change', '#rlm-check-all', function () {
		$('.rlm-row-check').prop('checked', $(this).is(':checked'));
	});

	$(document).on('change', '#rlm-bulk-type', function () {
		var val = $(this).val();
		$('#rlm-bulk-status').toggle(val === 'change_status');
		$('#rlm-bulk-assign').toggle(val === 'assign');
		$('#rlm-bulk-tags').toggle(val === 'add_tag' || val === 'remove_tag');
		$('#rlm-bulk-product').toggle(val === 'set_product');
		$('#rlm-bulk-followup').toggle(val === 'set_followup');
	});

	$(document).on('submit', '#rlm-bulk-leads-form', function (e) {
		var type = $('#rlm-bulk-type').val();
		if (!type) {
			e.preventDefault();
			toast('warning', i18n.selectLeadFirst || 'Select an action first.');
			return;
		}
		if (type === 'export_csv' || type === 'export_xlsx') return;

		var checked = $('.rlm-row-check:checked').length;
		if (checked === 0) {
			e.preventDefault();
			toast('warning', i18n.selectLeadFirst || 'Please select at least one lead first.');
			return;
		}
		if (type === 'delete' && !$(this).data('confirmed')) {
			e.preventDefault();
			var form = this;
			Swal.fire({
				icon: 'warning',
				title: i18n.confirmBulkDelete || 'Delete selected leads?',
				text: i18n.confirmDeleteText || 'This action cannot be undone.',
				showCancelButton: true,
				confirmButtonColor: '#e11d48',
				confirmButtonText: i18n.yesDelete || 'Yes, delete',
				cancelButtonText: i18n.cancel || 'Cancel'
			}).then(function (result) {
				if (result.isConfirmed) {
					$(form).data('confirmed', true).trigger('submit');
				}
			});
		}
	});

	// 5. Generic SweetAlert2 Confirm Forms (e.g. Delete Template)
	$(document).on('submit', '.rlm-js-confirm-form', function (e) {
		if ($(this).data('confirmed')) return;
		e.preventDefault();
		var form = this;
		Swal.fire({
			icon: 'warning',
			title: $(this).data('confirm-title') || i18n.confirmDelete,
			text: i18n.confirmDeleteText,
			showCancelButton: true,
			confirmButtonColor: '#e11d48',
			confirmButtonText: i18n.yesDelete,
			cancelButtonText: i18n.cancel
		}).then(function (res) {
			if (res.isConfirmed) {
				$(form).data('confirmed', true).trigger('submit');
			}
		});
	});

	// 6. Delete single lead via AJAX
	$(document).on('click', '.rlm-js-delete-lead', function () {
		var leadId = $(this).data('lead-id');
		var $row = $(this).closest('tr');
		Swal.fire({
			icon: 'warning',
			title: i18n.confirmDelete,
			text: i18n.confirmDeleteText,
			showCancelButton: true,
			confirmButtonColor: '#e11d48',
			confirmButtonText: i18n.yesDelete,
			cancelButtonText: i18n.cancel
		}).then(function (res) {
			if (!res.isConfirmed) return;
			ajaxPost({ action: 'rlm_lead_delete', lead_id: leadId }).done(function (resp) {
				if (resp.success) {
					invalidateViewCache();
					var $tbl = $row.closest('table.rlm-datatable');
					if ($.fn.DataTable && $.fn.DataTable.isDataTable($tbl)) {
						$tbl.DataTable().row($row).remove().draw();
					} else {
						$row.remove();
					}
					toast('success', i18n.saved);
				} else {
					modal('error', i18n.errorTitle, (resp.data && resp.data.message) || 'Delete failed.');
				}
			});
		});
	});

	// 7. Daily Batch: Generate & Quick Actions
	$(document).on('click', '#rlm-generate-batch-btn', function () {
		var $btn = $(this);
		var count = parseInt($('#rlm-batch-count').val(), 10) || 20;
		var product = $('#rlm-batch-product').val() || '';
		$btn.prop('disabled', true);
		ajaxPost({ action: 'rlm_batch_generate', count: count, product: product }).done(function (resp) {
			if (resp.success) {
				if (resp.data.count === 0) {
					modal('info', 'No New Leads', 'There are no eligible leads with status "New" matching your filter.');
				} else {
					reloadCurrentView(false);
				}
			} else {
				modal('error', i18n.errorTitle, (resp.data && resp.data.message) || '');
			}
		}).always(function () {
			$btn.prop('disabled', false);
		});
	});

	// Live update wa.me URL when user edits batch message text
	$(document).on('input', '.rlm-batch-msg', function () {
		var $card = $(this).closest('.rlm-batch-card');
		var $link = $card.find('.rlm-batch-wa-link');
		var phone = $link.data('phone');
		if (phone) {
			$link.attr('href', 'https://wa.me/' + phone + '?text=' + encodeURIComponent($(this).val()));
		}
	});

	$(document).on('click', '.rlm-js-batch-act', function () {
		var $btn = $(this);
		var $card = $btn.closest('.rlm-batch-card');
		var leadId = $btn.data('lead-id');
		var act = $btn.data('action');
		var msg = $card.find('.rlm-batch-msg').val() || '';

		$btn.prop('disabled', true);
		ajaxPost({
			action: 'rlm_batch_action',
			lead_id: leadId,
			batch_action: act,
			message: msg
		}).done(function (resp) {
			if (resp.success) {
				invalidateViewCache();
				$card.addClass('is-done is-state-' + act);
				$card.find('.rlm-batch-state-badge')
					.removeClass('rlm-badge-neutral')
					.addClass('rlm-badge-success')
					.text(act.replace(/_/g, ' ').replace(/\b\w/g, function (c) { return c.toUpperCase(); }));
				toast('success', i18n.batchUpdated || 'Updated');
			} else {
				modal('error', i18n.errorTitle, (resp.data && resp.data.message) || '');
			}
		}).always(function () {
			$btn.prop('disabled', false);
		});
	});

	// Prompt after clicking manual WhatsApp button on detail / follow-ups screens
	$(document).on('click', '.rlm-js-wa-prompt', function () {
		var leadId = $(this).data('lead-id');
		if (!leadId || !window.Swal) return;
		setTimeout(function () {
			Swal.fire({
				icon: 'question',
				title: i18n.sentConfirmTitle || 'After sending on WhatsApp',
				text: i18n.sentConfirmText || 'Mark this lead based on what happened:',
				showDenyButton: true,
				showCancelButton: true,
				confirmButtonText: i18n.markSent || 'Sent',
				confirmButtonColor: '#16a34a',
				denyButtonText: i18n.markReplied || 'Replied',
				denyButtonColor: '#2563eb',
				cancelButtonText: i18n.cancel || 'Close',
				footer: '<button type="button" id="rlm-swal-no-wa" class="rlm-btn rlm-btn-sm rlm-btn-danger-outline">' + (i18n.markNoWa || 'No WhatsApp') + '</button>',
				didOpen: function () {
					$('#rlm-swal-no-wa').on('click', function () {
						ajaxPost({ action: 'rlm_batch_action', lead_id: leadId, batch_action: 'no_whatsapp' }).done(function () {
							invalidateViewCache();
							Swal.close();
							toast('info', 'Marked as No WhatsApp');
						});
					});
				}
			}).then(function (r) {
				if (r.isConfirmed) {
					ajaxPost({ action: 'rlm_batch_action', lead_id: leadId, batch_action: 'sent' }).done(function () {
						invalidateViewCache();
						toast('success', 'Marked Sent (follow-up +2 days)');
					});
				} else if (r.isDenied) {
					ajaxPost({ action: 'rlm_batch_action', lead_id: leadId, batch_action: 'replied' }).done(function () {
						invalidateViewCache();
						toast('success', 'Marked Replied');
					});
				}
			});
		}, 900);
	});

	// 8. Lead Detail: Template switcher, Quick Update (drawer), Activity Logger (drawer)
	$(document).on('change', '#rlm-detail-wa-tpl', function () {
		var txt = $(this).val() || '';
		var phone = $(this).data('phone');
		$('#rlm-detail-wa-text').val(txt);
		if (phone) {
			$('#rlm-detail-wa-link').attr('href', 'https://wa.me/' + phone + '?text=' + encodeURIComponent(txt));
		}
	});
	$(document).on('input', '#rlm-detail-wa-text', function () {
		var phone = $('#rlm-detail-wa-tpl').data('phone');
		if (phone) {
			$('#rlm-detail-wa-link').attr('href', 'https://wa.me/' + phone + '?text=' + encodeURIComponent($(this).val()));
		}
	});

	$(document).on('submit', '#rlm-quick-update-form', function (e) {
		e.preventDefault();
		var $form = $(this);
		var payload = {
			action: 'rlm_lead_quick_update',
			lead_id: $form.data('lead-id'),
			status: $form.find('[name="status"]').val(),
			whatsapp_status: $form.find('[name="whatsapp_status"]').val(),
			next_followup: $form.find('[name="next_followup"]').val(),
			opt_out: $form.find('[name="opt_out"]').is(':checked') ? 1 : 0
		};
		ajaxPost(payload).done(function (resp) {
			if (resp.success) {
				invalidateViewCache();
				var statusText = $form.find('[name="status"] option:selected').text();
				var waText = $form.find('[name="whatsapp_status"] option:selected').text();
				var followupVal = payload.next_followup || '—';

				$('#rlm-detail-followup-val').text(followupVal);
				$('#rlm-detail-status-badge').text(statusText);
				$('#rlm-summary-status').text(statusText);
				$('#rlm-summary-wa').text(waText);
				$('#rlm-summary-followup').text(followupVal);
				$('#rlm-summary-optout').text(payload.opt_out ? 'Yes' : 'No');
				$('#rlm-detail-optout-badge').toggle(payload.opt_out === 1);

				closeDrawer('rlm-drawer-quick-update');
				toast('success', i18n.saved);
			} else {
				modal('error', i18n.errorTitle, (resp.data && resp.data.message) || '');
			}
		});
	});

	$(document).on('submit', '#rlm-add-activity-form', function (e) {
		e.preventDefault();
		var $form = $(this);
		var payload = {
			action: 'rlm_lead_add_activity',
			lead_id: $form.data('lead-id'),
			type: $form.find('[name="type"]').val(),
			body: $form.find('[name="body"]').val()
		};
		ajaxPost(payload).done(function (resp) {
			if (resp.success) {
				invalidateViewCache();
				$('#rlm-timeline-empty').remove();
				var a = resp.data;
				var $item = $('<div class="rlm-timeline-item">')
					.append($('<div class="rlm-timeline-dot">').addClass('rlm-dot-' + a.type))
					.append(
						$('<div class="rlm-timeline-body">')
							.append(
								$('<div class="rlm-timeline-meta">')
									.append($('<strong>').text(a.type_label))
									.append($('<span>').text(a.user_name + ' · ' + a.created_at))
							)
							.append($('<p>').text(a.body))
					);
				$('#rlm-timeline').prepend($item);
				$form.find('[name="body"]').val('');
				closeDrawer('rlm-drawer-activity');
				toast('success', i18n.saved);
			} else {
				modal('error', i18n.errorTitle, (resp.data && resp.data.message) || '');
			}
		});
	});

	// 9. Follow-ups Done / Reschedule
	$(document).on('click', '.rlm-js-followup-done', function () {
		var leadId = $(this).data('lead-id');
		var $row = $(this).closest('tr');
		ajaxPost({ action: 'rlm_followup_done', lead_id: leadId, mode: 'done' }).done(function (resp) {
			if (resp.success) {
				invalidateViewCache();
				var $tbl = $row.closest('table.rlm-datatable');
				if ($.fn.DataTable && $.fn.DataTable.isDataTable($tbl)) {
					$tbl.DataTable().row($row).remove().draw();
				} else {
					$row.remove();
				}
				toast('success', i18n.done || 'Done');
			}
		});
	});

	$(document).on('click', '.rlm-js-followup-reschedule', function () {
		var leadId = $(this).data('lead-id');
		Swal.fire({
			title: 'Reschedule Follow-up',
			input: 'date',
			showCancelButton: true,
			confirmButtonColor: '#2563eb'
		}).then(function (r) {
			if (r.isConfirmed && r.value) {
				ajaxPost({ action: 'rlm_followup_done', lead_id: leadId, mode: 'reschedule', next_date: r.value }).done(function (resp) {
					if (resp.success) {
						toast('success', 'Rescheduled to ' + r.value);
						reloadCurrentView(true);
					}
				});
			}
		});
	});

	// 10. Campaign SMS template live counter (delegated)
	$(document).on('change', '#rlm-sms-tpl', updateCampSmsCounter);

	// 11. Campaigns: Segment count, test email, SMS balance, process queue, status toggle
	$(document).on('click', '.rlm-js-check-segment', function () {
		var $btn = $(this);
		var ch = $btn.data('channel');
		var $form = $btn.closest('form');
		var payload = {
			action: 'rlm_segment_count',
			channel: ch,
			template_id: $form.find('[name="template_id"]').val() || 0,
			type: $form.find('[name="segment_type"]').val() || '',
			product: $form.find('[name="segment_product"]').val() || '',
			status: $form.find('[name="segment_status"]').val() || '',
			area: $form.find('[name="segment_area"]').val() || ''
		};
		ajaxPost(payload).done(function (resp) {
			if (resp.success) {
				var msg = resp.data.count + ' eligible opted-in lead(s) match this segment.';
				if (ch === 'sms') {
					msg += ' Total SMS parts: ' + (resp.data.total_parts || 0);
					if (resp.data.estimated_cost > 0) {
						msg += ' · Estimated cost: ' + resp.data.estimated_cost;
					}
					var skNo = parseInt(resp.data.skipped_no_phone, 10) || 0;
					var skIntl = parseInt(resp.data.skipped_non_bd, 10) || 0;
					if (skNo > 0 || skIntl > 0) {
						msg += ' · Skipped: ' + (skNo + skIntl) + ' (' + skNo + ' no phone, ' + skIntl + ' non-BD)';
					}
				}
				$form.find('.rlm-seg-summary').text(msg);
				toast('info', msg);
			}
		});
	});

	$(document).on('click', '.rlm-js-test-email', function () {
		var adminEmail = $(this).data('admin-email') || '';
		var tplId = $('#rlm-email-tpl').val() || 0;
		Swal.fire({
			title: 'Send Test Email',
			input: 'email',
			inputValue: adminEmail,
			showCancelButton: true,
			confirmButtonColor: '#2563eb',
			confirmButtonText: 'Send Test'
		}).then(function (r) {
			if (!r.isConfirmed || !r.value) return;
			ajaxPost({ action: 'rlm_test_email', template_id: tplId, to_email: r.value }).done(function (resp) {
				if (resp.success) {
					modal('success', 'Test Email Sent', resp.data.message);
				} else {
					modal('error', i18n.errorTitle, (resp.data && resp.data.message) || '');
				}
			});
		});
	});

	$(document).on('click', '.rlm-js-sms-balance', function () {
		var $btn = $(this);
		$btn.prop('disabled', true);
		ajaxPost({ action: 'rlm_sms_balance' }).done(function (resp) {
			if (resp.success) {
				modal('success', 'SMS Gateway Balance', resp.data.balance);
			} else {
				modal('error', i18n.errorTitle, (resp.data && resp.data.message) || '');
			}
		}).fail(function (jqXHR) {
			modal('error', i18n.errorTitle, ajaxErrorMessage(jqXHR, 'Balance check failed.'));
		}).always(function () {
			$btn.prop('disabled', false);
		});
	});

	$(document).on('click', '.rlm-js-run-queue', function () {
		var $btn = $(this);
		$btn.prop('disabled', true);
		ajaxPost({ action: 'rlm_process_queue_now' }).done(function (resp) {
			if (resp.success) {
				var s = resp.data;
				modal('success', 'Queue Processed', 'Processed: ' + s.processed + ' · Sent: ' + s.sent + ' · Failed: ' + s.failed + ' · Skipped: ' + s.skipped)
					.then(function () { reloadCurrentView(true); });
			}
		}).always(function () {
			$btn.prop('disabled', false);
		});
	});

	$(document).on('click', '.rlm-js-camp-status', function () {
		var id = $(this).data('id');
		var st = $(this).data('status');
		ajaxPost({ action: 'rlm_campaign_status', campaign_id: id, status: st }).done(function (resp) {
			if (resp.success) {
				toast('success', 'Campaign ' + st);
				reloadCurrentView(true);
			}
		});
	});

	// 11b. SMS Logs: View full message popup
	$(document).on('click', '.rlm-js-view-sms-log', function () {
		var $btn = $(this);
		var message = $btn.attr('data-message') || '';
		var date = $btn.attr('data-date') || '';
		var phone = $btn.attr('data-phone') || '';
		var lead = $btn.attr('data-lead') || '';
		var status = $btn.attr('data-status') || '';
		var isSent = $btn.attr('data-is-sent') === '1';
		var parts = $btn.attr('data-parts') || '';
		var gateway = $btn.attr('data-gateway') || '';
		var error = $btn.attr('data-error') || '';
		var gatewayId = $btn.attr('data-gateway-id') || '';

		if (!window.Swal) {
			window.alert(message);
			return;
		}

		var badgeCls = isSent ? 'rlm-badge-success' : 'rlm-badge-danger';
		var metaRows = '';
		if (lead) {
			metaRows += '<div class="rlm-sms-popup-meta-row"><span>' + escHtml(i18n.leadLabel || 'Lead') + '</span><strong>' + escHtml(lead) + '</strong></div>';
		}
		if (phone) {
			metaRows += '<div class="rlm-sms-popup-meta-row"><span>' + escHtml(i18n.phoneLabel || 'Phone') + '</span><span class="rlm-mono">' + escHtml(phone) + '</span></div>';
		}
		if (date) {
			metaRows += '<div class="rlm-sms-popup-meta-row"><span>' + escHtml(i18n.dateTimeLabel || 'Date & Time') + '</span><span class="rlm-mono">' + escHtml(date) + '</span></div>';
		}
		if (status) {
			metaRows += '<div class="rlm-sms-popup-meta-row"><span>' + escHtml(i18n.statusLabel || 'Status') + '</span><span class="rlm-badge ' + badgeCls + '">' + escHtml(status) + '</span></div>';
		}
		if (parts) {
			metaRows += '<div class="rlm-sms-popup-meta-row"><span>' + escHtml(i18n.partsOnlyLabel || 'Parts') + '</span><span>' + escHtml(parts) + '</span></div>';
		}
		if (gateway) {
			metaRows += '<div class="rlm-sms-popup-meta-row"><span>' + escHtml(i18n.gatewayLabel || 'Gateway') + '</span><span>' + escHtml(gateway) + '</span></div>';
		}
		if (error) {
			metaRows += '<div class="rlm-sms-popup-meta-row"><span>' + escHtml(i18n.errorLabel || 'Error') + '</span><span class="rlm-sms-popup-error">' + escHtml(error) + '</span></div>';
		} else if (gatewayId) {
			metaRows += '<div class="rlm-sms-popup-meta-row"><span>' + escHtml(i18n.gatewayIdLabel || 'Gateway ID') + '</span><span class="rlm-mono">' + escHtml(gatewayId) + '</span></div>';
		}

		var html = '<div class="rlm-sms-popup">' +
			(metaRows ? '<div class="rlm-sms-popup-meta">' + metaRows + '</div>' : '') +
			'<div class="rlm-sms-popup-msg-label">' + escHtml(i18n.messageLabel || 'Message') + '</div>' +
			'<div class="rlm-sms-popup-msg">' + (message ? escHtml(message) : '<span class="rlm-muted">&mdash;</span>') + '</div>' +
		'</div>';

		Swal.fire({
			title: i18n.smsMessageTitle || 'SMS Message',
			html: html,
			width: 560,
			confirmButtonText: i18n.closeLabel || 'Close',
			confirmButtonColor: '#2563eb'
		});
	});

	// 12. Settings: Multi SMS Gateway CRUD Drawer (eSMS style)
	$(document).on('change', '#rlm-gw-provider', function () {
		syncSmsProviderFields();
		if (!$('#rlm-gw-id').val() && !$.trim($('#rlm-gw-name').val())) {
			var labels = {
				generic: 'Generic HTTP API',
				alpha: 'Alpha Net SMS',
				mimsms: 'MimSMS',
				bdwebs: 'BDWebs SMS',
				greenweb: 'GreenWeb SMS',
				smsq: 'SMSQ'
			};
			$('#rlm-gw-name').val(labels[$(this).val()] || '');
		}
	});

	$(document).on('click', '.rlm-js-open-sms-gw-add', function () {
		resetSmsGwDrawer(null);
		openDrawer('rlm-drawer-sms-gateway');
	});

	$(document).on('click', '.rlm-js-open-sms-gw-edit', function () {
		var raw = $(this).attr('data-gateway');
		var gw = null;
		try { gw = raw ? JSON.parse(raw) : null; } catch (e) { gw = null; }
		if (!gw) return;
		resetSmsGwDrawer(gw);
		openDrawer('rlm-drawer-sms-gateway');
	});

	$(document).on('submit', '#rlm-sms-gw-form', function (e) {
		e.preventDefault();
		var $form = $(this);
		var $btn = $('#rlm-gw-save-btn');
		var payload = {
			action: 'rlm_sms_gateway_save',
			id: $('#rlm-gw-id').val(),
			provider: $('#rlm-gw-provider').val(),
			name: $('#rlm-gw-name').val(),
			priority: $('#rlm-gw-priority').val(),
			username: $('#rlm-gw-username').val(),
			api_key: $('#rlm-gw-api-key').val(),
			api_key_clear: $('#rlm-gw-api-key-clear').is(':checked') ? 1 : 0,
			sender_id: $('#rlm-gw-sender-id').val(),
			transaction_type: $('#rlm-gw-tx-type').val(),
			price: $('#rlm-gw-price').val(),
			api_url: $('#rlm-gw-api-url').val(),
			balance_url: $('#rlm-gw-balance-url').val(),
			api_method: $('#rlm-gw-method').val(),
			body_format: $('#rlm-gw-format').val(),
			param_api_key: $('#rlm-gw-p-key').val(),
			param_sender_id: $('#rlm-gw-p-sender').val(),
			param_to: $('#rlm-gw-p-to').val(),
			param_message: $('#rlm-gw-p-msg').val(),
			extra_params: $('#rlm-gw-extra').val(),
			status: $('#rlm-gw-status').is(':checked') ? 1 : 0
		};
		$btn.prop('disabled', true);
		ajaxPost(payload).done(function (resp) {
			if (resp.success) {
				invalidateViewCache();
				renderSmsGatewaysTable(resp.data.gateways || []);
				closeDrawer('rlm-drawer-sms-gateway');
				toast('success', resp.data.message || 'SMS gateway saved');
			} else {
				modal('error', i18n.errorTitle, (resp.data && resp.data.message) || 'Could not save gateway.');
			}
		}).fail(function (jqXHR) {
			modal('error', i18n.errorTitle, ajaxErrorMessage(jqXHR, 'Request failed.'));
		}).always(function () {
			$btn.prop('disabled', false);
		});
	});

	$(document).on('click', '.rlm-js-sms-gw-delete', function () {
		var id = $(this).data('gateway-id');
		var name = $(this).data('gateway-name') || 'this gateway';
		Swal.fire({
			icon: 'warning',
			title: 'Delete SMS API?',
			text: 'Remove "' + name + '" from configured gateways?',
			showCancelButton: true,
			confirmButtonColor: '#e11d48',
			confirmButtonText: 'Yes, delete'
		}).then(function (r) {
			if (!r.isConfirmed) return;
			ajaxPost({ action: 'rlm_sms_gateway_delete', id: id }).done(function (resp) {
				if (resp.success) {
					invalidateViewCache();
					renderSmsGatewaysTable(resp.data.gateways || []);
					toast('success', resp.data.message || 'Deleted');
				} else {
					modal('error', i18n.errorTitle, (resp.data && resp.data.message) || 'Delete failed.');
				}
			}).fail(function (jqXHR) {
				modal('error', i18n.errorTitle, ajaxErrorMessage(jqXHR, 'Delete failed.'));
			});
		});
	});

	$(document).on('click', '.rlm-js-sms-gw-balance', function () {
		var $btn = $(this);
		var $val = $btn.find('.rlm-sms-balance-val');
		var id = $btn.data('gateway-id');
		var prev = $val.text();
		$btn.prop('disabled', true);
		$val.text('...');
		ajaxPost({ action: 'rlm_sms_balance', gateway_id: id }).done(function (resp) {
			if (resp.success) {
				invalidateViewCache();
				$val.text(resp.data.balance);
				$btn.attr('title', 'Click to refresh live balance');
				toast('success', 'Balance updated');
			} else {
				$val.text(prev);
				modal('error', i18n.errorTitle, (resp.data && resp.data.message) || 'Could not fetch balance.');
			}
		}).fail(function (jqXHR) {
			$val.text(prev);
			modal('error', i18n.errorTitle, ajaxErrorMessage(jqXHR, 'Balance check failed.'));
		}).always(function () {
			$btn.prop('disabled', false);
		});
	});

	// 13. REST API Keys: Multi-key Create / Rename / Revoke
	function renderApiKeysTable(list) {
		var $tbody = $('#rlm-api-keys-tbody');
		if (!$tbody.length) return;
		var items = Array.isArray(list) ? list : [];
		$('#rlm-api-keys-count').text(String(items.length));

		if (!items.length) {
			$tbody.html(
				'<tr class="rlm-api-keys-empty-row"><td colspan="5">' +
				'<div class="rlm-empty-state rlm-empty-compact">' +
				'<span class="dashicons dashicons-admin-network"></span>' +
				'<p>' + escHtml(i18n.noApiKeysMessage || 'No active API keys yet. Enter a name above and click Generate Key.') + '</p>' +
				'</div></td></tr>'
			);
			return;
		}

		var html = '';
		items.forEach(function (ak) {
			var badgeHtml = ak.is_legacy
				? ' <span class="rlm-badge rlm-badge-warning">' + escHtml(i18n.legacyBadgeLabel || 'Legacy') + '</span>'
				: '';
			var metaHtml = '';
			if (ak.is_legacy) {
				metaHtml = '<div class="rlm-sms-gw-meta">' + escHtml(i18n.legacyHintLabel || 'Preserved existing key — click Rename to label it') + '</div>';
			} else if (ak.created_by_name) {
				metaHtml = '<div class="rlm-sms-gw-meta">' + escHtml((i18n.createdByLabel || 'Created by') + ' ' + ak.created_by_name) + '</div>';
			}
			html += '<tr data-key-id="' + escHtml(ak.id) + '">' +
				'<td><div class="rlm-api-key-name-row"><span class="rlm-sms-gw-name">' + escHtml(ak.name) + '</span>' + badgeHtml + '</div>' + metaHtml + '</td>' +
				'<td><code class="rlm-code-box rlm-code-box-sm">' + escHtml(ak.prefix) + '</code></td>' +
				'<td class="rlm-mono rlm-api-key-date">' + escHtml(ak.created_label || '—') + '</td>' +
				'<td>' + escHtml(ak.last_used_label || 'Never') + '</td>' +
				'<td style="text-align:right;"><div class="rlm-btn-group" style="justify-content:flex-end;">' +
					'<button type="button" class="rlm-btn rlm-btn-sm rlm-btn-outline rlm-js-rename-api-key" data-key-id="' + escHtml(ak.id) + '" data-key-name="' + escHtml(ak.name) + '">' +
						'<span class="dashicons dashicons-edit"></span><span>' + escHtml(i18n.renameLabel || 'Rename') + '</span></button>' +
					'<button type="button" class="rlm-btn rlm-btn-sm rlm-btn-danger-outline rlm-js-revoke-api-key" data-key-id="' + escHtml(ak.id) + '" data-key-name="' + escHtml(ak.name) + '" data-key-prefix="' + escHtml(ak.prefix) + '">' +
						'<span class="dashicons dashicons-no"></span><span>' + escHtml(i18n.revokeLabel || 'Revoke') + '</span></button>' +
				'</div></td>' +
			'</tr>';
		});
		$tbody.html(html);
	}

	function copyPlainText(text, onDone) {
		if (navigator.clipboard && navigator.clipboard.writeText) {
			navigator.clipboard.writeText(text).then(function () {
				if (onDone) onDone();
			}).catch(function () {
				fallbackCopyText(text, onDone);
			});
			return;
		}
		fallbackCopyText(text, onDone);
	}

	function fallbackCopyText(text, onDone) {
		var el = document.createElement('textarea');
		el.value = text;
		el.setAttribute('readonly', '');
		el.style.position = 'fixed';
		el.style.left = '-9999px';
		document.body.appendChild(el);
		el.select();
		try {
			document.execCommand('copy');
		} catch (e) {}
		document.body.removeChild(el);
		if (onDone) onDone();
	}

	function createNewApiKey() {
		var $input = $('#rlm-new-api-key-name');
		var $btn = $('#rlm-create-key-btn');
		var name = $.trim($input.val() || '');
		if (!name) {
			toast('warning', i18n.apiKeyNameRequired || 'Please enter a name or label for this API key.');
			$input.trigger('focus');
			return;
		}

		$btn.prop('disabled', true);
		ajaxPost({ action: 'rlm_create_api_key', name: name }).done(function (resp) {
			if (!resp || !resp.success || !resp.data) {
				modal('error', i18n.errorTitle, (resp && resp.data && resp.data.message) || 'Could not create API key.');
				return;
			}
			invalidateViewCache();
			$input.val('');
			renderApiKeysTable(resp.data.keys || []);

			var keyVal = String(resp.data.key || '');
			var keyName = (resp.data.record && resp.data.record.name) ? String(resp.data.record.name) : name;

			Swal.fire({
				icon: 'success',
				title: i18n.apiKeyReady || 'New API Key Generated',
				allowOutsideClick: false,
				allowEscapeKey: false,
				html: '<div class="rlm-api-key-modal">' +
					'<p class="rlm-api-key-modal-name"><strong>' + escHtml(i18n.apiKeyNameLabel || 'Name') + ':</strong> ' + escHtml(keyName) + '</p>' +
					'<p>' + escHtml(i18n.apiKeyWarning || 'Copy this key now. For security, it will never be shown again!') + '</p>' +
					'<input type="text" id="rlm-generated-api-key" readonly class="swal2-input" style="font-family:monospace;font-size:13px;width:100%;margin:8px 0 0;box-sizing:border-box;" />' +
					'<div style="margin-top:12px;">' +
						'<button type="button" id="rlm-copy-generated-key" class="rlm-btn rlm-btn-outline">' +
							'<span class="dashicons dashicons-clipboard"></span> ' + escHtml(i18n.copyKeyLabel || 'Copy Key') +
						'</button>' +
					'</div>' +
				'</div>',
				confirmButtonText: i18n.done || 'Done',
				confirmButtonColor: '#2563eb',
				didOpen: function () {
					var keyInput = document.getElementById('rlm-generated-api-key');
					if (keyInput) {
						keyInput.value = keyVal;
						keyInput.addEventListener('click', function () {
							this.select();
						});
					}
					var copyBtn = document.getElementById('rlm-copy-generated-key');
					if (copyBtn) {
						copyBtn.addEventListener('click', function () {
							copyPlainText(keyVal, function () {
								if (keyInput) keyInput.select();
								toast('success', i18n.copied || 'Copied to clipboard!');
							});
						});
					}
				}
			});
		}).fail(function (jqXHR) {
			modal('error', i18n.errorTitle, ajaxErrorMessage(jqXHR, 'Could not create API key.'));
		}).always(function () {
			$btn.prop('disabled', false);
		});
	}

	$(document).on('click', '#rlm-create-key-btn', createNewApiKey);
	$(document).on('keydown', '#rlm-new-api-key-name', function (e) {
		if (e.key === 'Enter' || e.keyCode === 13) {
			e.preventDefault();
			createNewApiKey();
		}
	});

	$(document).on('click', '.rlm-js-rename-api-key', function () {
		var keyId = $(this).attr('data-key-id') || '';
		var currentName = $(this).attr('data-key-name') || '';
		if (!keyId) return;

		Swal.fire({
			title: i18n.renameApiKeyTitle || 'Rename API Key',
			input: 'text',
			inputValue: currentName,
			inputPlaceholder: i18n.renameApiKeyPlaceholder || 'e.g. Rahim, n8n Automation, Mobile App',
			inputAttributes: { maxlength: '100', autocapitalize: 'off', autocomplete: 'off' },
			showCancelButton: true,
			confirmButtonColor: '#2563eb',
			confirmButtonText: i18n.saveNameLabel || 'Save Name',
			cancelButtonText: i18n.cancel || 'Cancel',
			inputValidator: function (value) {
				if (!$.trim(value || '')) {
					return i18n.apiKeyNameRequired || 'Please enter a name or label for this API key.';
				}
				return null;
			}
		}).then(function (r) {
			if (!r.isConfirmed) return;
			var newName = $.trim(r.value || '');
			ajaxPost({ action: 'rlm_rename_api_key', key_id: keyId, name: newName }).done(function (resp) {
				if (resp && resp.success && resp.data) {
					invalidateViewCache();
					renderApiKeysTable(resp.data.keys || []);
					toast('success', i18n.apiKeyRenamed || 'API key renamed');
				} else {
					modal('error', i18n.errorTitle, (resp && resp.data && resp.data.message) || 'Could not rename API key.');
				}
			}).fail(function (jqXHR) {
				modal('error', i18n.errorTitle, ajaxErrorMessage(jqXHR, 'Could not rename API key.'));
			});
		});
	});

	$(document).on('click', '.rlm-js-revoke-api-key', function () {
		var keyId = $(this).attr('data-key-id') || '';
		var keyName = $(this).attr('data-key-name') || '';
		var keyPrefix = $(this).attr('data-key-prefix') || '';
		if (!keyId) return;

		Swal.fire({
			icon: 'warning',
			title: (i18n.confirmRevokeKey || 'Revoke API Key?') + (keyName ? ' "' + keyName + '"' : ''),
			text: (keyPrefix ? keyPrefix + ' — ' : '') + (i18n.confirmRevokeText || 'This key will immediately stop working. Other API keys will remain active.'),
			showCancelButton: true,
			confirmButtonColor: '#e11d48',
			confirmButtonText: i18n.yesRevoke || 'Yes, revoke it',
			cancelButtonText: i18n.cancel || 'Cancel'
		}).then(function (r) {
			if (!r.isConfirmed) return;
			ajaxPost({ action: 'rlm_revoke_api_key', key_id: keyId }).done(function (resp) {
				if (resp && resp.success && resp.data) {
					invalidateViewCache();
					renderApiKeysTable(resp.data.keys || []);
					toast('success', i18n.apiKeyRevoked || 'API key revoked');
				} else {
					modal('error', i18n.errorTitle, (resp && resp.data && resp.data.message) || 'Could not revoke API key.');
				}
			}).fail(function (jqXHR) {
				modal('error', i18n.errorTitle, ajaxErrorMessage(jqXHR, 'Could not revoke API key.'));
			});
		});
	});

	// 14. Auto-open drawers are initialized inside initView() above.
	// 15. Merge duplicate leads
	$(document).on('click', '.rlm-js-merge-dup', function () {
		var $btn = $(this);
		var primaryId = parseInt($btn.data('primary'), 10) || 0;
		var secondaryId = parseInt($btn.data('secondary'), 10) || 0;
		if (!primaryId || !secondaryId) return;
		Swal.fire({
			icon: 'question',
			title: 'Merge duplicate lead?',
			text: 'Lead #' + secondaryId + ' will be merged into #' + primaryId + ' (notes, tags, and timeline preserved) and then removed.',
			showCancelButton: true,
			confirmButtonColor: '#2563eb',
			confirmButtonText: 'Yes, merge'
		}).then(function (r) {
			if (!r.isConfirmed) return;
			$btn.prop('disabled', true);
			ajaxPost({ action: 'rlm_merge_duplicates', primary_id: primaryId, secondary_id: secondaryId }).done(function (resp) {
				if (resp.success) {
					toast('success', 'Leads merged successfully');
					reloadCurrentView(true);
				} else {
					modal('error', i18n.errorTitle, (resp.data && resp.data.message) || 'Merge failed.');
					$btn.prop('disabled', false);
				}
			});
		});
	});

	// 16. Retry failed campaign queue items
	$(document).on('click', '.rlm-js-retry-campaign', function () {
		var $btn = $(this);
		var campaignId = parseInt($btn.data('campaign-id'), 10) || 0;
		if (!campaignId) return;
		$btn.prop('disabled', true);
		ajaxPost({ action: 'rlm_retry_campaign', campaign_id: campaignId }).done(function (resp) {
			if (resp.success) {
				toast('success', resp.data.message || 'Re-queued for retry');
				reloadCurrentView(true);
			} else {
				modal('error', i18n.errorTitle, (resp.data && resp.data.message) || '');
				$btn.prop('disabled', false);
			}
		});
	});

	// 17. Send follow-up reminder digest now
	$(document).on('click', '.rlm-js-send-digest', function () {
		var $btn = $(this);
		$btn.prop('disabled', true);
		ajaxPost({ action: 'rlm_send_digest_now' }).done(function (resp) {
			if (resp.success) {
				modal('success', 'Digest Sent', resp.data.message || 'Done.');
			} else {
				modal('error', i18n.errorTitle, (resp.data && resp.data.message) || '');
			}
		}).always(function () {
			$btn.prop('disabled', false);
		});
	});

	// 18. Manual WooCommerce order sync
	$(document).on('click', '.rlm-js-sync-wc', function () {
		var $btn = $(this);
		$btn.prop('disabled', true);
		ajaxPost({ action: 'rlm_sync_wc' }).done(function (resp) {
			if (resp.success) {
				invalidateViewCache();
				modal('success', 'WooCommerce Sync', resp.data.message || 'Done.');
			} else {
				modal('error', i18n.errorTitle, (resp.data && resp.data.message) || '');
			}
		}).always(function () {
			$btn.prop('disabled', false);
		});
	});

	// 19. Dismiss onboarding banner
	$(document).on('click', '.rlm-js-dismiss-onboarding', function () {
		$('#rlm-onboarding-card').slideUp(200);
		invalidateViewCache();
		ajaxPost({ action: 'rlm_dismiss_onboarding' });
	});

	// 20. Send test outbound webhook
	$(document).on('click', '.rlm-js-test-webhook', function () {
		var $btn = $(this);
		$btn.prop('disabled', true);
		ajaxPost({ action: 'rlm_test_webhook' }).done(function (resp) {
			if (resp.success) {
				modal('success', 'Webhook OK', resp.data.message || 'Delivered.');
			} else {
				modal('error', 'Webhook Failed', (resp.data && resp.data.message) || 'Failed.');
			}
		}).fail(function (xhr) {
			var msg = (xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) || 'Request failed.';
			modal('error', 'Webhook Failed', msg);
		}).always(function () {
			$btn.prop('disabled', false);
		});
	});

	// 21. Kanban Drag-and-Drop status updates
	var draggedCard = null;
	$(document).on('dragstart', '.rlm-kanban-card', function (e) {
		draggedCard = this;
		$(this).css('opacity', '0.5');
		if (e.originalEvent && e.originalEvent.dataTransfer) {
			e.originalEvent.dataTransfer.effectAllowed = 'move';
			e.originalEvent.dataTransfer.setData('text/plain', $(this).data('lead-id'));
		}
	});
	$(document).on('dragend', '.rlm-kanban-card', function () {
		$(this).css('opacity', '1');
		$('.rlm-kanban-col').css('border-color', '#e2e8f0');
		draggedCard = null;
	});
	$(document).on('dragover', '.rlm-kanban-col', function (e) {
		e.preventDefault();
		$(this).css('border-color', '#2563eb');
	});
	$(document).on('dragleave', '.rlm-kanban-col', function () {
		$(this).css('border-color', '#e2e8f0');
	});
	$(document).on('drop', '.rlm-kanban-col', function (e) {
		e.preventDefault();
		var $col = $(this);
		$col.css('border-color', '#e2e8f0');
		if (!draggedCard) return;
		var $card = $(draggedCard);
		var $oldCol = $card.closest('.rlm-kanban-col');
		var newStatus = $col.data('status');
		var oldStatus = $oldCol.data('status');
		var leadId = parseInt($card.data('lead-id'), 10) || 0;
		if (!leadId || !newStatus || newStatus === oldStatus) return;

		$col.find('.rlm-kanban-empty').remove();
		$col.find('.rlm-kanban-list').prepend($card);
		$oldCol.find('.rlm-kanban-count').text($oldCol.find('.rlm-kanban-card').length);
		$col.find('.rlm-kanban-count').text($col.find('.rlm-kanban-card').length);

		ajaxPost({ action: 'rlm_lead_quick_update', lead_id: leadId, status: newStatus }).done(function (resp) {
			if (resp.success) {
				invalidateViewCache();
				toast('success', 'Status updated');
			} else {
				modal('error', i18n.errorTitle, (resp.data && resp.data.message) || 'Update failed.');
			}
		});
	});
})(jQuery);
