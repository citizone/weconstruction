export interface ArticleBlock {
  kind: 'heading' | 'paragraph' | 'quote' | 'list-item'
  text: string
}

function decodeEntities(value: string): string {
  const namedEntities: Record<string, string> = {
    '&amp;': '&',
    '&nbsp;': ' ',
    '&quot;': '"',
    '&#39;': "'",
    '&apos;': "'",
    '&lt;': '<',
    '&gt;': '>',
  }

  return value
    .replace(/&(?:amp|nbsp|quot|#39|apos|lt|gt);/gi, entity => namedEntities[entity.toLowerCase()] || entity)
    .replace(/&#(\d+);/g, (_entity, code: string) => String.fromCodePoint(Number(code)))
    .replace(/&#x([0-9a-f]+);/gi, (_entity, code: string) => String.fromCodePoint(Number.parseInt(code, 16)))
}

function toPlainText(value: string): string {
  return decodeEntities(
    value
      .replace(/<(script|style)\b[^>]*>[\s\S]*?<\/\1>/gi, '')
      .replace(/<br\s*\/?>/gi, '\n')
      .replace(/<\/(?:p|div|li|h[1-6]|blockquote)>/gi, '\n')
      .replace(/<[^>]+>/g, ' ')
      .replace(/[ \t]+/g, ' ')
      .replace(/ *\n */g, '\n')
  ).trim()
}

export function articleContentToBlocks(content?: string): ArticleBlock[] {
  if (!content?.trim()) return []

  const blocks: ArticleBlock[] = []
  const elements = /<(h[2-4]|p|li|blockquote)\b[^>]*>([\s\S]*?)<\/\1>/gi
  let match: RegExpExecArray | null

  while ((match = elements.exec(content))) {
    const text = toPlainText(match[2])
    if (!text) continue

    const tagName = match[1].toLowerCase()
    blocks.push({
      kind: tagName.startsWith('h') ? 'heading' : tagName === 'li' ? 'list-item' : tagName === 'blockquote' ? 'quote' : 'paragraph',
      text,
    })
  }

  if (blocks.length) return blocks
  return toPlainText(content)
    .split(/\n{1,}/)
    .map(text => text.trim())
    .filter(Boolean)
    .map(text => ({ kind: 'paragraph' as const, text }))
}
