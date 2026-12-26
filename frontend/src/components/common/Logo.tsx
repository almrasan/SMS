/** To use the institute's own logo, replace public/logo.svg. The browser tab uses the same file. */
export function Logo({ className }: { className: string }) {
  return <img src="/logo.svg" alt="" className={className} />
}
