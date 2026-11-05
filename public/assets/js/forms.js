document.querySelectorAll('[data-auto-dismiss]').forEach((toast) => {
    const delay = Number.parseInt(toast.dataset.autoDismiss || '5000', 10)
    let removed = false

    const dismiss = () => {
        if (removed) return
        removed = true
        toast.classList.add('is-leaving')
        window.setTimeout(() => toast.remove(), 180)
    }

    toast.querySelector('[data-dismiss-toast]')?.addEventListener('click', dismiss)
    window.setTimeout(dismiss, Number.isFinite(delay) ? delay : 5000)
})

document.querySelectorAll('[data-submission-print-modal]').forEach((modal) => {
    const panel = modal.querySelector('[role="dialog"]')
    const closeButtons = modal.querySelectorAll('[data-close-print-modal]')
    const countdownCloseButton = modal.querySelector('[data-countdown-close]')
    const paperButtons = modal.querySelectorAll('[data-print-paper]')
    const printHost = document.querySelector('[data-submission-print-host]')
    const printDocuments = Array.from(printHost?.querySelectorAll('[data-print-document]') ?? [])
    const pageStyle = document.createElement('style')
    let printing = false
    let countdownTimer = null
    let countdownInterval = null

    pageStyle.dataset.submissionPrintPageStyle = ''
    document.head.appendChild(pageStyle)

    const focusableElements = () => Array.from(panel?.querySelectorAll(
        'button:not([disabled]), [href], input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])',
    ) ?? [])

    const stopCountdown = () => {
        window.clearTimeout(countdownTimer)
        window.clearInterval(countdownInterval)
        countdownTimer = null
        countdownInterval = null
        panel?.classList.remove('is-counting')
    }

    const closeModal = () => {
        if (printing) return
        stopCountdown()
        modal.hidden = true
    }

    const startCountdown = () => {
        stopCountdown()
        let secondsRemaining = 10
        if (countdownCloseButton) countdownCloseButton.textContent = `Close(${secondsRemaining})`
        if (panel) {
            void panel.offsetWidth
            panel.classList.add('is-counting')
        }
        countdownInterval = window.setInterval(() => {
            secondsRemaining -= 1
            if (countdownCloseButton && secondsRemaining > 0) {
                countdownCloseButton.textContent = `Close(${secondsRemaining})`
            }
        }, 1000)
        countdownTimer = window.setTimeout(closeModal, 10000)
    }

    const finishPrinting = () => {
        printing = false
        document.body.classList.remove('printing-submission', 'print-paper-half-letter', 'print-paper-thermal', 'print-has-half-specific')
        printHost?.classList.remove('is-measuring', 'is-thermal', 'is-half-specific')
        printDocuments.forEach((documentElement) => documentElement.style.removeProperty('--print-scale'))
        pageStyle.textContent = ''
        modal.hidden = false
        startCountdown()
        ;(paperButtons[0] || countdownCloseButton)?.focus()
    }

    const printSubmission = async (paper) => {
        const halfSpecificDocument = printHost?.querySelector('[data-print-document-half-letter]')
        const thermalDocument = printHost?.querySelector('[data-print-document-thermal]')
        const printDocument = paper === 'half-letter' && halfSpecificDocument
            ? halfSpecificDocument
            : (thermalDocument || printDocuments[0])

        printing = true
        stopCountdown()
        modal.hidden = true
        document.body.classList.add('printing-submission', `print-paper-${paper}`)
        document.body.classList.toggle('print-has-half-specific', paper === 'half-letter' && Boolean(halfSpecificDocument))
        pageStyle.textContent = paper === 'thermal'
            ? '@page { size: 80mm 297mm; margin: 0; }'
            : '@page { size: 8.5in 5.5in; margin: 0.2in; }'

        if (printHost && printDocument) {
            printDocument.style.setProperty('--print-scale', '1')
            printHost.classList.add('is-measuring')
            printHost.classList.toggle('is-thermal', paper === 'thermal')
            printHost.classList.toggle('is-half-specific', printDocument === halfSpecificDocument)

            await new Promise((resolve) => window.requestAnimationFrame(
                () => window.requestAnimationFrame(resolve),
            ))

            const millimetersToPixels = 96 / 25.4
            const printableWidth = paper === 'thermal' ? 78 * millimetersToPixels : 8.1 * 96
            const printableHeight = paper === 'thermal' ? 297 * millimetersToPixels : 5.1 * 96
            const widthScale = printableWidth / Math.max(printDocument.scrollWidth, 1)
            const heightScale = printableHeight / Math.max(printDocument.scrollHeight, 1)
            const scale = Math.min(1, widthScale, heightScale) * 0.98

            printDocument.style.setProperty('--print-scale', scale.toFixed(4))
            printHost.classList.remove('is-measuring')
        }

        await new Promise((resolve) => window.requestAnimationFrame(resolve))
        window.print()
        window.setTimeout(finishPrinting, 0)
    }

    closeButtons.forEach((button) => button.addEventListener('click', closeModal))
    paperButtons.forEach((button) => {
        button.addEventListener('click', () => printSubmission(button.dataset.printPaper))
    })

    modal.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            event.preventDefault()
            closeModal()
            return
        }

        if (event.key !== 'Tab') return

        const focusable = focusableElements()
        if (focusable.length === 0) {
            event.preventDefault()
            return
        }

        const first = focusable[0]
        const last = focusable[focusable.length - 1]
        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault()
            last.focus()
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault()
            first.focus()
        }
    })

    window.addEventListener('afterprint', finishPrinting)
    startCountdown()
    ;(paperButtons[0] || countdownCloseButton)?.focus()

    const printAfterSuccessfulSubmission = () => printSubmission('thermal')
    if (document.readyState === 'complete') {
        window.setTimeout(printAfterSuccessfulSubmission, 0)
    } else {
        window.addEventListener('load', printAfterSuccessfulSubmission, { once: true })
    }
})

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

document.querySelectorAll('[data-employee-lookup-input]:not([readonly])').forEach((input) => {
    const results = document.querySelector(`#${CSS.escape(input.getAttribute('aria-controls') || '')}`)
    const lookupUrl = input.dataset.employeeLookupUrl
    const companyInput = input.form?.querySelector('[data-employee-lookup-company]')
    let debounceTimer = null
    let request = null
    let activeIndex = -1

    if (!results || !lookupUrl) return

    const options = () => Array.from(results.querySelectorAll('[role="option"]'))
    const closeResults = () => {
        results.hidden = true
        input.setAttribute('aria-expanded', 'false')
        input.removeAttribute('aria-activedescendant')
        activeIndex = -1
    }
    const showMessage = (message) => {
        const status = document.createElement('div')
        status.className = 'employee-lookup-message'
        status.setAttribute('role', 'status')
        status.textContent = message
        results.replaceChildren(status)
        results.hidden = false
        input.setAttribute('aria-expanded', 'true')
        activeIndex = -1
    }
    const choose = (option) => {
        input.value = option.dataset.employeeId || ''
        if (companyInput) companyInput.value = option.dataset.employeeCompanyCode || ''
        closeResults()
        const submit = input.form?.querySelector('[data-employee-lookup-submit]')
        if (submit) {
            input.readOnly = true
            input.setAttribute('aria-busy', 'true')
            input.form.requestSubmit(submit)
        }
    }
    const setActive = (index) => {
        const items = options()
        if (items.length === 0) return
        activeIndex = (index + items.length) % items.length
        items.forEach((item, itemIndex) => item.classList.toggle('is-active', itemIndex === activeIndex))
        const active = items[activeIndex]
        input.setAttribute('aria-activedescendant', active.id)
        active.scrollIntoView({ block: 'nearest' })
    }
    const renderEmployees = (employees) => {
        results.replaceChildren()
        if (employees.length === 0) {
            showMessage('No matching active employee found.')
            return
        }

        const header = document.createElement('div')
        header.className = 'employee-lookup-header'
        header.setAttribute('role', 'presentation')
        ;['ID', 'Name', 'Company', 'Position', 'Department'].forEach((label) => {
            const heading = document.createElement('span')
            heading.textContent = label
            header.appendChild(heading)
        })
        results.appendChild(header)

        employees.forEach((employee, index) => {
            const option = document.createElement('button')
            option.type = 'button'
            option.id = `employee-lookup-option-${index}`
            option.className = 'employee-lookup-option'
            option.setAttribute('role', 'option')
            option.dataset.employeeId = String(employee.employee_id || '')
            option.dataset.employeeCompanyCode = String(employee._company_code || employee.company_code || employee.company_slug || '')
            const company = typeof employee.company === 'object' && employee.company !== null
                ? employee.company.name || employee.company.full_name || employee.company.code || employee.company.slug
                : employee.company

            const values = [
                employee.employee_id || '—',
                employee.name || '—',
                company || employee.company_name || employee.company_code || employee._company_code || 'Not set',
                employee.position || 'Not set',
                employee.department || 'Not set',
            ]
            values.forEach((value, valueIndex) => {
                const cell = document.createElement(valueIndex === 0 ? 'strong' : 'span')
                cell.textContent = String(value)
                option.appendChild(cell)
            })
            option.addEventListener('click', () => choose(option))
            results.appendChild(option)
        })
        results.hidden = false
        input.setAttribute('aria-expanded', 'true')
        activeIndex = -1
    }
    const search = async (query) => {
        request?.abort()
        if (companyInput) companyInput.value = ''
        request = new AbortController()
        showMessage('Searching employees…')

        try {
            const url = new URL(lookupUrl, window.location.href)
            url.searchParams.set('q', query)
            const response = await fetch(url, {
                headers: { Accept: 'application/json' },
                signal: request.signal,
            })
            const payload = await response.json()
            if (!response.ok) throw new Error(payload.message || 'Employee lookup failed.')
            if (input.value !== query) return
            renderEmployees(Array.isArray(payload.data) ? payload.data : [])
        } catch (error) {
            if (error.name !== 'AbortError') showMessage(error.message || 'Employee lookup failed.')
        }
    }

    input.addEventListener('input', () => {
        const searchValue = input.value.trim()
        window.clearTimeout(debounceTimer)
        request?.abort()
        if (companyInput) companyInput.value = ''
        closeResults()
        if (searchValue.length < 2) return
        debounceTimer = window.setTimeout(() => search(searchValue), 250)
    })
    input.addEventListener('keydown', (event) => {
        const items = options()
        if (event.key === 'ArrowDown' && items.length > 0) {
            event.preventDefault()
            setActive(activeIndex + 1)
        } else if (event.key === 'ArrowUp' && items.length > 0) {
            event.preventDefault()
            setActive(activeIndex - 1)
        } else if (event.key === 'Enter') {
            event.preventDefault()
            if (activeIndex >= 0) choose(items[activeIndex])
            else if (items.length === 1) choose(items[0])
        } else if (event.key === 'Escape') {
            closeResults()
        }
    })
    document.addEventListener('click', (event) => {
        if (event.target !== input && !results.contains(event.target)) closeResults()
    })
})

document.querySelectorAll('[data-dynamic-form]').forEach((form) => {
    const submitConfirmModal = form.querySelector('[data-submit-confirm-modal]')
    const submitConfirmDetails = submitConfirmModal?.querySelector('[data-submit-confirm-details]')
    const submitConfirmAccept = submitConfirmModal?.querySelector('[data-submit-confirm-accept]')
    const submitConfirmCancel = submitConfirmModal?.querySelector('[data-submit-confirm-cancel]')
    let pendingFormSubmit = null
    let confirmedFormSubmit = null

    const keepFocusInDialog = (event, modal) => {
        if (event.key !== 'Tab') return

        const focusable = Array.from(modal.querySelectorAll(
            'button:not([disabled]), [href], input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])',
        ))
        if (focusable.length === 0) {
            event.preventDefault()
            return
        }

        const first = focusable[0]
        const last = focusable[focusable.length - 1]
        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault()
            last.focus()
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault()
            first.focus()
        }
    }

    const fieldLabel = (control, fallback) => {
        const label = control.closest('label')?.querySelector(':scope > span')
            || control.closest('.native-field')?.querySelector('.field-label')
        const text = label?.textContent?.replace(/\s*\*\s*$/, '').trim()

        return text || fallback
            .replace(/^payload\[|\]$/g, '')
            .replace(/\]\[[^\]]*]/g, '')
            .replaceAll('_', ' ')
            .replace(/\b\w/g, (letter) => letter.toUpperCase())
    }

    const fieldValue = (control) => {
        if (control instanceof HTMLSelectElement) {
            return Array.from(control.selectedOptions)
                .filter((option) => option.value !== '')
                .map((option) => option.textContent.trim())
                .join(', ')
        }
        if (control.type === 'checkbox' || control.type === 'radio') {
            return control.checked ? (control.closest('label')?.textContent?.trim() || control.value) : ''
        }

        return control.value.trim()
    }

    const populateSubmitDetails = () => {
        if (!submitConfirmDetails) return

        submitConfirmDetails.replaceChildren()
        const excluded = new Set(['payload[company]', 'payload[position]', 'payload[department]', 'payload[date_filled]'])
        const details = []

        form.querySelectorAll('[name^="payload["]').forEach((control) => {
            if (!(control instanceof HTMLInputElement || control instanceof HTMLSelectElement || control instanceof HTMLTextAreaElement)) return
            if (excluded.has(control.name) || control.type === 'hidden') return

            const value = fieldValue(control)
            if (!value) return

            const label = fieldLabel(control, control.name)
            const existing = details.find((detail) => detail.label === label)
            if (existing) {
                if (!existing.value.includes(value)) existing.value += `; ${value}`
            } else {
                details.push({ label, value })
            }
        })

        const shownDetails = details.slice(0, 5)
        if (details.length > shownDetails.length) {
            shownDetails.push({
                label: 'Additional details',
                value: `${details.length - shownDetails.length} more completed field${details.length - shownDetails.length === 1 ? '' : 's'}`,
            })
        }

        if (shownDetails.length === 0) {
            shownDetails.push({ label: 'Details', value: 'No additional details provided.' })
        }

        shownDetails.forEach(({ label, value }) => {
            const row = document.createElement('div')
            const term = document.createElement('dt')
            const description = document.createElement('dd')
            term.textContent = label
            description.textContent = value
            row.append(term, description)
            submitConfirmDetails.append(row)
        })
    }

    const closeSubmitConfirm = () => {
        if (!submitConfirmModal) return
        submitConfirmModal.hidden = true
        pendingFormSubmit?.focus()
    }

    submitConfirmCancel?.addEventListener('click', closeSubmitConfirm)
    submitConfirmModal?.addEventListener('click', (event) => {
        if (event.target === submitConfirmModal) closeSubmitConfirm()
    })
    submitConfirmModal?.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') closeSubmitConfirm()
        keepFocusInDialog(event, submitConfirmModal)
    })
    submitConfirmAccept?.addEventListener('click', () => {
        const submit = pendingFormSubmit
        pendingFormSubmit = null
        closeSubmitConfirm()
        confirmedFormSubmit = submit
        if (submit) form.requestSubmit(submit)
    })

    form.addEventListener('submit', (event) => {
        const submit = event.submitter?.matches('button[type="submit"]')
            ? event.submitter
            : form.querySelector('button[type="submit"]')
        if (!submit) return
        if (!submit.hasAttribute('data-employee-lookup-submit') && submitConfirmModal && confirmedFormSubmit !== submit) {
            event.preventDefault()
            pendingFormSubmit = submit
            populateSubmitDetails()
            submitConfirmModal.hidden = false
            submitConfirmAccept?.focus()
            return
        }
        confirmedFormSubmit = null
        submit.disabled = true
        submit.textContent = submit.dataset.loadingText || 'Submitting...'
    })
})

document.querySelectorAll('[data-leave-form]').forEach((form) => {
    const fromInput = form.querySelector('[data-leave-from]')
    const toInput = form.querySelector('[data-leave-to]')
    const daysInput = form.querySelector('[data-leave-days]')
    const leaveTypeInput = form.querySelector('[data-leave-type]')
    const automationNote = form.querySelector('[data-leave-automation-note]')
    const payStatusInputs = Array.from(form.querySelectorAll('[name="payload[pay_status]"]'))
    const dayNames = ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday']

    const normalizePayStatus = (value) => {
        const normalized = String(value || '').trim().toLowerCase().replace(/[\s-]+/g, '_')

        if (['with_pay', 'withpay', 'paid', '1', 'true', 'yes'].includes(normalized)) return 'with_pay'
        if (['without_pay', 'withoutpay', 'unpaid', '0', 'false', 'no'].includes(normalized)) return 'without_pay'

        return ''
    }
    const positiveInteger = (value) => {
        const parsed = Number.parseInt(value, 10)

        return Number.isFinite(parsed) && parsed > 0 ? parsed : 0
    }
    const parseDateValue = (value) => {
        const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value || '')
        if (!match) return null

        const date = new Date(Number(match[1]), Number(match[2]) - 1, Number(match[3]))

        return Number.isNaN(date.getTime()) ? null : date
    }
    const formatDateValue = (date) => [
        date.getFullYear(),
        String(date.getMonth() + 1).padStart(2, '0'),
        String(date.getDate()).padStart(2, '0'),
    ].join('-')
    const addDays = (date, days) => {
        const next = new Date(date)
        next.setDate(next.getDate() + days)

        return next
    }
    const displayDayList = (days) => {
        if (days.length === 0) return ''

        return days.map((day) => day.charAt(0).toUpperCase() + day.slice(1)).join(', ')
    }
    const normalizeExcludedDays = (value) => {
        const entries = Array.isArray(value)
            ? value
            : Object.entries(value || {})
                .filter(([, enabled]) => enabled !== false && enabled !== 'false' && enabled !== 0 && enabled !== '0')
                .map(([day]) => day)
        const normalized = entries
            .map((day) => String(day).toLowerCase().trim())
            .filter((day) => dayNames.includes(day))

        const unique = [...new Set(normalized)]

        return unique.length >= dayNames.length ? [] : unique
    }

    const leaveTypeSettings = (() => {
        try {
            const settings = JSON.parse(leaveTypeInput?.dataset.leaveTypeSettings || '[]')

            return Array.isArray(settings) ? settings : []
        } catch (error) {
            return []
        }
    })()
    const selectedSetting = () => {
        const selectedType = leaveTypeInput?.value || ''

        return leaveTypeSettings.find((item) => String(item?.type || '') === selectedType) || null
    }

    const syncPayStatusDisplay = () => {
        payStatusInputs.forEach((input) => {
            input.closest('.pay-option')?.classList.toggle('selected', input.checked)
        })
    }

    const applyLeaveTypeAutomation = () => {
        const setting = selectedSetting()
        const payStatus = normalizePayStatus(setting?.pay_status)

        if (payStatus && payStatusInputs.length > 0) {
            payStatusInputs.forEach((input) => {
                input.checked = input.value === payStatus
            })
            syncPayStatusDisplay()
        }

        updateLeaveDays(true)
    }

    const setInputValue = (input, value) => {
        if (!input || input.value === value) return

        input.value = value
        input.dispatchEvent(new Event('input', { bubbles: true }))
        input.dispatchEvent(new Event('change', { bubbles: true }))
        const trigger = input.closest('.custom-picker-field')?.querySelector('.custom-picker-trigger')
        const triggerText = trigger?.querySelector('span')
        if (triggerText && value) {
            triggerText.textContent = new Intl.DateTimeFormat('en-US', {
                month: 'short',
                day: 'numeric',
                year: 'numeric',
            }).format(parseDateValue(value))
            trigger?.classList.add('has-value')
        } else if (triggerText) {
            triggerText.textContent = input.dataset.pickerType === 'datetime-local' ? 'Select date and time' : 'Select date'
            trigger?.classList.remove('has-value')
        }
    }

    const clearLeaveSchedule = () => {
        setInputValue(fromInput, '')
        setInputValue(toInput, '')
        if (daysInput) {
            daysInput.value = ''
            daysInput.removeAttribute('max')
            daysInput.setCustomValidity('')
        }
        toInput?.setCustomValidity('')
        if (automationNote) automationNote.textContent = ''
    }

    const countLeaveDays = (from, to, excludedDays) => {
        let count = 0
        const cursor = new Date(from)

        while (cursor <= to) {
            if (!excludedDays.includes(dayNames[cursor.getDay()])) count += 1
            cursor.setDate(cursor.getDate() + 1)
        }

        return count
    }

    const autoFillEndDate = (from, days, excludedDays) => {
        let countedDays = 0
        const cursor = new Date(from)

        while (countedDays < days) {
            if (!excludedDays.includes(dayNames[cursor.getDay()])) countedDays += 1
            if (countedDays >= days) break
            cursor.setDate(cursor.getDate() + 1)
        }

        return cursor
    }

    const updateLeaveDays = (shouldAutoFill = false) => {
        const fromValue = fromInput?.value ?? ''
        const toValue = toInput?.value ?? ''
        const setting = selectedSetting()
        const autoFillDays = positiveInteger(setting?.auto_fill_days)
        const maximumDays = positiveInteger(setting?.maximum_days)
        const advanceFilingDays = positiveInteger(setting?.advance_filing_days)
        const excludedDays = normalizeExcludedDays(
            setting?.auto_fill_excluded_days
                ?? setting?.exclude_days
                ?? setting?.excluded_days
                ?? setting?.skip_days
                ?? [],
        )
        const today = parseDateValue(formatDateValue(new Date()))

        if (toInput) {
            toInput.min = fromValue
        }
        if (fromInput && today && advanceFilingDays > 0) {
            fromInput.min = formatDateValue(addDays(today, advanceFilingDays))
        }

        if (automationNote) {
            automationNote.textContent = ''
        }

        const fromDate = parseDateValue(fromValue)
        let toDate = parseDateValue(toValue)

        if (shouldAutoFill && fromDate && autoFillDays > 0) {
            toDate = autoFillEndDate(fromDate, autoFillDays, excludedDays)
            setInputValue(toInput, formatDateValue(toDate))
        }

        if (!daysInput || !fromDate || !toDate || toDate < fromDate) {
            if (daysInput) {
                daysInput.value = ''
                daysInput.removeAttribute('max')
                daysInput.setCustomValidity('')
            }
            toInput?.setCustomValidity('')
            return
        }

        const calculatedDays = excludedDays.length > 0
            ? countLeaveDays(fromDate, toDate, excludedDays)
            : Math.floor((toDate.getTime() - fromDate.getTime()) / 86400000) + 1

        daysInput.value = String(calculatedDays)

        if (maximumDays > 0) {
            daysInput.max = String(maximumDays)
            if (calculatedDays > maximumDays) {
                daysInput.setCustomValidity(`Maximum allowed leave is ${maximumDays} day(s).`)
                toInput?.setCustomValidity(`Maximum allowed leave is ${maximumDays} day(s).`)
            } else {
                daysInput.setCustomValidity('')
                toInput?.setCustomValidity('')
            }
        } else {
            daysInput.removeAttribute('max')
            daysInput.setCustomValidity('')
            toInput?.setCustomValidity('')
        }

        if (automationNote && (autoFillDays > 0 || excludedDays.length > 0)) {
            const excludedText = displayDayList(excludedDays)
            if (autoFillDays > 0) {
                automationNote.textContent = `Auto fill: ${autoFillDays} day(s)${excludedText ? `, excluding ${excludedText}` : ''}.`
            } else if (excludedText) {
               // automationNote.textContent = `Skips ${excludedText} when counting leave days.`
            }
        }
    }

    fromInput?.addEventListener('input', () => updateLeaveDays(true))
    fromInput?.addEventListener('change', () => updateLeaveDays(true))
    toInput?.addEventListener('input', updateLeaveDays)
    toInput?.addEventListener('change', updateLeaveDays)
    leaveTypeInput?.addEventListener('change', () => {
        clearLeaveSchedule()
        updateLeaveDays()
    })
    updateLeaveDays()
    if (leaveTypeInput?.dataset.hasPayStatus !== 'true') {
        applyLeaveTypeAutomation()
    }
})

document.querySelectorAll('[data-overtime-form]').forEach((form) => {
    const fromInput = form.querySelector('[name="payload[time_from]"]')
    const toInput = form.querySelector('[name="payload[time_to]"]')
    const hoursInput = form.querySelector('[name="payload[total_hours]"]')

    const timeToMinutes = (value) => {
        if (!/^\d{2}:\d{2}$/.test(value)) return null

        const [hours, minutes] = value.split(':').map(Number)
        if (hours > 23 || minutes > 59) return null

        return (hours * 60) + minutes
    }

    const updateTotalHours = () => {
        const fromMinutes = timeToMinutes(fromInput?.value ?? '')
        const toMinutes = timeToMinutes(toInput?.value ?? '')

        if (!hoursInput || fromMinutes === null || toMinutes === null) {
            if (hoursInput) hoursInput.value = ''
            return
        }

        let durationMinutes = toMinutes - fromMinutes
        if (durationMinutes < 0) {
            durationMinutes += 24 * 60
        }

        if (durationMinutes === 0) {
            hoursInput.value = ''
            return
        }

        hoursInput.value = (durationMinutes / 60)
            .toFixed(2)
            .replace(/\.?0+$/, '')
    }

    fromInput?.addEventListener('input', updateTotalHours)
    fromInput?.addEventListener('change', updateTotalHours)
    toInput?.addEventListener('input', updateTotalHours)
    toInput?.addEventListener('change', updateTotalHours)
    updateTotalHours()
})

const initializeDateTimePickers = () => {
    const supportedTypes = new Set(['date', 'time', 'datetime-local'])
    const inputs = document.querySelectorAll('[data-dynamic-form] input:not([data-picker-ready])')
    let picker = document.querySelector('[data-date-time-picker]')

    if (!picker) {
        picker = document.createElement('div')
        picker.className = 'date-time-picker'
        picker.dataset.dateTimePicker = ''
        picker.hidden = true
        picker.innerHTML = `
            <div class="date-time-picker__scrim" data-picker-close></div>
            <section class="date-time-picker__dialog" role="dialog" aria-modal="true" aria-labelledby="date-time-picker-title">
                <header class="date-time-picker__header">
                    <div>
                        <span class="date-time-picker__eyebrow" id="date-time-picker-title"></span>
                        <strong class="date-time-picker__value" data-picker-value></strong>
                    </div>
                    <button class="date-time-picker__close" type="button" aria-label="Close picker" data-picker-close>&times;</button>
                </header>
                <div class="date-time-picker__body" data-picker-body></div>
                <footer class="date-time-picker__actions">
                    <button type="button" data-picker-cancel>Cancel</button>
                    <button type="button" data-picker-confirm>OK</button>
                </footer>
            </section>`
        document.body.appendChild(picker)
    }

    const title = picker.querySelector('#date-time-picker-title')
    const headerValue = picker.querySelector('[data-picker-value]')
    const body = picker.querySelector('[data-picker-body]')
    const confirmButton = picker.querySelector('[data-picker-confirm]')
    let activeInput = null
    let activeTrigger = null
    let pickerType = 'date'
    let view = 'date'
    let selectedDate = new Date()
    let visibleMonth = new Date(selectedDate.getFullYear(), selectedDate.getMonth(), 1)
    let selectedHour = 12
    let selectedMinute = 0
    let selectingMinutes = false

    const pad = (number) => String(number).padStart(2, '0')
    const dateValue = (date) => `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`
    const timeValue = () => `${pad(selectedHour)}:${pad(selectedMinute)}`
    const parseDate = (value) => {
        const match = /^(\d{4})-(\d{2})-(\d{2})/.exec(value || '')
        if (!match) return new Date()
        const parsed = new Date(Number(match[1]), Number(match[2]) - 1, Number(match[3]))
        return Number.isNaN(parsed.getTime()) ? new Date() : parsed
    }
    const parseTime = (value) => {
        const match = /(?:T|^)(\d{2}):(\d{2})/.exec(value || '')
        const now = new Date()
        selectedHour = match ? Number(match[1]) : now.getHours()
        selectedMinute = match ? Number(match[2]) : now.getMinutes()
    }
    const formatDate = (date, options = { month: 'short', day: 'numeric', year: 'numeric' }) => (
        new Intl.DateTimeFormat('en-US', options).format(date)
    )
    const formatTime = () => {
        const period = selectedHour >= 12 ? 'PM' : 'AM'
        const hour = selectedHour % 12 || 12
        return `${pad(hour)}:${pad(selectedMinute)} ${period}`
    }
    const inputDisplayValue = (input) => {
        if (!input.value) {
            if (input.dataset.pickerType === 'time') return 'Select time'
            if (input.dataset.pickerType === 'datetime-local') return 'Select date and time'
            return 'Select date'
        }
        if (input.dataset.pickerType === 'time') {
            parseTime(input.value)
            return formatTime()
        }
        const formattedDate = formatDate(parseDate(input.value))
        if (input.dataset.pickerType === 'datetime-local') {
            parseTime(input.value)
            return `${formattedDate}, ${formatTime()}`
        }
        return formattedDate
    }
    const updateHeader = () => {
        if (view === 'date') {
            title.textContent = pickerType === 'datetime-local' ? 'Choose date' : 'Select date'
            headerValue.textContent = formatDate(selectedDate, { weekday: 'short', month: 'short', day: 'numeric' })
        } else {
            title.textContent = pickerType === 'datetime-local' ? 'Choose time' : 'Select time'
            headerValue.textContent = formatTime()
        }
    }
    const renderDate = () => {
        updateHeader()
        body.replaceChildren()
        const calendar = document.createElement('div')
        calendar.className = 'date-picker-calendar'
        const toolbar = document.createElement('div')
        toolbar.className = 'date-picker-calendar__toolbar'
        const previous = document.createElement('button')
        const next = document.createElement('button')
        const selectors = document.createElement('div')
        const monthSelect = document.createElement('select')
        const yearSelect = document.createElement('select')
        previous.type = next.type = 'button'
        previous.className = next.className = 'date-picker-calendar__nav'
        previous.setAttribute('aria-label', 'Previous month')
        next.setAttribute('aria-label', 'Next month')
        previous.textContent = '\u2039'
        next.textContent = '\u203a'
        selectors.className = 'date-picker-calendar__selects'
        monthSelect.setAttribute('aria-label', 'Select month')
        yearSelect.setAttribute('aria-label', 'Select year')
        Array.from({ length: 12 }, (_, month) => month).forEach((month) => {
            const option = document.createElement('option')
            option.value = String(month)
            option.textContent = formatDate(new Date(2000, month, 1), { month: 'long' })
            monthSelect.appendChild(option)
        })
        const minimumYear = activeInput?.min ? Number(activeInput.min.slice(0, 4)) : visibleMonth.getFullYear() - 100
        const maximumYear = activeInput?.max ? Number(activeInput.max.slice(0, 4)) : visibleMonth.getFullYear() + 100
        for (let year = minimumYear; year <= maximumYear; year += 1) {
            const option = document.createElement('option')
            option.value = String(year)
            option.textContent = String(year)
            yearSelect.appendChild(option)
        }
        monthSelect.value = String(visibleMonth.getMonth())
        yearSelect.value = String(visibleMonth.getFullYear())
        const changeVisibleMonth = () => {
            visibleMonth = new Date(Number(yearSelect.value), Number(monthSelect.value), 1)
            renderDate()
        }
        monthSelect.addEventListener('change', changeVisibleMonth)
        yearSelect.addEventListener('change', changeVisibleMonth)
        selectors.append(monthSelect, yearSelect)
        toolbar.append(previous, selectors, next)

        const weekdays = document.createElement('div')
        weekdays.className = 'date-picker-calendar__weekdays'
        ;['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'].forEach((day) => {
            const label = document.createElement('span')
            label.textContent = day
            weekdays.appendChild(label)
        })

        const days = document.createElement('div')
        days.className = 'date-picker-calendar__days'
        const firstWeekday = visibleMonth.getDay()
        const daysInMonth = new Date(visibleMonth.getFullYear(), visibleMonth.getMonth() + 1, 0).getDate()
        const min = activeInput?.min || ''
        const max = activeInput?.max || ''
        for (let index = 0; index < firstWeekday; index += 1) days.appendChild(document.createElement('span'))
        for (let day = 1; day <= daysInMonth; day += 1) {
            const candidate = new Date(visibleMonth.getFullYear(), visibleMonth.getMonth(), day)
            const candidateValue = dateValue(candidate)
            const button = document.createElement('button')
            button.type = 'button'
            button.textContent = String(day)
            button.className = 'date-picker-calendar__day'
            button.disabled = (min && candidateValue < min.slice(0, 10)) || (max && candidateValue > max.slice(0, 10))
            button.classList.toggle('is-selected', candidateValue === dateValue(selectedDate))
            button.classList.toggle('is-today', candidateValue === dateValue(new Date()))
            button.setAttribute('aria-label', formatDate(candidate, { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' }))
            button.addEventListener('click', () => {
                selectedDate = candidate
                renderDate()
            })
            days.appendChild(button)
        }
        previous.addEventListener('click', () => {
            visibleMonth = new Date(visibleMonth.getFullYear(), visibleMonth.getMonth() - 1, 1)
            renderDate()
        })
        next.addEventListener('click', () => {
            visibleMonth = new Date(visibleMonth.getFullYear(), visibleMonth.getMonth() + 1, 1)
            renderDate()
        })
        calendar.append(toolbar, weekdays, days)
        body.appendChild(calendar)
    }
    const renderTime = () => {
        updateHeader()
        body.replaceChildren()
        const timePicker = document.createElement('div')
        timePicker.className = 'time-picker-clock'
        const unitControls = document.createElement('div')
        unitControls.className = 'time-picker-clock__units'
        ;[
            { label: 'Hour', value: selectedHour % 12 || 12, min: 1, max: 12, minutes: false, attribute: 'data-time-hour' },
            { label: 'Minute', value: selectedMinute, min: 0, max: 59, minutes: true, attribute: 'data-time-minute' },
        ].forEach((unit) => {
            const label = document.createElement('small')
            const field = document.createElement('label')
            const input = document.createElement('input')
            label.textContent = unit.label
            input.type = 'text'
            input.value = pad(unit.value)
            input.inputMode = 'numeric'
            input.pattern = '[0-9]*'
            input.maxLength = 2
            input.setAttribute(unit.attribute, '')
            input.setAttribute('aria-label', unit.label)
            field.append(label, input)
            field.classList.toggle('is-selected', selectingMinutes === unit.minutes)
            field.addEventListener('click', () => {
                if (selectingMinutes === unit.minutes) return
                selectingMinutes = unit.minutes
                renderTime()
                window.setTimeout(() => {
                    const selector = unit.minutes ? '[data-time-minute]' : '[data-time-hour]'
                    const nextInput = body.querySelector(selector)
                    nextInput?.focus()
                    nextInput?.select()
                }, 0)
            })
            input.addEventListener('input', () => {
                const typedValue = Number(input.value)
                if (!Number.isInteger(typedValue) || typedValue < unit.min || typedValue > unit.max) return
                if (unit.minutes) {
                    selectedMinute = typedValue
                } else {
                    const isPm = selectedHour >= 12
                    selectedHour = (typedValue % 12) + (isPm ? 12 : 0)
                }
                updateHeader()
                const hand = body.querySelector('.time-picker-clock__hand')
                if (hand) {
                    const angle = selectingMinutes ? selectedMinute * 6 : (selectedHour % 12 || 12) * 30
                    hand.style.transform = `translateX(-50%) rotate(${angle}deg)`
                }
                body.querySelectorAll('.time-picker-clock__number').forEach((number) => {
                    number.classList.toggle('is-selected', Number(number.dataset.value) === typedValue)
                })
            })
            input.addEventListener('blur', () => {
                const typedValue = Number(input.value)
                if (!Number.isInteger(typedValue) || typedValue < unit.min || typedValue > unit.max) {
                    input.value = pad(unit.minutes ? selectedMinute : (selectedHour % 12 || 12))
                } else {
                    input.value = pad(typedValue)
                }
            })
            unitControls.appendChild(field)
        })
        const periodControls = document.createElement('div')
        periodControls.className = 'time-picker-clock__periods'
        ;['AM', 'PM'].forEach((period) => {
            const button = document.createElement('button')
            button.type = 'button'
            button.textContent = period
            const isPm = selectedHour >= 12
            button.classList.toggle('is-selected', (period === 'PM') === isPm)
            button.addEventListener('click', () => {
                if (period === 'PM' && selectedHour < 12) selectedHour += 12
                if (period === 'AM' && selectedHour >= 12) selectedHour -= 12
                renderTime()
            })
            periodControls.appendChild(button)
        })
        const face = document.createElement('div')
        face.className = 'time-picker-clock__face'
        const hand = document.createElement('span')
        hand.className = 'time-picker-clock__hand'
        const displayValue = selectingMinutes ? selectedMinute : (selectedHour % 12 || 12)
        hand.style.transform = `translateX(-50%) rotate(${selectingMinutes ? selectedMinute * 6 : displayValue * 30}deg)`
        face.appendChild(hand)
        const values = selectingMinutes
            ? Array.from({ length: 12 }, (_, index) => index * 5)
            : Array.from({ length: 12 }, (_, index) => index + 1)
        values.forEach((value, index) => {
            const button = document.createElement('button')
            const itemAngle = (index * 30) * (Math.PI / 180)
            button.type = 'button'
            button.className = 'time-picker-clock__number'
            button.dataset.value = String(value)
            button.style.left = `${50 + (42 * Math.sin(itemAngle))}%`
            button.style.top = `${50 - (42 * Math.cos(itemAngle))}%`
            button.textContent = selectingMinutes ? pad(value) : String(value)
            button.classList.toggle('is-selected', value === displayValue)
            button.addEventListener('click', () => {
                if (selectingMinutes) {
                    selectedMinute = value
                } else {
                    const isPm = selectedHour >= 12
                    selectedHour = (value % 12) + (isPm ? 12 : 0)
                    selectingMinutes = true
                }
                renderTime()
            })
            face.appendChild(button)
        })
        const hint = document.createElement('p')
        hint.className = 'time-picker-clock__hint'
        hint.textContent = selectingMinutes ? 'Choose on the clock or type any minute above' : 'Choose on the clock or type an hour above'
        timePicker.append(unitControls, periodControls, face, hint)
        body.appendChild(timePicker)
    }
    const closePicker = () => {
        picker.hidden = true
        document.body.classList.remove('picker-is-open')
        activeTrigger?.focus()
        activeInput = null
    }
    const commitPicker = () => {
        if (!activeInput) return
        if (pickerType === 'datetime-local' && view === 'date') {
            view = 'time'
            selectingMinutes = false
            confirmButton.textContent = 'OK'
            renderTime()
            return
        }
        activeInput.value = pickerType === 'date'
            ? dateValue(selectedDate)
            : pickerType === 'time'
                ? timeValue()
                : `${dateValue(selectedDate)}T${timeValue()}`
        activeInput.dispatchEvent(new Event('input', { bubbles: true }))
        activeInput.dispatchEvent(new Event('change', { bubbles: true }))
        activeTrigger.querySelector('span').textContent = inputDisplayValue(activeInput)
        activeTrigger.classList.toggle('has-value', Boolean(activeInput.value))
        activeTrigger.classList.remove('invalid')
        activeTrigger.removeAttribute('aria-invalid')
        closePicker()
    }
    const openPicker = (input, trigger) => {
        if (input.disabled || input.readOnly) return
        activeInput = input
        activeTrigger = trigger
        pickerType = input.dataset.pickerType
        selectedDate = parseDate(input.value)
        visibleMonth = new Date(selectedDate.getFullYear(), selectedDate.getMonth(), 1)
        parseTime(input.value)
        view = pickerType === 'time' ? 'time' : 'date'
        selectingMinutes = false
        confirmButton.textContent = pickerType === 'datetime-local' ? 'Next' : 'OK'
        picker.hidden = false
        document.body.classList.add('picker-is-open')
        if (view === 'date') renderDate()
        else renderTime()
        picker.querySelector('.date-time-picker__close').focus()
    }

    if (!picker.dataset.pickerBound) {
        picker.dataset.pickerBound = 'true'
        picker.querySelectorAll('[data-picker-close], [data-picker-cancel]').forEach((button) => button.addEventListener('click', closePicker))
        confirmButton.addEventListener('click', commitPicker)
        picker.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') closePicker()
            if (event.key !== 'Tab') return
            const focusable = Array.from(picker.querySelectorAll('button:not([disabled])'))
            const first = focusable[0]
            const last = focusable[focusable.length - 1]
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault()
                last.focus()
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault()
                first.focus()
            }
        })
    }

    inputs.forEach((input) => {
        if (!supportedTypes.has(input.type)) return
        const originalType = input.type
        input.dataset.pickerReady = 'true'
        input.dataset.pickerType = originalType
        input.classList.add('custom-picker-native')
        const wrapper = document.createElement('span')
        wrapper.className = 'custom-picker-field'
        const trigger = document.createElement('button')
        trigger.type = 'button'
        trigger.className = 'custom-picker-trigger'
        trigger.disabled = input.disabled || input.readOnly
        trigger.id = `${input.id || `picker-${Math.random().toString(36).slice(2)}`}-trigger`
        trigger.setAttribute('aria-haspopup', 'dialog')
        trigger.innerHTML = '<span></span><svg aria-hidden="true" viewBox="0 0 24 24"><path d="M7 2v2H5a3 3 0 0 0-3 3v12a3 3 0 0 0 3 3h14a3 3 0 0 0 3-3V7a3 3 0 0 0-3-3h-2V2h-2v2H9V2H7Zm12 18H5a1 1 0 0 1-1-1v-8h16v8a1 1 0 0 1-1 1ZM4 9V7a1 1 0 0 1 1-1h2v1h2V6h6v1h2V6h2a1 1 0 0 1 1 1v2H4Z"/></svg>'
        trigger.querySelector('span').textContent = inputDisplayValue(input)
        trigger.classList.toggle('has-value', Boolean(input.value))
        trigger.classList.toggle('invalid', input.classList.contains('invalid'))
        if (input.classList.contains('invalid')) trigger.setAttribute('aria-invalid', 'true')
        input.parentNode.insertBefore(wrapper, input)
        wrapper.append(input, trigger)
        const label = document.querySelector(`label[for="${CSS.escape(input.id)}"]`)
        if (label) label.htmlFor = trigger.id
        trigger.addEventListener('click', () => openPicker(input, trigger))
        input.addEventListener('invalid', (event) => {
            event.preventDefault()
            trigger.classList.add('invalid')
            trigger.setAttribute('aria-invalid', 'true')
            trigger.focus()
        })
    })
}

initializeDateTimePickers()
