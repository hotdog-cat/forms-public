(() => {
    const dialog = document.querySelector('[data-inquiry-dialog]')
    const openButton = document.querySelector('[data-open-inquiry]')

    if (!dialog || !openButton) return

    const panel = dialog.querySelector('.inquiry-dialog-panel')
    const pageHeading = document.querySelector('[data-page-heading]')
    const inquiryButtonLabel = openButton.querySelector('[data-inquiry-button-label]')
    const formCards = Array.from(document.querySelectorAll('[data-inquiry-form-card]'))
    const dialogTitle = dialog.querySelector('[data-inquiry-dialog-title]')
    const dialogDescription = dialog.querySelector('[data-inquiry-dialog-description]')
    const closeButtons = dialog.querySelectorAll('[data-close-inquiry]')
    const formSelect = dialog.querySelector('[data-inquiry-form]')
    const employeeInput = dialog.querySelector('[data-inquiry-employee]')
    const employeeResults = dialog.querySelector('[data-inquiry-employee-results]')
    const feedback = dialog.querySelector('[data-inquiry-feedback]')
    const requestsSection = dialog.querySelector('[data-inquiry-requests]')
    const resultCount = dialog.querySelector('[data-inquiry-result-count]')
    const requestRows = dialog.querySelector('[data-inquiry-request-rows]')
    const basePath = String(dialog.dataset.basePath || '').replace(/\/$/, '')
    const defaultPageHeading = pageHeading?.textContent || 'Choose a form to submit'
    let employeeSearchTimer = null
    let employeeSearchRequest = null
    let historyRequest = null
    let activeOption = -1
    let selectedEmployee = null
    let returnFocus = null
    let inquiryMode = false

    const employeeOptions = () => Array.from(employeeResults.querySelectorAll('[role="option"]'))

    const setFeedback = (message, type = '') => {
        feedback.textContent = message
        feedback.classList.toggle('is-error', type === 'error')
        feedback.classList.toggle('is-loading', type === 'loading')
        feedback.hidden = message === ''
    }

    const closeEmployeeResults = () => {
        employeeResults.hidden = true
        employeeInput.setAttribute('aria-expanded', 'false')
        employeeInput.removeAttribute('aria-activedescendant')
        activeOption = -1
    }

    const clearRequests = () => {
        historyRequest?.abort()
        requestRows.replaceChildren()
        requestsSection.hidden = true
        resultCount.textContent = ''
    }

    const resetEmployee = () => {
        employeeSearchRequest?.abort()
        window.clearTimeout(employeeSearchTimer)
        selectedEmployee = null
        employeeInput.value = ''
        closeEmployeeResults()
        clearRequests()
    }

    const openDialog = (card) => {
        const formCode = card.dataset.formCode || ''
        const formTitle = card.dataset.formTitle || 'Form'
        formSelect.value = formCode
        resetEmployee()
        employeeInput.disabled = false
        dialogTitle.textContent = `${formTitle} Inquiry`
        dialogDescription.textContent = 'Find the employee whose requests you want to view.'
        setFeedback('Enter at least two characters of an employee ID or name.')
        returnFocus = document.activeElement
        dialog.hidden = false
        document.body.classList.add('inquiry-is-open')
        window.requestAnimationFrame(() => {
            dialog.classList.add('is-open')
            employeeInput.focus()
        })
    }

    const setInquiryMode = (enabled) => {
        inquiryMode = enabled
        document.body.classList.toggle('inquiry-card-mode', enabled)
        openButton.setAttribute('aria-pressed', String(enabled))
        if (pageHeading) pageHeading.textContent = enabled ? 'Choose a form to inquire' : defaultPageHeading
        if (inquiryButtonLabel) inquiryButtonLabel.textContent = enabled ? 'Cancel inquiry' : 'Inquiry'
    }

    const closeDialog = () => {
        dialog.classList.remove('is-open')
        document.body.classList.remove('inquiry-is-open')
        closeEmployeeResults()
        window.setTimeout(() => {
            dialog.hidden = true
            if (returnFocus instanceof HTMLElement) returnFocus.focus()
        }, 160)
    }

    const showEmployeeMessage = (message) => {
        const item = document.createElement('div')
        item.className = 'inquiry-employee-message'
        item.setAttribute('role', 'status')
        item.textContent = message
        employeeResults.replaceChildren(item)
        employeeResults.hidden = false
        employeeInput.setAttribute('aria-expanded', 'true')
        activeOption = -1
    }

    const setActiveOption = (index) => {
        const options = employeeOptions()
        if (options.length === 0) return
        activeOption = (index + options.length) % options.length
        options.forEach((option, optionIndex) => option.classList.toggle('is-active', optionIndex === activeOption))
        employeeInput.setAttribute('aria-activedescendant', options[activeOption].id)
        options[activeOption].scrollIntoView({ block: 'nearest' })
    }

    const statusLabel = (status) => {
        const normalized = String(status || 'pending').trim().toLowerCase()
        return normalized.charAt(0).toUpperCase() + normalized.slice(1)
    }

    const statusClass = (status) => {
        const normalized = String(status || 'pending').trim().toLowerCase()
        if (normalized === 'approved') return 'is-approved'
        if (normalized === 'rejected' || normalized === 'disapproved') return 'is-rejected'
        if (normalized === 'cancelled' || normalized === 'canceled') return 'is-cancelled'
        return 'is-pending'
    }

    const renderRequests = (requests) => {
        requestRows.replaceChildren()
        resultCount.textContent = `${requests.length} ${requests.length === 1 ? 'request' : 'requests'}`

        requests.forEach((request) => {
            const row = document.createElement('tr')
            const number = document.createElement('td')
            const date = document.createElement('td')
            const details = document.createElement('td')
            const status = document.createElement('td')
            const badge = document.createElement('span')

            number.className = 'inquiry-request-number'
            number.textContent = String(request.form_number || '—')
            date.textContent = String(request.submitted_at || '—')
            details.className = 'inquiry-request-details'
            details.textContent = String(request.request_details || 'Form request')
            badge.className = `inquiry-status ${statusClass(request.status)}`
            badge.textContent = statusLabel(request.status)
            status.appendChild(badge)
            row.append(number, date, details, status)
            requestRows.appendChild(row)
        })

        requestsSection.hidden = false
        setFeedback('')
    }

    const loadRequests = async (employee) => {
        clearRequests()
        historyRequest = new AbortController()
        selectedEmployee = employee
        employeeInput.value = `${employee.name || 'Employee'} · ${employee.employeeId}`
        setFeedback('Loading request history…', 'loading')

        try {
            const code = formSelect.value
            const url = new URL(`${basePath}/forms/${encodeURIComponent(code)}/requests`, window.location.href)
            url.searchParams.set('employee_id', employee.employeeId)
            const response = await fetch(url, {
                headers: { Accept: 'application/json' },
                signal: historyRequest.signal,
            })
            const payload = await response.json()
            if (!response.ok) throw new Error(payload.message || 'Request history could not be loaded.')

            const requests = Array.isArray(payload.data) ? payload.data : []
            if (requests.length === 0) {
                const formName = formSelect.selectedOptions[0]?.textContent.trim() || 'selected form'
                setFeedback(`No ${formName} requests were found for ${employee.name || employee.employeeId}.`)
                return
            }
            renderRequests(requests)
        } catch (error) {
            if (error.name !== 'AbortError') {
                setFeedback(error.message || 'Request history could not be loaded.', 'error')
            }
        }
    }

    const chooseEmployee = (option) => {
        const employee = {
            employeeId: option.dataset.employeeId || '',
            name: option.dataset.employeeName || '',
        }
        closeEmployeeResults()
        loadRequests(employee)
    }

    const renderEmployees = (employees) => {
        employeeResults.replaceChildren()
        if (employees.length === 0) {
            showEmployeeMessage('No matching active employee found.')
            return
        }

        const header = document.createElement('div')
        header.className = 'inquiry-employee-header'
        header.setAttribute('role', 'presentation')
        ;['ID', 'Name', 'Position', 'Department'].forEach((label) => {
            const cell = document.createElement('span')
            cell.textContent = label
            header.appendChild(cell)
        })
        employeeResults.appendChild(header)

        employees.forEach((employee, index) => {
            const option = document.createElement('button')
            option.type = 'button'
            option.id = `inquiry-employee-option-${index}`
            option.className = 'inquiry-employee-option'
            option.setAttribute('role', 'option')
            option.dataset.employeeId = String(employee.employee_id || '')
            option.dataset.employeeName = String(employee.name || '')
            ;[
                employee.employee_id || '—',
                employee.name || '—',
                employee.position || 'Not set',
                employee.department || 'Not set',
            ].forEach((value, valueIndex) => {
                const cell = document.createElement(valueIndex === 0 ? 'strong' : 'span')
                cell.textContent = String(value)
                option.appendChild(cell)
            })
            option.addEventListener('click', () => chooseEmployee(option))
            employeeResults.appendChild(option)
        })

        employeeResults.hidden = false
        employeeInput.setAttribute('aria-expanded', 'true')
        activeOption = -1
    }

    const searchEmployees = async (query) => {
        employeeSearchRequest?.abort()
        employeeSearchRequest = new AbortController()
        showEmployeeMessage('Searching employees…')

        try {
            const url = new URL(`${basePath}/forms/${encodeURIComponent(formSelect.value)}/employees`, window.location.href)
            url.searchParams.set('q', query)
            const response = await fetch(url, {
                headers: { Accept: 'application/json' },
                signal: employeeSearchRequest.signal,
            })
            const payload = await response.json()
            if (!response.ok) throw new Error(payload.message || 'Employee lookup failed.')
            if (employeeInput.value.trim() !== query) return
            renderEmployees(Array.isArray(payload.data) ? payload.data : [])
        } catch (error) {
            if (error.name !== 'AbortError') showEmployeeMessage(error.message || 'Employee lookup failed.')
        }
    }

    openButton.addEventListener('click', () => setInquiryMode(!inquiryMode))
    formCards.forEach((card) => {
        card.addEventListener('click', (event) => {
            if (!inquiryMode) return
            event.preventDefault()
            openDialog(card)
        })
    })
    closeButtons.forEach((button) => button.addEventListener('click', closeDialog))

    formSelect.addEventListener('change', () => {
        resetEmployee()
        employeeInput.disabled = formSelect.value === ''
        if (formSelect.value === '') {
            setFeedback('Select a form to begin your inquiry.')
        } else {
            setFeedback('Enter at least two characters of an employee ID or name.')
            employeeInput.focus()
        }
    })

    employeeInput.addEventListener('input', () => {
        if (selectedEmployee) {
            selectedEmployee = null
            clearRequests()
        }
        const query = employeeInput.value.trim()
        window.clearTimeout(employeeSearchTimer)
        employeeSearchRequest?.abort()
        closeEmployeeResults()
        if (query.length < 2) {
            setFeedback('Enter at least two characters of an employee ID or name.')
            return
        }
        setFeedback('')
        employeeSearchTimer = window.setTimeout(() => searchEmployees(query), 250)
    })

    employeeInput.addEventListener('keydown', (event) => {
        const options = employeeOptions()
        if (event.key === 'ArrowDown' && options.length > 0) {
            event.preventDefault()
            setActiveOption(activeOption + 1)
        } else if (event.key === 'ArrowUp' && options.length > 0) {
            event.preventDefault()
            setActiveOption(activeOption - 1)
        } else if (event.key === 'Enter' && options.length > 0) {
            event.preventDefault()
            chooseEmployee(options[activeOption >= 0 ? activeOption : 0])
        } else if (event.key === 'Escape') {
            event.stopPropagation()
            closeEmployeeResults()
        }
    })

    document.addEventListener('click', (event) => {
        if (!event.target.closest('.inquiry-employee-field')) closeEmployeeResults()
    })

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !dialog.hidden && employeeResults.hidden) closeDialog()
        if (event.key === 'Tab' && !dialog.hidden) {
            const focusable = Array.from(panel.querySelectorAll('button:not([disabled]), select:not([disabled]), input:not([disabled])'))
            if (focusable.length === 0) return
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
    })
})()
