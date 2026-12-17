{{-- Floating election help chat (DESIGN.md chat-launcher / chat-window). --}}
@props(['raised' => false])
<div @open-help.window="if (!open) toggle($event.target)" @keydown.escape="if (open) toggle()" x-data="chatWidget({ endpoint: @js(route('chat.send')), quick: @js(config('chatbot.quick_questions')), maxLength: {{ (int) config('chatbot.max_message_length') }} })"
     class="chat-anchor fixed right-4 z-40 sm:right-6 {{ $raised ? 'chat-raised bottom-24' : 'bottom-4 sm:bottom-6' }}">
    <section x-trap.inert.noscroll.noreturn="open && narrow" x-show="open" x-cloak
             class="help-window" role="dialog" :aria-modal="narrow ? 'true' : null" aria-label="Election help chat">
        <header class="help-header flex items-center justify-between border-b border-hairline px-5 py-4 sm:rounded-t-xl">
            <h2 class="font-semibold text-ink">Election help</h2>
            <button type="button" class="btn btn-secondary btn-sm" @click="toggle()" aria-label="Close chat">Close</button>
        </header>

        <div x-ref="log" class="help-scroll" tabindex="0" aria-label="Conversation" role="region">
            <div class="space-y-3" role="log" aria-label="Messages" aria-live="polite">
            <template x-for="(m, i) in messages" :key="i">
                <div :class="m.from === 'user' ? 'flex justify-end' : 'flex justify-start'">
                    <div class="max-w-[85%] rounded-lg px-4 py-2.5 text-sm leading-relaxed"
                         :class="m.from === 'user' ? 'bg-primary text-white' : (m.error ? 'border border-tampered/40 bg-canvas text-ink' : 'bg-primary-tint text-ink')">
                        <span class="whitespace-pre-line" x-text="m.text"></span>
                        <button x-show="m.retry" type="button" class="btn-text mt-1 block text-sm" @click="retry(m.retry)">Try again</button>
                    </div>
                </div>
            </template>
            <div x-show="loading" class="flex justify-start">
                <div class="typing rounded-lg bg-primary-tint px-4 py-3" aria-label="Assistant is typing">
                    <span class="dot bg-muted"></span><span class="dot bg-muted"></span><span class="dot bg-muted"></span>
                </div>
            </div>
            </div>
            <div class="help-prompts" x-show="!messages.some(m => m.from === 'user')">
                <template x-for="q in quick.slice(0, 3)" :key="q">
                    <button type="button" class="btn btn-secondary btn-sm shrink-0" @click="send(q)" x-text="q" :disabled="loading"></button>
                </template>
            </div>
        </div>
        <div class="help-composer">
            <form class="flex gap-2" @submit.prevent="send()">
                <label for="chat-input" class="sr-only">Your question</label>
                <input id="chat-input" x-ref="field" x-model="input" :maxlength="maxLength" autocomplete="off"
                       class="input min-w-0 flex-1 h-11 rounded-full" placeholder="Ask about the election">
                <button class="btn btn-primary" :disabled="loading || !input.trim()">Send</button>
            </form>
        </div>
    </section>

    <button data-chat-launcher type="button" @click="toggle($el)" :aria-expanded="open" aria-label="Open election help chat"
            class="flex h-11 w-11 items-center justify-center rounded-full border border-hairline bg-white text-ink hover:border-primary hover:text-primary"
            x-show="!open">
        <svg x-show="!open" width="24" height="24" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16v11H9l-5 4V5z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg>
    </button>
</div>
