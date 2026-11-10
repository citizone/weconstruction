import { defineEventHandler, getRequestHeader, getRequestURL, sendRedirect } from 'h3'

export default defineEventHandler((event) => {
  const url = getRequestURL(event)
  const host = getRequestHeader(event, 'x-forwarded-host') || getRequestHeader(event, 'host') || url.host || ''

  // Bỏ qua môi trường phát triển local
  if (host.includes('localhost') || host.includes('127.0.0.1') || host.includes('.test')) {
    return
  }

  const proto = getRequestHeader(event, 'x-forwarded-proto') || (url.protocol ? url.protocol.replace(':', '') : 'https')
  const isHttp = proto === 'http'
  const isWww = host.startsWith('www.')

  if (isHttp || isWww) {
    const cleanHost = host.replace(/^www\./, '')
    const target = `https://${cleanHost}${url.pathname}${url.search}`
    return sendRedirect(event, target, 301)
  }
})
