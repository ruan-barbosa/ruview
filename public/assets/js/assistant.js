(() => {
    'use strict';

    const panel = document.getElementById('assistant-chat');
    if (!panel) return;

    const form = document.getElementById('assistant-form');
    const input = document.getElementById('assistant-input');
    const sendButton = document.getElementById('assistant-send');
    const clearButton = document.getElementById('assistant-clear');
    const messages = document.getElementById('assistant-messages');
    const status = document.getElementById('assistant-status');
    const charCount = document.getElementById('assistant-char-count');
    const personalizeCheckbox = document.getElementById('assistant-personalize');
    const configured = panel.dataset.configured === '1';
    const endpoint = panel.dataset.endpoint || '/assistente/enviar';
    const csrf = panel.dataset.csrf || '';

    // O histórico existe apenas enquanto esta página estiver aberta.
    const conversation = [];
    let isSending = false;

    const welcomeMarkup = messages.innerHTML;

    function scrollToBottom() {
        messages.scrollTop = messages.scrollHeight;
    }

    function addMessage(role, text) {
        const article = document.createElement('article');
        article.className = `assistant-message ${role === 'user' ? 'assistant-message-user' : 'assistant-message-bot'}`;

        if (role !== 'user') {
            const avatar = document.createElement('div');
            avatar.className = 'assistant-message-avatar';
            avatar.setAttribute('aria-hidden', 'true');
            avatar.textContent = 'R';
            article.appendChild(avatar);
        }

        const bubble = document.createElement('div');
        bubble.className = 'assistant-message-bubble';
        const paragraph = document.createElement('p');
        // textContent evita interpretar respostas como HTML.
        paragraph.textContent = text;
        bubble.appendChild(paragraph);
        article.appendChild(bubble);
        messages.appendChild(article);
        scrollToBottom();
        return article;
    }

    function setSending(sending) {
        isSending = sending;
        sendButton.disabled = sending || !configured;
        input.disabled = sending || !configured;
        sendButton.querySelector('span:first-child').textContent = sending ? 'Enviando...' : 'Enviar';
        form.setAttribute('aria-busy', sending ? 'true' : 'false');
    }

    function updateCounter() {
        charCount.textContent = `${input.value.length}/1200`;
    }

    async function sendMessage(message) {
        if (!configured || isSending || !message.trim()) return;

        const cleanMessage = message.trim();
        addMessage('user', cleanMessage);
        input.value = '';
        updateCounter();
        status.textContent = '';
        setSending(true);

        const pending = addMessage('assistant', 'Estou pensando em algumas sugestões...');
        pending.classList.add('assistant-message-pending');

        try {
            const response = await fetch(endpoint, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    _csrf: csrf,
                    message: cleanMessage,
                    history: conversation.slice(-10),
                    personalize: personalizeCheckbox instanceof HTMLInputElement && personalizeCheckbox.checked
                })
            });

            let data;
            try {
                data = await response.json();
            } catch (_error) {
                throw new Error('O servidor retornou uma resposta inválida. Atualize a página e tente novamente.');
            }

            if (!response.ok || !data || data.ok !== true || typeof data.reply !== 'string') {
                throw new Error(data && typeof data.message === 'string' ? data.message : 'Não foi possível obter uma resposta. Tente novamente.');
            }

            pending.remove();
            addMessage('assistant', data.reply);
            conversation.push({ role: 'user', content: cleanMessage });
            conversation.push({ role: 'assistant', content: data.reply });
            if (conversation.length > 10) conversation.splice(0, conversation.length - 10);
        } catch (error) {
            pending.remove();
            addMessage('assistant', error instanceof Error ? error.message : 'Ocorreu um erro. Tente novamente.');
            status.textContent = 'A mensagem não foi concluída.';
        } finally {
            setSending(false);
            input.focus();
        }
    }

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        sendMessage(input.value);
    });

    input.addEventListener('input', updateCounter);
    input.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && !event.shiftKey) {
            event.preventDefault();
            form.requestSubmit();
        }
    });

    document.querySelectorAll('.assistant-suggestion').forEach((button) => {
        button.addEventListener('click', () => {
            if (!configured || isSending) return;
            const prompt = button.dataset.prompt || '';
            input.value = prompt;
            updateCounter();
            input.focus();
        });
    });

    clearButton.addEventListener('click', () => {
        if (isSending) return;
        conversation.splice(0, conversation.length);
        messages.innerHTML = welcomeMarkup;
        status.textContent = 'Conversa limpa. Você pode começar novamente.';
        scrollToBottom();
        input.focus();
    });

    updateCounter();
})();
