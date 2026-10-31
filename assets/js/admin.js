/**
 * ClickUp Admin JavaScript
 *
 * Handles admin UI interactions for the ClickUp Gravity Forms Add-On
 */
(function($) {
	'use strict';

	var GRClickUpAdmin = {

		init: function() {
			this.bindEvents();
			this.initializeFields();
		},

		bindEvents: function() {
			$(document).on('click', '.gr-clickup-copy-redirect', this.copyRedirectUrl);

			$(document).ajaxComplete(function(event, xhr, settings) {
				GRClickUpAdmin.maybeRefreshOAuthAfterAjax(xhr, settings);
			});

			$(document).on('click', '#gform-settings [type="submit"], #gform-settings button[type="submit"], .gform-settings__footer [type="submit"], .gform-settings__footer button[type="submit"], button.gform-settings__save-button', function() {
				var cfg = typeof GRClickUpAjax !== 'undefined' ? GRClickUpAjax.oauthMarkupRefresh : null;
				if (!cfg || !cfg.enabled) {
					return;
				}
				setTimeout(function() {
					GRClickUpAdmin.refreshOAuthMarkup();
				}, 900);
			});

			$(document).on('change', '#workspace_id', this.handleWorkspaceChange);
			$(document).on('change', '#space_id', this.handleSpaceChange);
			$(document).on('change', '#list_id', this.handleListChange);

			var usernameTimeout;
			$(document).on('input', '#assigned_user', function() {
				var username = $(this).val();
				var $field = $(this);

				clearTimeout(usernameTimeout);
				usernameTimeout = setTimeout(function() {
					if (username.length > 0) {
						GRClickUpAdmin.validateUsername(username, $field);
					}
				}, 500);
			});
		},

		initializeFields: function() {
			var selectedSpace = $('#space_id').val();
			if (selectedSpace) {
				this.populateLists(selectedSpace);
			}

			var selectedList = $('#list_id').val();
			if (selectedList) {
				this.populateStatusOptions(selectedList);
			}
		},

		handleWorkspaceChange: function() {
			var workspaceId = $(this).val();

			if (!workspaceId) {
				$('#space_id').html('<option value="">Select a Space</option>').prop('disabled', true);
				$('#list_id').html('<option value="">Select a List</option>').prop('disabled', true);
				return;
			}

			GRClickUpAdmin.showLoading('#space_id');

			$.ajax({
				url: GRClickUpAjax.ajax_url,
				type: 'POST',
				data: {
					action: 'gr_clickup_get_spaces',
					workspace_id: workspaceId,
					nonce: GRClickUpAjax.nonce
				},
				success: function(response) {
					GRClickUpAdmin.hideLoading('#space_id');

					var $spaceSelect = $('#space_id');
					$spaceSelect.empty();

					$spaceSelect.append(
						$('<option>', {
							value: '',
							text: 'Select a Space'
						})
					);

					if (response.success && Array.isArray(response.data)) {
						response.data.forEach(function(space) {
							$spaceSelect.append(
								$('<option>', {
									value: space.value,
									text: space.label
								})
							);
						});
						$spaceSelect.prop('disabled', false);
					} else {
						GRClickUpAdmin.showMessage($spaceSelect, 'No spaces found or error loading spaces', 'error');
					}
				},
				error: function() {
					GRClickUpAdmin.hideLoading('#space_id');
					GRClickUpAdmin.showMessage($('#space_id'), 'Error loading spaces', 'error');
				}
			});
		},

		handleSpaceChange: function() {
			var spaceId = $(this).val();

			if (!spaceId) {
				$('#list_id').html('<option value="">Select a List</option>').prop('disabled', true);
				return;
			}

			GRClickUpAdmin.populateLists(spaceId);
		},

		handleListChange: function() {
			var listId = $(this).val();

			if (listId) {
				GRClickUpAdmin.populateStatusOptions(listId);
			}

			$(this).closest('form').submit();
		},

		populateLists: function(spaceId) {
			if (!spaceId) {
				return;
			}

			var $listSelect = $('#list_id');
			var currentListId = $listSelect.val();

			$listSelect.prop('disabled', true);
			this.showLoading('#list_id');

			$.ajax({
				url: GRClickUpAjax.ajax_url,
				type: 'POST',
				data: {
					action: 'gr_clickup_get_lists',
					space_id: spaceId,
					nonce: GRClickUpAjax.nonce
				},
				success: function(response) {
					GRClickUpAdmin.hideLoading('#list_id');

					$listSelect.empty();

					$listSelect.append(
						$('<option>', {
							value: '',
							text: 'Select a List',
							selected: !currentListId
						})
					);

					if (response.success && Array.isArray(response.data)) {
						response.data.forEach(function(list) {
							var option = $('<option>', {
								value: list.value,
								text: list.label
							});

							if (list.value === currentListId) {
								option.prop('selected', true);
							}

							$listSelect.append(option);
						});

						$listSelect.prop('disabled', false);

						if (!currentListId || $listSelect.find('option[value="' + currentListId + '"]').length === 0) {
							$listSelect.val('');
						}
					} else {
						GRClickUpAdmin.showMessage($listSelect, 'No lists available', 'error');
					}
				},
				error: function() {
					GRClickUpAdmin.hideLoading('#list_id');
					$('#list_id').html('<option value="">Error loading lists</option>').prop('disabled', true);
				}
			});
		},

		populateStatusOptions: function(listId) {
			if (!listId) {
				return;
			}

			this.showLoading('#task_status');

			var $statusSelect = $('#task_status');
			var currentStatusValue = $statusSelect.val();

			var feedId = 0;
			var formAction = $('form#gform-settings').attr('action');
			if (formAction) {
				var matches = formAction.match(/feed_id=(\d+)/);
				if (matches && matches.length > 1) {
					feedId = matches[1];
				}
			}

			$.ajax({
				url: GRClickUpAjax.ajax_url,
				type: 'POST',
				data: {
					action: 'gr_clickup_get_statuses',
					list_id: listId,
					feed_id: feedId,
					nonce: GRClickUpAjax.nonce
				},
				success: function(response) {
					GRClickUpAdmin.hideLoading('#task_status');

					$statusSelect.empty();

					$statusSelect.append(
						$('<option>', {
							value: '',
							text: 'Select a Status'
						})
					);

					if (response.success && response.data.statuses && Array.isArray(response.data.statuses)) {
						var savedStatus = response.data.current_status || currentStatusValue;
						var foundSelected = false;

						response.data.statuses.forEach(function(status) {
							var option = $('<option>', {
								value: status.value,
								text: status.label
							});

							if (status.value === savedStatus) {
								option.prop('selected', true);
								foundSelected = true;
							}

							$statusSelect.append(option);
						});

						$statusSelect.prop('disabled', false);

						if (!foundSelected && savedStatus) {
							console.log('Previously selected status "' + savedStatus + '" not found in options');
						}
					} else {
						GRClickUpAdmin.showMessage($statusSelect, 'No statuses available', 'error');
						$statusSelect.prop('disabled', true);
					}
				},
				error: function() {
					GRClickUpAdmin.hideLoading('#task_status');
					$('#task_status').html('<option value="">Error loading statuses</option>').prop('disabled', true);
				}
			});
		},

		validateUsername: function(username, $field) {
			this.showLoading($field);
			this.removeMessage($field);

			var workspace_id = $('#workspace_id').val();

			$.ajax({
				url: GRClickUpAjax.ajax_url,
				type: 'POST',
				data: {
					action: 'gr_clickup_validate_username',
					workspace_id: workspace_id,
					username: username,
					nonce: GRClickUpAjax.nonce
				},
				success: function(response) {
					GRClickUpAdmin.hideLoading($field);

					if (response.success) {
						$field.removeClass('error').addClass('valid');
						GRClickUpAdmin.showMessage($field, 'Valid username', 'success');
					} else {
						$field.removeClass('valid').addClass('error');
						GRClickUpAdmin.showMessage($field, response.data.message || 'Invalid username', 'error');
					}
				},
				error: function() {
					GRClickUpAdmin.hideLoading($field);
					$field.removeClass('valid').addClass('error');
					GRClickUpAdmin.showMessage($field, 'Error validating username', 'error');
				}
			});
		},

		showLoading: function(target) {
			var $target = target instanceof jQuery ? target : $(target);
			var $loading = $('<span class="clickup-loading"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" fill="none" stroke="#0073aa" stroke-width="2" /></svg></span>');

			$target.siblings('.clickup-loading').remove();
			$target.after($loading);
		},

		hideLoading: function(target) {
			var $target = target instanceof jQuery ? target : $(target);
			$target.siblings('.clickup-loading').remove();
		},

		showMessage: function($field, message, type) {
			this.removeMessage($field);

			$field.after(
				$('<div>', {
					class: 'clickup-validation-message ' + type,
					text: message
				})
			);
		},

		removeMessage: function($field) {
			$field.siblings('.clickup-validation-message').remove();
		},

		maybeRefreshOAuthAfterAjax: function(xhr, settings) {
			var cfg = typeof GRClickUpAjax !== 'undefined' ? GRClickUpAjax.oauthMarkupRefresh : null;
			if (!cfg || !cfg.enabled) {
				return;
			}
			if (!xhr || xhr.status < 200 || xhr.status >= 300) {
				return;
			}
			var data = settings && settings.data;
			if (typeof data !== 'string') {
				return;
			}
			if (data.indexOf('action=') === -1) {
				return;
			}
			var savePlugin = /\baction=gf_(save|submit)[a-z0-9_]*plugin/i.test(data) ||
				/\baction=gf_save_plugin_settings\b/i.test(data) ||
				/\baction=gf_submit_plugin_settings\b/i.test(data);
			if (!savePlugin && data.indexOf('gf_save_plugin') === -1) {
				return;
			}
			var json = xhr.responseJSON;
			if (json && json.success === false) {
				return;
			}
			this.refreshOAuthMarkup();
		},

		refreshOAuthMarkup: function() {
			var cfg = typeof GRClickUpAjax !== 'undefined' ? GRClickUpAjax.oauthMarkupRefresh : null;
			if (!cfg || !cfg.enabled) {
				return;
			}
			var $wrap = $('#gr-clickup-oauth-actions');
			if (!$wrap.length) {
				return;
			}
			$.post(GRClickUpAjax.ajax_url, {
				action: cfg.action,
				nonce: cfg.nonce
			}).done(function(res) {
				if (res && res.success && res.data && typeof res.data.html === 'string') {
					$wrap.html(res.data.html);
				}
			});
		},

		copyRedirectUrl: function(e) {
			e.preventDefault();
			var $btn = $(this);
			var $label = $btn.find('.gform-button__text').first();
			if (!$label.length) {
				$label = $btn;
			}
			var sel = $btn.data('copy-target');
			var $input = sel ? $(sel) : $();
			if (!$input.length) {
				return;
			}
			var text = String($input.val() || '');
			var origLabel = $label.text().trim();
			var i18n = (typeof GRClickUpAjax !== 'undefined' && GRClickUpAjax.i18n) ? GRClickUpAjax.i18n : {};
			var copiedMsg = i18n.redirectCopied || 'Copied!';
			var failMsg = i18n.redirectCopyFailed || 'Could not copy. Select the URL and copy manually.';

			var restoreLabel = function() {
				setTimeout(function() {
					$label.text(origLabel);
				}, 2000);
			};

			var setFeedback = function(ok) {
				$label.text(ok ? copiedMsg : failMsg);
				restoreLabel();
			};

			var fallbackCopy = function() {
				try {
					$input.trigger('focus');
					$input[0].select();
					$input[0].setSelectionRange(0, text.length);
					var ok = document.execCommand('copy');
					setFeedback(ok);
				} catch (err) {
					setFeedback(false);
				}
			};

			if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
				navigator.clipboard.writeText(text).then(function() {
					setFeedback(true);
				}).catch(function() {
					fallbackCopy();
				});
			} else {
				fallbackCopy();
			}
		}
	};

	$(document).ready(function() {
		GRClickUpAdmin.init();
	});

})(jQuery);
