/**
 * assets/js/messages.js
 * Powers conversation.php: sends messages via fetch() (no full page
 * reload) and polls api/fetch-messages.php every few seconds for new
 * messages from the other participant(s). All persistence happens in
 * MySQL through the api/ endpoints — nothing here is stored only in
 * JS memory.
 */
(function () {
  const chatScroll = document.getElementById('chat-scroll');
  const form = document.getElementById('message-form');
  const input = document.getElementById('message-input');
  if (!chatScroll || !form) return;

  const conversationId = form.dataset.conversationId;
  let lastMessageId = parseInt(chatScroll.dataset.lastId || '0', 10);

  function bubbleHtml(m) {
    const mine = m.is_mine ? 'msg-me' : 'msg-them';
    const align = m.is_mine ? 'align-items:flex-end;' : 'align-items:flex-start;';
    return `<div style="display:flex;flex-direction:column;${align}">
        <div class="msg-bubble ${mine}">${m.message_html}</div>
        <div class="msg-time">${m.sent_at_display}${m.is_mine ? ' · Sent' : ''}</div>
      </div>`;
  }

  function scrollToBottom() {
    chatScroll.scrollTop = chatScroll.scrollHeight;
  }

  async function pollNewMessages() {
    try {
      const res = await fetch(`api/fetch-messages.php?conversation_id=${conversationId}&after_id=${lastMessageId}`);
      const data = await res.json();
      if (data.success && data.messages.length) {
        data.messages.forEach((m) => {
          chatScroll.insertAdjacentHTML('beforeend', bubbleHtml(m));
          lastMessageId = Math.max(lastMessageId, m.message_id);
        });
        scrollToBottom();
      }
    } catch (err) {
      // Silent fail on a poll — we'll just try again next tick.
      console.error('Polling error', err);
    }
  }

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const text = input.value.trim();
    if (!text) return;
    input.disabled = true;
    const result = await apiPost('api/send-message.php', {
      conversation_id: conversationId,
      message_text: text,
    });
    input.disabled = false;
    if (result.success) {
      input.value = '';
      await pollNewMessages();
    } else {
      showToast(result.message || 'Could not send message.', 'error');
    }
  });

  scrollToBottom();
  setInterval(pollNewMessages, 4000); // lightweight polling, no websockets needed
})();
