(function () {
    'use strict';

    const REACTIONS = {
        like: { emoji: '👍', label: 'Like' },
        love: { emoji: '❤️', label: 'Love' },
        haha: { emoji: '😂', label: 'Haha' },
        wow: { emoji: '😮', label: 'Wow' },
        sad: { emoji: '😢', label: 'Sad' },
        angry: { emoji: '😡', label: 'Angry' }
    };

    function showToast(message) {
        let toast = document.getElementById('agrieco-toast');
        if (!toast) {
            toast = document.createElement('div');
            toast.id = 'agrieco-toast';
            toast.className = 'agri-toast';
            document.body.appendChild(toast);
        }
        toast.textContent = message;
        toast.classList.add('visible');
        clearTimeout(toast._timer);
        toast._timer = setTimeout(function () {
            toast.classList.remove('visible');
        }, 3200);
    }

    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = String(str);
        return div.innerHTML;
    }

    // Composer: Emoji, GIF, Media Preview
    const composerTextarea = document.getElementById('composer-textarea');
    const emojiTray = document.getElementById('composer-emoji-tray');
    const gifTray = document.getElementById('composer-gif-tray');
    const toggleEmojiBtn = document.getElementById('toggle-emoji-picker');
    const toggleGifBtn = document.getElementById('toggle-gif-picker');
    const mediaInput = document.getElementById('composer-media-input');
    const selectedGifInput = document.getElementById('composer-selected-gif');
    const previewBox = document.getElementById('composer-preview');
    const previewImg = document.getElementById('composer-preview-img');
    const clearMediaBtn = document.getElementById('composer-clear-media');

    if (toggleEmojiBtn && emojiTray) {
        toggleEmojiBtn.addEventListener('click', function () {
            emojiTray.classList.toggle('hidden');
            if (gifTray) gifTray.classList.add('hidden');
        });
    }
    if (toggleGifBtn && gifTray) {
        toggleGifBtn.addEventListener('click', function () {
            gifTray.classList.toggle('hidden');
            if (emojiTray) emojiTray.classList.add('hidden');
        });
    }
    document.querySelectorAll('.js-insert-emoji').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (!composerTextarea) return;
            const emoji = btn.getAttribute('data-emoji') || '';
            const start = composerTextarea.selectionStart || 0;
            const end = composerTextarea.selectionEnd || 0;
            const val = composerTextarea.value;
            composerTextarea.value = val.slice(0, start) + emoji + val.slice(end);
            composerTextarea.focus();
            composerTextarea.selectionStart = composerTextarea.selectionEnd = start + emoji.length;
        });
    });
    document.querySelectorAll('.js-select-gif').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (!selectedGifInput || !previewBox || !previewImg) return;
            if (mediaInput) mediaInput.value = '';
            selectedGifInput.value = btn.getAttribute('data-gif') || '';
            previewImg.src = btn.getAttribute('data-gif-url') || '';
            previewBox.classList.remove('hidden');
            if (gifTray) gifTray.classList.add('hidden');
        });
    });
    if (mediaInput && previewBox && previewImg) {
        mediaInput.addEventListener('change', function () {
            const file = mediaInput.files && mediaInput.files[0];
            if (!file) return;
            if (selectedGifInput) selectedGifInput.value = '';
            previewImg.src = URL.createObjectURL(file);
            previewBox.classList.remove('hidden');
        });
    }
    if (clearMediaBtn && previewBox && previewImg) {
        clearMediaBtn.addEventListener('click', function () {
            if (mediaInput) mediaInput.value = '';
            if (selectedGifInput) selectedGifInput.value = '';
            previewImg.src = '';
            previewBox.classList.add('hidden');
        });
    }

    // Reactions: AJAX toggle
    document.querySelectorAll('.js-react-form').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            const postId = form.getAttribute('data-post-id');
            const fd = new FormData(form);
            fetch(form.action, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                body: fd
            })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data.redirect) {
                    window.location.href = data.redirect;
                    return;
                }
                if (!data.success) return;
                const totalEl = document.querySelector('.js-reaction-total[data-post-id="' + postId + '"]');
                if (totalEl) totalEl.textContent = String(data.total_reactions);
                const emojiEl = document.querySelector('.js-user-reaction-emoji[data-post-id="' + postId + '"]');
                const labelEl = document.querySelector('.js-user-reaction-label[data-post-id="' + postId + '"]');
                const trigger = document.querySelector('.js-reaction-trigger[data-post-id="' + postId + '"]');
                const rType = data.user_reaction;
                if (rType && REACTIONS[rType]) {
                    if (emojiEl) emojiEl.textContent = REACTIONS[rType].emoji;
                    if (labelEl) labelEl.textContent = REACTIONS[rType].label;
                    if (trigger) trigger.classList.add('is-reacted');
                } else {
                    if (emojiEl) {
                        emojiEl.innerHTML = '<svg class="ae-lucide-icon" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 10v12"/><path d="M15 5.88 14 10h5.83a2 2 0 0 1 1.92 2.56l-2.33 8A2 2 0 0 1 17.5 22H4a2 2 0 0 1-2-2v-8a2 2 0 0 1 2-2h2.76a2 2 0 0 0 1.79-1.11L12 2a3.13 3.13 0 0 1 3 3.88Z"/></svg>';
                    }
                    if (labelEl) labelEl.textContent = 'React';
                    if (trigger) trigger.classList.remove('is-reacted');
                }
            })
            .catch(function () { form.submit(); });
        });
    });

    // Reactors drawer
    document.querySelectorAll('.js-open-reactors').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const drawer = document.getElementById('reactors-' + btn.getAttribute('data-post-id'));
            if (drawer) drawer.classList.toggle('hidden');
        });
    });
    document.querySelectorAll('.js-close-reactors').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const drawer = document.getElementById('reactors-' + btn.getAttribute('data-post-id'));
            if (drawer) drawer.classList.add('hidden');
        });
    });

    // Comments: focus, edit toggle, masked comments toggle, AJAX add
    document.querySelectorAll('.js-focus-comment').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const input = document.getElementById('comment-input-' + btn.getAttribute('data-post-id'));
            if (input) input.focus();
        });
    });

    // Comment "..." options dropdown menu
    function closeAllCommentMenus(exceptMenu) {
        document.querySelectorAll('.comment-more-menu').forEach(function (menu) {
            if (menu !== exceptMenu) {
                menu.classList.add('hidden');
            }
        });
        document.querySelectorAll('.js-comment-menu-toggle').forEach(function (btn) {
            var targetId = btn.getAttribute('aria-controls');
            var menu = targetId ? document.getElementById(targetId) : null;
            if (menu !== exceptMenu) {
                btn.setAttribute('aria-expanded', 'false');
            }
        });
    }

    document.addEventListener('click', function (e) {
        var toggleBtn = e.target.closest('.js-comment-menu-toggle');
        if (toggleBtn) {
            e.preventDefault();
            e.stopPropagation();
            var menuId = toggleBtn.getAttribute('aria-controls');
            var menu = menuId ? document.getElementById(menuId) : null;
            if (!menu) return;
            var willOpen = menu.classList.contains('hidden');
            closeAllCommentMenus(menu);
            menu.classList.toggle('hidden', !willOpen);
            toggleBtn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
            return;
        }
        if (!e.target.closest('.comment-menu-wrap')) {
            closeAllCommentMenus(null);
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeAllCommentMenus(null);
        }
    });

    document.querySelectorAll('.js-edit-comment-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const cid = btn.getAttribute('data-comment-id');
            closeAllCommentMenus(null);
            const txt = document.getElementById('comment-text-' + cid);
            const frm = document.getElementById('comment-edit-form-' + cid);
            if (txt) txt.classList.add('hidden');
            if (frm) {
                frm.classList.remove('hidden');
                const inp = frm.querySelector('input[name="content"]');
                if (inp) inp.focus();
            }
        });
    });
    document.querySelectorAll('.js-cancel-edit-comment').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const cid = btn.getAttribute('data-comment-id');
            const txt = document.getElementById('comment-text-' + cid);
            const frm = document.getElementById('comment-edit-form-' + cid);
            if (frm) frm.classList.add('hidden');
            if (txt) txt.classList.remove('hidden');
        });
    });

    document.querySelectorAll('.js-toggle-masked').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const pid = btn.getAttribute('data-post-id');
            const list = document.getElementById('masked-comments-' + pid);
            if (list) list.classList.toggle('hidden');
        });
    });

    document.querySelectorAll('.js-comment-form').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            const postId = form.getAttribute('data-post-id');
            const input = document.getElementById('comment-input-' + postId);
            const val = input ? input.value.trim() : '';
            if (val === '') {
                showToast('Comment cannot be empty.');
                if (input) input.focus();
                return;
            }
            if (val.length > 2000) {
                showToast('Comment must be at most 2000 characters.');
                if (input) input.focus();
                return;
            }
            const fd = new FormData(form);
            fetch(form.action, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                body: fd
            })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data.redirect) {
                    window.location.href = data.redirect;
                    return;
                }
                if (!data.success) {
                    showToast(data.error || 'Could not post comment.');
                    return;
                }
                if (input) input.value = '';
                if (data.moderation_status === 'pending') {
                    showToast('Comment sent for moderator review.');
                    return;
                }
                if (data.is_masked) {
                    showToast('Your comment contained prohibited words and was placed in masked comments.');
                    setTimeout(function () { window.location.reload(); }, 900);
                    return;
                }
                const list = document.getElementById('comments-list-' + postId);
                if (list) {
                    const item = document.createElement('div');
                    item.className = 'comment-item';
                    const name = escapeHtml(data.author_name || 'User');
                    const initial = escapeHtml((data.author_name || 'U').charAt(0).toUpperCase());
                    item.innerHTML =
                        '<span class="avatar avatar-sm avatar-fallback">' + initial + '</span>' +
                        '<div class="comment-bubble">' +
                        '<div class="comment-meta"><strong>' + name + '</strong><span class="comment-time">Just now</span></div>' +
                        '<p class="comment-text">' + escapeHtml(data.display_content || '') + '</p>' +
                        '</div>';
                    list.appendChild(item);
                }
                const countEl = document.querySelector('.js-comment-count[data-post-id="' + postId + '"]');
                if (countEl) {
                    const num = parseInt(countEl.textContent, 10) || 0;
                    const next = num + 1;
                    countEl.textContent = next + (next === 1 ? ' comment' : ' comments');
                }
            })
            .catch(function () { form.submit(); });
        });
    });

    // Share Confirmation Modal
    const shareModal = document.getElementById('share-confirm-modal');
    const shareForm = document.getElementById('share-confirm-form');
    const sharePostIdInput = document.getElementById('share-modal-post-id');

    document.querySelectorAll('.js-open-share-modal').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (!shareModal || !sharePostIdInput) return;
            sharePostIdInput.value = btn.getAttribute('data-post-id') || '';
            shareModal.classList.remove('hidden');
        });
    });
    document.querySelectorAll('.js-close-share-modal').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (shareModal) shareModal.classList.add('hidden');
        });
    });

    if (shareForm) {
        shareForm.addEventListener('submit', function (e) {
            e.preventDefault();
            const postId = sharePostIdInput ? sharePostIdInput.value : '';
            const fd = new FormData(shareForm);
            fetch(shareForm.action, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                body: fd
            })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (shareModal) shareModal.classList.add('hidden');
                if (data.redirect) {
                    window.location.href = data.redirect;
                    return;
                }
                if (!data.success) {
                    showToast(data.error || 'Could not share post.');
                    return;
                }
                const countEl = document.querySelector('.js-share-count[data-post-id="' + postId + '"]');
                if (countEl) {
                    const n = data.share_count;
                    countEl.textContent = n + (n === 1 ? ' share' : ' shares');
                }
                if (data.visibility === 'private') {
                    showToast('Saved as a private share on your profile.');
                } else {
                    const fullUrl = window.location.origin + (data.share_url || '');
                    if (navigator.clipboard && navigator.clipboard.writeText) {
                        navigator.clipboard.writeText(fullUrl).catch(function () {});
                    }
                    showToast('Post shared publicly & link copied!');
                }
            })
            .catch(function () { shareForm.submit(); });
        });
    }

    // Report a Problem Modal
    const reportModal = document.getElementById('report-problem-modal');
    document.querySelectorAll('.js-open-report-modal').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (reportModal) reportModal.classList.remove('hidden');
        });
    });
    document.querySelectorAll('.js-close-report-modal').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (reportModal) reportModal.classList.add('hidden');
        });
    });

    // Facebook-style Post Lightbox Modal
    const lightboxModal = document.getElementById('post-lightbox-modal');
    const lightboxContent = document.getElementById('post-lightbox-content');
    const lightboxTitle = document.getElementById('post-lightbox-title');
    const lightboxOpenLink = document.getElementById('post-lightbox-open-page');

    function closePostLightbox() {
        if (!lightboxModal) return;
        lightboxModal.classList.add('hidden');
        document.body.classList.remove('modal-open');
        if (lightboxContent) lightboxContent.innerHTML = '';
    }

    function openPostLightbox(card, postUrl) {
        if (!lightboxModal || !lightboxContent || !card) return;
        const header = card.querySelector('.post-header');
        const body = card.querySelector('.post-body');
        const media = card.querySelector('.post-media');
        const stats = card.querySelector('.post-stats');
        const comments = card.querySelector('.comments-list');

        const authorNameEl = card.querySelector('.post-author-name strong');
        if (lightboxTitle) {
            lightboxTitle.textContent = authorNameEl
                ? (authorNameEl.textContent.trim() + "'s Post")
                : 'Post';
        }
        if (lightboxOpenLink && postUrl) {
            lightboxOpenLink.setAttribute('href', postUrl);
        }

        lightboxContent.innerHTML = '';
        if (header) {
            const headerClone = header.cloneNode(true);
            // Remove delete button inside lightbox clone so deletion stays bound cleanly to the feed card
            headerClone.querySelectorAll('form').forEach(function (f) { f.remove(); });
            lightboxContent.appendChild(headerClone);
        }
        if (body) {
            const bodyClone = body.cloneNode(true);
            bodyClone.classList.remove('js-open-post-modal');
            bodyClone.removeAttribute('role');
            bodyClone.removeAttribute('tabindex');
            lightboxContent.appendChild(bodyClone);
        }
        if (media) {
            const mediaClone = media.cloneNode(true);
            mediaClone.classList.remove('js-open-post-modal');
            mediaClone.classList.add('post-lightbox-media');
            mediaClone.removeAttribute('role');
            mediaClone.removeAttribute('tabindex');
            lightboxContent.appendChild(mediaClone);
        }
        if (stats) {
            const statsClone = stats.cloneNode(true);
            statsClone.querySelectorAll('button').forEach(function (b) { b.disabled = true; });
            lightboxContent.appendChild(statsClone);
        }
        if (comments && comments.children.length > 0) {
            const cWrap = document.createElement('div');
            cWrap.className = 'post-lightbox-comments';
            const cClone = comments.cloneNode(true);
            cClone.querySelectorAll('.comment-menu-wrap, .comment-edit-form').forEach(function (el) { el.remove(); });
            cWrap.appendChild(cClone);
            lightboxContent.appendChild(cWrap);
        }

        lightboxModal.classList.remove('hidden');
        document.body.classList.add('modal-open');
    }

    document.querySelectorAll('.js-open-post-modal').forEach(function (el) {
        el.addEventListener('click', function (e) {
            if (e.target.closest('a, button, form, input, textarea, select')) {
                return;
            }
            const card = el.closest('.post-card');
            const postUrl = el.getAttribute('data-post-url') || '';
            if (card) {
                openPostLightbox(card, postUrl);
            }
        });
        el.addEventListener('keydown', function (e) {
            if ((e.key === 'Enter' || e.key === ' ') && e.target === el) {
                e.preventDefault();
                const card = el.closest('.post-card');
                const postUrl = el.getAttribute('data-post-url') || '';
                if (card) {
                    openPostLightbox(card, postUrl);
                }
            }
        });
    });

    if (lightboxModal) {
        document.querySelectorAll('.js-close-post-lightbox').forEach(function (btn) {
            btn.addEventListener('click', closePostLightbox);
        });
        lightboxModal.addEventListener('click', function (e) {
            if (e.target === lightboxModal) {
                closePostLightbox();
            }
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && !lightboxModal.classList.contains('hidden')) {
                closePostLightbox();
            }
        });
    }

    // Dedicated Chat Page polling
    const chatMessages = document.getElementById('chat-messages');
    const chatForm = document.getElementById('chat-send-form');
    const chatInput = document.getElementById('chat-message-input');
    if (chatMessages) {
        chatMessages.scrollTop = chatMessages.scrollHeight;
        const convId = chatMessages.getAttribute('data-conversation-id');
        const currentUserId = parseInt(chatMessages.getAttribute('data-current-user-id') || '0', 10);

        function renderPageMessages(messages) {
            if (!Array.isArray(messages)) return;
            const atBottom = chatMessages.scrollHeight - chatMessages.scrollTop - chatMessages.clientHeight < 60;
            chatMessages.innerHTML = messages.map(function (m) {
                const isMine = parseInt(m.sender_id, 10) === currentUserId;
                const isDel = parseInt(m.is_deleted || '0', 10) === 1;
                const sName = escapeHtml(m.full_name || m.username || 'User');
                const initial = escapeHtml((m.full_name || m.username || 'U').charAt(0).toUpperCase());
                const avatarHtml = isMine ? '' : '<span class="avatar avatar-sm avatar-fallback">' + initial + '</span>';
                const body = isDel ? '<em>' + escapeHtml(m.content) + '</em>' : escapeHtml(m.content).replace(/\n/g, '<br>');
                return '<div class="chat-bubble-row' + (isMine ? ' mine' : '') + '">' +
                    avatarHtml +
                    '<div class="chat-bubble' + (isDel ? ' chat-bubble-deleted' : '') + '">' +
                    '<div class="chat-bubble-sender">' + sName + ' · ' + escapeHtml(m.created_at) + '</div>' +
                    '<p class="mb-0">' + body + '</p>' +
                    '</div></div>';
            }).join('');
            if (atBottom) chatMessages.scrollTop = chatMessages.scrollHeight;
        }

        if (chatForm && chatInput) {
            chatForm.addEventListener('submit', function (e) {
                e.preventDefault();
                const val = chatInput.value.trim();
                if (val === '') {
                    showToast('Please enter a message before sending.');
                    chatInput.focus();
                    return;
                }
                if (val.length > 2000) {
                    showToast('Message must be at most 2000 characters.');
                    chatInput.focus();
                    return;
                }
                const fd = new FormData(chatForm);
                fetch(chatForm.action, {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                    body: fd
                })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    if (!data.success) {
                        showToast(data.error || 'Could not send message.');
                        return;
                    }
                    chatInput.value = '';
                    fetch('index.php?action=chat_poll&conversation_id=' + encodeURIComponent(convId))
                        .then(function (r) { return r.json(); })
                        .then(function (p) { if (p.success) renderPageMessages(p.messages); });
                })
                .catch(function () { chatForm.submit(); });
            });
        }
        setInterval(function () {
            fetch('index.php?action=chat_poll&conversation_id=' + encodeURIComponent(convId))
                .then(function (r) { return r.json(); })
                .then(function (p) { if (p.success) renderPageMessages(p.messages); })
                .catch(function () {});
        }, 4000);
    }

    // Floating Facebook Messenger Widget
    const dock = document.getElementById('messenger-dock');
    if (dock) {
        const csrf = dock.getAttribute('data-csrf') || '';
        const me = parseInt(dock.getAttribute('data-user-id') || '0', 10);
        const launcher = document.getElementById('messenger-launcher');
        const win = document.getElementById('messenger-window');
        const body = document.getElementById('messenger-body');
        const titleEl = document.getElementById('messenger-title');
        const unreadBadge = document.getElementById('messenger-unread-badge');
        const minBtn = document.getElementById('messenger-minimize-btn');
        const closeBtn = document.getElementById('messenger-close-btn');
        const backBtn = document.getElementById('messenger-back-btn');
        const convPane = document.getElementById('messenger-conv-pane');
        const threadPane = document.getElementById('messenger-thread-pane');
        const convListEl = document.getElementById('messenger-conv-list');
        const newUserSelect = document.getElementById('messenger-new-user');
        const startBtn = document.getElementById('messenger-start-btn');
        const msgListEl = document.getElementById('messenger-messages');
        const sendForm = document.getElementById('messenger-send-form');
        const msgInput = document.getElementById('messenger-input');

        let activeConvId = null;

        function loadWidgetData() {
            fetch('index.php?action=chat_widget_data', {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (!data.success) return;
                if (unreadBadge) {
                    if (data.unread_total > 0) {
                        unreadBadge.textContent = String(data.unread_total);
                        unreadBadge.classList.remove('hidden');
                    } else {
                        unreadBadge.classList.add('hidden');
                    }
                }
                if (newUserSelect && newUserSelect.options.length <= 1 && Array.isArray(data.recipients)) {
                    data.recipients.forEach(function (u) {
                        const opt = document.createElement('option');
                        opt.value = u.id;
                        opt.textContent = (u.full_name || u.username) + ' (' + u.role + ')';
                        newUserSelect.appendChild(opt);
                    });
                }
                if (convListEl && Array.isArray(data.conversations)) {
                    if (data.conversations.length === 0) {
                        convListEl.innerHTML = '<p class="text-muted p-2 mb-0" style="font-size:0.85rem;">No conversations yet.</p>';
                    } else {
                        convListEl.innerHTML = data.conversations.map(function (c) {
                            const name = escapeHtml(c.other_full_name || c.other_username);
                            const init = escapeHtml((c.other_full_name || c.other_username || 'U').charAt(0).toUpperCase());
                            const preview = escapeHtml(c.last_message || 'No messages yet');
                            const unread = parseInt(c.unread_count || '0', 10);
                            return '<button type="button" class="messenger-conv-row" data-conv-id="' + c.id + '" data-conv-name="' + name + '">' +
                                '<span class="avatar avatar-sm avatar-fallback">' + init + '</span>' +
                                '<div class="messenger-conv-info">' +
                                '<div class="flex flex-between"><strong>' + name + '</strong>' + (unread > 0 ? '<span class="chat-unread-badge">' + unread + '</span>' : '') + '</div>' +
                                '<div class="messenger-conv-preview">' + preview + '</div>' +
                                '</div></button>';
                        }).join('');
                        convListEl.querySelectorAll('.messenger-conv-row').forEach(function (btn) {
                            btn.addEventListener('click', function () {
                                openThread(parseInt(btn.getAttribute('data-conv-id'), 10), btn.getAttribute('data-conv-name') || 'Chat');
                            });
                        });
                    }
                }
            })
            .catch(function () {});
        }

        function openThread(convId, title) {
            activeConvId = convId;
            if (titleEl) titleEl.textContent = title;
            if (convPane) convPane.classList.add('hidden');
            if (threadPane) threadPane.classList.remove('hidden');
            if (backBtn) backBtn.classList.remove('hidden');
            pollThread();
        }

        function pollThread() {
            if (!activeConvId || !msgListEl) return;
            fetch('index.php?action=chat_poll&conversation_id=' + encodeURIComponent(activeConvId), {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (!data.success || !Array.isArray(data.messages)) return;
                msgListEl.innerHTML = data.messages.map(function (m) {
                    const isMine = parseInt(m.sender_id, 10) === me;
                    const isDel = parseInt(m.is_deleted || '0', 10) === 1;
                    const bodyHtml = isDel ? '<em>' + escapeHtml(m.content) + '</em>' : escapeHtml(m.content).replace(/\n/g, '<br>');
                    const delBtn = (isMine && !isDel) ? '<button type="button" class="chat-msg-delete-btn js-widget-del-msg" data-msg-id="' + m.id + '">Delete</button>' : '';
                    return '<div class="chat-bubble-row' + (isMine ? ' mine' : '') + '">' +
                        '<div class="chat-bubble' + (isDel ? ' chat-bubble-deleted' : '') + '">' +
                        '<div class="chat-bubble-sender">' + escapeHtml(m.created_at) + '</div>' +
                        '<p class="mb-0">' + bodyHtml + '</p>' + delBtn +
                        '</div></div>';
                }).join('');
                msgListEl.scrollTop = msgListEl.scrollHeight;
                msgListEl.querySelectorAll('.js-widget-del-msg').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        const fd = new FormData();
                        fd.append('csrf_token', csrf);
                        fd.append('message_id', btn.getAttribute('data-msg-id'));
                        fetch('index.php?action=chat_delete_message', {
                            method: 'POST',
                            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                            body: fd
                        }).then(function () { pollThread(); });
                    });
                });
            })
            .catch(function () {});
        }

        if (launcher && win) {
            launcher.addEventListener('click', function () {
                win.classList.toggle('hidden');
                if (body) body.classList.remove('hidden');
                if (!win.classList.contains('hidden')) {
                    loadWidgetData();
                }
            });
        }
        if (closeBtn && win) {
            closeBtn.addEventListener('click', function () { win.classList.add('hidden'); });
        }
        if (minBtn && body) {
            minBtn.addEventListener('click', function () { body.classList.toggle('hidden'); });
        }
        if (backBtn) {
            backBtn.addEventListener('click', function () {
                activeConvId = null;
                if (titleEl) titleEl.textContent = 'Messages';
                if (threadPane) threadPane.classList.add('hidden');
                if (convPane) convPane.classList.remove('hidden');
                backBtn.classList.add('hidden');
                loadWidgetData();
            });
        }
        if (startBtn && newUserSelect) {
            startBtn.addEventListener('click', function () {
                const uid = newUserSelect.value;
                if (!uid) return;
                const label = newUserSelect.options[newUserSelect.selectedIndex].textContent;
                const fd = new FormData();
                fd.append('csrf_token', csrf);
                fd.append('user_id', uid);
                fetch('index.php?action=chat_start', {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                    body: fd
                })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    if (data.success && data.conversation_id) {
                        openThread(data.conversation_id, label);
                    }
                });
            });
        }
        if (sendForm && msgInput) {
            sendForm.addEventListener('submit', function (e) {
                e.preventDefault();
                if (!activeConvId) return;
                const val = msgInput.value.trim();
                const errEl = document.getElementById('messenger-input-error');
                if (val === '') {
                    if (errEl) errEl.textContent = 'Please type a message.';
                    msgInput.focus();
                    return;
                }
                if (val.length > 2000) {
                    if (errEl) errEl.textContent = 'Message must be at most 2000 characters.';
                    msgInput.focus();
                    return;
                }
                if (errEl) errEl.textContent = '';
                const fd = new FormData();
                fd.append('csrf_token', csrf);
                fd.append('conversation_id', String(activeConvId));
                fd.append('content', val);
                fetch('index.php?action=chat_send', {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                    body: fd
                })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    if (data.success) {
                        msgInput.value = '';
                        pollThread();
                    } else if (errEl) {
                        errEl.textContent = data.error || 'Could not send message.';
                    }
                });
            });
        }

        loadWidgetData();
        setInterval(function () {
            if (win && !win.classList.contains('hidden')) {
                if (activeConvId) {
                    pollThread();
                } else {
                    loadWidgetData();
                }
            }
        }, 4000);
    }
})();
