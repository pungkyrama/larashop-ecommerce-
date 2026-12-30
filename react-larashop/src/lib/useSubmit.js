import { useState } from 'react'
import { errorMessage, validationErrors } from './format'

const idle = { loading: false, errors: {}, message: '' }

/**
 * Kirim formulir. Galat 422 masuk ke "errors" per kolom, galat lain (jaringan, 429, 500) ke "message".
 */
export function useSubmit(action) {
  const [state, setState] = useState(idle)

  const submit = async (event) => {
    event.preventDefault()
    if (state.loading) return

    const form = event.currentTarget
    setState({ ...idle, loading: true })
    try {
      await action()
      setState(idle)
    } catch (error) {
      const errors = validationErrors(error)
      setState({ loading: false, errors, message: Object.keys(errors).length ? '' : errorMessage(error) })
      requestAnimationFrame(() => form.querySelector('[aria-invalid="true"]')?.focus())
    }
  }

  return { ...state, submit }
}
