<?php
$esc = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$conversations = $conversations ?? [];
$activeConversation = $activeConversation ?? null;
$recipients = $recipients ?? [];
$me = (int) ($_SESSION['user_id'] ?? 0);
$canWrite = $authController->canWrite();
?>
<section class="container section">
    <div class="chat-shell card">
        <aside class="chat-sidebar">
            <div class="chat-sidebar-head">
                <h2 class="mb-1" style="font-size:1.25rem;">Messages</h2>
                <form method="get" action="<?= BASE_URL ?>/index.php" class="flex gap-sm" novalidate data-validate-form="chat_start">
                    <input type="hidden" name="action" value="chat">
                    <select name="user_id" class="form-control form-control-sm">
                        <option value="">Start a new chat...</option>
                        <?php foreach ($recipients as $rec): ?>
                            <?php $rName = ($rec['full_name'] ?? '') !== '' ? $rec['full_name'] : $rec['username']; ?>
                            <option value="<?= (int) $rec['id'] ?>"><?= $esc($rName) ?> (<?= $esc($rec['role']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-primary btn-sm">Go</button>
                </form>
            </div>

            <div class="chat-conv-list">
                <?php if (empty($conversations)): ?>
                    <p class="text-muted p-3 mb-0" style="font-size:0.9rem;">No conversations yet. Choose a farmer above to start chatting.</p>
                <?php else: ?>
                    <?php foreach ($conversations as $conv): ?>
                        <?php
                        $cid = (int) $conv['id'];
                        $isActive = $activeConversation && (int) $activeConversation['conversation']['id'] === $cid;
                        $oName = ($conv['other_full_name'] ?? '') !== '' ? $conv['other_full_name'] : $conv['other_username'];
                        $oAvatar = ($conv['other_avatar'] ?? '') !== '' ? BASE_URL . '/' . ltrim((string) $conv['other_avatar'], '/') : '';
                        $oInit = strtoupper(mb_substr((string) $oName, 0, 1, 'UTF-8'));
                        $unread = (int) ($conv['unread_count'] ?? 0);
                        ?>
                        <a class="chat-conv-item<?= $isActive ? ' active' : '' ?>" href="<?= BASE_URL ?>/index.php?action=chat&amp;conversation_id=<?= $cid ?>">
                            <?php if ($oAvatar !== ''): ?>
                                <img class="avatar avatar-sm" src="<?= $esc($oAvatar) ?>" alt="<?= $esc($oName) ?>">
                            <?php else: ?>
                                <span class="avatar avatar-sm avatar-fallback"><?= $esc($oInit) ?></span>
                            <?php endif; ?>
                            <div class="chat-conv-meta">
                                <div class="chat-conv-top">
                                    <strong><?= $esc($oName) ?></strong>
                                    <?php if ($unread > 0): ?>
                                        <span class="chat-unread-badge"><?= $unread ?></span>
                                    <?php endif; ?>
                                </div>
                                <p class="chat-conv-preview"><?= $esc(mb_strimwidth((string) ($conv['last_message'] ?? 'No messages yet'), 0, 42, '...')) ?></p>
                            </div>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </aside>

        <div class="chat-main">
            <?php if ($activeConversation): ?>
                <?php
                $other = $activeConversation['other_user'];
                $otherName = ($other['full_name'] ?? '') !== '' ? $other['full_name'] : $other['username'];
                $otherAvatar = ($other['avatar'] ?? '') !== '' ? BASE_URL . '/' . ltrim((string) $other['avatar'], '/') : '';
                $otherInit = strtoupper(mb_substr((string) $otherName, 0, 1, 'UTF-8'));
                $convId = (int) $activeConversation['conversation']['id'];
                ?>
                <header class="chat-main-head">
                    <a class="discover-user" href="<?= BASE_URL ?>/index.php?action=profile&amp;id=<?= (int) $other['id'] ?>">
                        <?php if ($otherAvatar !== ''): ?>
                            <img class="avatar avatar-sm" src="<?= $esc($otherAvatar) ?>" alt="<?= $esc($otherName) ?>">
                        <?php else: ?>
                            <span class="avatar avatar-sm avatar-fallback"><?= $esc($otherInit) ?></span>
                        <?php endif; ?>
                        <div>
                            <strong><?= $esc($otherName) ?></strong>
                            <span class="badge badge-role-<?= $esc($other['role']) ?>"><?= $esc($other['role']) ?></span>
                        </div>
                    </a>
                </header>

                <div class="chat-messages" id="chat-messages" data-conversation-id="<?= $convId ?>" data-current-user-id="<?= $me ?>" data-csrf="<?= $esc($csrfToken ?? '') ?>">
                    <?php if (empty($activeConversation['messages'])): ?>
                        <p class="text-muted text-center mt-3">Say hello to start the conversation!</p>
                    <?php else: ?>
                        <?php foreach ($activeConversation['messages'] as $msg): ?>
                            <?php
                            $isMine = (int) $msg['sender_id'] === $me;
                            $sName = ($msg['full_name'] ?? '') !== '' ? $msg['full_name'] : $msg['username'];
                            $sAvatar = ($msg['avatar'] ?? '') !== '' ? BASE_URL . '/' . ltrim((string) $msg['avatar'], '/') : '';
                            $sInit = strtoupper(mb_substr((string) $sName, 0, 1, 'UTF-8'));
                            $mTs = strtotime((string) $msg['created_at']);
                            $mTime = $mTs !== false ? date('M j, H:i', $mTs) : (string) $msg['created_at'];
                            $msgId = (int) $msg['id'];
                            ?>
                            <div class="chat-bubble-row<?= $isMine ? ' mine' : '' ?>" data-message-id="<?= $msgId ?>">
                                <?php if (!$isMine): ?>
                                    <?php if ($sAvatar !== ''): ?>
                                        <img class="avatar avatar-sm" src="<?= $esc($sAvatar) ?>" alt="<?= $esc($sName) ?>">
                                    <?php else: ?>
                                        <span class="avatar avatar-sm avatar-fallback"><?= $esc($sInit) ?></span>
                                    <?php endif; ?>
                                <?php endif; ?>
                                <div class="chat-bubble<?= !empty($msg['is_deleted']) ? ' chat-bubble-deleted' : '' ?>">
                                    <div class="chat-bubble-head">
                                        <div class="chat-bubble-sender"><?= $esc($sName) ?> · <?= $esc($mTime) ?></div>
                                        <?php if ($isMine && empty($msg['is_deleted'])): ?>
                                            <div class="msg-menu-wrap">
                                                <button type="button" class="msg-menu-btn js-msg-menu-toggle" aria-label="Message options" aria-expanded="false" title="Message options">
                                                    <svg width="16" height="16" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><circle cx="8" cy="3" r="1.5"/><circle cx="8" cy="8" r="1.5"/><circle cx="8" cy="13" r="1.5"/></svg>
                                                </button>
                                                <div class="msg-menu-dropdown hidden">
                                                    <button type="button" class="msg-menu-item js-msg-edit-open" data-msg-id="<?= $msgId ?>">Edit</button>
                                                    <button type="button" class="msg-menu-item msg-menu-item-danger js-msg-delete-btn" data-msg-id="<?= $msgId ?>">Delete</button>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <p class="mb-0 js-msg-text"><?= !empty($msg['is_deleted']) ? '<em>' . $esc($msg['content']) . '</em>' : nl2br($esc($msg['content'])) ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <?php if ($canWrite): ?>
                    <form method="post" action="<?= BASE_URL ?>/index.php?action=chat_send" class="chat-input-form" id="chat-send-form" data-conversation-id="<?= $convId ?>" novalidate data-validate-form="chat_send">
                        <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">
                        <input type="hidden" name="conversation_id" value="<?= $convId ?>">
                        <input type="text" name="content" id="chat-message-input" class="form-control" placeholder="Type a message..." autocomplete="off">
                        <button type="submit" class="btn btn-primary">Send</button>
                    </form>
                <?php else: ?>
                    <div class="p-3 text-muted">Your account is in read-only mode.</div>
                <?php endif; ?>
            <?php else: ?>
                <div class="chat-empty">
                    <h3>Your AgriEco Inbox</h3>
                    <p class="text-muted">Select a conversation on the left or start a new chat with any farmer.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
