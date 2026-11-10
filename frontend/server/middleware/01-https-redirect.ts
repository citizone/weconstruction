import { defineEventHandler, getRequestHeader, getRequestURL, sendRedirect } from 'h3'

export default defineEventHandler((event) => {
  const hostHeader = getRequestHeader(event, 'x-forwarded-host') || getRequestHeader(event, 'host') || ''
  const cleanHost = hostHeader.split(':')[0].trim().toLowerCase()

  // Bỏ qua môi trường phát triển local
  if (!cleanHost || cleanHost.includes('localhost') || cleanHost.includes('127.0.0.1') || cleanHost.endsWith('.test')) {
    return
  }

  const rawProto = (getRequestHeader(event, 'x-forwarded-proto') || '').split(',')[0].trim().toLowerCase()
  const rawSsl = (getRequestHeader(event, 'x-forwarded-ssl') || '').trim().toLowerCase()
  const cfVisitor = getRequestHeader(event, 'cf-visitor') || ''
  const url = getRequestURL(event)

  const isHttp =
    rawProto === 'http' ||
    rawSsl === 'off' ||
    cfVisitor.includes('"scheme":"http"') ||
    (url.protocol ? url.protocol.replace(':', '').toLowerCase() === 'http' : false)

  const isWww = cleanHost.startsWith('www.')

  if (isHttp || isWww) {
    const targetHost = cleanHost.replace(/^www\./, '')
    const target = `https://${targetHost}${url.pathname}${url.search}`
    return sendRedirect(event, target, 301)
  }
})
