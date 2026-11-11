/**
 * Helpers for extracting CMS page section contents safely
 */

export function getSectionContent<TContent extends Record<string, unknown>>(
  sections: Array<{ key: string; content: Record<string, unknown> }> | undefined | null,
  key: string,
): TContent | undefined {
  if (!Array.isArray(sections)) return undefined
  const section = sections.find(s => s?.key === key)
  if (!section || !section.content || typeof section.content !== 'object' || Array.isArray(section.content)) {
    return undefined
  }
  return section.content as TContent
}

