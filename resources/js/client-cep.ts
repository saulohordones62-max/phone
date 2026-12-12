import { lookupAddressByCep } from '@/actions/App/Http/Controllers/ClientController'

const cepInput = document.querySelector<HTMLInputElement>('#client-cep')
const feedback = document.querySelector<HTMLElement>('#cep-lookup-feedback')
const spinner = document.querySelector<SVGElement>('#cep-lookup-spinner')

if (cepInput && feedback && spinner) {
    const addressInput = cepInput
    const status = feedback
    const loading = spinner
    const fields = ['state', 'city', 'district', 'street'] as const
    const manuallyEdited = new Set<string>()
    const results = new Map<string, Record<(typeof fields)[number], string>>()
    let timer: number | undefined
    let activeRequest: AbortController | undefined
    let lastRequestedCep = ''

    fields.forEach((name) => {
        document.querySelector<HTMLInputElement>(`[name="${name}"]`)?.addEventListener('input', () => {
            manuallyEdited.add(name)
        })
    })

    const showMessage = (message: string, tone: 'success' | 'error' | 'muted') => {
        status.textContent = message
        status.className = `text-xs ${tone === 'success' ? 'text-emerald-300' : tone === 'error' ? 'text-rose-300' : 'text-slate-400'}`
    }

    cepInput.addEventListener('input', () => {
        const cep = cepInput.value.replace(/\D/g, '')
        window.clearTimeout(timer)
        activeRequest?.abort()
        loading.classList.add('hidden')
        lastRequestedCep = ''

        if (cep.length !== 8) {
            showMessage('', 'muted')
            return
        }

        if (results.has(cep)) {
            fillAddress(results.get(cep)!)
            showMessage('CEP encontrado. Confira os dados do endereço.', 'success')
            return
        }

        timer = window.setTimeout(() => void lookup(cep), 350)
    })

    async function lookup(cep: string): Promise<void> {
        if (lastRequestedCep === cep) return
        lastRequestedCep = cep
        const controller = new AbortController()
        activeRequest = controller
        loading.classList.remove('hidden')
        showMessage('Consultando CEP…', 'muted')

        try {
            const response = await fetch(lookupAddressByCep.url({ query: { cep } }), {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
                signal: controller.signal,
            })
            const payload = await response.json() as Record<string, unknown>

            if (controller.signal.aborted || addressInput.value.replace(/\D/g, '') !== cep) return

            if (response.status === 404) {
                showMessage('CEP não encontrado. Confira o número ou preencha o endereço manualmente.', 'error')
                return
            }

            if (!response.ok) {
                showMessage('Não foi possível consultar o CEP agora. Você pode preencher o endereço manualmente.', 'error')
                return
            }

            const address = Object.fromEntries(fields.map((field) => [field, String(payload[field] ?? '')])) as Record<(typeof fields)[number], string>
            results.set(cep, address)
            fillAddress(address)
            showMessage('CEP encontrado. Confira os dados do endereço.', 'success')
        } catch (error) {
            if (error instanceof DOMException && error.name === 'AbortError') return
            showMessage('Falha de conexão ao consultar o CEP. Você pode preencher o endereço manualmente.', 'error')
        } finally {
            if (activeRequest === controller) {
                loading.classList.add('hidden')
                activeRequest = undefined
            }
        }
    }

    function fillAddress(address: Record<(typeof fields)[number], string>): void {
        fields.forEach((name) => {
            const input = document.querySelector<HTMLInputElement>(`[name="${name}"]`)
            if (input && !manuallyEdited.has(name)) input.value = address[name]
        })
    }
}
