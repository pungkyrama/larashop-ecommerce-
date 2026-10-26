export function Spinner({ className = 'size-5' }) {
  return <span className={`inline-block animate-spin rounded-full border-2 border-current border-t-transparent ${className}`} />
}

export function PageLoader() {
  return (
    <div className="grid min-h-[50vh] place-items-center text-indigo-600">
      <Spinner className="size-8" />
    </div>
  )
}
