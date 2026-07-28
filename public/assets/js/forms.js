document.querySelectorAll('[data-repeater]').forEach((repeater) => {
    const rows = repeater.querySelector('[data-repeater-rows]')
    const add = repeater.querySelector('[data-add-row]')

    const reindex = () => {
        rows.querySelectorAll('[data-repeater-row]').forEach((row, rowIndex) => {
            row.querySelectorAll('[name]').forEach((input) => {
                input.name = input.name.replace(/\]\[\d+]\[/, `][${rowIndex}][`)
            })
        })
        rows.querySelectorAll('[data-remove-row]').forEach((button) => {
            button.disabled = rows.children.length === 1
        })
    }

    add?.addEventListener('click', () => {
        const source = rows.querySelector('[data-repeater-row]')
        if (!source) return
        const clone = source.cloneNode(true)
        clone.querySelectorAll('input, textarea, select').forEach((input) => {
            input.value = ''
            input.checked = false
        })
        clone.querySelectorAll('.field-error').forEach((error) => error.remove())
        rows.appendChild(clone)
        reindex()
    })

    repeater.addEventListener('click', (event) => {
        const button = event.target.closest('[data-remove-row]')
        if (!button || rows.children.length === 1) return
        button.closest('[data-repeater-row]').remove()
        reindex()
    })

    reindex()
})

document.querySelectorAll('[data-dynamic-form]').forEach((form) => {
    form.addEventListener('submit', () => {
        const submit = form.querySelector('button[type="submit"]')
        if (!submit) return
        submit.disabled = true
        submit.textContent = 'Submitting…'
    })
})

document.querySelectorAll('[data-leave-form]').forEach((form) => {
    const fromInput = form.querySelector('[data-leave-from]')
    const toInput = form.querySelector('[data-leave-to]')
    const daysInput = form.querySelector('[data-leave-days]')

    const updateLeaveDays = () => {
        const fromValue = fromInput?.value ?? ''
        const toValue = toInput?.value ?? ''

        if (toInput) {
            toInput.min = fromValue
        }

        if (!daysInput || !fromValue || !toValue || toValue < fromValue) {
            if (daysInput) daysInput.value = ''
            return
        }

        const [fromYear, fromMonth, fromDay] = fromValue.split('-').map(Number)
        const [toYear, toMonth, toDay] = toValue.split('-').map(Number)
        const from = Date.UTC(fromYear, fromMonth - 1, fromDay)
        const to = Date.UTC(toYear, toMonth - 1, toDay)

        daysInput.value = String(Math.floor((to - from) / 86400000) + 1)
    }

    fromInput?.addEventListener('input', updateLeaveDays)
    toInput?.addEventListener('input', updateLeaveDays)
    updateLeaveDays()
})
