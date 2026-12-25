/**
 * Custom Booking Fields Manager (Frontend)
 * Handles the interface for managing custom fields in each booking form instance
 */

(function($) {
	'use strict';

	let customFields = [];
	let editingIndex = -1;
	let bookingInstanceId = '';

	/**
	 * Initialize the custom fields manager
	 */
	function init() {
		// Get booking instance ID
		const container = $('.pn-tasks-manager-booking-container');
		if (!container.length) return;

		bookingInstanceId = container.data('booking-instance');
		if (!bookingInstanceId) return;

		// Load custom fields configuration for this instance
		loadCustomFields();

		// Render custom fields in the form
		renderCustomFieldsInForm();

		// Bind events
		bindEvents();
	}

	/**
	 * Load custom fields configuration via AJAX
	 */
	function loadCustomFields() {
		$.ajax({
			url: pnTasksManagerCustomFields.ajaxUrl,
			method: 'POST',
			data: {
				action: 'pn_tasks_manager_ajax_nopriv',
				pn_tasks_manager_ajax_nopriv_type: 'pn_tasks_manager_booking_get_custom_fields',
				booking_instance: bookingInstanceId,
				pn_tasks_manager_ajax_nopriv_nonce: pnTasksManagerCustomFields.nonce
			},
			success: function(response) {
				if (response && response.success && response.fields) {
					customFields = response.fields;
					renderCustomFieldsInForm();
				}
			}
		});
	}

	/**
	 * Render custom fields in the booking form
	 */
	function renderCustomFieldsInForm() {
		const container = $('#pn-tasks-manager-booking-custom-fields');
		if (!container.length || customFields.length === 0) return;

		let html = '';
		customFields.forEach(field => {
			html += renderField(field);
		});

		container.html(html);
	}

	/**
	 * Render a single field
	 */
	function renderField(field) {
		const requiredAttr = field.required ? 'required' : '';
		const requiredMark = field.required ? '<span class="pn-tasks-manager-booking-form-required">*</span>' : '';
		const placeholder = field.placeholder ? `placeholder="${escapeHtml(field.placeholder)}"` : '';

		let inputHtml = '';

		switch (field.type) {
			case 'textarea':
				inputHtml = `<textarea id="pn-tasks-manager-booking-${field.id}"
					name="custom_fields[${field.id}]"
					class="pn-tasks-manager-booking-form-textarea"
					${placeholder} ${requiredAttr}></textarea>`;
				break;

			case 'select':
				const options = field.options.split('\n').filter(opt => opt.trim());
				let selectOptions = field.placeholder ?
					`<option value="">${escapeHtml(field.placeholder)}</option>` : '';

				options.forEach(opt => {
					const optValue = opt.trim();
					selectOptions += `<option value="${escapeHtml(optValue)}">${escapeHtml(optValue)}</option>`;
				});

				inputHtml = `<select id="pn-tasks-manager-booking-${field.id}"
					name="custom_fields[${field.id}]"
					class="pn-tasks-manager-booking-form-input"
					${requiredAttr}>${selectOptions}</select>`;
				break;

			case 'checkbox':
				inputHtml = `<label class="pn-tasks-manager-checkbox-label">
					<input type="checkbox" id="pn-tasks-manager-booking-${field.id}"
						name="custom_fields[${field.id}]"
						value="yes" ${requiredAttr}>
					${escapeHtml(field.placeholder || field.label)}
				</label>`;
				break;

			default:
				inputHtml = `<input type="${field.type}"
					id="pn-tasks-manager-booking-${field.id}"
					name="custom_fields[${field.id}]"
					class="pn-tasks-manager-booking-form-input"
					${placeholder} ${requiredAttr}>`;
				break;
		}

		// For checkbox, don't wrap in form-group label
		if (field.type === 'checkbox') {
			return `<div class="pn-tasks-manager-booking-form-group">${inputHtml}</div>`;
		}

		return `
			<div class="pn-tasks-manager-booking-form-group">
				<label for="pn-tasks-manager-booking-${field.id}" class="pn-tasks-manager-booking-form-label">
					${escapeHtml(field.label)}
					${requiredMark}
				</label>
				${inputHtml}
			</div>
		`;
	}

	/**
	 * Bind event handlers
	 */
	function bindEvents() {
		// Configure fields button (admin only)
		$('#pn-tasks-manager-config-fields-btn').on('click', function() {
			showFieldsManagerPanel();
		});

		// Add field button
		$(document).on('click', '#pn-tasks-manager-add-booking-field-btn', function() {
			showFieldModal();
		});

		// Delegate events for dynamically created elements
		$(document).on('click', '.pn-tasks-manager-edit-field-btn', function() {
			const index = $(this).data('index');
			editField(index);
		});

		$(document).on('click', '.pn-tasks-manager-delete-field-btn', function() {
			const index = $(this).data('index');
			deleteField(index);
		});

		$(document).on('click', '.pn-tasks-manager-move-field-up-btn', function() {
			const index = $(this).data('index');
			moveField(index, -1);
		});

		$(document).on('click', '.pn-tasks-manager-move-field-down-btn', function() {
			const index = $(this).data('index');
			moveField(index, 1);
		});
	}

	/**
	 * Show the fields manager panel (admin only)
	 */
	function showFieldsManagerPanel() {
		const panelHtml = `
			<div class="pn-tasks-manager-popup pn-tasks-manager-popup-size-medium pn-tasks-manager-custom-fields-popup" data-pn-tasks-manager-remove-on-close="true">
				<div class="pn-tasks-manager-popup-overlay"></div>
				<div class="pn-tasks-manager-popup-content">
					<div class="pn-tasks-manager-popup-header">
						<div class="pn-tasks-manager-popup-title">
							<h2>${pnTasksManagerCustomFields.i18n.manageCustomFields || 'Manage Custom Fields'}</h2>
						</div>
						<button type="button" class="pn-tasks-manager-popup-close-wrapper" aria-label="${pnTasksManagerCustomFields.i18n.close || 'Close'}" title="${pnTasksManagerCustomFields.i18n.close || 'Close'}">
							<i class="material-icons-outlined" aria-hidden="true">close</i>
						</button>
					</div>
					<div class="pn-tasks-manager-popup-body">
						<div class="pn-tasks-manager-booking-fields-list"></div>
						<button type="button" id="pn-tasks-manager-add-booking-field-btn" class="pn-tasks-manager-btn pn-tasks-manager-btn-mini pn-tasks-manager-btn-primary" style="margin-top: 15px;">${pnTasksManagerCustomFields.i18n.addCustomField || 'Add Custom Field'}
						</button>
					</div>
					<div class="pn-tasks-manager-popup-footer">
						<button type="button" class="pn-tasks-manager-custom-fields-close pn-tasks-manager-popup-close pn-tasks-manager-popup-close-link" aria-label="Close">
							${pnTasksManagerCustomFields.i18n.close || 'Close'}
						</button>
						<button type="button" class="pn-tasks-manager-btn pn-tasks-manager-btn-primary pn-tasks-manager-save-all-fields-btn">
							<span class="pn-tasks-manager-save-label-full">${pnTasksManagerCustomFields.i18n.saveChanges || 'Save Changes'}</span><span class="pn-tasks-manager-save-label-short">${pnTasksManagerCustomFields.i18n.save || 'Save'}</span>
						</button>
					</div>
				</div>
			</div>
		`;

		$('body').append(panelHtml);
		PN_TASKS_MANAGER_Popups.open($('.pn-tasks-manager-custom-fields-popup').last());
		renderFieldsList();

		// Bind events
		$('.pn-tasks-manager-custom-fields-close').on('click', closeModal);
		$('.pn-tasks-manager-save-all-fields-btn').on('click', saveAllFields);
	}

	/**
	 * Save all fields configuration via AJAX
	 */
	function saveAllFields() {
		const button = $('.pn-tasks-manager-save-all-fields-btn');
		const originalHtml = button.html();
		button.prop('disabled', true).text(pnTasksManagerCustomFields.i18n.saving || 'Saving...');

		$.ajax({
			url: pnTasksManagerCustomFields.ajaxUrl,
			method: 'POST',
			data: {
				action: 'pn_tasks_manager_ajax',
				pn_tasks_manager_ajax_type: 'save_booking_custom_fields',
				booking_instance: bookingInstanceId,
				fields: JSON.stringify(customFields),
				pn_tasks_manager_ajax_nonce: pnTasksManagerCustomFields.nonce
			},
			success: function(response) {
				if (response && response.success) {
					// Refresh the form to show new fields
					renderCustomFieldsInForm();
					closeModal();
					alert(pnTasksManagerCustomFields.i18n.changesSaved || 'Changes saved successfully!');
				} else {
					alert(pnTasksManagerCustomFields.i18n.errorSaving || 'Error saving changes.');
					button.prop('disabled', false).html(originalHtml);
				}
			},
			error: function() {
				alert(pnTasksManagerCustomFields.i18n.errorSaving || 'Error saving changes.');
				button.prop('disabled', false).html(originalHtml);
			}
		});
	}

	/**
	 * Render the fields list
	 */
	function renderFieldsList() {
		const container = $('.pn-tasks-manager-booking-fields-list');

		if (customFields.length === 0) {
			container.html('<p style="color: #666; font-style: italic;">' +
				pnTasksManagerCustomFields.i18n.noCustomFields + '</p>');
			return;
		}

		let html = '<div class="pn-tasks-manager-custom-fields-table">';

		customFields.forEach((field, index) => {
			const typeLabel = getFieldTypeLabel(field.type);
			const requiredBadge = field.required ?
				'<span class="pn-tasks-manager-badge pn-tasks-manager-badge-required">Required</span>' : '';

			html += `
				<div class="pn-tasks-manager-custom-field-row">
					<div class="pn-tasks-manager-custom-field-info">
						<div class="pn-tasks-manager-custom-field-label">
							<strong>${escapeHtml(field.label)}</strong>
							${requiredBadge}
						</div>
						<div class="pn-tasks-manager-custom-field-meta">
							<span class="pn-tasks-manager-custom-field-type">${typeLabel}</span>
							<span class="pn-tasks-manager-custom-field-id">ID: ${escapeHtml(field.id)}</span>
						</div>
					</div>
					<div class="pn-tasks-manager-custom-field-actions">
						<button type="button" class="pn-tasks-manager-btn pn-tasks-manager-btn-mini pn-tasks-manager-move-field-up-btn"
							data-index="${index}" ${index === 0 ? 'disabled' : ''} title="${pnTasksManagerCustomFields.i18n.moveUp}">
							<i class="material-icons-outlined">arrow_upward</i>
						</button>
						<button type="button" class="pn-tasks-manager-btn pn-tasks-manager-btn-mini pn-tasks-manager-move-field-down-btn"
							data-index="${index}" ${index === customFields.length - 1 ? 'disabled' : ''} title="${pnTasksManagerCustomFields.i18n.moveDown}">
							<i class="material-icons-outlined">arrow_downward</i>
						</button>
						<button type="button" class="pn-tasks-manager-btn pn-tasks-manager-btn-mini pn-tasks-manager-edit-field-btn"
							data-index="${index}" title="${pnTasksManagerCustomFields.i18n.edit}">
							<i class="material-icons-outlined">edit</i>
						</button>
						<button type="button" class="pn-tasks-manager-btn pn-tasks-manager-btn-mini pn-tasks-manager-btn-danger pn-tasks-manager-delete-field-btn"
							data-index="${index}" title="${pnTasksManagerCustomFields.i18n.delete}">
							<i class="material-icons-outlined">delete</i>
						</button>
					</div>
				</div>
			`;
		});

		html += '</div>';
		container.html(html);
	}

	/**
	 * Show the field modal for adding/editing
	 */
	function showFieldModal(fieldData = null) {
		editingIndex = fieldData ? customFields.indexOf(fieldData) : -1;

		const isEdit = editingIndex !== -1;
		const field = isEdit ? customFields[editingIndex] : {
			id: '',
			label: '',
			type: 'text',
			required: false,
			placeholder: '',
			options: ''
		};

		const modalHtml = `
			<div class="pn-tasks-manager-popup pn-tasks-manager-popup-size-medium pn-tasks-manager-custom-fields-popup" data-pn-tasks-manager-remove-on-close="true">
				<div class="pn-tasks-manager-popup-overlay"></div>
				<div class="pn-tasks-manager-popup-content">
					<div class="pn-tasks-manager-popup-header">
						<div class="pn-tasks-manager-popup-title">
							<h2>${isEdit ? pnTasksManagerCustomFields.i18n.editField : pnTasksManagerCustomFields.i18n.addField}</h2>
						</div>
						<button type="button" class="pn-tasks-manager-popup-close-wrapper" aria-label="${pnTasksManagerCustomFields.i18n.close || 'Close'}" title="${pnTasksManagerCustomFields.i18n.close || 'Close'}">
							<i class="material-icons-outlined" aria-hidden="true">close</i>
						</button>
					</div>
					<div class="pn-tasks-manager-popup-body">
						<div class="pn-tasks-manager-form-group">
							<label for="field-label">${pnTasksManagerCustomFields.i18n.fieldLabel} <span class="required">*</span></label>
							<input type="text" id="field-label" class="pn-tasks-manager-field" value="${escapeHtml(field.label)}"
								placeholder="${pnTasksManagerCustomFields.i18n.fieldLabelPlaceholder}" required>
							<p class="description">${pnTasksManagerCustomFields.i18n.fieldLabelDesc}</p>
						</div>

						<div class="pn-tasks-manager-form-group">
							<label for="field-id">${pnTasksManagerCustomFields.i18n.fieldId} <span class="required">*</span></label>
							<input type="text" id="field-id" class="pn-tasks-manager-field" value="${escapeHtml(field.id)}"
								placeholder="${pnTasksManagerCustomFields.i18n.fieldIdPlaceholder}" required ${isEdit ? 'readonly' : ''}>
							<p class="description">${pnTasksManagerCustomFields.i18n.fieldIdDesc}</p>
						</div>

						<div class="pn-tasks-manager-form-group">
							<label for="field-type">${pnTasksManagerCustomFields.i18n.fieldType} <span class="required">*</span></label>
							<select id="field-type" class="pn-tasks-manager-field">
								<option value="text" ${field.type === 'text' ? 'selected' : ''}>${pnTasksManagerCustomFields.i18n.typeText}</option>
								<option value="email" ${field.type === 'email' ? 'selected' : ''}>${pnTasksManagerCustomFields.i18n.typeEmail}</option>
								<option value="tel" ${field.type === 'tel' ? 'selected' : ''}>${pnTasksManagerCustomFields.i18n.typeTel}</option>
								<option value="number" ${field.type === 'number' ? 'selected' : ''}>${pnTasksManagerCustomFields.i18n.typeNumber}</option>
								<option value="date" ${field.type === 'date' ? 'selected' : ''}>${pnTasksManagerCustomFields.i18n.typeDate}</option>
								<option value="textarea" ${field.type === 'textarea' ? 'selected' : ''}>${pnTasksManagerCustomFields.i18n.typeTextarea}</option>
								<option value="select" ${field.type === 'select' ? 'selected' : ''}>${pnTasksManagerCustomFields.i18n.typeSelect}</option>
								<option value="checkbox" ${field.type === 'checkbox' ? 'selected' : ''}>${pnTasksManagerCustomFields.i18n.typeCheckbox}</option>
							</select>
							<p class="description">${pnTasksManagerCustomFields.i18n.fieldTypeDesc}</p>
						</div>

						<div class="pn-tasks-manager-form-group">
							<label for="field-placeholder">${pnTasksManagerCustomFields.i18n.fieldPlaceholder}</label>
							<input type="text" id="field-placeholder" class="pn-tasks-manager-field" value="${escapeHtml(field.placeholder)}"
								placeholder="${pnTasksManagerCustomFields.i18n.fieldPlaceholderPlaceholder}">
							<p class="description">${pnTasksManagerCustomFields.i18n.fieldPlaceholderDesc}</p>
						</div>

						<div class="pn-tasks-manager-form-group field-options-group" style="${field.type === 'select' ? '' : 'display: none;'}">
							<label>${pnTasksManagerCustomFields.i18n.fieldOptions}</label>
							<div id="field-options-manager" class="pn-tasks-manager-options-manager"></div>
							<button type="button" id="add-option-btn" class="pn-tasks-manager-btn pn-tasks-manager-btn-mini pn-tasks-manager-btn-transparent">${pnTasksManagerCustomFields.i18n.addOption || 'Add Option'}
							</button>
							<p class="description">${pnTasksManagerCustomFields.i18n.fieldOptionsDesc}</p>
						</div>

						<div class="pn-tasks-manager-form-group">
							<label class="pn-tasks-manager-checkbox-label">
								<input type="checkbox" id="field-required" ${field.required ? 'checked' : ''}>
								${pnTasksManagerCustomFields.i18n.fieldRequired}
							</label>
							<p class="description">${pnTasksManagerCustomFields.i18n.fieldRequiredDesc}</p>
						</div>
					</div>
					<div class="pn-tasks-manager-popup-footer">
						<button type="button" class="pn-tasks-manager-custom-fields-cancel pn-tasks-manager-popup-close pn-tasks-manager-popup-close-link" aria-label="Close">
							${pnTasksManagerCustomFields.i18n.cancel}
						</button>
						<button type="button" class="pn-tasks-manager-btn pn-tasks-manager-btn-primary pn-tasks-manager-save-field-btn">
							${isEdit ? pnTasksManagerCustomFields.i18n.update : pnTasksManagerCustomFields.i18n.add}
						</button>
					</div>
				</div>
			</div>
		`;

		$('body').append(modalHtml);
		PN_TASKS_MANAGER_Popups.open($('.pn-tasks-manager-custom-fields-popup').last());

		// Bind modal events
		$('.pn-tasks-manager-custom-fields-cancel').on('click', closeModal);
		$('.pn-tasks-manager-save-field-btn').on('click', saveField);

		// Auto-generate ID from label
		if (!isEdit) {
			$('#field-label').on('input', function() {
				if ($('#field-id').val() === '' || $('#field-id').data('auto')) {
					const id = generateFieldId($(this).val());
					$('#field-id').val(id).data('auto', true);
				}
			});

			$('#field-id').on('input', function() {
				$(this).data('auto', false);
			});
		}

		// Show/hide options field based on type
		$('#field-type').on('change', function() {
			const showOptions = $(this).val() === 'select';
			$('.field-options-group').toggle(showOptions);
		});

		// Initialize options manager
		initOptionsManager(field.options || '');

		// Add option button
		$('#add-option-btn').on('click', addOption);

		// Focus first field only where it will not open an on-screen keyboard over the footer.
		if (window.matchMedia('(min-width: 769px) and (pointer: fine)').matches) {
			setTimeout(() => $('#field-label').focus(), 100);
		}
	}

	/**
	 * Initialize options manager
	 */
	function initOptionsManager(optionsString) {
		const manager = $('#field-options-manager');
		manager.empty();

		if (optionsString) {
			const options = optionsString.split('\n').filter(opt => opt.trim());
			options.forEach(option => renderOption(option.trim()));
		}
	}

	/**
	 * Add a new option
	 */
	function addOption() {
		const option = prompt(pnTasksManagerCustomFields.i18n.enterOptionLabel || 'Enter option label:');
		if (option && option.trim()) {
			renderOption(option.trim());
		}
	}

	/**
	 * Render an option in the manager
	 */
	function renderOption(label) {
		const manager = $('#field-options-manager');
		const optionHtml = `
			<div class="pn-tasks-manager-option-item" data-option="${escapeHtml(label)}">
				<span class="pn-tasks-manager-option-handle">
					<i class="material-icons-outlined">drag_indicator</i>
				</span>
				<span class="pn-tasks-manager-option-label">${escapeHtml(label)}</span>
				<div class="pn-tasks-manager-option-actions">
					<button type="button" class="pn-tasks-manager-option-move-up" title="${pnTasksManagerCustomFields.i18n.moveUp || 'Move up'}">
						<i class="material-icons-outlined">arrow_upward</i>
					</button>
					<button type="button" class="pn-tasks-manager-option-move-down" title="${pnTasksManagerCustomFields.i18n.moveDown || 'Move down'}">
						<i class="material-icons-outlined">arrow_downward</i>
					</button>
					<button type="button" class="pn-tasks-manager-option-delete" title="${pnTasksManagerCustomFields.i18n.delete || 'Delete'}">
						<i class="material-icons-outlined">delete</i>
					</button>
				</div>
			</div>
		`;
		manager.append(optionHtml);

		// Bind events for this option
		const optionEl = manager.children().last();
		optionEl.find('.pn-tasks-manager-option-move-up').on('click', function() {
			moveOptionUp(optionEl);
		});
		optionEl.find('.pn-tasks-manager-option-move-down').on('click', function() {
			moveOptionDown(optionEl);
		});
		optionEl.find('.pn-tasks-manager-option-delete').on('click', function() {
			optionEl.remove();
		});
	}

	/**
	 * Move option up
	 */
	function moveOptionUp(optionEl) {
		const prev = optionEl.prev();
		if (prev.length) {
			optionEl.insertBefore(prev);
		}
	}

	/**
	 * Move option down
	 */
	function moveOptionDown(optionEl) {
		const next = optionEl.next();
		if (next.length) {
			optionEl.insertAfter(next);
		}
	}

	/**
	 * Get options from manager
	 */
	function getOptionsFromManager() {
		const options = [];
		$('#field-options-manager .pn-tasks-manager-option-item').each(function() {
			options.push($(this).data('option'));
		});
		return options.join('\n');
	}

	/**
	 * Close the modal
	 */
	function closeModal() {
		// Close only the top custom-fields popup (add/edit over the manager).
		PN_TASKS_MANAGER_Popups.close($('.pn-tasks-manager-custom-fields-popup').last());
	}

	/**
	 * Save the field
	 */
	function saveField() {
		const label = $('#field-label').val().trim();
		const id = $('#field-id').val().trim();
		const type = $('#field-type').val();
		const placeholder = $('#field-placeholder').val().trim();
		const options = getOptionsFromManager();
		const required = $('#field-required').is(':checked');

		// Validation
		if (!label) {
			alert(pnTasksManagerCustomFields.i18n.errorLabelRequired);
			$('#field-label').focus();
			return;
		}

		if (!id) {
			alert(pnTasksManagerCustomFields.i18n.errorIdRequired);
			$('#field-id').focus();
			return;
		}

		// Check for duplicate ID (except when editing the same field)
		const duplicateIndex = customFields.findIndex((f, index) =>
			f.id === id && index !== editingIndex
		);
		if (duplicateIndex !== -1) {
			alert(pnTasksManagerCustomFields.i18n.errorIdDuplicate);
			$('#field-id').focus();
			return;
		}

		// Validate ID format (lowercase, numbers, underscores only)
		if (!/^[a-z0-9_]+$/.test(id)) {
			alert(pnTasksManagerCustomFields.i18n.errorIdInvalid);
			$('#field-id').focus();
			return;
		}

		const fieldData = {
			id,
			label,
			type,
			required,
			placeholder,
			options: type === 'select' ? options : ''
		};

		if (editingIndex !== -1) {
			customFields[editingIndex] = fieldData;
		} else {
			customFields.push(fieldData);
		}

		updateFieldsList();
		renderFieldsList();
		closeModal();
	}

	/**
	 * Edit a field
	 */
	function editField(index) {
		if (customFields[index]) {
			showFieldModal(customFields[index]);
		}
	}

	/**
	 * Delete a field
	 */
	function deleteField(index) {
		if (!confirm(pnTasksManagerCustomFields.i18n.confirmDelete)) {
			return;
		}

		customFields.splice(index, 1);
		updateFieldsList();
		renderFieldsList();
	}

	/**
	 * Move a field up or down
	 */
	function moveField(index, direction) {
		const newIndex = index + direction;

		if (newIndex < 0 || newIndex >= customFields.length) {
			return;
		}

		[customFields[index], customFields[newIndex]] = [customFields[newIndex], customFields[index]];
		updateFieldsList();
		renderFieldsList();
	}

	/**
	 * Update fields list after modifications
	 * (Actual save to database happens when admin clicks "Save Changes")
	 */
	function updateFieldsList() {
		renderFieldsList();
	}

	/**
	 * Generate a field ID from label
	 */
	function generateFieldId(label) {
		return 'custom_' + label
			.toLowerCase()
			.replace(/[^a-z0-9]+/g, '_')
			.replace(/^_+|_+$/g, '');
	}

	/**
	 * Get field type label for display
	 */
	function getFieldTypeLabel(type) {
		const labels = {
			text: pnTasksManagerCustomFields.i18n.typeText,
			email: pnTasksManagerCustomFields.i18n.typeEmail,
			tel: pnTasksManagerCustomFields.i18n.typeTel,
			number: pnTasksManagerCustomFields.i18n.typeNumber,
			date: pnTasksManagerCustomFields.i18n.typeDate,
			textarea: pnTasksManagerCustomFields.i18n.typeTextarea,
			select: pnTasksManagerCustomFields.i18n.typeSelect,
			checkbox: pnTasksManagerCustomFields.i18n.typeCheckbox
		};
		return labels[type] || type;
	}

	/**
	 * Escape HTML
	 */
	function escapeHtml(text) {
		const map = {
			'&': '&amp;',
			'<': '&lt;',
			'>': '&gt;',
			'"': '&quot;',
			"'": '&#039;'
		};
		return String(text).replace(/[&<>"']/g, m => map[m]);
	}


	// Initialize when DOM is ready
	$(document).ready(init);

})(jQuery);
