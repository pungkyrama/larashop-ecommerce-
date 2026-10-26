export default function EmptyState({ icon: Icon, title, description, action }) {
  return (
    <div className="card flex flex-col items-center px-6 py-16 text-center">
      {Icon && (
        <span className="grid size-14 place-items-center rounded-2xl bg-indigo-50 text-indigo-600">
          <Icon className="size-7" />
        </span>
      )}
      <h3 className="mt-5 text-lg font-semibold">{title}</h3>
      {description && <p className="mt-1 max-w-sm text-sm text-slate-500">{description}</p>}
      {action && <div className="mt-6">{action}</div>}
    </div>
  )
}
