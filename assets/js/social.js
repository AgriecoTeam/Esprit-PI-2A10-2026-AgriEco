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

    // Reactions: AJAX toggle (delegated so feed + post modal both work)
    document.addEventListener('submit', function (e) {
        const form = e.target;
        if (!(form instanceof HTMLFormElement) || !form.classList.contains('js-react-form')) return;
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
            document.querySelectorAll('.js-reaction-total[data-post-id="' + postId + '"]').forEach(function (el) {
                el.textContent = String(data.total_reactions);
            });
            const rType = data.user_reaction;
            document.querySelectorAll('.js-user-reaction-emoji[data-post-id="' + postId + '"]').forEach(function (el) {
                el.textContent = (rType && REACTIONS[rType]) ? REACTIONS[rType].emoji : '👍';
            });
            document.querySelectorAll('.js-user-reaction-label[data-post-id="' + postId + '"]').forEach(function (el) {
                el.textContent = (rType && REACTIONS[rType]) ? REACTIONS[rType].label : 'React';
            });
            document.querySelectorAll('.js-reaction-trigger[data-post-id="' + postId + '"]').forEach(function (el) {
                if (rType && REACTIONS[rType]) {
                    el.classList.add('is-reacted');
                } else {
                    el.classList.remove('is-reacted');
                }
            });
        })
        .catch(function () { form.submit(); });
    });

    // Reactors drawer & Comment actions (delegated)
    document.addEventListener('click', function (e) {
        const openReactors = e.target.closest('.js-open-reactors');
        if (openReactors) {
            const card = openReactors.closest('.post-card');
            const drawer = card ? card.querySelector('.reactors-drawer') : document.getElementById('reactors-' + openReactors.getAttribute('data-post-id'));
            if (drawer) drawer.classList.toggle('hidden');
            return;
        }
        const closeReactors = e.target.closest('.js-close-reactors');
        if (closeReactors) {
            const drawer = closeReactors.closest('.reactors-drawer') || document.getElementById('reactors-' + closeReactors.getAttribute('data-post-id'));
            if (drawer) drawer.classList.add('hidden');
            return;
        }
        const focusComment = e.target.closest('.js-focus-comment');
        if (focusComment) {
            const card = focusComment.closest('.post-card');
            const input = card ? card.querySelector('.js-comment-form input[name="content"]') : document.getElementById('comment-input-' + focusComment.getAttribute('data-post-id'));
            if (input) input.focus();
            return;
        }
        const editCommentBtn = e.target.closest('.js-edit-comment-btn');
        if (editCommentBtn) {
            const dropdown = editCommentBtn.closest('.msg-menu-dropdown');
            if (dropdown) dropdown.classList.add('hidden');
            const item = editCommentBtn.closest('.comment-item');
            const commentBody = item ? item.querySelector('.comment-bubble') : editCommentBtn.closest('.comment-bubble');
            if (commentBody) {
                const txt = commentBody.querySelector('.comment-text');
                const frm = commentBody.querySelector('.comment-edit-form');
                if (txt) txt.classList.add('hidden');
                if (frm) frm.classList.remove('hidden');
            }
            return;
        }
        const commentMenuToggle = e.target.closest('.js-comment-menu-toggle');
        if (commentMenuToggle) {
            e.stopPropagation();
            const wrap = commentMenuToggle.closest('.msg-menu-wrap');
            const dropdown = wrap ? wrap.querySelector('.msg-menu-dropdown') : null;
            const willOpen = dropdown ? dropdown.classList.contains('hidden') : false;
            document.querySelectorAll('.msg-menu-dropdown').forEach(function (d) {
                d.classList.add('hidden');
            });
            document.querySelectorAll('.js-msg-menu-toggle, .js-comment-menu-toggle').forEach(function (b) {
                b.setAttribute('aria-expanded', 'false');
            });
            if (dropdown && willOpen) {
                dropdown.classList.remove('hidden');
                commentMenuToggle.setAttribute('aria-expanded', 'true');
            }
            return;
        }
        const cancelEditBtn = e.target.closest('.js-cancel-edit-comment');
        if (cancelEditBtn) {
            const commentBody = cancelEditBtn.closest('.comment-bubble');
            if (commentBody) {
                const txt = commentBody.querySelector('.comment-text');
                const frm = commentBody.querySelector('.comment-edit-form');
                if (frm) frm.classList.add('hidden');
                if (txt) txt.classList.remove('hidden');
            }
            return;
        }
        const toggleMasked = e.target.closest('.js-toggle-masked');
        if (toggleMasked) {
            const section = toggleMasked.closest('.masked-comments-section');
            const list = section ? section.querySelector('.masked-comments-list') : document.getElementById('masked-comments-' + toggleMasked.getAttribute('data-post-id'));
            if (list) list.classList.toggle('hidden');
            return;
        }
    });

    // Comments: AJAX add (delegated)
    document.addEventListener('submit', function (e) {
        const form = e.target;
        if (!(form instanceof HTMLFormElement) || !form.classList.contains('js-comment-form')) return;
        e.preventDefault();
        const postId = form.getAttribute('data-post-id');
        const input = form.querySelector('input[name="content"]');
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
                showToast('Could not post comment.');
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
            const name = escapeHtml(data.author_name || 'User');
            const initial = escapeHtml((data.author_name || 'U').charAt(0).toUpperCase());
            const cid = parseInt(data.comment_id || '0', 10);
            const csrfInput = form.querySelector('input[name="csrf_token"]');
            const csrfVal = csrfInput ? csrfInput.value : '';
            const baseUrlPrefix = (form.action || 'index.php').split('?')[0];
            const menuColHtml = cid > 0
                ? '<div class="comment-menu-col"><div class="msg-menu-wrap">' +
                    '<button type="button" class="msg-menu-btn js-comment-menu-toggle" aria-label="Comment options" aria-expanded="false" title="Comment options">' +
                        '<svg width="16" height="16" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><circle cx="3" cy="8" r="1.5"/><circle cx="8" cy="8" r="1.5"/><circle cx="13" cy="8" r="1.5"/></svg>' +
                    '</button>' +
                    '<div class="msg-menu-dropdown hidden">' +
                        '<button type="button" class="msg-menu-item js-edit-comment-btn" data-comment-id="' + cid + '">Edit</button>' +
                        '<form method="post" action="' + escapeHtml(baseUrlPrefix) + '?action=comment_delete" class="inline-form">' +
                            '<input type="hidden" name="csrf_token" value="' + escapeHtml(csrfVal) + '">' +
                            '<input type="hidden" name="comment_id" value="' + cid + '">' +
                            '<button type="submit" class="msg-menu-item msg-menu-item-danger">Delete</button>' +
                        '</form>' +
                    '</div></div></div>'
                : '';
            const editFormHtml = cid > 0
                ? '<form method="post" action="' + escapeHtml(baseUrlPrefix) + '?action=comment_edit" class="comment-edit-form hidden" novalidate data-validate-form="comment">' +
                    '<input type="hidden" name="csrf_token" value="' + escapeHtml(csrfVal) + '">' +
                    '<input type="hidden" name="comment_id" value="' + cid + '">' +
                    '<input type="text" name="content" class="form-control form-control-sm" value="' + escapeHtml(data.display_content || '') + '">' +
                    '<button type="submit" class="btn btn-primary btn-sm">Save</button>' +
                    '<button type="button" class="btn btn-secondary btn-sm js-cancel-edit-comment" data-comment-id="' + cid + '">Cancel</button>' +
                  '</form>'
                : '';
            const itemHtml =
                '<span class="avatar avatar-sm avatar-fallback">' + initial + '</span>' +
                '<div class="comment-bubble">' +
                '<div class="comment-meta"><strong>' + name + '</strong><span class="comment-time">Just now</span></div>' +
                '<p class="comment-text">' + escapeHtml(data.display_content || '') + '</p>' +
                editFormHtml +
                '</div>' +
                menuColHtml;
            document.querySelectorAll('.post-card[data-post-id="' + postId + '"] .comments-list').forEach(function (list) {
                const item = document.createElement('div');
                item.className = 'comment-item';
                item.innerHTML = itemHtml;
                list.appendChild(item);
            });
            document.querySelectorAll('.js-comment-count[data-post-id="' + postId + '"]').forEach(function (countEl) {
                const num = parseInt(countEl.textContent, 10) || 0;
                const next = num + 1;
                countEl.textContent = next + (next === 1 ? ' comment' : ' comments');
            });
        })
        .catch(function () { form.submit(); });
    });

    // Share Confirmation Modal
    const shareModal = document.getElementById('share-confirm-modal');
    const shareForm = document.getElementById('share-confirm-form');
    const sharePostIdInput = document.getElementById('share-modal-post-id');

    document.addEventListener('click', function (e) {
        const openShare = e.target.closest('.js-open-share-modal');
        if (openShare) {
            if (!shareModal || !sharePostIdInput) return;
            sharePostIdInput.value = openShare.getAttribute('data-post-id') || '';
            shareModal.classList.remove('hidden');
            return;
        }
        if (e.target.closest('.js-close-share-modal')) {
            if (shareModal) shareModal.classList.add('hidden');
        }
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
                    showToast('Could not share post.');
                    return;
                }
                document.querySelectorAll('.js-share-count[data-post-id="' + postId + '"]').forEach(function (countEl) {
                    const n = data.share_count;
                    countEl.textContent = n + (n === 1 ? ' share' : ' shares');
                });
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

    // Post Detail Modal (click a post in feed or profile to open bigger with react/comments/shares down below)
    const postDetailModal = document.getElementById('post-detail-modal');
    const postDetailBody = document.getElementById('post-detail-modal-body');
    const postDetailTitle = document.getElementById('post-detail-modal-title');

    function closePostDetailModal() {
        if (postDetailModal) postDetailModal.classList.add('hidden');
        if (postDetailBody) postDetailBody.innerHTML = '';
    }

    if (postDetailModal && postDetailBody) {
        document.addEventListener('click', function (e) {
            if (e.target.closest('.js-close-post-modal') || e.target === postDetailModal) {
                closePostDetailModal();
                return;
            }
            const card = e.target.closest('.post-card');
            if (!card || card.closest('#post-detail-modal')) return;
            // Ignore clicks on links, buttons, inputs, forms, or interactive drawers
            if (e.target.closest('a, button, input, textarea, select, label, form, .reaction-picker, .post-actions, .post-comments, .reactors-drawer')) {
                return;
            }
            const clone = card.cloneNode(true);
            clone.removeAttribute('id');
            clone.querySelectorAll('[id]').forEach(function (el) {
                el.id = 'modal-' + el.id;
            });
            const authorStrong = card.querySelector('.post-author-name strong');
            if (postDetailTitle) {
                postDetailTitle.textContent = authorStrong ? authorStrong.textContent + "'s Post" : 'Post';
            }
            postDetailBody.innerHTML = '';
            postDetailBody.appendChild(clone);
            postDetailModal.classList.remove('hidden');
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && !postDetailModal.classList.contains('hidden')) {
                closePostDetailModal();
            }
        });
    }

    // Confirmation Modal (Delete Post / Remove Share)
    const confirmModal = document.getElementById('confirm-action-modal');
    const confirmTitle = document.getElementById('confirm-modal-title');
    const confirmMessage = document.getElementById('confirm-modal-message');
    const confirmSubmitBtn = document.getElementById('confirm-modal-submit');
    let pendingConfirmForm = null;

    if (confirmModal && confirmSubmitBtn) {
        document.addEventListener('submit', function (e) {
            const form = e.target;
            if (!(form instanceof HTMLFormElement)) return;
            const msg = form.getAttribute('data-confirm');
            if (!msg || form.dataset.confirmed === '1') return;
            e.preventDefault();
            pendingConfirmForm = form;
            if (confirmTitle) {
                confirmTitle.textContent = form.getAttribute('data-confirm-title') || 'Confirm Action';
            }
            if (confirmMessage) {
                confirmMessage.textContent = msg;
            }
            confirmModal.classList.remove('hidden');
        });

        confirmSubmitBtn.addEventListener('click', function () {
            if (!pendingConfirmForm) return;
            const formToSubmit = pendingConfirmForm;
            pendingConfirmForm = null;
            confirmModal.classList.add('hidden');
            formToSubmit.dataset.confirmed = '1';
            formToSubmit.submit();
        });

        document.addEventListener('click', function (e) {
            if (e.target.closest('.js-close-confirm-modal') || e.target === confirmModal) {
                pendingConfirmForm = null;
                confirmModal.classList.add('hidden');
            }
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

    const THREE_DOTS_SVG = '<svg width="16" height="16" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><circle cx="8" cy="3" r="1.5"/><circle cx="8" cy="8" r="1.5"/><circle cx="8" cy="13" r="1.5"/></svg>';

    function buildMessageBubbleHtml(m, isMine, includeAvatar) {
        const isDel = parseInt(m.is_deleted || '0', 10) === 1;
        const msgId = parseInt(m.id, 10);
        const sName = escapeHtml(m.full_name || m.username || 'User');
        const initial = escapeHtml((m.full_name || m.username || 'U').charAt(0).toUpperCase());
        let avatarHtml = '';
        if (includeAvatar && !isMine) {
            if (m.avatar) {
                avatarHtml = '<img class="avatar avatar-sm" src="' + escapeHtml(String(m.avatar).replace(/^\/+/, '')) + '" alt="' + sName + '">';
            } else {
                avatarHtml = '<span class="avatar avatar-sm avatar-fallback">' + initial + '</span>';
            }
        }
        const senderLabel = includeAvatar ? (sName + ' · ' + escapeHtml(m.created_at)) : escapeHtml(m.created_at);
        const menuHtml = (isMine && !isDel)
            ? '<div class="msg-menu-wrap">' +
                '<button type="button" class="msg-menu-btn js-msg-menu-toggle" aria-label="Message options" aria-expanded="false" title="Message options">' + THREE_DOTS_SVG + '</button>' +
                '<div class="msg-menu-dropdown hidden">' +
                    '<button type="button" class="msg-menu-item js-msg-edit-open" data-msg-id="' + msgId + '">Edit</button>' +
                    '<button type="button" class="msg-menu-item msg-menu-item-danger js-msg-delete-btn" data-msg-id="' + msgId + '">Delete</button>' +
                '</div>' +
              '</div>'
            : '';
        const bodyHtml = isDel ? '<em>' + escapeHtml(m.content) + '</em>' : escapeHtml(m.content).replace(/\n/g, '<br>');
        return '<div class="chat-bubble-row' + (isMine ? ' mine' : '') + '" data-message-id="' + msgId + '">' +
            avatarHtml +
            '<div class="chat-bubble' + (isDel ? ' chat-bubble-deleted' : '') + '">' +
                '<div class="chat-bubble-head">' +
                    '<div class="chat-bubble-sender">' + senderLabel + '</div>' +
                    menuHtml +
                '</div>' +
                '<p class="mb-0 js-msg-text">' + bodyHtml + '</p>' +
            '</div></div>';
    }

    function isMessageMenuOrEditOpen(container) {
        if (!container) return false;
        return Boolean(container.querySelector('.msg-menu-dropdown:not(.hidden), .js-msg-edit-form'));
    }

    function bindMessageMenuContainer(container, getCsrf, refreshFn) {
        if (!container) return;

        container.addEventListener('click', function (e) {
            const toggleBtn = e.target.closest('.js-msg-menu-toggle');
            if (toggleBtn) {
                e.stopPropagation();
                const wrap = toggleBtn.closest('.msg-menu-wrap');
                const dropdown = wrap ? wrap.querySelector('.msg-menu-dropdown') : null;
                const willOpen = dropdown ? dropdown.classList.contains('hidden') : false;
                document.querySelectorAll('.msg-menu-dropdown').forEach(function (d) {
                    d.classList.add('hidden');
                });
                document.querySelectorAll('.js-msg-menu-toggle').forEach(function (b) {
                    b.setAttribute('aria-expanded', 'false');
                });
                if (dropdown && willOpen) {
                    dropdown.classList.remove('hidden');
                    toggleBtn.setAttribute('aria-expanded', 'true');
                }
                return;
            }

            const editOpenBtn = e.target.closest('.js-msg-edit-open');
            if (editOpenBtn) {
                const msgId = editOpenBtn.getAttribute('data-msg-id');
                const bubble = editOpenBtn.closest('.chat-bubble');
                const dropdown = editOpenBtn.closest('.msg-menu-dropdown');
                if (dropdown) dropdown.classList.add('hidden');
                if (!bubble) return;
                const textEl = bubble.querySelector('.js-msg-text');
                if (!textEl || bubble.querySelector('.js-msg-edit-form')) return;

                const currentText = textEl.innerText || textEl.textContent || '';
                textEl.classList.add('hidden');

                const form = document.createElement('form');
                form.className = 'msg-edit-form js-msg-edit-form';
                form.setAttribute('data-msg-id', msgId);
                form.setAttribute('novalidate', 'novalidate');
                form.innerHTML =
                    '<input type="text" name="content" class="form-control form-control-sm" value="' + escapeHtml(currentText.trim()) + '" autocomplete="off">' +
                    '<button type="submit" class="btn btn-primary btn-sm">Save</button>' +
                    '<button type="button" class="btn btn-secondary btn-sm js-msg-edit-cancel">Cancel</button>';
                bubble.appendChild(form);
                const inp = form.querySelector('input[name="content"]');
                if (inp) {
                    inp.focus();
                    inp.setSelectionRange(inp.value.length, inp.value.length);
                }
                return;
            }

            const cancelBtn = e.target.closest('.js-msg-edit-cancel');
            if (cancelBtn) {
                const bubble = cancelBtn.closest('.chat-bubble');
                const form = cancelBtn.closest('.js-msg-edit-form');
                if (form) form.remove();
                if (bubble) {
                    const textEl = bubble.querySelector('.js-msg-text');
                    if (textEl) textEl.classList.remove('hidden');
                }
                return;
            }

            const delBtn = e.target.closest('.js-msg-delete-btn');
            if (delBtn) {
                const msgId = delBtn.getAttribute('data-msg-id');
                const dropdown = delBtn.closest('.msg-menu-dropdown');
                if (dropdown) dropdown.classList.add('hidden');
                const fd = new FormData();
                fd.append('csrf_token', getCsrf());
                fd.append('message_id', msgId);
                fetch('index.php?action=chat_delete_message', {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                    body: fd
                })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    if (data && data.success) {
                        refreshFn();
                    } else {
                        showToast('Could not delete message.');
                    }
                })
                .catch(function () { showToast('Could not delete message.'); });
            }
        });

        container.addEventListener('submit', function (e) {
            const form = e.target;
            if (!(form instanceof HTMLFormElement) || !form.classList.contains('js-msg-edit-form')) return;
            e.preventDefault();
            const msgId = form.getAttribute('data-msg-id');
            const inp = form.querySelector('input[name="content"]');
            const newText = inp ? inp.value.trim() : '';
            if (newText === '') {
                showToast('Message cannot be empty.');
                if (inp) inp.focus();
                return;
            }
            if (newText.length > 2000) {
                showToast('Message cannot exceed 2000 characters.');
                if (inp) inp.focus();
                return;
            }
            const fd = new FormData();
            fd.append('csrf_token', getCsrf());
            fd.append('message_id', msgId);
            fd.append('content', newText);
            fetch('index.php?action=chat_edit_message', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                body: fd
            })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data && data.success) {
                    form.remove();
                    refreshFn();
                } else {
                    showToast('Could not update message.');
                }
            })
            .catch(function () { showToast('Could not update message.'); });
        });
    }

    document.addEventListener('click', function (e) {
        if (!e.target.closest('.msg-menu-wrap')) {
            document.querySelectorAll('.msg-menu-dropdown').forEach(function (d) {
                d.classList.add('hidden');
            });
            document.querySelectorAll('.js-msg-menu-toggle').forEach(function (b) {
                b.setAttribute('aria-expanded', 'false');
            });
        }
    });

    // Dedicated Chat Page polling
    const chatMessages = document.getElementById('chat-messages');
    const chatForm = document.getElementById('chat-send-form');
    const chatInput = document.getElementById('chat-message-input');
    if (chatMessages) {
        chatMessages.scrollTop = chatMessages.scrollHeight;
        const convId = chatMessages.getAttribute('data-conversation-id');
        const currentUserId = parseInt(chatMessages.getAttribute('data-current-user-id') || '0', 10);
        const pageCsrf = chatMessages.getAttribute('data-csrf') || '';

        let lastPageMessagesKey = '';

        function renderPageMessages(messages, force) {
            if (!Array.isArray(messages)) return;
            if (!force && isMessageMenuOrEditOpen(chatMessages)) return;
            const key = JSON.stringify(messages.map(function (m) {
                return [m.id, m.content, m.is_deleted];
            }));
            if (!force && key === lastPageMessagesKey) return;
            lastPageMessagesKey = key;

            const atBottom = chatMessages.scrollHeight - chatMessages.scrollTop - chatMessages.clientHeight < 60;
            chatMessages.innerHTML = messages.map(function (m) {
                const isMine = parseInt(m.sender_id, 10) === currentUserId;
                return buildMessageBubbleHtml(m, isMine, true);
            }).join('');
            if (atBottom) chatMessages.scrollTop = chatMessages.scrollHeight;
        }

        function refreshPageMessages(force) {
            fetch('index.php?action=chat_poll&conversation_id=' + encodeURIComponent(convId))
                .then(function (r) { return r.json(); })
                .then(function (p) { if (p.success) renderPageMessages(p.messages, Boolean(force)); })
                .catch(function () {});
        }

        bindMessageMenuContainer(chatMessages, function () { return pageCsrf; }, function () { refreshPageMessages(true); });

        if (chatForm && chatInput) {
            chatForm.addEventListener('submit', function (e) {
                e.preventDefault();
                const fd = new FormData(chatForm);
                fetch(chatForm.action, {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                    body: fd
                })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    if (!data.success) return;
                    chatInput.value = '';
                    refreshPageMessages();
                })
                .catch(function () { chatForm.submit(); });
            });
        }
        setInterval(function () {
            if (isMessageMenuOrEditOpen(chatMessages)) return;
            refreshPageMessages();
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
        let lastWidgetMessagesKey = '';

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
            lastWidgetMessagesKey = '';
            if (titleEl) titleEl.textContent = title;
            if (convPane) convPane.classList.add('hidden');
            if (threadPane) threadPane.classList.remove('hidden');
            if (backBtn) backBtn.classList.remove('hidden');
            pollThread(true);
        }

        function pollThread(force) {
            if (!activeConvId || !msgListEl) return;
            fetch('index.php?action=chat_poll&conversation_id=' + encodeURIComponent(activeConvId), {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (!data.success || !Array.isArray(data.messages)) return;
                if (!force && isMessageMenuOrEditOpen(msgListEl)) return;
                const key = JSON.stringify(data.messages.map(function (m) {
                    return [m.id, m.content, m.is_deleted];
                }));
                if (!force && key === lastWidgetMessagesKey) return;
                lastWidgetMessagesKey = key;
                msgListEl.innerHTML = data.messages.map(function (m) {
                    const isMine = parseInt(m.sender_id, 10) === me;
                    return buildMessageBubbleHtml(m, isMine, false);
                }).join('');
                msgListEl.scrollTop = msgListEl.scrollHeight;
            })
            .catch(function () {});
        }

        bindMessageMenuContainer(msgListEl, function () { return csrf; }, function () { pollThread(true); });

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
                const fd = new FormData();
                fd.append('csrf_token', csrf);
                fd.append('conversation_id', String(activeConvId));
                fd.append('content', msgInput.value);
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
                    }
                });
            });
        }

        loadWidgetData();
        setInterval(function () {
            if (win && !win.classList.contains('hidden')) {
                if (activeConvId) {
                    if (!isMessageMenuOrEditOpen(msgListEl)) {
                        pollThread();
                    }
                } else {
                    loadWidgetData();
                }
            }
        }, 4000);
    }
})();
