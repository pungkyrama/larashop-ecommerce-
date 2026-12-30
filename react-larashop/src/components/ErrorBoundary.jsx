import { Component } from 'react'
import { sendErrorReport } from '../lib/errorReport'
import { UserError } from '../lib/format'
import ErrorState from './ErrorState'

const advice = new UserError('Muat ulang halaman ini. Jika masih terjadi, coba lagi beberapa saat lagi.')

/** Galat di satu halaman menampilkan pesan, bukan layar kosong. Pesannya hilang saat resetKey berubah. */
export default class ErrorBoundary extends Component {
  state = { failed: false }

  static getDerivedStateFromError() {
    return { failed: true }
  }

  componentDidCatch(error) {
    sendErrorReport(error)
  }

  componentDidUpdate({ resetKey }) {
    if (this.state.failed && resetKey !== this.props.resetKey) this.setState({ failed: false })
  }

  render() {
    if (!this.state.failed) return this.props.children

    return (
      <div className="container-page py-8">
        <ErrorState title="Halaman ini sedang bermasalah" error={advice} onRetry={() => window.location.reload()} />
      </div>
    )
  }
}
