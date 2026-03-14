{{-- The browser appends new output, so that long logs are not transferred again and again. --}}
<div
    wire:ignore
    x-data="{
        offset: {{ $offset }},
        status: @js($status),
        finished: @js($finished),
        timer: null,
        init() {
            this.$refs.output.scrollTop = this.$refs.output.scrollHeight;
            this.schedule();
        },
        destroy() {
            clearTimeout(this.timer);
            this.finished = true;
        },
        schedule() {
            if (! this.finished) {
                this.timer = setTimeout(() => this.load(), 1000);
            }
        },
        async load() {
            try {
                const state = await this.$wire.outputSince(this.offset);
                const element = this.$refs.output;
                // Only follow the output if the user did not scroll up.
                const follow = element.scrollHeight - element.scrollTop - element.clientHeight < 20;

                element.append(state.output);
                this.offset = state.offset;
                this.finished = state.finished;
                if (follow) {
                    element.scrollTop = element.scrollHeight;
                }
                if (state.status !== this.status) {
                    this.status = state.status;
                    this.$wire.$refresh();
                }
            } catch {
                // The next request may succeed again.
            }

            this.schedule();
        },
    }"
>
    <pre x-ref="output" class="execution-output" tabindex="0">{{ $output }}</pre>
    <p x-show="finished && ! offset" x-cloak>{{ __('There is no output.') }}</p>

    <style>
        .execution-output { max-height: 70vh; overflow: auto; white-space: pre-wrap; overflow-wrap: anywhere; font-family: ui-monospace, monospace; font-size: .8125rem; }
    </style>
</div>
