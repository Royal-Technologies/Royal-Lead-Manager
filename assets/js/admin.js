/**
 * Royal Lead Manager — Admin JavaScript
 * Uses local SweetAlert2, local DataTables, instant client-side tabs,
 * live template preview, Bangla SMS 70-char counter, and eSMS provider presets.
 */
(function ($) {
	'use strict';

	var data = window.rlmData || {};
	var i18n = data.i18n || {};

	function toast(icon, title, text) {
		if (window.Swal) {
			Swal.fire({
				toast: true,
				position: 'top-end',
				icon: icon || 'success',
				title: title || '',
				text: text || '',
				showConfirmButton: false,
				timer: 3200,
				timerProgressBar: true
			});
		}
	}

	function modal(icon, title, text) {
		if (window.Swal) {
			return Swal.fire({ icon: icon, title: title, text: text, confirmButtonColor: '#2563eb' });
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

	// 1. Show server flash message with SweetAlert2 on load
	if (data.flash && data.flash.message) {
		modal(data.flash.type || 'success', data.flash.title || '', data.flash.message);
	}

	// 2. Instant Client-Side Tab Switching with URL hash persistence
	$('[data-rlm-tabs]').each(function () {
		var $group = $(this);
		var $tabs = $group.find('> .rlm-tabs .rlm-tab');
		var $panels = $group.find('> .rlm-tab-panel');
		var $hiddenTabInput = $('#rlm-settings-active-tab');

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
				window.history.replaceState(null, '', '#' + tabId);
			}
			// Adjust DataTables column widths when revealing a hidden tab
			if ($.fn.DataTable) {
				$panels.filter('[data-panel="' + tabId + '"]').find('table.rlm-datatable').each(function () {
					if ($.fn.DataTable.isDataTable(this)) {
						$(this).DataTable().columns.adjust();
					}
				});
			}
		}

		$tabs.on('click', function () {
			activateTab($(this).data('tab'), true);
		});

		var initialHash = (window.location.hash || '').replace('#', '');
		if (initialHash) {
			activateTab(initialHash, false);
		}
	});

	// 3. Initialize local DataTables
	if ($.fn.DataTable) {
		$('.rlm-datatable').each(function () {
			var $tbl = $(this);
			var pageLen = parseInt($tbl.data('page-length'), 10) || 25;
			var orderCol = $tbl.data('order-col');
			var orderDir = $tbl.data('order-dir') || 'desc';
			var opts = {
				pageLength: pageLen,
				responsive: true,
				scrollX: true,
				language: {
					search: '',
					searchPlaceholder: i18n.searchPlaceholder || 'Quick search...'
				}
			};
			if (typeof orderCol !== 'undefined' && orderCol !== '') {
				opts.order = [[parseInt(orderCol, 10), orderDir]];
			}
			$tbl.DataTable(opts);
		});
	}

	// 4. Leads Bulk Actions UI
	$('#rlm-check-all').on('change', function () {
		$('.rlm-row-check').prop('checked', $(this).is(':checked'));
	});

	$('#rlm-bulk-type').on('change', function () {
		var val = $(this).val();
		$('#rlm-bulk-status').toggle(val === 'change_status');
		$('#rlm-bulk-assign').toggle(val === 'assign');
	});

	$('#rlm-bulk-leads-form').on('submit', function (e) {
		var type = $('#rlm-bulk-type').val();
		if (!type) {
			e.preventDefault();
			toast('warning', i18n.selectLeadFirst || 'Select an action first.');
			return;
		}
		if (type === 'export_csv') return;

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
	$('#rlm-generate-batch-btn').on('click', function () {
		var $btn = $(this);
		var count = parseInt($('#rlm-batch-count').val(), 10) || 20;
		var product = $('#rlm-batch-product').val() || '';
		$btn.prop('disabled', true);
		ajaxPost({ action: 'rlm_batch_generate', count: count, product: product }).done(function (resp) {
			if (resp.success) {
				if (resp.data.count === 0) {
					modal('info', 'No New Leads', 'There are no eligible leads with status "New" matching your filter.');
				} else {
					window.location.reload();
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
							Swal.close();
							toast('info', 'Marked as No WhatsApp');
						});
					});
				}
			}).then(function (r) {
				if (r.isConfirmed) {
					ajaxPost({ action: 'rlm_batch_action', lead_id: leadId, batch_action: 'sent' }).done(function () {
						toast('success', 'Marked Sent (follow-up +2 days)');
					});
				} else if (r.isDenied) {
					ajaxPost({ action: 'rlm_batch_action', lead_id: leadId, batch_action: 'replied' }).done(function () {
						toast('success', 'Marked Replied');
					});
				}
			});
		}, 900);
	});

	// 8. Lead Detail: Template switcher, Quick Update, Activity Logger
	$('#rlm-detail-wa-tpl').on('change', function () {
		var txt = $(this).val() || '';
		var phone = $(this).data('phone');
		$('#rlm-detail-wa-text').val(txt);
		if (phone) {
			$('#rlm-detail-wa-link').attr('href', 'https://wa.me/' + phone + '?text=' + encodeURIComponent(txt));
		}
	});
	$('#rlm-detail-wa-text').on('input', function () {
		var phone = $('#rlm-detail-wa-tpl').data('phone');
		if (phone) {
			$('#rlm-detail-wa-link').attr('href', 'https://wa.me/' + phone + '?text=' + encodeURIComponent($(this).val()));
		}
	});

	$('#rlm-quick-update-form').on('submit', function (e) {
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
				toast('success', i18n.saved);
				$('#rlm-detail-followup-val').text(payload.next_followup || '—');
				$('#rlm-detail-status-badge').text($form.find('[name="status"] option:selected').text());
			} else {
				modal('error', i18n.errorTitle, (resp.data && resp.data.message) || '');
			}
		});
	});

	$('#rlm-add-activity-form').on('submit', function (e) {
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
						setTimeout(function () { window.location.reload(); }, 600);
					}
				});
			}
		});
	});

	// 10. Templates: Live Preview, Placeholder insert, Bangla SMS 70-char part counter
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

	if ($('#rlm-tpl-body').length) {
		$('#rlm-tpl-body, #rlm-tpl-subject, #rlm-tpl-channel').on('input change', renderClientPreview);
		renderClientPreview();
	}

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

	// Campaign SMS template live counter
	function updateCampSmsCounter() {
		var $opt = $('#rlm-sms-tpl option:selected');
		if ($opt.length) {
			calcSmsCounter($opt.data('body') || '', $('#rlm-camp-sms-counter'));
		}
	}
	$('#rlm-sms-tpl').on('change', updateCampSmsCounter);
	updateCampSmsCounter();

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
					.then(function () { window.location.reload(); });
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
				setTimeout(function () { window.location.reload(); }, 500);
			}
		});
	});

	// 12. Settings: Dynamic SMS Provider fields (synced with eSMS drivers)
	function syncSmsProviderFields() {
		var p = $('#rlm-sms-provider').val() || 'generic';
		$('.rlm-sms-username-wrap').toggle(p === 'mimsms' || p === 'bdwebs');
		$('.rlm-sms-tx-wrap').toggle(p === 'mimsms');
		$('.rlm-sms-generic-only').toggle(p === 'generic');
		$('.rlm-sms-generic-field').toggle(p === 'generic' || p === 'bdwebs');
	}
	if ($('#rlm-sms-provider').length) {
		$('#rlm-sms-provider').on('change', syncSmsProviderFields);
		syncSmsProviderFields();
	}

	// 13. REST API Key Regenerate / Revoke
	$('#rlm-regen-key-btn').on('click', function () {
		Swal.fire({
			icon: 'warning',
			title: i18n.confirmRegenKey,
			text: i18n.confirmRegenText,
			showCancelButton: true,
			confirmButtonColor: '#2563eb'
		}).then(function (r) {
			if (!r.isConfirmed) return;
			ajaxPost({ action: 'rlm_regenerate_api_key' }).done(function (resp) {
				if (resp.success) {
					$('#rlm-api-key-prefix').text(resp.data.prefix);
					Swal.fire({
						icon: 'success',
						title: i18n.apiKeyReady,
						html: '<p>' + (i18n.apiKeyWarning || '') + '</p><input type="text" readonly value="' + resp.data.key + '" class="swal2-input" style="font-family:monospace;font-size:13px;" onclick="this.select();">',
						confirmButtonColor: '#2563eb'
					});
				}
			});
		});
	});

	$('#rlm-revoke-key-btn').on('click', function () {
		Swal.fire({
			icon: 'warning',
			title: i18n.confirmRevokeKey,
			text: i18n.confirmRevokeText,
			showCancelButton: true,
			confirmButtonColor: '#e11d48'
		}).then(function (r) {
			if (!r.isConfirmed) return;
			ajaxPost({ action: 'rlm_revoke_api_key' }).done(function (resp) {
				if (resp.success) {
					$('#rlm-api-key-prefix').text('No active key');
					toast('success', 'API key revoked');
				}
			});
		});
	});
})(jQuery);
