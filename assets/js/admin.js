/**
 * ClickUp Admin JavaScript
 * 
 * Handles admin UI interactions for the ClickUp Gravity Forms Add-On
 */
(function($) {
    'use strict';
    
    // Main ClickUp admin object
    var GFClickUpAdmin = {
        
        /**
         * Initialize the admin functionality
         */
        init: function() {
            // Set up event handlers
            this.bindEvents();
            
            // Initialize on page load
            this.initializeFields();
        },
        
        /**
         * Bind all event handlers
         */
        bindEvents: function() {
            // Handle workspace selection
            $(document).on('change', '#workspace_id', this.handleWorkspaceChange);
            
            // Handle space selection
            $(document).on('change', '#space_id', this.handleSpaceChange);
            
            // Handle list selection
            $(document).on('change', '#list_id', this.handleListChange);
            
            // Handle username validation
            var usernameTimeout;
            $(document).on('input', '#assigned_user', function() {
                var username = $(this).val();
                var $field = $(this);
                
                // Clear previous timeout
                clearTimeout(usernameTimeout);
                
                // Set new timeout (debounce)
                usernameTimeout = setTimeout(function() {
                    if (username.length > 0) {
                        GFClickUpAdmin.validateUsername(username, $field);
                    }
                }, 500);
            });
        },
        
        /**
         * Initialize form fields on page load
         */
        initializeFields: function() {
            // Check if we need to populate lists on page load
            var selectedSpace = $('#space_id').val();
            if (selectedSpace) {
                this.populateLists(selectedSpace);
            }
            
            // Check if we need to populate status options on page load
            var selectedList = $('#list_id').val();
            if (selectedList) {
                this.populateStatusOptions(selectedList);
            }
        },
        
        /**
         * Handle workspace selection change
         */
        handleWorkspaceChange: function() {
            var workspaceId = $(this).val();
            
            if (!workspaceId) {
                // Reset dependent dropdowns
                $('#space_id').html('<option value="">Select a Space</option>').prop('disabled', true);
                $('#list_id').html('<option value="">Select a List</option>').prop('disabled', true);
                return;
            }
            
            // Show loading indicator
            GFClickUpAdmin.showLoading('#space_id');
            
            // Make AJAX request to get spaces
            $.ajax({
                url: GFClickUpAjax.ajax_url,
                type: 'POST',
                data: {
                    action: 'gf_clickup_get_spaces',
                    workspace_id: workspaceId,
                    nonce: GFClickUpAjax.nonce
                },
                success: function(response) {
                    // Hide loading indicator
                    GFClickUpAdmin.hideLoading('#space_id');
                    
                    var $spaceSelect = $('#space_id');
                    $spaceSelect.empty();
                    
                    // Add default option
                    $spaceSelect.append(
                        $('<option>', {
                            value: '',
                            text: 'Select a Space'
                        })
                    );
                    
                    if (response.success && Array.isArray(response.data)) {
                        // Add space options
                        response.data.forEach(function(space) {
                            $spaceSelect.append(
                                $('<option>', {
                                    value: space.value,
                                    text: space.label
                                })
                            );
                        });
                        
                        // Enable the dropdown
                        $spaceSelect.prop('disabled', false);
                    } else {
                        // Show error message
                        GFClickUpAdmin.showMessage($spaceSelect, 'No spaces found or error loading spaces', 'error');
                    }
                },
                error: function() {
                    // Hide loading indicator
                    GFClickUpAdmin.hideLoading('#space_id');
                    
                    // Show error message
                    GFClickUpAdmin.showMessage($('#space_id'), 'Error loading spaces', 'error');
                }
            });
        },
        
        /**
         * Handle space selection change
         */
        handleSpaceChange: function() {
            var spaceId = $(this).val();
            
            if (!spaceId) {
                // Reset list dropdown
                $('#list_id').html('<option value="">Select a List</option>').prop('disabled', true);
                return;
            }
            
            // Populate lists for the selected space
            GFClickUpAdmin.populateLists(spaceId);
        },
        
        /**
         * Handle list selection change
         */
        handleListChange: function() {
            var listId = $(this).val();
            
            if (listId) {
                // Populate status options for the selected list
                GFClickUpAdmin.populateStatusOptions(listId);
            }
            
            // Submit the form to reload the page with the new list selection
            $(this).closest('form').submit();
        },
        
        /**
         * Populate lists dropdown based on selected space
         * 
         * @param {string} spaceId The space ID
         */
        populateLists: function(spaceId) {
            if (!spaceId) {
                return;
            }
            
            // Disable dependent dropdowns while loading
            var $listSelect = $('#list_id');
            var currentListId = $listSelect.val(); // Store current selection
            
            $listSelect.prop('disabled', true);
            
            // Show loading indicator
            this.showLoading('#list_id');
            
            // Fetch lists for selected space
            $.ajax({
                url: GFClickUpAjax.ajax_url,
                type: 'POST',
                data: {
                    action: 'gf_clickup_get_lists',
                    space_id: spaceId,
                    nonce: GFClickUpAjax.nonce
                },
                success: function(response) {
                    // Hide loading indicator
                    GFClickUpAdmin.hideLoading('#list_id');
                    
                    // Clear existing options
                    $listSelect.empty();
                    
                    // Always add placeholder option first
                    $listSelect.append(
                        $('<option>', {
                            value: '',
                            text: 'Select a List',
                            selected: !currentListId
                        })
                    );
                    
                    if (response.success && Array.isArray(response.data)) {
                        // Add each option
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
                        
                        // Enable the dropdown
                        $listSelect.prop('disabled', false);
                        
                        // If no valid selection exists, select the placeholder
                        if (!currentListId || $listSelect.find('option[value="' + currentListId + '"]').length === 0) {
                            $listSelect.val('');
                        }
                    } else {
                        // Show error message
                        GFClickUpAdmin.showMessage($listSelect, 'No lists available', 'error');
                    }
                },
                error: function() {
                    // Hide loading indicator
                    GFClickUpAdmin.hideLoading('#list_id');
                    
                    // Show error message
                    $('#list_id').html('<option value="">Error loading lists</option>').prop('disabled', true);
                }
            });
        },
        
        /**
         * Populate status options based on selected list
         * 
         * @param {string} listId The list ID
         */
        populateStatusOptions: function(listId) {
            if (!listId) {
                return;
            }
            
            // Show loading indicator
            this.showLoading('#task_status');
            
            // Store the current selected value
            var $statusSelect = $('#task_status');
            var currentStatusValue = $statusSelect.val();
            
            // Get the feed ID from the form action URL if available
            var feedId = 0;
            var formAction = $('form#gform-settings').attr('action');
            if (formAction) {
                var matches = formAction.match(/feed_id=(\d+)/);
                if (matches && matches.length > 1) {
                    feedId = matches[1];
                }
            }
            
            $.ajax({
                url: GFClickUpAjax.ajax_url,
                type: 'POST',
                data: {
                    action: 'gf_clickup_get_statuses',
                    list_id: listId,
                    feed_id: feedId,
                    nonce: GFClickUpAjax.nonce
                },
                success: function(response) {
                    // Hide loading indicator
                    GFClickUpAdmin.hideLoading('#task_status');
                    
                    // Clear the select
                    $statusSelect.empty();
                    
                    // Add default option
                    $statusSelect.append(
                        $('<option>', {
                            value: '',
                            text: 'Select a Status'
                        })
                    );
                    
                    if (response.success && response.data.statuses && Array.isArray(response.data.statuses)) {
                        // Get stored status from response if available
                        var savedStatus = response.data.current_status || currentStatusValue;
                        
                        // Track if we found the previously selected value
                        var foundSelected = false;
                        
                        response.data.statuses.forEach(function(status) {
                            var option = $('<option>', {
                                value: status.value,
                                text: status.label
                            });
                            
                            // If this option matches the previously selected value, select it
                            if (status.value === savedStatus) {
                                option.prop('selected', true);
                                foundSelected = true;
                            }
                            
                            $statusSelect.append(option);
                        });
                        
                        // Enable the dropdown
                        $statusSelect.prop('disabled', false);
                        
                        // If the previously selected value is no longer available, select the default
                        if (!foundSelected && savedStatus) {
                            console.log('Previously selected status "' + savedStatus + '" not found in options');
                        }
                    } else {
                        // Show error message
                        GFClickUpAdmin.showMessage($statusSelect, 'No statuses available', 'error');
                        $statusSelect.prop('disabled', true);
                    }
                },
                error: function() {
                    // Hide loading indicator
                    GFClickUpAdmin.hideLoading('#task_status');
                    
                    // Show error message
                    $('#task_status').html('<option value="">Error loading statuses</option>').prop('disabled', true);
                }
            });
        },
        
        /**
         * Validate username via AJAX
         * 
         * @param {string} username The username to validate
         * @param {jQuery} $field The field element
         */
        validateUsername: function(username, $field) {
            // Show loading indicator
            this.showLoading($field);
            
            // Remove previous messages
            this.removeMessage($field);

            var workspace_id = $('#workspace_id').val();
            
            $.ajax({
                url: GFClickUpAjax.ajax_url,
                type: 'POST',
                data: {
                    action: 'gf_clickup_validate_username',
                    workspace_id: workspace_id,
                    username: username,
                    nonce: GFClickUpAjax.nonce
                },
                success: function(response) {
                    // Hide loading indicator
                    GFClickUpAdmin.hideLoading($field);
                    
                    if (response.success) {
                        // Valid username
                        $field.removeClass('error').addClass('valid');
                        GFClickUpAdmin.showMessage($field, 'Valid username', 'success');
                    } else {
                        // Invalid username
                        $field.removeClass('valid').addClass('error');
                        GFClickUpAdmin.showMessage($field, response.data.message || 'Invalid username', 'error');
                    }
                },
                error: function() {
                    // Hide loading indicator
                    GFClickUpAdmin.hideLoading($field);
                    
                    // Show error message
                    $field.removeClass('valid').addClass('error');
                    GFClickUpAdmin.showMessage($field, 'Error validating username', 'error');
                }
            });
        },
        
        /**
         * Show loading indicator
         * 
         * @param {string|jQuery} target Element to show loading indicator for
         */
        showLoading: function(target) {
            var $target = target instanceof jQuery ? target : $(target);
            var $loading = $('<span class="clickup-loading"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" fill="none" stroke="#0073aa" stroke-width="2" /></svg></span>');
            
            // Remove any existing loading indicators
            $target.siblings('.clickup-loading').remove();
            
            // Add new loading indicator
            $target.after($loading);
        },
        
        /**
         * Hide loading indicator
         * 
         * @param {string|jQuery} target Element to hide loading indicator for
         */
        hideLoading: function(target) {
            var $target = target instanceof jQuery ? target : $(target);
            $target.siblings('.clickup-loading').remove();
        },
        
        /**
         * Show validation message
         * 
         * @param {jQuery} $field The field element
         * @param {string} message The message to show
         * @param {string} type Message type (error or success)
         */
        showMessage: function($field, message, type) {
            // Remove any existing messages
            this.removeMessage($field);
            
            // Add new message
            $field.after(
                $('<div>', {
                    class: 'clickup-validation-message ' + type,
                    text: message
                })
            );
        },
        
        /**
         * Remove validation message
         * 
         * @param {jQuery} $field The field element
         */
        removeMessage: function($field) {
            $field.siblings('.clickup-validation-message').remove();
        }
    };
    
    // Initialize on document ready
    $(document).ready(function() {
        GFClickUpAdmin.init();
    });
    
})(jQuery); 