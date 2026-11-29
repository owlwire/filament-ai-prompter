export default function owlwirePrompter({ placeholder }) {
    return {
        placeholder,
        mentions: { open: false, loading: false, items: [], active: 0, start: null, query: '' },
        searchTimeout: null,

        init() {
            this.$wire.$watch('messages', () => this.$nextTick(() => this.scrollToBottom()))
        },

        scrollToBottom() {
            let thread = this.$refs.thread
            if (thread) thread.scrollTop = thread.scrollHeight
        },

        onInput(event) {
            let input = event.target
            let before = input.value.slice(0, input.selectionStart)
            let match = before.match(/(?:^|\s)@([^\s@]*)$/)

            if (! match) {
                this.closeMentions()
                return
            }

            this.mentions.start = input.selectionStart - match[1].length - 1
            this.search(match[1])
        },

        search(query) {
            this.mentions.open = true
            this.mentions.query = query
            this.mentions.loading = true

            clearTimeout(this.searchTimeout)
            this.searchTimeout = setTimeout(async () => {
                let items = await this.$wire.searchContext(query)

                if (this.mentions.query !== query) return

                this.mentions.items = items
                this.mentions.active = 0
                this.mentions.loading = false
            }, 200)
        },

        onKeydown(event) {
            if (this.mentions.open && this.mentions.items.length) {
                if (event.key === 'ArrowDown') {
                    event.preventDefault()
                    this.mentions.active = (this.mentions.active + 1) % this.mentions.items.length
                    return
                }
                if (event.key === 'ArrowUp') {
                    event.preventDefault()
                    this.mentions.active = (this.mentions.active - 1 + this.mentions.items.length) % this.mentions.items.length
                    return
                }
                if (event.key === 'Enter' || event.key === 'Tab') {
                    event.preventDefault()
                    this.selectMention(this.mentions.items[this.mentions.active])
                    return
                }
            }

            if (event.key === 'Enter' && ! event.shiftKey && ! event.isComposing) {
                event.preventDefault()
                this.closeMentions()
                this.$wire.prompt = this.$refs.input.value
                this.$wire.send()
            }
        },

        startMention() {
            let input = this.$refs.input
            let value = input.value
            let prefix = value && ! value.endsWith(' ') ? ' @' : '@'

            input.value = value + prefix
            input.focus()
            input.setSelectionRange(input.value.length, input.value.length)
            this.onInput({ target: input })
        },

        selectMention(item) {
            let input = this.$refs.input

            if (this.mentions.start !== null) {
                let end = this.mentions.start + 1 + this.mentions.query.length
                input.value = input.value.slice(0, this.mentions.start) + input.value.slice(end)
                this.$wire.prompt = input.value
            }

            this.$wire.addContext(item.provider, item.id)
            this.closeMentions()
            input.focus()
        },

        closeMentions() {
            this.mentions.open = false
            this.mentions.items = []
            this.mentions.start = null
            this.mentions.query = ''
        },
    }
}
