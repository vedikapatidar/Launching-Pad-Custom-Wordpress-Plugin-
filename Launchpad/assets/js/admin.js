jQuery(document).ready(function($){

        // === Dark / Light admin theme toggle ===
    var $wrap = $('.wrap.glp-wrap');

    function glpApplyAdminTheme(theme) {
        if (!$wrap.length) return;

        $wrap.removeClass('glp-dark glp-light');
        $wrap.addClass('glp-' + theme);

        // Save preference in localStorage
        try {
            window.localStorage.setItem('glpAdminTheme', theme);
        } catch (e) {}

        // Update button label + icon
        var $label = $('#glp-theme-toggle-label');
        var $icon  = $('#glp-theme-toggle-icon');
        if (theme === 'dark') {
            $label.text('Light mode');
            $icon.text('☀️');
        } else {
            $label.text('Dark mode');
            $icon.text('🌙');
        }
    }

    // Initial theme (default = light)
    var savedTheme = 'light';
    try {
        var t = window.localStorage.getItem('glpAdminTheme');
        if (t === 'dark' || t === 'light') {
            savedTheme = t;
        }
    } catch (e) {}

    glpApplyAdminTheme(savedTheme);

    // Toggle on button click
    $('#glp-theme-toggle').on('click', function () {
        var newTheme = $wrap.hasClass('glp-dark') ? 'light' : 'dark';
        glpApplyAdminTheme(newTheme);
    });
    // === end Dark / Light toggle ===

    // Tabs
    $('.glp-tabs a').on('click', function(e){
        e.preventDefault();
        $('.glp-tabs a').removeClass('nav-tab-active');
        $(this).addClass('nav-tab-active');
        var id = $(this).attr('href');
        $('.glp-tab').hide();
        $(id).show();

        // update URL hash without scrolling
        history.replaceState(null, null, id);
    });

    // On load: if there's a hash, show that tab (keeps tab after redirect)
    var initHash = window.location.hash;
    if ( initHash && $('.glp-tabs a[href="' + initHash + '"]').length ) {
        $('.glp-tabs a[href="' + initHash + '"]').trigger('click');
    } else {
        // ensure default active tab shows
        $('.glp-tabs a.nav-tab-active').trigger('click');
    }

    // ---- Helpers ----

    // ---- Ensure color picker is initialized when Color panel is shown ----
    function ensureGlpColorInitialized() {
        var $el = $('.glp-color');
        if ( typeof wp !== 'undefined' && wp.color && $el.length ) {
            $el.each(function(){
                var $this = $(this);
                if ( ! $this.data('glp-color-initialized') ) {
                    $this.wpColorPicker();
                    $this.data('glp-color-initialized', true);
                }
            });
        }
    }

    // helper: adjust upload/remove visibility for image panel depending on mode
    function updateImageControlsForMode(mode) {
        // mode: 'image' | 'theme' | others
        var hasCustom = !!$('#glp-bg-id').val(); // if a custom image is already selected
        if ( mode === 'theme' ) {
            // Hide upload/remove in theme mode (preview only)
            $('.glp-upload-bg').hide();
            $('.glp-remove-bg').hide();
        } else if ( mode === 'image' ) {
            // Show upload button; show remove only if a custom image exists
            $('.glp-upload-bg').show();
            if ( hasCustom ) $('.glp-remove-bg').show();
            else $('.glp-remove-bg').hide();
        } else {
            // other modes: hide upload/remove (no image actions)
            $('.glp-upload-bg').hide();
            $('.glp-remove-bg').hide();
        }
    }

    // showBgPanelByType: unified preview handler for image/theme/color/gradient/video
    function showBgPanelByType(val) {
        // hide all panels first (existing)
        $('.glp-bg-panel').hide();

        // ALWAYS hide any upload-description inside the preview by default
        $('.glp-bg-panel .description').hide();

        // clear preview background so leftover color/images do not bleed into other modes
        $('.glp-bg-image').css({ 'background-image': '', 'background-color': '', 'min-height': '' });

        // handle modes
        if ( val === 'image' ) {
            $('.glp-bg-image').show();
            if ( $('#glp-bg-preview').attr('src') ) {
                $('.glp-bg-image img#glp-bg-preview').show();
            } else {
                $('.glp-bg-image img#glp-bg-preview').hide();
            }
            updateImageControlsForMode('image');

            // show the image-panel's upload description when image mode is active
            $('.glp-bg-image').find('.description').show();
            $('.glp-bg-image').find('.glp-upload-bg').show();
            $('.glp-bg-image').find('.glp-remove-bg').toggle( !!$('#glp-bg-id').val() );
            $('.glp-bg-image').find('p.description').show();

            $('.glp-bg-image').show();
            $('.glp-bg-panel.glp-bg-image').show();
        }
        else if ( val === 'color' ) {
            // ensure preview container is visible
            $('.glp-bg-image').show();
            // hide any image element inside the preview
            $('.glp-bg-image img#glp-bg-preview').hide();

            // compute color value and apply as background-color
            var color = $('#glp-bg-color').val() || $('#glp-bg-color').attr('value') || '#000000';
            $('.glp-bg-image').css({
                'background-color': color,
                'background-image': '',
                'min-height': '160px'   // ensure visible preview block height
            });
        
            // hide upload/remove buttons (not applicable)
            $('.glp-upload-bg, .glp-remove-bg').hide();
        
            // show the color panel + its description
            $('.glp-bg-color').show();
            $('.glp-bg-color').find('.description').show();
        
            // ensure upload-specific description is hidden
            $('.glp-bg-image').find('p.description').hide();
        }

        else if ( val === 'gradient' ) {
            // ensure preview container is visible
            $('.glp-bg-image').show();
            // hide image element
            $('.glp-bg-image img#glp-bg-preview').hide();
        
            // get gradient value and apply as background-image
            var grad = $('#glp-bg-gradient').val() || $('#glp-bg-gradient').attr('value') || '';
            if ( grad ) {
                $('.glp-bg-image').css({
                    'background-image': grad,
                    'background-color': '',
                    'min-height': '160px'   // ensure visible preview block height
                });
            } else {
                // no gradient entered: show empty preview block
                $('.glp-bg-image').css({
                    'background-image': '',
                    'background-color': '',
                    'min-height': '120px'
                });
            }
        
            $('.glp-upload-bg, .glp-remove-bg').hide();
            $('.glp-bg-gradient').show();
            $('.glp-bg-gradient').find('.description').show();
        
            // hide the upload-specific description (we only want the panel description)
            $('.glp-bg-image').find('p.description').hide();
        }
        else if ( val === 'video' ) {
            $('.glp-bg-image').hide(); // no image preview when video selected
            $('.glp-bg-video').show();
            $('.glp-bg-video').find('.description').show();
        }
        else if ( val === 'theme' ) {
            var themeImg = $('#glp-theme-default-bg').val() || '';
            $('.glp-bg-image img#glp-bg-preview').hide();
            $('.glp-bg-theme').find('.description').show();

            if ( themeImg ) {
                $('.glp-bg-image').show();
                $('.glp-bg-image').css({ 'background-image': 'url("' + themeImg + '")', 'background-color': '' });
            } else {
                $('.glp-bg-image').show();
                $('.glp-bg-image').css({ 'background-image': '', 'background-color': '' });
            }

            // Theme preview only: hide upload controls & hide the upload description
            $('.glp-upload-bg, .glp-remove-bg').hide();
            $('.glp-bg-theme').show();

            // ensure we explicitly hide the "Upload your custom background image." description
            $('.glp-bg-image').find('.description').hide();
        }
        else {
            // fallback -> image
            $('.glp-bg-image').show();
            updateImageControlsForMode('image');
        }
    }

    // Call once on load (in case color panel is already visible)
    ensureGlpColorInitialized();

    // --- THEME change handler (copies theme default into hidden field & shows preview) ---
    // Note: Moved below showBgPanelByType so we can call it directly.
    $('input[name="theme"]').on('change', function(){
        var $sel = $(this);
        var defaultUrl = $sel.data('default') || '';
        $('#glp-theme-default-bg').val(defaultUrl);
        
        // Read theme defaults from data attributes
        var themeFontColor = $sel.data('font-color') || '';
        var themeHeadingFont = $sel.data('heading-font') || '';
        var themeHeadingSize = $sel.data('heading-size') || '';
        var themeContentFont = $sel.data('content-font') || '';
        var themeContentSize = $sel.data('content-size') || '';
        
        // Update Customize inputs only if defaults are present
        if ( themeFontColor ) {
            // wpColorPicker input
            var $colorInput = $('input[name="font_color"].glp-color, #glp-bg-color');
            if ( $colorInput.length ) {
                // If wpColorPicker initialized, use val + trigger change so UI updates
                $colorInput.val(themeFontColor).trigger('change');
            } else {
                $('input[name="font_color"]').val(themeFontColor);
            }
        }
    
        if ( themeHeadingFont ) {
            $('select[name="heading_font"]').val(themeHeadingFont).trigger('change');
        }
        if ( themeHeadingSize ) {
            $('input[name="heading_size"]').val(themeHeadingSize).trigger('change');
        }
        if ( themeContentFont ) {
            $('select[name="content_font"]').val(themeContentFont).trigger('change');
        }
        if ( themeContentSize ) {
            $('input[name="content_size"]').val(themeContentSize).trigger('change');
        }
    
        // show/hide countdown row if needed (keep existing behaviour)
        var chosen = $sel.val();
        if ( chosen === 'countdown' ) {
            $('#glp-countdown-panel-row').show();
        } else {
            $('#glp-countdown-panel-row').hide();
        }
    
        // ensure background preview if theme background selected
        var bgType = $('input[name="background_type"]:checked').val();
        if ( bgType === 'theme' ) {
            showBgPanelByType('theme');
        }
    });

    // Trigger change on load for currently selected theme so #glp-theme-default-bg is correct
    // var $initialTheme = $('input[name="theme"]:checked');
    // if ( $initialTheme.length ) $initialTheme.trigger('change');
    // --- end theme snippet ---

    // Show/hide redirect URL
    $('input[name="mode"]').on('change', function(){
        if ($(this).val() === 'redirect') $('#glp-redirect-url').show();
        else $('#glp-redirect-url').hide();
    });

    // LOGO Upload
    var logoFrame;
    $('.glp-upload-logo').on('click', function(e){
        e.preventDefault();
        if (logoFrame) logoFrame.open();
        else {
            logoFrame = wp.media({
                title: 'Select Logo',
                multiple: false,
                library: { type: 'image' },
                button: { text: 'Use Logo' }
            });
            logoFrame.on('select', function(){
                var att = logoFrame.state().get('selection').first().toJSON();
                $('#glp-logo-id').val(att.id);
                $('#glp-logo-preview').attr('src', att.url).show();
                $('.glp-remove-logo').show();
            });
            logoFrame.open();
        }
    });
    $('.glp-remove-logo').on('click', function(e){ e.preventDefault(); $('#glp-logo-id').val(''); $('#glp-logo-preview').hide(); $(this).hide(); });

    // FAVICON Upload
    var favFrame;
    $('.glp-upload-favicon').on('click', function(e){
        e.preventDefault();
        if (favFrame) favFrame.open();
        else {
            favFrame = wp.media({ title:'Select Favicon', multiple:false, library:{type:'image'}, button:{text:'Use Favicon'} });
            favFrame.on('select', function(){
                var att = favFrame.state().get('selection').first().toJSON();
                $('#glp-favicon-id').val(att.id);
                $('#glp-favicon-preview').attr('src', att.url).show();
                $('.glp-remove-favicon').show();
            });
            favFrame.open();
        }
    });
    $('.glp-remove-favicon').on('click', function(e){ e.preventDefault(); $('#glp-favicon-id').val(''); $('#glp-favicon-preview').hide(); $(this).hide(); });

    // LOGO type toggle (text vs graphic)
    $('input[name="logo_type"]').on('change', function(){
        if ($(this).val() === 'text') {
            $('#glp-logo-text').show();
            $('#glp-logo-graphic').hide();
        } else {
            $('#glp-logo-text').hide();
            $('#glp-logo-graphic').show();
        }
    });

    // BACKGROUND: Background-type panels and uploader
    // Toggle background panels by selected type (delegated to showBgPanelByType)
    $('input[name="background_type"]').off('change.glp').on('change.glp', function(){
        var val = $(this).val();
        showBgPanelByType(val);
    });

    // When color or gradient inputs change, update preview immediately
    $('#glp-bg-color').on('input change', function(){
        if ( $('input[name="background_type"]:checked').val() === 'color' ) {
            showBgPanelByType('color');
        }
    });
    $('#glp-bg-gradient').on('input change', function(){
        if ( $('input[name="background_type"]:checked').val() === 'gradient' ) {
            showBgPanelByType('gradient');
        }
    });

    // Trigger initial background-type display based on checked value (on load)
    var initialBg = $('input[name="background_type"]:checked').val();
    if ( typeof initialBg !== 'undefined' && initialBg ) {
        showBgPanelByType(initialBg);
    } else {
        // prefer theme if available, else image
        var themeImg = $('#glp-theme-default-bg').val() || '';
        if ( themeImg ) {
            $('input[name="background_type"][value="theme"]').prop('checked', true);
            showBgPanelByType('theme');
        } else {
            $('input[name="background_type"][value="image"]').prop('checked', true);
            showBgPanelByType('image');
        }
    }

    // Media uploader for background (single shared frame)
    var bgFrame;
    $('.glp-upload-bg').on('click', function(e){
        e.preventDefault();
        if ( bgFrame ) {
            bgFrame.open();
            return;
        }
        bgFrame = wp.media({
            title: 'Select Background Image',
            library: { type: 'image' },
            button: { text: 'Use this image' },
            multiple: false
        });
        bgFrame.on('select', function(){
            var att = bgFrame.state().get('selection').first().toJSON();
            $('#glp-bg-id').val(att.id);
            $('#glp-bg-preview').attr('src', att.url).show();
            // show remove button now that a custom image exists
            $('.glp-remove-bg').show();

            // also set the background_type to image when user uploads/selects
            $('input[name="background_type"][value="image"]').prop('checked', true).trigger('change');
        });
        bgFrame.open();
    });

    // Remove background
    $('.glp-remove-bg').on('click', function(e){
        e.preventDefault();
        $('#glp-bg-id').val('');
        $('#glp-bg-preview').attr('src','').hide();
        $(this).hide();
    });

    // ---- Video uploader (use WP media; sets background_video_url & switches type to 'video') ----
    var videoFrame;
    $('.glp-upload-video').on('click', function(e){
        e.preventDefault();
        if ( videoFrame ) {
            videoFrame.open();
            return;
        }
        videoFrame = wp.media({
            title: 'Select Background Video',
            library: { type: 'video' },
            button: { text: 'Use this video' },
            multiple: false
        });
        videoFrame.on('select', function(){
            var att = videoFrame.state().get('selection').first().toJSON();
            var url = att.url || att.source_url || '';
            if ( url ) {
                $('#glp-bg-video-url').val(url);
                // set type to video and show video panel
                $('input[name="background_type"][value="video"]').prop('checked', true).trigger('change');
                $('.glp-remove-video').show();
            }
        });
        videoFrame.open();
    });

    // Remove video (clear field + hide remove button)
    $('.glp-remove-video').on('click', function(e){
        e.preventDefault();
        $('#glp-bg-video-url').val('');
        $(this).hide();
    });

    // Color picker init handled by ensureGlpColorInitialized() above

    // Simple safety: when leaving admin form, copy active tab to hidden field (if you use it server-side)
    var form = $('#glp-admin-form');
    if ( form.length ) {
        form.on('submit', function(){
            var activeAnchor = $('.glp-tabs a.nav-tab-active');
            if ( activeAnchor.length ) {
                var id = activeAnchor.attr('href').replace('#','');
                $('#glp_active_tab').val(id);
            }
        });
    }
});
