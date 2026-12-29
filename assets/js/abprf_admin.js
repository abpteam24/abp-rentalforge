if (!window.abprf_parent || !window.abprf_parent.length) {
    window.abprf_parent = jQuery('div.abprf_area');
}
let abprf_feature_data = JSON.parse(abprf_admin_data.feature_data);
let abprf_related_info = JSON.parse(abprf_admin_data.related_info);
let abprf_location_info = JSON.parse(abprf_admin_data.location_data);
//==========================Global=======================//
function abprf_admin_init(target = abprf_parent) {
    abprf_sortable(target);
    abprf_color_picker_init(target);
    abprf_wp_editor_init(target);
}
function abprf_sortable(target = abprf_parent) {
    let $sortable = target.find('.sortable_area:not(.abp_hidden *)');
    if ($sortable.length === 0) {
        $sortable = target.closest('.sortable_area');
    }
    if ($sortable.length > 0) {
        $sortable.sortable({
            handle: '.sortable_handle',
            stop: function (event, ui) {
                ui.item.trigger('abp_trigger');
            }
        });
    }
}
function abprf_color_picker_init(target = abprf_parent) {
    let $pickers = target.find('.abp_color_picker:not(.abp_hidden *)');
    if ($pickers.length > 0) {
        $pickers.wpColorPicker({
            change: function (event, ui) {
                setTimeout(function () {
                    jQuery(event.target).trigger('abp_trigger');
                }, 50);
            },
            clear: function (event) {
                setTimeout(function () {
                    jQuery(event.target).trigger('abp_trigger');
                }, 50);
            }
        });
    }
}
function abprf_wp_editor_init(target = abprf_parent) {
    let textArea = target.find('textarea.wp-editor-area');
    if (textArea.length > 0) {
        textArea.each(function () {
            let $currentTextarea = jQuery(this);
            let dynamicId = 'editor_' + Date.now() + '_' + Math.floor(Math.random() * 1000);
            $currentTextarea.attr('id', dynamicId);
            let $wrap = $currentTextarea.closest('.wp-editor-wrap');
            if ($wrap.length > 0) {
                $wrap.replaceWith($currentTextarea);
            }
            $currentTextarea.show();
            if (typeof wp !== 'undefined' && wp.editor) {
                wp.editor.remove(dynamicId);
                wp.editor.initialize(dynamicId, {
                    tinymce: {
                        wpautop: true,
                        cleanup: false,
                        verify_html: false,
                        entity_encoding: 'raw',
                        forced_root_block: false,
                        valid_elements: '*[*]',
                        setup: function (editor) {
                            editor.on('change keyup', function () {
                                editor.save();
                            });
                        }
                    },
                    quicktags: true,
                    mediaButtons: true
                });
            }
        });
    }
}
function abprf_emoji_check(str) {
    return !(/^fa[bsrld]\s/.test(str));
}
function abprf_property_filter_arg($this) {
    let parent = $this.closest('.abprf_admin');
    let filter_args = {};
    if (parent.find("[name='abprf_post_id']").length > 0) {
        filter_args['post_id'] = parent.find("[name='abprf_post_id']").val();
    } else {
        if (parent.find("[name='select_property_hidden']").length > 0) {
            filter_args['post_id'] = parent.find("[name='select_property_hidden']").val();
        } else {
            filter_args['post_id'] = parent.find(".data_property [name='post_id']").val();
        }
    }
    if (parent.find(".rental_property [data-page].abp_active").length > 0) {
        filter_args['page_number'] = parent.find(".rental_property [data-page].abp_active").attr('data-page');
    } else {
        filter_args['page_number'] = 1;
    }
    if (parent.find("[name='page_item']").length > 0) {
        filter_args['page_item'] = parseInt(parent.find("[name='page_item']").val());
    }
    return filter_args;
}
//========== Global Function =================//
window.abprf_popup_open_global = function (action, id = '', copy = 0) {
    if (action) {
        jQuery('body').addClass('_stop_scroll').find('[data-popup="#abprf_global_popup"]').addClass('in').promise().done(function () {
            let parent = abprf_parent.find('[data-popup="#abprf_global_popup"]').find('.popup_area').addClass(action);
            id = id !== '' ? id : '';
            let target = parent.find('.popup_body');
            let post_id = abprf_parent.find("[name='abprf_post_id']").val() || '';
            jQuery.ajax({
                type: 'POST', url: abprf_admin_data.ajax_url, data: {
                    "action": 'abprf_add_' + action, 'id': id, 'post_id': post_id, 'copy': copy, 'nonce': abprf_admin_data.nonce
                }, beforeSend: function () {
                    abprf_spinner(parent);
                    setTimeout(function () {
                        abprf_color_picker_init(parent);
                    }, 50);
                    abprf_toast_msg(abprf_admin_data.msg.loading);
                }, success: function (response) {
                    abprf_spinner_remove(parent);
                    if (response.data && response.data.hasOwnProperty('html')) {
                        target.html(response.data.html).promise().done(function () {
                            abprf_toast_msg(response.data.msg, response.data.type);
                            abprf_init(target);
                            if (action === 'rental_property') {
                                new ABPRF_Multi_Selection('div.abprf_admin .property_feature', abprf_feature_data);
                            }
                        });
                    }
                }, error: function (xhr) {
                    abprf_ajx_error(xhr, parent);
                }
            })
        });
    }
};
window.abprf_popup_close_global = function () {
    let deferred = jQuery.Deferred();
    let target = abprf_parent.find('[data-popup="#abprf_global_popup"]');
    if (target.length > 0) {
        target.removeClass('in').promise().done(function () {
            jQuery('body').removeClass('_stop_scroll');
            target.find('.popup_area').removeClass().addClass('popup_area').find('.popup_body').html('').promise().done(function () {
                deferred.resolve(true);
            });
        });
    } else {
        deferred.resolve(true);
    }
    return deferred.promise();
};
window.abprf_save_global = function (action, $_this) {
    if (action) {
        let $this = jQuery($_this);
        let parent = $this.closest('.abp_form');
        let formData = abprf_get_form_data(parent);
        let post_page = abprf_parent.find("[name='abprf_post_id']");
        if (post_page.length > 0) {
            formData.append('post_id', post_page.val());
        }
        if (action === 'rental_property') {
            formData.append('filter_args', JSON.stringify(abprf_property_filter_arg(abprf_parent.find('.abp_properties'))));
        }
        formData.append('nonce', abprf_admin_data.nonce);
        formData.append('action', 'abprf_save_' + action);
        jQuery.when(abprf_popup_close_global()).done(function (isClosed) {
            if (isClosed) {
                let target = abprf_parent.find('.' + action);
                let loader_target = target && target.length > 0 ? target : abprf_parent.find('.dashboard_content');
                jQuery.ajax({
                    type: 'POST', url: abprf_admin_data.ajax_url, contentType: false, processData: false, data: formData,
                    beforeSend: function () {
                        abprf_spinner(loader_target);
                        abprf_toast_msg(abprf_admin_data.msg.saving);
                    },
                    success: function (response) {
                        if (response.data) {
                            if (response.data.hasOwnProperty('js')) {
                                if (action === 'tax_location') {
                                    abprf_location_info = response.data.js;
                                    new ABPRF_Multi_Selection('div.abprf_admin .tax_location', abprf_location_info);
                                }
                            } else {
                                if (target && target.length > 0 && response.data.hasOwnProperty('html')) {
                                    target.html(response.data.html).promise().done(function () {
                                        abprf_init(target);
                                    });
                                } else {
                                    window.location.reload();
                                }
                            }
                            abprf_toast_msg(response.data.msg, response.data.type);
                        }
                        abprf_spinner_remove(loader_target);
                    },
                    error: function (xhr) {
                        abprf_ajx_error(xhr, loader_target);
                    }
                });
            }
        });
    }
};
window.abprf_delete_global = function (action, id = '') {
    if (confirm(abprf_admin_data.msg.confirm_delete + ' \n\n' + abprf_admin_data.msg.confirm_ok + ' \n ' + abprf_admin_data.msg.confirm_cancel)) {
        if (action && id) {
            let target = abprf_parent.find('.' + action);
            let loader_target = target && target.length > 0 ? target : abprf_parent.find('.dashboard_content');
            let formData = new FormData();
            formData.append('id', id);
            let post_page = abprf_parent.find("[name='abprf_post_id']");
            if (post_page.length > 0) {
                formData.append('post_id', post_page.val());
            }
            if (action === 'rental_property') {
                formData.append('filter_args', JSON.stringify(abprf_property_filter_arg(abprf_parent.find('.abp_properties'))));
            }
            formData.append('nonce', abprf_admin_data.nonce);
            formData.append('action', 'abprf_delete_' + action);
            jQuery.ajax({
                type: 'POST', url: abprf_admin_data.ajax_url, contentType: false, processData: false, data: formData,
                beforeSend: function () {
                    abprf_spinner(loader_target);
                    abprf_toast_msg(abprf_admin_data.msg.deleting, 'error');
                }, success: function (response) {
                    if (response.data) {
                        if (target && target.length > 0 && response.data.hasOwnProperty('html')) {
                            target.html(response.data.html).promise().done(function () {
                                abprf_init(target);
                            });
                        } else {
                            window.location.reload();
                        }
                        abprf_toast_msg(response.data.msg, response.data.type);
                    }
                    abprf_spinner_remove(loader_target);
                }, error: function (xhr) {
                    abprf_ajx_error(xhr, loader_target);
                }
            })
        }
    }
};
window.abprf_import_global = function (action) {
    if (action) {
        let target = abprf_parent.find('.' + action);
        if (action === 'dummy') {
            target = abprf_parent.find('#abprf_dummy_row');
        }
        jQuery.ajax({
            type: 'POST', url: abprf_admin_data.ajax_url, data: {
                "action": 'abprf_import_' + action, 'nonce': abprf_admin_data.nonce
            }, beforeSend: function () {
                abprf_spinner(target);
                abprf_toast_msg((abprf_admin_data.msg[action] ? abprf_admin_data.msg[action] : abprf_admin_data.msg.loading));
            }, success: function (response) {
                if (action === 'dummy') {
                    window.location.reload();
                } else {
                    if (target && target.length > 0 && response.data && response.data.hasOwnProperty('html')) {
                        target.html(response.data.html).promise().done(function () {
                            abprf_init(target);
                        });
                    }
                }
                abprf_spinner_remove(target);
                abprf_toast_msg(response.data.msg, response.data.type);
            }, error: function (xhr) {
                abprf_ajx_error(xhr, target);
            }
        });
    }
};
window.abprf_create_page = function (page_type) {
    if (page_type) {
        let abp_parent = abprf_parent.find('.dashboard_content');
        jQuery.ajax({
            type: 'POST', url: abprf_admin_data.ajax_url, data: {
                "action": "abprf_create_page", 'nonce': abprf_admin_data.nonce, 'type': page_type
            }, beforeSend: function () {
                abprf_spinner(abp_parent);
                abprf_toast_msg((abprf_admin_data.msg[page_type] ? abprf_admin_data.msg[page_type] : abprf_admin_data.msg.loading));
            }, success: function (response) {
                abprf_toast_msg(response.data.msg, response.data.type);
                window.location.reload();
            }, error: function (xhr) {
                abprf_ajx_error(xhr, abp_parent);
            }
        });
    }
};
window.abprf_plugin_config = function (action, page_type, $this) {
    if (page_type && action) {
        $this = jQuery($this);
        let parent = $this.closest('.dashboard_content');
        jQuery.ajax({
            type: 'POST', url: abprf_admin_data.ajax_url, data: {
                "action": 'abprf_' + action, 'nonce': abprf_admin_data.nonce, 'type': page_type
            }, beforeSend: function () {
                abprf_spinner(parent);
                abprf_toast_msg((abprf_admin_data.msg[page_type] ? abprf_admin_data.msg[page_type] : abprf_admin_data.msg.loading));
            }, success: function (response) {
                abprf_spinner_remove(parent);
                if (response.data && response.data.hasOwnProperty('msg')) {
                    abprf_toast_msg(response.data.msg, response.data.type);
                }
                setTimeout(function () {
                    window.location.reload();
                }, 1500);
            }, error: function (xhr) {
                abprf_ajx_error(xhr, parent);
            }
        });
    }
};
window.abprf_data_copy = function ($this) {
    $this = jQuery($this);
    navigator.clipboard.writeText($this.attr('data-code'));
    abprf_content_toogle($this);
};
window.abprf_dismiss_offer = function ($this) {
    $this = jQuery($this);
    let parent = $this.closest('.abp_notice');
    jQuery.ajax({
        type: 'POST', url: abprf_admin_data.ajax_url, data: {
            "action": "abprf_dismiss_offer", 'nonce': abprf_admin_data.nonce
        }, beforeSend: function () {
            abprf_spinner(parent);
        }, success: function (response) {
            abprf_spinner_remove(parent);
            abprf_toast_msg(response.data.msg, response.data.type);
            parent.slideUp('fast');
        }, error: function (xhr) {
            abprf_ajx_error(xhr, parent);
        }
    });
};
//=============================================================================Load initial=================//
(function ($) {
    "use strict";
    $(document).ready(function () {
        //=========Multi selection==============//
        new ABPRF_Multi_Selection('div.abprf_admin .related_item', abprf_related_info);
        new ABPRF_Multi_Selection('div.abprf_admin .tax_location', abprf_location_info);
        //=========Color Picker==============//
        $('.abprf_color_picker').wpColorPicker();
        $(document).on('click', function (e) {
            if (!$(e.target).closest('.abprf_color_picker').length) {
                $('.wp-picker-container.wp-picker-active').find('.wp-color-result').trigger('click');
            }
        });
        //=========Short able==============//
        $(document).find('div.abprf_area .sortable_area').sortable({
            handle: $(this).find('.sortable_handle'),
            stop: function (event, ui) {
                ui.item.trigger('abp_trigger');
            }
        });
    });
}(jQuery));
//==========Post=================//
(function ($) {
    "use strict";
    $(document).on("click", "div.abprf_admin button.post_permanent_remove", function () {
        let post_id = $(this).attr('data-post_id');
        let parent = $(this).closest('.abp_posts');
        $.ajax({
            type: 'POST', url: abprf_admin_data.ajax_url, data: {
                "action": "abprf_post_permanent_remove", 'post_id': post_id, 'nonce': abprf_admin_data.nonce
            }, beforeSend: function () {
                abprf_spinner(parent);
                abprf_toast_msg(abprf_admin_data.msg.post_deleting, 'error');
            }, success: function (response) {
                abprf_spinner_remove(parent);
                abprf_toast_msg(response.data.msg, 'warn');
                window.location.reload();
            }
        })
    });
    $(document).on("click", "div.abprf_admin button.post_move_trash", function () {
        let post_id = $(this).attr('data-post_id');
        let parent = $(this).closest('.abp_posts');
        $.ajax({
            type: 'POST', url: abprf_admin_data.ajax_url, data: {
                "action": "abprf_post_move_trash", 'post_id': post_id, 'nonce': abprf_admin_data.nonce
            }, beforeSend: function () {
                abprf_spinner(parent);
                abprf_toast_msg(abprf_admin_data.msg.post_trashing, 'error');
            }, success: function (response) {
                abprf_spinner_remove(parent);
                abprf_toast_msg(response.data.msg, 'warn');
                window.location.reload();
            }
        })
    });
    $(document).on("click", "div.abprf_admin button.post_restore", function () {
        let post_id = $(this).attr('data-post_id');
        let parent = $(this).closest('.abp_posts');
        $.ajax({
            type: 'POST', url: abprf_admin_data.ajax_url, data: {
                "action": "abprf_post_restore", 'post_id': post_id, 'nonce': abprf_admin_data.nonce
            }, beforeSend: function () {
                abprf_spinner(parent);
                abprf_toast_msg(abprf_admin_data.msg.post_restoring, 'info');
            }, success: function (response) {
                abprf_spinner_remove(parent);
                abprf_toast_msg(response.data.msg, 'success');
                window.location.reload();
            }
        })
    });
    $(document).on("click", "div.abprf_admin .post_list .pagination_area button[data-page]", function () {
        let $this = $(this);
        if (!$this.hasClass('abp_active')) {
            let filter_args = {};
            filter_args['page_number'] = parseInt($this.attr('data-page'));
            abprf_load_post_list($this, filter_args);
        }
    });
    $(document).on('abp_trigger', 'div.abprf_admin .abp_posts [name="post_title"]', function () {
        let $this = $(this);
        let filter_args = {};
        filter_args['post_title'] = $this.val();
        abprf_load_post_list($this, filter_args);
    });
    function abprf_load_post_list($this, filter_args) {
        let parent = $this.closest('.abp_posts');
        let target = parent.find('.post_list');
        if (parent.find("[name='select_hidden_post_status']").length > 0) {
            filter_args['status'] = parent.find("[name='select_hidden_post_status']").val();
        }
        if (parent.find("[name='page_item']").length > 0) {
            filter_args['page_item'] = parseInt(parent.find("[name='page_item']").val());
        }
        if (target.length > 0) {
            $.ajax({
                type: 'POST', url: abprf_admin_data.ajax_url, data: {
                    "action": "abprf_reload_post_list", "filter_args": filter_args, 'nonce': abprf_admin_data.nonce
                }, beforeSend: function () {
                    abprf_spinner(parent);
                    abprf_toast_msg(abprf_admin_data.msg.post_loading);
                }, success: function (response) {
                    if (response.data && response.data.hasOwnProperty('html')) {
                        target.html(response.data.html).promise().done(function () {
                            abprf_load_image(target);
                        });
                    }
                    abprf_spinner_remove(parent);
                    abprf_toast_msg(response.data.msg, response.data.type);
                }, error: function (xhr) {
                    abprf_ajx_error(xhr, parent);
                }
            });
        } else {
            parent.find('.post_tab').trigger('click');
        }
    }
}(jQuery));
//==========Properties=================//
(function ($) {
    "use strict";
    $(document).on("abp_trigger", "div.abprf_admin input[name='select_property_hidden']", function () {
        let parent = $(this).closest('.abprf_admin');
        let filter_args = abprf_property_filter_arg($(this));
        filter_args['post_id'] = $(this).val();
        filter_args['page_number'] = 1;
        abprf_load_property_list(parent, filter_args);
    });
    $(document).on('click', 'div.abprf_admin .rental_property .pagination_area button[data-page]', function () {
        let $this = $(this);
        if (!$this.hasClass('abp_active')) {
            let parent = $this.closest('.abprf_admin');
            let filter_args = abprf_property_filter_arg($this);
            filter_args['page_number'] = parseInt($this.attr('data-page'));
            abprf_load_property_list(parent, filter_args);
        }
    });
    function abprf_load_property_list(parent, filter_args) {
        let target = parent.find('.rental_property');
        if (target.length > 0) {
            $.ajax({
                type: 'POST', url: abprf_admin_data.ajax_url, data: {
                    "action": "abprf_reload_property_list", "filter_args": filter_args, 'nonce': abprf_admin_data.nonce
                }, beforeSend: function () {
                    abprf_spinner(target);
                    abprf_toast_msg(abprf_admin_data.msg.property_loading);
                }, success: function (response) {
                    target.html(response.data.html);
                    abprf_toast_msg(response.data.msg, 'success');
                    abprf_init(target);
                }
            });
        } else {
            parent.find('.properties_tab').trigger('click');
        }
    }
}(jQuery));
//==========Orders=================//
(function ($) {
    "use strict";
    $(document).on('submit', 'div.abprf_admin form.load_order_list', function (e) {
        e.preventDefault();
        let parent = $(this).closest('.abp_orders');
        let target = parent.find('.order_list');
        let formData = new FormData(this);
        if (parent.find('[data-page].abp_active').length > 0) {
            formData.append('page_number', parseInt(parent.find('[data-page].abp_active').attr('data-page')));
        }
        formData.append('page_item', parseInt(parent.find("[name='page_item']").val()));
        formData.append('status', parent.find('.order_status_menu [data-status].abp_active').attr('data-status'));
        formData.append('action', 'abprf_load_order_list');
        formData.append('nonce', abprf_admin_data.nonce);
        $.ajax({
            type: 'POST', url: abprf_admin_data.ajax_url, contentType: false, processData: false, data: formData,
            beforeSend: function () {
                abprf_spinner(parent);
                abprf_toast_msg(abprf_admin_data.msg.order_loading);
            },
            success: function (response) {
                abprf_spinner_remove(parent);
                target.html(response.data.html);
                abprf_toast_msg(response.data.msg, 'success');
                abprf_load_more();
            }
        });
    });
    $(document).on('click', 'div.abprf_admin .order_status_menu button[data-status]', function () {
        let $this = $(this);
        if (!$this.hasClass('abp_active')) {
            $this.closest('.order_status_menu').find('[data-status].abp_active').removeClass('abp_active').promise().done(function () {
                $this.addClass('abp_active').promise().done(function () {
                    $this.closest('.abp_orders').find('form.load_order_list').submit();
                });
            });
        }
    });
    $(document).on('click', 'div.abprf_admin button.abprf_item_cancel', function () {
        let $this = $(this);
        let parent = $(this).closest('.abp_orders');
        let item_id = $this.attr('data-item_id');
        if (confirm(abprf_admin_data.msg.confirm_delete + ' \n\n' + abprf_admin_data.msg.confirm_ok + ' \n ' + abprf_admin_data.msg.confirm_cancel)) {
            $.ajax({
                type: 'POST', url: abprf_admin_data.ajax_url, data: {
                    "action": "abprf_item_cancel", 'item_id': item_id, 'nonce': abprf_admin_data.nonce
                }, beforeSend: function () {
                    abprf_spinner(parent);
                    abprf_toast_msg(abprf_admin_data.msg.deleting, 'error');
                }, success: function (response) {
                    abprf_spinner_remove(parent);
                    abprf_toast_msg(response.data.msg);
                    $this.closest('.abp_orders').find('form.load_order_list').submit();
                }
            });
        }
    });
    $(document).on('click', 'div.abprf_admin .order_list .pagination_area button[data-page]', function () {
        let $this = $(this);
        if (!$this.hasClass('abp_active')) {
            let parent = $(this).closest('.order_list');
            parent.find('[data-page].abp_active').removeClass('abp_active').promise().done(function () {
                $this.addClass('abp_active').promise().done(function () {
                    $this.closest('.abp_orders').find('form.load_order_list').submit();
                });
            });
        }
    });
}(jQuery));
//==========Date/Additional/Client Form/Faq/Status configuration=================//
(function ($) {
    "use strict";
    //==========Dummy data configuration=================//
    $(document).on('click', 'div.abprf_admin button.import_dummy', function () {
        let parent = $(this).closest('.abprf_status, .abp_dashboard');
        $.ajax({
            type: 'POST', url: abprf_admin_data.ajax_url, data: {
                "action": "abprf_import_dummy", 'nonce': abprf_admin_data.nonce
            }, beforeSend: function () {
                abprf_spinner(parent);
                abprf_toast_msg(abprf_admin_data.msg.importing);
            }, success: function (response) {
                abprf_toast_msg(response.data.msg, 'success');
                window.location.reload();
            }
        });
    });
    $(document).on('click', 'div.abprf_admin button.remove_dummy', function () {
        if (confirm(abprf_admin_data.msg.confirm_delete + ' \n\n' + abprf_admin_data.msg.confirm_ok + ' \n ' + abprf_admin_data.msg.confirm_cancel)) {
            let parent = $(this).closest('.abprf_status, .abp_dashboard');
            $.ajax({
                type: 'POST', url: abprf_admin_data.ajax_url, data: {
                    "action": "abprf_remove_dummy", 'nonce': abprf_admin_data.nonce
                }, beforeSend: function () {
                    abprf_spinner(parent);
                    abprf_toast_msg(abprf_admin_data.msg.deleting, 'error');
                }, success: function (response) {
                    abprf_toast_msg(response.data.msg, 'success');
                    window.location.reload();
                }
            });
        }
    });
}(jQuery));
(function ($) {
    "use strict";
    //=========select  image / image==============//
    $(document).on('click', 'div.abprf_admin .add_image', function () {
        let parent = $(this);
        parent.find('.add_image_item').remove();
        wp.media.editor.send.attachment = function (props, attachment) {
            let attachment_id = attachment.id;
            let attachment_url = attachment.url;
            let html = '<div class="add_image_item" data-image-id="' + attachment_id + '"><span class="fas fa-times _circle_icon_xs remove_image"></span>';
            html += '<img class="_img_control" src="' + attachment_url + '" alt="' + attachment_id + '"/>';
            html += '</div>';
            parent.append(html);
            parent.find('input').val(attachment_id);
            parent.find('button').slideUp('fast');
        }
        wp.media.editor.open($(this));
        return false;
    });
    $(document).on('click', 'div.abprf_admin .remove_image', function (e) {
        e.stopPropagation();
        let parent = $(this).closest('.add_image');
        $(this).closest('.add_image_item').remove();
        parent.find('input').val('');
        parent.find('button').slideDown('fast');
    });
    $(document).on('click', 'div.abprf_admin .add_image_multi', function () {
        let parent = $(this).closest('.multiple_image_area');
        wp.media.editor.send.attachment = function (props, attachment) {
            let attachment_id = attachment.id;
            let attachment_url = attachment.url;
            let html = '<div class="multiple_image_item" data-image-id="' + attachment_id + '"><span class="fas fa-times _circle_icon_xs remove_image_multi"></span>';
            html += '<img class="_img_control" src="' + attachment_url + '" alt="' + attachment_id + '"/>';
            html += '</div>';
            parent.find('.multiple_image').append(html);
            let value = parent.find('.multiple_image_ids').val();
            value = value ? value + ',' + attachment_id : attachment_id;
            parent.find('.multiple_image_ids').val(value);
        }
        wp.media.editor.open($(this));
        return false;
    });
    $(document).on('click', 'div.abprf_admin .remove_image_multi', function () {
        let parent = $(this).closest('.multiple_image_area');
        let current_parent = $(this).closest('.multiple_image_item');
        let img_id = current_parent.data('image-id');
        current_parent.remove();
        let all_img_ids = parent.find('.multiple_image_ids').val();
        all_img_ids = all_img_ids.replace(',' + img_id, '')
        all_img_ids = all_img_ids.replace(img_id + ',', '')
        all_img_ids = all_img_ids.replace(img_id, '')
        parent.find('.multiple_image_ids').val(all_img_ids);
    });
    $(document).on('click', 'div.abprf_admin .icon_image_selection_area .icon_delete', function () {
        let parent = $(this).closest('.icon_image_selection_area');
        parent.find('input[type="hidden"]').val('');
        parent.find('[data-add-icon]').removeAttr('class');
        parent.find('.icon_item').slideUp('fast');
        parent.find('.image_icon_select_area').slideDown('fast');
    });
    $(document).on('click', 'div.abprf_admin button.image_select', function () {
        let $this = $(this);
        let parent = $this.closest('.icon_image_selection_area');
        wp.media.editor.send.attachment = function (props, attachment) {
            let attachment_id = attachment.id;
            let attachment_url = attachment.url;
            parent.find('input[type="hidden"]').val(attachment_id);
            parent.find('.icon_item').slideUp('fast');
            parent.find('img').attr('src', attachment_url);
            parent.find('.image_item').slideDown('fast');
            parent.find('.image_icon_select_area').slideUp('fast');
        }
        wp.media.editor.open($this);
        return false;
    });
    $(document).on('click', 'div.abprf_admin .icon_image_selection_area .image_delete', function () {
        let parent = $(this).closest('.icon_image_selection_area');
        parent.find('input[type="hidden"]').val('');
        parent.find('img').attr('src', '');
        parent.find('.image_item').slideUp('fast');
        parent.find('.image_icon_select_area').slideDown('fast');
    });
    //========= ==============//
    $(document).on('click', 'div.abprf_admin .delete_hook', function () {
        if (confirm(abprf_admin_data.msg.confirm_delete + ' \n\n' + abprf_admin_data.msg.confirm_ok + ' \n ' + abprf_admin_data.msg.confirm_cancel)) {
            let deleteArea = $(this).closest('.delete_area');
            let parent = $(this).closest('.configuration_content');
            deleteArea.slideUp(250, function () {
                $(this).remove();
                if (parent.find('.insertable_area .delete_area').length === 0) {
                    parent.find('.hide_on_load').slideUp(250);
                }
            });
            abprf_toast_msg(abprf_admin_data.msg.delete_success);
        }
    });
    $(document).on('click', 'div.abprf_admin .add_new_hook', function (e) {
        e.preventDefault();
        e.stopPropagation();
        e.stopImmediatePropagation();
        let parent = $(this).closest('.configuration_content');
        let target_element = $(this).next('.abp_hidden');
        if (target_element.length === 0) {
            target_element = parent.children('.abp_hidden');
        }
        if (target_element.length === 0) {
            target_element = parent.find('.abp_hidden').first();
        }
        let item_html = target_element.find('.hidden_content').html();
        if (!item_html || item_html === "undefined" || item_html === " ") {
            target_element = parent.find('.abp_hidden').first();
            item_html = target_element.find('.hidden_content').html();
        }
        let $item = $(item_html);
        let unique_id = 'abp_' + Date.now();
        if (target_element.attr('data-hidden_id') !== undefined) {
            if (item_html && item_html !== "undefined" && item_html.trim() !== "") {
                let current_id = $item.find('.hidden_id').val();
                $item.find('.hidden_id').val(unique_id);
                $item.find('input, select, textarea').each(function () {
                    let current_name = $(this).attr('name');
                    if (current_name && current_id) {
                        let regex = new RegExp(current_id, 'g');
                        let new_name = current_name.replace(regex, unique_id);
                        $(this).attr('name', new_name);
                    }
                });
            }
        }
        let $insertable_area = parent.find('.insertable_area').first();
        $insertable_area.append($item);
        let target = $item.hasClass('delete_area') ? $item : $item.find('.delete_area');
        if (target.length === 0) {
            target = $item;
        }
        target.find('.edit_area').slideDown('fast');
        parent.find('.hide_on_load').slideDown('fast');
        abprf_init(target);
        setTimeout(function () {
            //abprf_color_picker_init(target);
            abprf_wp_editor_init(target);
        }, 50);
        $(this).trigger('abp_trigger');
    });
    $(document).on('click', 'div.abprf_admin .edit_hook', function () {
        $(this).closest('.delete_area').toggleClass('active').find('.edit_area').slideToggle('fast');
        //$(this).closest('.delete_area').find('.edit_area').slideToggle('fast');
    });
    $(document).on('keyup change', 'div.abprf_admin [data-pass]', function () {
        let input_value = $(this).val();
        let input_id = $(this).attr('data-pass');
        $(this).closest('.delete_area').find("[data-paste='" + input_id + "']").each(function () {
            $(this).html(input_value);
        });
    });
}(jQuery));
//=================select icon=========================//
(function ($) {
    'use strict';
    let abprf_target_popup = $(document).find('div.abprf_admin .popup_icon');
    let abprf_category_list = abprf_target_popup.find('.dropdown_list');
    let abprf_search_field = abprf_target_popup.find('.abp_dropdown .abp_icon_search');
    let abprf_icon_title = abprf_target_popup.find('.item_icon_title');
    let abprf_icon_area = abprf_target_popup.find('.item_icon_area');
    let abprf_item_loader = abprf_target_popup.find('.item_loader');
    let search_result_icon = [];
    let total_icon = 0;
    let abprf_json_icon = [];
    $.getJSON(abprf_admin_data.icon_url, function (data) {
        abprf_json_icon = data;
        load_icon_category_list();
    }).fail(function () {
        abprf_icon_area.html('Nothing Found !');
    });
    $(document).on('click', 'div.abprf_admin .icon_image_selection_area button.icon_add', function () {
        load_icon_list();
    });
    $(document).on('abp_trigger', 'div.abprf_admin .abp_dropdown .abp_icon_search_hidden', function () {
        let search_value = $(this).val().toLowerCase().trim();
        if (search_value === '' || search_value.length > 2) {
            load_icon_list();
        }
    });
    abprf_search_field.keyup(function () {
        let search_value = $(this).val().toLowerCase().trim();
        if (search_value === '' || search_value.length > 2) {
            load_icon_list();
        }
    });
    abprf_search_field.change(function () {
        let search_value = $(this).val().toLowerCase().trim();
        if (search_value === '' || search_value.length > 2) {
            load_icon_list();
        }
    });
    abprf_target_popup.find('.popup_close').click(function () {
        abprf_search_field.val('').trigger('change');
        abprf_target_popup.find('.icon_item').removeClass('abp_active');
    });
    abprf_target_popup.on('click', '.icon_item', function () {
        let parent = $('[data-active-popup]').closest('.icon_image_selection_area');
        let icon_class = $(this).data('icon-class');
        if (icon_class) {
            parent.find('input[type="hidden"]').val(icon_class);
            parent.find('.image_icon_select_area').slideUp('fast');
            parent.find('.image_item').slideUp('fast');
            parent.find('.icon_item').slideDown('fast');
            if (abprf_emoji_check(icon_class)) {
                parent.find('[data-add-icon]').removeAttr('class').html(icon_class);
            } else {
                parent.find('[data-add-icon]').removeAttr('class').addClass(icon_class).html('');
            }
            abprf_target_popup.find('.icon_item').removeClass('abp_active');
            abprf_target_popup.find('.popup_close').trigger('click');
        }
    });
    // ─── get search icon array / initial array───────────
    function get_icon_array() {
        let pool = [];
        let search_value = abprf_search_field.val().toLowerCase().trim();
        if (search_value) {
            $.each(abprf_json_icon, function (i, group) {
                if (group.category.toLowerCase().includes(search_value)) {
                    $.each(group.icons, function (iconKey, iconLabel) {
                        let match = iconLabel.match(/#(.*?)#/);
                        let finalLabel = match ? match[1] : iconLabel;
                        pool.push({key: iconKey, label: finalLabel});
                    });
                    return pool;
                } else {
                    if (i !== 0) {
                        $.each(group.icons, function (iconKey, iconLabel) {
                            if (iconLabel.toLowerCase().includes(search_value)) {
                                let match = iconLabel.match(/#(.*?)#/);
                                let finalLabel = match ? match[1] : iconLabel;
                                pool.push({key: iconKey, label: finalLabel});
                            }
                        });
                    }
                }
            });
        } else {
            let group = abprf_json_icon[0];
            if (!group) return [];
            $.each(group.icons, function (iconKey, iconLabel) {
                pool.push({key: iconKey, label: iconLabel});
            });
        }
        return pool;
    }
    // ─── load input category ───────────
    function load_icon_category_list() {
        let category_list = $('<ul>').addClass('abp');
        $.each(abprf_json_icon, function (i, group) {
            let current_count = Object.keys(group.icons).length;
            if (i !== 0) {
                total_icon += current_count;
            }
            let text = group.category;
            let category_li = $('<li>').attr('data-value', text).attr('data-text', text);
            $('<span>').addClass('_mar_r_xxs').text(group.emoji).appendTo(category_li);
            $('<span>').text(text).appendTo(category_li);
            $('<span>').text('( ' + current_count + ' )').appendTo(category_li);
            category_li.appendTo(category_list);
        });
        category_list.appendTo(abprf_category_list);
        abprf_spinner(abprf_item_loader);
    }
    function load_icon_list() {
        abprf_icon_area.empty();
        search_result_icon = get_icon_array();
        if (search_result_icon.length === 0) {
            abprf_icon_area.html('Nothing Found !');
            updateCount();
            return;
        }
        $.each(search_result_icon, function (i, item) {
            let $item = $('<div>').addClass('icon_item').attr('title', item.label).attr('data-icon-class', item.key);
            let $preview;
            if (abprf_emoji_check(item.key)) {
                $preview = $('<span>').text(item.key);
            } else {
                $preview = $('<span>').addClass(item.key);
            }
            $item.append($preview);
            $item.append($('<i>').text(item.label));
            $item.appendTo(abprf_icon_area);
        });
        updateCount();
    }
    function updateCount() {
        let search_value = abprf_search_field.val();
        search_value = search_value ? search_value : 'Selected Icon'
        abprf_icon_title.text(search_value + ' : ' + search_result_icon.length + ' / ' + total_icon + ' icons');
    }
})(jQuery);
jQuery(document).ready(function ($) {
    $('#publish, .editor-post-publish-button').on('click', function (e) {
        let title = $('#title').val() || $('.editor-post-title__input').val();
        if (!title || title.trim().length === 0) {
            alert('Title empty! Please enter a title before updating.');
            e.preventDefault();
            return false;
        }
    });
});
//==========Dashboard Recent/Today Orders===========//
(function ($) {
    "use strict";
    //========== Today's bookings : click to open details popup ==========//
    $(document).on('click', 'div.abprf_admin .dash_booking_row', function () {
        let $this = $(this);
        let post_id = $this.attr('data-post');
        let start_time = $this.attr('data-start');
        if (!post_id || !start_time) {
            return;
        }
        jQuery('body').addClass('_stop_scroll').find('[data-popup="#abprf_global_popup"]').addClass('in').promise().done(function () {
            let parent = jQuery('body').find('[data-popup="#abprf_global_popup"]').find('.popup_area').addClass('dash_booking_popup_area');
            let target = parent.find('.popup_body');
            jQuery.ajax({
                type: 'POST', url: abprf_admin_data.ajax_url, data: {
                    "action": 'abprf_dashboard_booking_popup', 'post_id': post_id, 'start_time': start_time, 'nonce': abprf_admin_data.nonce
                }, beforeSend: function () {
                    abprf_spinner(parent);
                    abprf_toast_msg(abprf_admin_data.msg.loading);
                }, success: function (response) {
                    abprf_spinner_remove(parent);
                    if (response.data && response.data.hasOwnProperty('html')) {
                        target.html(response.data.html).promise().done(function () {
                            abprf_toast_msg(response.data.msg, response.data.type);
                            abprf_init(target);
                        });
                    }
                }, error: function (xhr) {
                    abprf_ajx_error(xhr, parent);
                }
            });
        });
    });
    //========== Dashboard : update book status (In Rent / Completed) ==========//
    $(document).on('click', 'div.abprf_admin .dash_book_status_btn', function (e) {
        e.preventDefault();
        e.stopPropagation();
        let $btn = $(this);
        let item_id = $btn.attr('data-item');
        let book_status = $btn.attr('data-status');
        if (!item_id || !book_status) {
            return;
        }
        let $row = $btn.closest('.dash_row, .dash_booking_item');
        jQuery.ajax({
            type: 'POST', url: abprf_admin_data.ajax_url, data: {
                "action": 'abprf_dashboard_book_status', 'item_id': item_id, 'book_status': book_status, 'nonce': abprf_admin_data.nonce
            }, beforeSend: function () {
                abprf_spinner($row.length ? $row : $btn.parent());
            }, success: function (response) {
                abprf_spinner_remove($row.length ? $row : $btn.parent());
                if (response.success && response.data) {
                    abprf_toast_msg(response.data.msg, response.data.type || 'success');
                    let $orders = $btn.closest('.abp_orders');
                    if ($orders.length) {
                        $orders.find('form.load_order_list').submit();
                    } else if ($row.hasClass('dash_deliver_row')) {
                        let $body = $btn.closest('.card_body');
                        let $group = $row.closest('.dash_order_group');
                        $row.slideUp(160, function () {
                            $(this).remove();
                            if ($group.length && $group.find('.dash_deliver_row').length === 0) {
                                $group.remove();
                            }
                            if ($body.length && $body.find('.dash_deliver_row').length === 0) {
                                $body.find('.dash_order_meta, .dash_booking_hint').hide();
                                $body.find('.dash_deliver_empty').show();
                            }
                        });
                    } else if (response.data.book_status_text) {
                        $btn.closest('.dash_booking_meta').find('.dash_book_status_chip').html('<i class="fas fa-clipboard-check"></i> ' + response.data.book_status_text);
                        $btn.replaceWith('<span class="dash_book_status_text">' + response.data.book_status_text + '</span>');
                    }
                } else if (response.data) {
                    abprf_toast_msg(response.data.msg, response.data.type || 'warn');
                }
            }, error: function (xhr) {
                abprf_ajx_error(xhr, $row.length ? $row : $btn.parent());
            }
        });
    });
}(jQuery));
//=========== Multi selection start=================//
class ABPRF_Multi_Selection {
    constructor(parentSelector, dataSource) {
        this.parent = document.querySelector(parentSelector);
        if (!this.parent) return;
        this.dataSource = dataSource;
        this.hiddenInput = this.parent.querySelector('.selected_area input[type="hidden"]');
        this.selectedList = this.parent.querySelector('.selected_list');
        this.init();
    }
    init() {
        this.searchEl = this.parent.querySelector('.item_search');
        this.featureListEl = this.parent.querySelector('.selection_list');
        this.loadPreSelected();
        this.bindEvents();
        this.render();
    }
    bindEvents() {
        if (this.searchEl) {
            ['focusin', 'click'].forEach(eventType => {
                this.searchEl.addEventListener(eventType, (e) => {
                    e.stopPropagation();
                    this.featureListEl?.classList.add('active');
                });
            });
            this.searchEl.addEventListener('input', () => this.render());
        }
        document.addEventListener('click', (e) => {
            if (!e.target.closest(this.parent.className.split(' ').map(c => ' ' + c).join(' '))) {
                this.featureListEl?.classList.remove('active');
            }
        });
    }
    loadPreSelected() {
        if (!this.hiddenInput || !this.selectedList) return;
        let hiddenVal = this.hiddenInput.value;
        let preIds = hiddenVal ? hiddenVal.split(',').map(s => s.trim()).filter(Boolean) : [];
        if (preIds.length > 0) {
            this.selectedList.innerHTML = '';
            preIds.forEach(id => {
                let f = this.dataSource.find(x => String(x.id) === String(id));
                if (!f) return;
                this.appendSelectedItem(f);
            });
        }
    }
    getSelectedIds() {
        let ids = [];
        this.parent.querySelectorAll('.selected_item').forEach(el => {
            let id = el.getAttribute('data-id');
            if (id) ids.push(id);
        });
        return ids;
    }
    render() {
        if (!this.featureListEl) return;
        let q = this.searchEl ? this.searchEl.value.toLowerCase() : '';
        let selectedIds = this.getSelectedIds();
        let available = this.dataSource.filter(f => {
            return selectedIds.indexOf(String(f.id)) === -1 && f.label.toLowerCase().indexOf(q) !== -1;
        });
        if (available.length === 0) {
            this.featureListEl.innerHTML = `<div class="item_empty">${abprf_admin_data.msg.no_item}</div>`;
            return;
        }
        this.featureListEl.innerHTML = available.map(f => {
            let icon_text = abprf_emoji_check(f.icon) ? `<span>${f.icon}</span>` : `<span class="${f.icon}"></span>`;
            let label = f.value ? f.label + '-' + f.value : f.label;
            return `
                <div class="selection_item" data-id="${f.id}">
                    <div class="_gap_xxs">${icon_text}${label}</div>
                    <span class="fa-solid fa-plus fs-add"></span>
                </div>
            `;
        }).join('');
        this.featureListEl.querySelectorAll('.selection_item').forEach(item => {
            item.addEventListener('click', () => {
                this.selectItem(item.getAttribute('data-id'));
            });
        });
    }
    selectItem(id) {
        let f = this.dataSource.find(x => String(x.id) === String(id));
        if (!f) return;
        let placeholder = this.selectedList.querySelector('.item_empty');
        if (placeholder) placeholder.remove();
        this.appendSelectedItem(f);
        this.updateHiddenField();
        this.render();
        setTimeout(() => {
            this.featureListEl?.classList.add('active');
        }, 0);
    }
    appendSelectedItem(f) {
        let div = document.createElement('div');
        div.className = 'selected_item';
        div.setAttribute('data-id', f.id);
        let icon_text = abprf_emoji_check(f.icon) ? `<span>${f.icon}</span>` : `<i class="${f.icon}"></i>`;
        let label = f.value ? f.label + '-' + f.value : f.label;
        div.innerHTML = `
            <div class="_gap_xs">${icon_text}${label}</div>
            <span class="item_remove">❌</span>
        `;
        div.querySelector('.item_remove').addEventListener('click', (e) => {
            e.stopPropagation();
            this.removeItem(f.id);
        });
        this.selectedList.appendChild(div);
    }
    removeItem(id) {
        let item = this.selectedList.querySelector(`.selected_item[data-id="${id}"]`);
        if (item) item.remove();
        if (!this.selectedList.querySelector('.selected_item')) {
            this.selectedList.innerHTML = `<div class="item_empty">${abprf_admin_data.msg.no_item_selected}</div>`;
        }
        this.updateHiddenField();
        this.render();
    }
    updateHiddenField() {
        if (this.hiddenInput) {
            this.hiddenInput.value = this.getSelectedIds().join(',');
        }
    }
}