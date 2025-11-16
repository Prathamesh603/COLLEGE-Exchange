/**
 * CollegeOLX - Main JavaScript
 */

$(document).ready(function() {
    // Search Autocomplete
    $('#searchInput').on('input', function() {
        const query = $(this).val();
        if (query.length >= 2) {
            $.ajax({
                url: 'api/search_autocomplete.php',
                method: 'GET',
                data: { q: query },
                success: function(data) {
                    displayAutocomplete(data);
                }
            });
        } else {
            $('#autocompleteResults').hide();
        }
    });

    // Wishlist Toggle
    $('.wishlist-toggle').on('click', function(e) {
        e.preventDefault();
        const listingId = $(this).data('listing-id');
        const btn = $(this);
        
        $.ajax({
            url: 'api/wishlist_toggle.php',
            method: 'POST',
            data: {
                listing_id: listingId,
                csrf_token: getCSRFToken()
            },
            success: function(response) {
                if (response.success) {
                    btn.toggleClass('active');
                    if (response.added) {
                        showNotification('Added to wishlist', 'success');
                    } else {
                        showNotification('Removed from wishlist', 'info');
                    }
                }
            }
        });
    });

    // Mark as Sold
    $('.mark-sold-btn').on('click', function(e) {
        e.preventDefault();
        if (!confirm('Mark this listing as sold?')) return;
        
        const listingId = $(this).data('listing-id');
        $.ajax({
            url: 'api/mark_sold.php',
            method: 'POST',
            data: {
                listing_id: listingId,
                csrf_token: getCSRFToken()
            },
            success: function(response) {
                if (response.success) {
                    location.reload();
                }
            }
        });
    });

    // Chat Message Send
    $('#chatForm').on('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        formData.append('csrf_token', getCSRFToken());
        
        $.ajax({
            url: 'api/send_message.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    $('#messageText').val('');
                    loadMessages();
                }
            }
        });
    });

    // Auto-refresh chat messages
    if ($('#chatMessages').length) {
        setInterval(loadMessages, 3000); // Every 3 seconds
    }

    // Form Validation
    $('form').on('submit', function(e) {
        if (!validateForm(this)) {
            e.preventDefault();
        }
    });

    // Image Preview
    $('input[type="file"]').on('change', function() {
        const files = this.files;
        const preview = $(this).siblings('.image-preview');
        preview.empty();
        
        Array.from(files).forEach(file => {
            if (file.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.append(`<img src="${e.target.result}" class="img-thumbnail m-2" style="max-height: 100px;">`);
                };
                reader.readAsDataURL(file);
            }
        });
    });
});

// Helper Functions

function getCSRFToken() {
    return $('meta[name="csrf-token"]').attr('content') || '';
}

function displayAutocomplete(suggestions) {
    const container = $('#autocompleteResults');
    container.empty();
    
    if (suggestions.length > 0) {
        suggestions.forEach(item => {
            container.append(`
                <div class="autocomplete-suggestion" onclick="selectSuggestion('${item.title}')">
                    ${item.title}
                </div>
            `);
        });
        container.show();
    } else {
        container.hide();
    }
}

function selectSuggestion(title) {
    $('#searchInput').val(title);
    $('#autocompleteResults').hide();
    $('#searchForm').submit();
}

function loadMessages() {
    const userId = $('#chatMessages').data('user-id');
    $.ajax({
        url: 'api/get_messages.php',
        method: 'GET',
        data: { with: userId },
        success: function(response) {
            if (response.success) {
                displayMessages(response.messages);
            }
        }
    });
}

function displayMessages(messages) {
    const container = $('#chatMessages');
    container.empty();
    
    messages.forEach(msg => {
        const isSent = msg.from_user_id == getCurrentUserId();
        const className = isSent ? 'sent' : 'received';
        container.append(`
            <div class="chat-message ${className}">
                <p>${escapeHtml(msg.message_text)}</p>
                <small>${formatTime(msg.created_at)}</small>
            </div>
        `);
    });
    
    container.scrollTop(container[0].scrollHeight);
}

function validateForm(form) {
    let isValid = true;
    $(form).find('input[required], select[required], textarea[required]').each(function() {
        if (!$(this).val()) {
            isValid = false;
            $(this).addClass('is-invalid');
        } else {
            $(this).removeClass('is-invalid');
        }
    });
    return isValid;
}

function showNotification(message, type = 'info') {
    const alert = $(`
        <div class="alert alert-${type} alert-dismissible fade show" role="alert">
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    `);
    $('main').prepend(alert);
    setTimeout(() => alert.fadeOut(), 3000);
}

function escapeHtml(text) {
    const map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return text.replace(/[&<>"']/g, m => map[m]);
}

function formatTime(timestamp) {
    const date = new Date(timestamp);
    return date.toLocaleTimeString();
}

function getCurrentUserId() {
    return $('meta[name="user-id"]').attr('content') || '';
}


