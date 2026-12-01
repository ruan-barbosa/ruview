<?php
$escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<section class="assistant-page py-5">
    <div class="container assistant-container">
        <div class="assistant-heading">
            <span class="eyebrow"><span class="eyebrow-dot"></span> DESCOBERTA COM INTELIGÊNCIA ARTIFICIAL</span>
            <h1>Conheça o <span>RuView AI</span></h1>
            <p>Conte o que você está procurando. O assistente ajuda a descobrir filmes e séries que combinam com seu momento.</p>
        </div>

        <?php if (empty($assistantConfigured)): ?>
            <div class="alert alert-warning assistant-setup-alert" role="alert">
                <strong>Configuração necessária.</strong>
                Para ativar o assistente, adicione sua chave da Gemini API ao bloco <code>gemini</code> do arquivo <code>config/config.php</code>. As instruções estão em <code>docs/APLICAR_ETAPA_8.md</code>.
            </div>
        <?php endif; ?>

        <section
            class="assistant-chat-panel"
            id="assistant-chat"
            data-endpoint="/assistente/enviar"
            data-csrf="<?= $escape($csrfToken) ?>"
            data-configured="<?= !empty($assistantConfigured) ? '1' : '0' ?>"
            aria-label="Conversa com RuView AI"
        >
            <div class="assistant-chat-header">
                <div class="assistant-avatar" aria-hidden="true"><span>R</span><i></i></div>
                <div class="assistant-chat-identity">
                    <strong>RuView AI</strong>
                    <span><span class="assistant-online-dot"></span> Assistente de descoberta</span>
                </div>
                <button class="assistant-clear-button" id="assistant-clear" type="button" aria-label="Limpar conversa" <?= empty($assistantConfigured) ? 'disabled' : '' ?>>Limpar conversa</button>
            </div>

            <div class="assistant-messages" id="assistant-messages" role="log" aria-live="polite" aria-relevant="additions text">
                <article class="assistant-message assistant-message-bot">
                    <div class="assistant-message-avatar" aria-hidden="true">R</div>
                    <div class="assistant-message-bubble">
                        <strong>Olá! Que tipo de história você quer assistir?</strong>
                        <p>Posso sugerir filmes e séries por gênero, clima, tema, duração ou estilo. Quanto mais detalhes você contar, melhor consigo direcionar as sugestões.</p>
                    </div>
                </article>
            </div>

            <div class="assistant-suggestions" aria-label="Sugestões de perguntas">
                <span>Experimente perguntar:</span>
                <button type="button" class="assistant-suggestion" data-prompt="Quero um filme de suspense psicológico, com uma reviravolta surpreendente." <?= empty($assistantConfigured) ? 'disabled' : '' ?>>Suspense com reviravolta</button>
                <button type="button" class="assistant-suggestion" data-prompt="Indique séries curtas de ficção científica que prendam a atenção." <?= empty($assistantConfigured) ? 'disabled' : '' ?>>Séries curtas de ficção científica</button>
                <button type="button" class="assistant-suggestion" data-prompt="Quero uma comédia leve para assistir hoje à noite." <?= empty($assistantConfigured) ? 'disabled' : '' ?>>Uma comédia leve</button>
            </div>

            <div class="assistant-personalization-option">
                <label for="assistant-personalize" class="assistant-personalization-label">
                    <input type="checkbox" id="assistant-personalize" value="1" <?= empty($assistantConfigured) ? 'disabled' : '' ?>>
                    <span><strong>Personalizar esta mensagem com meu perfil</strong><small>Usar meus gêneros preferidos, médias e quantidades das avaliações e listas.</small></span>
                </label>
                <p>Quando ativada, esta opção envia ao Gemini somente um resumo agregado desses dados. Nome, e-mail, senha, textos de resenhas e identificadores da conta não são enviados. <a href="/preferencias">Configurar meus gêneros</a>.</p>
            </div>

            <form class="assistant-composer" id="assistant-form" autocomplete="off">
                <label class="visually-hidden" for="assistant-input">Digite sua mensagem para o RuView AI</label>
                <textarea
                    id="assistant-input"
                    name="message"
                    rows="1"
                    maxlength="1200"
                    placeholder="Descreva o que você gostaria de assistir..."
                    required
                    <?= empty($assistantConfigured) ? 'disabled' : '' ?>
                ></textarea>
                <button class="btn btn-primary assistant-send-button" id="assistant-send" type="submit" <?= empty($assistantConfigured) ? 'disabled' : '' ?>>
                    <span>Enviar</span><span aria-hidden="true">➤</span>
                </button>
            </form>
            <div class="assistant-composer-footer">
                <span id="assistant-char-count">0/1200</span>
                <span>As mensagens não são salvas no histórico da sua conta.</span>
            </div>
            <p class="assistant-disclaimer">As sugestões são informativas e podem precisar de confirmação no catálogo do TMDB. No nível gratuito do Gemini, o conteúdo enviado pode ser usado pelo Google para melhorar seus produtos. A personalização é opcional e só envia o resumo agregado quando marcada. Não envie senhas ou informações sensíveis.</p>
            <div class="assistant-status" id="assistant-status" role="status" aria-live="polite"></div>
        </section>
    </div>
</section>
<script src="/public/assets/js/assistant.js" defer></script>
